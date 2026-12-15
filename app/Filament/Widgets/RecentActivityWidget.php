<?php

namespace App\Filament\Widgets;

use App\Enums\PublicationEventType;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Resources\JobApplications\JobApplicationResource;
use App\Filament\Widgets\Concerns\HasWorkQueue;
use App\Models\Committee;
use App\Models\ContentRevision;
use App\Models\Enquiry;
use App\Models\InvestorDocument;
use App\Models\JobApplication;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\PublicationEvent;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Recent activity — "what happened since I was last here?" The 10
 * newest events across the sources that already exist in the database:
 * content revisions (created, edited, submitted for approval,
 * restored), publication events (published, scheduled, returned to
 * draft), enquiries received, and job applications received.
 *
 * D-D5 verdict: enquiry status changes are NOT included — there is no
 * per-transition timestamp for them (only handled_at/handled_by on the
 * row), so only enquiries received are shown.
 *
 * Rows are filtered to records the signed-in user may view. Each row
 * links to its record.
 */
class RecentActivityWidget extends Widget
{
    use HasWorkQueue;

    protected string $view = 'filament.widgets.recent-activity';

    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = -6;

    public static function canView(): bool
    {
        $user = static::currentUser();

        if ($user === null) {
            return false;
        }

        foreach ([Page::class, Project::class, Person::class, InvestorDocument::class, Committee::class, Enquiry::class, JobApplication::class] as $model) {
            if (static::canViewType($model)) {
                return true;
            }
        }

        return false;
    }

    protected function getViewData(): array
    {
        return ['items' => $this->items()];
    }

    /**
     * @return array<int, array{actor: string, verb: string, title: string, at: Carbon|null, url: string}>
     */
    protected function items(): array
    {
        $items = [];

        foreach ($this->revisionItems() as $item) {
            $items[] = $item;
        }

        foreach ($this->publicationEventItems() as $item) {
            $items[] = $item;
        }

        foreach ($this->enquiryItems() as $item) {
            $items[] = $item;
        }

        foreach ($this->applicationItems() as $item) {
            $items[] = $item;
        }

        usort($items, static fn (array $a, array $b): int => ($b['at'] ?? now()->subYear())->timestamp <=> ($a['at'] ?? now()->subYear())->timestamp);

        return array_slice($items, 0, 10);
    }

    /**
     * @return array<int, array{actor: string, verb: string, title: string, at: Carbon|null, url: string}>
     */
    protected function revisionItems(): array
    {
        $items = [];

        foreach (ContentRevision::query()->latest('id')->limit(40)->with('author')->get() as $revision) {
            // A row pointing at a deleted model (GovernanceContent was
            // removed in PR #169) makes morphTo() throw "Class not
            // found" before the null-record guard below can run — skip
            // it here so one orphaned row cannot take down the
            // whole dashboard.
            if (! class_exists($revision->revisionable_type)) {
                continue;
            }

            /** @var Model|null $record */
            $record = $revision->revisionable;

            if ($record === null || ! $this->isPublishableRecord($record)) {
                continue;
            }

            if (! Gate::allows('view', $record)) {
                continue;
            }

            $type = $this->typeForModel($record::class);

            if ($type === null) {
                continue;
            }

            $items[] = [
                'actor' => $revision->author?->name ?? 'System',
                'verb' => match ($revision->origin) {
                    ContentRevision::ORIGIN_CREATE => 'created',
                    ContentRevision::ORIGIN_REVIEW_SUBMISSION => 'submitted for approval',
                    ContentRevision::ORIGIN_RESTORE => 'restored',
                    default => 'edited',
                },
                'title' => static::recordTitle($type, $record),
                'at' => $revision->created_at,
                'url' => static::recordEditUrl($type, $record),
            ];
        }

        return $items;
    }

    /**
     * @return array<int, array{actor: string, verb: string, title: string, at: Carbon|null, url: string}>
     */
    protected function publicationEventItems(): array
    {
        $items = [];

        foreach (PublicationEvent::query()->latest('id')->limit(40)->with('actor')->get() as $event) {
            // Same orphaned-model guard as revisionItems(): a row
            // pointing at a deleted model throws on morphTo().
            if (! class_exists($event->eventable_type)) {
                continue;
            }

            /** @var Model|null $record */
            $record = $event->eventable;

            if ($record === null || ! $this->isPublishableRecord($record)) {
                continue;
            }

            if (! Gate::allows('view', $record)) {
                continue;
            }

            $type = $this->typeForModel($record::class);

            if ($type === null) {
                continue;
            }

            $items[] = [
                'actor' => $event->actor?->name ?? 'System',
                'verb' => $this->verbForPublicationEvent($event->event),
                'title' => static::recordTitle($type, $record),
                'at' => $event->created_at,
                'url' => static::recordEditUrl($type, $record),
            ];
        }

        return $items;
    }

    protected function verbForPublicationEvent(PublicationEventType $event): string
    {
        return match ($event) {
            PublicationEventType::Published, PublicationEventType::AutoPublished => 'published',
            PublicationEventType::ChangesPublished => 'published changes',
            PublicationEventType::Scheduled, PublicationEventType::Rescheduled => 'scheduled',
            PublicationEventType::Unpublished => 'returned to draft',
            PublicationEventType::Changed => 'edited',
            PublicationEventType::ChangesDiscarded => 'discarded edits',
            PublicationEventType::Cancelled => 'cancelled the schedule',
        };
    }

    /**
     * @return array<int, array{actor: string, verb: string, title: string, at: Carbon|null, url: string}>
     */
    protected function enquiryItems(): array
    {
        if (! static::canViewType(Enquiry::class)) {
            return [];
        }

        $items = [];

        foreach (Enquiry::query()->latest('id')->limit(5)->get() as $enquiry) {
            $items[] = [
                'actor' => $enquiry->name,
                'verb' => 'sent an enquiry',
                'title' => $enquiry->project !== null ? $enquiry->project->name : $enquiry->purpose->label(),
                'at' => $enquiry->created_at,
                'url' => EnquiryResource::getUrl('view', ['record' => $enquiry]),
            ];
        }

        return $items;
    }

    /**
     * @return array<int, array{actor: string, verb: string, title: string, at: Carbon|null, url: string}>
     */
    protected function applicationItems(): array
    {
        if (! static::canViewType(JobApplication::class)) {
            return [];
        }

        $items = [];

        foreach (JobApplication::query()->latest('id')->limit(5)->with('job')->get() as $application) {
            $items[] = [
                'actor' => $application->name,
                'verb' => 'applied',
                'title' => $application->job !== null ? $application->job->title : 'Job application',
                'at' => $application->created_at,
                'url' => JobApplicationResource::getUrl('view', ['record' => $application]),
            ];
        }

        return $items;
    }

    protected function isPublishableRecord(Model $record): bool
    {
        return $record instanceof Page
            || $record instanceof Project
            || $record instanceof Person
            || $record instanceof InvestorDocument
            || $record instanceof Committee;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    protected function typeForModel(string $modelClass): ?array
    {
        foreach (static::publishableTypes() as $type) {
            if ($type['model'] === $modelClass) {
                return $type;
            }
        }

        return null;
    }
}
