<?php

namespace App\Support\Redirects;

/**
 * Canonicalisation and safety rules for redirect sources and targets.
 *
 * Sources are matched against the raw request path, so they must be stored
 * in exactly one shape: lowercase, leading slash, no query string, no
 * fragment and no trailing slash (except the site root).
 */
final class RedirectPath
{
    /**
     * Normalise a request path or an admin-entered source into storage shape.
     * Returns null when the value can never be a usable source.
     */
    public static function normalize(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        // Whitespace, control characters and backslashes have no place in a
        // canonical path and would let a stored value disagree with the raw
        // request path the middleware receives.
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $value) === 1) {
            return null;
        }

        // A source is a path, never a URL with its own query or fragment.
        $value = preg_split('/[?#]/', $value, 2)[0] ?? '';

        if ($value === '') {
            return null;
        }

        $value = strtolower($value);

        if (! str_starts_with($value, '/')) {
            $value = '/'.$value;
        }

        $value = preg_replace('#/+#', '/', $value) ?? $value;

        if ($value !== '/') {
            $value = rtrim($value, '/');
        }

        return $value === '' ? '/' : $value;
    }

    /**
     * Whether a value is an acceptable redirect destination.
     *
     * Only root-relative application paths and absolute HTTP(S) URLs are
     * allowed. Protocol-relative ("//host") and scriptable schemes are
     * rejected so a redirect can never become an open redirect.
     */
    public static function isSafeTarget(string $target): bool
    {
        $target = trim($target);

        if ($target === '') {
            return false;
        }

        if (preg_match('/[\x00-\x20\x7f\\\\]/', $target) === 1) {
            return false;
        }

        if (str_starts_with($target, '//')) {
            return false;
        }

        if (str_starts_with($target, '/')) {
            return true;
        }

        return preg_match('#^https?://[^\s]+$#i', $target) === 1;
    }

    /**
     * Extract the application path from a destination, or null when it
     * leaves the application (a genuinely external URL).
     */
    public static function pathFromTarget(string $target): ?string
    {
        $target = trim($target);

        if ($target === '') {
            return null;
        }

        if (str_starts_with($target, '/')) {
            return self::normalize(explode('?', $target, 2)[0]);
        }

        $host = parse_url($target, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return null;
        }

        $applicationHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! is_string($applicationHost) || strcasecmp($host, $applicationHost) !== 0) {
            return null;
        }

        $path = parse_url($target, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? self::normalize($path) : null;
    }
}
