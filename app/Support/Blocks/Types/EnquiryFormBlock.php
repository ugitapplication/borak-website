<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use App\Support\Blocks\Concerns\HasPublicImageSelect;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Enquiry form — the public enquiry form as a page section: invitation
 * copy beside the form card, over an optional background photograph.
 * Submissions post to the existing enquiry endpoint and land in the
 * admin Enquiries inbox; the block owns presentation only. On the
 * homepage this is the contact section, preferred over the plainer
 * Call to Action block.
 */
final class EnquiryFormBlock extends Block
{
    use HasPublicImageSelect;

    public function type(): string
    {
        return 'enquiry_form';
    }

    public function label(): string
    {
        return 'Enquiry form';
    }

    public function category(): string
    {
        return 'Conversion';
    }

    public function description(): string
    {
        return 'Invitation copy beside the public enquiry form, over an optional background photograph.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedEnvelope;
    }

    public function defaultConfig(): array
    {
        return [
            'eyebrow' => null,
            'heading' => 'Add a heading here.',
            'description' => null,
            'background_media_id' => null,
            'submit_label' => 'Send enquiry',
        ];
    }

    public function rules(): array
    {
        return [
            'eyebrow' => ['nullable', 'string', 'max:60'],
            'heading' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:300'],
            'background_media_id' => ['nullable', 'integer'],
            'submit_label' => ['required', 'string', 'max:60'],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->maxLength(60)
                ->helperText('Optional small label above the heading, e.g. "Contact".')
                ->columnSpanFull(),
            TextInput::make('heading')
                ->required()
                ->maxLength(160)
                ->live(onBlur: true)
                ->columnSpanFull(),
            Textarea::make('description')
                ->rows(2)
                ->maxLength(300)
                ->helperText('The invitation beside the form — what happens after a visitor writes.')
                ->columnSpanFull(),
            $this->mediaPicker('background_media_id', 'Background image')
                ->helperText('Optional. A wide photograph (a skyline or a project) behind the section; without one the section is deep navy.')
                ->columnSpanFull(),
            TextInput::make('submit_label')
                ->label('Submit button label')
                ->required()
                ->maxLength(60)
                ->columnSpanFull(),
        ];
    }

    public function mediaIds(array $config): array
    {
        return filled($config['background_media_id'] ?? null)
            ? [(int) $config['background_media_id']]
            : [];
    }

    public function summary(array $config): ?string
    {
        $heading = trim((string) ($config['heading'] ?? ''));

        return $heading !== '' ? $heading : null;
    }
}
