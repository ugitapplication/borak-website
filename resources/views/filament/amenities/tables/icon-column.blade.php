@php
    /** @var \App\Models\Amenity $record */
    $customIcon = $record->customIconMedia;
    $icon = \App\Support\Amenities\AmenityIcon::fromStored($record->icon);
@endphp

@if ($customIcon && $customIcon->isPublic() && $customIcon->isImage())
    <img src="{{ app(\App\Support\Media\MediaUrlResolver::class)->url($customIcon, 'thumb') }}" alt="" class="h-5 w-5 rounded object-cover">
@elseif ($icon)
    <span class="inline-flex items-center gap-2">
        <svg class="h-5 w-5 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon->svgBody() !!}</svg>
        {{ $icon->label() }}
    </span>
@else
    —
@endif
