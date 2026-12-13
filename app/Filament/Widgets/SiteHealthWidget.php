<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\ManageSettings;
use App\Support\Permissions;
use App\Support\Settings\MailSettings;
use App\Support\Settings\SettingsService;
use Filament\Widgets\Widget;

/**
 * Site health, one line — a checklist, not a chart. It renders only
 * when something needs doing; a healthy site shows nothing here.
 *
 * Checks (all computable from existing settings, no new tables):
 * - Google Analytics measurement ID not set.
 * - Outgoing mail not configured in Site settings (admin SMTP host).
 *
 * The enquiry-email warning is deliberately NOT repeated here: the
 * EnquiryEmailWarningWidget already shows it at the top of the
 * dashboard. SEO scores, page speed and uptime are not checked: no
 * source of truth exists for them in this app, and inventing a score
 * would be a fake number.
 *
 * Visible only to users who may view settings — the checks link to
 * Site settings, which they could not open otherwise.
 */
class SiteHealthWidget extends Widget
{
    protected string $view = 'filament.widgets.site-health';

    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = -5;

    public static function canView(): bool
    {
        // Parentheses are load-bearing: ?? binds looser than &&, so
        // without them the checks() half would be swallowed and the
        // widget would never hide on a healthy site.
        return (auth()->user()?->can(Permissions::SETTINGS_VIEW) ?? false)
            && static::checks() !== [];
    }

    protected function getViewData(): array
    {
        return ['checks' => static::checks()];
    }

    /**
     * @return array<int, array{title: string, body: string, url: string}>
     */
    protected static function checks(): array
    {
        $checks = [];
        $settingsUrl = ManageSettings::getUrl();

        if (blank(app(SettingsService::class)->googleAnalyticsMeasurementId())) {
            $checks[] = [
                'title' => 'Google Analytics is not set up.',
                'body' => 'Add your measurement ID in Site settings → Integrations to start tracking visits.',
                'url' => $settingsUrl,
            ];
        }

        if (! app(MailSettings::class)->isConfigured()) {
            $checks[] = [
                'title' => 'Mail is not configured in Site settings.',
                'body' => 'Outgoing mail uses the server configuration until an SMTP host is set in Site settings → Mail.',
                'url' => $settingsUrl,
            ];
        }

        return $checks;
    }
}
