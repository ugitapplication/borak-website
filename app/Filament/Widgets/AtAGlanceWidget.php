<?php

namespace App\Filament\Widgets;

use App\Enums\JobApplicationStatus;
use App\Enums\PageStatus;
use App\Enums\PublicationStatus;
use App\Filament\Resources\InvestorDocuments\InvestorDocumentResource;
use App\Filament\Resources\JobApplications\JobApplicationResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\InvestorDocument;
use App\Models\JobApplication;
use App\Models\Page;
use App\Models\Project;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;

/**
 * At a glance — four numbers, no charts, each with a plain label and
 * a link to its list. A Changed record counts as published: its old
 * content is what visitors see. Lifetime totals are deliberately not
 * shown — they answer no morning question.
 *
 * Only the stats for types the signed-in user may view are shown;
 * the widget hides entirely when the user may view none of them.
 */
class AtAGlanceWidget extends WorkQueueStatsWidget
{
    protected static ?int $sort = -7;

    protected ?string $heading = 'At a glance';

    protected ?string $description = 'What is live on the public site right now.';

    public static function canView(): bool
    {
        if (static::currentUser() === null) {
            return false;
        }

        return static::canViewType(Project::class)
            || static::canViewType(Page::class)
            || static::canViewType(InvestorDocument::class)
            || static::canViewType(JobApplication::class);
    }

    protected function getStats(): array
    {
        $stats = [];

        if (static::canViewType(Project::class)) {
            // Cast to string so a zero still renders: Filament treats a
            // numeric 0 value as empty and would leave the stat blank.
            $stats[] = Stat::make('Published projects', (string) $this->liveCount(Project::class, 'publication_status'))
                ->description('Live on the public site')
                ->url(static::listUrl(ProjectResource::class, 'publication_status', PublicationStatus::Published->value));
        }

        if (static::canViewType(Page::class)) {
            $stats[] = Stat::make('Published pages', (string) $this->liveCount(Page::class, 'status'))
                ->description('Live on the public site')
                ->url(static::listUrl(PageResource::class, 'status', PageStatus::Published->value));
        }

        if (static::canViewType(InvestorDocument::class)) {
            $stats[] = Stat::make('Published documents', (string) $this->liveCount(InvestorDocument::class, 'publication_status'))
                ->description('Live in the document libraries')
                ->url(static::listUrl(InvestorDocumentResource::class, 'publication_status', PublicationStatus::Published->value));
        }

        if (static::canViewType(JobApplication::class)) {
            $stats[] = Stat::make('Open applications', (string) JobApplication::query()->where('status', JobApplicationStatus::New)->count())
                ->description('Not yet reviewed')
                ->url(static::listUrl(JobApplicationResource::class, 'status', JobApplicationStatus::New->value));
        }

        return $stats;
    }

    /**
     * Live records: Published plus Changed — a Changed record's old
     * content is what visitors see, so it counts as published.
     *
     * @param  class-string<Model>  $modelClass
     */
    protected function liveCount(string $modelClass, string $statusColumn): int
    {
        return static::baseQuery($modelClass)
            ->whereIn($statusColumn, [
                static::publishedStatusValue($modelClass),
                static::changedStatusValue($modelClass),
            ])
            ->count();
    }
}
