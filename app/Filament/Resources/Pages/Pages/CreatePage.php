<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\Concerns\PreparesPageData;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

        $data = $this->normalizePublication($data);

        $candidate = new Page($data);

        $this->guardStatusTransition($actor, $candidate);

        $data['created_by'] = $actor->getKey();
        $data['updated_by'] = $actor->getKey();

        return $data;
    }

    /**
     * Create the Page and its content references atomically.
     *
     * Filament's panel does not enable database transactions by default
     * (`databaseTransactions()` is false), so the boundary is opened here.
     * A validation or synchronization failure rolls the Page insert back.
     */
    protected function handleRecordCreation(array $data): Page
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        return DB::transaction(function () use ($data, $actor): Page {
            try {
                /** @var Page $page */
                $page = parent::handleRecordCreation($data);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'slug')) {
                    throw ValidationException::withMessages([
                        'data.slug' => 'This slug is already in use. Please choose another.',
                    ]);
                }

                throw $e;
            }

            $this->syncPageMediaReferences($page);

            $this->recordPublicationEvent($page, null, null, $actor);

            return $page;
        });
    }
}
