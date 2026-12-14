<?php

namespace Database\Factories;

use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteSetting>
 */
class SiteSettingFactory extends Factory
{
    protected $model = SiteSetting::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_name' => 'BORAK',
            'tagline' => fake()->sentence(6),
            'logo_media_id' => null,
            'favicon_media_id' => null,
            'company_description' => fake()->paragraph(),
            'primary_phone' => null,
            'additional_phones' => null,
            'primary_email' => null,
            'enquiry_email' => null,
            'additional_emails' => null,
            'registered_address' => null,
            'general_contact' => null,
            'investor_contact_name' => null,
            'investor_contact_designation' => null,
            'investor_email' => null,
            'investor_phone' => null,
            'facebook_url' => null,
            'linkedin_url' => null,
            'youtube_url' => null,
            'instagram_url' => null,
            'seo_default_title' => null,
            'seo_default_description' => null,
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    /**
     * An empty settings row that exercises the config/site.php fallbacks.
     */
    public function empty(): static
    {
        return $this->state(fn (): array => [
            'company_name' => null,
            'tagline' => null,
            'logo_media_id' => null,
            'favicon_media_id' => null,
            'company_description' => null,
            'primary_phone' => null,
            'additional_phones' => null,
            'primary_email' => null,
            'enquiry_email' => null,
            'additional_emails' => null,
            'registered_address' => null,
            'general_contact' => null,
            'investor_contact_name' => null,
            'investor_contact_designation' => null,
            'investor_email' => null,
            'investor_phone' => null,
            'facebook_url' => null,
            'linkedin_url' => null,
            'youtube_url' => null,
            'instagram_url' => null,
            'seo_default_title' => null,
            'seo_default_description' => null,
        ]);
    }
}
