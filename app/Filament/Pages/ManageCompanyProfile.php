<?php

namespace App\Filament\Pages;

use App\Enums\PublicationStatus;
use App\Filament\Pages\Schemas\CompanyProfileForm;
use App\Models\CompanyProfile;
use App\Models\ContentRevision;
use App\Models\Media;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Revisions\ContentRevisionRecorder;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Singleton management page for the structured `/company` profile.
 *
 * The public template is developer-controlled; this page edits its fields,
 * never its layout. Publication is an explicit, permissioned transition.
 */
class ManageCompanyProfile extends Page
{
    protected static ?string $slug = 'company-profile';

    protected static ?string $title = 'Company profile';

    protected static ?string $navigationLabel = 'Company profile';

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 3;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    public ?array $data = [];

    public ?int $recordId = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can(Permissions::COMPANY_PROFILE_VIEW) ?? false;
    }

    public function mount(): void
    {
        $this->recordId = CompanyProfile::query()->value('id');

        $this->fillForm();
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->model($this->record())
            ->operation('edit')
            ->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return CompanyProfileForm::configure($schema);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([$this->getSaveFormAction()])
                        ->alignment(Alignment::Start),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('history')
                ->label('History & review')
                ->icon(Heroicon::OutlinedClock)
                ->url(fn (): string => ManageCompanyProfileHistory::getUrl())
                ->visible(fn (): bool => $this->record()->exists
                    && (Auth::user()?->can('view', $this->record()) ?? false)),
        ];
    }

    public function save(): void
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);
        abort_unless($actor->can(Permissions::COMPANY_PROFILE_UPDATE), 403);

        $record = $this->record();

        if ($record->exists) {
            abort_unless($actor->can('update', $record), 403);
        } else {
            abort_unless($actor->can(Permissions::COMPANY_PROFILE_UPDATE), 403);
        }

        $this->callHook('beforeValidate');

        $data = $this->form->getState();

        $this->callHook('afterValidate');

        $data = $this->mutateFormDataBeforeSave($data);
        $candidate = ($record->exists ? $record->replicate() : new CompanyProfile)->fill($data);

        $this->guardPublicationTransition($actor, $candidate, $record->exists ? $record : null);

        $this->callHook('beforeSave');

        DB::transaction(function () use ($data, $record, $actor): void {
            $isNew = ! $record->exists;
            $beforeStatus = $record->exists ? $record->publication_status->value : null;
            $beforePublishedAt = $record->exists ? $record->published_at : null;

            $data['updated_by'] = $actor->getKey();
            $data['created_by'] = $record->exists ? $record->created_by : $actor->getKey();

            $record->fill($data)->save();

            $newRevision = app(ContentRevisionRecorder::class)->record(
                $record,
                $actor,
                $isNew ? 'Initial version.' : null,
                $isNew ? ContentRevision::ORIGIN_CREATE : ContentRevision::ORIGIN_SAVE,
            );

            $willBeExposed = $record->publication_status === PublicationStatus::Published
                || $record->publication_status === PublicationStatus::Scheduled;
            $wasExposed = in_array($beforeStatus, [
                PublicationStatus::Published->value,
                PublicationStatus::Scheduled->value,
            ], true);

            // Company profiles require an approval of the exact current
            // content before any publication, including the first one. A
            // content edit on live content re-checks eligibility as well.
            // This is deliberate maker-checker governance for the company's
            // public identity — unlike pages, projects and people, a live
            // profile's content can only change through the draft → review
            // → approve → publish cycle, so the gate stays on every edit
            // here. See CompanyProfileGovernanceTest.
            if ($willBeExposed && (! $wasExposed || $newRevision !== null)) {
                app(ReviewIntegrity::class)->assertPublishable($record, 'data.publication_status');
            }

            app(PublicationRecorder::class)->recordStatusChange(
                $record,
                $beforeStatus,
                $record->publication_status->value,
                $beforePublishedAt,
                $record->published_at,
                $actor,
            );
        });

        $this->recordId = $record->getKey();

        $this->callHook('afterSave');

        Notification::make()
            ->success()
            ->title('Company profile saved')
            ->body('The structured company profile has been updated.')
            ->send();
    }

    protected function fillForm(): void
    {
        $this->callHook('beforeFill');

        $data = $this->mutateFormDataBeforeFill($this->record()->attributesToArray());

        $this->form->fill($data);

        $this->callHook('afterFill');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['milestones'] = array_values((array) ($data['milestones'] ?? []));
        $data['values'] = array_values((array) ($data['values'] ?? []));

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['milestones'] = $this->cleanMilestones($data['milestones'] ?? null);
        $data['values'] = $this->cleanValues($data['values'] ?? null);

        $validator = Validator::make($data, [
            'heading' => ['required', 'string', 'max:180'],
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'intro' => ['required', 'string', 'max:1000'],
            'about' => ['nullable', 'string', 'max:200000'],
            'history_intro' => ['nullable', 'string', 'max:1000'],
            'mission' => ['nullable', 'string', 'max:2000'],
            'vision' => ['nullable', 'string', 'max:2000'],
            'commercial_operations_year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'head_office' => ['nullable', 'string', 'max:255'],
            'registered_address' => ['nullable', 'string', 'max:1000'],
            'meta_title' => ['nullable', 'string', 'max:60'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'canonical_url' => ['nullable', 'url', 'max:2048'],
            'og_image_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'publication_status' => ['required', 'in:draft,published'],
        ]);

        if ($validator->fails()) {
            $statePath = $this->form->getStatePath();

            $errors = collect($validator->errors()->messages())
                ->mapWithKeys(fn (array $messages, string $key): array => ["{$statePath}.{$key}" => $messages])
                ->all();

            throw ValidationException::withMessages($errors);
        }

        $status = PublicationStatus::fromInput($data['publication_status'] ?? null, PublicationStatus::Draft)
            ?? PublicationStatus::Draft;

        $data['publication_status'] = $status->value;
        $data['published_at'] = $status === PublicationStatus::Published
            ? ($this->record()->published_at ?? now())
            : null;

        // The OG image must be a public image, matching the public media rule.
        if (filled($data['og_image_media_id'] ?? null)) {
            $isPublicImage = Media::query()
                ->whereKey((int) $data['og_image_media_id'])
                ->where('category', Media::CATEGORY_IMAGE)
                ->where('visibility', Media::VISIBILITY_PUBLIC)
                ->exists();

            if (! $isPublicImage) {
                throw ValidationException::withMessages([
                    $this->form->getStatePath().'.og_image_media_id' => 'Choose a public image from the Media Library.',
                ]);
            }
        }

        return $data;
    }

    protected function guardPublicationTransition(User $actor, CompanyProfile $candidate, ?CompanyProfile $original): void
    {
        $wasPublished = $original?->isPublished() ?? false;
        $willBePublished = $candidate->publication_status === PublicationStatus::Published;

        if ($willBePublished && ! $wasPublished) {
            abort_unless($actor->can(Permissions::COMPANY_PROFILE_PUBLISH), 403);
        }

        if ($wasPublished && ! $willBePublished) {
            abort_unless($actor->can(Permissions::COMPANY_PROFILE_PUBLISH), 403);
        }
    }

    protected function getSaveFormAction(): Action
    {
        return Action::make('save')
            ->label('Save company profile')
            ->submit('save')
            ->keyBindings(['mod+s']);
    }

    private function record(): CompanyProfile
    {
        if ($this->recordId !== null) {
            $record = CompanyProfile::query()->find($this->recordId);

            if ($record !== null) {
                return $record;
            }
        }

        return new CompanyProfile;
    }

    /**
     * @return array<int, array{year: string, title: string, description: string|null}>
     */
    private function cleanMilestones(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $milestones = [];

        foreach ($value as $row) {
            if (! is_array($row)) {
                continue;
            }

            $year = trim((string) ($row['year'] ?? ''));
            $title = trim((string) ($row['title'] ?? ''));

            if ($year === '' || $title === '') {
                continue;
            }

            $description = trim((string) ($row['description'] ?? ''));

            $milestones[] = [
                'year' => mb_substr($year, 0, 20),
                'title' => mb_substr($title, 0, 180),
                'description' => $description === '' ? null : mb_substr($description, 0, 500),
            ];
        }

        return $milestones;
    }

    /**
     * @return array<int, array{title: string, description: string|null}>
     */
    private function cleanValues(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $values = [];

        foreach ($value as $row) {
            if (! is_array($row)) {
                continue;
            }

            $title = trim((string) ($row['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $description = trim((string) ($row['description'] ?? ''));

            $values[] = [
                'title' => mb_substr($title, 0, 120),
                'description' => $description === '' ? null : mb_substr($description, 0, 500),
            ];
        }

        return $values;
    }
}
