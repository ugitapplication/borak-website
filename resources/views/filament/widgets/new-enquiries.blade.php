{{-- Main column, two of three — see needs-attention.blade.php. --}}
<div class="fi-grid-col rounded-xl border border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900 lg:fi-grid-col-span" style="--col-span-lg: span 2 / span 2">
    <div class="flex items-center justify-between gap-3 border-b border-gray-200 px-4 py-3 dark:border-white/10 sm:px-5">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">
            New enquiries
            @if ($count > 0)
                <span class="ml-1 font-normal text-gray-500 dark:text-gray-400">({{ $count }} waiting for a reply)</span>
            @endif
        </h2>
        <a href="{{ $listUrl }}" class="shrink-0 text-sm font-medium text-[#0F298F] underline underline-offset-2 dark:text-[#a9b8e8]">View all</a>
    </div>

    @if ($count === 0)
        <div class="px-4 py-6 sm:px-5">
            <p class="text-sm text-gray-500 dark:text-gray-400">No new enquiries.</p>
            <a href="{{ $allUrl }}" class="mt-2 inline-block text-sm font-medium text-[#0F298F] underline underline-offset-2 dark:text-[#a9b8e8]">View all enquiries</a>
        </div>
    @else
        <div class="divide-y divide-gray-100 dark:divide-white/5 px-4 sm:px-5">
            @foreach ($enquiries as $enquiry)
                <a href="{{ $enquiry['url'] }}" class="flex items-start justify-between gap-3 py-2.5 hover:opacity-75">
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-medium text-gray-950 dark:text-white">{{ $enquiry['name'] }}</span>
                        <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">{{ $enquiry['context'] }} · {{ $enquiry['received']?->diffForHumans() }}</span>
                    </span>
                    <span class="shrink-0 text-sm font-medium text-[#0F298F] dark:text-[#a9b8e8]">Reply</span>
                </a>
            @endforeach
        </div>
    @endif
</div>
