<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Support\Permissions;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

/**
 * The admin dashboard: a morning briefing and a work queue, not a
 * report. Quick actions open the real forms — a cut-down draft form
 * on the dashboard would bypass required fields and the review flow,
 * so there is no Quick Draft (decision D-D6).
 */
class Dashboard extends BaseDashboard
{
    /**
     * Three columns on desktop: the main column is two-thirds (the
     * queue and the enquiries), the side column one-third (recent
     * activity). Mobile stays a single column in plan order.
     */
    public function getColumns(): int|array
    {
        return 3;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newPage')
                ->label('New page')
                ->icon(Heroicon::OutlinedDocumentPlus)
                ->visible(fn (): bool => auth()->user()?->can(Permissions::PAGES_CREATE) ?? false)
                ->url(PageResource::getUrl('create')),
            Action::make('newProject')
                ->label('New project')
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->visible(fn (): bool => auth()->user()?->can(Permissions::PROJECTS_CREATE) ?? false)
                ->url(ProjectResource::getUrl('create')),
            Action::make('viewEnquiries')
                ->label('View enquiries')
                ->icon(Heroicon::OutlinedInbox)
                ->visible(fn (): bool => auth()->user()?->can(Permissions::ENQUIRIES_VIEW) ?? false)
                ->url(EnquiryResource::getUrl('index')),
        ];
    }
}
