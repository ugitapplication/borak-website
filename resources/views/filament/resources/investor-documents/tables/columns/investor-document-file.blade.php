@if ($record->file === null)
    <span class="text-xs font-medium text-amber-600 dark:text-amber-400">— No file</span>
@else
    <div class="min-w-0">
        <a
            href="{{ $record->adminDownloadUrl() }}"
            target="_blank"
            rel="noopener"
            title="{{ $record->file->original_name }}"
            class="block max-w-44 truncate text-sm font-medium text-gray-950 hover:underline dark:text-white"
        >
            {{ $record->file->original_name ?: $record->file->title }}
        </a>
        <span class="block text-xs text-gray-500 dark:text-gray-400">
            {{ strtoupper((string) $record->file->extension) }} · {{ $record->file->formattedSize() }} · {{ $record->file->created_at->format('d M Y') }}
        </span>
    </div>
@endif
