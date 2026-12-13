<?php

namespace App\Models;

use App\Support\Media\MediaDeletionNotAuthorizedException;
use App\Support\Media\MediaInUseException;
use App\Support\Media\MediaReferenceSynchronizer;
use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory, SoftDeletes;

    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_PRIVATE = 'private';

    public const CATEGORY_IMAGE = 'image';

    public const CATEGORY_DOCUMENT = 'document';

    protected $fillable = [
        'uuid',
        'disk',
        'path',
        'visibility',
        'category',
        'original_name',
        'extension',
        'mime_type',
        'size',
        'width',
        'height',
        'has_alpha',
        'checksum',
        'title',
        'alt_text',
        'description',
        'uploaded_by',
    ];

    protected $casts = [
        'size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'has_alpha' => 'boolean',
    ];

    /**
     * One-shot authorization for a single delete on this instance. Only
     * MediaStorageService::delete() sets it, on the exact row-locked
     * instance it is about to delete; the deleting listener refuses
     * every other delete()/forceDelete() call.
     */
    public bool $deletionAuthorized = false;

    public function references(): HasMany
    {
        return $this->hasMany(MediaReference::class);
    }

    protected static function booted(): void
    {
        // Defense in depth behind the storage service and the policy:
        // only the locked, service-authorized instance may proceed, so
        // no code path can strand page content or race a concurrent save.
        static::deleting(function (Media $media): bool {
            if (! $media->deletionAuthorized) {
                throw new MediaDeletionNotAuthorizedException($media);
            }

            if ($media->references()->exists()) {
                throw new MediaInUseException(
                    app(MediaReferenceSynchronizer::class)->referencedBy($media),
                );
            }

            return true;
        });
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return $this->category === self::CATEGORY_IMAGE;
    }

    public function isDocument(): bool
    {
        return $this->category === self::CATEGORY_DOCUMENT;
    }

    public function isPublic(): bool
    {
        return $this->visibility === self::VISIBILITY_PUBLIC;
    }

    public function isPrivate(): bool
    {
        return $this->visibility === self::VISIBILITY_PRIVATE;
    }

    public function variantPath(string $variant): string
    {
        $extension = $this->variantExtensionFor($variant);

        return trim(config('media.variants_path', 'media/variants'), '/').'/'.$variant.'/'.$this->uuid.'.'.$extension;
    }

    /**
     * GIF variants are always PNG: generated variants are static (first
     * frame only), and GIF encoding is not suitable for lossless output.
     */
    public function variantExtension(): string
    {
        return $this->extension === 'gif' ? 'png' : $this->extension;
    }

    public function variantExtensionFor(string $variant): string
    {
        $format = config('media.variants.'.$variant.'.format');

        if (is_string($format) && $format !== '') {
            return strtolower($format);
        }

        return $this->variantExtension();
    }

    /**
     * alt_text first, then the editor-supplied title. Null when neither
     * exists: callers must use a real label they already have (e.g. the
     * project name) or an empty alt for a decorative image — never an
     * invented description of what the image shows.
     */
    public function displayAlt(): ?string
    {
        if (filled($this->alt_text)) {
            return (string) $this->alt_text;
        }

        if (filled($this->title)) {
            return (string) $this->title;
        }

        return null;
    }

    public function hasVariants(): bool
    {
        return $this->isImage();
    }

    public function formattedSize(): string
    {
        $bytes = $this->size;

        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($bytes < 1024 || $unit === 'GB') {
                return ($unit === 'B' ? (string) $bytes : number_format($bytes, 1)).' '.$unit;
            }

            $bytes /= 1024;
        }

        return $bytes.' GB';
    }
}
