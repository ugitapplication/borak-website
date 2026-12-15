<?php

namespace App\Filament\Resources\Navigation\Pages;

use App\Filament\Resources\Navigation\Concerns\HandlesNavigationItemDeletion;
use App\Filament\Resources\Navigation\Concerns\PreparesNavigationItemData;
use App\Filament\Resources\Navigation\NavigationItemResource;
use App\Models\NavigationItem;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Gate;

class EditNavigationItem extends EditRecord
{
    use HandlesNavigationItemDeletion, PreparesNavigationItemData;

    protected static string $resource = NavigationItemResource::class;

    public static bool $formActionsAreSticky = true;

    /**
     * The link type is a UI-only switch; derive it from the stored record so
     * external items never reopen as empty CMS-page forms.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['link_type'] = filled($data['media_id'] ?? null)
            ? 'file'
            : (filled($data['page_id'] ?? null) ? 'page' : 'url');

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        Gate::authorize('update', $this->record);

        return $this->normalizeNavigationData($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->authorize('delete')
                ->before(static function (DeleteAction $action, NavigationItem $record): void {
                    self::preventDeletingNavigationItemWithChildren($action, $record);
                }),
        ];
    }
}
