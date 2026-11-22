<?php

namespace App\Support\Blocks;

use App\Models\Page;
use App\Models\PageBlock;
use Illuminate\Support\Facades\Cache;

/**
 * Cache keys for rendered block pages.
 *
 * A rendered page is cached under a key built from the page id, a
 * per-page generation counter, the page's content version and the newest
 * block update time — so any edit, republish or restore produces a
 * different key and can never serve stale HTML.
 *
 * Busts happen two ways, deliberately redundant:
 * - the key itself changes when the page or any block is updated, and
 * - `forget()` bumps the generation counter, called from the Page model's
 *   `updated` hook, so every publish path (visual-editor publish,
 *   review approve, scheduled publisher, Filament edit) busts the cache
 *   without each flow having to remember to do it.
 *
 * Preview snapshots pass explicit block collections to the renderer and
 * are never cached.
 */
final class PageRenderCache
{
    public function keyFor(Page $page): string
    {
        $generation = (int) Cache::get($this->generationKey($page), 0);

        $latestBlockUpdate = PageBlock::query()
            ->where('page_id', $page->getKey())
            ->max('updated_at');

        $fingerprint = implode(':', [
            $page->getKey(),
            $generation,
            $page->content_version,
            $page->updated_at?->toDateTimeString(),
            $latestBlockUpdate instanceof \DateTimeInterface
                ? $latestBlockUpdate->format('Y-m-d H:i:s')
                : (string) $latestBlockUpdate,
        ]);

        return 'page-blocks-render:'.sha1($fingerprint);
    }

    public function forget(Page $page): void
    {
        Cache::increment($this->generationKey($page));
    }

    private function generationKey(Page $page): string
    {
        return 'page-blocks-render-generation:'.$page->getKey();
    }
}
