<?php

namespace App\Filament\Resources\Committees\Concerns;

use App\Enums\PublicationStatus;
use App\Models\Committee;
use App\Models\CommitteeType;
use App\Models\Person;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Reviews\MakerCheckerGate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait PreparesCommitteeData
{
    /**
     * Normalise the form payload into persisted columns and enforce the
     * publication lifecycle independently of action visibility.
     *
     * Maker-checker rules (see MakerCheckerGate, decided 2026-11-22):
     * a user with the approve permission publishes directly: creating
     * or editing no longer needs a separate approval step, and the
     * approval is stamped on the record as they publish. A user without
     * the approve permission cannot publish: a brand-new committee
     * cannot be created already published, and publishing a draft needs
     * an approver. Changing the content of a published committee is
     * refused unless the same save returns it to draft; editing an
     * approved draft clears the approval.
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

        $typeId = $this->resolveTypeId($data['committee_type_id'] ?? null);

        if ($typeId === null) {
            throw ValidationException::withMessages([
                'data.committee_type_id' => 'Choose a committee type.',
            ]);
        }

        $data['name'] = mb_substr($name, 0, 150);
        $data['slug'] = $this->normalizeSlug($data['slug'] ?? null, $data['name'], $original);
        $data['committee_type_id'] = $typeId;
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

        $this->stampApprovalOnPublish($actor, $data, $original);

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

        // A new record has no approval yet. A user with the approve
        // permission publishes it directly; anyone else must save it as a
        // draft first, for an approver to approve and publish.
        if ($original === null) {
            if ($actor->can(Permissions::COMMITTEES_APPROVE)) {
                return;
            }

            throw ValidationException::withMessages([
                'data.publication_status' => 'Save the committee as a draft first. A user with approval permission must approve it before it can be published.',
            ]);
        }

        // An approval only covers the content it was given for: if the
        // content changed since the approval, the approval no longer
        // counts and only an approver may publish the new content.
        $contentApproved = $original->isApproved() && ! $this->contentChanged($data, $original);

        app(MakerCheckerGate::class)->assertPublishable($original, $actor, $contentApproved, 'data.publication_status');
    }

    /**
     * Whether the normalised payload changes any stored content field
     * (including the membership list).
     *
     * @param  array<string, mixed>  $data
     */
    protected function contentChanged(array $data, Committee $original): bool
    {
        $contentFields = ['name', 'slug', 'committee_type_id', 'charter', 'display_order', 'chair_person_id'];

        foreach ($contentFields as $field) {
            if (($data[$field] ?? null) != $original->getAttribute($field)) {
                return true;
            }
        }

        $originalMembers = $original->members->pluck('id')->sort()->values()->all();
        $newMembers = collect($data['members'] ?? [])->sort()->values()->all();

        return $originalMembers !== $newMembers;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function guardPublishedContentChange(array &$data, Committee $original): void
    {
        if (! $this->contentChanged($data, $original)) {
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

    /**
     * When the save publishes the committee and the actor holds the approve
     * permission, the publish IS the approval: record the actor as the
     * approver, unless an approval for the unchanged content already
     * stands (then the original approver is kept).
     *
     * @param  array<string, mixed>  $data
     */
    protected function stampApprovalOnPublish(User $actor, array &$data, ?Committee $original): void
    {
        if (($data['publication_status'] ?? null) !== PublicationStatus::Published->value) {
            return;
        }

        if (! $actor->can(Permissions::COMMITTEES_APPROVE)) {
            return;
        }

        $stillApproved = $original !== null
            && $original->isApproved()
            && ! $this->contentChanged($data, $original);

        if ($stillApproved) {
            return;
        }

        $data['approved_by'] = $actor->getKey();
        $data['approved_at'] = now();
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
            ->whereHas('group', fn (Builder $group): Builder => $group->where('is_board', true))
            ->where('publication_status', PublicationStatus::Published->value)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                $field => 'Choose a published board member.',
            ]);
        }
    }

    /**
     * Resolve the submitted type to a real committee type id. Unlike the
     * leadership group, a committee without a type is a validation error
     * — there is no sensible default type.
     */
    private function resolveTypeId(mixed $typeId): ?int
    {
        $id = is_numeric($typeId) ? (int) $typeId : null;

        if ($id === null) {
            return null;
        }

        return CommitteeType::query()->whereKey($id)->exists() ? $id : null;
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
