{{-- The view root is the dashboard grid item: a custom Blade widget's
     $columnSpan property is never applied by Filament, so the span
     lives here — main column, two of three. --}}
<div class="fi-grid-col rounded-xl border border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900 lg:fi-grid-col-span" style="--col-span-lg: span 2 / span 2">
    <div class="flex items-center gap-3 border-b border-gray-200 px-4 py-3 dark:border-white/10 sm:px-5">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">Needs attention</h2>
        @if ($total > 0)
            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-400/10 dark:text-amber-300">{{ $total }} waiting</span>
        @endif
    </div>

    @if ($total === 0)
        <div class="px-4 py-6 sm:px-5">
            <p class="text-sm text-gray-500 dark:text-gray-400">All clear — nothing is waiting for approval or publication.</p>
            <a href="{{ $pagesUrl }}" class="mt-2 inline-block text-sm font-medium text-[#0F298F] underline underline-offset-2 dark:text-[#a9b8e8]">View all pages</a>
        </div>
    @else
        <div class="divide-y divide-gray-200 dark:divide-white/10">
            @foreach ($groups as $group)
                @php
                    $groupCount = $group['key'] === 'scheduled'
                        ? collect($group['dateGroups'])->sum(fn (array $dateGroup): int => count($dateGroup['rows']))
                        : count($group['rows']);
                @endphp
                @if ($groupCount > 0)
                    <div class="px-4 py-3 sm:px-5">
                        <h3 class="text-sm font-semibold text-gray-950 dark:text-white">
                            {{ $group['label'] }}
                            <span class="ml-1 font-normal text-gray-500 dark:text-gray-400">({{ $groupCount }})</span>
                        </h3>

                        @if ($group['key'] === 'scheduled')
                            @foreach ($group['dateGroups'] as $dateGroup)
                                <p class="mt-3 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $dateGroup['label'] }}</p>
                                <div class="divide-y divide-gray-100 dark:divide-white/5">
                                    @foreach ($dateGroup['rows'] as $row)
                                        <a href="{{ $row['url'] }}" class="flex items-start justify-between gap-3 py-2.5 hover:opacity-75">
                                            <span class="min-w-0">
                                                <span class="block truncate text-sm font-medium text-gray-950 dark:text-white">{{ $row['title'] }}</span>
                                                <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">{{ $row['type'] }} · {{ $row['meta'] }}</span>
                                            </span>
                                            @if ($row['badge'] !== null)
                                                <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium {{ $row['badge'] === 'Ready' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300' : ($row['badge'] === 'Needs approval' ? 'bg-amber-100 text-amber-800 dark:bg-amber-400/10 dark:text-amber-300' : 'bg-red-100 text-red-800 dark:bg-red-400/10 dark:text-red-300') }}">{{ $row['badge'] }}</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            @endforeach
                        @else
                            <div class="divide-y divide-gray-100 dark:divide-white/5">
                                @foreach ($group['rows'] as $row)
                                    <a href="{{ $row['url'] }}" class="flex items-start justify-between gap-3 py-2.5 hover:opacity-75">
                                        <span class="min-w-0">
                                            <span class="block truncate text-sm font-medium text-gray-950 dark:text-white">{{ $row['title'] }}</span>
                                            <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">{{ $row['type'] }} · {{ $row['meta'] }}</span>
                                        </span>
                                        @if ($row['badge'] !== null)
                                            <span class="shrink-0 rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-800 dark:bg-blue-400/10 dark:text-blue-300">{{ $row['badge'] }}</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</div>
