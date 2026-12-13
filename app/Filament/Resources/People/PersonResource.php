<?php

namespace App\Filament\Resources\People;

use App\Filament\Resources\People\Pages\CreatePerson;
use App\Filament\Resources\People\Pages\EditPerson;
use App\Filament\Resources\People\Pages\ListPeople;
use App\Filament\Resources\People\Pages\PersonHistory;
use App\Filament\Resources\People\Pages\ViewPerson;
use App\Filament\Resources\People\Schemas\PersonForm;
use App\Filament\Resources\People\Schemas\PersonInfolist;
use App\Filament\Resources\People\Tables\PeopleTable;
use App\Filament\Widgets\WorkQueueStatsWidget;
use App\Models\Person;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PersonResource extends Resource
{
    protected static ?string $model = Person::class;

    protected static ?string $slug = 'leadership';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Leadership';

    protected static ?string $modelLabel = 'leadership record';

    protected static ?string $pluralModelLabel = 'leadership records';

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationBadge(): ?string
    {
        $count = static::awaitingReviewCount();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): string|Htmlable|null
    {
        $count = static::awaitingReviewCount();

        return $count > 0 ? ($count === 1 ? '1 leadership record waiting for approval' : "{$count} leadership records waiting for approval") : null;
    }

    private static function awaitingReviewCount(): int
    {
        // One shared definition with the dashboard widget (audit §6.2):
        // Draft with a pending submission, or Draft/Changed with an
        // approval that no longer matches the content. People had no
        // badge although the widget counts them.
        return WorkQueueStatsWidget::awaitingReviewCount(Person::class, 'publication_status');
    }

    public static function form(Schema $schema): Schema
    {
        return PersonForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PersonInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PeopleTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->with(['photo', 'creator', 'updater', 'groups']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPeople::route('/'),
            'create' => CreatePerson::route('/create'),
            'view' => ViewPerson::route('/{record}'),
            'edit' => EditPerson::route('/{record}/edit'),
            'history' => PersonHistory::route('/{record}/history'),
        ];
    }
}
