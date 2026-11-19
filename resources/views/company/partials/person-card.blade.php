@php
    $photoUrl = $person->photoUrl('medium');
    $initials = $person->initials();
@endphp

<article class="person-card">
    <div class="person-card__media">
        @if ($photoUrl !== null)
            <img
                src="{{ $photoUrl }}"
                alt="{{ $person->photoAltText() }}"
                width="{{ $person->photo->width }}"
                height="{{ $person->photo->height }}"
                loading="lazy"
                decoding="async"
            >
        @else
            <span class="person-card__monogram" aria-hidden="true">{{ $initials }}</span>
        @endif
    </div>

    <div class="person-card__body">
        <p class="person-card__group">{{ $person->leadership_type->shortLabel() }}</p>
        <h3 class="person-card__name">{{ $person->name }}</h3>
        <p class="person-card__role">{{ $person->position_title }}</p>

        @if (filled($person->bio))
            <p class="person-card__bio">{{ \Illuminate\Support\Str::limit($person->bio, 240) }}</p>
        @endif
    </div>
</article>
