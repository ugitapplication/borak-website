{{-- Side column, one of three, beside the queue and the enquiries:
     the column start pins it to the first row's third column, and the
     row pin stretches it down both main-column rows. Both pins are
     desktop-only: the grid's sparse auto-placement cursor sits past
     At a glance by the time this widget is placed, so a bare row span
     would land it below the strip instead of beside the queue. Below
     lg the grid is a single column in plan order. The span lives on
     this root div because a custom Blade widget's $columnSpan
     property is never applied by Filament. --}}
<style>
    @media (min-width: 1024px) {
        .dashboard-recent-activity {
            grid-row: 1 / span 2;
        }
    }
</style>
<div class="dashboard-recent-activity fi-grid-col rounded-xl border border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900 lg:fi-grid-col-span lg:fi-grid-col-start" style="--col-span-lg: span 1 / span 1; --col-start-lg: 3">
    <div class="border-b border-gray-200 px-4 py-3 dark:border-white/10 sm:px-5">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">Recent activity</h2>
    </div>

    @if ($items === [])
        <div class="px-4 py-6 sm:px-5">
            <p class="text-sm text-gray-500 dark:text-gray-400">No activity yet.</p>
        </div>
    @else
        <div class="divide-y divide-gray-100 dark:divide-white/5 px-4 sm:px-5">
            @foreach ($items as $item)
                <a href="{{ $item['url'] }}" class="flex items-start justify-between gap-3 py-2.5 hover:opacity-75">
                    <span class="min-w-0">
                        <span class="block truncate text-sm text-gray-950 dark:text-white"><span class="font-medium">{{ $item['actor'] }}</span> {{ $item['verb'] }} <span class="font-medium">{{ $item['title'] }}</span></span>
                    </span>
                    <span class="shrink-0 text-xs text-gray-500 dark:text-gray-400">{{ $item['at']?->diffForHumans() }}</span>
                </a>
            @endforeach
        </div>
    @endif
</div>
