<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Support\Pages\PageContentRenderer;
use Database\Factories\InvestorDocumentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Fiscal year is a range (Bangladesh FY is 1 July–30 June): only the
 * start year is stored, the end is always start + 1. Publication is
 * maker-checker gated (see MakerCheckerGate). `category`, `year` and
 * `period_label` are legacy columns, kept until Finance has reviewed
 * every live row's fiscal year, then dropped; nothing writes them now.
 */
class InvestorDocument extends Model
{
    /** @use HasFactory<InvestorDocumentFactory> */
    use HasFactory, SoftDeletes;

    public const PERIOD_Q1 = 'q1';

    public const PERIOD_Q2 = 'q2';

    public const PERIOD_Q3 = 'q3';

    public const PERIOD_Q4 = 'q4';

    public const PERIOD_HALF_YEAR = 'half_year';

    public const PERIOD_ANNUAL = 'annual';

    /**
     * @var array<int, string>
     */
    public const PERIOD_TYPES = [
        self::PERIOD_Q1,
        self::PERIOD_Q2,
        self::PERIOD_Q3,
        self::PERIOD_Q4,
        self::PERIOD_HALF_YEAR,
        self::PERIOD_ANNUAL,
    ];

    /**
     * @var array<int, string>
     */
    public const QUARTER_TYPES = [
        self::PERIOD_Q1,
        self::PERIOD_Q2,
        self::PERIOD_Q3,
        self::PERIOD_Q4,
        self::PERIOD_HALF_YEAR,
    ];

    protected $fillable = [
        'title',
        'slug',
        'type_id',
        'fiscal_year_start',
        'period_type',
        'category',
        'period_label',
        'year',
        'summary',
        'description',
        'media_id',
        'is_gated',
        'publication_status',
        'published_at',
        'document_date',
        'meeting_no',
        'meeting_date',
        'notice_media_id',
        'login_process_url',
        'created_by',
        'updated_by',
        'approved_by',
        'approved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type_id' => 'integer',
            'fiscal_year_start' => 'integer',
            'year' => 'integer',
            'media_id' => 'integer',
            'notice_media_id' => 'integer',
            'is_gated' => 'boolean',
            'publication_status' => PublicationStatus::class,
            'published_at' => 'datetime',
            'document_date' => 'date',
            'meeting_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (InvestorDocument $document): void {
            // Legacy `category` is NOT NULL with no default: keep it in
            // sync with the type so an insert never trips the constraint.
            if ($document->type_id !== null && $document->isDirty('type_id')) {
                $document->category = $document->type?->slug ?? $document->category;
            }

            // Slugs are stable once set: a title edit never moves the
            // public URL.
            if (blank($document->slug) && filled($document->title)) {
                $base = Str::slug($document->title) ?: 'document';
                $slug = $base;
                $suffix = 2;

                while (static::slugExists($slug, $document)) {
                    $slug = $base.'-'.$suffix;
                    $suffix++;
                }

                $document->slug = $slug;
            }

            if ($document->publication_status === PublicationStatus::Published) {
                $document->published_at ??= now();

                return;
            }

            if ($document->publication_status === PublicationStatus::Scheduled
                || $document->publication_status === PublicationStatus::Changed) {
                return;
            }

            $document->published_at = null;
        });
    }

    public function publicationEvents(): MorphMany
    {
        return $this->morphMany(PublicationEvent::class, 'eventable')->latest('id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(InvestorDocumentType::class, 'type_id');
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
    }

    public function noticeFile(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'notice_media_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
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

    public function scopeForTypeSlug(Builder $query, string $slug): Builder
    {
        return $query->whereHas('type', fn (Builder $type): Builder => $type->where('slug', $slug));
    }

    public function scopeForHub(Builder $query, string $hub): Builder
    {
        return $query->whereHas('type', fn (Builder $type): Builder => $type->where('hub', $hub));
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('fiscal_year_start')->orderByDesc('published_at')->orderByDesc('id');
    }

    public function scopeNeedsAttention(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereNull('media_id')
                ->orWhere(function (Builder $query): void {
                    // A missing fiscal year only matters for investor
                    // documents: a governance document has no fiscal year.
                    $query->whereNull('fiscal_year_start')
                        ->whereHas('type', fn (Builder $type): Builder => $type->where('scope', '!=', InvestorDocumentType::SCOPE_GOVERNANCE));
                });
        });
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

    /** Including the author themselves, when they hold the approval permission. */
    public function isApproved(): bool
    {
        return $this->approved_by !== null
            && $this->approved_at !== null;
    }

    public function hasFile(): bool
    {
        return $this->file !== null;
    }

    /** A single year can never name a fiscal year: "2025–2026" (en dash). */
    public function fiscalYearLabel(): ?string
    {
        if ($this->fiscal_year_start === null) {
            return null;
        }

        return $this->fiscal_year_start.'–'.($this->fiscal_year_start + 1);
    }

    /**
     * The date printed on the document itself, not the day it was
     * published on this site: an old document uploaded today keeps its
     * original date, so a 2021 notice groups under 2021.
     */
    public function displayDate(): ?Carbon
    {
        return $this->document_date ?? $this->published_at;
    }

    /**
     * @return array<string, string>
     */
    public static function periodOptions(): array
    {
        return [
            self::PERIOD_Q1 => 'Q1',
            self::PERIOD_Q2 => 'Q2',
            self::PERIOD_Q3 => 'Q3',
            self::PERIOD_Q4 => 'Q4',
            self::PERIOD_HALF_YEAR => 'Half-year',
            self::PERIOD_ANNUAL => 'Annual',
        ];
    }

    public function periodDisplay(): ?string
    {
        return $this->period_type === null ? null : (self::periodOptions()[$this->period_type] ?? null);
    }

    public function periodLine(): ?string
    {
        return $this->periodDisplay();
    }

    private static function slugExists(string $slug, InvestorDocument $except): bool
    {
        $query = static::query()->where('slug', $slug);

        if ($except->exists) {
            $query->whereKeyNot($except->getKey());
        }

        return $query->exists();
    }

    /** The governance URL section for this document's hub, or null outside governance. */
    public function governanceSection(): ?string
    {
        return match ($this->type?->hub) {
            InvestorDocumentType::HUB_CODE_OF_CONDUCT => 'code-of-conduct',
            InvestorDocumentType::HUB_POLICIES => 'compliance',
            default => null,
        };
    }

    /** Dedicated governance page URL, or null when the document has no governance section or slug. */
    public function governanceUrl(): ?string
    {
        $section = $this->governanceSection();

        if ($section === null || blank($this->slug)) {
            return null;
        }

        return route('governance.document', ['section' => $section, 'slug' => $this->slug]);
    }

    /** The description as sanitised HTML for the dedicated governance page. */
    public function descriptionHtml(): string
    {
        return PageContentRenderer::richTextHtml((string) $this->description);
    }

    public function downloadUrl(): string
    {
        return route('investors.documents.download', ['document' => $this->getKey()]);
    }

    public function previewUrl(): string
    {
        return route('investors.documents.preview', ['document' => $this->getKey()]);
    }

    public function noticeDownloadUrl(): string
    {
        return route('investors.documents.notice-download', ['document' => $this->getKey()]);
    }

    public function noticePreviewUrl(): string
    {
        return route('investors.documents.notice-preview', ['document' => $this->getKey()]);
    }

    /** Falls back to the title, so the public table never renders a blank row label. */
    public function meetingNoDisplay(): string
    {
        return $this->meeting_no ?? $this->title;
    }

    public function meetingDateDisplay(): ?Carbon
    {
        return $this->meeting_date ?? $this->displayDate();
    }

    /** Public download/preview URLs 404 unpublished documents by design, so admin links here instead. */
    public function adminDownloadUrl(): string
    {
        return route('admin.investor-documents.download', ['document' => $this->getKey()]);
    }

    public function adminPreviewUrl(): string
    {
        return route('admin.investor-documents.preview', ['document' => $this->getKey()]);
    }
}
