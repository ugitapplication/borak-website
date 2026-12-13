<?php

namespace App\Filament\Schemas;

use App\Enums\ReviewDecision;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\People\PersonResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Committee;
use App\Models\ContentReview;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\Page;
use App\Models\Person;
use App\Models\PopupNotice;
use App\Models\Project;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Reviews\ReviewService;
use App\Support\Reviews\ReviewStatusResolver;
use App\Support\Reviews\ReviewWorkflowException;
use App\Support\Roles;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

/**
 * The status card at the top of a Page or Person edit form (audit §4.3): one
 * card, one sentence, one button. It always says both halves — what
 * visitors see, and what is not live yet — and the status changes only
 * through the card's single primary action, never through a form field.
 * Options the editor cannot use are never shown; the card names the
 * person who can instead. The permission model itself does not change.
 *
 * The other publishable resources still use the older "Saved state"
 * panel (legacySection below) — Phase 2 of the Pages rebuild covered
 * Pages; the Leadership rebuild extends the card to Person as well.
 */
final class PublicationPanel
{
    /**
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     */
    public static function section(Model $record): Section
    {
        if ($record instanceof Page || $record instanceof Person) {
            return self::statusCard($record);
        }

        return self::legacySection($record);
    }

    /**
     * The one-status card for a Page or a Person: the sentence, then the
     * single primary action for the current state, the reviewer actions
     * while the record is in review, and the text links (Withdraw, Take
     * down, History). Saving never happens here — the Save button does
     * that — but the publish/submit actions save the form first, so an
     * editor never publishes something they have not saved yet.
     */
    private static function statusCard(Page|Person $record): Section
    {
        // No heading: the demo card is the text and the button, and the
        // card carries the demo-match scope class for its styling.
        return Section::make('')
            ->columnSpanFull()
            ->extraAttributes(['class' => 'borak-status-card'])
            ->schema([
                Placeholder::make('status_card')
                    ->hiddenLabel()
                    // Evaluated at render, from a fresh read — the schema
                    // is built before a save runs in the same request, so
                    // a state captured at build time would still show the
                    // old state right after saving.
                    ->content(function () use ($record): HtmlString {
                        $fresh = $record->fresh() ?? $record;

                        return new HtmlString(self::cardHtml(self::cardState($fresh)));
                    }),
            ])
            ->footer(self::cardActions($record));
    }

    /**
     * The card sentence, as HTML: a dot, then one bold sentence (the
     * state name joined to the first line), then the remaining lines as
     * sub-sentences. Nothing the state machine says is lost — the lines
     * only move from separate paragraphs into the demo layout. States
     * that need someone to act (draft, in review, approval outdated)
     * carry the amber mark; the rest are green.
     *
     * @param  array{state: string, lines: array<int, string>, note: ?string}  $state
     */
    private static function cardHtml(array $state): string
    {
        $title = $state['state'];

        $lines = $state['lines'];

        if ($lines !== []) {
            $title .= ' — '.array_shift($lines);
        }

        if ($state['note'] !== null) {
            $lines[] = $state['note'];
        }

        $warn = in_array($state['state'], ['Draft', 'In review', 'Approval outdated'], true);

        $html = '<div class="borak-status'.($warn ? ' borak-status--warn' : '').'">';
        $html .= '<span class="borak-status-dot"></span>';
        $html .= '<div class="borak-status-text">';
        $html .= '<p class="borak-status-title">'.e($title).'</p>';

        foreach ($lines as $line) {
            $html .= '<p class="borak-status-sub">'.e($line).'</p>';
        }

        $html .= '</div></div>';

        return $html;
    }

    /**
     * The five states of the §4.3 state machine, as the card shows them.
     * A Page is a "page"; a Person is a "record" — the sentences read
     * the same either way, only the noun changes.
     *
     * @return array{state: string, lines: array<int, string>, note: ?string}
     */
    private static function cardState(Page|Person $record): array
    {
        $actor = Auth::user();
        $noun = self::recordNoun($record);
        $summary = app(ReviewStatusResolver::class)->forRecord($record);

        $events = ContentReview::query()
            ->where('reviewable_type', $record->getMorphClass())
            ->where('reviewable_id', $record->getKey())
            ->with('reviewer')
            ->latest('id')
            ->get();

        $submitted = $events->first(fn (ContentReview $event): bool => $event->decision === ReviewDecision::Submitted);
        $approved = $events->first(fn (ContentReview $event): bool => $event->decision === ReviewDecision::Approved);
        $changesRequested = $events->first(fn (ContentReview $event): bool => $event->decision === ReviewDecision::ChangesRequested);

        $liveAt = self::dhakaDate($record->published_at);
        $canPublish = $actor instanceof User && $actor->can('publish', $record);
        $publisher = $canPublish ? null : self::publisherName($actor instanceof User ? $actor : null, $record);

        // Live with unpublished edits.
        if ($record->isChanged()) {
            $lines = [
                'Visitors see the version from '.$liveAt.'.',
                'Your edits are not live yet.',
            ];

            // The approval covered the live version, not these edits: say
            // plainly that the edits need a reviewer's OK again, instead
            // of leaving the editor to guess why Publish is not offered.
            if ($record->requires_review && ! app(ReviewIntegrity::class)->publicationAllowed($record)) {
                $lines[] = 'These edits need a reviewer’s OK before they can go live.';
            }

            return [
                'state' => 'Edits pending',
                'lines' => $lines,
                'note' => $publisher === null
                    ? null
                    : 'Only '.$publisher.' can publish these edits — ask them, or press Submit for review.',
            ];
        }

        // Waiting for a reviewer. A live page can be in review too — the
        // card says both halves instead of picking one.
        if ($summary['status'] === ReviewStatusResolver::IN_REVIEW) {
            $lines = $record->isPublished()
                ? ['Live since '.$liveAt.'. Visitors see this version.']
                : ['Only you can see this '.$noun.'.'];

            $lines[] = 'Waiting for a reviewer. '.self::sentByLine($submitted, $actor).' on '.self::dhakaDate($submitted?->created_at).'.';

            return [
                'state' => 'In review',
                'lines' => $lines,
                'note' => null,
            ];
        }

        // Live. A page published by an approver carries a current
        // approval (publishing stamps one), so this must come before
        // the Approved branches below — otherwise every approver-
        // published page would read "Approved ... Ready to go live."
        // with a bogus "Only ... can publish" note, instead of
        // "Live since ... Visitors see this version."
        if ($record->isPublished()) {
            return [
                'state' => 'Published',
                'lines' => [
                    'Live since '.$liveAt.'. Visitors see this version.',
                ],
                'note' => null,
            ];
        }

        // Approved and the approval still covers the current content.
        if ($summary['status'] === ReviewStatusResolver::APPROVED && $summary['current']) {
            return [
                'state' => 'Approved',
                'lines' => [
                    'Approved by '.self::reviewerName($approved).', '.self::dhakaDate($approved?->created_at).'. Ready to go live.',
                ],
                'note' => $publisher === null
                    ? null
                    : 'Only '.$publisher.' can publish this '.$noun.' — ask them.',
            ];
        }

        // Approved once, but the content changed since — the approval no
        // longer covers what would go live.
        if ($summary['status'] === ReviewStatusResolver::APPROVED && $record->requires_review) {
            return [
                'state' => 'Approval outdated',
                'lines' => [
                    'Approved by '.self::reviewerName($approved).', '.self::dhakaDate($approved?->created_at).', but the content changed since — it needs approval again.',
                ],
                'note' => null,
            ];
        }

        if ($record->isScheduled()) {
            return [
                'state' => 'Scheduled',
                'lines' => [
                    'Scheduled to go live on '.$liveAt.' (Dhaka). Visitors cannot see it yet.',
                ],
                'note' => $publisher === null
                    ? null
                    : 'Only '.$publisher.' can publish this '.$noun.' early — ask them.',
            ];
        }

        $lines = ['Only you can see this '.$noun.'.'];

        if ($record->requires_review) {
            $lines[0] .= ' It needs a reviewer’s OK before it can go live.';
        }

        if ($changesRequested !== null) {
            $feedback = ' '.self::reviewerName($changesRequested).' asked for changes on '.self::dhakaDate($changesRequested->created_at).'.';

            if (filled($changesRequested->comments)) {
                $feedback .= ' “'.$changesRequested->comments.'”';
            }

            $lines[] = trim($feedback);
        }

        return [
            'state' => 'Draft',
            'lines' => $lines,
            'note' => ! $record->requires_review && $publisher !== null
                ? 'Only '.$publisher.' can publish this '.$noun.' — ask them, or press Submit for review.'
                : null,
        ];
    }

    /**
     * The noun the card uses for the record: a Page is a "page", a
     * Person is a "record" (the admin calls it a leadership record).
     */
    private static function recordNoun(Page|Person $record): string
    {
        return $record instanceof Page ? 'page' : 'record';
    }

    /**
     * The card's actions: one candidate action per state, each shown
     * only while its state is current. Visibility is a closure evaluated
     * at render — not a build-time list — so the card shows the right
     * button immediately after a save or a status action in the same
     * request. Anything the editor cannot use is left out entirely.
     *
     * @return array<int, Action>
     */
    private static function cardActions(Page|Person $record): array
    {
        return [
            self::publishAction($record)
                ->visible(fn (): bool => in_array(self::primaryActionKind($record), ['publish', 'publish_now'], true)),
            self::publishChangesAction($record)
                ->visible(fn (): bool => self::primaryActionKind($record) === 'publish_changes'),
            self::submitAction($record)
                ->visible(fn (): bool => self::primaryActionKind($record) === 'submit'),
            self::approveAction($record)
                ->visible(fn (): bool => self::inReviewActionVisible($record, 'approve')),
            self::requestChangesAction($record)
                ->visible(fn (): bool => self::inReviewActionVisible($record, 'request_changes')),
            self::withdrawAction($record)
                ->visible(fn (): bool => self::inReviewActionVisible($record, 'withdraw')),
            self::unpublishAction($record)
                ->visible(fn (): bool => self::unpublishVisible($record)),
            Action::make('status_history')
                ->label('History')
                ->link()
                ->url(fn (): string => self::historyUrl($record)),
        ];
    }

    /**
     * Which single primary action the state machine wants right now
     * (§4.3): publish, publish_now, publish_changes, submit, or null
     * when the state has no primary action or the editor may use none
     * of them. Read from a fresh record so a save in the same request
     * is reflected immediately.
     */
    private static function primaryActionKind(Page|Person $record): ?string
    {
        $fresh = $record->fresh() ?? $record;
        $actor = Auth::user();
        $actor = $actor instanceof User ? $actor : null;
        $summary = app(ReviewStatusResolver::class)->forRecord($fresh);

        $canPublish = $actor !== null && $actor->can('publish', $fresh);
        $canSubmit = $actor !== null && $actor->can('submitReview', $fresh);

        if ($fresh->isChanged()) {
            $allowed = app(ReviewIntegrity::class)->publicationAllowed($fresh);

            if ($allowed && $canPublish) {
                return 'publish_changes';
            }

            if (! $allowed && $canSubmit) {
                return 'submit';
            }

            return $canPublish ? 'publish_changes' : null;
        }

        if ($summary['status'] === ReviewStatusResolver::IN_REVIEW) {
            return null;
        }

        if ($fresh->isScheduled()) {
            return $canPublish ? 'publish_now' : null;
        }

        if ($summary['status'] === ReviewStatusResolver::APPROVED && $summary['current']) {
            return $canPublish ? 'publish' : null;
        }

        if ($fresh->isPublished()) {
            return null;
        }

        if ($fresh->requires_review) {
            if ($canSubmit) {
                return 'submit';
            }

            return $canPublish ? 'publish' : null;
        }

        if ($canPublish) {
            return 'publish';
        }

        return $canSubmit ? 'submit' : null;
    }

    /**
     * The reviewer actions, visible only while the page is in review
     * and only to the people who may use them.
     */
    private static function inReviewActionVisible(Page|Person $record, string $which): bool
    {
        $fresh = $record->fresh() ?? $record;
        $actor = Auth::user();

        if (! $actor instanceof User) {
            return false;
        }

        $summary = app(ReviewStatusResolver::class)->forRecord($fresh);

        if ($summary['status'] !== ReviewStatusResolver::IN_REVIEW) {
            return false;
        }

        return match ($which) {
            'approve' => $actor->can('approveReview', $fresh),
            'request_changes' => $actor->can('requestChanges', $fresh),
            'withdraw' => self::canWithdraw($fresh, $actor),
            default => false,
        };
    }

    private static function unpublishVisible(Page|Person $record): bool
    {
        $fresh = $record->fresh() ?? $record;
        $actor = Auth::user();

        return $fresh->isPublished()
            && ! ($fresh instanceof Page && $fresh->isHomepage())
            && $actor instanceof User
            && $actor->can('unpublish', $fresh);
    }

    private static function publishAction(Page|Person $record): Action
    {
        $noun = self::recordNoun($record);

        return Action::make('publish')
            // One action, two labels: a scheduled page publishes early
            // with "Publish now", a draft with "Publish".
            ->label(fn (): string => $record->isScheduled() ? 'Publish now' : 'Publish')
            ->icon(Heroicon::OutlinedRocketLaunch)
            ->color('primary')
            ->requiresConfirmation()
            ->modalDescription(fn (): string => $record->isScheduled()
                ? 'This '.$noun.' is scheduled. Publishing now ignores the scheduled time and makes it public immediately. Unsaved changes will be saved first.'
                : 'The '.$noun.' will become publicly accessible immediately. Unsaved changes will be saved first.')
            ->action(function ($livewire): void {
                $livewire->save(shouldRedirect: false, shouldSendSavedNotification: false);

                $actor = Auth::user();
                abort_unless($actor instanceof User, 403);

                try {
                    app(PublicationService::class)->publish($livewire->getRecord(), $actor);
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->danger()
                        ->title('Publication blocked')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->send();

                    return;
                }

                $livewire->refreshAfterStatusChange();
            });
    }

    private static function publishChangesAction(Page|Person $record): Action
    {
        return Action::make('publish_changes')
            ->label('Publish changes')
            ->icon(Heroicon::OutlinedRocketLaunch)
            ->color('primary')
            ->requiresConfirmation()
            ->modalDescription('The pending edits will replace the live content immediately. The previous version stays in History. Unsaved changes will be saved first.')
            ->action(function ($livewire): void {
                $livewire->save(shouldRedirect: false, shouldSendSavedNotification: false);

                $actor = Auth::user();
                abort_unless($actor instanceof User, 403);

                try {
                    app(PublicationService::class)->publishChanges($livewire->getRecord(), $actor);
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->danger()
                        ->title('Publication blocked')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->send();

                    return;
                }

                $livewire->refreshAfterStatusChange();
            });
    }

    private static function submitAction(Page|Person $record): Action
    {
        return Action::make('submitForReview')
            ->label('Submit for review')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('primary')
            ->form([
                TextInput::make('summary')
                    ->label('Summary (optional)')
                    ->maxLength(500),
            ])
            ->action(function (array $data, $livewire): void {
                $livewire->save(shouldRedirect: false, shouldSendSavedNotification: false);

                $actor = Auth::user();
                abort_unless($actor instanceof User, 403);

                try {
                    app(ReviewService::class)->submit($livewire->getRecord(), $actor, $data['summary'] ?? null);
                } catch (ReviewWorkflowException $exception) {
                    Notification::make()->title($exception->getMessage())->warning()->send();

                    return;
                }

                Notification::make()->title('Submitted for review.')->success()->send();
                $livewire->refreshAfterStatusChange();
            });
    }

    private static function approveAction(Page|Person $record): Action
    {
        return Action::make('approve')
            ->label('Approve')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription('Approves the exact submitted revision. Publication remains a separate action.')
            ->form([
                TextInput::make('comments')
                    ->label('Comments (optional)')
                    ->maxLength(500),
            ])
            ->action(function (array $data, $livewire): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User, 403);

                try {
                    app(ReviewService::class)->approve($livewire->getRecord(), $actor, $data['comments'] ?? null);
                } catch (ReviewWorkflowException $exception) {
                    Notification::make()->title($exception->getMessage())->warning()->send();

                    return;
                }

                Notification::make()->title('Revision approved.')->success()->send();
                $livewire->getRecord()->refresh();
            });
    }

    private static function requestChangesAction(Page|Person $record): Action
    {
        return Action::make('requestChanges')
            ->label('Request changes')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->form([
                Textarea::make('comments')
                    ->label('Feedback')
                    ->required()
                    ->rows(4),
            ])
            ->action(function (array $data, $livewire): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User, 403);

                try {
                    app(ReviewService::class)->requestChanges($livewire->getRecord(), $actor, (string) ($data['comments'] ?? ''));
                } catch (ReviewWorkflowException $exception) {
                    Notification::make()->title($exception->getMessage())->warning()->send();

                    return;
                }

                Notification::make()->title('Changes requested.')->success()->send();
                $livewire->getRecord()->refresh();
            });
    }

    /**
     * In review, the submitter takes the page back as a text link, not
     * a button — withdrawing is an undo, not the primary action.
     */
    private static function withdrawAction(Page|Person $record): Action
    {
        return Action::make('withdraw')
            ->label('Withdraw')
            ->link()
            ->requiresConfirmation()
            ->modalHeading('Withdraw from review?')
            ->modalDescription('The reviewer will no longer see this as waiting for a decision. You can submit it again later.')
            ->action(function ($livewire): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User, 403);

                try {
                    app(ReviewService::class)->withdraw($livewire->getRecord(), $actor);
                } catch (ReviewWorkflowException $exception) {
                    Notification::make()->title($exception->getMessage())->warning()->send();

                    return;
                }

                Notification::make()->title('Withdrawn from review.')->success()->send();
                $livewire->getRecord()->refresh();
            });
    }

    /**
     * Taking a record down is a text link, not a button next to Publish.
     * The confirmation says what visitors will see instead: for a page
     * the address shows a "not found" page, because the public route
     * 404s a page that is not published; for a person the record simply
     * leaves the public leadership module.
     */
    private static function unpublishAction(Page|Person $record): Action
    {
        $noun = self::recordNoun($record);

        return Action::make('unpublish')
            ->label('Take this '.$noun.' down')
            ->link()
            ->requiresConfirmation()
            ->modalHeading('Take this '.$noun.' down?')
            ->modalDescription($record instanceof Page
                ? 'Visitors will no longer see this page — its address will show a "not found" page instead. The page stays saved as a draft.'
                : 'Visitors will no longer see this record in the public leadership module. The record stays saved as a draft.')
            ->action(function ($livewire): void {
                $livewire->save(shouldRedirect: false, shouldSendSavedNotification: false);

                $actor = Auth::user();
                abort_unless($actor instanceof User, 403);

                try {
                    app(PublicationService::class)->unpublish($livewire->getRecord(), $actor);
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->danger()
                        ->title('Publication blocked')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->send();

                    return;
                }

                $livewire->refreshAfterStatusChange();
            });
    }

    /**
     * Only the person who submitted the record for review (or a Super
     * Admin) may withdraw it — the same rule ReviewService enforces.
     */
    private static function canWithdraw(Page|Person $record, User $actor): bool
    {
        if (! $actor->can('submitReview', $record)) {
            return false;
        }

        if ($actor->hasRole(Roles::SUPER_ADMIN)) {
            return true;
        }

        $submitted = ContentReview::query()
            ->where('reviewable_type', $record->getMorphClass())
            ->where('reviewable_id', $record->getKey())
            ->where('decision', ReviewDecision::Submitted)
            ->latest('id')
            ->first();

        return $submitted !== null && $submitted->reviewer_id === $actor->getKey();
    }

    /**
     * "You sent this" when the current user submitted it, otherwise the
     * submitter's name — the card always says who is waiting on whom.
     */
    private static function sentByLine(?ContentReview $submitted, mixed $actor): string
    {
        if ($submitted === null) {
            return 'Sent';
        }

        if ($actor instanceof User && $submitted->reviewer_id === $actor->getKey()) {
            return 'You sent this';
        }

        return ($submitted->reviewer?->name ?? 'Someone').' sent this';
    }

    private static function reviewerName(?ContentReview $event): string
    {
        return $event?->reviewer?->name ?? 'A reviewer';
    }

    /**
     * A person who holds the publish permission for this record's
     * resource — never a role name, and never the editor themselves
     * (they are the one who cannot publish). The permission model does
     * not change; only its presentation does.
     */
    private static function publisherName(?User $actor, Page|Person $record): ?string
    {
        $permission = $record instanceof Page ? Permissions::PAGES_PUBLISH : Permissions::PEOPLE_PUBLISH;

        $publisher = User::query()
            ->permission($permission)
            ->when($actor !== null, fn ($query) => $query->whereKeyNot($actor->getKey()))
            ->orderBy('name')
            ->first();

        return $publisher?->name;
    }

    /**
     * Times are stored as UTC and shown as the wall-clock time the
     * administrator chose, in the publication timezone (Asia/Dhaka).
     */
    private static function dhakaDate(mixed $date): ?string
    {
        return $date?->copy()
            ->setTimezone(config('publishing.timezone'))
            ->format('d M Y, H:i');
    }

    /**
     * The "Saved state" panel for the other publishable resources. It
     * shows the saved state — status, review or approval, timing — and
     * whether the record is ready to publish, using the same readiness
     * checks the publish action enforces, so the panel and the action
     * can never disagree. Unchanged by the Pages rebuild.
     */
    private static function legacySection(Model $record): Section
    {
        return Section::make('Saved state')
            ->description('What visitors see right now. Change it in Publishing below.')
            ->columnSpanFull()
            ->schema([
                Placeholder::make('publishing_status')
                    ->label('Status')
                    ->content(fn (): string => self::statusLabel($record)),
                Placeholder::make('publishing_review')
                    ->label($record instanceof InvestorDocument || $record instanceof Committee ? 'Approval' : 'Review')
                    ->content(fn (): string => self::reviewLabel($record)),
                Placeholder::make('publishing_timing')
                    ->label('Timing')
                    ->content(fn (): string => self::timingLabel($record)),
                Placeholder::make('publishing_readiness')
                    ->label('Publication')
                    ->content(fn (): string => self::readinessLabel($record)),
                Placeholder::make('publishing_pending')
                    ->label('Pending edits')
                    ->visible(fn (): bool => method_exists($record, 'isChanged') && $record->isChanged())
                    ->content(fn (): string => self::pendingLabel($record)),
                Placeholder::make('publishing_review_link')
                    ->label('Review')
                    ->visible(fn (): bool => ($record instanceof Page || $record instanceof Project || $record instanceof Person)
                        && app(ReviewIntegrity::class)->requiresReview($record))
                    ->content(fn (): HtmlString => new HtmlString(
                        '<a href="'.e(self::historyUrl($record)).'" class="font-medium text-primary-600 underline hover:text-primary-500">Go to review &rarr;</a>',
                    )),
            ])
            ->columns(4);
    }

    /**
     * The History page for this record — the review workflow lives
     * there (Submit for review, Approve, Request changes).
     *
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     */
    private static function historyUrl(Model $record): string
    {
        return match (true) {
            $record instanceof Page => PageResource::getUrl('history', ['record' => $record]),
            $record instanceof Project => ProjectResource::getUrl('history', ['record' => $record]),
            $record instanceof Person => PersonResource::getUrl('history', ['record' => $record]),
            default => '#',
        };
    }

    /**
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     */
    private static function statusLabel(Model $record): string
    {
        if ($record instanceof Page) {
            return $record->status?->label() ?? '—';
        }

        return $record->publication_status?->label() ?? '—';
    }

    /**
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     */
    private static function reviewLabel(Model $record): string
    {
        if ($record instanceof InvestorDocument || $record instanceof Committee || $record instanceof GovernanceContent || $record instanceof PopupNotice) {
            return $record->isApproved() ? 'Approved' : 'Awaiting approval';
        }

        $summary = app(ReviewStatusResolver::class)->forRecord($record);

        // An approval sticks to the exact content it was given on. Once
        // the content changes, the panel must say so plainly instead of
        // still showing "Approved" for content nobody approved.
        if ($summary['status'] === ReviewStatusResolver::APPROVED && ! $summary['current']) {
            return 'Approval outdated — the content changed since approval.';
        }

        return $summary['label'];
    }

    /**
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     */
    private static function timingLabel(Model $record): string
    {
        // Times are entered in the publication timezone (Asia/Dhaka) and
        // stored as UTC; the panel must show the time the administrator
        // chose, labelled, never a bare UTC value masquerading as local.
        $at = $record->published_at?->copy()
            ->setTimezone(config('publishing.timezone'))
            ->format('d M Y, H:i');

        if ($at === null) {
            return '—';
        }

        if ($record->isScheduled()) {
            return 'Publishes '.$at.' (Dhaka)';
        }

        if ($record->isChanged()) {
            return 'Live since '.$at.' (Dhaka) — edits pending, press Publish changes';
        }

        if ($record->isPublished()) {
            return 'Published '.$at.' (Dhaka)';
        }

        return '—';
    }

    /**
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     */
    private static function readinessLabel(Model $record): string
    {
        // A Changed record IS published — the live site still shows the
        // old content. Saying "Already published" here would hide the
        // pending edits, so Changed gets its own label and next action.
        if ($record->isChanged()) {
            return 'Live with unpublished edits — press Publish changes';
        }

        if ($record->isPublished()) {
            return 'Already published';
        }

        $actor = Auth::user();

        if (! $actor instanceof User) {
            return '—';
        }

        $blockers = app(PublicationService::class)->readiness($record, $actor);

        if ($blockers === []) {
            return 'Ready to publish';
        }

        $label = 'Blocked: '.$blockers[0];

        if (count($blockers) > 1) {
            $label .= ' (+'.(count($blockers) - 1).' more)';
        }

        return $label;
    }

    /**
     * What the pending edits are waiting on: the same readiness checks
     * Publish changes enforces, read against the pending revision, so
     * the panel says "ready" exactly when the action would succeed.
     *
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     */
    private static function pendingLabel(Model $record): string
    {
        $actor = Auth::user();

        if (! $actor instanceof User) {
            return 'Unpublished edits are waiting.';
        }

        $blockers = app(PublicationService::class)->readiness($record, $actor);

        if ($blockers === []) {
            return 'Unpublished edits are waiting — ready to publish.';
        }

        $label = 'Unpublished edits are waiting — blocked: '.$blockers[0];

        if (count($blockers) > 1) {
            $label .= ' (+'.(count($blockers) - 1).' more)';
        }

        return $label;
    }
}
