<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Models\User;
use App\Support\Permissions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateRole extends CreateRecord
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
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingPermissions = $this->normalizePermissions($data);

        unset($data['user_permissions'], $data['role_permissions'], $data['page_permissions'], $data['media_permissions']);

        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        if ($this->pendingPermissions !== []) {
            abort_unless($actor->can(Permissions::ROLES_MANAGE), 403);
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->syncPermissions($this->pendingPermissions);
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
