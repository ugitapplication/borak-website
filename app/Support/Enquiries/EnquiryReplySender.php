<?php

namespace App\Support\Enquiries;

use App\Enums\EnquiryStatus;
use App\Mail\EnquiryReplyMail;
use App\Models\Enquiry;
use App\Models\EnquiryReply;
use App\Models\User;
use App\Support\Settings\MailSettings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends a sales reply to an enquiry's visitor and records it.
 *
 * The reply row is written before the mail is attempted, so a failure can
 * never lose what was written: it stays in the conversation with its
 * error, ready to retry. A sent reply moves a New enquiry to Contacted;
 * any other status keeps its place and only the handler stamp moves.
 */
final class EnquiryReplySender
{
    public function __construct(
        private readonly MailSettings $mailSettings,
    ) {}

    public function send(Enquiry $enquiry, User $sender, string $subject, string $body): EnquiryReply
    {
        $reply = $enquiry->replies()->create([
            'user_id' => $sender->getKey(),
            'subject' => $subject,
            'body' => $body,
        ]);

        if (blank($enquiry->email)) {
            $reply->update(['email_error' => 'No email address was given for this enquiry.']);

            return $reply->refresh();
        }

        try {
            // Apply the admin mail config right before sending, so a
            // setting saved after boot (or a worker booted before the
            // save) is still respected.
            $this->mailSettings->apply();

            Mail::to($enquiry->email)->send(new EnquiryReplyMail($reply));

            $reply->update(['sent_at' => now(), 'email_error' => null]);

            if ($enquiry->status === EnquiryStatus::New) {
                $enquiry->changeStatus(EnquiryStatus::Contacted, $sender);
            } else {
                $enquiry->update(['handled_by' => $sender->getKey(), 'handled_at' => now()]);
            }
        } catch (Throwable $exception) {
            Log::error('Enquiry reply failed; the reply is kept in the conversation.', [
                'enquiry_id' => $enquiry->getKey(),
                'reply_id' => $reply->getKey(),
                'error' => $exception->getMessage(),
            ]);

            $reply->update(['email_error' => $exception->getMessage()]);
        }

        return $reply->refresh();
    }
}
