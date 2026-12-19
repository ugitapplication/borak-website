<?php

namespace App\Models;

use App\Enums\EnquiryPurpose;
use App\Enums\EnquiryStatus;
use Database\Factories\EnquiryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Stored first, emailed second: the row is the record, the email is a
 * notification. `email_sent_at` is set only when the notification was
 * accepted by the mailer; `email_error` records a failure so the sales
 * team can still follow up from the Filament inbox.
 */
class Enquiry extends Model
{
    /** @use HasFactory<EnquiryFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'project_id',
        'purpose',
        'message',
        'source_page',
        'status',
        'ip_address',
        'user_agent',
        'email_sent_at',
        'email_error',
        'handled_by',
        'handled_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'project_id' => 'integer',
            'purpose' => EnquiryPurpose::class,
            'status' => EnquiryStatus::class,
            'email_sent_at' => 'datetime',
            'handled_by' => 'integer',
            'handled_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(EnquiryReply::class)->orderBy('created_at');
    }

    /**
     * Change the follow-up status and stamp the handler the same way the
     * Edit page does: away from New stamps who handled it and when, back
     * to New clears the stamp so the enquiry is visibly unhandled again.
     * Used by the quick status paths (list, bulk, reply), which never
     * open the Edit form.
     */
    public function changeStatus(EnquiryStatus $status, ?User $actor = null): void
    {
        $this->status = $status;

        if ($status === EnquiryStatus::New) {
            $this->handled_by = null;
            $this->handled_at = null;
        } elseif ($actor !== null) {
            $this->handled_by = $actor->getKey();
            $this->handled_at = now();
        }

        $this->save();
    }

    public function scopeNew(Builder $query): Builder
    {
        return $query->where('status', EnquiryStatus::New->value);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->latest('id');
    }

    public function isNew(): bool
    {
        return $this->status === EnquiryStatus::New;
    }
}
