<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use Database\Factories\CommitteeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A board committee (Audit, Nomination & Remuneration, Investment & Risk,
 * CSR & Sustainability).
 *
 * Members are published leadership records (Person) attached through the
 * pivot — a director's name and biography live in exactly one place.
 * The charter is plain text written by the Company Secretary. Like
 * investor documents, a committee is maker-checker gated (MakerCheckerGate)
 * and is only public once published and approved by a user with approval
 * permission.
 */
class Committee extends Model
{
    /** @use HasFactory<CommitteeFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'committee_type_id',
        'charter',
        'members_heading',
        'chair_heading',
        'chair_person_id',
        'display_order',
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
            'committee_type_id' => 'integer',
            'display_order' => 'integer',
            'publication_status' => PublicationStatus::class,
            'published_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Committee $committee): void {
            if (blank($committee->slug)) {
                $committee->slug = Str::slug((string) $committee->name);
            }

            if ($committee->publication_status === PublicationStatus::Published) {
                $committee->published_at ??= now();

                return;
            }

            if ($committee->publication_status === PublicationStatus::Scheduled
                || $committee->publication_status === PublicationStatus::Changed) {
                return;
            }

            $committee->published_at = null;
        });
    }

    public function publicationEvents(): MorphMany
    {
        return $this->morphMany(PublicationEvent::class, 'eventable')->latest('id');
    }

    /**
     * @return BelongsToMany<Person, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'committee_person')
            ->withPivot(['role', 'display_order', 'started_on', 'ended_on'])
            ->withTimestamps()
            ->orderByPivot('display_order')
            ->orderBy('people.name');
    }

    public function chair(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'chair_person_id');
    }

    /**
     * The role the chair holds in THIS committee, as entered in admin on
     * the chair's membership row (for example "Chairman"). Null when the
     * chair has no membership row, or when the row carries only the
     * generic "Member" label — that label is not a title, so callers
     * fall back to the person's position title then. The role is never
     * invented. Reads the already-loaded members first to avoid a query
     * per committee.
     */
    public function chairRole(): ?string
    {
        if ($this->chair_person_id === null) {
            return null;
        }

        $role = null;

        if ($this->relationLoaded('members')) {
            $role = $this->members->firstWhere('id', $this->chair_person_id)?->pivot?->role;
        } else {
            $role = DB::table('committee_person')
                ->where('committee_id', $this->getKey())
                ->where('person_id', $this->chair_person_id)
                ->value('role');
        }

        if (! filled($role) || strcasecmp(trim((string) $role), 'Member') === 0) {
            return null;
        }

        return (string) $role;
    }

    /**
     * Replace this committee's membership rows. Each row carries a
     * person_id plus the pivot values; rows for unknown people are
     * dropped and duplicate people keep the first row.
     *
     * @param  array<int, array{person_id: mixed, role?: mixed, display_order?: mixed}>  $members
     */
    public function syncMembers(array $members): void
    {
        $rows = [];

        foreach ($members as $row) {
            if (! is_array($row)) {
                continue;
            }

            $personId = is_numeric($row['person_id'] ?? null) ? (int) $row['person_id'] : null;

            if ($personId === null || isset($rows[$personId])) {
                continue;
            }

            $rows[$personId] = [
                'role' => filled($row['role'] ?? null) ? mb_substr(trim((string) $row['role']), 0, 32) : 'Member',
                'display_order' => max(0, (int) ($row['display_order'] ?? 0)),
            ];
        }

        $validIds = Person::query()->whereKey(array_keys($rows))->pluck('id')->all();
        $rows = array_intersect_key($rows, array_flip($validIds));

        $this->members()->sync($rows);
        $this->unsetRelation('members');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(CommitteeType::class, 'committee_type_id');
    }

    public function typeLabel(): string
    {
        return $this->type?->name ?? 'Committee';
    }

    /**
     * Whether the type label adds anything next to the committee name:
     * it does not when the type and the name are the same text (the
     * common case — an "Audit Committee" of type "Audit Committee"
     * would otherwise print twice on the card).
     */
    public function showsTypeLabel(): bool
    {
        return strcasecmp(trim($this->typeLabel()), trim((string) $this->name)) !== 0;
    }

    /**
     * The heading above the members on the public committee page: the
     * admin-entered heading when set ("NR Committee Members"),
     * otherwise the committee name followed by "Members"
     * ("Audit Committee Members").
     */
    public function membersHeading(): string
    {
        return filled($this->members_heading)
            ? (string) $this->members_heading
            : $this->name.' Members';
    }

    /**
     * The heading above the chair on the public committee page: the
     * admin-entered heading when set ("Chairman of the Committee"),
     * otherwise the generic "Chair of the committee" label.
     */
    public function chairHeading(): string
    {
        return filled($this->chair_heading)
            ? (string) $this->chair_heading
            : 'Chair of the committee';
    }

    /**
     * The chair, for public lists — null when there is no chair or the
     * chair's leadership record is not published. Same rule as the
     * committee detail page.
     */
    public function publicChair(): ?Person
    {
        $chair = $this->chair;

        return $chair !== null && $chair->isPublished() ? $chair : null;
    }

    /**
     * Published members other than the chair, for public lists. Reads
     * the already-loaded members first to avoid a query per committee.
     */
    public function publicMembers(): Collection
    {
        $members = $this->relationLoaded('members')
            ? $this->members
            : $this->members()->published()->get();

        return $members
            ->filter(fn (Person $member): bool => $member->isPublished()
                && $member->getKey() !== $this->chair_person_id)
            ->values();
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

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order')->orderBy('id');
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
}
