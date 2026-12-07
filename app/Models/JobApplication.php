<?php

namespace App\Models;

use App\Enums\JobApplicationStatus;
use Database\Factories\JobApplicationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * One job application from the public Careers pages.
 *
 * The row is the record: the CV lives on the local disk (never as a
 * bytea in the database) and is downloaded from the Filament inbox by
 * an admin holding job_applications.view. There is no mailer, so no
 * email is promised or sent — the inbox is the follow-up list.
 */
class JobApplication extends Model
{
    /** @use HasFactory<JobApplicationFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'ref',
        'job_id',
        'name',
        'email',
        'phone',
        'current_role',
        'current_company',
        'experience_years',
        'expected_salary',
        'notice_period',
        'profile_url',
        'cover_note',
        'cv_path',
        'cv_original_name',
        'cv_size',
        'consent',
        'status',
        'ip_address',
        'user_agent',
        'reviewed_by',
        'reviewed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'job_id' => 'integer',
            'experience_years' => 'decimal:1',
            'expected_salary' => 'integer',
            'cv_size' => 'integer',
            'consent' => 'boolean',
            'status' => JobApplicationStatus::class,
            'reviewed_by' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(static function (JobApplication $application): void {
            if (filled($application->ref)) {
                return;
            }

            do {
                $ref = 'BRL-HR-'.Str::upper(Str::random(6));
            } while (static::query()->withTrashed()->where('ref', $ref)->exists());

            $application->ref = $ref;
        });
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'job_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeNew(Builder $query): Builder
    {
        return $query->where('status', JobApplicationStatus::New->value);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->latest('id');
    }

    public function isNew(): bool
    {
        return $this->status === JobApplicationStatus::New;
    }

    public function markReviewed(User $actor): void
    {
        $this->update([
            'status' => JobApplicationStatus::Reviewed,
            'reviewed_by' => $actor->getKey(),
            'reviewed_at' => now(),
        ]);
    }

    /**
     * The file name the admin sees when downloading the CV: the
     * original name the applicant uploaded, prefixed with the ref so
     * two uploads of "cv.pdf" never collide in a download folder.
     */
    public function cvDownloadName(): string
    {
        return $this->ref.'-'.$this->cv_original_name;
    }
}
