<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Support\Permissions;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page as ResourcePage;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Visual editor — retired (Phase 3, one editor).
 *
 * URL: /admin/pages/{record}/builder (registered in PageResource).
 *
 * The Filament form editor is the only editor now, so this page no
 * longer renders the React visual editor: it redirects to the Edit page
 * with its Preview tab open, so old bookmarks land on the single
 * editor. The route is kept (never deleted) so those bookmarks keep
 * working. Only users who may edit the page are redirected; everyone
 * else still gets a 403.
 */
class EditPageVisually extends ResourcePage
{
    use InteractsWithRecord;

    protected static string $resource = PageResource::class;

    protected string $view = 'filament.resources.pages.pages.edit-page-visually';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        abort_unless(
            auth()->user()?->can(Permissions::PAGES_UPDATE, $this->record) ?? false,
            403,
        );

        $this->redirect(PageResource::getUrl('edit', ['record' => $this->record]).'?tab=preview');
    }

    public function getTitle(): string|Htmlable
    {
        return 'Visual editor';
    }

    public function getBreadcrumb(): string
    {
        return 'Visual editor';
    }
}
