<?php

namespace App\Filament\Widgets;

use App\Enums\EnquiryStatus;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Widgets\Concerns\HasWorkQueue;
use App\Models\Enquiry;
use Filament\Widgets\Widget;

/**
 * New (unhandled) enquiries as a short table, not a stat card: the 5
 * newest enquiries nobody has handled yet, each row with a Reply link
 * to the enquiry record. An enquiry is a customer waiting for a reply,
 * not a publishing task, so it stays separate from Needs attention.
 *
 * Hidden entirely when the signed-in user may not view enquiries.
 * When there are no new enquiries it renders its empty state
 * ("No new enquiries.") instead of disappearing — an empty inbox is
 * an answer, not a missing widget.
 */
class NewEnquiriesWidget extends Widget
{
    use HasWorkQueue;

    protected string $view = 'filament.widgets.new-enquiries';

    /**
     * New enquiries must be visible on first paint, not arrive after a
     * lazy load: until the rows arrive the dashboard looks empty.
     */
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = -9;

    public static function canView(): bool
    {
        return static::currentUser() !== null
            && static::canViewType(Enquiry::class);
    }

    protected function getViewData(): array
    {
        $enquiries = Enquiry::query()
            ->where('status', EnquiryStatus::New)
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Enquiry $enquiry): array => [
                'name' => $enquiry->name,
                'context' => $this->contextFor($enquiry),
                'received' => $enquiry->created_at,
                'url' => EnquiryResource::getUrl('view', ['record' => $enquiry]),
            ])
            ->all();

        return [
            'count' => Enquiry::query()->where('status', EnquiryStatus::New)->count(),
            'enquiries' => $enquiries,
            'listUrl' => static::listUrl(EnquiryResource::class, 'status', EnquiryStatus::New->value),
            'allUrl' => EnquiryResource::getUrl('index'),
        ];
    }

    protected function contextFor(Enquiry $enquiry): string
    {
        $parts = [$enquiry->purpose->label()];

        if ($enquiry->project !== null) {
            $parts[] = $enquiry->project->name;
        }

        return implode(' · ', $parts);
    }
}
