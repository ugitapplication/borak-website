<?php

namespace App\Filament\Resources\Enquiries\Widgets;

use App\Support\Settings\SettingsService;
use Filament\Widgets\Widget;

/**
 * Warning banner above the Enquiries list when no enquiry email is
 * configured anywhere: new website enquiries are stored in the inbox
 * but no email is sent, so the sales team would otherwise never know.
 * Hidden as soon as an enquiry inbox or a Primary email exists.
 */
class EnquiryEmailWarningWidget extends Widget
{
    protected string $view = 'filament.resources.enquiries.widgets.enquiry-email-warning';

    protected int|string|array $columnSpan = 'full';

    /**
     * A warning must be visible on first paint, not arrive after a
     * lazy load: widgets are lazy by default in Filament.
     */
    protected static ?bool $isLazyLoaded = false;

    /**
     * Above the work-queue widgets on the dashboard: a missing enquiry
     * inbox silently loses sales enquiries, so it outranks the queues.
     * (On the Enquiries list, where it is a header widget, sort is
     * irrelevant.)
     */
    protected static ?int $sort = -8;

    public static function canView(): bool
    {
        return blank(app(SettingsService::class)->enquiryRecipient());
    }
}
