<?php

namespace App\Filament\Schemas;

use App\Models\Committee;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\User;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\ReviewStatusResolver;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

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
            ])
            ->columns(4);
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
        if ($record->isScheduled()) {
            $at = $record->published_at?->format('d M Y, H:i');

            return $at !== null ? 'Publishes '.$at : '—';
        }

        if ($record->isPublished()) {
            $at = $record->published_at?->format('d M Y, H:i');

            return $at !== null ? 'Published '.$at : '—';
        }

        return '—';
    }

    /**
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent  $record
     */
    private static function readinessLabel(Model $record): string
    {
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
}
