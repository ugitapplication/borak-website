<?php

namespace App\Filament\Resources\People\Concerns;

use App\Enums\PublicationStatus;
use App\Enums\RedirectStatusCode;
use App\Models\Committee;
use App\Models\LeadershipGroup;
use App\Models\Media;
use App\Models\Person;
use App\Models\Redirect;
use App\Models\User;
use App\Support\Media\MediaStorageService;
use App\Support\Media\MediaValidationException;
use App\Support\Permissions;
use App\Support\Publishing\PublicationSchedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

trait PreparesPersonData
{
    /**
     * A directly-uploaded message PDF, stashed out of the column payload
     * during normalisation and stored by the page before the record
     * write — the same split PreparesProjectData uses for its uploads,
     * so a failed save can discard the file instead of orphaning it.
     */
    private ?UploadedFile $messageDocumentUpload = null;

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
        $this->assertSlugNotHeldByTrashedRecord($data['slug'], $original);
        $this->createSlugRedirectIfNeeded($data, $actor, $original);
        $data['representing'] = filled($data['representing'] ?? null)
            ? mb_substr(trim((string) $data['representing']), 0, 150)
            : null;
        $data['credentials'] = filled($data['credentials'] ?? null)
            ? mb_substr(trim((string) $data['credentials']), 0, 150)
            : null;
        $data['memberships'] = $this->normalizeMemberships($data['memberships'] ?? []);
        // A missing committees key means the field did not submit (a live
        // record's repeater is read-only, so it cannot submit a change):
        // leave the pivot untouched. An empty array is a real edit — it
        // clears every committee.
        $data['committees'] = array_key_exists('committees', $data)
            ? $this->normalizeCommittees($data['committees'])
            : null;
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
        // The direct upload is not a column: stash it for the page to
        // store before the record write, and keep it out of the payload.
        $this->messageDocumentUpload = $data['message_document_upload'] instanceof UploadedFile
            ? $data['message_document_upload']
            : null;
        unset($data['message_document_upload']);
        $this->assertPublicMessageDocument($data['message_document_media_id'] ?? null);
        $this->guardPublicationTransition($actor, $data, $original);

        return $data;
    }

    /**
     * Store the stashed message-PDF upload through the central media
     * pipeline as a public document, and return the created record. An
     * upload replaces any library document selected on the form — the
     * caller sets message_document_media_id from the result before the
     * record write, and discards the media if that write then fails.
     * Nothing is stored when no file was uploaded.
     */
    protected function storeMessageDocumentUpload(User $actor): ?Media
    {
        $file = $this->messageDocumentUpload;
        $this->messageDocumentUpload = null;

        if (! $file instanceof UploadedFile) {
            return null;
        }

        abort_unless($actor->can(Permissions::MEDIA_UPLOAD), 403);

        try {
            $media = app(MediaStorageService::class)->store($file, [
                'visibility' => Media::VISIBILITY_PUBLIC,
            ], $actor);
        } catch (MediaValidationException $exception) {
            throw ValidationException::withMessages([
                'data.message_document_upload' => $exception->messages,
            ]);
        }

        if (! $media->isDocument() || $media->mime_type !== 'application/pdf') {
            $this->discardUploadedMedia($media);

            throw ValidationException::withMessages([
                'data.message_document_upload' => 'Upload a PDF document for this field.',
            ]);
        }

        return $media;
    }

    /**
     * Remove media created by a failed save (and its files). Records are
     * guaranteed unreferenced because the record transaction rolled back.
     * Every failure is swallowed so the original exception is never masked.
     */
    protected function discardUploadedMedia(?Media $media): void
    {
        if (! $media instanceof Media) {
            return;
        }

        try {
            app(MediaStorageService::class)->delete($media);
        } catch (Throwable) {
            // Best effort cleanup; the original exception is rethrown by
            // the caller.
        }
    }

    /**
     * The form rule only sees a filled slug, so a blank slug — generated
     * from the name here — could still land on a soft-deleted row's
     * address. The model hook would hand back that same slug (its query
     * ignores trashed rows) and the database unique index would reject
     * the insert with a 500. Block it here instead, with the same
     * restore hint the form shows.
     */
    private function assertSlugNotHeldByTrashedRecord(string $slug, ?Person $original): void
    {
        $held = Person::onlyTrashed()
            ->where('slug', $slug)
            ->when($original !== null, fn ($query) => $query->whereKeyNot($original->getKey()))
            ->exists();

        if ($held) {
            throw ValidationException::withMessages([
                'data.slug' => 'A deleted leadership record already uses this address. Restore it from the Leadership list (Trashed filter) or choose a different address.',
            ]);
        }
    }

    /**
     * D-6: when a published record's slug changes, the old public address
     * gets a redirect to the new one. Only a currently-public old slug
     * qualifies — a draft was never served, so it has no links to save.
     * Runs here, in normalisation, because both save paths write the new
     * slug to the live row: the direct update, and the pending save (the
     * slug is a live field there too).
     *
     * Existing-redirect choice: a redirect already using the old source
     * is UPDATED to the new target, never duplicated — the source path
     * is unique, so a second row cannot exist, and updating keeps one
     * live rule. A deliberate 410 (Gone) for the old address is left
     * alone. Redirects that pointed AT the old address are flattened to
     * the new one, so a second rename (A → B → C) does not strand
     * /company/leadership/a on the retired /b — except a redirect whose
     * source IS the new address, which is left alone rather than turned
     * into a self-loop.
     */
    private function createSlugRedirectIfNeeded(array $data, User $actor, ?Person $original): void
    {
        if ($original === null || ! $original->isPublished()) {
            return;
        }

        $oldSlug = (string) $original->slug;
        $newSlug = (string) ($data['slug'] ?? '');

        if ($oldSlug === '' || $newSlug === '' || $oldSlug === $newSlug) {
            return;
        }

        $oldPath = '/company/leadership/'.$oldSlug;
        $newPath = '/company/leadership/'.$newSlug;

        Redirect::query()
            ->where('target_url', $oldPath)
            ->where('source_path', '!=', $newPath)
            ->update([
                'target_url' => $newPath,
                'updated_by' => $actor->getKey(),
            ]);

        $redirect = Redirect::query()->firstOrNew(['source_path' => $oldPath]);

        if ($redirect->exists && $redirect->isGone()) {
            return;
        }

        $isNew = ! $redirect->exists;

        $redirect->fill([
            'target_url' => $newPath,
            'status_code' => RedirectStatusCode::PermanentlyMoved->value,
            'is_active' => true,
            'note' => 'Leadership record “'.$original->name.'” moved from '.$oldPath.'.',
            'updated_by' => $actor->getKey(),
        ]);

        if ($isNew) {
            $redirect->created_by = $actor->getKey();
        }

        $redirect->save();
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

        // The repeater's row sequence is the order: dragging rows only
        // changes their sequence, so the numbers are rewritten to match
        // it on save. A typed number that disagrees with the sequence is
        // overwritten — the form says so on the Order field.
        $position = 0;

        foreach ($rows as $groupId => $row) {
            $rows[$groupId]['display_order'] = $position++;
        }

        return array_values($rows);
    }

    /**
     * Normalise the Committees repeater into the rows the person syncs:
     * one row per committee with the pivot role and order. Unknown
     * committees are a form error, duplicate committees keep the first
     * row, and the role defaults to "Member" — the same pivot
     * CommitteeForm writes from the other side. A person may sit on no
     * committees at all.
     *
     * @return array<int, array{committee_id: int, role: string, display_order: int}>
     */
    private function normalizeCommittees(mixed $committees): array
    {
        $rows = [];

        foreach (is_array($committees) ? array_values($committees) : [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $committeeId = is_numeric($row['committee_id'] ?? null) ? (int) $row['committee_id'] : null;

            if ($committeeId === null || isset($rows[$committeeId])) {
                continue;
            }

            $rows[$committeeId] = [
                'committee_id' => $committeeId,
                'role' => filled($row['role'] ?? null) ? mb_substr(trim((string) $row['role']), 0, 32) : 'Member',
                'display_order' => max(0, (int) ($row['display_order'] ?? 0)),
            ];
        }

        $knownIds = Committee::query()->whereKey(array_keys($rows))->pluck('id')->all();

        foreach (array_keys($rows) as $committeeId) {
            if (! in_array($committeeId, $knownIds, true)) {
                throw ValidationException::withMessages([
                    'data.committees' => 'Choose a committee from the list.',
                ]);
            }
        }

        // Same rule as memberships: the row sequence is the order.
        $position = 0;

        foreach ($rows as $committeeId => $row) {
            $rows[$committeeId]['display_order'] = $position++;
        }

        return array_values($rows);
    }

    /**
     * Replace this person's committee memberships with the given rows.
     * The mirror of Committee::syncMembers from the other side of the
     * same pivot — kept here (rather than on the model) so the whole
     * Person-side committee write lives in this trait with the
     * normalisation. Person::syncCommittees is the natural future home
     * once the pending-snapshot chain carries committees too.
     *
     * @param  array<int, array{committee_id: mixed, role?: mixed, display_order?: mixed}>  $committees
     */
    protected function syncPersonCommittees(Person $person, array $committees): void
    {
        $rows = [];

        foreach ($committees as $row) {
            if (! is_array($row)) {
                continue;
            }

            $committeeId = is_numeric($row['committee_id'] ?? null) ? (int) $row['committee_id'] : null;

            if ($committeeId === null || isset($rows[$committeeId])) {
                continue;
            }

            $rows[$committeeId] = [
                'role' => filled($row['role'] ?? null) ? mb_substr(trim((string) $row['role']), 0, 32) : 'Member',
                'display_order' => max(0, (int) ($row['display_order'] ?? 0)),
            ];
        }

        $validIds = Committee::query()->whereKey(array_keys($rows))->pluck('id')->all();
        $rows = array_intersect_key($rows, array_flip($validIds));

        $person->committees()->sync($rows);
        $person->unsetRelation('committees');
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
