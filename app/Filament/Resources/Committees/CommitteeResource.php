<?php

namespace App\Filament\Resources\Committees;

use App\Filament\Resources\Committees\Pages\CreateCommittee;
use App\Filament\Resources\Committees\Pages\EditCommittee;
use App\Filament\Resources\Committees\Pages\ListCommittees;
use App\Filament\Resources\Committees\Pages\ViewCommittee;
use App\Filament\Resources\Committees\Schemas\CommitteeForm;
use App\Filament\Resources\Committees\Schemas\CommitteeInfolist;
use App\Filament\Resources\Committees\Tables\CommitteesTable;
use App\Filament\Widgets\WorkQueueStatsWidget;
use App\Models\Committee;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CommitteeResource extends Resource
{
    protected static ?string $model = Committee::class;

    protected static ?string $slug = 'committees';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Committees';

    protected static ?string $modelLabel = 'committee';

    protected static ?string $pluralModelLabel = 'committees';

    protected static string|\UnitEnum|null $navigationGroup = 'Investors & Governance';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationBadge(): ?string
    {
        $count = static::awaitingApprovalCount();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): string|Htmlable|null
    {
        $count = static::awaitingApprovalCount();

        return $count > 0 ? ($count === 1 ? '1 committee waiting for approval' : "{$count} committees waiting for approval") : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'info';
    }

    private static function awaitingApprovalCount(): int
    {
        // One shared definition with the dashboard widget (audit §6.2):
        // Draft or Changed with no approval stamped.
        return WorkQueueStatsWidget::awaitingApprovalCount(Committee::class, 'publication_status');
    }

    public static function form(Schema $schema): Schema
    {
        return CommitteeForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CommitteeInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CommitteesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->with(['chair', 'creator', 'updater', 'approver'])
            ->withCount('members');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCommittees::route('/'),
            'create' => CreateCommittee::route('/create'),
            'view' => ViewCommittee::route('/{record}'),
            'edit' => EditCommittee::route('/{record}/edit'),
        ];
    }
}
