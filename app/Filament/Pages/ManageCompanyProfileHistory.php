<?php

namespace App\Filament\Pages;

use App\Enums\ReviewDecision;
use App\Models\CompanyProfile;
use App\Models\ContentRevision;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Reviews\ReviewService;
use App\Support\Reviews\ReviewStatusResolver;
use App\Support\Reviews\ReviewWorkflowException;
use App\Support\Revisions\ContentRevisionRestorer;
use App\Support\Revisions\RevisionComparer;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * Revision history and maker-checker actions for the singleton company
 * profile. The domain services own the rules; this page only presents them.
 */
class ManageCompanyProfileHistory extends Page
{
    protected static ?string $slug = 'company-profile/history';

    protected static ?string $title = 'Company profile revision history';

    protected static ?string $navigationLabel = 'Company profile history';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.resources.projects.pages.project-history';

    public ?int $compareFrom = null;

    public ?int $compareTo = null;

    public ?int $detailRevisionId = null;

    public ?CompanyProfile $profile = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can(Permissions::COMPANY_PROFILE_VIEW) ?? false;
    }

    public function mount(): void
    {
        $revisions = $this->historyRevisions();
        $latestTwo = $revisions->take(2)->pluck('id')->values();

        $this->compareTo = $latestTwo->get(0);
        $this->compareFrom = $latestTwo->get(1) ?? $latestTwo->get(0);
        $this->detailRevisionId = $latestTwo->get(0);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Company profile revision history';
    }

    public function getBreadcrumb(): string
    {
        return 'History';
    }

    public function getRecord(): CompanyProfile
    {
        return $this->profile ??= CompanyProfile::query()->firstOrFail();
    }

    protected function getHeaderActions(): array
    {
        $record = $this->getRecord();

        return [
            $this->submitForReviewAction($record),
            $this->approveAction($record),
            $this->requestChangesAction($record),
            Action::make('edit')
                ->label('Edit company profile')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->url(fn (): string => ManageCompanyProfile::getUrl())
                ->visible(fn (): bool => Auth::user()?->can('update', $record) ?? false),
        ];
    }

    public function historyRevisions()
    {
        return $this->getRecord()
            ->revisions()
            ->with(['author', 'reviews.reviewer'])
            ->orderByDesc('revision_number')
            ->get();
    }

    public function reviewEvents()
    {
        return $this->getRecord()
            ->reviews()
            ->with(['reviewer', 'revision'])
            ->orderByDesc('id')
            ->get();
    }

    public function reviewStatus(): array
    {
        return app(ReviewStatusResolver::class)->forRecord($this->getRecord());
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
        $event = $this->getRecord()
            ->reviews()
            ->where('decision', ReviewDecision::Approved->value)
            ->with('revision')
            ->latest('id')
            ->first();

        return $event?->revision?->revision_number;
    }

    public function latestReviewStatusFor(ContentRevision $revision): ?string
    {
        return $revision->reviews()->latest('id')->first()?->decision?->label();
    }

    public function restoreRevision(int $revisionId): void
    {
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
        $this->redirect(ManageCompanyProfileHistory::getUrl());
    }

    public function viewRevision(int $revisionId): void
    {
        $this->detailRevisionId = $revisionId;
    }

    protected function submitForReviewAction(CompanyProfile $record): Action
    {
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
                $this->redirect(ManageCompanyProfileHistory::getUrl());
            });
    }

    protected function approveAction(CompanyProfile $record): Action
    {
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
                $this->redirect(ManageCompanyProfileHistory::getUrl());
            });
    }

    protected function requestChangesAction(CompanyProfile $record): Action
    {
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
                $this->redirect(ManageCompanyProfileHistory::getUrl());
            });
    }
}
