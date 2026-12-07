<?php

namespace App\Filament\Resources\Navigation\Pages;

use App\Filament\Resources\Navigation\NavigationItemResource;
use App\Livewire\NavigationTreeEditor;
use App\Models\NavigationItem;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

/**
 * The Menus screen: header and footer are two separate trees, not a
 * filter on one list, so each gets its own tab and its own editor.
 */
class ManageNavigation extends Page
{
    protected static string $resource = NavigationItemResource::class;

    protected static ?string $title = 'Navigation';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewOnSite')
                ->label('See it on the website')
                ->url(url('/'))
                ->openUrlInNewTab(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Menus')
                ->tabs([
                    Tab::make('Header')
                        ->label('Header menu')
                        ->schema([
                            Livewire::make(NavigationTreeEditor::class, [
                                'location' => NavigationItem::LOCATION_HEADER,
                            ]),
                        ]),
                    Tab::make('Footer')
                        ->label('Footer menu')
                        ->schema([
                            Livewire::make(NavigationTreeEditor::class, [
                                'location' => NavigationItem::LOCATION_FOOTER,
                            ]),
                        ]),
                ])
                ->persistTabInQueryString(),
        ]);
    }
}
