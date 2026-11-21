<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Support\Media\MediaUrlResolver;
use App\Support\Pages\PageContentRenderer;
use Database\Factories\CompanyProfileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Singleton content for the developer-controlled `/company` template.
 *
 * The public page has a fixed section order. Editors supply structured fields
 * (intro, history, values, verified facts, SEO); they cannot add arbitrary
 * sections or layouts.
 */
class CompanyProfile extends Model
{
    /** @use HasFactory<CompanyProfileFactory> */
    use HasFactory;

    protected $fillable = [
        'eyebrow',
        'heading',
        'intro',
        'about',
        'history_intro',
        'milestones',
        'mission',
        'vision',
        'values',
        'founded_on',
        'commercial_operations_year',
        'public_company_since',
        'head_office',
        'registered_address',
        'meta_title',
        'meta_description',
        'canonical_url',
        'og_image_media_id',
        'publication_status',
        'published_at',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'milestones' => 'array',
            'values' => 'array',
            'founded_on' => 'date',
            'commercial_operations_year' => 'integer',
            'public_company_since' => 'date',
            'og_image_media_id' => 'integer',
            'publication_status' => PublicationStatus::class,
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CompanyProfile $profile): void {
            if (static::query()->exists()) {
                throw ValidationException::withMessages([
                    'data.heading' => 'The company profile already exists and can only be edited.',
                ]);
            }
        });

        static::saving(function (CompanyProfile $profile): void {
            if ($profile->publication_status === PublicationStatus::Published) {
                $profile->published_at ??= now();

                return;
            }

            if ($profile->publication_status === PublicationStatus::Scheduled) {
                return;
            }

            $profile->published_at = null;
        });
    }

    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_media_id');
    }

    public function publicationEvents(): MorphMany
    {
        return $this->morphMany(PublicationEvent::class, 'eventable')->latest('id');
    }

    /**
     * @return MorphMany<ContentRevision, $this>
     */
    public function revisions(): MorphMany
    {
        return $this->morphMany(ContentRevision::class, 'revisionable');
    }

    /**
     * @return MorphMany<ContentReview, $this>
     */
    public function reviews(): MorphMany
    {
        return $this->morphMany(ContentReview::class, 'reviewable');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('publication_status', PublicationStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->publication_status === PublicationStatus::Published
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function isDraft(): bool
    {
        return $this->publication_status === PublicationStatus::Draft;
    }

    public function isScheduled(): bool
    {
        return $this->publication_status === PublicationStatus::Scheduled
            && $this->published_at !== null;
    }

    public function publicUrl(): string
    {
        return url('/company');
    }

    public function seoTitle(): string
    {
        return filled($this->meta_title) ? (string) $this->meta_title : (string) $this->heading;
    }

    public function seoDescription(): ?string
    {
        $description = $this->meta_description ?: $this->intro;

        if (blank($description)) {
            return null;
        }

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $description))), 160);
    }

    public function canonicalUrl(): string
    {
        return filled($this->canonical_url) ? (string) $this->canonical_url : $this->publicUrl();
    }

    public function ogImageUrl(): ?string
    {
        $media = $this->ogImage;

        if (! $media instanceof Media || ! $media->isPublic() || ! $media->isImage()) {
            return null;
        }

        return app(MediaUrlResolver::class)->url($media, 'medium');
    }

    /**
     * Sanitize the stored about copy through the same boundary used for CMS
     * content. No raw HTML from the editor ever reaches the public page.
     */
    public function renderedAbout(): HtmlString
    {
        if (blank($this->about)) {
            return new HtmlString('');
        }

        return new HtmlString(
            PageContentRenderer::sanitizer()->sanitize((string) $this->about),
        );
    }

    /**
     * Verified corporate facts, ordered for the public fact strip. Only
     * populated values render — the page never invents a placeholder.
     *
     * @return array<int, array{label: string, value: string}>
     */
    public function facts(): array
    {
        $facts = [];

        if ($this->founded_on !== null) {
            $facts[] = [
                'label' => 'Incorporated',
                'value' => $this->founded_on->format('j F Y'),
            ];
        }

        if ($this->commercial_operations_year !== null) {
            $facts[] = [
                'label' => 'Commercial operations',
                'value' => (string) $this->commercial_operations_year,
            ];
        }

        if ($this->public_company_since !== null) {
            $facts[] = [
                'label' => 'Public limited company',
                'value' => $this->public_company_since->format('j F Y'),
            ];
        }

        if (filled($this->head_office)) {
            $facts[] = [
                'label' => 'Head office',
                'value' => (string) $this->head_office,
            ];
        }

        return $facts;
    }

    /**
     * @return array<int, array{year: string, title: string, description: string|null}>
     */
    public function normalizedMilestones(): array
    {
        $milestones = [];

        foreach ((array) $this->milestones as $milestone) {
            if (! is_array($milestone)) {
                continue;
            }

            $year = trim((string) ($milestone['year'] ?? ''));
            $title = trim((string) ($milestone['title'] ?? ''));

            if ($year === '' || $title === '') {
                continue;
            }

            $description = trim((string) ($milestone['description'] ?? ''));

            $milestones[] = [
                'year' => $year,
                'title' => $title,
                'description' => $description === '' ? null : $description,
            ];
        }

        return $milestones;
    }

    /**
     * @return array<int, array{title: string, description: string|null}>
     */
    public function normalizedValues(): array
    {
        $values = [];

        foreach ((array) $this->values as $value) {
            if (! is_array($value)) {
                continue;
            }

            $title = trim((string) ($value['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $description = trim((string) ($value['description'] ?? ''));

            $values[] = [
                'title' => $title,
                'description' => $description === '' ? null : $description,
            ];
        }

        return $values;
    }
}
