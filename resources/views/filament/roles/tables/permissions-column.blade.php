@php
    /** @var \Spatie\Permission\Models\Role $record */
    $permissions = $record->permissions->pluck('name')->sort()->values();
    $shown = $permissions->take(3);
    $hidden = $permissions->skip(3);
@endphp

@if ($permissions->isEmpty())
    <span class="text-sm text-gray-500">No permissions</span>
@else
    <div x-data="{ expanded: false }" class="max-w-md">
        <div class="flex flex-wrap gap-1">
            @foreach ($shown as $permission)
                <x-filament::badge color="primary">{{ $permission }}</x-filament::badge>
            @endforeach
            <template x-if="expanded">
                <span class="contents">
                    @foreach ($hidden as $permission)
                        <x-filament::badge color="primary">{{ $permission }}</x-filament::badge>
                    @endforeach
                </span>
            </template>
        </div>
        @if ($hidden->isNotEmpty())
            <button type="button" @click.prevent.stop="expanded = ! expanded" class="mt-1 text-xs font-medium text-primary-600 hover:underline">
                <span x-show="! expanded">Show all {{ $permissions->count() }} permissions</span>
                <span x-show="expanded" x-cloak>Show less</span>
            </button>
        @endif
    </div>
@endif
