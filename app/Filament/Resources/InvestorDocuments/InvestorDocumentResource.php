<?php

namespace App\Filament\Resources\InvestorDocuments;

use App\Filament\Resources\InvestorDocuments\Pages\CreateInvestorDocument;
use App\Filament\Resources\InvestorDocuments\Pages\EditInvestorDocument;
use App\Filament\Resources\InvestorDocuments\Pages\ListInvestorDocuments;
use App\Filament\Resources\InvestorDocuments\Pages\ViewInvestorDocument;
use App\Filament\Resources\InvestorDocuments\Schemas\InvestorDocumentForm;
use App\Filament\Resources\InvestorDocuments\Schemas\InvestorDocumentInfolist;
use App\Filament\Resources\InvestorDocuments\Tables\InvestorDocumentsTable;
use App\Filament\Widgets\WorkQueueStatsWidget;
use App\Models\InvestorDocument;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class InvestorDocumentResource extends Resource
{
    protected static ?string $model = InvestorDocument::class;

    protected static ?string $slug = 'investor-documents';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Investor Documents';

    protected static ?string $modelLabel = 'investor document';

    protected static ?string $pluralModelLabel = 'investor documents';

    protected static string|\UnitEnum|null $navigationGroup = 'Investors & Governance';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationBadge(): ?string
    {
        $count = static::awaitingApprovalCount();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): string|Htmlable|null
    {
        $count = static::awaitingApprovalCount();

        return $count > 0 ? ($count === 1 ? '1 document waiting for approval' : "{$count} documents waiting for approval") : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'info';
    }

    private static function awaitingApprovalCount(): int
    {
        // One shared definition with the dashboard widget (audit §6.2):
        // Draft or Changed with no approval stamped.
        return WorkQueueStatsWidget::awaitingApprovalCount(InvestorDocument::class, 'publication_status');
    }

    public static function form(Schema $schema): Schema
    {
        return InvestorDocumentForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return InvestorDocumentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InvestorDocumentsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->with(['type', 'file', 'creator', 'updater', 'approver']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvestorDocuments::route('/'),
            'create' => CreateInvestorDocument::route('/create'),
            'view' => ViewInvestorDocument::route('/{record}'),
            'edit' => EditInvestorDocument::route('/{record}/edit'),
        ];
    }
}
