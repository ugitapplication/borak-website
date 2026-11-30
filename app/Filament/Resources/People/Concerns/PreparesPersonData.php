<?php

namespace App\Filament\Resources\People\Concerns;

use App\Enums\PublicationStatus;
use App\Models\LeadershipGroup;
use App\Models\Media;
use App\Models\Person;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Support\Str;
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
        $data['slug'] = $this->resolveSlug($data['slug'] ?? null, $name);
        $data['leadership_group_id'] = $this->resolveGroupId($data['leadership_group_id'] ?? null);
        $data['publication_status'] = (PublicationStatus::fromInput($data['publication_status'] ?? null, PublicationStatus::Draft)
            ?? PublicationStatus::Draft)->value;
        $data['display_order'] = max(0, (int) ($data['display_order'] ?? 0));
        $data['updated_by'] = $actor->getKey();

        $data['appointed_on'] = blank($data['appointed_on'] ?? null) ? null : $data['appointed_on'];

        if (filled($data['other_appointments'] ?? null)) {
            $data['other_appointments'] = mb_substr(trim((string) $data['other_appointments']), 0, 2000);
        } else {
            $data['other_appointments'] = null;
        }

        // Biography and message are RichEditor HTML now. Never cut the
        // stored HTML to a length — that would split a tag in half and
        // break rendering. Enforce the limit on the plain-text length
        // instead, and refuse over-long content with a form error.
        $data['bio'] = $this->limitRichText($data['bio'] ?? null, 5000, 'data.bio');
        $data['message'] = $this->limitRichText($data['message'] ?? null, 10000, 'data.message');

        $this->assertPublicPhoto($data['photo_media_id'] ?? null);
        $this->assertPublicMessageDocument($data['message_document_media_id'] ?? null);
        $this->guardPublicationTransition($actor, $data, $original);

        return $data;
    }

    /**
     * Keep RichEditor HTML intact while enforcing a plain-text length
     * limit. Returns the trimmed HTML, or null when empty.
     */
    private function limitRichText(mixed $value, int $max, string $field): ?string
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            return null;
        }

        if (mb_strlen(trim(strip_tags($value))) > $max) {
            throw ValidationException::withMessages([
                $field => "Keep this under {$max} characters of text.",
            ]);
        }

        return $value;
    }

    /**
     * Resolve the submitted slug: a blank slug is generated from the
     * name, and anything entered is normalised. Uniqueness itself is
     * enforced by the form rule and the model's saving hook, so two
     * people with the same name never collide.
     */
    private function resolveSlug(mixed $slug, string $name): string
    {
        $resolved = Str::slug((string) ($slug ?: $name));

        return $resolved !== '' ? $resolved : 'director';
    }

    /**
     * Resolve the submitted group to a real group id. An unknown or missing
     * id falls back to the board group, matching the form's default; when
     * no groups exist at all the record keeps a null group and reads as
     * board on public pages (see Person::effectiveGroup).
     */
    private function resolveGroupId(mixed $groupId): ?int
    {
        $id = is_numeric($groupId) ? (int) $groupId : null;

        if ($id !== null && LeadershipGroup::query()->whereKey($id)->exists()) {
            return $id;
        }

        return LeadershipGroup::board()?->getKey();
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

    private function assertPublicMessageDocument(mixed $documentId): void
    {
        if (blank($documentId)) {
            return;
        }

        $exists = Media::query()
            ->whereKey((int) $documentId)
            ->where('category', Media::CATEGORY_DOCUMENT)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->where('extension', 'pdf')
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'data.message_document_media_id' => 'Choose a public PDF from the Media Library.',
            ]);
        }
    }
}
