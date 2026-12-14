<?php

namespace App\Support\Settings;

use App\Models\Media;
use App\Models\Office;
use App\Models\SiteSetting;
use App\Support\Media\MediaUrlResolver;
use App\Support\Pages\ContactFaqs;
use Illuminate\Support\Facades\Cache;

/**
 * Single public accessor for site identity, contact details, social links,
 * SEO defaults and office locations.
 *
 * Settings are cached as a safe, fully-resolved public snapshot. Only scalar
 * values that are safe to expose (never media URLs or private data) are
 * cached; logo and favicon are resolved fresh from their Media ID on each
 * call so a missing, trashed or private record falls back gracefully.
 * Empty settings fall back to config/site.php so the public site keeps
 * working before anything is configured in the admin panel.
 */
final class SettingsService
{
    public const CACHE_KEY = 'site_settings.public';

    public function __construct(
        private readonly MediaUrlResolver $mediaUrls,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        try {
            $snapshot = Cache::rememberForever(self::CACHE_KEY, fn (): array => $this->buildSnapshot());
        } catch (\Throwable) {
            // A cache outage must never take the public site down; fall back to
            // building the snapshot directly for this request.
            $snapshot = $this->buildSnapshot();
        }

        // A snapshot cached before a key existed (a newly added setting) must
        // never fatal: fill any missing top-level key with its default.
        return array_merge([
            'logo_light_media_id' => null,
            'enquiry_email' => null,
            'contact_hero_media_id' => null,
            'contact_faqs' => null,
            'google_analytics_measurement_id' => null,
            'investor_contact_name' => null,
            'investor_contact_designation' => null,
            'investor_email' => null,
            'investor_phone' => null,
        ], $snapshot);
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function companyName(): string
    {
        return $this->snapshot()['company_name'];
    }

    public function tagline(): ?string
    {
        return $this->snapshot()['tagline'];
    }

    public function companyDescription(): ?string
    {
        return $this->snapshot()['company_description'];
    }

    public function primaryPhone(): ?string
    {
        return $this->snapshot()['primary_phone'];
    }

    public function whatsappNumber(): ?string
    {
        // The snapshot is cached; a snapshot written before this key
        // existed must read as "not set", never crash the page.
        return $this->snapshot()['whatsapp_number'] ?? null;
    }

    /** wa.me wants digits only, country code included. */
    public function whatsappUrl(?string $prefill = null): ?string
    {
        $number = $this->whatsappNumber();

        if ($number === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $number);

        if ($digits === '') {
            return null;
        }

        $url = 'https://wa.me/'.$digits;

        if (filled($prefill)) {
            $url .= '?text='.urlencode($prefill);
        }

        return $url;
    }

    /**
     * @return array<int, string>
     */
    public function additionalPhones(): array
    {
        return $this->snapshot()['additional_phones'];
    }

    public function primaryEmail(): ?string
    {
        return $this->snapshot()['primary_email'];
    }

    /**
     * Never falls back on its own: use enquiryRecipient() for the
     * address mail actually goes to.
     */
    public function enquiryEmail(): ?string
    {
        return $this->snapshot()['enquiry_email'] ?? null;
    }

    /**
     * The dedicated enquiry inbox when set, otherwise the public Primary
     * email. Null when neither is configured — enquiries are then stored
     * only, with no mail attempted.
     */
    public function enquiryRecipient(): ?string
    {
        return $this->enquiryEmail() ?? $this->primaryEmail();
    }

    public function enquiryRecipientIsPrimaryFallback(): bool
    {
        return $this->enquiryEmail() === null && $this->primaryEmail() !== null;
    }

    /**
     * @return array<int, string>
     */
    public function additionalEmails(): array
    {
        return $this->snapshot()['additional_emails'];
    }

    public function registeredAddress(): ?string
    {
        return $this->snapshot()['registered_address'];
    }

    public function generalContact(): ?string
    {
        return $this->snapshot()['general_contact'];
    }

    public function investorContactName(): ?string
    {
        return $this->snapshot()['investor_contact_name'] ?? null;
    }

    public function investorContactDesignation(): ?string
    {
        return $this->snapshot()['investor_contact_designation'] ?? null;
    }

    public function investorEmail(): ?string
    {
        return $this->snapshot()['investor_email'] ?? null;
    }

    public function investorPhone(): ?string
    {
        return $this->snapshot()['investor_phone'] ?? null;
    }

    /**
     * A role on its own is not a contact: the Investor Relations contact
     * page keeps its honest empty state until a name, an email or a phone
     * is actually published.
     */
    public function hasInvestorContactDetails(): bool
    {
        return filled($this->investorContactName())
            || filled($this->investorEmail())
            || filled($this->investorPhone());
    }

    /**
     * @return array<int, array{label: string, url: string}>
     */
    public function socialLinks(): array
    {
        return $this->snapshot()['social_links'];
    }

    public function seoTitle(): string
    {
        return $this->snapshot()['seo']['title'];
    }

    public function seoDescription(): ?string
    {
        return $this->snapshot()['seo']['description'];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function offices(): array
    {
        return $this->snapshot()['offices'];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function primaryOffice(): ?array
    {
        foreach ($this->offices() as $office) {
            if ($office['is_primary']) {
                return $office;
            }
        }

        return null;
    }

    /**
     * Matches the previous config('site.contact') shape so existing views
     * keep working. Only filled values are meaningful; consumers render
     * what is present.
     *
     * @return array{phone: string|null, whatsapp: string|null, email: string|null, address: string|null}
     */
    public function contact(): array
    {
        return [
            'phone' => $this->primaryPhone(),
            'whatsapp' => $this->whatsappNumber(),
            'email' => $this->primaryEmail(),
            'address' => $this->registeredAddress(),
        ];
    }

    /** Null when no key is configured — map sections then render their no-key fallback instead of a live map. */
    public function googleMapsApiKey(): ?string
    {
        return $this->snapshot()['google_maps_api_key'] ?? null;
    }

    /** Null when none is configured — no analytics tag renders then. */
    public function googleAnalyticsMeasurementId(): ?string
    {
        return $this->snapshot()['google_analytics_measurement_id'] ?? null;
    }

    public function logoUrl(string $variant = 'medium'): ?string
    {
        $media = $this->publicMedia($this->snapshot()['logo_media_id']);

        if ($media !== null) {
            return $this->mediaUrls->url($media, $variant);
        }

        $logo = config('site.logo');

        return filled($logo) ? (string) $logo : null;
    }

    /**
     * For dark backgrounds (hero photo, menu overlay, footer). No
     * configured default: callers fall back to the built-in light logo.
     */
    public function logoLightUrl(string $variant = 'medium'): ?string
    {
        $media = $this->publicMedia($this->snapshot()['logo_light_media_id']);

        if ($media === null) {
            return null;
        }

        return $this->mediaUrls->url($media, $variant);
    }

    public function faviconUrl(): ?string
    {
        $media = $this->publicMedia($this->snapshot()['favicon_media_id']);

        if ($media === null) {
            return null;
        }

        return $this->mediaUrls->url($media, 'thumb');
    }

    /**
     * Null when none is picked (or the picked record is missing, trashed
     * or private) — the caller then falls back to the Borak Mehnur photo.
     */
    public function contactHeroMedia(): ?Media
    {
        return $this->publicMedia($this->snapshot()['contact_hero_media_id'] ?? null);
    }

    /**
     * The stored list, cleaned to question/answer pairs, or the five
     * standard questions when nothing has been saved yet — so existing
     * installs render identically with no admin action and no seeder
     * run. Answers still carry their live-facts tokens here;
     * ContactFaqs resolves them at render time.
     *
     * @return array<int, array{question: string, answer: string}>
     */
    public function contactFaqs(): array
    {
        $stored = $this->snapshot()['contact_faqs'] ?? null;

        if (is_array($stored)) {
            $items = [];

            foreach ($stored as $faq) {
                if (! is_array($faq)) {
                    continue;
                }

                $question = trim((string) ($faq['question'] ?? ''));
                $answer = (string) ($faq['answer'] ?? '');

                if ($question === '' || trim(strip_tags($answer)) === '') {
                    continue;
                }

                $items[] = ['question' => $question, 'answer' => $answer];
            }

            if ($items !== []) {
                return $items;
            }
        }

        return array_map(
            static fn (array $faq): array => ['question' => $faq['question'], 'answer' => $faq['answer']],
            ContactFaqs::defaults(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSnapshot(): array
    {
        $settings = SiteSetting::query()->first();

        return [
            'company_name' => $this->string($settings?->company_name, config('site.name'), config('app.name')),
            'tagline' => $this->nullableString($settings?->tagline, config('site.tagline')),
            'company_description' => $this->nullableString($settings?->company_description),
            'logo_media_id' => $settings?->logo_media_id !== null ? (int) $settings->logo_media_id : null,
            'logo_light_media_id' => $settings?->logo_light_media_id !== null ? (int) $settings->logo_light_media_id : null,
            'favicon_media_id' => $settings?->favicon_media_id !== null ? (int) $settings->favicon_media_id : null,
            'primary_phone' => $this->nullableString($settings?->primary_phone, data_get(config('site.contact'), 'phone')),
            'whatsapp_number' => $this->nullableString($settings?->whatsapp_number),
            'additional_phones' => $this->stringList($settings?->additional_phones),
            'primary_email' => $this->nullableString($settings?->primary_email, data_get(config('site.contact'), 'email')),
            'enquiry_email' => $this->nullableString($settings?->enquiry_email),
            'additional_emails' => $this->stringList($settings?->additional_emails),
            'registered_address' => $this->nullableString($settings?->registered_address, data_get(config('site.contact'), 'address')),
            'general_contact' => $this->nullableString($settings?->general_contact),
            'investor_contact_name' => $this->nullableString($settings?->investor_contact_name),
            'investor_contact_designation' => $this->nullableString($settings?->investor_contact_designation),
            'investor_email' => $this->nullableString($settings?->investor_email),
            'investor_phone' => $this->nullableString($settings?->investor_phone),
            'social_links' => $this->buildSocialLinks($settings),
            'seo' => [
                'title' => $this->string(
                    $settings?->seo_default_title,
                    data_get(config('site.seo'), 'title'),
                    config('site.name'),
                    config('app.name'),
                ),
                'description' => $this->nullableString($settings?->seo_default_description, data_get(config('site.seo'), 'description')),
            ],
            'offices' => $this->buildOffices($settings),
            'google_maps_api_key' => $this->nullableString($settings?->google_maps_api_key),
            'google_analytics_measurement_id' => $this->nullableString($settings?->google_analytics_measurement_id),
            'contact_hero_media_id' => $settings?->contact_hero_media_id !== null ? (int) $settings->contact_hero_media_id : null,
            'contact_faqs' => is_array($settings?->contact_faqs) ? $settings->contact_faqs : null,
        ];
    }

    /**
     * @return array<int, array{label: string, url: string}>
     */
    private function buildSocialLinks(?SiteSetting $settings): array
    {
        $links = [];

        foreach ([
            'Facebook' => $settings?->facebook_url,
            'LinkedIn' => $settings?->linkedin_url,
            'YouTube' => $settings?->youtube_url,
            'Instagram' => $settings?->instagram_url,
        ] as $label => $url) {
            if (filled($url)) {
                $links[] = ['label' => $label, 'url' => (string) $url];
            }
        }

        if ($links === []) {
            foreach ((array) config('site.social', []) as $link) {
                if (is_array($link) && filled($link['url'] ?? null)) {
                    $links[] = ['label' => (string) ($link['label'] ?? 'Link'), 'url' => (string) $link['url']];
                }
            }
        }

        return $links;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildOffices(?SiteSetting $settings): array
    {
        if ($settings === null) {
            return [];
        }

        return $settings->offices()
            ->active()
            ->ordered()
            ->get()
            ->map(fn (Office $office): array => [
                'name' => (string) $office->name,
                'type' => $office->type->value,
                'type_label' => $office->type->label(),
                'address' => $office->address,
                'phone' => $office->phone,
                'email' => $office->email,
                'business_hours' => $office->business_hours,
                'latitude' => $office->latitude !== null ? (float) $office->latitude : null,
                'longitude' => $office->longitude !== null ? (float) $office->longitude : null,
                'is_primary' => (bool) $office->is_primary,
            ])
            ->values()
            ->all();
    }

    private function publicMedia(?int $id): ?Media
    {
        if ($id === null) {
            return null;
        }

        $media = Media::query()->find($id);

        return $media?->isPublic() ? $media : null;
    }

    private function string(?string ...$values): string
    {
        foreach ($values as $value) {
            if (filled($value)) {
                return (string) $value;
            }
        }

        return '';
    }

    private function nullableString(mixed ...$values): ?string
    {
        foreach ($values as $value) {
            if (filled($value)) {
                return (string) $value;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn (mixed $item): string => trim((string) $item), $value),
            static fn (string $item): bool => $item !== '',
        ));
    }
}
