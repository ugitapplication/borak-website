<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The test email sent from Site Settings to verify the admin mail
 * configuration. Plain text, no links, no credentials.
 */
class TestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Borak test email');
    }

    public function content(): Content
    {
        return new Content(
            htmlString: '<p>This is a test email from the Borak website. Your mail settings are working.</p>',
        );
    }
}
