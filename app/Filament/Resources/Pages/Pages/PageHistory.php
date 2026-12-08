<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Enums\ReviewDecision;
use App\Filament\Resources\Pages\PageResource;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\User;
use App\Support\Reviews\ReviewStatusResolver;
use App\Support\Revisions\ContentRevisionRestorer;
use App\Support\Revisions\RevisionComparer;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page as ResourcePage;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class PageHistory extends ResourcePage
{
    use InteractsWithRecord;

    protected static string $resource = PageResource::class;

    protected string $view = 'filament.resources.pages.pages.page-history';

    public ?int $compareFrom = null;

    public ?int $compareTo = null;

    public ?int $detailRevisionId = null;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        $revisions = $this->historyRevisions();
        $latestTwo = $revisions->take(2)->pluck('id')->values();

        $this->compareTo = $latestTwo->get(0);
        $this->compareFrom = $latestTwo->get(1) ?? $latestTwo->get(0);
        $this->detailRevisionId = $latestTwo->get(0);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Revision history';
    }

    public function getBreadcrumb(): string
    {
        return 'History';
    }

    protected function getHeaderActions(): array
    {
        /** @var Page $record */
        $record = $this->getRecord();

        // History is a log now (audit §4.3, Phase 2): Submit for review,
        // Approve and Request changes moved into the status card on the
        // edit page. Only the way back to the editor stays here.
        return [
            Action::make('edit')
                ->label('Edit page')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->url(fn (): string => PageResource::getUrl('edit', ['record' => $record]))
                ->visible(fn (): bool => Auth::user()?->can('update', $record) ?? false),
        ];
    }

    public function historyRevisions()
    {
        /** @var Page $record */
        $record = $this->getRecord();

        return $record->revisions()
            ->with(['author', 'reviews.reviewer'])
            ->orderByDesc('revision_number')
            ->get();
    }

    /**
     * The revision log in plain language (audit §4.5, Phase 4): one row
     * per revision — what happened, who did it, when — with the actual
     * change beside it. Nothing here changes what is recorded, only
     * how it is displayed.
     *
     * @return array<int, array{revision: ContentRevision, verb: string, change: ?string, when: string, actor: string, review: ?string}>
     */
    public function historyLog(): array
    {
        $revisions = $this->historyRevisions()->sortBy('revision_number')->values();

        $rows = [];

        foreach ($revisions as $index => $revision) {
            $rows[] = [
                'revision' => $revision,
                'verb' => $this->revisionVerb($revision),
                'change' => $index === 0 ? null : $this->changeBetween($revisions[$index - 1], $revision),
                'when' => $this->formatWhen($revision->created_at),
                'actor' => $this->actorLabel($revision->author),
                'review' => $this->latestReviewStatusFor($revision),
            ];
        }

        return array_reverse($rows);
    }

    public function revisionVerb(ContentRevision $revision): string
    {
        return match ($revision->origin) {
            ContentRevision::ORIGIN_CREATE => 'Created',
            ContentRevision::ORIGIN_SAVE => 'Saved edits',
            ContentRevision::ORIGIN_PENDING => 'Saved edits (not live yet)',
            ContentRevision::ORIGIN_RESTORE => $this->restoreVerb($revision),
            ContentRevision::ORIGIN_REVIEW_SUBMISSION => 'Submitted for review',
            default => str($revision->origin ?? '')->replace('_', ' ')->title()->toString(),
        };
    }

    public function revisionChange(ContentRevision $revision): ?string
    {
        $revisions = $this->historyRevisions()->sortBy('revision_number')->values();
        $index = $revisions->search(fn (ContentRevision $item): bool => $item->getKey() === $revision->getKey());

        if ($index === false || $index === 0) {
            return null;
        }

        return $this->changeBetween($revisions[$index - 1], $revision);
    }

    /**
     * Plain-language summary of what changed between two revisions, e.g.
     * "Title changed, 2 sections edited". Built from the stored
     * snapshots with the existing comparer — the stored "Summary: v1"
     * text is never shown.
     */
    public function changeBetween(ContentRevision $from, ContentRevision $to): string
    {
        $comparison = app(RevisionComparer::class)->compare($from, $to);

        $parts = [];

        foreach ($comparison['fields'] as $field) {
            $parts[] = $field['label'].' changed';
        }

        $blocks = $comparison['blocks'] ?? [];
        $added = count($blocks['added'] ?? []);
        $removed = count($blocks['removed'] ?? []);
        $modified = count($blocks['modified'] ?? []);

        if ($added > 0) {
            $parts[] = $added === 1 ? '1 section added' : $added.' sections added';
        }

        if ($removed > 0) {
            $parts[] = $removed === 1 ? '1 section removed' : $removed.' sections removed';
        }

        if ($modified > 0) {
            $parts[] = $modified === 1 ? '1 section edited' : $modified.' sections edited';
        }

        if (($blocks['order_changed'] ?? false) && ($blocks['reordered'] ?? []) === []) {
            $parts[] = 'Sections reordered';
        } elseif (! empty($blocks['reordered'])) {
            $parts[] = 'Sections reordered';
        }

        if ($parts === []) {
            return 'No content changed';
        }

        return implode(', ', $parts);
    }

    /**
     * "07 Dec, 04:12" — the stored time as the admin already sees it in
     * the old table and in the audit examples. No timezone shift: the
     * recorded timestamps are wall-clock values, and shifting them
     * would show 10:12 for an edit the editor made at 04:12.
     */
    public function formatWhen(mixed $date): string
    {
        if ($date === null) {
            return '—';
        }

        return $date->format('d M, H:i');
    }

    public function actorLabel(?User $author): string
    {
        if ($author === null) {
            return 'System';
        }

        if (Auth::id() !== null && $author->getKey() === Auth::id()) {
            return 'You';
        }

        return $author->name ?? 'System';
    }

    public function reviewVerb(ContentReview $event): string
    {
        return match ($event->decision) {
            ReviewDecision::Submitted => 'submitted for review',
            ReviewDecision::Approved => 'approved',
            ReviewDecision::ChangesRequested => 'asked for changes',
            ReviewDecision::Withdrawn => 'withdrew it from review',
            default => strtolower($event->decision?->label() ?? 'reviewed'),
        };
    }

    /**
     * The version a restore came from, read from the recorded summary
     * ("Restored from revision #2.") — the restorer does not store a
     * base revision id, so the number in the summary is the link.
     */
    public function restoreSourceRevision(ContentRevision $revision): ?ContentRevision
    {
        if (! preg_match('/revision #(\d+)/', (string) $revision->summary, $matches)) {
            return null;
        }

        return $this->historyRevisions()->firstWhere('revision_number', (int) $matches[1]);
    }

    public function restoreVerb(ContentRevision $revision): string
    {
        $source = $this->restoreSourceRevision($revision);

        if ($source === null) {
            return 'Restored an earlier version';
        }

        return 'Restored from '.$this->formatWhen($source->created_at);
    }

    /**
     * The honest Restore confirmation (audit §4.5): it names the version
     * being restored — the target revision's own date — and what happens
     * to the edits since then.
     */
    public function restoreConfirmation(ContentRevision $revision): string
    {
        $when = $revision->created_at !== null ? $this->formatWhen($revision->created_at) : 'an earlier version';

        return 'This replaces the current content with the version from '.$when.'. Your edits since then will be saved as a new revision first — nothing is lost.';
    }

    /**
     * Plain text of a compared field value, with HTML tags stripped so
     * the compare view shows words, not tags.
     */
    public function plainFieldText(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        }

        if (! is_scalar($value)) {
            return '';
        }

        $text = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/', ' ', $text) ?? '');
    }

    /**
     * Split plain text into sentences, marking the ones the other side
     * does not have so the compare view can highlight them.
     *
     * @return array<int, array{text: string, changed: bool}>
     */
    public function sentenceSegments(string $text, string $other): array
    {
        $sentences = preg_split('/(?<=[.!?])\s+/', trim($text)) ?: [];
        $otherSentences = preg_split('/(?<=[.!?])\s+/', trim($other)) ?: [];

        $segments = [];

        foreach ($sentences as $sentence) {
            $sentence = trim($sentence);

            if ($sentence === '') {
                continue;
            }

            $segments[] = [
                'text' => $sentence,
                'changed' => ! in_array($sentence, $otherSentences, true),
            ];
        }

        return $segments;
    }

    /**
     * The changed fields of the current comparison with before/after
     * text split into sentences for highlighting.
     *
     * @return array<int, array{label: string, from: array<int, array{text: string, changed: bool}>, to: array<int, array{text: string, changed: bool}>}>
     */
    public function comparedFields(): array
    {
        $comparison = $this->comparison();

        if ($comparison === null) {
            return [];
        }

        $fields = [];

        foreach ($comparison['fields'] as $field) {
            $fromText = $this->plainFieldText($field['from']);
            $toText = $this->plainFieldText($field['to']);

            $fields[] = [
                'label' => $field['label'],
                'from' => $this->sentenceSegments($fromText, $toText),
                'to' => $this->sentenceSegments($toText, $fromText),
            ];
        }

        return $fields;
    }

    public function reviewEvents()
    {
        /** @var Page $record */
        $record = $this->getRecord();

        return $record->reviews()
            ->with(['reviewer', 'revision'])
            ->orderByDesc('id')
            ->get();
    }

    public function reviewStatus(): array
    {
        /** @var Page $record */
        $record = $this->getRecord();

        return app(ReviewStatusResolver::class)->forRecord($record);
    }

    public function selectedRevision(): ?ContentRevision
    {
        if ($this->detailRevisionId === null) {
            return null;
        }

        return $this->historyRevisions()->firstWhere('id', $this->detailRevisionId);
    }

    public function comparison(): ?array
    {
        if ($this->compareFrom === null || $this->compareTo === null) {
            return null;
        }

        $revisions = $this->historyRevisions()->keyBy('id');
        $from = $revisions->get($this->compareFrom);
        $to = $revisions->get($this->compareTo);

        if (! $from instanceof ContentRevision || ! $to instanceof ContentRevision) {
            return null;
        }

        return app(RevisionComparer::class)->compare($from, $to);
    }

    public function approvedRevisionNumber(): ?int
    {
        /** @var Page $record */
        $record = $this->getRecord();

        $event = $record->reviews()
            ->where('decision', ReviewDecision::Approved->value)
            ->with('revision')
            ->latest('id')
            ->first();

        return $event?->revision?->revision_number;
    }

    public function latestReviewStatusFor(ContentRevision $revision): ?string
    {
        $decision = $revision->reviews()->latest('id')->first()?->decision;

        return $decision?->label();
    }

    public function restoreRevision(int $revisionId): void
    {
        /** @var Page $record */
        $record = $this->getRecord();
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);
        abort_unless($actor->can('update', $record), 403);

        $revision = ContentRevision::query()
            ->where('revisionable_type', $record->getMorphClass())
            ->where('revisionable_id', $record->getKey())
            ->whereKey($revisionId)
            ->firstOrFail();

        try {
            app(ContentRevisionRestorer::class)->restore($revision, $actor);
        } catch (\Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        }

        Notification::make()->title('Revision restored. A new revision was recorded.')->success()->send();
        $this->redirect(PageResource::getUrl('history', ['record' => $record->fresh()]));
    }

    public function viewRevision(int $revisionId): void
    {
        $this->detailRevisionId = $revisionId;
    }

    public function restoreRevisionAction(): Action
    {
        return Action::make('restoreRevision')
            ->label('Restore this revision')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Restore this version')
            ->modalDescription('This replaces the current content with the selected version. Your edits since then will be saved as a new revision first — nothing is lost.')
            ->action(function (array $arguments): void {
                /** @var Page $record */
                $record = $this->getRecord();
                $actor = Auth::user();

                abort_unless($actor instanceof User, 403);
                abort_unless($actor->can('update', $record), 403);

                $revisionId = $arguments['revision'] ?? null;
                $revision = ContentRevision::query()
                    ->where('revisionable_type', $record->getMorphClass())
                    ->where('revisionable_id', $record->getKey())
                    ->whereKey($revisionId)
                    ->firstOrFail();

                try {
                    app(ContentRevisionRestorer::class)->restore($revision, $actor);
                } catch (\Throwable $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();

                    return;
                }

                Notification::make()->title('Revision restored. A new revision was recorded.')->success()->send();
                $this->redirect(PageResource::getUrl('history', ['record' => $record->fresh()]));
            });
    }
}
