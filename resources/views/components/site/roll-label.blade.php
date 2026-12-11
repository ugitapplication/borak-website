{{--
    Text-roll label: the ERA signature hover (.roll in navigation.css).
    The label is written twice — the second copy is aria-hidden and
    rolls in from below on hover. Used by the footer text links, the
    same pattern the header nav and menu overlay write inline.
--}}
<span class="roll"><span class="roll__t">{{ $slot }}</span><span class="roll__t roll__t--2" aria-hidden="true">{{ $slot }}</span></span>
