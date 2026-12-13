<?php

namespace App\Filament\Resources\PopupNotices;

use App\Filament\Resources\PopupNotices\Pages\CreatePopupNotice;
use App\Filament\Resources\PopupNotices\Pages\EditPopupNotice;
use App\Filament\Resources\PopupNotices\Pages\ListPopupNotices;
use App\Filament\Resources\PopupNotices\Pages\ViewPopupNotice;
use App\Filament\Resources\PopupNotices\Schemas\PopupNoticeForm;
use App\Filament\Resources\PopupNotices\Schemas\PopupNoticeInfolist;
use App\Filament\Resources\PopupNotices\Tables\PopupNoticesTable;
use App\Filament\Widgets\WorkQueueStatsWidget;
use App\Models\PopupNotice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PopupNoticeResource extends Resource
{
    protected static ?string $model = PopupNotice::class;

    protected static ?string $slug = 'popup-notices';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $navigationLabel = 'Popup Notices';

    protected static ?string $modelLabel = 'popup notice';

    protected static ?string $pluralModelLabel = 'popup notices';

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 12;

    public static function getNavigationBadge(): ?string
    {
        $count = static::awaitingApprovalCount();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): string|Htmlable|null
    {
        $count = static::awaitingApprovalCount();

        return $count > 0 ? ($count === 1 ? '1 popup notice awaiting approval' : "{$count} popup notices awaiting approval") : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'info';
    }

    private static function awaitingApprovalCount(): int
    {
        // One shared definition with the dashboard widget (audit §6.2):
        // Draft or Changed with no approval stamped.
        return WorkQueueStatsWidget::awaitingApprovalCount(PopupNotice::class, 'publication_status');
    }

    public static function form(Schema $schema): Schema
    {
        return PopupNoticeForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PopupNoticeInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PopupNoticesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->with(['image', 'pdfFile', 'creator', 'updater', 'approver']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPopupNotices::route('/'),
            'create' => CreatePopupNotice::route('/create'),
            'view' => ViewPopupNotice::route('/{record}'),
            'edit' => EditPopupNotice::route('/{record}/edit'),
        ];
    }
}
