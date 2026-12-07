<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Support\Blocks\BlockRegistry;
use App\Support\Blocks\PageRenderCache;
use App\Support\Pages\PageContentRenderer;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

#[Fillable([
    'title',
    'slug',
    'excerpt',
    'content',
    'content_type',
    'content_version',
    'template',
    'status',
    'meta_title',
    'meta_description',
    'canonical_url',
    'settings',
    'og_image_id',
    'published_at',
    'requires_review',
    'approved_by',
    'approved_at',
    'created_by',
    'updated_by',
])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory, SoftDeletes;

    public const CONTENT_TYPE_HTML = 'html';

    /**
     * Reserved for the future block-based Visual Page Builder.
     *
     * The storage envelope (content_type + content_version + content) lets a
     * later phase write versioned JSON blocks without another schema change.
     */
    public const CONTENT_TYPE_BLOCKS = 'blocks';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => PageStatus::Draft->value,
        'content_type' => self::CONTENT_TYPE_HTML,
        'content_version' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'published_at' => 'datetime',
            'content_version' => 'integer',
            'settings' => 'array',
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
        static::saving(function (Page $page): void {
            if ($page->status === PageStatus::Published) {
                $page->published_at ??= now();

                return;
            }

            // Scheduled and Changed pages keep their publication datetime:
            // Scheduled so the scheduler can act on it later, Changed so
            // the still-live version keeps its original publication date.
            if ($page->status === PageStatus::Scheduled || $page->status === PageStatus::Changed) {
                return;
            }

            $page->published_at = null;
        });

        // Any save of a page busts its cached block render — this is the
        // single bust point for every publish path (visual-editor publish,
        // review approve, scheduled publisher, Filament edit), so no flow
        // has to remember to bust the cache itself.
        static::updated(static function (Page $page): void {
            app(PageRenderCache::class)->forget($page);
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

    /**
     * Block instances, in deterministic render/editor order.
     */
    public function blocks(): HasMany
    {
        return $this->hasMany(PageBlock::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Open Graph image for the merged visual editor (Phase 3). Falls back
     * to the hero/cover image at render time when unset.
     */
    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_id');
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
            ->whereIn('status', [PageStatus::Published->value, PageStatus::Changed->value])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Limit the query to the configured homepage record.
     */
    public function scopeHomepage(Builder $query): Builder
    {
        return $query->where('slug', self::homeSlug());
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', PageStatus::Draft->value);
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query
            ->where('status', PageStatus::Scheduled->value)
            ->whereNotNull('published_at');
    }

    public function isPublished(): bool
    {
        return in_array($this->status, [PageStatus::Published, PageStatus::Changed], true)
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    /**
     * Live on the public site, but with pending edits that are not live yet.
     */
    public function isChanged(): bool
    {
        return $this->status === PageStatus::Changed
            && $this->published_at !== null;
    }

    public function isScheduled(): bool
    {
        return $this->status === PageStatus::Scheduled
            && $this->published_at !== null;
    }

    public function isDraft(): bool
    {
        return $this->status === PageStatus::Draft;
    }

    /**
     * The configured public address of the homepage record.
     */
    public static function homeSlug(): string
    {
        return (string) config('pages.home_slug', 'home');
    }

    /**
     * Homepage identity is slug-based; no separate database flag exists.
     */
    public function isHomepage(): bool
    {
        return $this->slug === self::homeSlug();
    }

    public function isPublishable(): bool
    {
        if (blank($this->title) || blank($this->slug)) {
            return false;
        }

        if ($this->content_type === self::CONTENT_TYPE_BLOCKS) {
            // A blocks page is publishable when at least one enabled block
            // exists and its type is still supported by the registry.
            if ($this->relationLoaded('blocks')) {
                return $this->blocks->contains(
                    fn (PageBlock $block): bool => $block->is_enabled
                        && app(BlockRegistry::class)->has($block->block_type)
                );
            }

            return $this->blocks()
                ->where('is_enabled', true)
                ->get(['block_type'])
                ->contains(fn (PageBlock $block): bool => app(BlockRegistry::class)->has($block->block_type));
        }

        $content = strip_tags((string) $this->content);

        return trim($content) !== '';
    }

    public function renderedContent(): HtmlString
    {
        return PageContentRenderer::render($this);
    }

    public function templateView(): string
    {
        // The homepage slug always renders through the developer-controlled
        // homepage template, independently of the page's stored template.
        if ($this->isHomepage()) {
            return 'pages.templates.home';
        }

        $template = $this->template ?: config('pages.default_template', 'default');

        if (! array_key_exists($template, config('pages.templates', []))) {
            $template = config('pages.default_template', 'default');
        }

        return 'pages.templates.'.$template;
    }

    public function publicUrl(): string
    {
        if ($this->isHomepage()) {
            return url('/');
        }

        return url('/'.$this->slug);
    }

    public function seoTitle(): string
    {
        return filled($this->meta_title) ? (string) $this->meta_title : $this->title;
    }

    public function seoDescription(): ?string
    {
        $description = $this->meta_description ?: $this->excerpt;

        if (blank($description)) {
            return null;
        }

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $description))), 160);
    }

    public function canonicalUrl(): string
    {
        return filled($this->canonical_url) ? (string) $this->canonical_url : $this->publicUrl();
    }

    public static function isReservedSlug(string $slug): bool
    {
        return in_array(strtolower($slug), config('pages.reserved_slugs', []), true);
    }

    /**
     * Normalise slugs so the public lookup stays canonical even if a caller
     * bypasses the Filament form.
     */
    protected function slug(): Attribute
    {
        return Attribute::make(
            set: static fn (?string $value): string => Str::slug((string) $value),
        );
    }
}
