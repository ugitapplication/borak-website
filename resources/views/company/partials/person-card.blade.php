@php
    $photoUrl = $person->photoUrl('medium');
    $initials = $person->initials();
    $tag = $person->governanceTag($chairTypes ?? null);

    // The tag is a governance signal, not a repeat of the role: when it
    // reads exactly as the position, the role line already says it.
    if ($tag !== null && strcasecmp($tag, (string) $person->position_title) === 0) {
        $tag = null;
    }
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
        <h3 class="person-card__name">{{ $person->name }}</h3>
        <p class="person-card__role">{{ $person->position_title }}</p>

        @if ($tag !== null)
            <p class="person-card__tag">{{ $tag }}</p>
        @endif
    </div>
@if ($person->slug !== null)
    </a>
@else
    </article>
@endif
