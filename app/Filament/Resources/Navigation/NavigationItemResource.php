<?php

namespace App\Filament\Resources\Navigation;

use App\Filament\Resources\Navigation\Pages\CreateNavigationItem;
use App\Filament\Resources\Navigation\Pages\EditNavigationItem;
use App\Filament\Resources\Navigation\Pages\ListNavigationItems;
use App\Filament\Resources\Navigation\Schemas\NavigationItemForm;
use App\Filament\Resources\Navigation\Tables\NavigationItemsTable;
use App\Models\NavigationItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NavigationItemResource extends Resource
{
    protected static ?string $model = NavigationItem::class;

    protected static ?string $slug = 'navigation';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static ?string $navigationLabel = 'Navigation';

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 15;

    protected static ?string $recordTitleAttribute = 'label';

    protected static ?string $modelLabel = 'menu item';

    protected static ?string $pluralModelLabel = 'navigation';

    public static function form(Schema $schema): Schema
    {
        return NavigationItemForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NavigationItemsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['page', 'parent']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNavigationItems::route('/'),
            'create' => CreateNavigationItem::route('/create'),
            'edit' => EditNavigationItem::route('/{record}/edit'),
        ];
    }
}
