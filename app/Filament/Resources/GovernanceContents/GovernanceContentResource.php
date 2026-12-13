<?php

namespace App\Filament\Resources\GovernanceContents;

use App\Filament\Resources\GovernanceContents\Pages\CreateGovernanceContent;
use App\Filament\Resources\GovernanceContents\Pages\EditGovernanceContent;
use App\Filament\Resources\GovernanceContents\Pages\ListGovernanceContents;
use App\Filament\Resources\GovernanceContents\Pages\ViewGovernanceContent;
use App\Filament\Resources\GovernanceContents\Schemas\GovernanceContentForm;
use App\Filament\Resources\GovernanceContents\Schemas\GovernanceContentInfolist;
use App\Filament\Resources\GovernanceContents\Tables\GovernanceContentsTable;
use App\Filament\Widgets\WorkQueueStatsWidget;
use App\Models\GovernanceContent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class GovernanceContentResource extends Resource
{
    protected static ?string $model = GovernanceContent::class;

    protected static ?string $slug = 'governance-contents';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?string $navigationLabel = 'Code of Conduct & Compliance';

    protected static ?string $modelLabel = 'governance page';

    protected static ?string $pluralModelLabel = 'governance pages';

    protected static string|\UnitEnum|null $navigationGroup = 'Investors & Governance';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $count = static::awaitingApprovalCount();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): string|Htmlable|null
    {
        $count = static::awaitingApprovalCount();

        return $count > 0 ? ($count === 1 ? '1 governance page waiting for approval' : "{$count} governance pages waiting for approval") : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'info';
    }

    private static function awaitingApprovalCount(): int
    {
        // One shared definition with the dashboard widget (audit §6.2):
        // Draft or Changed with no approval stamped.
        return WorkQueueStatsWidget::awaitingApprovalCount(GovernanceContent::class, 'publication_status');
    }

    public static function form(Schema $schema): Schema
    {
        return GovernanceContentForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return GovernanceContentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GovernanceContentsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->with(['document', 'creator', 'updater', 'approver']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGovernanceContents::route('/'),
            'create' => CreateGovernanceContent::route('/create'),
            'view' => ViewGovernanceContent::route('/{record}'),
            'edit' => EditGovernanceContent::route('/{record}/edit'),
        ];
    }
}
