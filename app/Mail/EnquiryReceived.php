<?php

namespace App\Mail;

use App\Models\Enquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EnquiryReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Enquiry $enquiry) {}

    public function envelope(): Envelope
    {
        $projectName = $this->enquiry->project?->name;

        return new Envelope(
            subject: 'New website enquiry'.($projectName !== null ? ' — '.$projectName : ''),
            // The Envelope API takes Address objects (or plain email
            // strings): an ['email' => 'name'] pair here was read as
            // the name being the address, so real SMTP sends failed
            // with "does not comply with addr-spec" and no enquiry
            // email was ever delivered.
            replyTo: $this->enquiry->email !== null
                ? [new Address($this->enquiry->email, $this->enquiry->name)]
                : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.enquiries.received',
            with: ['enquiry' => $this->enquiry],
        );
    }
}
