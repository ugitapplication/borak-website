<?php

namespace App\Models;

use Database\Factories\ProjectProgressHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historical audit log for construction progress changes.
 *
 * Every modification to a Project's work items or overall progress is
 * recorded here, including manual progress updates, weight changes,
 * mode switches, and configuration validation.
 */
class ProjectProgressHistory extends Model
{
    /** @use HasFactory<ProjectProgressHistoryFactory> */
    use HasFactory;

    protected $fillable = [
        'project_id',
        'project_work_item_id',
        'change_type',
        'work_item_name',
        'old_progress_percentage',
        'new_progress_percentage',
        'old_weight_percentage',
        'new_weight_percentage',
        'old_manual_progress_percentage',
        'new_manual_progress_percentage',
        'old_calculation_mode',
        'new_calculation_mode',
        'remarks',
        'changed_by',
    ];

    /**
     * The related Project.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The Work Item, if the record pertains to a work‑item change.
     */
    public function workItem(): BelongsTo
    {
        return $this->belongsTo(ProjectWorkItem::class, 'project_work_item_id');
    }

    /**
     * The User that caused the change.
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
