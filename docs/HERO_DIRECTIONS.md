# Homepage Hero Directions — for management review (Phase 0, 2026-11-22)

Three directions, one decision. **Do not build all three in code** — pick
one in the management demo, then Phase 1/2 builds only that one. All three
use the confirmed design tokens: Instrument Sans / Instrument Serif,
brass `#9a6b2f`, warm Stone neutrals (`config/design-system.php`,
`resources/css/design-system/tokens.css`).

## Direction A — Static image hero (safe, editorial)

- Full-width photograph of a flagship project (Borak Park Valley), dark
  editorial overlay, serif headline, one primary CTA ("Explore projects").
- Pros: fastest to load, simplest to make perfect, photography-first.
- Cons: least interactive; no search above the fold.
- Best if: new photography is ready and management wants a calm,
  premium first impression.

## Direction B — Video hero (cinematic)

- Short, muted, looping project video with a poster frame, reduced-motion
  fallback to a still image, serif headline, one CTA.
- Pros: most impressive in a demo room; matches the global bar (Emaar /
  DAMAC use video heroes).
- Cons: heaviest (LCP risk), needs a produced video, needs a poster and a
  reduced-motion path.
- Best if: a showreel exists or can be produced before launch.

## Direction C — Search-first hero (conversion-led) ⭐ Recommended

- Compact hero with a property search bar in the foreground — type
  (Residential / Commercial / Land), location, size, status — plus a
  short headline and trust stats (years, projects, units — verified
  numbers only).
- Pros: one click to start (the world-class trait in plan §3.6), works
  on mobile, directly serves the project's conversion goal.
- Cons: needs the Phase 2 project filters to be real, not decorative;
  visually quieter than video.
- Best if: the site's job is to convert visitors into enquiries.

## Recommendation

**Direction C (search-first)** — it is the only direction that makes the
homepage do the site's main job on first sight, and it is the fastest of
the three on mobile. Direction A is the fallback if the search bar cannot
be real in Phase 2 (it must never be a fake search).

## Decision

- [ ] Management picks: A / B / C — date: ______ — picked by: ______
- [ ] Trust stats to show (verified numbers only): years ______, projects
  ______, units delivered ______
- [ ] Hero photography/video source: ____________________
