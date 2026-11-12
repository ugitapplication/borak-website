<?php

namespace App\Support\Media;

use App\Models\Media;
use App\Models\User;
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
        $uuid = Str::uuid()->toString();
        $filename = $uuid.'.'.$validated['extension'];
        $originalPath = trim(config('media.originals_path', 'media/originals'), '/').'/'.$filename;
        $oldVariantPaths = $this->existingVariantPaths($media);
        $oldOriginalPath = $media->path;
        $oldDisk = $media->disk;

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

            $media = DB::transaction(function () use ($media, $originalPath, $uuid, $validated, $metadata, $file, $actor): Media {
                $media->fill([
                    'uuid' => $uuid,
                    'path' => $originalPath,
                    'extension' => $validated['extension'],
                    'mime_type' => $validated['mime_type'],
                    'size' => (int) $file->getSize(),
                    'width' => $metadata['width'],
                    'height' => $metadata['height'],
                    'checksum' => hash_file('sha256', $file->getRealPath()),
                    'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                    'uploaded_by' => $actor?->getKey() ?? $media->uploaded_by,
                ])->save();

                return $media;
            });
        } catch (Throwable $e) {
            $this->deleteFiles($disk, $storedFiles);

            throw $e;
        }

        // Old files are removed only after the new file set is safely recorded.
        $this->deleteFiles($oldDisk, array_merge([$oldOriginalPath], $oldVariantPaths));

        return $media;
    }

    /**
     * Move a media file (and its variants) between public and private disks.
     * The record is only updated after the move; on failure everything is
     * moved back so visibility never diverges from storage reality.
     */
    public function setVisibility(Media $media, string $visibility): Media
    {
        if (! in_array($visibility, [Media::VISIBILITY_PUBLIC, Media::VISIBILITY_PRIVATE], true)) {
            throw new MediaValidationException(['Visibility must be "public" or "private".']);
        }

        if ($media->visibility === $visibility) {
            return $media;
        }

        $fromDisk = $media->disk;
        $toDisk = $this->diskFor($visibility);
        $variantPaths = $this->existingVariantPaths($media);
        $paths = array_merge([$media->path], $variantPaths);

        foreach ($paths as $path) {
            $this->moveFile($fromDisk, $toDisk, $path);
        }

        try {
            $media->forceFill([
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

        return $media;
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
        if ($this->references->hasReferences($media)) {
            throw new MediaInUseException($this->references->referencedBy($media));
        }

        $paths = array_merge([$media->path], $this->existingVariantPaths($media));

        foreach ($paths as $path) {
            if (Storage::disk($media->disk)->exists($path) && ! Storage::disk($media->disk)->delete($path)) {
                throw new \RuntimeException('Could not delete stored file: '.$path);
            }
        }

        $media->delete();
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
     * @return array{width: ?int, height: ?int}
     */
    private function extractMetadata(UploadedFile $file, array $validated): array
    {
        if ($validated['category'] === Media::CATEGORY_IMAGE) {
            return [
                'width' => $validated['width'],
                'height' => $validated['height'],
            ];
        }

        return ['width' => null, 'height' => null];
    }

    /**
     * Generate a single variant. Returns the stored path, or null if the
     * variant could not be produced (never silently half-generated).
     */
    private function generateVariant(string $source, string $uuid, array $validated, string $variant, string $disk): ?string
    {
        $config = $this->variantConfig()[$variant];
        $variantExtension = $validated['extension'] === 'gif' ? 'png' : $validated['extension'];
        $variantPath = trim(config('media.variants_path', 'media/variants'), '/').'/'.$variant.'/'.$uuid.'.'.$variantExtension;

        // Animated GIFs: decode only the first (static) frame. Originals are never modified.
        $manager = $validated['extension'] === 'gif'
            ? new ImageManager(new Driver(new Config(decodeAnimation: false)))
            : new ImageManager(new Driver());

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
            throw new \RuntimeException('Could not generate the "'.$variant.'" image variant.', 0, $e);
        }

        Storage::disk($disk)->put($variantPath, $encoded->toStream());

        return $variantPath;
    }

    /**
     * @return array<string, array{width: int, height: int, fit: string}>
     */
    private function variantConfig(): array
    {
        /** @var array<string, array{width: int, height: int, fit: string}> $variants */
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
