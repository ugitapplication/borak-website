<?php

namespace App\Filament\Resources\InvestorDocumentTypes;

use App\Filament\Resources\InvestorDocumentTypes\Pages\CreateInvestorDocumentType;
use App\Filament\Resources\InvestorDocumentTypes\Pages\EditInvestorDocumentType;
use App\Filament\Resources\InvestorDocumentTypes\Pages\ListInvestorDocumentTypes;
use App\Filament\Resources\InvestorDocumentTypes\Schemas\InvestorDocumentTypeForm;
use App\Filament\Resources\InvestorDocumentTypes\Tables\InvestorDocumentTypesTable;
use App\Models\InvestorDocumentType;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class InvestorDocumentTypeResource extends Resource
{
    protected static ?string $model = InvestorDocumentType::class;

    protected static ?string $slug = 'investor-document-types';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $navigationLabel = 'Document Types';

    protected static string|\UnitEnum|null $navigationGroup = 'Investors & Governance';

    protected static ?int $navigationSort = 2;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return InvestorDocumentTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InvestorDocumentTypesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        // Trashed rows must resolve on the edit page so they can be restored.
        // The list grid stays scoped by the TrashedFilter's blank state.
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->withCount([
                'documents as documents_count' => static fn (Builder $query): Builder => $query->withTrashed(),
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
            'index' => ListInvestorDocumentTypes::route('/'),
            'create' => CreateInvestorDocumentType::route('/create'),
            'edit' => EditInvestorDocumentType::route('/{record}'),
        ];
    }
}
