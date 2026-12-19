@php
    /** @var \App\Models\Enquiry $record */
    // Read fresh, not from the page's already-loaded record: the reply
    // action runs after the page mounted, so a cached relation would
    // still show the conversation as it was before the reply.
    $replies = $record->replies()->with('sender')->get();
@endphp

<div class="space-y-4">
    <div class="rounded-lg border border-gray-200 p-4 dark:border-white/10">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <span class="text-sm font-medium">{{ $record->name }}</span>
            <span class="text-xs text-gray-500">Received {{ $record->created_at->format('d M Y, h:i A') }}</span>
        </div>
        <p class="mt-2 text-sm whitespace-pre-line">{{ $record->message }}</p>
    </div>

    @foreach ($replies as $reply)
        <div class="rounded-lg border border-gray-200 p-4 dark:border-white/10">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <span class="text-sm font-medium">{{ $reply->sender?->name ?? 'Borak team' }}</span>
                @if ($reply->sent_at !== null)
                    <span class="text-xs text-gray-500">Sent {{ $reply->sent_at->format('d M Y, h:i A') }}</span>
                @else
                    <span class="text-xs font-medium text-danger-600 dark:text-danger-400">Could not be sent</span>
                @endif
            </div>
            <p class="mt-1 text-sm font-medium">{{ $reply->subject }}</p>
            <p class="mt-2 text-sm whitespace-pre-line">{{ $reply->body }}</p>
            @if ($reply->email_error !== null)
                <p class="mt-2 text-xs text-danger-600 dark:text-danger-400">{{ $reply->email_error }}</p>
            @endif
        </div>
    @endforeach

    @if ($replies->isEmpty())
        <p class="text-sm text-gray-500">No replies yet — use the Reply button above.</p>
    @endif
</div>
