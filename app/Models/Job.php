<?php

namespace App\Models;

use App\Enums\JobType;
use App\Support\Pages\PageContentRenderer;
use Database\Factories\JobFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * One open role HR manages from the Filament admin.
 *
 * The public Careers page lists only rows that are published, open,
 * and not past their deadline (see the `listable` scope). The table
 * ships empty — HR adds real roles; no seed jobs exist anywhere.
 */
class Job extends Model
{
    /** @use HasFactory<JobFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'career_jobs';

    protected $fillable = [
        'title',
        'slug',
        'department',
        'location',
        'type',
        'experience',
        'salary_min',
        'salary_max',
        'summary',
        'responsibilities',
        'requirements',
        'nice_to_have',
        'vacancies',
        'deadline',
        'is_published',
        'is_open',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => JobType::class,
            'salary_min' => 'integer',
            'salary_max' => 'integer',
            'vacancies' => 'integer',
            'deadline' => 'date',
            'is_published' => 'boolean',
            'is_open' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(static function (Job $job): void {
            if (filled($job->slug)) {
                return;
            }

            $base = Str::slug((string) $job->title) ?: 'role';
            $slug = $base;
            $suffix = 2;

            while (static::query()->withTrashed()->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$suffix;
                $suffix++;
            }

            $job->slug = $slug;
        });
    }

    /**
     * Roles the public listing may show: published, open, and not
     * past their deadline. A null deadline is a rolling vacancy.
     */
    public function scopeListable(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where('is_open', true)
            ->where(static function (Builder $query): void {
                $query->whereNull('deadline')->orWhereDate('deadline', '>=', today());
            });
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function isListable(): bool
    {
        if (! $this->is_published || ! $this->is_open) {
            return false;
        }

        return $this->deadline === null || $this->deadline->isToday() || $this->deadline->isFuture();
    }

    /**
     * A RichEditor field rendered for the public page, sanitized
     * the same way as the project's other RichEditor content
     * (see Project::renderedDescription()).
     */
    public function renderedHtml(string $field): HtmlString
    {
        if (blank($this->getAttribute($field))) {
            return new HtmlString('');
        }

        return new HtmlString(
            PageContentRenderer::sanitizer()->sanitize((string) $this->getAttribute($field)),
        );
    }

    /**
     * The salary as HR entered it, or null when no figure was
     * entered — the listing omits the cell entirely in that case.
     * "Negotiable" is never printed; it is itself a claim.
     */
    public function salaryDisplay(): ?string
    {
        $min = $this->salary_min;
        $max = $this->salary_max;

        if ($min === null && $max === null) {
            return null;
        }

        if ($min !== null && $max !== null) {
            return '৳'.number_format($min).' – ৳'.number_format($max);
        }

        if ($min !== null) {
            return '৳'.number_format($min).'+';
        }

        return 'Up to ৳'.number_format($max);
    }

    public function openingsLabel(): string
    {
        return $this->vacancies === 1 ? '1 opening' : $this->vacancies.' openings';
    }

    /**
     * Days from today until the deadline, or null for a rolling
     * vacancy. Negative once the deadline has passed.
     */
    public function daysUntilDeadline(): ?int
    {
        if ($this->deadline === null) {
            return null;
        }

        return today()->diffInDays($this->deadline, false);
    }

    public function isClosingSoon(): bool
    {
        $days = $this->daysUntilDeadline();

        return $days !== null && $days >= 0 && $days <= 7;
    }

    public function deadlineLabel(): string
    {
        if ($this->deadline === null) {
            return 'Rolling';
        }

        return 'Closes '.$this->deadline->format('j M Y');
    }
}
