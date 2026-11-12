<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Models\User;
use App\Support\Permissions;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    /**
     * @var array<int, string>
     */
    protected array $pendingPermissions = [];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingPermissions = $this->normalizePermissions($data);

        unset($data['user_permissions'], $data['role_permissions'], $data['page_permissions'], $data['media_permissions']);

        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        $currentPermissions = $this->record->permissions->pluck('name')->sort()->values()->all();
        $requestedPermissions = collect($this->pendingPermissions)->sort()->values()->all();

        if ($currentPermissions !== $requestedPermissions) {
            Gate::forUser($actor)->authorize('syncPermissions', $this->record);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->syncPermissions($this->pendingPermissions);
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    private function normalizePermissions(array $data): array
    {
        $selected = array_merge(
            is_array($data['user_permissions'] ?? null) ? $data['user_permissions'] : [],
            is_array($data['role_permissions'] ?? null) ? $data['role_permissions'] : [],
            is_array($data['page_permissions'] ?? null) ? $data['page_permissions'] : [],
            is_array($data['media_permissions'] ?? null) ? $data['media_permissions'] : [],
        );

        $selected = array_values(array_unique(array_filter($selected, 'is_string')));

        abort_if(array_diff($selected, Permissions::names()) !== [], 403);

        return $selected;
    }
}
