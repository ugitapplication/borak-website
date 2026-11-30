@php
    $photoUrl = $person->photoUrl('medium');
    $initials = $person->initials();
    // The role shown is the one the caller passes (the designation in
    // this team, or the committee role) — otherwise the person's own
    // position. No tag is ever derived here.
    $displayRole = $role ?? $person->position_title;
@endphp

@if ($person->slug !== null)
    <a class="person-card" href="{{ $person->publicUrl() }}">
@else
    <article class="person-card">
@endif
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
        <h3 class="person-card__name">{{ $person->displayName() }}</h3>
        <p class="person-card__role">{{ $displayRole }}</p>

        @if (filled($person->representing))
            <p class="text-sm text-muted">{{ $person->representing }}</p>
        @endif
    </div>
@if ($person->slug !== null)
    </a>
@else
    </article>
@endif
