<?php

namespace App\Filament\Resources\People\Concerns;

use App\Enums\PublicationStatus;
use App\Models\LeadershipGroup;
use App\Models\Media;
use App\Models\Person;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Publishing\PublicationSchedule;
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
        $data['representing'] = filled($data['representing'] ?? null)
            ? mb_substr(trim((string) $data['representing']), 0, 150)
            : null;
        $data['credentials'] = filled($data['credentials'] ?? null)
            ? mb_substr(trim((string) $data['credentials']), 0, 150)
            : null;
        $data['memberships'] = $this->normalizeMemberships($data['memberships'] ?? []);
        $data['publication_status'] = (PublicationStatus::fromInput($data['publication_status'] ?? null, PublicationStatus::Draft)
            ?? PublicationStatus::Draft)->value;
        $data = PublicationSchedule::normalizeScheduledPublication($data);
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
     * Normalise the Teams & memberships repeater into the rows the model
     * syncs. At least one team is required — a person with none vanishes
     * from the public page. Unknown teams are a form error, duplicate
     * teams keep the first row, and exactly one row ends up primary
     * (the first marked one, or the first row when none is marked).
     *
     * @return array<int, array{leadership_group_id: int, designation: string|null, display_order: int, is_primary: bool}>
     */
    private function normalizeMemberships(mixed $memberships): array
    {
        $rows = [];

        foreach (is_array($memberships) ? array_values($memberships) : [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $groupId = is_numeric($row['leadership_group_id'] ?? null) ? (int) $row['leadership_group_id'] : null;

            if ($groupId === null || isset($rows[$groupId])) {
                continue;
            }

            $rows[$groupId] = [
                'leadership_group_id' => $groupId,
                'designation' => filled($row['designation'] ?? null) ? mb_substr(trim((string) $row['designation']), 0, 150) : null,
                'display_order' => max(0, (int) ($row['display_order'] ?? 0)),
                'is_primary' => (bool) ($row['is_primary'] ?? false),
            ];
        }

        if ($rows === []) {
            throw ValidationException::withMessages([
                'data.memberships' => 'Add at least one team — a leadership record with no team never appears on the public site.',
            ]);
        }

        $knownIds = LeadershipGroup::query()->whereKey(array_keys($rows))->pluck('id')->all();

        foreach (array_keys($rows) as $groupId) {
            if (! in_array($groupId, $knownIds, true)) {
                throw ValidationException::withMessages([
                    'data.memberships' => 'Choose a team from the list.',
                ]);
            }
        }

        if (! in_array(true, array_column($rows, 'is_primary'), true)) {
            $first = array_key_first($rows);
            $rows[$first]['is_primary'] = true;
        } else {
            $primarySet = false;

            foreach ($rows as $groupId => $row) {
                if ($row['is_primary'] && ! $primarySet) {
                    $primarySet = true;

                    continue;
                }

                $rows[$groupId]['is_primary'] = false;
            }
        }

        return array_values($rows);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function guardPublicationTransition(User $actor, array $data, ?Person $original): void
    {
        // Changed counts as live: a record whose edits are held as pending
        // changes is still live, so saving it is not a publication change.
        // Scheduled counts as exposed too: the scheduler will make it
        // public without any further review, and the review gate for a
        // newly scheduled record runs in the edit page.
        $wasExposed = ($original?->isPublished() ?? false)
            || ($original?->isScheduled() ?? false);
        $willBeExposed = in_array($data['publication_status'] ?? null, [
            PublicationStatus::Published->value,
            PublicationStatus::Changed->value,
            PublicationStatus::Scheduled->value,
        ], true);

        if ($wasExposed !== $willBeExposed) {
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
