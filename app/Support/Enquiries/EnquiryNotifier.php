<?php

namespace App\Support\Enquiries;

use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Support\Settings\MailSettings;
use App\Support\Settings\SettingsService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Best-effort email notification for a stored enquiry.
 *
 * The enquiry row is written before this runs, so a mail failure can
 * never lose an enquiry: it is recorded on the row (`email_error`) and
 * in the log, and the Filament inbox remains the source of truth.
 * Mail goes to the dedicated enquiry inbox from Site Settings when one
 * is set, falling back to the public Primary email only when it is
 * blank. When neither address is configured, no mail is attempted —
 * the enquiry is still stored and the inbox is used.
 */
final class EnquiryNotifier
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly MailSettings $mailSettings,
    ) {}

    public function notify(Enquiry $enquiry): bool
    {
        $salesEmail = $this->settings->enquiryRecipient();

        if (blank($salesEmail)) {
            Log::warning('Enquiry stored without an enquiry email configured.', [
                'enquiry_id' => $enquiry->getKey(),
            ]);

            $enquiry->update(['email_error' => 'No enquiry email is configured in Site Settings.']);

            return false;
        }

        try {
            // Apply the admin mail config right before sending, so a
            // setting saved after boot (or a worker booted before the
            // save) is still respected.
            $this->mailSettings->apply();

            Mail::to($salesEmail)->send(new EnquiryReceived($enquiry));

            $enquiry->update(['email_sent_at' => now(), 'email_error' => null]);

            return true;
        } catch (Throwable $exception) {
            Log::error('Enquiry email failed; the enquiry is stored in the inbox.', [
                'enquiry_id' => $enquiry->getKey(),
                'error' => $exception->getMessage(),
            ]);

            $enquiry->update(['email_error' => $exception->getMessage()]);

            return false;
        }
    }
}
