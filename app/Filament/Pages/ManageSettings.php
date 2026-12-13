<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Schemas\SettingsForm;
use App\Filament\Resources\Enquiries\Widgets\EnquiryEmailWarningWidget;
use App\Mail\TestMail;
use App\Models\SiteSetting;
use App\Support\Pages\ContactFaqs;
use App\Support\Permissions;
use App\Support\Settings\MailSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ManageSettings extends Page
{
    protected static ?string $slug = 'settings';

    protected static ?string $title = 'Site settings';

    protected static ?string $navigationLabel = 'Site settings';

    protected static string|\UnitEnum|null $navigationGroup = 'Settings & advanced';

    protected static ?int $navigationSort = 1;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    public ?array $data = [];

    public ?int $recordId = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can(Permissions::SETTINGS_VIEW) ?? false;
    }

    /**
     * The enquiry-email warning belongs here as well as on the Enquiries
     * list and the dashboard: this is the page where the missing address
     * gets fixed. It hides itself once a recipient exists.
     *
     * @return array<int, class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [
            EnquiryEmailWarningWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTestMail')
                ->label('Send test mail')
                ->icon(Heroicon::OutlinedEnvelope)
                ->visible(fn (): bool => auth()->user()?->can(Permissions::SETTINGS_UPDATE) ?? false)
                ->form([
                    TextInput::make('test_email')
                        ->label('Send a test email to')
                        ->email()
                        ->required()
                        ->maxLength(255),
                ])
                ->modalDescription('Sends a test email using the saved mail settings. Save the settings first if you have just changed them.')
                ->action(function (array $data): void {
                    $recipient = (string) ($data['test_email'] ?? '');

                    try {
                        app(MailSettings::class)->apply();

                        Mail::to($recipient)->send(new TestMail);
                    } catch (\Throwable $exception) {
                        Log::warning('Test email failed.', ['error' => $exception->getMessage()]);

                        Notification::make()
                            ->title('Test email failed')
                            ->body(mb_strimwidth($exception->getMessage(), 0, 200, '...'))
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title('Test email sent')
                        ->body("A test email was sent to {$recipient}.")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function mount(): void
    {
        $this->recordId = SiteSetting::query()->value('id');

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
        return SettingsForm::configure($schema);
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

    public function save(): void
    {
        abort_unless(auth()->user()?->can(Permissions::SETTINGS_UPDATE), 403);

        $this->callHook('beforeValidate');

        $data = $this->form->getState();

        $this->callHook('afterValidate');

        $data = $this->mutateFormDataBeforeSave($data);

        $this->callHook('beforeSave');

        DB::transaction(function () use ($data): void {
            $record = $this->record();

            $data['updated_by'] = auth()->id();
            $data['created_by'] = $record->exists ? $record->created_by : auth()->id();

            $record->fill($data)->save();

            $this->recordId = $record->getKey();
        });

        $this->callHook('afterSave');

        Notification::make()
            ->success()
            ->title('Settings saved')
            ->body('Public site settings have been updated.')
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
        $data['additional_phones'] = (array) ($data['additional_phones'] ?? []);
        $data['additional_emails'] = (array) ($data['additional_emails'] ?? []);

        // The SMTP password is stored encrypted and must never be
        // rendered back into the form, not even masked: leaving it
        // blank keeps the saved value, and the field is only saved
        // when a new value is typed.
        $data['mail_password'] = null;

        // The standard five FAQs are pre-filled so the admin sees them
        // instead of an empty list. They are only a form default: if
        // the admin deletes one and saves, it stays deleted, and if the
        // list is emptied entirely the page falls back to these five
        // when rendering. Pre-filling here (rather than only in the
        // render layer) is what stops a first save from silently
        // wiping the other four.
        $faqs = $data['contact_faqs'] ?? null;

        if (! is_array($faqs)) {
            $faqs = [];
        }

        $faqs = array_values(array_filter(
            $faqs,
            static fn (mixed $faq): bool => is_array($faq) && trim((string) ($faq['question'] ?? '')) !== '',
        ));

        if ($faqs === []) {
            $data['contact_faqs'] = array_map(
                static fn (array $faq): array => ['question' => $faq['question'], 'answer' => $faq['answer']],
                ContactFaqs::defaults(),
            );
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['additional_phones'] = $this->cleanTagList($data['additional_phones'] ?? []);
        $data['additional_emails'] = $this->cleanTagList($data['additional_emails'] ?? []);
        $data['contact_faqs'] = $this->cleanFaqs($data['contact_faqs'] ?? null);

        $validator = Validator::make($data, [
            'additional_phones.*' => ['string', 'max:50'],
            'additional_emails.*' => ['email:rfc', 'max:255'],
        ]);

        if ($validator->fails()) {
            $statePath = $this->form->getStatePath();

            $errors = collect($validator->errors()->messages())
                ->mapWithKeys(fn (array $messages, string $key): array => ["{$statePath}.{$key}" => $messages])
                ->all();

            throw ValidationException::withMessages($errors);
        }

        return $data;
    }

    protected function getSaveFormAction(): Action
    {
        return Action::make('save')
            ->label('Save settings')
            ->submit('save')
            ->keyBindings(['mod+s']);
    }

    private function record(): SiteSetting
    {
        if ($this->recordId !== null) {
            $record = SiteSetting::query()->find($this->recordId);

            if ($record !== null) {
                return $record;
            }
        }

        return new SiteSetting;
    }

    /**
     * @return array<int, string>
     */
    private function cleanTagList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn (mixed $item): string => trim((string) $item), $value),
            static fn (string $item): bool => $item !== '',
        ));
    }

    /**
     * Keep only FAQ rows with a real question and answer, trimmed and
     * re-indexed. A row with an empty question cannot render, and an
     * empty answer would render an empty accordion item.
     *
     * @return array<int, array{question: string, answer: string}>
     */
    private function cleanFaqs(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $faqs = [];

        foreach ($value as $faq) {
            if (! is_array($faq)) {
                continue;
            }

            $question = trim((string) ($faq['question'] ?? ''));
            $answer = trim((string) ($faq['answer'] ?? ''));

            if ($question === '' || trim(strip_tags($answer)) === '') {
                continue;
            }

            $faqs[] = ['question' => $question, 'answer' => $answer];
        }

        return $faqs;
    }
}
