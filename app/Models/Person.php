<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Support\Media\MediaUrlResolver;
use Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * A leadership record shown in the controlled leadership module.
 *
 * Publication, revisions and editorial reviews follow the same rules as
 * pages and projects: the exact visible content must correspond to an
 * approved revision once the record has entered review.
 */
class Person extends Model
{
    /** @use HasFactory<PersonFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'position_title',
        'leadership_group_id',
        'bio',
        'quote',
        'message',
        'photo_media_id',
        'display_order',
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
            'leadership_group_id' => 'integer',
            'photo_media_id' => 'integer',
            'display_order' => 'integer',
            'publication_status' => PublicationStatus::class,
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Person $person): void {
            if ($person->publication_status === PublicationStatus::Published) {
                $person->published_at ??= now();

                return;
            }

            if ($person->publication_status === PublicationStatus::Scheduled) {
                return;
            }

            $person->published_at = null;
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

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo_media_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(LeadershipGroup::class, 'leadership_group_id');
    }

    /**
     * The group used for display. A record with no group (stale data from
     * before the taxonomy migration) reads as a board member on public
     * pages, so no leadership record ever vanishes from the listing.
     * Committee membership rules deliberately do NOT use this fallback —
     * see isBoardMember().
     */
    public function effectiveGroup(): ?LeadershipGroup
    {
        return $this->group ?? LeadershipGroup::board();
    }

    /**
     * Strict board check for committee rules: only a person whose group is
     * explicitly flagged as the board qualifies. A missing group never
     * qualifies.
     */
    public function isBoardMember(): bool
    {
        return $this->group !== null && $this->group->is_board;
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

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order')->orderBy('id');
    }

    public function scopeOfType(Builder $query, LeadershipGroup|string $type): Builder
    {
        if ($type instanceof LeadershipGroup) {
            return $query->where('leadership_group_id', $type->getKey());
        }

        return $query->whereHas('group', fn (Builder $group): Builder => $group->where('slug', $type));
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

    /**
     * Public photo URL, resolved only for a public image from the library.
     * Filament's image components treat a root-relative state as a
     * filesystem path and report the file as missing, so admin views pass
     * $absolute: true; public <img> tags use the root-relative form.
     */
    public function photoUrl(string $variant = 'medium', bool $absolute = false): ?string
    {
        $media = $this->photo;

        if (! $media instanceof Media || ! $media->isPublic() || ! $media->isImage()) {
            return null;
        }

        $resolver = app(MediaUrlResolver::class);

        return $absolute
            ? $resolver->absoluteUrl($media, $variant)
            : $resolver->url($media, $variant);
    }

    public function photoAltText(): string
    {
        $media = $this->photo;

        if ($media instanceof Media && filled($media->alt_text)) {
            return (string) $media->alt_text;
        }

        return $this->name;
    }

    /**
     * The message split into paragraphs, in order. Messages are stored
     * as plain text; blank lines separate paragraphs.
     *
     * @return array<int, string>
     */
    public function messageParagraphs(): array
    {
        if (! filled($this->message)) {
            return [];
        }

        $paragraphs = preg_split('/\R\s*\R/', trim((string) $this->message)) ?: [];

        return array_values(array_filter(array_map(
            static fn (string $paragraph): string => trim($paragraph),
            $paragraphs,
        )));
    }

    /**
     * The homepage teaser for the message: its first paragraph, or the
     * biography's opening when no message has been published yet.
     */
    public function messageExcerpt(int $limit = 320): ?string
    {
        $paragraphs = $this->messageParagraphs();

        if ($paragraphs !== []) {
            return Str::limit($paragraphs[0], $limit);
        }

        return filled($this->bio) ? Str::limit((string) $this->bio, $limit) : null;
    }

    public function initials(): string
    {
        $initials = '';

        foreach (preg_split('/\s+/', trim((string) $this->name)) ?: [] as $part) {
            if ($part === '') {
                continue;
            }

            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return mb_substr($initials, 0, 3);
    }

    public function typeLabel(): string
    {
        return $this->effectiveGroup()?->name ?? 'Board of Directors';
    }
}
