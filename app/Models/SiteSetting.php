<?php

namespace App\Models;

use App\Support\Settings\SettingsService;
use Database\Factories\SiteSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class SiteSetting extends Model
{
    /** @use HasFactory<SiteSettingFactory> */
    use HasFactory;

    protected $fillable = [
        'company_name',
        'tagline',
        'logo_media_id',
        'logo_light_media_id',
        'favicon_media_id',
        'company_description',
        'primary_phone',
        'whatsapp_number',
        'additional_phones',
        'primary_email',
        'enquiry_email',
        'additional_emails',
        'registered_address',
        'general_contact',
        'investor_contact_name',
        'investor_contact_designation',
        'investor_email',
        'investor_phone',
        'facebook_url',
        'linkedin_url',
        'youtube_url',
        'instagram_url',
        'seo_default_title',
        'seo_default_description',
        'google_maps_api_key',
        'google_analytics_measurement_id',
        'contact_hero_media_id',
        'contact_faqs',
        'mail_host',
        'mail_port',
        'mail_encryption',
        'mail_username',
        'mail_password',
        'mail_from_address',
        'mail_from_name',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'logo_media_id' => 'integer',
            'logo_light_media_id' => 'integer',
            'favicon_media_id' => 'integer',
            'contact_hero_media_id' => 'integer',
            'contact_faqs' => 'array',
            'mail_port' => 'integer',
            'mail_password' => 'encrypted',
            'additional_phones' => 'array',
            'additional_emails' => 'array',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Singleton: created once (from the admin page) and only ever edited afterwards.
        static::creating(function (SiteSetting $setting): void {
            if (static::query()->exists()) {
                throw ValidationException::withMessages([
                    'data.company_name' => 'Site settings already exist and can only be edited.',
                ]);
            }
        });

        static::saved(function (): void {
            SettingsService::forget();
        });
    }

    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_media_id');
    }

    public function logoLight(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_light_media_id');
    }

    public function favicon(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'favicon_media_id');
    }

    public function contactHero(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'contact_hero_media_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function offices(): HasMany
    {
        return $this->hasMany(Office::class);
    }
}
