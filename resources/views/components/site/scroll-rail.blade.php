{{--
    ERA-style scroll rail (Phase 1): fixed left edge, scroll progress
    00→100 with a fill track and a SCROLL label. Hidden at ≤1023px
    (navigation.css) and while the footer is in view, where it would
    overlap the footer logo; the footer carries its own Back to top
    button. It is a button so the action is keyboard reachable; the
    counter itself is decorative.
--}}
<button
    type="button"
    class="scroll-rail"
    data-scroll-rail
    aria-label="Back to top"
>
    <span class="scroll-rail__count" data-scroll-rail-count aria-hidden="true">00</span>
    <span class="scroll-rail__track" aria-hidden="true">
        <span class="scroll-rail__fill" data-scroll-rail-fill></span>
    </span>
    <span class="scroll-rail__label" data-scroll-rail-label aria-hidden="true">Scroll</span>
</button>
