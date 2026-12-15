{{--
    One committee card, shared by the governance hub and the committees
    listing so the two pages can never drift apart. $headingLevel is 'h3'
    on the hub (under its 'Board committees' H2) and 'h2' on the listing
    (directly under the page H1); $revealDelay staggers the listing grid.
--}}
@php
    $headingLevel = $headingLevel ?? 'h3';
    $chair = $committee->publicChair();
    $chairRole = $chair !== null ? ($committee->chairRole() ?? $chair->position_title) : null;
    $otherMembers = $committee->publicMembers();
    $shownMembers = $otherMembers->take(4);
    $hiddenMembers = $otherMembers->count() - $shownMembers->count();
    $totalMembers = $otherMembers->count() + ($chair !== null ? 1 : 0);
@endphp
<article class="card card--padded card--interactive committee-card" data-reveal @if (isset($revealDelay)) style="--reveal-delay: {{ (int) $revealDelay }}ms" @endif>
    <div class="card__body">
        @if ($committee->showsTypeLabel())
            <p class="card__meta">{{ $committee->typeLabel() }}</p>
        @endif
        <{{ $headingLevel }} class="card__title"><a href="{{ route('governance.committees.show', ['slug' => $committee->slug]) }}">{{ $committee->name }}</a></{{ $headingLevel }}>
        @if (trim(strip_tags((string) $committee->charter)) !== '')
            <p class="card__text">{{ \Illuminate\Support\Str::limit(trim(strip_tags($committee->charter)), 160) }}</p>
        @endif

        @if ($chair !== null)
            <div class="committee-card__chair">
                @php $chairPhoto = $chair->photoUrl('thumb'); @endphp
                @if ($chairPhoto !== null)
                    <img
                        src="{{ $chairPhoto }}"
                        alt=""
                        width="48"
                        height="48"
                        loading="lazy"
                        decoding="async"
                    >
                @else
                    <span class="committee-card__monogram" aria-hidden="true">{{ $chair->initials() }}</span>
                @endif
                <div>
                    @if (filled($chairRole))
                        <p class="committee-card__role">{{ $chairRole }}</p>
                    @endif
                    <p class="committee-card__name">{{ $chair->displayName() }}</p>
                </div>
            </div>
        @endif

        <div class="committee-card__foot">
            <div class="committee-card__members">
                @if ($shownMembers->isNotEmpty())
                    <span class="committee-card__avatars">
                        @foreach ($shownMembers as $member)
                            @php $memberPhoto = $member->photoUrl('thumb'); @endphp
                            @if ($memberPhoto !== null)
                                <img
                                    src="{{ $memberPhoto }}"
                                    alt=""
                                    width="32"
                                    height="32"
                                    loading="lazy"
                                    decoding="async"
                                >
                            @else
                                <span class="committee-card__avatar-monogram" aria-hidden="true">{{ $member->initials() }}</span>
                            @endif
                        @endforeach
                        @if ($hiddenMembers > 0)
                            <span class="committee-card__more" aria-hidden="true">+{{ $hiddenMembers }}</span>
                        @endif
                    </span>
                @endif
                <p class="card__meta">{{ $totalMembers }} {{ $totalMembers === 1 ? 'member' : 'members' }}</p>
            </div>
            <a class="link-arrow" href="{{ route('governance.committees.show', ['slug' => $committee->slug]) }}">View committee</a>
        </div>
    </div>
</article>
