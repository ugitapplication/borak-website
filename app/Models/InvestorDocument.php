<?php

namespace App\Models;

use App\Enums\InvestorDocumentCategory;
use App\Enums\PublicationStatus;
use Database\Factories\InvestorDocumentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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
 */
class InvestorDocument extends Model
{
    /** @use HasFactory<InvestorDocumentFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'category',
        'period_label',
        'year',
        'summary',
        'media_id',
        'is_gated',
        'publication_status',
        'published_at',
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
            'category' => InvestorDocumentCategory::class,
            'year' => 'integer',
            'media_id' => 'integer',
            'is_gated' => 'boolean',
            'publication_status' => PublicationStatus::class,
            'published_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (InvestorDocument $document): void {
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

    public function file(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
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

    public function scopeForCategory(Builder $query, InvestorDocumentCategory|string $category): Builder
    {
        return $query->where(
            'category',
            $category instanceof InvestorDocumentCategory ? $category->value : $category,
        );
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('year')->orderByDesc('published_at')->orderByDesc('id');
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

    public function downloadUrl(): string
    {
        return route('investors.documents.download', ['document' => $this->getKey()]);
    }
}
