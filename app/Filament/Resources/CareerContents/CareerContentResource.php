<?php

namespace App\Filament\Resources\CareerContents;

use App\Filament\Resources\CareerContents\Pages\CreateCareerContent;
use App\Filament\Resources\CareerContents\Pages\EditCareerContent;
use App\Filament\Resources\CareerContents\Pages\ListCareerContents;
use App\Filament\Resources\CareerContents\Schemas\CareerContentForm;
use App\Filament\Resources\CareerContents\Tables\CareerContentsTable;
use App\Models\CareerContent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CareerContentResource extends Resource
{
    protected static ?string $model = CareerContent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Careers page text';

    protected static ?string $modelLabel = 'Careers copy';

    protected static ?string $pluralModelLabel = 'Careers copy';

    protected static string|\UnitEnum|null $navigationGroup = 'Careers';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return CareerContentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CareerContentsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCareerContents::route('/'),
            'create' => CreateCareerContent::route('/create'),
            'edit' => EditCareerContent::route('/{record}/edit'),
        ];
    }
}
