<x-filament-panels::page>
    @php
        $status = $this->reviewStatus();
        $revisions = $this->historyRevisions();
        $selected = $this->selectedRevision();
        $comparison = $this->comparison();
        $events = $this->reviewEvents();
        $approved = $this->approvedRevisionNumber();
        $canUpdate = auth()->user()?->can('update', $this->getRecord());
    @endphp

    <div class="space-y-6">
        <x-filament::section heading="Current review status">
            <div class="grid gap-2 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div><span class="font-medium">Status:</span> {{ $status['label'] ?? '—' }}</div>
                <div><span class="font-medium">Current content:</span> {{ ($status['current'] ?? false) ? 'Matches decision context' : 'Changed since latest decision' }}</div>
                <div><span class="font-medium">Latest submitted revision:</span> {{ $status['submitted_revision'] ? '#'.$status['submitted_revision'] : '—' }}</div>
                <div><span class="font-medium">Latest approved revision:</span> {{ $approved ? '#'.$approved : '—' }}</div>
            </div>
            @if($approved && ! ($status['current'] ?? false))
                <p class="mt-2 text-sm text-warning-600">Approval applies only to the exact approved revision. Any later change requires a new review before publishing or scheduling.</p>
            @endif
        </x-filament::section>

        <x-filament::section heading="Revision history">
            @if($revisions->isEmpty())
                <p class="text-sm text-gray-500">No revisions recorded yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-left">
                                <th class="py-2 pr-3">#</th>
                                <th class="py-2 pr-3">When</th>
                                <th class="py-2 pr-3">Author</th>
                                <th class="py-2 pr-3">Summary</th>
                                <th class="py-2 pr-3">Origin</th>
                                <th class="py-2 pr-3">Latest review on revision</th>
                                <th class="py-2 pr-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($revisions as $revision)
                                <tr class="border-b align-top" wire:key="rev-{{ $revision->id }}">
                                    <td class="py-2 pr-3 font-medium">#{{ $revision->revision_number }}</td>
                                    <td class="py-2 pr-3 whitespace-nowrap">{{ $revision->created_at?->format('Y-m-d H:i') }}</td>
                                    <td class="py-2 pr-3">{{ $revision->author?->name ?? 'System' }}</td>
                                    <td class="py-2 pr-3">{{ $revision->summary ?? '—' }}</td>
                                    <td class="py-2 pr-3">{{ str($revision->origin)->replace('_', ' ')->title() }}</td>
                                    <td class="py-2 pr-3">{{ $this->latestReviewStatusFor($revision) ?? '—' }}</td>
                                    <td class="py-2 pr-3 space-x-2 whitespace-nowrap">
                                        <button type="button" class="text-primary-600 underline" wire:click="viewRevision({{ $revision->id }})">Detail</button>
                                        @if($canUpdate)
                                            <button type="button" class="text-danger-600 underline" wire:click="restoreRevision({{ $revision->id }})" wire:confirm="Restore revision #{{ $revision->revision_number }}? This will replace current content, media and structured relations with this snapshot and create a new revision. Publication state will not change.">Restore</button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>

        <x-filament::section heading="Revision detail">
            @if(! $selected)
                <p class="text-sm text-gray-500">Select a revision to view its snapshot.</p>
            @else
                <div class="space-y-2 text-sm">
                    <div><span class="font-medium">Revision:</span> #{{ $selected->revision_number }} ({{ $selected->created_at?->format('Y-m-d H:i') }})</div>
                    <div><span class="font-medium">Author:</span> {{ $selected->author?->name ?? 'System' }}</div>
                    <div><span class="font-medium">Summary:</span> {{ $selected->summary ?? '—' }}</div>
                    <div><span class="font-medium">Origin:</span> {{ $selected->origin }}</div>
                    <div><span class="font-medium">Fingerprint:</span> <code class="text-xs">{{ $selected->fingerprint }}</code></div>
                    <details class="mt-2">
                        <summary class="cursor-pointer font-medium">Snapshot data</summary>
                        <p class="mt-2 text-xs text-gray-500">The complete stored snapshot for this revision, shown as JSON — every field and value exactly as recorded.</p>
                        <pre class="mt-2 max-h-96 overflow-auto rounded bg-gray-50 p-3 text-xs dark:bg-gray-900">{{ json_encode($selected->snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                    </details>
                </div>
            @endif
        </x-filament::section>

        <x-filament::section heading="Compare revisions">
            @if($revisions->count() < 2)
                <p class="text-sm text-gray-500">At least two revisions are required to compare.</p>
            @else
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="text-sm font-medium">From</label>
                        <select wire:model.live="compareFrom" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                            @foreach($revisions as $revision)
                                <option value="{{ $revision->id }}">#{{ $revision->revision_number }} — {{ $revision->created_at?->format('Y-m-d H:i') }} — {{ $revision->summary ?? $revision->origin }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm font-medium">To</label>
                        <select wire:model.live="compareTo" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                            @foreach($revisions as $revision)
                                <option value="{{ $revision->id }}">#{{ $revision->revision_number }} — {{ $revision->created_at?->format('Y-m-d H:i') }} — {{ $revision->summary ?? $revision->origin }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if($comparison)
                    <div class="mt-4 space-y-4 text-sm">
                        <div class="font-medium">Comparing #{{ $comparison['from']['revision_number'] }} → #{{ $comparison['to']['revision_number'] }}</div>

                        <div>
                            <h4 class="font-medium">Changed fields</h4>
                            @if(empty($comparison['fields']))
                                <p class="text-gray-500">No field-level changes.</p>
                            @else
                                <div class="mt-2 space-y-3">
                                    @php
                                        // Rich-text values (bio, message, page content, …) are stored as HTML.
                                        // The compare shows them as plain readable text instead of raw markup;
                                        // every other value keeps its existing var_export/JSON rendering.
                                        // Returns null for non-HTML values.
                                        $historyPlainText = function (mixed $value): ?string {
                                            if (! is_string($value) || $value === strip_tags($value)) {
                                                return null;
                                            }

                                            $text = (string) preg_replace('/<\s*(br|p|div|li|h[1-6]|tr)[^>]*>/i', "\n", $value);
                                            $text = (string) preg_replace('/<\/\s*(p|div|li|h[1-6]|tr|ul|ol|table)[^>]*>/i', "\n", $text);
                                            $text = html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');
                                            $text = trim((string) preg_replace('/[ \t]+/', ' ', $text));
                                            $text = trim((string) preg_replace("/\n{3,}/", "\n\n", $text));

                                            return $text === '' ? '—' : $text;
                                        };
                                    @endphp
                                    @foreach($comparison['fields'] as $field)
                                        @php
                                            $historyFromText = $historyPlainText($field['from']);
                                            $historyToText = $historyPlainText($field['to']);
                                        @endphp
                                        <div class="rounded border p-3 dark:border-gray-700">
                                            <div class="font-medium">{{ $field['label'] }}</div>
                                            <div class="mt-1 grid gap-2 sm:grid-cols-2">
                                                <div>
                                                    <div class="text-xs uppercase text-gray-500">From</div>
                                                    @if($historyFromText !== null)
                                                        <div class="whitespace-pre-wrap text-xs">{{ $historyFromText }}</div>
                                                    @else
                                                        <pre class="whitespace-pre-wrap text-xs">{{ is_scalar($field['from']) || $field['from'] === null ? var_export($field['from'], true) : json_encode($field['from'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                                    @endif
                                                </div>
                                                <div>
                                                    <div class="text-xs uppercase text-gray-500">To</div>
                                                    @if($historyToText !== null)
                                                        <div class="whitespace-pre-wrap text-xs">{{ $historyToText }}</div>
                                                    @else
                                                        <pre class="whitespace-pre-wrap text-xs">{{ is_scalar($field['to']) || $field['to'] === null ? var_export($field['to'], true) : json_encode($field['to'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            <p class="mt-2 text-xs text-gray-500">{{ $comparison['unchanged_fields'] }} field(s) unchanged.</p>
                        </div>

                        <div>
                            <h4 class="font-medium">Block changes</h4>
                            @php $blocks = $comparison['blocks'] ?? []; @endphp
                            @if(empty($blocks['added']) && empty($blocks['removed']) && empty($blocks['modified']) && empty($blocks['reordered']) && !($blocks['order_changed'] ?? false))
                                <p class="text-gray-500">No block changes.</p>
                            @else
                                @if(!empty($blocks['added']))
                                    <div class="mt-2"><span class="font-medium text-success-700">Added:</span>
                                        <ul class="list-disc pl-5">@foreach($blocks['added'] as $b)<li>{{ $b['block_type'] ?? 'block' }} {{ $b['label'] ? '— '.$b['label'] : '' }} {{ ($b['is_enabled'] ?? true) ? '' : '(disabled)' }}</li>@endforeach</ul>
                                    </div>
                                @endif
                                @if(!empty($blocks['removed']))
                                    <div class="mt-2"><span class="font-medium text-danger-700">Removed:</span>
                                        <ul class="list-disc pl-5">@foreach($blocks['removed'] as $b)<li>{{ $b['block_type'] ?? 'block' }} {{ $b['label'] ? '— '.$b['label'] : '' }}</li>@endforeach</ul>
                                    </div>
                                @endif
                                @if(!empty($blocks['modified']))
                                    <div class="mt-2"><span class="font-medium text-warning-700">Modified:</span>
                                        <ul class="list-disc pl-5">@foreach($blocks['modified'] as $m)<li>{{ $m['after']['block_type'] ?? 'block' }} {{ $m['after']['label'] ? '— '.$m['after']['label'] : '' }}</li>@endforeach</ul>
                                    </div>
                                @endif
                                @if(!empty($blocks['reordered']))
                                    <div class="mt-2"><span class="font-medium">Reordered:</span>
                                        <ul class="list-disc pl-5">@foreach($blocks['reordered'] as $r)<li>{{ $r['block_type'] ?? 'block' }} {{ $r['label'] ? '— '.$r['label'] : '' }}: position {{ $r['from_position'] }} → {{ $r['to_position'] }}</li>@endforeach</ul>
                                    </div>
                                @elseif(($blocks['order_changed'] ?? false))
                                    <div class="mt-2"><span class="font-medium">Block order changed.</span></div>
                                @endif
                            @endif
                        </div>
                    </div>
                @endif
            @endif
        </x-filament::section>

        <x-filament::section heading="Review history">
            @if($events->isEmpty())
                <p class="text-sm text-gray-500">No review events yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-left">
                                <th class="py-2 pr-3">When</th>
                                <th class="py-2 pr-3">Decision</th>
                                <th class="py-2 pr-3">Revision</th>
                                <th class="py-2 pr-3">Reviewer</th>
                                <th class="py-2 pr-3">Comments</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($events as $event)
                                <tr class="border-b align-top">
                                    <td class="py-2 pr-3 whitespace-nowrap">{{ $event->created_at?->format('Y-m-d H:i') }}</td>
                                    <td class="py-2 pr-3">{{ $event->decision?->label() }}</td>
                                    <td class="py-2 pr-3">#{{ $event->revision?->revision_number ?? '—' }}</td>
                                    <td class="py-2 pr-3">{{ $event->reviewer?->name ?? '—' }}</td>
                                    <td class="py-2 pr-3">{{ $event->comments ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
