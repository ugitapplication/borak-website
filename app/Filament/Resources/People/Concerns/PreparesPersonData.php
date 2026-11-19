<?php

namespace App\Filament\Resources\People\Concerns;

use App\Enums\LeadershipType;
use App\Enums\PublicationStatus;
use App\Models\Media;
use App\Models\Person;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Validation\ValidationException;

trait PreparesPersonData
{
    /**
     * Normalise the form payload into persisted columns and enforce the
     * publication lifecycle independently of action visibility.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizePersonData(array $data, User $actor, ?Person $original = null): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        $position = trim((string) ($data['position_title'] ?? ''));

        if ($name === '' || $position === '') {
            throw ValidationException::withMessages([
                'data.name' => 'A leadership record needs a name and a position.',
            ]);
        }

        $data['name'] = mb_substr($name, 0, 150);
        $data['position_title'] = mb_substr($position, 0, 150);
        $data['leadership_type'] = (LeadershipType::fromInput($data['leadership_type'] ?? null, LeadershipType::Board)
            ?? LeadershipType::Board)->value;
        $data['publication_status'] = (PublicationStatus::fromInput($data['publication_status'] ?? null, PublicationStatus::Draft)
            ?? PublicationStatus::Draft)->value;
        $data['display_order'] = max(0, (int) ($data['display_order'] ?? 0));
        $data['updated_by'] = $actor->getKey();

        if (filled($data['bio'] ?? null)) {
            $data['bio'] = mb_substr(trim((string) $data['bio']), 0, 5000);
        }

        $this->assertPublicPhoto($data['photo_media_id'] ?? null);
        $this->guardPublicationTransition($actor, $data, $original);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function guardPublicationTransition(User $actor, array $data, ?Person $original): void
    {
        $wasPublished = $original?->isPublished() ?? false;
        $willBePublished = ($data['publication_status'] ?? null) === PublicationStatus::Published->value;

        if ($wasPublished !== $willBePublished) {
            abort_unless($actor->can(Permissions::PEOPLE_PUBLISH), 403);
        }
    }

    private function assertPublicPhoto(mixed $photoId): void
    {
        if (blank($photoId)) {
            return;
        }

        $exists = Media::query()
            ->whereKey((int) $photoId)
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'data.photo_media_id' => 'Choose a public image from the Media Library.',
            ]);
        }
    }
}
