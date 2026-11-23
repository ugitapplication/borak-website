<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    public static bool $formActionsAreSticky = true;

    /**
     * @var array<int, string>
     */
    protected array $pendingRoles = [];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingRoles = $this->normalizeRoles($data['roles'] ?? []);

        unset($data['roles']);

        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        Gate::forUser($actor)->authorize('syncRoles', [$this->record, $this->pendingRoles]);

        $newStatus = (bool) ($data['is_active'] ?? $this->record->is_active);

        if ($this->record->is_active !== $newStatus) {
            Gate::forUser($actor)->authorize($newStatus ? 'activate' : 'deactivate', $this->record);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var User $user */
        $user = $this->record;

        $user->syncRoles($this->pendingRoles);
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function normalizeRoles(mixed $roles): array
    {
        return is_array($roles)
            ? array_values(array_unique(array_filter($roles, 'is_string')))
            : [];
    }
}
