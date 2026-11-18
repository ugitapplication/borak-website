<?php

namespace App\Filament\Resources\Pages\Concerns;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\User;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Pages\PageMediaReferenceExtractor;
use App\Support\Permissions;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Publishing\PublicationSchedule;
use DateTimeInterface;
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
     * Convert the publication status and scheduled datetime from the form into
     * the columns that are persisted.
     *
     * The datetime is entered in config('publishing.timezone') and stored as
     * UTC; publishing immediately always records the actual publication time.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizePublication(array $data, ?Page $original = null): array
    {
        $status = PageStatus::fromInput($data['status'] ?? null, PageStatus::Draft) ?? PageStatus::Draft;
        $scheduledFor = $data['scheduled_for'] ?? null;

        unset($data['scheduled_for']);

        if ($status === PageStatus::Scheduled) {
            $utc = PublicationSchedule::toUtc($scheduledFor);

            if ($utc === null) {
                throw ValidationException::withMessages([
                    'data.scheduled_for' => 'Choose the date and time when the page should be published.',
                ]);
            }

            if (! PublicationSchedule::isFuture($utc)) {
                throw ValidationException::withMessages([
                    'data.scheduled_for' => 'The scheduled publication time must be in the future.',
                ]);
            }

            $data['published_at'] = $utc;

            return $data;
        }

        if ($status === PageStatus::Published) {
            $data['published_at'] = $original?->status === PageStatus::Published
                && $original->published_at !== null
                    ? $original->published_at
                    : now();

            return $data;
        }

        $data['published_at'] = null;

        return $data;
    }

    /**
     * Enforce the publishing lifecycle on the server, independently of the
     * Filament action visibility.
     */
    protected function guardStatusTransition(User $actor, Page $candidate, ?Page $original = null): void
    {
        $wasPublished = $original?->status === PageStatus::Published;
        $wasScheduled = $original?->status === PageStatus::Scheduled;
        $willBePublished = $candidate->status === PageStatus::Published;
        $willBeScheduled = $candidate->status === PageStatus::Scheduled;

        $wasExposed = $wasPublished || $wasScheduled;
        $willBeExposed = $willBePublished || $willBeScheduled;

        if ($willBeExposed && ! $wasExposed) {
            abort_unless($actor->can(Permissions::PAGES_PUBLISH), 403);

            if (! $candidate->isPublishable()) {
                throw ValidationException::withMessages([
                    'data.content' => 'Add page content before publishing or scheduling.',
                ]);
            }
        }

        // A scheduled page must stay publishable: the scheduler will make it
        // public without any further review.
        if ($willBeScheduled && ! $candidate->isPublishable()) {
            throw ValidationException::withMessages([
                'data.content' => 'Add page content before scheduling.',
            ]);
        }

        if ($wasExposed && ! $willBeExposed) {
            abort_unless($actor->can(Permissions::PAGES_PUBLISH), 403);
        }
    }

    /**
     * Record the publication lifecycle event for a saved page.
     *
     * The recorder derives the event from the before/after status pair, so
     * ordinary edits that do not touch publication produce no event.
     */
    protected function recordPublicationEvent(
        Page $page,
        ?string $beforeStatus,
        ?DateTimeInterface $beforePublicationDate,
        User $actor,
    ): void {
        app(PublicationRecorder::class)->recordStatusChange(
            $page,
            $beforeStatus,
            $page->status->value,
            $beforePublicationDate,
            $page->published_at,
            $actor,
        );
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
