<?php

namespace App\Support\Media;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Single resolution point for turning a Media record into a usable URL.
 *
 * Content and views must never assemble file paths or disk URLs themselves.
 * Public media resolve through the configured public disk; private media
 * always resolve through the authenticated `media.file` route — their real
 * paths and storage URLs are never exposed.
 *
 * Public URLs are root-relative whenever the disk points at the application
 * itself, so stored content survives domain and environment changes. Disks
 * explicitly configured with an external origin (CDN or asset host) keep
 * their absolute URLs.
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

        $disk = Storage::disk($media->disk);

        $url = $disk->url($path);

        return $this->usesApplicationOrigin((string) ($disk->getConfig()['url'] ?? ''))
            ? $this->rootRelative($url)
            : $url;
    }

    /**
     * URL guaranteed to carry a scheme and host, for consumers that cannot
     * handle root-relative URLs (Filament's ImageColumn treats a
     * root-relative state as a filesystem disk path and reports the file as
     * missing). Public media on the application origin stays root-relative
     * in stored content and public views; callers needing a browser-ready
     * absolute URL use this method.
     */
    public function absoluteUrl(Media $media, string $variant = 'original'): string
    {
        $url = $this->url($media, $variant);

        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $url) === 1) {
            return $url;
        }

        return URL::to($url);
    }

    /**
     * Absolute filesystem path for streaming private media. Never expose.
     */
    public function absolutePath(Media $media): string
    {
        return Storage::disk($media->disk)->path($media->path);
    }

    /**
     * Whether the disk's configured URL points at the application origin.
     * Returns true for root-relative or unset bases, where the adapter already
     * produces application URLs.
     */
    private function usesApplicationOrigin(string $base): bool
    {
        if ($base === '') {
            return true;
        }

        $baseParts = parse_url($base);

        if ($baseParts === false || ! isset($baseParts['host'])) {
            return true;
        }

        $appParts = parse_url((string) config('app.url'));

        return $appParts !== false && $this->sameOrigin($baseParts, $appParts);
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private function sameOrigin(array $a, array $b): bool
    {
        return strcasecmp((string) ($a['scheme'] ?? ''), (string) ($b['scheme'] ?? '')) === 0
            && strcasecmp((string) ($a['host'] ?? ''), (string) ($b['host'] ?? '')) === 0
            && $this->effectivePort($a) === $this->effectivePort($b);
    }

    /**
     * @param  array<string, mixed>  $parts
     */
    private function effectivePort(array $parts): ?int
    {
        if (isset($parts['port'])) {
            return (int) $parts['port'];
        }

        return match (strtolower((string) ($parts['scheme'] ?? ''))) {
            'http' => 80,
            'https' => 443,
            default => null,
        };
    }

    private function rootRelative(string $url): string
    {
        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['host'])) {
            return $url;
        }

        $path = $parts['path'] ?? '';

        if ($path === '') {
            return $url;
        }

        return isset($parts['query']) ? $path.'?'.$parts['query'] : $path;
    }
}
