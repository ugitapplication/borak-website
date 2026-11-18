<?php

namespace App\Support\Pages;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Server-side, short-lived snapshot of an editor's *validated* draft state.
 *
 * The snapshot is what the preview renders instead of the saved record, so
 * editors can see unsaved changes. Transport rules:
 * - Only the unguessable nonce travels in the URL; the payload itself stays
 *   in the application cache (~15 minutes) and never reaches the client.
 * - The snapshot contains only render-safe, already-validated data (scalar
 *   page attributes, validated block configs and media IDs). Pasted markup
 *   still passes through the normal escaping/sanitization at render time.
 * - Snapshots are bound to the page id they were created for.
 */
final class PagePreviewSnapshot
{
    public const TTL_SECONDS = 900;

    private const CACHE_PREFIX = 'page-preview:';

    /**
     * @param  array<string, mixed>  $snapshot
     */
    public function store(int $pageId, array $snapshot): string
    {
        $nonce = Str::uuid()->toString();

        Cache::put(self::CACHE_PREFIX.$nonce, [
            'page_id' => $pageId,
            'snapshot' => $snapshot,
        ], self::TTL_SECONDS);

        return $nonce;
    }

    /**
     * Fetch a snapshot bound to the given page, or null when it is missing,
     * expired, malformed or created for a different page.
     *
     * @return array<string, mixed>|null
     */
    public function get(string $nonce, int $pageId): ?array
    {
        if (! Str::isUuid($nonce)) {
            return null;
        }

        $payload = Cache::get(self::CACHE_PREFIX.$nonce);

        if (! is_array($payload) || (int) ($payload['page_id'] ?? 0) !== $pageId) {
            return null;
        }

        $snapshot = $payload['snapshot'] ?? null;

        return is_array($snapshot) ? $snapshot : null;
    }
}
