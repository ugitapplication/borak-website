<?php

namespace App\Filament\Resources\CommitteeTypes;

use App\Filament\Resources\CommitteeTypes\Pages\CreateCommitteeType;
use App\Filament\Resources\CommitteeTypes\Pages\EditCommitteeType;
use App\Filament\Resources\CommitteeTypes\Pages\ListCommitteeTypes;
use App\Filament\Resources\CommitteeTypes\Schemas\CommitteeTypeForm;
use App\Filament\Resources\CommitteeTypes\Tables\CommitteeTypesTable;
use App\Models\CommitteeType;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CommitteeTypeResource extends Resource
{
    protected static ?string $model = CommitteeType::class;

    protected static ?string $slug = 'committee-types';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?string $navigationLabel = 'Committee Types';

    protected static string|\UnitEnum|null $navigationGroup = 'Investors & Governance';

    protected static ?int $navigationSort = 3;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return CommitteeTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CommitteeTypesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        // Trashed rows must resolve on the edit page so they can be restored.
        // The list grid stays scoped by the TrashedFilter's blank state.
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->withCount([
                'committees as committees_count' => static fn (Builder $query): Builder => $query->withTrashed(),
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
            'index' => ListCommitteeTypes::route('/'),
            'create' => CreateCommitteeType::route('/create'),
            'edit' => EditCommitteeType::route('/{record}'),
        ];
    }
}
