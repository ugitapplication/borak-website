<?php

namespace App\Filament\Resources\LeadershipGroups;

use App\Filament\Resources\LeadershipGroups\Pages\CreateLeadershipGroup;
use App\Filament\Resources\LeadershipGroups\Pages\EditLeadershipGroup;
use App\Filament\Resources\LeadershipGroups\Pages\ListLeadershipGroups;
use App\Filament\Resources\LeadershipGroups\Schemas\LeadershipGroupForm;
use App\Filament\Resources\LeadershipGroups\Tables\LeadershipGroupsTable;
use App\Models\LeadershipGroup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class LeadershipGroupResource extends Resource
{
    protected static ?string $model = LeadershipGroup::class;

    protected static ?string $slug = 'leadership-groups';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Leadership Groups';

    protected static string|\UnitEnum|null $navigationGroup = 'Settings & advanced';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return LeadershipGroupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LeadershipGroupsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        // Trashed rows must resolve on the edit page so they can be restored.
        // The list grid stays scoped by the TrashedFilter's blank state.
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->withCount([
                'people as people_count' => static fn (Builder $query): Builder => $query->withTrashed(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeadershipGroups::route('/'),
            'create' => CreateLeadershipGroup::route('/create'),
            'edit' => EditLeadershipGroup::route('/{record}'),
        ];
    }
}
