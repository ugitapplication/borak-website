<?php

namespace App\Models;

use App\Enums\GovernanceContentPage;
use App\Enums\PublicationStatus;
use App\Support\Pages\PageContentRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * The admin-managed content of one public governance page — the Code of
 * Conduct page or the Compliance page. Each page has exactly one record
 * (keyed by `page`); the statement, topics and framework text are written
 * by the Company Secretary and approved before publication, like a
 * committee or an investor document (MakerCheckerGate).
 *
 * No content is hard-coded: until the Company Secretary fills a record
 * in, the public page shows an honest empty state.
 */
class GovernanceContent extends Model
{
    /** @use HasFactory<GovernanceContentFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'page',
        'statement',
        'topics',
        'framework_text',
        'document_id',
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
            'page' => GovernanceContentPage::class,
            'topics' => 'array',
            'publication_status' => PublicationStatus::class,
            'published_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (GovernanceContent $content): void {
            if ($content->publication_status === PublicationStatus::Published) {
                $content->published_at ??= now();

                return;
            }

            if ($content->publication_status === PublicationStatus::Scheduled
                || $content->publication_status === PublicationStatus::Changed) {
                return;
            }

            $content->published_at = null;
        });
    }

    public function publicationEvents(): MorphMany
    {
        return $this->morphMany(PublicationEvent::class, 'eventable')->latest('id');
    }

    /**
     * The document visitors download from the page: the full Code of
     * Conduct, or the compliance status document.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(InvestorDocument::class, 'document_id');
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

    public function scopeOfPage(Builder $query, GovernanceContentPage $page): Builder
    {
        return $query->where('page', $page->value);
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
     * Whether the page has anything to show visitors: a statement, a
     * framework text, topics, or a document. Otherwise the public page
     * shows an honest empty state.
     */
    public function hasPublicContent(): bool
    {
        return filled($this->statementHtml())
            || filled($this->frameworkHtml())
            || ! empty($this->topicsList())
            || $this->document !== null;
    }

    /**
     * The topics as a clean ordered list of title/summary rows, for the
     * public page. Rows without a title are dropped.
     *
     * @return array<int, array{title: string, summary: string}>
     */
    public static function normalizeTopics(mixed $topics): array
    {
        if (! is_array($topics)) {
            return [];
        }

        $rows = [];

        foreach (array_values($topics) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $title = trim((string) ($row['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $rows[] = [
                'title' => mb_substr($title, 0, 150),
                'summary' => mb_substr(trim((string) ($row['summary'] ?? '')), 0, 300),
            ];

            if (count($rows) >= 20) {
                break;
            }
        }

        return $rows;
    }

    /**
     * @return array<int, array{title: string, summary: string}>
     */
    public function topicsList(): array
    {
        return self::normalizeTopics($this->topics);
    }

    public function statementHtml(): string
    {
        return $this->richTextHtml((string) $this->statement);
    }

    public function frameworkHtml(): string
    {
        return $this->richTextHtml((string) $this->framework_text);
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
