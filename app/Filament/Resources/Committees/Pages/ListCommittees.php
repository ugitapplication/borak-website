<?php

namespace App\Filament\Resources\Committees\Pages;

use App\Filament\Resources\Committees\CommitteeResource;
use App\Filament\Resources\CommitteeTypes\CommitteeTypeResource;
use App\Support\Permissions;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ListCommittees extends ListRecords
{
    protected static string $resource = CommitteeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manageTypes')
                ->label('Manage types')
                ->icon(Heroicon::OutlinedTag)
                ->url(CommitteeTypeResource::getUrl('index'))
                ->visible(fn (): bool => Auth::user()?->can(Permissions::COMMITTEE_TYPES_VIEW) ?? false),
            CreateAction::make(),
        ];
    }
}
