<?php

namespace App\Models;

use Database\Factories\ProjectWorkItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A construction work item that belongs to a Project.
 */
class ProjectWorkItem extends Model
{
    /** @use HasFactory<ProjectWorkItemFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'project_id',
        'name',
        'progress_percentage',
        'weight_percentage',
        'remarks',
        'display_order',
    ];

    protected $casts = [
        'progress_percentage' => 'integer',
        'weight_percentage' => 'decimal:2',
        'display_order' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ProjectProgressHistory::class);
    }

    /**
     * Work items are active only if they have not been soft-deleted.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('deleted_at');
    }

    /**
     * Whether the work item participates in automatic calculations.
     */
    public function isActive(): bool
    {
        return $this->deleted_at === null;
    }

    /**
     * Derive a status label from progress percentage.
     */
    public function status(): string
    {
        if ($this->progress_percentage >= 100) {
            return 'Completed';
        }

        if ($this->progress_percentage > 0) {
            return 'In Progress';
        }

        return 'Not Started';
    }
}
