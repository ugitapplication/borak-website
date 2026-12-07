{{-- The article partial owns its layout (full-bleed hero + section
     containers), so no .container wrapper here — one would box the hero.
     NOTE: with the article shell, Full width currently renders the same
     reading column as Default; a genuinely wider body needs a
     .page__content--wide variant, not this wrapper. --}}
@include('pages.partials.article', ['page' => $page])
