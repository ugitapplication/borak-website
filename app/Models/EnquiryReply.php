<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One reply the sales team sent to an enquiry's visitor, stored first and
 * emailed second — the same record-first rule as the enquiry itself.
 * `sent_at` is set only when the mail was accepted; `email_error` keeps a
 * failed attempt visible in the conversation so it can be retried instead
 * of retyped.
 */
class EnquiryReply extends Model
{
    /** @use HasFactory<EnquiryReplyFactory> */
    use HasFactory;

    protected $fillable = [
        'enquiry_id',
        'user_id',
        'subject',
        'body',
        'sent_at',
        'email_error',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enquiry_id' => 'integer',
            'user_id' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isSent(): bool
    {
        return $this->sent_at !== null;
    }
}
