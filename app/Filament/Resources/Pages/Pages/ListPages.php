<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Support\Permissions;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        $homepage = Page::query()->homepage()->first();

        return [
            Action::make('homepage')
                ->label($homepage instanceof Page ? 'Edit homepage' : 'Create homepage')
                ->icon(Heroicon::OutlinedHome)
                ->color('gray')
                ->url($homepage instanceof Page
                    ? PageResource::getUrl('edit', ['record' => $homepage])
                    : PageResource::getUrl('create', ['homepage' => 1]))
                ->visible(fn (): bool => $homepage instanceof Page
                    ? Gate::allows('update', $homepage)
                    : Auth::user()?->can(Permissions::PAGES_CREATE) === true
                        && Auth::user()?->can(Permissions::PAGES_PUBLISH) === true),
            CreateAction::make(),
        ];
    }
}
