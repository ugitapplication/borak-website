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
 * pages and projects: a record publishes directly when its author holds
 * the publish permission; only a record with "requires review" switched
 * on (or a Company Profile) must pass through Submit → Approve, and only
 * then must the visible content match an approved revision.
 */
class Person extends Model
{
    /** @use HasFactory<PersonFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'position_title',
        'representing',
        'credentials',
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
            'message_document_media_id' => 'integer',
            'photo_media_id' => 'integer',
            'display_order' => 'integer',
            'appointed_on' => 'date',
            'publication_status' => PublicationStatus::class,
            'published_at' => 'datetime',
            'requires_review' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Whether an approver has stamped this record — either by
     * approving a flagged submission, or by publishing it directly
     * (approver-publish). The stamp is voided whenever new edits are
     * saved on a live record.
     */
    public function isApproved(): bool
    {
        return $this->approved_by !== null
            && $this->approved_at !== null;
    }

    protected static function booted(): void
    {
        static::saving(function (Person $person): void {
            $person->slug = self::uniqueSlug($person);

            if ($person->publication_status === PublicationStatus::Published) {
                $person->published_at ??= now();

                return;
            }

            if ($person->publication_status === PublicationStatus::Scheduled
                || $person->publication_status === PublicationStatus::Changed) {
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

    /**
     * The teams this person belongs to. One record, many teams: the same
     * person can sit on the Board as Managing Director and in the
     * Management Team as a Member. The pivot carries the title held in
     * that team (designation), the order within the team, and exactly
     * one primary team.
     *
     * @return BelongsToMany<LeadershipGroup, $this>
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(LeadershipGroup::class, 'leadership_group_person')
            ->withPivot(['designation', 'display_order', 'is_primary'])
            ->withTimestamps()
            ->orderByPivot('display_order')
            ->orderBy('leadership_groups.sort_order')
            ->orderBy('leadership_groups.id');
    }

    /**
     * The primary membership, if any — the team that stands for the
     * person on the detail page.
     */
    public function primaryMembership(): ?LeadershipGroup
    {
        return $this->groups->first(fn (LeadershipGroup $group): bool => (bool) $group->pivot->is_primary)
            ?? $this->groups->first();
    }

    /**
     * The group used for display: the primary team, or null when the
     * person belongs to no team (they render nowhere on public pages).
     */
    public function primaryGroup(): ?LeadershipGroup
    {
        return $this->primaryMembership();
    }

    /**
     * The group used for display. Kept under its old name for callers
     * that ask for "the" group of a person — it is the primary team.
     */
    public function effectiveGroup(): ?LeadershipGroup
    {
        return $this->primaryGroup();
    }

    /**
     * Strict board check for committee rules: only a person with a
     * membership in the group flagged as the board qualifies. A person
     * with no memberships never qualifies.
     */
    public function isBoardMember(): bool
    {
        return $this->groups->contains(fn (LeadershipGroup $group): bool => (bool) $group->is_board);
    }

    /**
     * The title shown for this person in a team: the membership's own
     * designation when the admin set one, otherwise the person's main
     * position. Both are admin-entered — nothing is derived here.
     */
    public function designationForGroup(LeadershipGroup|string $groupOrSlug): string
    {
        $group = is_string($groupOrSlug)
            ? LeadershipGroup::query()->where('slug', $groupOrSlug)->first()
            : $groupOrSlug;

        $membership = $group !== null
            ? $this->groups->first(fn (LeadershipGroup $candidate): bool => $candidate->getKey() === $group->getKey())
            : null;

        // A group taken straight from this person's groups relation
        // already carries its pivot; a freshly queried one does not.
        $designation = $membership?->pivot?->designation ?? $group?->pivot?->designation ?? null;

        return filled($designation) ? (string) $designation : (string) $this->position_title;
    }

    /**
     * The name as shown on cards and the detail page: the verified name
     * with credentials after it when set ("FCA, FCS"). Schema, titles
     * and breadcrumbs keep the plain name.
     */
    public function displayName(): string
    {
        return filled($this->credentials)
            ? $this->name.' '.$this->credentials
            : (string) $this->name;
    }

    /**
     * Replace this person's team memberships with the given rows. Each
     * row carries a leadership_group_id plus the pivot values; rows for
     * unknown groups are dropped, duplicate groups keep the first row,
     * and exactly one membership ends up primary (the first marked one,
     * or the first row when none is marked).
     *
     * @param  array<int, array{leadership_group_id: mixed, designation?: mixed, display_order?: mixed, is_primary?: mixed}>  $memberships
     */
    public function syncMemberships(array $memberships): void
    {
        $rows = [];

        foreach ($memberships as $row) {
            if (! is_array($row)) {
                continue;
            }

            $groupId = is_numeric($row['leadership_group_id'] ?? null) ? (int) $row['leadership_group_id'] : null;

            if ($groupId === null || isset($rows[$groupId])) {
                continue;
            }

            $rows[$groupId] = [
                'designation' => filled($row['designation'] ?? null) ? mb_substr(trim((string) $row['designation']), 0, 150) : null,
                'display_order' => max(0, (int) ($row['display_order'] ?? 0)),
                'is_primary' => (bool) ($row['is_primary'] ?? false),
            ];
        }

        $validIds = LeadershipGroup::query()->whereKey(array_keys($rows))->pluck('id')->all();
        $rows = array_intersect_key($rows, array_flip($validIds));

        if ($rows === []) {
            $this->groups()->detach();

            return;
        }

        if (! in_array(true, array_column($rows, 'is_primary'), true)) {
            $first = array_key_first($rows);
            $rows[$first]['is_primary'] = true;
        } else {
            $primarySet = false;

            foreach ($rows as $groupId => $row) {
                if ($row['is_primary'] && ! $primarySet) {
                    $primarySet = true;

                    continue;
                }

                $rows[$groupId]['is_primary'] = false;
            }
        }

        $this->groups()->sync($rows);
        $this->unsetRelation('groups');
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

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order')->orderBy('id');
    }

    public function scopeOfType(Builder $query, LeadershipGroup|string $type): Builder
    {
        if ($type instanceof LeadershipGroup) {
            return $query->whereHas('groups', fn (Builder $group): Builder => $group->whereKey($type->getKey()));
        }

        return $query->whereHas('groups', fn (Builder $group): Builder => $group->where('slug', $type));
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

    /**
     * The primary team's name, or null when the person belongs to no
     * team. Never falls back to a hardcoded group name: a person with
     * no membership renders nowhere.
     */
    public function typeLabel(): ?string
    {
        return $this->primaryGroup()?->name;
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
