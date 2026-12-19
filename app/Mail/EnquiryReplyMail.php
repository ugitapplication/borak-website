<?php

namespace App\Mail;

use App\Models\EnquiryReply;
use App\Support\Settings\SettingsService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EnquiryReplyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly EnquiryReply $reply) {}

    public function envelope(): Envelope
    {
        $salesInbox = app(SettingsService::class)->enquiryRecipient();

        return new Envelope(
            subject: $this->reply->subject,
            // A visitor replying to this mail answers the sales inbox,
            // not the site's sending address.
            replyTo: filled($salesInbox) ? [new Address($salesInbox)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.enquiries.reply',
            with: ['reply' => $this->reply, 'enquiry' => $this->reply->enquiry],
        );
    }
}
