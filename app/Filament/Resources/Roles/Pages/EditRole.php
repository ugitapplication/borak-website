<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class EditRole extends EditRecord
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
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingPermissions = RoleForm::normalizePermissions($data);

        foreach (RoleForm::PERMISSION_FIELDS as $field) {
            unset($data[$field]);
        }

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
}
