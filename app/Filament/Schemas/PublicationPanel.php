<?php

namespace App\Filament\Schemas;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\People\PersonResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Committee;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\User;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Reviews\ReviewStatusResolver;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

/**
 * The "Publishing status" panel shown at the top of every publishable
 * record's edit form. It shows the saved state — status, review or
 * approval, timing — and whether the record is ready to publish, using
 * the same readiness checks the publish action enforces, so the panel
 * and the action can never disagree.
 */
final class PublicationPanel
{
    /**
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent  $record
     */
    public static function section(Model $record): Section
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
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent  $record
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
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent  $record
     */
    private static function statusLabel(Model $record): string
    {
        if ($record instanceof Page) {
            return $record->status?->label() ?? '—';
        }

        return $record->publication_status?->label() ?? '—';
    }

    /**
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent  $record
     */
    private static function reviewLabel(Model $record): string
    {
        if ($record instanceof InvestorDocument || $record instanceof Committee || $record instanceof GovernanceContent) {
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
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent  $record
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
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent  $record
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
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent  $record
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
