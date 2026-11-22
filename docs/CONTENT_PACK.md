# BORAK Content Pack — Phase 0 (2026-11-22)

What content is still needed, who supplies it, and by when. Nothing in
Phases 1–2 is "blocked on code" — it is blocked on this checklist. Review
weekly with HASAN. **No item here may be invented**: if an item is missing,
the page ships as a draft or honestly states "to be published", never with
guessed names, numbers or claims.

Status key: `Missing` = not supplied yet. `Unverified` = found somewhere
(old site, a directory, a news report) but not confirmed by the owner.
`Ready` = supplied and verified.

## Phase 1 sign-off (2026-11-22)

| Item | Status |
|---|---|
| Company Secretary sign-off for Investors + Governance copy (in writing) | **Pending — NOT obtained** |
| Board names, bios, photos, committee memberships | Missing (see table below) |
| Corporate Governance Statement, committee charters, Code of Conduct, policies | Missing |
| Audited financial statements FY2021–FY2024 (PDFs), annual reports | Missing |
| AGM / EGM notices, minutes, dividend history, shareholding pattern | Missing |
| IPO status wording (decision Q3) | Missing — nothing about the IPO is published from this plan |

Phase 1 code is complete, but **no Phase 1 content is published**: the
investor/governance pages render honest "to be published" states, and the
company sub-pages, legal pages and Sustainability page are CMS drafts.
Nothing may be published until the Company Secretary signs off the copy
in writing and Finance supplies verified documents.

## Brand & contact (blocks the header, footer and contact page)

| Item | Owner | Needed by | Status | Notes |
|---|---|---|---|---|
| Logo — SVG + PNG (light/dark) | Management / Brand | Before Phase 1 | Missing | Header currently renders a text wordmark; `public/favicon.ico` is a temporary brass "B" until the real mark arrives |
| Contact phone, email, postal address, office list | Management | Before Phase 1 | Unverified | A directory listing gives "Borak Mehnur, 51/B Kemal Ataturk Ave, Banani, Dhaka-1213; 88-02-9885116-23, 9894396; Sales@borakbd.com" — **do not publish until confirmed** |
| Social profiles (LinkedIn, Facebook, YouTube, Instagram) | Management | Before Phase 1 | Missing | `config/site.php` social is `[]` |
| WhatsApp number for the sticky CTA | Management / Sales | Before Phase 2 | Missing | Only if the company wants WhatsApp enquiries (decision Q8) |

## Company (Phase 1)

| Item | Owner | Needed by | Status | Notes |
|---|---|---|---|---|
| Chairperson message + photo | Management | Before Phase 1 | Missing | |
| Managing Director message + photo | Management | Before Phase 1 | Missing | |
| Mission and vision statements | Management | Before Phase 1 | Missing | Company profile seeds facts only; mission/vision are `null` |
| Company history / milestones / awards | Management | Before Phase 1 | Missing | Old About copy is drafted in the company profile seeder — verify it |
| Business units / group structure (Unique Group) | Management | Before Phase 1 | Missing | |
| Founder story | Management | Before Phase 1 | Missing | |

## Investors & Governance (Phase 1 — legally sensitive)

| Item | Owner | Needed by | Status | Notes |
|---|---|---|---|---|
| Board names, bios, photos, committee memberships | Company Secretary | Before Phase 1 | Missing | Must match the UHRL pattern (committees, attendance) |
| Corporate Governance Statement (latest) | Company Secretary | Before Phase 1 | Missing | |
| Committee charters (Audit, Nomination & Remuneration, Risk, CSR) | Company Secretary | Before Phase 1 | Missing | |
| Code of Conduct, policies (list in plan §6) | Company Secretary | Before Phase 1 | Missing | |
| Audited financial statements FY2021–FY2024 (PDFs) | Finance | Before Phase 1 | Missing — old links dead | Old site listed 4 statements; the download links were checked 2026-11-22 and return **404** (e.g. `BREL_2022-23.pdf`, `Borak-Real-Eastat- AR-22-23-2.pdf`). **Do not link the old URLs.** Obtain the PDFs from Finance |
| Annual reports (latest) | Finance / Company Secretary | Before Phase 1 | Missing | |
| AGM / EGM notices, minutes, dividend history, shareholding pattern | Company Secretary / Finance | Before Phase 1 | Missing | Publish only verified figures |
| IPO status wording | Company Secretary | Before Phase 1 | Missing — decision Q3 | Public reporting says BSEC rejected the IPO; the Company Secretary must verify the current status and supply approved wording. **Nothing about the IPO is published from this plan** |

## Projects (Phase 0 seed done, Phase 2 publish)

| Item | Owner | Needed by | Status | Notes |
|---|---|---|---|---|
| Verify all 28 seeded draft projects | Sales | Before Phase 2 | Missing | `OldSiteProjectSeeder` seeded them from `projects.html` — all drafts, none published. Priority: Borak Park Valley, Zahir Tower, Biz Centre, Unique Promenade |
| Real project names for "At Rampura", "Progoti Soroni", "Gulshan Main Avenue", "Hatirjheel" | Sales | Before Phase 2 | Missing | Old page lists locations, not project names |
| Category confirmations (incl. Westin Dhaka / Proposed Aloft as Hospitality) | Sales | Before Phase 2 | Missing | Name-only drafts are in "Other" until Sales confirms |
| Project photography (new, not the old JPGs) | Sales | Before Phase 2 | Missing | Old JPGs are reference only |
| Brochures (E-Brochure PDFs), floor plans | Sales | Before Phase 2 | Missing | |
| RAJUK approval refs for every project | Sales | Before Phase 2 | Missing | Only Park Valley and Biz Centre have refs from the old page |
| Price bands / "starting from" (decision Q7) | Sales / Management | Before Phase 2 | Missing | No prices are published until Q7 is answered |
| Construction progress data per project | Sales / Engineering | Before Phase 2 | Missing | Feeds the progress table in Phase 2 |

## Design & launch

| Item | Owner | Needed by | Status | Notes |
|---|---|---|---|---|
| Homepage hero direction (pick 1 of 3) | Management | Before Phase 1 | Missing | See `docs/HERO_DIRECTIONS.md` |
| Hosting / DNS / staging owner, cutover + rollback owner | IT (Unique Group) / HASAN | Before Phase 6 | Missing | Decision Q12 |
| Analytics choice (privacy-respecting?) | Management / IT | Before Phase 4 | Missing | Decision Q10 |
| Project category list confirmation (Q11) | Sales | Phase 0 done in part | Partial | Seeded: Residential, Commercial, Land, Condominium, Shopping / Retail, Hospitality, Mixed-use, Other. Sales to confirm the full list |
