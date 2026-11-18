<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Enums\ReviewDecision;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\ContentRevision;
use App\Models\Project;
use App\Models\User;
use App\Support\Reviews\ReviewService;
use App\Support\Reviews\ReviewStatusResolver;
use App\Support\Reviews\ReviewWorkflowException;
use App\Support\Revisions\ContentRevisionRestorer;
use App\Support\Revisions\RevisionComparer;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page as ResourcePage;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class ProjectHistory extends ResourcePage
{
    use InteractsWithRecord;

    protected static string $resource = ProjectResource::class;

    protected string $view = 'filament.resources.projects.pages.project-history';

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
        /** @var Project $record */
        $record = $this->getRecord();

        return [
            $this->submitForReviewAction(),
            $this->approveAction(),
            $this->requestChangesAction(),
            Action::make('edit')
                ->label('Edit project')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->url(fn (): string => ProjectResource::getUrl('edit', ['record' => $record]))
                ->visible(fn (): bool => Auth::user()?->can('update', $record) ?? false),
        ];
    }

    public function historyRevisions()
    {
        /** @var Project $record */
        $record = $this->getRecord();

        return $record->revisions()
            ->with(['author', 'reviews.reviewer'])
            ->orderByDesc('revision_number')
            ->get();
    }

    public function reviewEvents()
    {
        /** @var Project $record */
        $record = $this->getRecord();

        return $record->reviews()
            ->with(['reviewer', 'revision'])
            ->orderByDesc('id')
            ->get();
    }

    public function reviewStatus(): array
    {
        /** @var Project $record */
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
        /** @var Project $record */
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
        /** @var Project $record */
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
        $this->redirect(ProjectResource::getUrl('history', ['record' => $record->fresh()]));
    }

    public function viewRevision(int $revisionId): void
    {
        $this->detailRevisionId = $revisionId;
    }

    protected function submitForReviewAction(): Action
    {
        /** @var Project $record */
        $record = $this->getRecord();

        return Action::make('submitForReview')
            ->label('Submit for review')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('warning')
            ->visible(fn (): bool => Auth::user()?->can('submitReview', $record) ?? false)
            ->form([
                TextInput::make('summary')
                    ->label('Summary (optional)')
                    ->maxLength(500),
            ])
            ->action(function (array $data) use ($record): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User, 403);

                try {
                    app(ReviewService::class)->submit($record, $actor, $data['summary'] ?? null);
                } catch (ReviewWorkflowException $e) {
                    Notification::make()->title($e->getMessage())->warning()->send();

                    return;
                }

                Notification::make()->title('Submitted for review.')->success()->send();
                $this->redirect(ProjectResource::getUrl('history', ['record' => $record]));
            });
    }

    protected function approveAction(): Action
    {
        /** @var Project $record */
        $record = $this->getRecord();

        return Action::make('approve')
            ->label('Approve')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (): bool => Auth::user()?->can('approveReview', $record) ?? false)
            ->requiresConfirmation()
            ->modalDescription('Approves the exact submitted revision. Publication remains a separate action.')
            ->form([
                TextInput::make('comments')
                    ->label('Comments (optional)')
                    ->maxLength(500),
            ])
            ->action(function (array $data) use ($record): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User, 403);

                try {
                    app(ReviewService::class)->approve($record, $actor, $data['comments'] ?? null);
                } catch (ReviewWorkflowException $e) {
                    Notification::make()->title($e->getMessage())->warning()->send();

                    return;
                }

                Notification::make()->title('Revision approved.')->success()->send();
                $this->redirect(ProjectResource::getUrl('history', ['record' => $record]));
            });
    }

    protected function requestChangesAction(): Action
    {
        /** @var Project $record */
        $record = $this->getRecord();

        return Action::make('requestChanges')
            ->label('Request changes')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (): bool => Auth::user()?->can('requestChanges', $record) ?? false)
            ->form([
                Textarea::make('comments')
                    ->label('Feedback')
                    ->required()
                    ->rows(4),
            ])
            ->action(function (array $data) use ($record): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User, 403);

                try {
                    app(ReviewService::class)->requestChanges($record, $actor, (string) ($data['comments'] ?? ''));
                } catch (ReviewWorkflowException $e) {
                    Notification::make()->title($e->getMessage())->warning()->send();

                    return;
                }

                Notification::make()->title('Changes requested.')->success()->send();
                $this->redirect(ProjectResource::getUrl('history', ['record' => $record]));
            });
    }

    public function restoreRevisionAction(): Action
    {
        return Action::make('restoreRevision')
            ->label('Restore this revision')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Restore revision')
            ->modalDescription('This restores the selected content, media and structured relations as they were in that revision. A new revision will be created; publication state will not change.')
            ->action(function (array $arguments): void {
                /** @var Project $record */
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
                $this->redirect(ProjectResource::getUrl('history', ['record' => $record->fresh()]));
            });
    }
}
