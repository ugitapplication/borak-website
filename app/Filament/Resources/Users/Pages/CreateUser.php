<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Support\Access\UserAccess;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateUser extends CreateRecord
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
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingRoles = $this->normalizeRoles($data['roles'] ?? []);

        unset($data['roles']);

        $actor = Auth::user();

        abort_unless(
            $actor instanceof User && UserAccess::canAssignRoles($actor, null, $this->pendingRoles),
            403,
        );

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var User $user */
        $user = $this->record;

        $user->syncRoles($this->pendingRoles);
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
