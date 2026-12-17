<?php

namespace App\Models;

use App\Enums\LandAreaUnit;
use App\Enums\ProgressCalculationMode;
use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use App\Support\Pages\PageContentRenderer;
use App\Support\Projects\GoogleMapsCoordinateResolver;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, SoftDeletes;

    /** @var array<int, string> Media reference field names for image roles */
    public const MEDIA_FIELD_COVER = 'cover';

    public const MEDIA_FIELD_GALLERY = 'gallery';

    public const MEDIA_FIELD_FLOOR_PLANS = 'floor_plans';

    public const MEDIA_FIELD_BROCHURES = 'brochures';

    public const MEDIA_FIELD_DOCUMENTS = 'documents';

    public const MEDIA_FIELD_DESCRIPTION = 'description';

    /** Admin-chosen feature photo; only renders with a caption. */
    public const MEDIA_FIELD_BEAT = 'beat';

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'code',
        'tagline',
        'short_description',
        'detailed_description',
        'project_status',
        'publication_status',
        'published_at',
        'address',
        'area',
        'city',
        'postal_code',
        'latitude',
        'longitude',
        'google_maps_url',
        'land_area_value',
        'land_area_unit',
        'unit_size_value',
        'unit_size_unit',
        'space_size_min_value',
        'space_size_max_value',
        'space_size_unit',
        'road_size_value',
        'road_size_unit',
        'plot_no',
        'land_type',
        'facing',
        'price_per_katha',
        'deed_mutation_status',
        'building_count',
        'floor_count',
        'floor_label',
        'basement_count',
        'total_units',
        'parking_info',
        'parking_spaces',
        'construction_started_at',
        'expected_completion_at',
        'actual_completion_at',
        'specifications',
        'payment_plan',
        'unit_types',
        'availability',
        'highlights',
        'beat_caption',
        'landmarks',
        'video_url',
        'architect',
        'rajuk_approval_ref',
        'progress_calculation_mode',
        'manual_progress_percentage',
        'is_featured',
        'is_for_sale',
        'is_for_rent',
        'display_order',
        'seo_title',
        'seo_description',
        'canonical_url',
        'internal_source_note',
        'requires_review',
        'approved_by',
        'approved_at',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'project_status' => ProjectStatus::class,
            'publication_status' => PublicationStatus::class,
            'published_at' => 'datetime',
            'land_area_value' => 'decimal:2',
            'land_area_unit' => LandAreaUnit::class,
            'unit_size_value' => 'decimal:2',
            'space_size_min_value' => 'decimal:2',
            'space_size_max_value' => 'decimal:2',
            'road_size_value' => 'decimal:2',
            'price_per_katha' => 'decimal:2',
            'building_count' => 'integer',
            'floor_count' => 'integer',
            'basement_count' => 'integer',
            'total_units' => 'integer',
            'parking_spaces' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'construction_started_at' => 'date',
            'expected_completion_at' => 'date',
            'actual_completion_at' => 'date',
            'requires_review' => 'boolean',
            'approved_at' => 'datetime',
            'specifications' => 'array',
            'payment_plan' => 'array',
            'unit_types' => 'array',
            'availability' => 'array',
            'highlights' => 'array',
            'landmarks' => 'array',
            'progress_calculation_mode' => ProgressCalculationMode::class,
            'manual_progress_percentage' => 'integer',
            'is_featured' => 'boolean',
            'is_for_sale' => 'boolean',
            'is_for_rent' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Approver stamp, from approving a submission or publishing directly.
     * Voided whenever new edits are saved on a live record.
     */
    public function isApproved(): bool
    {
        return $this->approved_by !== null
            && $this->approved_at !== null;
    }

    protected static function booted(): void
    {
        static::saving(function (Project $project): void {
            // A pasted Google Maps link fills empty coordinates; typed
            // coordinates always win and are never overwritten.
            if (filled($project->google_maps_url) && (! filled($project->latitude) || ! filled($project->longitude))) {
                $coordinates = app(GoogleMapsCoordinateResolver::class)
                    ->resolve((string) $project->google_maps_url);

                if ($coordinates !== null) {
                    $project->latitude = $coordinates['latitude'];
                    $project->longitude = $coordinates['longitude'];
                }
            }

            if ($project->publication_status === PublicationStatus::Published) {
                $project->published_at ??= now();

                return;
            }

            // Scheduled and Changed keep their publication datetime so
            // the scheduler can act on it and the live version keeps
            // its original publication date.
            if ($project->publication_status === PublicationStatus::Scheduled
                || $project->publication_status === PublicationStatus::Changed) {
                return;
            }

            $project->published_at = null;
        });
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

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProjectCategory::class, 'category_id');
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class)
            ->withTimestamps()
            ->orderBy('amenities.display_order')
            ->orderBy('amenities.id');
    }

    public function workItems(): HasMany
    {
        return $this->hasMany(ProjectWorkItem::class)->orderBy('display_order')->orderBy('id');
    }

    public function progressHistories(): HasMany
    {
        return $this->hasMany(ProjectProgressHistory::class)->latest('created_at');
    }

    public function hasCoordinates(): bool
    {
        return filled($this->latitude) && filled($this->longitude);
    }

    /**
     * A project is a land project when its category behaves as land.
     * The category is the single classification: there is no separate
     * project-type field anymore.
     */
    public function isLand(): bool
    {
        return $this->category?->is_land ?? false;
    }

    public function locationSummary(): ?string
    {
        $parts = array_filter([
            $this->address,
            $this->area,
            $this->city,
            $this->postal_code,
        ], static fn (mixed $value): bool => filled($value));

        return $parts === [] ? null : implode(', ', $parts);
    }

    /**
     * Land projects never show a range — a stored range from before a
     * category switch must not leak onto a land page. Equal ends collapse
     * to one value; a half-filled range renders that end alone, never
     * an invented second end. A stored Unit size with no range renders
     * as the single size so old data is not lost; a dedicated range
     * always wins, and the value is never rendered twice.
     */
    public function spaceSizeLabel(): ?string
    {
        if ($this->isLand()) {
            return null;
        }

        $min = $this->space_size_min_value !== null ? (float) $this->space_size_min_value : null;
        $max = $this->space_size_max_value !== null ? (float) $this->space_size_max_value : null;

        if ($min !== null && $max !== null && $min !== $max) {
            $unit = match ($this->space_size_unit) {
                'sqm' => 'sq m',
                default => 'sq ft',
            };

            return self::formatSizeValue($min).' – '.self::formatSizeValue($max).' '.$unit;
        }

        if ($min !== null || $max !== null) {
            $unit = match ($this->space_size_unit) {
                'sqm' => 'sq m',
                default => 'sq ft',
            };

            return self::formatSizeValue($min ?? $max).' '.$unit;
        }

        if ($this->unit_size_value === null) {
            return null;
        }

        $unit = match ($this->unit_size_unit) {
            'sqm' => 'sq m',
            default => 'sq ft',
        };

        return self::formatSizeValue((float) $this->unit_size_value).' '.$unit;
    }

    /** Never the raw decimal-cast "10.00". */
    public function landSizeLabel(): ?string
    {
        if ($this->land_area_value === null || $this->land_area_unit === null) {
            return null;
        }

        return self::formatSizeValue((float) $this->land_area_value).' '.$this->land_area_unit->label();
    }

    public function roadSizeLabel(): ?string
    {
        if ($this->road_size_value === null) {
            return null;
        }

        $unit = match ($this->road_size_unit) {
            'm' => 'm',
            default => 'ft',
        };

        return self::formatSizeValue((float) $this->road_size_value).' '.$unit;
    }

    /** Land only, Bangladeshi digit grouping; a stored value on a non-Land project never renders. */
    public function pricePerKathaLabel(): ?string
    {
        if (! $this->isLand() || $this->price_per_katha === null) {
            return null;
        }

        return 'BDT '.self::formatBdtAmount((float) $this->price_per_katha).' / katha';
    }

    /**
     * Bangladeshi digit grouping: last three digits together, then
     * pairs. Trailing zeros are dropped, so a whole-taka price never
     * renders ".00".
     */
    private static function formatBdtAmount(float $value): string
    {
        $formatted = number_format($value, 2, '.', '');
        [$integer, $fraction] = explode('.', $formatted);
        $fraction = rtrim($fraction, '0');

        if (strlen($integer) > 3) {
            $lastThree = substr($integer, -3);
            $rest = substr($integer, 0, -3);
            $rest = strrev(implode(',', str_split(strrev($rest), 2)));
            $integer = $rest.','.$lastThree;
        }

        return $fraction === '' ? $integer : $integer.'.'.$fraction;
    }

    private static function formatSizeValue(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2), '0'), '.');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function mediaReferences(): MorphMany
    {
        return $this->morphMany(MediaReference::class, 'referenceable');
    }

    public function coverReference(): MorphOne
    {
        return $this->morphOne(MediaReference::class, 'referenceable')
            ->where('reference_field', self::MEDIA_FIELD_COVER)
            ->with('media');
    }

    public function galleryReferences(): MorphMany
    {
        return $this->morphMany(MediaReference::class, 'referenceable')
            ->where('reference_field', self::MEDIA_FIELD_GALLERY)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function floorPlanReferences(): MorphMany
    {
        return $this->morphMany(MediaReference::class, 'referenceable')
            ->where('reference_field', self::MEDIA_FIELD_FLOOR_PLANS)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function brochureReferences(): MorphMany
    {
        return $this->morphMany(MediaReference::class, 'referenceable')
            ->where('reference_field', self::MEDIA_FIELD_BROCHURES)
            ->with('media');
    }

    public function documentReferences(): MorphMany
    {
        return $this->morphMany(MediaReference::class, 'referenceable')
            ->where('reference_field', self::MEDIA_FIELD_DOCUMENTS)
            ->with('media');
    }

    public function beatReference(): MorphOne
    {
        return $this->morphOne(MediaReference::class, 'referenceable')
            ->where('reference_field', self::MEDIA_FIELD_BEAT)
            ->with('media');
    }

    public function descriptionReferences(): MorphMany
    {
        return $this->morphMany(MediaReference::class, 'referenceable')
            ->where('reference_field', self::MEDIA_FIELD_DESCRIPTION)
            ->with('media');
    }

    /**
     * @return array<int, string> Roles that require public images
     */
    public static function imageMediaFields(): array
    {
        return [
            self::MEDIA_FIELD_COVER,
            self::MEDIA_FIELD_GALLERY,
            self::MEDIA_FIELD_FLOOR_PLANS,
            self::MEDIA_FIELD_DESCRIPTION,
            self::MEDIA_FIELD_BEAT,
        ];
    }

    /**
     * @return array<int, string> Roles that require public documents (PDFs)
     */
    public static function documentMediaFields(): array
    {
        return [
            self::MEDIA_FIELD_BROCHURES,
            self::MEDIA_FIELD_DOCUMENTS,
        ];
    }

    /**
     * @return array<int, string> All supported media roles
     */
    public static function mediaFields(): array
    {
        return array_merge(self::imageMediaFields(), self::documentMediaFields());
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->whereIn('publication_status', [PublicationStatus::Published->value, PublicationStatus::Changed->value])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('publication_status', PublicationStatus::Draft->value);
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query
            ->where('publication_status', PublicationStatus::Scheduled->value)
            ->whereNotNull('published_at');
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order')->orderBy('id');
    }

    public function scopeInCategory(Builder $query, string $categorySlug): Builder
    {
        return $query->whereHas('category', fn (Builder $q) => $q->where('slug', $categorySlug));
    }

    public function isPublished(): bool
    {
        return in_array($this->publication_status, [PublicationStatus::Published, PublicationStatus::Changed], true)
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function isChanged(): bool
    {
        return $this->publication_status === PublicationStatus::Changed
            && $this->published_at !== null;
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
        return url('/projects/'.$this->slug);
    }

    public function seoTitle(): string
    {
        return filled($this->seo_title) ? (string) $this->seo_title : $this->name;
    }

    public function seoDescription(): ?string
    {
        $description = $this->seo_description ?: $this->short_description;

        if (blank($description)) {
            return null;
        }

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $description))), 160);
    }

    public function canonicalUrl(): string
    {
        return filled($this->canonical_url) ? (string) $this->canonical_url : $this->publicUrl();
    }

    /** The sanitizer keeps `data-media-id`, so embedded Media Library images survive. */
    public function renderedDescription(): HtmlString
    {
        if (blank($this->detailed_description)) {
            return new HtmlString('');
        }

        return new HtmlString(
            PageContentRenderer::sanitizer()->sanitize((string) $this->detailed_description),
        );
    }

    protected function slug(): Attribute
    {
        return Attribute::make(
            set: static fn (?string $value): string => Str::slug((string) $value),
        );
    }
}
