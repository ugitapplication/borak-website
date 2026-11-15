<?php

namespace App\Filament\Resources\Pages\Concerns;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\User;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Pages\PageMediaReferenceExtractor;
use App\Support\Permissions;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait PreparesPageData
{
    /**
     * Normalise the slug and status coming from the form.
     *
     * The form generates a slug from the title, but a server-side fallback and
     * guard keep direct requests and future integrations safe.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: PageStatus}
     */
    protected function normalizeSlugAndStatus(array $data): array
    {
        $slug = Str::slug((string) ($data['slug'] ?? ''));

        if ($slug === '') {
            $slug = Str::slug((string) ($data['title'] ?? ''));
        }

        if ($slug === '') {
            throw ValidationException::withMessages([
                'data.slug' => 'Enter a valid slug containing letters or numbers.',
            ]);
        }

        if (Page::isReservedSlug($slug)) {
            throw ValidationException::withMessages([
                'data.slug' => 'This slug is reserved by the system. Choose another one.',
            ]);
        }

        return [$slug, PageStatus::fromInput($data['status'] ?? null, PageStatus::Draft)];
    }

    /**
     * Enforce the publishing lifecycle on the server, independently of the
     * Filament action visibility.
     */
    protected function guardStatusTransition(User $actor, Page $candidate, ?Page $original = null): void
    {
        $wasPublished = $original?->status === PageStatus::Published;
        $willBePublished = $candidate->status === PageStatus::Published;

        if ($willBePublished && ! $wasPublished) {
            abort_unless($actor->can(Permissions::PAGES_PUBLISH), 403);

            if (! $candidate->isPublishable()) {
                throw ValidationException::withMessages([
                    'data.content' => 'Add page content before publishing.',
                ]);
            }
        }

        if ($wasPublished && ! $willBePublished) {
            abort_unless($actor->can(Permissions::PAGES_PUBLISH), 403);
        }
    }

    /**
     * Replace the Page's content references with the public images currently
     * present in its stored HTML.
     *
     * Must run inside the same database transaction as the Page write so a
     * rejected or failed reference update rolls the content change back.
     */
    protected function syncPageMediaReferences(Page $page): void
    {
        $ids = $page->content_type === Page::CONTENT_TYPE_HTML
            ? app(PageMediaReferenceExtractor::class)->extract((string) $page->content)
            : [];

        app(MediaReferenceSynchronizer::class)->sync(
            $page,
            PageMediaReferenceExtractor::REFERENCE_FIELD,
            $ids,
        );
    }
}
