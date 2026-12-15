<?php

namespace App\Models;

use App\Enums\PopupNoticeContentType;
use App\Enums\PopupNoticeShowOn;
use App\Enums\PublicationStatus;
use App\Support\Pages\PageContentRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A popup notice: one notice at a time overlays the public site in a
 * modal (homepage only, or every page), with exactly one kind of
 * content — text, an image, or a PDF. It follows the same
 * permission-based publish flow as the other flag-type records
 * (MakerCheckerGate): a notice needs approval by a user with approval
 * permission before it can be published.
 *
 * No notice is seeded: until the Company Secretary writes the first
 * approved notice, no popup ever appears.
 */
class PopupNotice extends Model
{
    /** @use HasFactory<PopupNoticeFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'title',
        'label',
        'content_type',
        'body',
        'image_media_id',
        'pdf_media_id',
        'link_label',
        'link_url',
        'show_on',
        'starts_at',
        'ends_at',
        'is_active',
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
            'content_type' => PopupNoticeContentType::class,
            'show_on' => PopupNoticeShowOn::class,
            'starts_at' => 'date',
            'ends_at' => 'date',
            'is_active' => 'boolean',
            'publication_status' => PublicationStatus::class,
            'published_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PopupNotice $notice): void {
            if ($notice->publication_status === PublicationStatus::Published) {
                $notice->published_at ??= now();

                return;
            }

            if ($notice->publication_status === PublicationStatus::Scheduled
                || $notice->publication_status === PublicationStatus::Changed) {
                return;
            }

            $notice->published_at = null;
        });
    }

    /**
     * The image shown full-width (image notices only).
     */
    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_media_id');
    }

    /**
     * The PDF embedded in the popup (PDF notices only).
     */
    public function pdfFile(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'pdf_media_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Inside its optional display window: not before the start date,
     * not after the end date. Both ends are inclusive; an unset end
     * never expires.
     */
    public function scopeInDateWindow(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('starts_at')
                ->orWhereDate('starts_at', '<=', $today))
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('ends_at')
                ->orWhereDate('ends_at', '>=', $today));
    }

    /**
     * A homepage-only notice shows only on the homepage; an all-pages
     * notice shows everywhere, including the homepage. Named onPage, not
     * forPage: the query builder already has a forPage() for
     * pagination, and a scope of that name would never run.
     */
    public function scopeOnPage(Builder $query, bool $isHomepage): Builder
    {
        if ($isHomepage) {
            return $query;
        }

        return $query->where('show_on', PopupNoticeShowOn::AllPages->value);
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

    public function isApproved(): bool
    {
        return $this->approved_by !== null
            && $this->approved_at !== null;
    }

    /**
     * Whether this notice is inside its display window today.
     */
    public function inWindow(): bool
    {
        $today = now()->toDateString();

        if ($this->starts_at !== null && $this->starts_at->toDateString() > $today) {
            return false;
        }

        if ($this->ends_at !== null && $this->ends_at->toDateString() < $today) {
            return false;
        }

        return true;
    }

    /**
     * Whether this notice is the one visitors see right now: published,
     * active, and inside its display window.
     */
    public function isLiveNow(): bool
    {
        return $this->isPublished()
            && $this->is_active
            && $this->inWindow();
    }

    /**
     * The one notice to show on a page: the newest live notice for the
     * page's scope. When several qualify, the newest published wins.
     */
    public static function currentForPage(bool $isHomepage): ?self
    {
        return static::query()
            ->published()
            ->active()
            ->inDateWindow()
            ->onPage($isHomepage)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();
    }

    public function previewUrl(): string
    {
        return route('notices.preview', ['notice' => $this->getKey()]);
    }

    public function downloadUrl(): string
    {
        return route('notices.download', ['notice' => $this->getKey()]);
    }

    public function adminPreviewUrl(): string
    {
        return route('admin.popup-notices.preview', ['notice' => $this->getKey()]);
    }

    public function adminDownloadUrl(): string
    {
        return route('admin.popup-notices.download', ['notice' => $this->getKey()]);
    }

    public function bodyHtml(): string
    {
        return $this->richTextHtml((string) $this->body);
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
}
