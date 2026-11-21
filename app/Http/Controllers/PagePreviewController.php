<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Project;
use App\Support\Pages\PagePreviewSnapshot;
use App\Support\Projects\HomepageFeaturedProjects;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PagePreviewController extends Controller
{
    /**
     * Authenticated preview for pages whose publication status is draft or
     * scheduled. Without a `state` nonce the saved record is rendered; with
     * a fresh nonce the editor's validated draft snapshot is rendered.
     *
     * `?embed=1` returns the page itself (for the shell's iframe); otherwise
     * the responsive preview shell is returned. Drafts are never served
     * without authentication, and preview responses are noindex/no-store.
     */
    public function __invoke(Request $request, Page $page): Response
    {
        Gate::authorize('view', $page);

        $nonce = $request->string('state')->toString() ?: null;
        $requestedSnapshot = $nonce !== null;
        $usingSnapshot = false;

        $previewPage = $page;

        if ($nonce !== null) {
            $snapshot = app(PagePreviewSnapshot::class)->get($nonce, $page->id);

            if ($snapshot !== null) {
                $previewPage = $this->modelFromSnapshot($snapshot);
                $usingSnapshot = true;
            }
        }

        $headers = [
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'no-store, private',
        ];

        $featuredProjects = $this->featuredProjectsFor($previewPage);

        if ($request->boolean('embed')) {
            return response()->view('pages.show', [
                'page' => $previewPage,
                'preview' => true,
                'featuredProjects' => $featuredProjects,
            ], 200, $headers);
        }

        return response()->view('pages.preview', [
            'page' => $previewPage,
            'pageId' => $page->id,
            'state' => $usingSnapshot ? $nonce : null,
            'usingSnapshot' => $usingSnapshot,
            'requestedSnapshot' => $requestedSnapshot,
            'editUrl' => route('filament.admin.resources.pages.edit', ['record' => $page]),
            'featuredProjects' => $featuredProjects,
        ], 200, $headers);
    }

    /**
     * The legacy featured strip only exists on the HTML homepage. Blocks-mode
     * previews use authored Project Grid blocks instead, so the query is
     * skipped entirely.
     *
     * @return Collection<int, Project>
     */
    private function featuredProjectsFor(Page $page): Collection
    {
        if (! $page->isHomepage() || $page->content_type === Page::CONTENT_TYPE_BLOCKS) {
            return new Collection;
        }

        return app(HomepageFeaturedProjects::class)();
    }

    /**
     * Build a non-persisted Page carrying the draft payload. The rest of
     * the render pipeline is identical to a public render — same template,
     * same sanitizer, same block renderer.
     *
     * @param  array<string, mixed>  $snapshot
     */
    private function modelFromSnapshot(array $snapshot): Page
    {
        $page = new Page;
        $page->forceFill([
            'title' => (string) ($snapshot['title'] ?? ''),
            'slug' => (string) ($snapshot['slug'] ?? ''),
            'excerpt' => $snapshot['excerpt'] ?? null,
            'content' => $snapshot['content'] ?? null,
            'content_type' => ($snapshot['content_type'] ?? Page::CONTENT_TYPE_HTML) === Page::CONTENT_TYPE_BLOCKS
                ? Page::CONTENT_TYPE_BLOCKS
                : Page::CONTENT_TYPE_HTML,
            'content_version' => (int) ($snapshot['content_version'] ?? 1),
            'template' => $snapshot['template'] ?? null,
            'meta_title' => $snapshot['meta_title'] ?? null,
            'meta_description' => $snapshot['meta_description'] ?? null,
            'canonical_url' => $snapshot['canonical_url'] ?? null,
        ]);

        $blocks = collect($snapshot['blocks'] ?? [])
            ->filter(fn (mixed $row): bool => is_array($row) && is_string($row['block_type'] ?? null))
            ->map(function (array $row): PageBlock {
                $block = new PageBlock;
                $block->forceFill([
                    'block_type' => $row['block_type'],
                    'parent_uuid' => $row['parent_uuid'] ?? null,
                    'sort_order' => (int) ($row['sort_order'] ?? 0),
                    'schema_version' => (int) ($row['schema_version'] ?? 1),
                    'config' => is_array($row['config'] ?? null) ? $row['config'] : [],
                    'design' => is_array($row['design'] ?? null) ? $row['design'] : null,
                    'label' => $row['label'] ?? null,
                    'is_enabled' => (bool) ($row['is_enabled'] ?? true),
                ]);

                return $block;
            })
            ->values();

        $page->setRelation('blocks', $blocks);

        return $page;
    }
}
