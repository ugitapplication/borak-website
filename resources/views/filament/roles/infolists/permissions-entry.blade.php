@php
    /** @var \Spatie\Permission\Models\Role $record */
    $assigned = $record->permissions->pluck('name')->all();
@endphp

@if ($assigned === [])
    <span class="text-sm text-gray-500">No permissions assigned.</span>
@else
    <div class="space-y-4">
        @foreach (\App\Support\Permissions::groups() as $label => $options)
            @php $held = array_intersect(array_keys($options), $assigned); @endphp
            @if ($held !== [])
                <div>
                    <div class="text-sm font-medium">{{ $label }} ({{ count($held) }})</div>
                    <div class="mt-1 flex flex-wrap gap-1">
                        @foreach ($held as $permission)
                            <x-filament::badge color="primary">{{ $options[$permission] }}</x-filament::badge>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </div>
@endif
