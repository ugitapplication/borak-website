<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Models\User;
use App\Support\Permissions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    public static bool $formActionsAreSticky = true;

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
        $this->pendingPermissions = RoleForm::normalizePermissions($data);

        foreach (RoleForm::PERMISSION_FIELDS as $field) {
            unset($data[$field]);
        }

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
}
