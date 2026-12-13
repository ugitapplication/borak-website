<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use Database\Factories\InvestorDocumentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * One row of the Investor Relations / Governance document library.
 *
 * A document is downloadable publicly only when it is published and not
 * gated. Publication itself is maker-checker gated (see MakerCheckerGate):
 * publishing requires approval by a user with approval permission — an
 * approver may approve and publish their own document, while a user
 * without the approve permission needs an approver. No financial figure,
 * dividend or IPO claim is ever invented here — an empty library renders
 * honestly as "to be published".
 *
 * The fiscal year is a range (Bangladesh FY is 1 July–30 June): only
 * the start year is stored and the end is always start + 1. The
 * `category`, `year` and `period_label` columns are legacy — kept until
 * Finance has reviewed every live row's fiscal year in the new form,
 * then dropped. Nothing in current code writes them any more.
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
        'type_id',
        'fiscal_year_start',
        'period_type',
        'category',
        'period_label',
        'year',
        'summary',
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
            // The legacy `category` column is NOT NULL with no default,
            // and nothing writes it any more — keep it in sync with the
            // type so an insert never trips the constraint. The column
            // stays until Finance has reviewed every live row, then it
            // is dropped with `year` and `period_label`.
            if ($document->type_id !== null && $document->isDirty('type_id')) {
                $document->category = $document->type?->slug ?? $document->category;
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

    /**
     * The meeting notice PDF: a second file role on the same meeting
     * record, separate from the main file (proxy form / minutes).
     */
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

    /**
     * Rows Finance still has to fix: no fiscal year set, or no file
     * attached. Used by the admin "needs attention" banner and filter.
     */
    public function scopeNeedsAttention(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereNull('fiscal_year_start')->orWhereNull('media_id');
        });
    }

    public function isPublished(): bool
    {
        return in_array($this->publication_status, [PublicationStatus::Published, PublicationStatus::Changed], true)
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    /**
     * Live on the public site, but with pending edits that are not live yet.
     */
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

    /**
     * Approved by a user with approval permission — including the author
     * themselves, when they hold that permission (see MakerCheckerGate).
     */
    public function isApproved(): bool
    {
        return $this->approved_by !== null
            && $this->approved_at !== null;
    }

    public function hasFile(): bool
    {
        return $this->file !== null;
    }

    /**
     * The fiscal-year range label, e.g. "2025–2026" (en dash). A single
     * year can never name a fiscal year, so there is no single-year
     * label anywhere on the public site any more.
     */
    public function fiscalYearLabel(): ?string
    {
        if ($this->fiscal_year_start === null) {
            return null;
        }

        return $this->fiscal_year_start.'–'.($this->fiscal_year_start + 1);
    }

    /**
     * The date printed on the document itself — the date the notice or
     * statement carries, not the day it was published on this site. An
     * old document uploaded today keeps its original date, so a 2021
     * notice groups under 2021. Rows without one fall back to the site
     * publish date, so nothing already live changes.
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

    /**
     * The small line under a type badge on the public card: just the
     * period ("Q1", "Annual"). The fiscal year is already the group
     * heading, so repeating it here would be noise.
     */
    public function periodLine(): ?string
    {
        return $this->periodDisplay();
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

    /**
     * The meeting number as printed on the notice. Rows filed before
     * meeting facts existed fall back to the document title, so the
     * public meeting table never renders a blank row label.
     */
    public function meetingNoDisplay(): string
    {
        return $this->meeting_no ?? $this->title;
    }

    /**
     * The date the meeting was (or will be) held. Rows without one fall
     * back to the date on the document itself, then the site publish
     * date, so the public table always shows a date.
     */
    public function meetingDateDisplay(): ?Carbon
    {
        return $this->meeting_date ?? $this->displayDate();
    }

    /**
     * Admin file links: permission-checked routes an editor can use on
     * a draft. The public download/preview URLs 404 unpublished
     * documents by design, so the admin list and infolist link here
     * instead.
     */
    public function adminDownloadUrl(): string
    {
        return route('admin.investor-documents.download', ['document' => $this->getKey()]);
    }

    public function adminPreviewUrl(): string
    {
        return route('admin.investor-documents.preview', ['document' => $this->getKey()]);
    }
}

