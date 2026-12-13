<div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-400/40 dark:bg-amber-400/10 dark:text-amber-100">
    <p class="font-semibold">{{ $attentionCount }} {{ $attentionCount === 1 ? 'document needs' : 'documents need' }} attention</p>
    <p class="mt-1">These rows have no fiscal year or no file attached, so they land in “Undated” on the public page or cannot be downloaded.
        <a href="{{ $attentionUrl }}" class="font-medium underline underline-offset-2">Review them</a>.
    </p>
</div>
