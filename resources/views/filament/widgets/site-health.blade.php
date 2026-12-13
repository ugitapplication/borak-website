{{-- Footer line, full width — see needs-attention.blade.php. --}}
<div class="fi-grid-col rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-400/40 dark:bg-amber-400/10 dark:text-amber-100 sm:px-5 lg:fi-grid-col-span" style="--col-span-lg: 1 / -1">
    <p class="font-semibold">Site health</p>
    <ul class="mt-1 space-y-1">
        @foreach ($checks as $check)
            <li>
                {{ $check['title'] }} {{ $check['body'] }}
                <a href="{{ $check['url'] }}" class="font-medium underline underline-offset-2">Site settings</a>.
            </li>
        @endforeach
    </ul>
</div>
