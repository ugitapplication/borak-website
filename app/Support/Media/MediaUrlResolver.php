<?php

namespace App\Support\Media;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;

/**
 * Single resolution point for turning a Media record into a usable URL.
 *
 * Content and views must never assemble file paths or disk URLs themselves.
 * Public media resolve through the configured public disk; private media
 * always resolve through the authenticated `media.file` route — their real
 * paths and storage URLs are never exposed.
 */
final class MediaUrlResolver
{
    /**
     * URL for the original file or one of its variants ("thumb", "medium").
     */
    public function url(Media $media, string $variant = 'original'): string
    {
        if ($media->isPrivate()) {
            return route('media.file', $media);
        }

        $path = $variant === 'original' ? $media->path : $media->variantPath($variant);

        return Storage::disk($media->disk)->url($path);
    }

    /**
     * Absolute filesystem path for streaming private media. Never expose.
     */
    public function absolutePath(Media $media): string
    {
        return Storage::disk($media->disk)->path($media->path);
    }
}
