<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Support\Permissions;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page as ResourcePage;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Visual editor — the merged block editor as a Filament page.
 *
 * URL: /admin/pages/{record}/builder (registered in PageResource).
 * The page embeds the React visual editor (the same app served by the
 * standalone /admin/pages/{page}/visual-editor route) inside the Filament
 * shell, so auth, permissions and navigation stay in one stack. The React
 * root is wire:ignored so Livewire never touches the editor DOM.
 *
 * Only users who may edit the page may open its builder; the editor's own
 * API endpoints enforce save/review/publish permissions separately.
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
    }

    public function getTitle(): string|Htmlable
    {
        return 'Visual editor';
    }

    public function getBreadcrumb(): string|Htmlable
    {
        return 'Visual editor';
    }
}
