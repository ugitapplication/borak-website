<?php

namespace App\Filament\Resources\Committees\Concerns;

use App\Enums\PublicationStatus;
use App\Models\Committee;
use App\Models\CommitteeType;
use App\Models\Person;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Publishing\PublicationSchedule;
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
     * an approver. Changing the content of a published committee holds
     * the edits as pending changes instead of publishing them; editing
     * an approved draft clears the approval.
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
        $data = PublicationSchedule::normalizeScheduledPublication($data);

        $this->assertBoardMember($data['chair_person_id'] ?? null, 'data.chair_person_id');
        $data['members'] = $this->normalizeMembers($data['members'] ?? [], $data['chair_person_id'] ?? null);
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
        // Changed counts as live: a record whose edits are held as pending
        // changes is still live, so saving it is not a publication change.
        // Scheduled counts as exposed too: the scheduler will make it
        // public without any further review.
        $wasExposed = ($original?->isPublished() ?? false)
            || ($original?->isScheduled() ?? false);
        $willBeExposed = in_array($data['publication_status'] ?? null, [
            PublicationStatus::Published->value,
            PublicationStatus::Scheduled->value,
        ], true);

        if ($wasExposed !== $willBeExposed) {
            abort_unless($actor->can(Permissions::COMMITTEES_PUBLISH), 403);
        }

        // Editing a live record while it stays live never exposes
        // anything: the edits are held as pending changes, so the
        // approval gate runs when they are published, not on save. A
        // scheduled record edited while it stays scheduled is the same:
        // the approval is voided by the content change, and the
        // scheduler refuses to publish it until it is approved again.
        if ($wasExposed && $willBeExposed) {
            return;
        }

        if (! $willBeExposed) {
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
        $contentFields = ['name', 'slug', 'committee_type_id', 'charter', 'members_heading', 'chair_heading', 'display_order', 'chair_person_id'];

        foreach ($contentFields as $field) {
            if (($data[$field] ?? null) != $original->getAttribute($field)) {
                return true;
            }
        }

        $originalMembers = $original->members
            ->map(fn (Person $person): array => [
                'person_id' => $person->getKey(),
                'role' => filled($person->pivot->role) ? (string) $person->pivot->role : 'Member',
                'display_order' => (int) $person->pivot->display_order,
            ])
            ->sortBy('person_id')
            ->values()
            ->all();
        $newMembers = collect($data['members'] ?? [])
            ->map(fn (array $row): array => [
                'person_id' => (int) $row['person_id'],
                'role' => $row['role'] ?? 'Member',
                'display_order' => (int) ($row['display_order'] ?? 0),
            ])
            ->sortBy('person_id')
            ->values()
            ->all();

        return $originalMembers !== $newMembers;
    }

    /**
     * Editing live content no longer refuses: the save holds the edits as
     * pending changes and the live site is untouched. The approval was
     * for the previous content, so it is voided — a draft or scheduled
     * save clears it here, in the payload; a pending save clears it on
     * the record itself.
     *
     * @param  array<string, mixed>  $data
     */
    protected function guardPublishedContentChange(array &$data, Committee $original): void
    {
        if (! $this->contentChanged($data, $original)) {
            return;
        }

        if ($original->isApproved()) {
            $data['approved_by'] = null;
            $data['approved_at'] = null;
        }
    }

    /**
     * When the save publishes or schedules the committee and the actor
     * holds the approve permission, the publish IS the approval: record
     * the actor as the approver, unless an approval for the unchanged
     * content already stands (then the original approver is kept).
     *
     * @param  array<string, mixed>  $data
     */
    protected function stampApprovalOnPublish(User $actor, array &$data, ?Committee $original): void
    {
        if (! in_array($data['publication_status'] ?? null, [
            PublicationStatus::Published->value,
            PublicationStatus::Scheduled->value,
        ], true)) {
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
            ->whereHas('groups', fn (Builder $group): Builder => $group->where('is_board', true))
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
     * Normalise the Members repeater into the rows the committee syncs.
     * Every member must be a published board member; duplicate people
     * keep the first row; a blank role becomes "Member". The chair
     * always has a row: choosing a chair adds one with no role set when
     * they are not already a member — the admin sets the role in the
     * members list, and the public page falls back to the person's
     * position title until then. An existing row keeps whatever role
     * the admin set for it. No title is ever invented here.
     *
     * @return array<int, array{person_id: int, role: string, display_order: int}>
     */
    private function normalizeMembers(mixed $members, mixed $chairId): array
    {
        $rows = [];

        foreach (is_array($members) ? array_values($members) : [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $personId = is_numeric($row['person_id'] ?? null) ? (int) $row['person_id'] : null;

            if ($personId === null || isset($rows[$personId])) {
                continue;
            }

            $rows[$personId] = [
                'person_id' => $personId,
                'role' => filled($row['role'] ?? null) ? mb_substr(trim((string) $row['role']), 0, 32) : 'Member',
                'display_order' => max(0, (int) ($row['display_order'] ?? 0)),
            ];
        }

        foreach (array_keys($rows) as $personId) {
            $this->assertBoardMember($personId, 'data.members');
        }

        $chairId = is_numeric($chairId) ? (int) $chairId : null;

        if ($chairId !== null && ! isset($rows[$chairId])) {
            $rows[$chairId] = [
                'person_id' => $chairId,
                'role' => '',
                'display_order' => 0,
            ];
        }

        // The repeater's row sequence is the order: dragging rows only
        // changes their sequence, so the numbers are rewritten to match
        // it on save. A typed number that disagrees with the sequence is
        // overwritten — the form says so on the Order field.
        $position = 0;

        foreach ($rows as $personId => $row) {
            $rows[$personId]['display_order'] = $position++;
        }

        return array_values($rows);
    }
}
