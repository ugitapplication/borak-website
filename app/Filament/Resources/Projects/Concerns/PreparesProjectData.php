<?php

namespace App\Filament\Resources\Projects\Concerns;

use App\Domain\Projects\Services\ProjectMediaSynchronizer;
use App\Domain\Projects\Services\ProjectMediaUploadService;
use App\Enums\ProgressCalculationMode;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\PublicationStatus;
use App\Models\Amenity;
use App\Models\Media;
use App\Models\Project;
use App\Models\ProjectProgressHistory;
use App\Models\ProjectWorkItem;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Projects\ProjectLandmarks;
use App\Support\Projects\ProjectMediaReferenceExtractor;
use App\Support\Projects\ProjectPaymentPlan;
use App\Support\Projects\ProjectSpecifications;
use App\Support\Projects\ProjectUnitTypes;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Publishing\PublicationSchedule;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait PreparesProjectData
{
    /**
     * Media selections are consumed inside handleRecordCreation/Update, after
     * the project row exists, so media can be synchronized atomically with
     * it. Indexed by form field.
     *
     * @var array<string, mixed>
     */
    private array $projectMediaSelections = [];

    /**
     * Direct uploads waiting to be stored through MediaStorageService.
     * Indexed by form field (cover_uploads, gallery_uploads, ...).
     *
     * @var array<string, mixed>
     */
    private array $projectMediaUploads = [];

    /**
     * Amenity IDs selected on the form. Synced with the project write.
     *
     * @var array<int, mixed>
     */
    private array $projectAmenitySelections = [];

    /**
     * Work item rows from the Construction Progress repeater, normalized for
     * persistence. Indexed by display order.
     *
     * `weight` is the exact decimal string written to the column;
     * `weight_hundredths` is used for totals and comparisons.
     *
     * @var list<array{id: int|null, name: string, progress: int, weight: ?string, weight_hundredths: ?int, remarks: ?string, display_order: int}>
     */
    private array $projectWorkItems = [];

    /**
     * Whether construction progress data was present on the submitted form.
     * False lets P0.7-era API/test callers keep working without touching
     * progress fields.
     */
    private bool $projectProgressSubmitted = false;

    /**
     * Mode/manual percentage as they were stored before this save. Captured
     * before the parent write so changes can be recorded accurately.
     */
    private ?ProgressCalculationMode $originalProgressMode = null;

    private ?int $originalManualProgress = null;

    /**
     * Progress mode and manual percentage stashed from the column payload.
     *
     * @var array{mode: ProgressCalculationMode, manual: int|null}
     */
    private array $progressSettings = [
        'mode' => ProgressCalculationMode::Manual,
        'manual' => null,
    ];

    /**
     * Normalise the slug and enum fields coming from the form.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: ProjectStatus, 2: PublicationStatus}
     */
    protected function normalizeSlugAndStatuses(array $data): array
    {
        $slug = Str::slug((string) ($data['slug'] ?? ''));

        if ($slug === '') {
            $slug = Str::slug((string) ($data['name'] ?? ''));
        }

        if ($slug === '') {
            throw ValidationException::withMessages([
                'data.slug' => 'Enter a valid slug containing letters or numbers.',
            ]);
        }

        return [
            $slug,
            ProjectStatus::fromInput($data['project_status'] ?? null, ProjectStatus::Upcoming),
            PublicationStatus::fromInput($data['publication_status'] ?? null, PublicationStatus::Draft),
        ];
    }

    /**
     * Validate and normalise structured project information that is not a
     * plain column value before it reaches the model.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeProjectInformation(array $data): array
    {
        // An unknown or missing type falls back to Apartment: the form
        // always submits a valid type, and older callers never sent one.
        $data['type'] = (ProjectType::fromInput($data['type'] ?? null, ProjectType::Apartment) ?? ProjectType::Apartment)->value;

        $data['specifications'] = ProjectSpecifications::normalize($data['specifications'] ?? null);
        $data['payment_plan'] = ProjectPaymentPlan::normalize($data['payment_plan'] ?? null);

        $this->guardPaymentPlanTotal($data['payment_plan']);

        // Unit types are hidden for Land projects, so a hidden field must
        // never reach the normalizer as null and wipe the stored rows.
        if (array_key_exists('unit_types', $data)) {
            $data['unit_types'] = ProjectUnitTypes::normalize($data['unit_types'] ?? null);
        }

        $data['landmarks'] = ProjectLandmarks::normalize($data['landmarks'] ?? null);
        $data['video_url'] = filled($data['video_url'] ?? null) ? trim((string) $data['video_url']) : null;

        $this->guardCompletionDates($data);

        return $data;
    }

    /**
     * A payment plan whose stages all carry a percent must total
     * exactly 100% — otherwise the public page renders a partial bar
     * with no warning. A stage with its percent still blank means the
     * plan is being composed, so a draft can still be saved mid-edit;
     * only a fully-percented plan that does not add up is rejected.
     * This is a save-time validation (not a live warning) for the
     * same reason the work-item weights are validated: a partial plan
     * must never reach the public page silently.
     *
     * @param  list<array{label: string, percent: int|null, note: string|null}>|null  $plan
     */
    protected function guardPaymentPlanTotal(?array $plan): void
    {
        if ($plan === null || $plan === []) {
            return;
        }

        $total = 0;

        foreach ($plan as $stage) {
            if (($stage['percent'] ?? null) === null) {
                return;
            }

            $total += (int) $stage['percent'];
        }

        if ($total !== 100) {
            throw ValidationException::withMessages([
                'data.payment_plan' => 'Payment plan stages must total exactly 100%. Configured total: '.$total.'%.',
            ]);
        }
    }

    /**
     * Completion dates can never precede the construction start date. Empty
     * values stay nullable; only pairs are compared.
     *
     * @param  array<string, mixed>  $data
     */
    protected function guardCompletionDates(array $data): void
    {
        $start = $this->toDate($data['construction_started_at'] ?? null);

        if ($start === null) {
            return;
        }

        foreach ([
            'expected_completion_at' => 'Expected completion',
            'actual_completion_at' => 'Actual completion',
        ] as $field => $label) {
            $completion = $this->toDate($data[$field] ?? null);

            if ($completion !== null && $completion->lt($start)) {
                throw ValidationException::withMessages([
                    'data.'.$field => $label.' cannot be earlier than the construction start date.',
                ]);
            }
        }
    }

    /**
     * Stash the media selections and direct uploads out of the column payload
     * (they are not columns) so the parent record write never sees them.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function extractMediaSelections(array $data): array
    {
        // The Documents picker was removed from the form: the role no
        // longer arrives in $data, so its stored references are carried
        // forward untouched instead of being synced to empty.
        $documentsSubmitted = array_key_exists('documents', $data);

        foreach (Project::mediaFields() as $field) {
            $this->projectMediaSelections[$field] = $data[$field] ?? null;
            unset($data[$field]);
        }

        if (! $documentsSubmitted) {
            $record = property_exists($this, 'record') ? $this->record : null;

            $this->projectMediaSelections[Project::MEDIA_FIELD_DOCUMENTS] = $record instanceof Project
                ? $record->documentReferences()->pluck('media_id')->map(static fn (mixed $id): string => (string) $id)->all()
                : [];
        }

        foreach (array_keys(ProjectMediaUploadService::FIELD_ROLES) as $field) {
            $this->projectMediaUploads[$field] = $data[$field] ?? null;
            unset($data[$field]);
        }

        return $data;
    }

    /**
     * Stash the amenity selection out of the column payload.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function extractAmenitySelections(array $data): array
    {
        $this->projectAmenitySelections = is_array($data['amenities'] ?? null)
            ? array_values($data['amenities'])
            : [];

        unset($data['amenities']);

        return $data;
    }

    /**
     * Stash the construction progress payload out of the column data.
     *
     * `work_items` is the repeater's array, not a column, so it must never
     * reach the model. The mode and manual percentage are real columns and are
     * normalised here instead.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function extractProgressData(array $data): array
    {
        $this->projectProgressSubmitted = array_key_exists('work_items', $data);

        $record = property_exists($this, 'record') ? $this->record : null;

        if ($record instanceof Project) {
            $this->originalProgressMode = $record->progress_calculation_mode
                ?? ProgressCalculationMode::Manual;
            $this->originalManualProgress = $record->manual_progress_percentage;
        }

        // The Construction Progress tab is hidden for Land projects, so
        // its fields never reach the form payload: keep the stored mode
        // and percentage instead of resetting them.
        if (! $this->projectProgressSubmitted) {
            $this->progressSettings = [
                'mode' => $this->originalProgressMode ?? ProgressCalculationMode::Manual,
                'manual' => $this->originalManualProgress,
            ];

            $data['progress_calculation_mode'] = $this->progressSettings['mode']->value;
            $data['manual_progress_percentage'] = $this->progressSettings['manual'];

            return $data;
        }

        $mode = ProgressCalculationMode::fromInput(
            $data['progress_calculation_mode'] ?? null,
            ProgressCalculationMode::Manual,
        ) ?? ProgressCalculationMode::Manual;

        // The manual percentage is authoritative only in Manual mode. In
        // Automatic mode it is ignored entirely so a stray submission can never
        // overwrite the saved value that must be restored on switch-back.
        $manual = $mode === ProgressCalculationMode::Manual
            ? $this->toPercentage($data['manual_progress_percentage'] ?? null)
            : $this->originalManualProgress;

        $this->progressSettings = [
            'mode' => $mode,
            'manual' => $manual,
        ];

        $this->projectWorkItems = $this->normalizeWorkItems($data['work_items'] ?? []);

        unset($data['work_items'], $data['manual_progress_percentage']);

        $data['progress_calculation_mode'] = $mode->value;
        $data['manual_progress_percentage'] = $manual;

        $this->guardProgressConfiguration();

        return $data;
    }

    /**
     * Prefill the Construction Progress repeater and settings from the record.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function fillProgressData(array $data, Project $project): array
    {
        $data['progress_calculation_mode'] = $project->progress_calculation_mode
            ?? ProgressCalculationMode::Manual;

        if ($data['progress_calculation_mode'] instanceof ProgressCalculationMode) {
            $data['progress_calculation_mode'] = $data['progress_calculation_mode']->value;
        }

        $data['manual_progress_percentage'] = $project->manual_progress_percentage;

        $data['work_items'] = $project->workItems()
            ->get()
            ->map(static fn (ProjectWorkItem $item): array => [
                'name' => $item->name,
                'progress_percentage' => $item->progress_percentage,
                'weight_percentage' => $item->weight_percentage === null
                    ? null
                    : (float) $item->weight_percentage,
                'remarks' => $item->remarks,
                'display_order' => $item->display_order,
            ])
            ->values()
            ->all();

        return $data;
    }

    /**
     * Replace the project's work items and record the resulting history,
     * atomically with the project write.
     *
     * Not submitted (older API/tests): progress columns already carry their
     * own values and work items are left exactly as they are, so no history
     * noise is produced for unrelated saves.
     */
    protected function syncProjectProgress(Project $project, User $actor): void
    {
        if (! $this->projectProgressSubmitted) {
            return;
        }

        $fresh = $project->fresh() ?? $project;

        // `extractProgressData` captured the pre-write column values on pages
        // that have a `record` (edit flow), so the mode change is measured
        // against what was actually stored, not against the row that
        // `parent::handleRecordUpdate` just overwrote.
        $beforeMode = $this->originalProgressMode
            ?? $fresh->progress_calculation_mode
            ?? ProgressCalculationMode::Manual;
        $beforeManual = $this->originalManualProgress ?? $fresh->manual_progress_percentage;

        $modeChanged = $beforeMode !== $this->progressSettings['mode'];
        $manualChanged = $beforeManual !== $this->progressSettings['manual'];

        if ($modeChanged) {
            ProjectProgressHistory::query()->create([
                'project_id' => $project->getKey(),
                'change_type' => 'mode_changed',
                'old_manual_progress_percentage' => $beforeManual,
                'new_manual_progress_percentage' => $this->progressSettings['manual'],
                'old_calculation_mode' => $beforeMode->value,
                'new_calculation_mode' => $this->progressSettings['mode']->value,
                'remarks' => 'Calculation mode switched to '.$this->progressSettings['mode']->label().'.',
                'changed_by' => $actor->getKey(),
            ]);
        } elseif ($manualChanged) {
            ProjectProgressHistory::query()->create([
                'project_id' => $project->getKey(),
                'change_type' => 'manual_progress_updated',
                'old_manual_progress_percentage' => $beforeManual,
                'new_manual_progress_percentage' => $this->progressSettings['manual'],
                'remarks' => 'Manual overall progress updated.',
                'changed_by' => $actor->getKey(),
            ]);
        }

        $existing = ProjectWorkItem::query()
            ->where('project_id', $project->getKey())
            ->get()
            ->keyBy(static fn (ProjectWorkItem $item): int => (int) $item->getKey());

        $seen = [];

        foreach ($this->projectWorkItems as $index => $workItem) {
            $id = $workItem['id'] ?? null;
            $record = $id !== null ? ($existing->get((int) $id) ?? null) : null;

            if ($record instanceof ProjectWorkItem) {
                $seen[] = (int) $record->getKey();
                $this->recordWorkItemChange($record, $workItem, $actor);
            } else {
                $created = $project->workItems()->create([
                    'name' => $workItem['name'],
                    'progress_percentage' => $workItem['progress'],
                    'weight_percentage' => $workItem['weight'],
                    'remarks' => $workItem['remarks'],
                    'display_order' => $workItem['display_order'],
                ]);

                ProjectProgressHistory::query()->create([
                    'project_id' => $project->getKey(),
                    'project_work_item_id' => $created->getKey(),
                    'change_type' => 'work_item_created',
                    'work_item_name' => $created->name,
                    'new_progress_percentage' => $created->progress_percentage,
                    'new_weight_percentage' => $created->weight_percentage,
                    'remarks' => $created->remarks,
                    'changed_by' => $actor->getKey(),
                ]);
            }
        }

        foreach ($existing as $id => $record) {
            if (in_array((int) $id, $seen, true)) {
                continue;
            }

            $record->delete();

            ProjectProgressHistory::query()->create([
                'project_id' => $project->getKey(),
                'project_work_item_id' => $record->getKey(),
                'change_type' => 'work_item_removed',
                'work_item_name' => $record->name,
                'old_progress_percentage' => $record->progress_percentage,
                'old_weight_percentage' => $record->weight_percentage,
                'changed_by' => $actor->getKey(),
            ]);
        }
    }

    /**
     * Re-check the configuration that determines the published percentage.
     * Only Automatic mode needs a valid weighted set; Manual mode always has
     * a number (possibly null) and never depends on the repeater.
     */
    protected function guardProgressConfiguration(): void
    {
        if ($this->progressSettings['mode'] !== ProgressCalculationMode::Automatic) {
            return;
        }

        if ($this->projectWorkItems === []) {
            throw ValidationException::withMessages([
                'data.work_items' => 'Add at least one work item before using automatic progress calculation.',
            ]);
        }

        $total = 0;

        foreach ($this->projectWorkItems as $index => $workItem) {
            if ($workItem['weight_hundredths'] === null) {
                throw ValidationException::withMessages([
                    'data.work_items.'.$index.'.weight_percentage' => 'Set a weight for every work item.',
                ]);
            }

            if ($workItem['weight_hundredths'] < 0) {
                throw ValidationException::withMessages([
                    'data.work_items.'.$index.'.weight_percentage' => 'Weight cannot be negative.',
                ]);
            }

            $total += $workItem['weight_hundredths'];
        }

        if ($total !== 10000) {
            throw ValidationException::withMessages([
                'data.work_items' => 'Work item weights must total exactly 100%. Configured total: '
                    .number_format($total / 100, 2).'%.',
            ]);
        }
    }

    /**
     * Update an existing work item and append history only for real changes.
     *
     * @param  array{name: string, progress: int, weight: ?string, weight_hundredths: ?int, remarks: ?string, display_order: int}  $workItem
     */
    private function recordWorkItemChange(ProjectWorkItem $record, array $workItem, User $actor): void
    {
        $nameChanged = $record->name !== $workItem['name'];
        $progressChanged = $record->progress_percentage !== $workItem['progress'];
        $weightChanged = (string) $record->weight_percentage !== (string) $workItem['weight'];
        $remarksChanged = $record->remarks !== $workItem['remarks'];
        $orderChanged = $record->display_order !== $workItem['display_order'];

        if (! ($nameChanged || $progressChanged || $weightChanged || $remarksChanged || $orderChanged)) {
            return;
        }

        $record->forceFill([
            'name' => $workItem['name'],
            'progress_percentage' => $workItem['progress'],
            'weight_percentage' => $workItem['weight'],
            'remarks' => $workItem['remarks'],
            'display_order' => $workItem['display_order'],
        ])->save();

        ProjectProgressHistory::query()->create([
            'project_id' => $record->project_id,
            'project_work_item_id' => $record->getKey(),
            'change_type' => 'work_item_updated',
            'work_item_name' => $record->name,
            'old_progress_percentage' => $progressChanged ? $record->getOriginal('progress_percentage') : null,
            'new_progress_percentage' => $progressChanged ? $workItem['progress'] : null,
            'old_weight_percentage' => $weightChanged ? $record->getOriginal('weight_percentage') : null,
            'new_weight_percentage' => $weightChanged ? $workItem['weight'] : null,
            'remarks' => $workItem['remarks'],
            'changed_by' => $actor->getKey(),
        ]);
    }

    /**
     * Normalise repeater rows. Repeater UUID keys and partially filled rows
     * are dropped; remaining rows are validated.
     *
     * @return list<array{id?: int, name: string, progress: int, weight: ?string, weight_hundredths: ?int, remarks: ?string, display_order: int}>
     */
    private function normalizeWorkItems(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $items = [];

        foreach (array_values($rows) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $weight = $this->toWeightHundredths($row['weight_percentage'] ?? null);

            $items[] = [
                'id' => isset($row['id']) ? (int) $row['id'] : null,
                'name' => mb_substr($name, 0, 150),
                'progress' => $this->toPercentage($row['progress_percentage'] ?? 0) ?? 0,
                'weight' => $weight === null ? null : $this->hundredthsToDecimal($weight),
                'weight_hundredths' => $weight,
                'remarks' => $this->toOptionalText($row['remarks'] ?? null),
                // Order follows the repeater state, so dragging rows re-orders them.
                'display_order' => count($items),
            ];
        }

        return $items;
    }

    /**
     * Parse a percentage into whole hundredths, e.g. "25.50" => 2550.
     * Weights are decimal(5,2), so string parsing keeps them exact.
     */
    private function toWeightHundredths(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $number = trim((string) $value);

        if (! is_numeric($number)) {
            throw ValidationException::withMessages([
                'data.work_items' => 'Work item weights must be numbers.',
            ]);
        }

        $negative = str_starts_with($number, '-');
        $number = ltrim($number, '-');
        $parts = explode('.', $number, 2);
        $whole = (int) ($parts[0] ?? '0');
        $fraction = str_pad(substr((string) ($parts[1] ?? ''), 0, 2), 2, '0');
        $hundredths = $whole * 100 + (int) $fraction;

        return $negative ? -$hundredths : $hundredths;
    }

    private function hundredthsToDecimal(int $hundredths): string
    {
        $sign = $hundredths < 0 ? '-' : '';
        $hundredths = abs($hundredths);

        return sprintf('%s%d.%02d', $sign, intdiv($hundredths, 100), $hundredths % 100);
    }

    private function toPercentage(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $number = (int) round((float) $value);

        if ($number < 0 || $number > 100) {
            throw ValidationException::withMessages([
                'data.manual_progress_percentage' => 'Progress must be between 0 and 100.',
            ]);
        }

        return $number;
    }

    private function toOptionalText(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : mb_substr($value, 0, 500);
    }

    /**
     * Prefill media selections on the edit form from the project's stored
     * references.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function fillMediaSelections(array $data, Project $project): array
    {
        $coverReference = $project->coverReference;

        $data['cover'] = $coverReference ? (string) $coverReference->media_id : null;

        $beatReference = $project->beatReference;

        $data['beat'] = $beatReference ? (string) $beatReference->media_id : null;

        foreach ([
            Project::MEDIA_FIELD_GALLERY => $project->galleryReferences(),
            Project::MEDIA_FIELD_FLOOR_PLANS => $project->floorPlanReferences(),
        ] as $field => $query) {
            $data[$field] = $query->pluck('media_id')
                ->map(static fn (mixed $id): array => ['media_id' => (string) $id])
                ->all();
        }

        foreach ([
            Project::MEDIA_FIELD_BROCHURES => $project->brochureReferences(),
            Project::MEDIA_FIELD_DOCUMENTS => $project->documentReferences(),
        ] as $field => $query) {
            $data[$field] = $query->pluck('media_id')
                ->map(static fn (mixed $id): string => (string) $id)
                ->all();
        }

        foreach (array_keys(ProjectMediaUploadService::FIELD_ROLES) as $field) {
            $data[$field] = [];
        }

        return $data;
    }

    /**
     * Prefill the amenity picker (active amenities plus any already assigned,
     * so an inactive assignment can still be reviewed and removed).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function fillAmenitySelections(array $data, Project $project): array
    {
        $data['amenities'] = $project->amenities()
            ->pluck('amenities.id')
            ->map(static fn (mixed $id): string => (string) $id)
            ->all();

        return $data;
    }

    /**
     * Enforce the publishing lifecycle on the server, independently of the
     * Filament action visibility.
     */
    protected function guardPublicationTransition(User $actor, Project $candidate, ?Project $original = null): void
    {
        $wasPublished = $original?->publication_status === PublicationStatus::Published;
        $wasScheduled = $original?->publication_status === PublicationStatus::Scheduled;
        $willBePublished = $candidate->publication_status === PublicationStatus::Published;
        $willBeScheduled = $candidate->publication_status === PublicationStatus::Scheduled;

        $wasExposed = $wasPublished || $wasScheduled || $original?->publication_status === PublicationStatus::Changed;
        $willBeExposed = $willBePublished || $willBeScheduled || $candidate->publication_status === PublicationStatus::Changed;

        if ($willBeExposed && ! $wasExposed) {
            abort_unless($actor->can(Permissions::PROJECTS_PUBLISH), 403);

            if (blank($candidate->short_description)) {
                throw ValidationException::withMessages([
                    'data.short_description' => 'Add a short description before publishing or scheduling.',
                ]);
            }
        }

        // A scheduled project must keep a short description: the scheduler
        // will make it public without any further review.
        if ($willBeScheduled && blank($candidate->short_description)) {
            throw ValidationException::withMessages([
                'data.short_description' => 'Add a short description before scheduling.',
            ]);
        }

        if ($wasExposed && ! $willBeExposed) {
            abort_unless($actor->can(Permissions::PROJECTS_PUBLISH), 403);
        }
    }

    /**
     * Convert the publication status and scheduled datetime from the form into
     * the columns that are persisted.
     *
     * The datetime is entered in config('publishing.timezone') and stored as
     * UTC; publishing immediately always records the actual publication time.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizePublication(array $data, ?Project $original = null): array
    {
        $status = PublicationStatus::fromInput($data['publication_status'] ?? null, PublicationStatus::Draft)
            ?? PublicationStatus::Draft;
        $scheduledFor = $data['scheduled_for'] ?? null;

        unset($data['scheduled_for']);

        if ($status === PublicationStatus::Scheduled) {
            $utc = PublicationSchedule::toUtc($scheduledFor);

            if ($utc === null) {
                throw ValidationException::withMessages([
                    'data.scheduled_for' => 'Choose the date and time when the project should be published.',
                ]);
            }

            if (! PublicationSchedule::isFuture($utc)) {
                throw ValidationException::withMessages([
                    'data.scheduled_for' => 'The scheduled publication time must be in the future.',
                ]);
            }

            $data['published_at'] = $utc;

            return $data;
        }

        if ($status === PublicationStatus::Published) {
            $data['published_at'] = $original?->publication_status === PublicationStatus::Published
                && $original->published_at !== null
                    ? $original->published_at
                    : now();

            return $data;
        }

        $data['published_at'] = null;

        return $data;
    }

    /**
     * Record the publication lifecycle event for a saved project.
     *
     * The recorder derives the event from the before/after status pair, so
     * ordinary edits that do not touch publication produce no event.
     */
    protected function recordPublicationEvent(
        Project $project,
        ?string $beforeStatus,
        ?DateTimeInterface $beforePublicationDate,
        User $actor,
    ): void {
        app(PublicationRecorder::class)->recordStatusChange(
            $project,
            $beforeStatus,
            $project->publication_status->value,
            $beforePublicationDate,
            $project->published_at,
            $actor,
        );
    }

    /**
     * Store direct uploads through the central media pipeline, then merge
     * their IDs with the Media Library selections.
     *
     * Ordered roles append new uploads after the selected library items;
     * a new cover or feature photo replaces the selected one.
     *
     * @return array{ids: array<string, list<int>>, media: list<Media>}
     *
     * @throws ValidationException
     */
    protected function storeProjectMediaUploads(User $actor): array
    {
        if (! $this->hasProjectMediaUploads()) {
            return ['ids' => [], 'media' => []];
        }

        abort_unless($actor->can(Permissions::MEDIA_UPLOAD), 403);

        $result = app(ProjectMediaUploadService::class)->store($this->projectMediaUploads, $actor);

        foreach ($result['ids'] as $role => $ids) {
            if ($ids === []) {
                continue;
            }

            if ($role === Project::MEDIA_FIELD_COVER || $role === Project::MEDIA_FIELD_BEAT) {
                $this->projectMediaSelections[$role] = [$ids[0]];

                continue;
            }

            $existing = $this->projectMediaSelections[$role] ?? [];
            $existing = is_array($existing) ? array_values($existing) : [$existing];

            $this->projectMediaSelections[$role] = array_merge($existing, $ids);
        }

        return $result;
    }

    /**
     * Replace the project's media references atomically with the project
     * write, including the embedded description images extracted from the
     * stored rich text.
     *
     * Must run inside the same database transaction as the project write so a
     * rejected or failed reference update rolls the project change back.
     */
    protected function syncProjectMedia(Project $project): void
    {
        $selections = $this->projectMediaSelections;

        unset($selections[Project::MEDIA_FIELD_DESCRIPTION]);

        $html = (string) $project->detailed_description;

        $selections[Project::MEDIA_FIELD_DESCRIPTION] = $html === ''
            ? []
            : app(ProjectMediaReferenceExtractor::class)->extract($html);

        app(ProjectMediaSynchronizer::class)->sync($project, $selections);
    }

    /**
     * Replace the amenity assignments atomically with the project write.
     *
     * Unknown IDs and inactive amenities that are not already assigned are
     * rejected; duplicates are collapsed by the pivot's unique constraint
     * and sync().
     */
    protected function syncProjectAmenities(Project $project): void
    {
        $requested = [];

        foreach ($this->projectAmenitySelections as $value) {
            if (is_int($value) || (is_string($value) && ctype_digit($value))) {
                $requested[] = (int) $value;
            } elseif (is_array($value) && isset($value['id'])) {
                $requested[] = (int) $value['id'];
            }
        }

        $requested = array_values(array_unique(array_filter($requested, static fn (int $id): bool => $id > 0)));

        $assigned = $project->amenities()->pluck('amenities.id')->map(static fn (mixed $id): int => (int) $id)->all();

        $allowed = $requested === []
            ? []
            : Amenity::query()
                ->whereIn('id', $requested)
                ->where(function ($query) use ($assigned): void {
                    $query->active();

                    if ($assigned !== []) {
                        $query->orWhereIn('id', $assigned);
                    }
                })
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

        if (count($allowed) !== count($requested)) {
            throw ValidationException::withMessages([
                'data.amenities' => 'One or more selected amenities are unavailable. Refresh the form and try again.',
            ]);
        }

        $project->amenities()->sync($allowed);
    }

    private function hasProjectMediaUploads(): bool
    {
        foreach (array_keys(ProjectMediaUploadService::FIELD_ROLES) as $field) {
            $value = $this->projectMediaUploads[$field] ?? null;

            if ($value instanceof UploadedFile) {
                return true;
            }

            if (is_array($value) && array_filter(
                $value,
                static fn (mixed $file): bool => $file instanceof UploadedFile,
            ) !== []) {
                return true;
            }
        }

        return false;
    }

    private function toDate(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->startOfDay();
        }

        if (blank($value)) {
            return null;
        }

        return CarbonImmutable::parse((string) $value)->startOfDay();
    }
}
