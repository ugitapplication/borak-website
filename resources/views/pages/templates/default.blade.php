{{-- The article partial owns its layout (full-bleed hero + section
     containers), so no .container wrapper here — one would box the hero. --}}
@include('pages.partials.article', ['page' => $page])
