{{--
    ERA-style scroll rail (Phase 1): fixed left edge, scroll progress
    00→100 with a fill track and a SCROLL label. Hidden at ≤1023px
    (navigation.css). Near the footer the label flips to TO TOP and the
    rail becomes the back-to-top control (app.js). It is a button so the
    action is keyboard reachable; the counter itself is decorative.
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
