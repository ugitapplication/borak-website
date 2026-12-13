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

    /** Storage envelope (content_type + content_version + content) holds versioned JSON blocks. */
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
        static::saving(function (Page $page): void {
            if ($page->status === PageStatus::Published) {
                $page->published_at ??= now();

                return;
            }

            // Scheduled and Changed keep their publication datetime: the
            // scheduler acts on the former, the live version keeps its
            // original date on the latter.
            if ($page->status === PageStatus::Scheduled || $page->status === PageStatus::Changed) {
                return;
            }

            $page->published_at = null;
        });

        // Any save busts the cached block render: the single bust point
        // for every publish path, so no flow has to remember it itself.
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

    public function blocks(): HasMany
    {
        return $this->hasMany(PageBlock::class)->orderBy('sort_order')->orderBy('id');
    }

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

    public static function homeSlug(): string
    {
        return (string) config('pages.home_slug', 'home');
    }

    /** Homepage identity is slug-based; no separate database flag exists. */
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
        // homepage template, regardless of the stored template.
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

    protected function slug(): Attribute
    {
        return Attribute::make(
            set: static fn (?string $value): string => Str::slug((string) $value),
        );
    }
}
