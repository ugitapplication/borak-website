<x-filament-panels::page>
    @php
        $status = $this->reviewStatus();
        $revisions = $this->historyRevisions();
        $log = $this->historyLog();
        $selected = $this->selectedRevision();
        $comparison = $this->comparison();
        $comparedFields = $this->comparedFields();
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
            @if(empty($log))
                <p class="text-sm text-gray-500">No revisions recorded yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-left">
                                <th class="py-2 pr-3">#</th>
                                <th class="py-2 pr-3">What happened</th>
                                <th class="py-2 pr-3">When</th>
                                <th class="py-2 pr-3">By</th>
                                <th class="py-2 pr-3">Review</th>
                                <th class="py-2 pr-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($log as $row)
                                <tr class="border-b align-top" wire:key="rev-{{ $row['revision']->id }}">
                                    <td class="py-2 pr-3 font-medium">#{{ $row['revision']->revision_number }}</td>
                                    <td class="py-2 pr-3">
                                        <div class="font-medium">{{ $row['verb'] }}</div>
                                        @if($row['change'])
                                            <div class="text-xs text-gray-500">{{ $row['change'] }}</div>
                                        @endif
                                    </td>
                                    <td class="py-2 pr-3 whitespace-nowrap">{{ $row['when'] }}</td>
                                    <td class="py-2 pr-3">{{ $row['actor'] }}</td>
                                    <td class="py-2 pr-3">{{ $row['review'] ?? '—' }}</td>
                                    <td class="py-2 pr-3 whitespace-nowrap">
                                        <button type="button" class="text-primary-600 underline" wire:click="viewRevision({{ $row['revision']->id }})">Detail</button>
                                        @if($canUpdate)
                                            <button type="button" class="ml-2 rounded-lg border border-gray-300 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700" wire:click="restoreRevision({{ $row['revision']->id }})" wire:confirm="{{ $this->restoreConfirmation($row['revision']) }}">Restore</button>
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
                    <div><span class="font-medium">Revision:</span> #{{ $selected->revision_number }} ({{ $this->formatWhen($selected->created_at) }})</div>
                    <div><span class="font-medium">By:</span> {{ $this->actorLabel($selected->author) }}</div>
                    <div><span class="font-medium">What happened:</span> {{ $this->revisionVerb($selected) }}</div>
                    @php $selectedChange = $this->revisionChange($selected); @endphp
                    @if($selectedChange)
                        <div><span class="font-medium">Change:</span> {{ $selectedChange }}</div>
                    @endif
                    <div><span class="font-medium">Fingerprint:</span> <code class="text-xs">{{ $selected->fingerprint }}</code></div>
                    <details class="mt-2">
                        <summary class="cursor-pointer font-medium">Snapshot data</summary>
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
                                <option value="{{ $revision->id }}">#{{ $revision->revision_number }} — {{ $this->formatWhen($revision->created_at) }} — {{ $this->revisionVerb($revision) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm font-medium">To</label>
                        <select wire:model.live="compareTo" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                            @foreach($revisions as $revision)
                                <option value="{{ $revision->id }}">#{{ $revision->revision_number }} — {{ $this->formatWhen($revision->created_at) }} — {{ $this->revisionVerb($revision) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if($comparison)
                    @php $blocks = $comparison['blocks'] ?? []; @endphp
                    <div class="mt-4 space-y-4 text-sm">
                        <div class="font-medium">Comparing #{{ $comparison['from']['revision_number'] }} → #{{ $comparison['to']['revision_number'] }}</div>

                        @if(empty($comparedFields) && empty($blocks['added']) && empty($blocks['removed']) && empty($blocks['modified']) && empty($blocks['reordered']) && !($blocks['order_changed'] ?? false))
                            <p class="text-gray-500">Nothing changed between these revisions.</p>
                        @else
                            <div>
                                <h4 class="font-medium">Changed fields</h4>
                                @if(empty($comparedFields))
                                    <p class="text-gray-500">No field-level changes.</p>
                                @else
                                    <div class="mt-2 space-y-3">
                                        @foreach($comparedFields as $field)
                                            <div class="rounded border p-3 dark:border-gray-700">
                                                <div class="font-medium">{{ $field['label'] }}</div>
                                                <div class="mt-1 grid gap-2 sm:grid-cols-2">
                                                    <div>
                                                        <div class="text-xs uppercase text-gray-500">From</div>
                                                        <p class="whitespace-pre-wrap text-sm">@forelse($field['from'] as $segment)@if($segment['changed'])<span class="rounded bg-amber-200 px-0.5 dark:bg-amber-900">{{ $segment['text'] }}</span>@else{{ $segment['text'] }}@endif @empty—@endforelse</p>
                                                    </div>
                                                    <div>
                                                        <div class="text-xs uppercase text-gray-500">To</div>
                                                        <p class="whitespace-pre-wrap text-sm">@forelse($field['to'] as $segment)@if($segment['changed'])<span class="rounded bg-amber-200 px-0.5 dark:bg-amber-900">{{ $segment['text'] }}</span>@else{{ $segment['text'] }}@endif @empty—@endforelse</p>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                @if($comparison['unchanged_fields'] > 0)
                                    <p class="mt-2 text-xs text-gray-500">Nothing else changed.</p>
                                @endif
                            </div>

                            <div>
                                <h4 class="font-medium">Block changes</h4>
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
                        @endif
                    </div>
                @endif
            @endif
        </x-filament::section>

        <x-filament::section heading="Review history">
            @if($events->isEmpty())
                <p class="text-sm text-gray-500">No review events yet.</p>
            @else
                <ul class="space-y-1 text-sm">
                    @foreach($events as $event)
                        <li>{{ $this->actorLabel($event->reviewer) }} {{ $this->reviewVerb($event) }} revision #{{ $event->revision?->revision_number ?? '—' }} · {{ $this->formatWhen($event->created_at) }}@if($event->comments) — {{ $event->comments }}@endif</li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
