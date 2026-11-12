<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\Concerns\PreparesPageData;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use PDOException;

class CreatePage extends CreateRecord
{
    use PreparesPageData;

    protected static string $resource = PageResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        [$slug, $status] = $this->normalizeSlugAndStatus($data);

        $data['slug'] = $slug;
        $data['status'] = $status->value;

        $candidate = new Page($data);

        $this->guardStatusTransition($actor, $candidate);

        $data['created_by'] = $actor->getKey();
        $data['updated_by'] = $actor->getKey();

        return $data;
    }

    /**
     * Handle duplicate slug constraint violation gracefully.
     */
    protected function handleRecordCreation(array $data): Page
    {
        try {
            return parent::handleRecordCreation($data);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'slug')) {
                throw ValidationException::withMessages([
                    'data.slug' => 'This slug is already in use. Please choose another.',
                ]);
            }

            throw $e;
        }
    }
}
