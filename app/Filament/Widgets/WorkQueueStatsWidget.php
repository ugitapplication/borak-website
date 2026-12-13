<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\HasWorkQueue;
use Filament\Widgets\StatsOverviewWidget;

/**
 * Shared queue logic for the work-first dashboard widgets. All of it
 * lives in HasWorkQueue so the custom (Blade) queue widgets can share
 * the same definitions as the StatsOverview ones.
 *
 * Role-awareness: every count is built only from content types the
 * signed-in user may view. The view policies are uniform per type
 * (view() checks the same permission as viewAny()), so a per-type
 * viewAny gate is exactly equivalent to per-record view checks; the
 * per-record loops still check Gate::allows('view', $record)
 * as a belt-and-braces guard.
 */
abstract class WorkQueueStatsWidget extends StatsOverviewWidget
{
    use HasWorkQueue;

    /**
     * A work queue must be visible on first paint, not arrive after a
     * lazy load: until the numbers arrive the dashboard looks empty and
     * the "work-first" home is a decorative widget. Filament widgets are
     * lazy by default, so opt all queue widgets out here, once.
     */
    protected static ?bool $isLazyLoaded = false;
}
