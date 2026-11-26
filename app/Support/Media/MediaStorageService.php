<?php

namespace App\Support\Media;

use App\Models\Media;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Config;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Central upload / storage lifecycle for media files.
 *
 * Every media write goes through this service: validation, unique filename
 * generation, disk selection by visibility, original storage, metadata
 * extraction, variant generation, record creation, failure cleanup,
 * replacement, visibility migration and deletion. Filament resources and
 * future integrations must not bypass it by storing files directly.
 */
final class MediaStorageService
{
    public function __construct(
        private readonly MediaReferenceSynchronizer $references,
    ) {}

    /**
     * Store an uploaded file and create its media record.
     *
     * @param  array{title?: ?string, alt_text?: ?string, description?: ?string, visibility?: string}  $attributes
     *
     * @throws MediaValidationException
     */
    public function store(UploadedFile $file, array $attributes = [], ?User $actor = null): Media
    {
        $validated = $this->validateUpload($file);

        $visibility = ($attributes['visibility'] ?? Media::VISIBILITY_PRIVATE);
        if (! in_array($visibility, [Media::VISIBILITY_PUBLIC, Media::VISIBILITY_PRIVATE], true)) {
            throw new MediaValidationException(['Visibility must be "public" or "private".']);
        }

        $disk = $this->diskFor($visibility);
        $uuid = Str::uuid()->toString();
        $filename = $uuid.'.'.$validated['extension'];
        $originalPath = trim(config('media.originals_path', 'media/originals'), '/').'/'.$filename;

        $storedFiles = [];

        try {
            $stream = fopen($file->getRealPath(), 'rb');
            if ($stream === false || ! Storage::disk($disk)->put($originalPath, $stream)) {
                throw new \RuntimeException('Could not store the uploaded file.');
            }

            if (is_resource($stream)) {
                fclose($stream);
            }

            $storedFiles[] = $originalPath;

            $metadata = $this->extractMetadata($file, $validated);

            foreach ($validated['variantable'] ? array_keys($this->variantConfig()) : [] as $variant) {
                $variantPath = $this->generateVariant($file->getRealPath(), $uuid, $validated, $variant, $disk);
                if ($variantPath !== null) {
                    $storedFiles[] = $variantPath;
                }
            }

            return DB::transaction(function () use ($attributes, $actor, $disk, $originalPath, $uuid, $validated, $metadata, $visibility, $file): Media {
                return Media::create([
                    'uuid' => $uuid,
                    'disk' => $disk,
                    'path' => $originalPath,
                    'visibility' => $visibility,
                    'category' => $validated['category'],
                    'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                    'extension' => $validated['extension'],
                    'mime_type' => $validated['mime_type'],
                    'size' => (int) $file->getSize(),
                    'width' => $metadata['width'],
                    'height' => $metadata['height'],
                    'has_alpha' => $metadata['has_alpha'],
                    'checksum' => hash_file('sha256', $file->getRealPath()),
                    'title' => $this->normalizeText($attributes['title'] ?? null, 255),
                    'alt_text' => $this->normalizeText($attributes['alt_text'] ?? null, 255),
                    'description' => $this->normalizeText($attributes['description'] ?? null, 5000),
                    'uploaded_by' => $actor?->getKey(),
                ]);
            });
        } catch (Throwable $e) {
            $this->deleteFiles($disk, $storedFiles);

            throw $e;
        }
    }

    /**
     * Replace the file behind an existing media record, preserving its
     * identity (ID, uuid, references, metadata fields such as title).
     *
     * Replacement is restricted to the same category: an image may be
     * replaced by an image and a PDF by a PDF, never across.
     *
     * @throws MediaValidationException
     */
    public function replace(Media $media, UploadedFile $file, ?User $actor = null): Media
    {
        $validated = $this->validateUpload($file);

        if ($validated['category'] !== $media->category) {
            throw new MediaValidationException([
                'Replacement must be the same kind of file (image or document).',
            ]);
        }

        $disk = $media->disk;
        // The record's uuid is the media identity: page references and any
        // external links must survive replacement. The file set is therefore
        // written to the canonical uuid-based paths, with the old files moved
        // aside first so a failure can restore them exactly.
        $uuid = $media->uuid;
        $filename = $uuid.'.'.$validated['extension'];
        $originalPath = trim(config('media.originals_path', 'media/originals'), '/').'/'.$filename;
        $oldVariantPaths = $this->existingVariantPaths($media);
        $oldOriginalPath = $media->path;

        // Move the old file set out of the way before anything new is stored.
        // The new files share the same canonical paths (the uuid is kept), so
        // the old bytes would otherwise be overwritten in place and could no
        // longer be restored on failure.
        $backups = [];

        foreach (array_merge([$oldOriginalPath], $oldVariantPaths) as $path) {
            if (! Storage::disk($disk)->exists($path)) {
                continue;
            }

            $backupPath = $path.'.backup-'.Str::uuid();

            if (! Storage::disk($disk)->move($path, $backupPath)) {
                $this->restoreFiles($disk, $backups);

                throw new \RuntimeException('Could not back up the existing media file: '.$path);
            }

            $backups[$backupPath] = $path;
        }

        $storedFiles = [];

        try {
            $stream = fopen($file->getRealPath(), 'rb');
            if ($stream === false || ! Storage::disk($disk)->put($originalPath, $stream)) {
                throw new \RuntimeException('Could not store the replacement file.');
            }

            if (is_resource($stream)) {
                fclose($stream);
            }

            $storedFiles[] = $originalPath;

            $metadata = $this->extractMetadata($file, $validated);

            foreach ($validated['variantable'] ? array_keys($this->variantConfig()) : [] as $variant) {
                $variantPath = $this->generateVariant($file->getRealPath(), $uuid, $validated, $variant, $disk);
                if ($variantPath !== null) {
                    $storedFiles[] = $variantPath;
                }
            }

            $media = DB::transaction(function () use ($media, $originalPath, $validated, $metadata, $file, $actor): Media {
                $media->fill([
                    'path' => $originalPath,
                    'extension' => $validated['extension'],
                    'mime_type' => $validated['mime_type'],
                    'size' => (int) $file->getSize(),
                    'width' => $metadata['width'],
                    'height' => $metadata['height'],
                    'has_alpha' => $metadata['has_alpha'],
                    'checksum' => hash_file('sha256', $file->getRealPath()),
                    'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                    'uploaded_by' => $actor?->getKey() ?? $media->uploaded_by,
                ])->save();

                return $media;
            });

            // The new file set is safely recorded; the backup copies are disposable.
            $this->deleteFiles($disk, array_keys($backups));
        } catch (Throwable $e) {
            $this->deleteFiles($disk, $storedFiles);
            $this->restoreFiles($disk, $backups);

            throw $e;
        }

        return $media;
    }

    /**
     * Move a media file (and its variants) between public and private disks.
     * The record is only updated after the move; on failure everything is
     * moved back so visibility never diverges from storage reality.
     *
     * Referenced media is never moved: a public image backing published page
     * content cannot be made private, and a private asset cannot be exposed
     * publicly, while any MediaReference still points at it.
     *
     * @throws MediaInUseException
     */
    public function setVisibility(Media $media, string $visibility): Media
    {
        if (! in_array($visibility, [Media::VISIBILITY_PUBLIC, Media::VISIBILITY_PRIVATE], true)) {
            throw new MediaValidationException(['Visibility must be "public" or "private".']);
        }

        return DB::transaction(function () use ($media, $visibility): Media {
            // Lock the media row so no concurrent Page save can create references
            // between this visibility check and the extractor's validation SELECT FOR UPDATE.
            $locked = Media::query()
                ->whereKey($media->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                throw new \RuntimeException('Media record not found.');
            }

            if ($locked->visibility === $visibility) {
                return $locked;
            }

            if ($this->references->hasReferences($locked)) {
                throw new MediaInUseException($this->references->referencedBy($locked));
            }

            $fromDisk = $locked->disk;
            $toDisk = $this->diskFor($visibility);
            $variantPaths = $this->existingVariantPaths($locked);
            $paths = array_merge([$locked->path], $variantPaths);

            foreach ($paths as $path) {
                $this->moveFile($fromDisk, $toDisk, $path);
            }

            try {
                $locked->forceFill([
                    'visibility' => $visibility,
                    'disk' => $toDisk,
                ])->save();
            } catch (Throwable $e) {
                foreach ($paths as $path) {
                    try {
                        $this->moveFile($toDisk, $fromDisk, $path);
                    } catch (Throwable) {
                        // Best effort rollback; the original exception is rethrown.
                    }
                }

                throw $e;
            }

            return $locked;
        });
    }

    /**
     * Delete unreferenced media: remove the original and every generated
     * variant from storage, then soft delete the record.
     *
     * Referenced media is never silently deleted: a MediaInUseException is
     * thrown listing every reference, and both files and record remain.
     *
     * @throws MediaInUseException
     */
    public function delete(Media $media): void
    {
        DB::transaction(function () use ($media): void {
            // Lock the media row so no concurrent Page save can create references
            // between this deletion and the extractor's validation SELECT FOR UPDATE.
            $locked = Media::query()
                ->whereKey($media->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                return;
            }

            if ($this->references->hasReferences($locked)) {
                throw new MediaInUseException($this->references->referencedBy($locked));
            }

            $this->deleteStoredFiles($locked);

            // Authorize exactly this locked instance, for exactly this
            // operation. The model's deleting listener refuses every other
            // delete()/forceDelete() call; the flag is scoped to the
            // instance and revoked immediately afterwards.
            $locked->deletionAuthorized = true;

            try {
                $locked->delete();
            } finally {
                $locked->deletionAuthorized = false;
            }
        });
    }

    /**
     * Permanently remove a media record that is already in the trash.
     *
     * Reserved for `media:prune-trashed`: the retention window is the
     * operator's recovery guarantee, so it is enforced here as well as in the
     * command. The row is re-locked and every safety condition re-checked
     * immediately before the irreversible step, so a concurrent restore,
     * reference, or second pruner cannot race it.
     *
     * Returns false when the record is no longer a soft-deleted candidate
     * (restored, already purged, or not old enough), which keeps repeated
     * runs safe. Files are always deleted before the row: a storage failure
     * throws and leaves the record in the trash for a later retry.
     *
     * @throws MediaInUseException
     */
    public function purgeSoftDeleted(Media $media, CarbonInterface $deletedBefore): bool
    {
        return DB::transaction(function () use ($media, $deletedBefore): bool {
            $locked = Media::onlyTrashed()
                ->whereKey($media->getKey())
                ->where('deleted_at', '<=', $deletedBefore)
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                return false;
            }

            if ($this->references->hasReferences($locked)) {
                throw new MediaInUseException($this->references->referencedBy($locked));
            }

            $this->deleteStoredFiles($locked);

            // Same one-shot authorization as delete(): the model guard still
            // re-checks references, so a hard delete can never bypass them.
            $locked->deletionAuthorized = true;

            try {
                $locked->forceDelete();
            } finally {
                $locked->deletionAuthorized = false;
            }

            return true;
        });
    }

    /**
     * Remove the original file and every variant that still exists.
     *
     * A missing file is drift, not a failure: there is nothing left to
     * protect. A file that cannot be removed (or reports success while
     * remaining) throws so the caller keeps the database record.
     */
    private function deleteStoredFiles(Media $media): void
    {
        $disk = Storage::disk($media->disk);

        foreach (array_merge([$media->path], $this->existingVariantPaths($media)) as $path) {
            if (! $disk->exists($path)) {
                continue;
            }

            if (! $disk->delete($path) || $disk->exists($path)) {
                throw new \RuntimeException('Could not delete stored file: '.$path);
            }
        }
    }

    /**
     * Validate an upload against size, extension, MIME and content limits.
     *
     * @return array{mime_type: string, extension: string, category: string, variantable: bool, width: ?int, height: ?int}
     *
     * @throws MediaValidationException
     */
    private function validateUpload(UploadedFile $file): array
    {
        $errors = [];

        $maxBytes = (int) config('media.max_file_size', 10 * 1024 * 1024);
        $size = (int) $file->getSize();

        if ($size < 1) {
            $errors[] = 'The file is empty.';
        } elseif ($size > $maxBytes) {
            $errors[] = 'The file exceeds the maximum allowed size of '.number_format($maxBytes / 1024 / 1024, 1).' MB.';
        }

        // finfo both narrows the MIME type and feeds the extension allowlist.
        $mime = $file->getMimeType() ?? '';
        $extension = strtolower($file->getClientOriginalExtension());

        $allowed = config('media.allowed', []);
        $category = null;
        $extensions = [];

        foreach ($allowed as $cat => $mimes) {
            if (array_key_exists($mime, $mimes)) {
                $category = $cat;
                $extensions = $mimes[$mime];
                break;
            }
        }

        if ($category === null) {
            $errors[] = 'The file type is not allowed. Accepted: JPEG, PNG, WebP, GIF images and PDF documents.';
        } else {
            if (! in_array($extension, $extensions, true)) {
                $errors[] = 'The file extension does not match its content.';
            } else {
                $extension = $extensions[0]; // normalize (e.g. jpeg -> jpg)
            }
        }

        $isImage = $category === Media::CATEGORY_IMAGE;
        $width = null;
        $height = null;
        $variantable = false;

        if ($isImage) {
            $imageSize = @getimagesize($file->getRealPath());

            if ($imageSize === false) {
                $errors[] = 'The file is not a valid image.';
            } else {
                $width = (int) $imageSize[0];
                $height = (int) $imageSize[1];

                $maxWidth = (int) config('media.max_dimensions.width', 8000);
                $maxHeight = (int) config('media.max_dimensions.height', 8000);
                $maxPixels = (int) config('media.max_dimensions.pixels', 40000000);

                if ($width < 1 || $height < 1 || $width > $maxWidth || $height > $maxHeight) {
                    $errors[] = "The image dimensions exceed the maximum of {$maxWidth}×{$maxHeight} pixels.";
                } elseif ($width * $height > $maxPixels) {
                    $errors[] = 'The image contains too many pixels (maximum '.number_format($maxPixels).').';
                } else {
                    $variantable = true; // static images and first frame of GIF
                }
            }
        } elseif ($category === Media::CATEGORY_DOCUMENT && $mime === 'application/pdf') {
            $handle = @fopen($file->getRealPath(), 'rb');
            $magic = $handle ? (string) fread($handle, 5) : '';

            if ($handle) {
                fclose($handle);
            }

            if (! str_starts_with($magic, '%PDF-')) {
                $errors[] = 'The file is not a valid PDF document.';
            }
        }

        if ($errors !== []) {
            throw new MediaValidationException($errors);
        }

        return [
            'mime_type' => $mime,
            'extension' => $extension,
            'category' => (string) $category,
            'variantable' => $variantable,
            'width' => $width,
            'height' => $height,
        ];
    }

    /**
     * @param  array{mime_type: string, extension: string, category: string, variantable: bool, width: ?int, height: ?int}  $validated
     * @return array{width: ?int, height: ?int, has_alpha: bool}
     */
    private function extractMetadata(UploadedFile $file, array $validated): array
    {
        if ($validated['category'] === Media::CATEGORY_IMAGE) {
            return [
                'width' => $validated['width'],
                'height' => $validated['height'],
                'has_alpha' => ImageAlphaDetector::detect($file->getRealPath(), $validated['mime_type']),
            ];
        }

        return ['width' => null, 'height' => null, 'has_alpha' => false];
    }

    /**
     * Generate a single variant. Returns the stored path, or null if the
     * variant could not be produced (never silently half-generated).
     *
     * Variants configured with `'optional' => true` (WebP / AVIF /
     * placeholder) return null on encode failure instead of throwing:
     * whether the server's GD build can encode AVIF, for example, must
     * never fail an upload. Required variants (thumb, medium) still throw.
     */
    private function generateVariant(string $source, string $uuid, array $validated, string $variant, string $disk): ?string
    {
        $config = $this->variantConfig()[$variant];
        $variantExtension = $this->variantExtensionFor($validated, $config);
        $variantPath = trim(config('media.variants_path', 'media/variants'), '/').'/'.$variant.'/'.$uuid.'.'.$variantExtension;

        // Animated GIFs: decode only the first (static) frame. Originals are never modified.
        $manager = $validated['extension'] === 'gif'
            ? new ImageManager(new Driver(new Config(decodeAnimation: false)))
            : new ImageManager(new Driver);

        try {
            $image = $manager->decodePath($source);
            $image = $image->orient();

            if (($config['fit'] ?? 'inside') === 'cover') {
                $image = $image->cover((int) $config['width'], (int) $config['height']);
            } else {
                $image = $image->scaleDown((int) $config['width'], (int) $config['height']);
            }

            $quality = (int) config('media.variant_quality', 82);
            $encoded = $image->encodeUsingFileExtension($variantExtension, quality: $quality);
        } catch (Throwable $e) {
            if ($config['optional'] ?? false) {
                return null;
            }

            throw new \RuntimeException('Could not generate the "'.$variant.'" image variant.', 0, $e);
        }

        Storage::disk($disk)->put($variantPath, $encoded->toStream());

        return $variantPath;
    }

    /**
     * Encoded extension for one variant. A configured `format` wins;
     * otherwise GIF originals encode as PNG and everything else keeps its
     * original extension.
     *
     * @param  array{mime_type: string, extension: string, category: string, variantable: bool, width: ?int, height: ?int}  $validated
     * @param  array{width: int, height: int, fit: string, format?: string, optional?: bool}  $config
     */
    private function variantExtensionFor(array $validated, array $config): string
    {
        $format = $config['format'] ?? null;

        if (is_string($format) && $format !== '') {
            return strtolower($format);
        }

        return $validated['extension'] === 'gif' ? 'png' : $validated['extension'];
    }

    /**
     * @return array<string, array{width: int, height: int, fit: string, format?: string, optional?: bool}>
     */
    private function variantConfig(): array
    {
        /** @var array<string, array{width: int, height: int, fit: string, format?: string, optional?: bool}> $variants */
        $variants = config('media.variants', []);

        return $variants;
    }

    /**
     * @return array<int, string>
     */
    private function existingVariantPaths(Media $media): array
    {
        if (! $media->hasVariants()) {
            return [];
        }

        $paths = [];

        foreach (array_keys($this->variantConfig()) as $variant) {
            $path = $media->variantPath($variant);

            if (Storage::disk($media->disk)->exists($path)) {
                $paths[] = $path;
            }
        }

        return $paths;
    }

    private function diskFor(string $visibility): string
    {
        $disks = config('media.disks', []);

        return (string) ($visibility === Media::VISIBILITY_PUBLIC
            ? ($disks['public'] ?? 'public')
            : ($disks['private'] ?? 'local'));
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function deleteFiles(string $disk, array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            try {
                Storage::disk($disk)->delete($path);
            } catch (Throwable) {
                // Best effort: upload rollback must not mask the original failure.
            }
        }
    }

    /**
     * Move backed-up files back to their canonical paths after a failed
     * replacement. Best effort: a restore failure must not mask the original
     * exception, but every remaining backup keeps the old bytes recoverable.
     *
     * @param  array<string, string>  $backups  map of backup path => original path
     */
    private function restoreFiles(string $disk, array $backups): void
    {
        foreach ($backups as $backupPath => $originalPath) {
            try {
                if (Storage::disk($disk)->exists($backupPath)) {
                    Storage::disk($disk)->move($backupPath, $originalPath);
                }
            } catch (Throwable) {
                // Best effort restore; the original exception is rethrown.
            }
        }
    }

    private function moveFile(string $fromDisk, string $toDisk, string $path): void
    {
        $stream = Storage::disk($fromDisk)->readStream($path);

        if ($stream === null) {
            throw new \RuntimeException('Could not read media file: '.$path);
        }

        if (! Storage::disk($toDisk)->put($path, $stream)) {
            if (is_resource($stream)) {
                fclose($stream);
            }

            throw new \RuntimeException('Could not move media file to target disk: '.$path);
        }

        if (is_resource($stream)) {
            fclose($stream);
        }

        Storage::disk($fromDisk)->delete($path);
    }

    private function normalizeText(?string $value, int $max): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        return mb_substr($value, 0, $max);
    }
}
