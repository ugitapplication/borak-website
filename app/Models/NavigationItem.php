<?php

namespace App\Models;

use Database\Factories\NavigationItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class NavigationItem extends Model
{
    /** @use HasFactory<NavigationItemFactory> */
    use HasFactory, SoftDeletes;

    public const LOCATION_HEADER = 'header';

    public const LOCATION_FOOTER = 'footer';

    public const TARGET_SELF = '_self';

    public const TARGET_BLANK = '_blank';

    /**
     * Root items are level 0; two submenu levels means a maximum depth of 2.
     */
    public const MAX_DEPTH = 2;

    protected $fillable = [
        'label',
        // System key: a stable identifier the header and footer use to
        // find structural menu roots. It is never a display label and
        // is never shown to visitors; most rows have no key.
        'key',
        'parent_id',
        'location',
        'page_id',
        'url',
        'sort_order',
        'is_active',
        'target',
    ];

    protected $attributes = [
        'location' => self::LOCATION_HEADER,
        'sort_order' => 0,
        'is_active' => true,
        'target' => self::TARGET_SELF,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'page_id' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function locations(): array
    {
        return [
            self::LOCATION_HEADER => 'Header',
            self::LOCATION_FOOTER => 'Footer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function targets(): array
    {
        return [
            self::TARGET_SELF => 'Same tab',
            self::TARGET_BLANK => 'New tab',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function scopeForLocation(Builder $query, string $location): Builder
    {
        return $query->where('location', $location);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function isExternal(): bool
    {
        return $this->page_id === null
            && filled($this->url)
            && self::isAbsoluteUrl((string) $this->url);
    }

    /**
     * Whether a custom URL is an absolute http(s) address.
     */
    public static function isAbsoluteUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && preg_match('#^https?://#i', $url) === 1;
    }

    /**
     * Whether a custom URL is a root-relative application path, such as
     * "/projects" or "/projects?category=residential". Protocol-relative
     * URLs ("//host"), whitespace, control characters and backslashes are
     * rejected so a menu link can never escape the application origin.
     */
    public static function isRootRelativeUrl(string $url): bool
    {
        return preg_match('#^/(?!/)[^\x00-\x20\x7f\\\\]*$#', $url) === 1;
    }

    public function opensInNewTab(): bool
    {
        return $this->target === self::TARGET_BLANK;
    }

    /**
     * Resolve the public destination for a valid item. Homepage pages always
     * point at `/`, matching the public route structure.
     */
    public function resolvedUrl(): string
    {
        if ($this->page_id !== null) {
            return $this->page?->publicUrl() ?? '#';
        }

        return (string) $this->url;
    }

    /**
     * Only renderable items reach a public menu: active, and either a
     * published page, an absolute HTTP(S) URL, or a site path. Admin-managed
     * internal paths let menus link to application routes without hardcoded
     * configuration.
     */
    public function isRenderable(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->page_id !== null) {
            return $this->page instanceof Page && $this->page->isPublished();
        }

        if (blank($this->url)) {
            return false;
        }

        $url = (string) $this->url;

        return self::isAbsoluteUrl($url) || self::isRootRelativeUrl($url);
    }

    public function isCurrent(): bool
    {
        if ($this->isExternal()) {
            return false;
        }

        $path = trim((string) parse_url($this->resolvedUrl(), PHP_URL_PATH), '/');

        return $path === '' ? request()->is('/') : request()->is($path);
    }

    /**
     * Number of ancestors above this item. Detects cycles defensively.
     */
    public function depth(): int
    {
        $depth = 0;
        $seen = [];
        $node = $this->parent;

        while ($node !== null) {
            $key = (int) $node->getKey();

            if (isset($seen[$key])) {
                return self::MAX_DEPTH + 1;
            }

            $seen[$key] = true;
            $depth++;
            $node = $node->parent;
        }

        return $depth;
    }

    public function isDescendantOf(self $ancestor): bool
    {
        $seen = [];
        $node = $this->parent;

        while ($node !== null) {
            if ($node->is($ancestor)) {
                return true;
            }

            $key = (int) $node->getKey();

            if (isset($seen[$key])) {
                return false;
            }

            $seen[$key] = true;
            $node = $node->parent;
        }

        return false;
    }

    protected static function booted(): void
    {
        // Defense in depth: the Filament form validates first, but direct
        // model writes must never create ambiguous or structurally invalid
        // menu records.
        static::saving(function (NavigationItem $item): void {
            $item->label = trim((string) $item->label);
            $item->url = filled($item->url) ? trim((string) $item->url) : null;
            $item->sort_order = max(0, (int) $item->sort_order);

            if ($item->label === '') {
                throw ValidationException::withMessages([
                    'data.label' => 'Enter a menu label.',
                ]);
            }

            if (filled($item->page_id) && filled($item->url)) {
                throw ValidationException::withMessages([
                    'data.page_id' => 'A menu item may link to a CMS page or a custom URL, not both.',
                ]);
            }

            if (blank($item->page_id) && blank($item->url)) {
                throw ValidationException::withMessages([
                    'data.page_id' => 'Select a CMS page or enter a custom URL.',
                ]);
            }

            if (filled($item->url)
                && ! self::isAbsoluteUrl((string) $item->url)
                && ! self::isRootRelativeUrl((string) $item->url)
            ) {
                throw ValidationException::withMessages([
                    'data.url' => 'Enter a valid http:// or https:// URL or a site path starting with "/".',
                ]);
            }

            if (! array_key_exists((string) $item->location, self::locations())) {
                throw ValidationException::withMessages([
                    'data.location' => 'Choose a valid navigation location.',
                ]);
            }

            if (! array_key_exists((string) $item->target, self::targets())) {
                throw ValidationException::withMessages([
                    'data.target' => 'Choose a valid link target.',
                ]);
            }

            if ($item->page_id !== null && $item->isDirty('page_id') && ! Page::query()->whereKey($item->page_id)->exists()) {
                throw ValidationException::withMessages([
                    'data.page_id' => 'The selected page no longer exists.',
                ]);
            }

            if ($item->parent_id === null) {
                return;
            }

            if ($item->exists && (int) $item->parent_id === (int) $item->getKey()) {
                throw ValidationException::withMessages([
                    'data.parent_id' => 'A menu item cannot be its own parent.',
                ]);
            }

            $parent = self::query()->find($item->parent_id);

            if ($parent === null) {
                throw ValidationException::withMessages([
                    'data.parent_id' => 'The selected parent menu item no longer exists.',
                ]);
            }

            if ($parent->location !== $item->location) {
                throw ValidationException::withMessages([
                    'data.parent_id' => 'Parent and child menu items must use the same navigation location.',
                ]);
            }

            if ($parent->depth() >= self::MAX_DEPTH) {
                throw ValidationException::withMessages([
                    'data.parent_id' => 'Menus support at most two submenu levels.',
                ]);
            }

            if ($item->exists && $parent->isDescendantOf($item)) {
                throw ValidationException::withMessages([
                    'data.parent_id' => 'This parent would create a circular menu structure.',
                ]);
            }
        });
    }
}
