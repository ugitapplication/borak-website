@php
    $photoUrl = $person->photoUrl('medium');
    $initials = $person->initials();
    // The role shown is the one the caller passes (the designation in
    // this team, or the committee role) — otherwise the person's own
    // position. No tag is ever derived here.
    $displayRole = $role ?? $person->position_title;
    // Stagger delay in ms, set by the parent grid (About paragraph
    // pattern: index capped at 5, 120ms apart).
    $delay = (int) ($delay ?? 0);
@endphp

@if ($person->slug !== null)
    <a class="person-card" href="{{ $person->publicUrl() }}" data-reveal style="--reveal-delay: {{ $delay }}ms">
@else
    <article class="person-card" data-reveal style="--reveal-delay: {{ $delay }}ms">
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
        <h3 class="person-card__name"><span class="roll"><span class="roll__t">{{ $person->displayName() }}</span><span class="roll__t roll__t--2" aria-hidden="true">{{ $person->displayName() }}</span></span></h3>
        <p class="person-card__role">{{ $displayRole }}</p>

        @if (filled($person->representing))
            <p class="person-card__representing">{{ $person->representing }}</p>
        @endif
    </div>
@if ($person->slug !== null)
    </a>
@else
    </article>
@endif
