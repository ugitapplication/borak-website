<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Support\Media\MediaUrlResolver;
use App\Support\Pages\PageContentRenderer;
use Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
        'slug',
        'position_title',
        'leadership_group_id',
        'bio',
        'other_appointments',
        'quote',
        'message',
        'message_document_media_id',
        'photo_media_id',
        'display_order',
        'appointed_on',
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
            'message_document_media_id' => 'integer',
            'photo_media_id' => 'integer',
            'display_order' => 'integer',
            'appointed_on' => 'date',
            'publication_status' => PublicationStatus::class,
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Person $person): void {
            $person->slug = self::uniqueSlug($person);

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

    public function messageDocument(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'message_document_media_id');
    }

    /**
     * Committees this person sits on as a member (the pivot). Chairs are
     * held separately on the committee itself — see Committee::chair —
     * so a chair who is not a pivot member still shows on the detail
     * page; the detail controller merges both sides.
     *
     * @return BelongsToMany<Committee, $this>
     */
    public function committees(): BelongsToMany
    {
        return $this->belongsToMany(Committee::class, 'committee_person')
            ->withPivot(['role', 'display_order', 'started_on', 'ended_on'])
            ->withTimestamps()
            ->orderByPivot('display_order')
            ->orderBy('committees.name');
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

    /**
     * Public URL of the attached message PDF, or null when no PDF is
     * attached. Only a public PDF from the library qualifies — a
     * private file or a non-PDF never produces a public link.
     */
    public function messageDocumentUrl(): ?string
    {
        $media = $this->messageDocument;

        if (! $media instanceof Media || ! $media->isPublic() || ! $media->isDocument() || mb_strtolower((string) $media->extension) !== 'pdf') {
            return null;
        }

        return app(MediaUrlResolver::class)->url($media, 'original');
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
     * as plain text or as RichEditor HTML; tags are stripped first so a
     * formatted message never leaks raw markup into a plain-text list.
     *
     * @return array<int, string>
     */
    public function messageParagraphs(): array
    {
        if (! filled($this->message)) {
            return [];
        }

        $plain = trim(strip_tags((string) $this->message));

        if ($plain === '') {
            return [];
        }

        $paragraphs = preg_split('/\R\s*\R/', $plain) ?: [];

        return array_values(array_filter(array_map(
            static fn (string $paragraph): string => trim($paragraph),
            $paragraphs,
        )));
    }

    /**
     * The message rendered as safe HTML for public pages. Stored
     * RichEditor HTML passes through the shared page sanitizer;
     * legacy plain-text messages are escaped and split into
     * paragraphs, so old records render exactly as before.
     */
    public function messageHtml(): string
    {
        return $this->richTextHtml((string) $this->message);
    }

    /**
     * The biography rendered as safe HTML for the detail page. See
     * messageHtml(): HTML is sanitized, plain text is escaped into
     * paragraphs.
     */
    public function bioHtml(): string
    {
        return $this->richTextHtml((string) $this->bio);
    }

    /**
     * Render stored rich text: HTML content is sanitized with the same
     * sanitizer the page renderer uses; plain text is escaped and
     * wrapped in paragraphs.
     */
    private function richTextHtml(string $value): string
    {
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        if ($value !== strip_tags($value)) {
            return PageContentRenderer::sanitizer()->sanitize($value);
        }

        $paragraphs = preg_split('/\R\s*\R/', $value) ?: [];

        $html = '';

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);

            if ($paragraph !== '') {
                $html .= '<p>'.e($paragraph).'</p>';
            }
        }

        return $html;
    }

    /**
     * The homepage teaser for the message: its first paragraph, or the
     * biography's opening when no message has been published yet.
     * Plain text only — any stored HTML is stripped first.
     */
    public function messageExcerpt(int $limit = 320): ?string
    {
        $paragraphs = $this->messageParagraphs();

        if ($paragraphs !== []) {
            return Str::limit($paragraphs[0], $limit);
        }

        return filled($this->bio)
            ? Str::limit(trim(strip_tags((string) $this->bio)), $limit)
            : null;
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

    /**
     * The public address of this person's detail page. A slug is always
     * generated on save, so this never falls back to an id-based URL.
     */
    public function publicUrl(): string
    {
        return route('company.leadership.show', ['slug' => $this->slug]);
    }

    /**
     * The single governance label shown on the person's card, derived
     * only from real data: chairing a committee outranks everything,
     * then an Independent position, then the Chairperson role. Anything
     * else has no tag — a tag is never invented.
     *
     * Callers that already loaded the published committees pass the
     * chair map (person id → committee type name) so a card grid never
     * queries per person; without it, one lookup runs for this person.
     *
     * @param  array<int, string>|null  $chairTypes
     */
    public function governanceTag(?array $chairTypes = null): ?string
    {
        $chairTypes ??= Committee::query()
            ->published()
            ->where('chair_person_id', $this->getKey())
            ->with('type')
            ->get()
            ->mapWithKeys(fn (Committee $committee): array => [
                (int) $committee->chair_person_id => $committee->typeLabel(),
            ])
            ->all();

        $chairType = $chairTypes[$this->getKey()] ?? null;

        if ($chairType !== null) {
            return 'Chairperson, '.$chairType;
        }

        $position = mb_strtolower((string) $this->position_title);

        if (str_contains($position, 'independent')) {
            return 'Independent Director';
        }

        if (str_contains($position, 'chairperson') || str_contains($position, 'chairman')) {
            return $this->position_title;
        }

        return null;
    }

    /**
     * Other current appointments, one per line as entered in admin.
     *
     * @return array<int, string>
     */
    public function otherAppointmentsList(): array
    {
        if (! filled($this->other_appointments)) {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn (string $line): string => trim($line),
            preg_split('/\R/', (string) $this->other_appointments) ?: [],
        )));
    }

    /**
     * The biography capped for display. Tags are stripped first, so a
     * formatted biography is never cut mid-tag — only the display is
     * capped, never the stored text.
     */
    public function bioExcerpt(int $words = 250): ?string
    {
        if (! filled($this->bio)) {
            return null;
        }

        return Str::words(trim(strip_tags((string) $this->bio)), $words);
    }

    /**
     * Normalise the slug and keep it unique. A slug is generated from
     * the name only when blank, and never regenerated from a later name
     * change — a published detail URL must stay stable once shared.
     * A collision takes a numeric suffix.
     */
    private static function uniqueSlug(Person $person): string
    {
        $slug = Str::slug((string) ($person->slug ?: $person->name));
        $slug = $slug !== '' ? $slug : 'director';

        $base = $slug;
        $suffix = 2;

        $query = static::query()->where('slug', $slug);

        if ($person->exists) {
            $query->whereKeyNot($person->getKey());
        }

        while ($query->clone()->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
            $query = static::query()->where('slug', $slug);

            if ($person->exists) {
                $query->whereKeyNot($person->getKey());
            }
        }

        return $slug;
    }
}
