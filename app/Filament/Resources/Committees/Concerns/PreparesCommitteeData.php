<?php

namespace App\Filament\Resources\Committees\Concerns;

use App\Enums\CommitteeType;
use App\Enums\LeadershipType;
use App\Enums\PublicationStatus;
use App\Models\Committee;
use App\Models\Person;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Reviews\MakerCheckerGate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait PreparesCommitteeData
{
    /**
     * Normalise the form payload into persisted columns and enforce the
     * publication lifecycle independently of action visibility.
     *
     * Maker-checker rules (see MakerCheckerGate): a brand-new committee
     * cannot be created already published; changing the content of a
     * published committee is refused unless the same save returns it to
     * draft; editing an approved draft clears the approval.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeCommitteeData(array $data, User $actor, ?Committee $original = null): array
    {
        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            throw ValidationException::withMessages([
                'data.name' => 'A committee needs a name.',
            ]);
        }

        $type = CommitteeType::fromInput($data['type'] ?? null);

        if ($type === null) {
            throw ValidationException::withMessages([
                'data.type' => 'Choose a committee type.',
            ]);
        }

        $data['name'] = mb_substr($name, 0, 150);
        $data['slug'] = $this->normalizeSlug($data['slug'] ?? null, $data['name'], $original);
        $data['type'] = $type->value;
        $data['charter'] = filled($data['charter'] ?? null)
            ? mb_substr(trim((string) $data['charter']), 0, 5000)
            : null;
        $data['display_order'] = max(0, (int) ($data['display_order'] ?? 0));
        $data['publication_status'] = (PublicationStatus::fromInput($data['publication_status'] ?? null, PublicationStatus::Draft)
            ?? PublicationStatus::Draft)->value;
        $data['updated_by'] = $actor->getKey();

        $this->assertBoardMember($data['chair_person_id'] ?? null, 'data.chair_person_id');
        $data['members'] = $this->normalizeMembers($data['members'] ?? []);
        $this->guardPublicationTransition($actor, $data, $original);

        if ($original !== null) {
            $this->guardPublishedContentChange($data, $original);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function guardPublicationTransition(User $actor, array $data, ?Committee $original): void
    {
        $wasPublished = $original?->isPublished() ?? false;
        $willBePublished = ($data['publication_status'] ?? null) === PublicationStatus::Published->value;

        if ($wasPublished !== $willBePublished) {
            abort_unless($actor->can(Permissions::COMMITTEES_PUBLISH), 403);
        }

        if (! $willBePublished) {
            return;
        }

        // A new record has no approval yet: it must be saved as a draft
        // first, approved by a different reviewer, and then published.
        if ($original === null) {
            throw ValidationException::withMessages([
                'data.publication_status' => 'Save the committee as a draft first. A different reviewer must approve it before it can be published.',
            ]);
        }

        app(MakerCheckerGate::class)->assertPublishable($original);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function guardPublishedContentChange(array &$data, Committee $original): void
    {
        $contentFields = ['name', 'slug', 'type', 'charter', 'display_order', 'chair_person_id'];

        $changed = false;

        foreach ($contentFields as $field) {
            if (($data[$field] ?? null) != $original->getAttribute($field)) {
                $changed = true;
                break;
            }
        }

        $originalMembers = $original->members->pluck('id')->sort()->values()->all();
        $newMembers = collect($data['members'] ?? [])->sort()->values()->all();

        if ($originalMembers !== $newMembers) {
            $changed = true;
        }

        if (! $changed) {
            return;
        }

        // A published committee may be edited in the same save that returns
        // it to draft. Editing while it stays published is refused.
        $staysExposed = in_array($data['publication_status'] ?? null, [
            PublicationStatus::Published->value,
            PublicationStatus::Scheduled->value,
        ], true);

        if (($original->isPublished() || $original->isScheduled()) && $staysExposed) {
            throw ValidationException::withMessages([
                'data.name' => 'This committee is published. Return it to draft before editing its membership or charter.',
            ]);
        }

        if ($original->isApproved()) {
            $data['approved_by'] = null;
            $data['approved_at'] = null;
        }
    }

    private function normalizeSlug(mixed $slug, string $name, ?Committee $original): string
    {
        $value = blank($slug) ? Str::slug($name) : Str::slug((string) $slug);

        if ($value === '' || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value)) {
            throw ValidationException::withMessages([
                'data.slug' => 'Use lowercase letters, numbers and hyphens only, for example “audit-committee”.',
            ]);
        }

        $taken = Committee::query()
            ->where('slug', $value)
            ->when($original !== null, fn ($query) => $query->whereKeyNot($original->getKey()))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'data.slug' => 'This web address is already used by another committee.',
            ]);
        }

        return $value;
    }

    private function assertBoardMember(mixed $personId, string $field): void
    {
        if (blank($personId)) {
            return;
        }

        $exists = Person::query()
            ->whereKey((int) $personId)
            ->where('leadership_type', LeadershipType::Board->value)
            ->where('publication_status', PublicationStatus::Published->value)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                $field => 'Choose a published board member.',
            ]);
        }
    }

    /**
     * @return array<int, int>
     */
    private function normalizeMembers(mixed $members): array
    {
        $ids = collect(is_array($members) ? $members : [])
            ->map(fn (mixed $id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        foreach ($ids as $id) {
            $this->assertBoardMember($id, 'data.members');
        }

        return $ids;
    }
}
