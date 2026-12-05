<?php

namespace App\Filament\Widgets;

use App\Enums\EnquiryStatus;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Models\Enquiry;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * New (unhandled) enquiries. Hidden entirely when there are none, or
 * when the signed-in user may not view enquiries.
 */
class NewEnquiriesWidget extends WorkQueueStatsWidget
{
    protected static ?int $sort = -6;

    protected ?string $heading = 'New enquiries';

    protected ?string $description = 'Enquiries nobody has handled yet.';

    public static function canView(): bool
    {
        return static::currentUser() !== null
            && static::canViewType(Enquiry::class)
            && static::newCount() > 0;
    }

    protected function getStats(): array
    {
        return [
            Stat::make('New enquiries', static::newCount())
                ->description('Waiting for a reply')
                ->descriptionIcon('heroicon-o-inbox')
                ->color('warning')
                ->url(static::listUrl(EnquiryResource::class, 'status', EnquiryStatus::New->value)),
        ];
    }

    protected static function newCount(): int
    {
        return Enquiry::query()->where('status', EnquiryStatus::New)->count();
    }
}
