<?php

namespace App\Filament\Pages\Schemas;

use App\Filament\Blocks\Components\MediaPickerField;
use App\Filament\RichEditor\Plugins\MediaImagePlugin;
use App\Rules\ValidPublicImage;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class SettingsForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Company identity')
                    ->description('Used across the public header, footer and metadata. Leave a field empty to fall back to the configured default.')
                    ->schema([
                        TextInput::make('company_name')
                            ->label('Company name')
                            ->maxLength(255)
                            ->placeholder((string) config('site.name'))
                            ->helperText('Empty falls back to the configured site name.'),
                        TextInput::make('tagline')
                            ->maxLength(255)
                            ->placeholder((string) config('site.tagline'))
                            ->helperText('Empty falls back to the configured tagline.'),
                        MediaPickerField::make('logo_media_id')
                            ->label('Logo (light backgrounds)')
                            ->helperText('Shown on the solid header. Leave empty to use the built-in logo.')
                            ->rule(new ValidPublicImage),
                        MediaPickerField::make('logo_light_media_id')
                            ->label('Logo (dark backgrounds)')
                            ->helperText('Shown over the hero photo, in the menu overlay and in the footer. Leave empty to use the built-in light logo.')
                            ->rule(new ValidPublicImage),
                        MediaPickerField::make('favicon_media_id')
                            ->label('Favicon')
                            ->helperText('Only public images from the Media Library are available.')
                            ->rule(new ValidPublicImage),
                        Textarea::make('company_description')
                            ->label('Company description')
                            ->rows(3)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Contact information')
                    ->description('The primary phone and email power the footer and contact page; offices are managed separately.')
                    ->schema([
                        TextInput::make('primary_phone')
                            ->label('Primary phone')
                            ->maxLength(50),
                        TextInput::make('whatsapp_number')
                            ->label('WhatsApp number')
                            ->maxLength(50)
                            ->helperText('With country code, e.g. +8801XXXXXXXXX. Powers the WhatsApp buttons on the contact page; empty hides them.'),
                        TextInput::make('primary_email')
                            ->label('Primary email')
                            ->email()
                            ->maxLength(255)
                            ->live(debounce: 500)
                            ->helperText('Shown on the site as the public contact email. Website enquiries go here too, unless a separate “Enquiries go to” address is set below.'),
                        TextInput::make('enquiry_email')
                            ->label('Enquiries go to')
                            ->email()
                            ->maxLength(255)
                            ->live(debounce: 500)
                            ->helperText(fn (Get $get): string => self::enquiryEmailHelperText($get('enquiry_email'), $get('primary_email'))),
                        Placeholder::make('enquiry_email_warning')
                            ->hiddenLabel()
                            ->content('No enquiry email is configured — website enquiries are stored in the Enquiries inbox, but no email is sent. Set an “Enquiries go to” address above.')
                            ->visible(fn (Get $get): bool => blank($get('enquiry_email')) && blank($get('primary_email')))
                            ->columnSpanFull(),
                        TagsInput::make('additional_phones')
                            ->label('Additional phones')
                            ->placeholder('Add a phone number')
                            ->helperText('Optional. Each entry is validated to 50 characters.')
                            ->columnSpanFull(),
                        TagsInput::make('additional_emails')
                            ->label('Additional emails')
                            ->placeholder('Add an email address')
                            ->helperText('Optional. Each entry must be a valid email address.')
                            ->columnSpanFull(),
                        Textarea::make('registered_address')
                            ->label('Registered office address')
                            ->rows(2)
                            ->maxLength(500)
                            ->columnSpanFull(),
                        Textarea::make('general_contact')
                            ->label('General contact information')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Investor relations contact')
                    ->description('Shown on the Investor Relations contact page. Leave all four fields empty to keep the honest “not published yet” message instead of an incomplete contact card.')
                    ->schema([
                        TextInput::make('investor_contact_name')
                            ->label('Contact person')
                            ->maxLength(255)
                            ->helperText('The person investors should address, usually the Company Secretary.'),
                        TextInput::make('investor_contact_designation')
                            ->label('Their role')
                            ->maxLength(255)
                            ->placeholder('Company Secretary')
                            ->helperText('Shown under the name, e.g. Company Secretary.'),
                        TextInput::make('investor_email')
                            ->label('Investor relations email')
                            ->email()
                            ->maxLength(255)
                            ->helperText('The address investors write to. Leave empty to hide the email from the page.'),
                        TextInput::make('investor_phone')
                            ->label('Investor relations phone')
                            ->maxLength(50)
                            ->helperText('The number investors call. Leave empty to hide the phone from the page.'),
                    ])
                    ->columns(2),
                Section::make('Mail')
                    ->description('Outgoing email for website enquiries. Leave a field empty to keep using the mail settings from the server configuration (.env). Save the settings, then send a test email to verify them.')
                    ->schema([
                        TextInput::make('mail_host')
                            ->label('SMTP host')
                            ->maxLength(255)
                            ->placeholder('smtp.example.com')
                            ->helperText('The SMTP server that sends enquiry emails. Leave empty to keep using the server mail settings.'),
                        TextInput::make('mail_port')
                            ->label('SMTP port')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(65535)
                            ->placeholder('587')
                            ->helperText('Common ports: 587 for TLS, 465 for SSL.'),
                        Select::make('mail_encryption')
                            ->label('Encryption')
                            ->options([
                                '' => 'None (no encryption)',
                                'tls' => 'TLS',
                                'ssl' => 'SSL',
                            ])
                            ->helperText('Leave as None when the server does not use encryption.'),
                        TextInput::make('mail_username')
                            ->label('SMTP username')
                            ->maxLength(255)
                            ->autocomplete(false)
                            ->helperText('Leave empty when the server does not need a username.'),
                        TextInput::make('mail_password')
                            ->label('SMTP password')
                            ->password()
                            ->revealable(false)
                            ->maxLength(255)
                            ->autocomplete(false)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText('Leave blank to keep the saved password.'),
                        TextInput::make('mail_from_address')
                            ->label('From address')
                            ->email()
                            ->maxLength(255)
                            ->helperText('The address enquiry emails are sent from. Leave empty to keep the server default.'),
                        TextInput::make('mail_from_name')
                            ->label('From name')
                            ->maxLength(255)
                            ->helperText('Shown as the sender name. Leave empty to keep the server default.'),
                    ])
                    ->columns(2),
                Section::make('Contact page')
                    ->description('The hero photo and the “Before you ask” questions on the Contact page. Changes apply to the live page as soon as you save — there is no review step, like the other contact details on this page.')
                    ->schema([
                        MediaPickerField::make('contact_hero_media_id')
                            ->label('Contact hero image')
                            ->helperText('Shown at the top of the Contact page. Leave empty to use the Borak Mehnur photo; when that is not in the Media Library the hero stays deep navy.')
                            ->rule(new ValidPublicImage)
                            ->columnSpanFull(),
                        Repeater::make('contact_faqs')
                            ->label('Frequently asked questions')
                            ->schema([
                                TextInput::make('question')
                                    ->label('Question')
                                    ->required()
                                    ->maxLength(200),
                                RichEditor::make('answer')
                                    ->label('Answer')
                                    ->required()
                                    ->fileAttachments(false)
                                    ->plugins([MediaImagePlugin::make()])
                                    ->helperText('Answers can use live details instead of typed numbers: {phone} becomes the primary phone, {email} the primary email, {hours} the head office hours, and {office_address} becomes “ at <address>” when an address is set. When a detail is not set, {phone} and {email} fall back to pointing at this page, and a question using {hours} is hidden until hours are set — so a changed phone number never leaves a stale one in an answer.')
                                    ->columnSpanFull(),
                            ])
                            ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                            ->reorderable()
                            ->collapsible()
                            ->addActionLabel('Add question')
                            ->helperText('Shown in the “Before you ask” section on the Contact page, in this order. Leave the list empty to show the standard five questions.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Social media')
                    ->description('Links shown in the footer and contact page. Leave all empty to hide the social block.')
                    ->schema([
                        self::socialInput('facebook_url', 'Facebook'),
                        self::socialInput('linkedin_url', 'LinkedIn'),
                        self::socialInput('youtube_url', 'YouTube'),
                        self::socialInput('instagram_url', 'Instagram'),
                    ])
                    ->columns(2),
                Section::make('Integrations')
                    ->description('Third-party services the public site uses.')
                    ->schema([
                        TextInput::make('google_maps_api_key')
                            ->label('Google Maps API key')
                            ->maxLength(255)
                            ->autocomplete(false)
                            ->helperText('Optional upgrade for the project locations map on the homepage: with a key the map is Google Maps, without one it uses OpenStreetMap. To use Google: create a browser key in Google Cloud, enable the Maps JavaScript API, and restrict the key to this website.')
                            ->columnSpanFull(),
                        TextInput::make('google_analytics_measurement_id')
                            ->label('Google Analytics measurement ID')
                            ->maxLength(255)
                            ->placeholder('G-XXXXXXXXXX')
                            ->autocomplete(false)
                            ->helperText('The GA4 measurement ID from the Google Analytics property — it starts with G-. Leave empty to keep analytics off: no tracking tag renders anywhere until an ID is saved here.')
                            ->columnSpanFull(),
                    ]),
                Section::make('Default SEO')
                    ->description('Fallback metadata used when a page has none of its own.')
                    ->schema([
                        TextInput::make('seo_default_title')
                            ->label('Default SEO title')
                            ->maxLength(60),
                        Textarea::make('seo_default_description')
                            ->label('Default SEO description')
                            ->rows(2)
                            ->maxLength(160)
                            ->helperText('Kept to a maximum of 160 characters for search results.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    /**
     * Plain-language statement of where website enquiries currently go,
     * so the effective recipient is visible while editing either address.
     */
    private static function enquiryEmailHelperText(mixed $enquiryEmail, mixed $primaryEmail): string
    {
        $enquiryEmail = is_string($enquiryEmail) ? trim($enquiryEmail) : '';
        $primaryEmail = is_string($primaryEmail) ? trim($primaryEmail) : '';

        if ($enquiryEmail !== '') {
            return "Website enquiries are emailed to {$enquiryEmail}. Changing the Primary email does not change this.";
        }

        if ($primaryEmail !== '') {
            return "Leave empty to keep sending enquiries to the Primary email ({$primaryEmail}).";
        }

        return 'No enquiry email is set — enquiries are stored in the Enquiries inbox, but no email is sent until an address is set here or as the Primary email.';
    }

    private static function socialInput(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->url()
            ->maxLength(2048)
            ->placeholder('https://')
            ->helperText('Leave empty to hide this link.');
    }
}
