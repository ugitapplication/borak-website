<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\EditPageVisually;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Pages\Pages\PageHistory;
use App\Filament\Resources\Pages\Pages\ViewPage;
use App\Filament\Resources\Pages\Schemas\PageForm;
use App\Filament\Resources\Pages\Schemas\PageInfolist;
use App\Filament\Resources\Pages\Tables\PagesTable;
use App\Filament\Widgets\WorkQueueStatsWidget;
use App\Models\Page;
use BackedEnum;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Pages';

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationBadge(): ?string
    {
        $count = static::awaitingReviewCount();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): string|Htmlable|null
    {
        $count = static::awaitingReviewCount();

        return $count > 0 ? ($count === 1 ? '1 page waiting for approval' : "{$count} pages waiting for approval") : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'info';
    }

    /**
     * @return array<NavigationItem>
     */
    public static function getNavigationItems(): array
    {
        $items = parent::getNavigationItems();

        // Filament v5 has no per-badge URL — the badge is rendered inside
        // the nav item link — so while pages await review the sidebar
        // item itself points at the filtered list (audit §4.5: "1 page
        // waiting for review" goes to the pages waiting for review).
        // With no badge the item is the plain list, and breadcrumbs are
        // untouched because they use getNavigationUrl(), not this. The
        // query key is "filters": Filament v5 syncs the table filters
        // to ?filters[...] (ListRecords #[Url(as: 'filters')]).
        if (static::awaitingReviewCount() > 0 && isset($items[0])) {
            $items[0]->url(static::getUrl('index', [
                'filters' => ['awaiting_review' => ['isActive' => true]],
            ]));
        }

        return $items;
    }

    private static function awaitingReviewCount(): int
    {
        // One shared definition with the dashboard widget (audit §6.2):
        // Draft with a pending submission, or Draft/Changed with an
        // approval that no longer matches the content.
        return WorkQueueStatsWidget::awaitingReviewCount(Page::class, 'status');
    }

    public static function form(Schema $schema): Schema
    {
        return PageForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PageInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PagesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        // Trashed rows must resolve on the edit page so they can be restored.
        // The list grid stays scoped by the TrashedFilter's blank state.
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->with(['creator', 'updater']);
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
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'view' => ViewPage::route('/{record}'),
            'edit' => EditPage::route('/{record}/edit'),
            'visual-editor' => EditPageVisually::route('/{record}/builder'),
            'history' => PageHistory::route('/{record}/history'),
        ];
    }
}
