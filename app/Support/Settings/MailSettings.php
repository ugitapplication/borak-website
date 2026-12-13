<?php

namespace App\Support\Settings;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Admin-managed mail configuration.
 *
 * The SMTP host, port, encryption, credentials and from address live in
 * Site Settings and win over the server mail configuration (.env) — but
 * only per field: an empty admin field keeps the .env value for that
 * field. Nothing here is cached in the public settings snapshot: the
 * password must never sit in a cache the public site reads, so the
 * record is read from the database on every send instead.
 *
 * The resolved config is applied to the runtime config before any mail
 * is sent: AppServiceProvider boots it, and the enquiry notifier and
 * the test-mail action apply it again right before sending, so a
 * setting saved after boot is still respected.
 */
final class MailSettings
{
    /**
     * The resolved mail configuration: admin values win, empty admin
     * values fall back to the .env mail config.
     *
     * @return array{host: string, port: int, encryption: string|null, username: string|null, password: string|null, from_address: string, from_name: string}
     */
    public function resolved(): array
    {
        $settings = SiteSetting::query()->first();

        $smtp = config('mail.mailers.smtp');

        return [
            'host' => $this->filled($settings?->mail_host) ?? (string) ($smtp['host'] ?? '127.0.0.1'),
            'port' => $settings?->mail_port !== null ? (int) $settings->mail_port : (int) ($smtp['port'] ?? 2525),
            'encryption' => $this->filled($settings?->mail_encryption) ?? ($smtp['scheme'] ?? null),
            'username' => $this->filled($settings?->mail_username) ?? ($smtp['username'] ?? null),
            'password' => $this->filled($settings?->mail_password) ?? ($smtp['password'] ?? null),
            'from_address' => $this->filled($settings?->mail_from_address) ?? (string) config('mail.from.address'),
            'from_name' => $this->filled($settings?->mail_from_name) ?? (string) config('mail.from.name'),
        ];
    }

    /**
     * True when the admin has configured an SMTP host. Only then does
     * the admin config take over the mailer; otherwise the .env mailer
     * (log, array, or whatever the server uses) stays in charge.
     */
    public function isConfigured(): bool
    {
        return filled(SiteSetting::query()->first()?->mail_host);
    }

    /**
     * Apply the resolved configuration to the runtime config and drop
     * any mailer resolved from the old config, so the next send uses
     * the new values. Safe to call when the settings table does not
     * exist yet (fresh install, migrations running): mail then keeps
     * the .env config.
     */
    public function apply(): void
    {
        try {
            $settings = SiteSetting::query()->first();
            $resolved = $this->resolved();
        } catch (Throwable) {
            return;
        }

        $overrides = [
            'mail.from.address' => $resolved['from_address'],
            'mail.from.name' => $resolved['from_name'],
        ];

        if (filled($settings?->mail_host)) {
            $overrides['mail.default'] = 'smtp';
            $overrides['mail.mailers.smtp.host'] = $resolved['host'];
            $overrides['mail.mailers.smtp.port'] = $resolved['port'];
            $overrides['mail.mailers.smtp.username'] = $resolved['username'];
            $overrides['mail.mailers.smtp.password'] = $resolved['password'];
            $overrides['mail.mailers.smtp.scheme'] = $resolved['encryption'];
            // An env MAIL_URL would otherwise override host/port at
            // transport build time; an admin host must win.
            $overrides['mail.mailers.smtp.url'] = null;
        }

        config($overrides);

        // Any mailer resolved from the previous config must be rebuilt.
        // A swapped-in mailer (e.g. a test double for the mailer
        // contract) may not support this; the config override above is
        // what matters, so skip it then instead of failing the send.
        $mailer = Mail::getFacadeRoot();

        if (method_exists($mailer, 'forgetMailers')) {
            $mailer->forgetMailers();
        }
    }

    private function filled(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }
}
