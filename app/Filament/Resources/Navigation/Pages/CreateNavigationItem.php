<?php

namespace App\Filament\Resources\Navigation\Pages;

use App\Filament\Resources\Navigation\Concerns\PreparesNavigationItemData;
use App\Filament\Resources\Navigation\NavigationItemResource;
use App\Models\NavigationItem;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Gate;

class CreateNavigationItem extends CreateRecord
{
    use PreparesNavigationItemData;

    protected static string $resource = NavigationItemResource::class;

    public static bool $formActionsAreSticky = true;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        Gate::authorize('create', NavigationItem::class);

        return $this->normalizeNavigationData($data);
    }
}
