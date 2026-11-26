# BORAK Redirect Map — Phase 0 draft (2026-11-22)

Every old URL with traffic or backlinks must 301 to its new equivalent
before cutover (Phase 6). This is the draft map; the old site must be fully
crawled before cutover and this file updated. A missing redirect is a launch
defect, not a nice-to-have.

Status key: `Active` = already seeded and live. `Draft` = seeded with
`is_active = false`; activate at cutover only. `Pending` = target does not
exist yet; do not redirect until it does.

## Old static site (`borakbd.com`)

| Old URL | New URL | Status | Notes |
|---|---|---|---|
| `/` | `/` | Active | Same address |
| `/projects.html` | `/projects` | Draft | Seeded by `RedirectSeeder` (inactive) |
| `/about.html` | `/about-us` | Draft | Seeded by `RedirectSeeder` (inactive) |
| `/investors-information.html` | `/investors` | Draft | Seeded by `RedirectSeeder` (inactive). The `/investors` hub is built in Phase 1 — do not activate before then |
| `/company` | `/about-us` | Active | Route-level 301 in `routes/web.php` (a real route beats redirect records). The company story lives on the About page now |
| `/company-profile` | `/about-us` | Active | Seeded by `RedirectSeeder` |
| `/company/message-chairperson` | `/about-us#message-chairperson` | Active | Seeded by `RedirectSeeder`. The message is a section of the About page |
| `/company/message-md` | `/about-us#message-md` | Active | Seeded by `RedirectSeeder`. The message is a section of the About page |
| `/land-owners` | `/landowners` | Pending | Target does not exist yet — the live page must keep serving until Phase 5 builds `/landowners` |

## Old project anchors

The old `projects.html` used per-project anchors/tabs (At A Glance /
Current Status / E-Brochure / Important Feature / Floor Plan / Book Now).
Map each old anchor to the new project detail page (`/projects/{slug}`)
in Phase 2, once project slugs are verified by Sales. Do not guess anchors:
crawl the old page and list them here before cutover.

## Before cutover (Phase 6 checklist)

- [ ] Crawl the full old site and add every `.html` URL to this map
- [ ] Activate the three draft redirects above
- [ ] Verify each redirect returns 301 (not 302, not 404) on staging
- [ ] Verify no redirect chains or loops (the `Redirect` model already
  guards against loops)
- [ ] Submit the new sitemap to Google Search Console + Bing Webmaster Tools
- [ ] Keep the old site as a read-only archive for 30 days, then retire it
