# Core Web Vitals — measurement procedure & results (Phase 4)

**Status: NOT RUN.** This file records the procedure and the budget so the
measurement can be run on a machine where the app actually boots (PHP 8.4+)
with a real device profile. Nothing in this file is a measured result yet.

## Budget (plan §10, mobile, mid-range Android profile)

| Metric | Budget |
|---|---|
| LCP (Largest Contentful Paint) | ≤ 2.5 s |
| CLS (Cumulative Layout Shift) | ≤ 0.1 |
| INP (Interaction to Next Paint) | ≤ 200 ms |

## Pages to measure (4)

1. Homepage (`/`)
2. Project listing (`/projects`)
3. One project detail (`/projects/<published-slug>`, e.g. a published project with cover + gallery)
4. Investors hub (`/investors`)

## Procedure

1. Check out branch `feature/borak-phase4-seo-performance` on a machine
   with PHP 8.4+ and run `npm run build` first (the Vite build has not
   been run in this environment — no `node_modules` here — and must pass
   before measuring).
2. Serve the app with production-like settings (`APP_ENV=production`,
   `APP_DEBUG=false`) and seeded/published content on all four pages.
3. Measure with Lighthouse (Chrome DevTools, **mobile** emulation) or
   PageSpeed Insights on each URL, using a mid-range Android device
   profile (e.g. Moto G Power / Moto G4 throttling preset — 4G, 4× CPU
   slowdown), **not** desktop-only. Record one run per page after a warm
   cache, plus a cold-cache run for the homepage.
4. Also record field data if available (Chrome UX Report / Search Console)
   after launch; lab numbers are the launch gate, field data is the
   follow-up.
5. If a page misses budget, record a written, management-approved
   exception for that page with a fix date (plan §8 Phase 4 acceptance
   criterion 2) — do not silently ship over budget.

## What Phase 4 already did for these numbers (code, unmeasured)

- Responsive images everywhere public images render (`x-ui.image`):
  WebP/AVIF variants, `srcset`/`sizes`, `width`/`height` on every image
  (CLS), lazy loading except the hero / project cover (LCP), LQIP blur
  placeholder.
- Font preloads for the three critical-path weights only (Instrument
  Sans 400/600, Instrument Serif 400), self-hosted woff2,
  `font-display: swap`.
- Render caching per page revision (bust on publish) + HTTP cache
  headers (`public, max-age=300, stale-while-revalidate=60`).
- No render-blocking third-party scripts on the critical path; every
  public page renders meaningful HTML without JavaScript.

## Results (fill in after measuring)

| Page | Device profile | LCP | CLS | INP | Pass / fail | Date | Measured by |
|---|---|---|---|---|---|---|---|
| Homepage (`/`) | Mid-range Android |  |  |  |  |  |  |
| Project listing (`/projects`) | Mid-range Android |  |  |  |  |  |  |
| Project detail | Mid-range Android |  |  |  |  |  |  |
| Investors hub (`/investors`) | Mid-range Android |  |  |  |  |  |  |

## Exceptions (if any)

| Page | Metric over budget | Exception approved by | Fix date |
|---|---|---|---|
|  |  |  |  |
