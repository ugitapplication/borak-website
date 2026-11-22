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

## Phase 4 — SEO content gaps (2026-11-22, NOT invented)

Phase 4 code enforces what the CMS provides, but the copy itself still
has to come from an editor. Until these are filled, affected pages fall
back honestly to the site tagline for their meta description — the code
never invents a description.

| Item | Owner | Status | Notes |
|---|---|---|---|
| Meta description (≤160 chars) for every published CMS page | Content editor | Missing | Fill `meta_description` on each page in admin; the form now warns that an empty field is not unique to the page |
| Meta description (≤160 chars) for every published project | Sales / Content editor | Missing | Fill `seo_description` on each project in admin; 0 of 28 seeded projects are published, so this is done at publish time per project |
| OG image for pages without a hero | Content editor | Missing | Set `og_image_id` on the page, or give the page a hero block with a background image — the SEO service then uses it automatically |
| AGM meeting date (for Event JSON-LD) | Company Secretary | Missing | `InvestorDocument` has no meeting-date field (only year / period label / published_at, and published_at is the publication date). No Event schema is emitted until a verified meeting date exists — do not use the publication date as the meeting date |
| Alt text for every published image | Content editor | Missing | The Media form now requires alt text for new image uploads; existing images need alt text added in admin (title is used as an honest fallback where alt is missing) |
| Analytics choice (decision Q10) | Management / IT | Missing | No analytics until decided; Core Web Vitals must be measured first — see `docs/CORE_WEB_VITALS.md` |
| WhatsApp number for the sticky CTA | Management / Sales | Missing | Sticky mobile CTA ships as Call + Enquire only (decision Q8 unanswered); no WhatsApp action until a number is supplied |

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
| Verify all 28 seeded draft projects | Sales | Before Phase 2 | Missing | `OldSiteProjectSeeder` seeded them from `projects.html` — all drafts, none published. Priority: Borak Park Valley, Zahir Tower, Biz Centre, Unique Promenade. Per-project status is in "Phase 2 project verification" below |
| Enquiry inbox + sales notification email | Sales | Phase 2 | Ready (code) / Missing (address) | Phase 2 ships the inbox and the notifier, but no enquiry email is sent until Sales configures the sales address in Settings (SiteSetting `primary_email`). Until then every enquiry is still stored in the Filament inbox, which is the source of truth |
| Real project names for "At Rampura", "Progoti Soroni", "Gulshan Main Avenue", "Hatirjheel" | Sales | Before Phase 2 | Missing | Old page lists locations, not project names |
| Category confirmations (incl. Westin Dhaka / Proposed Aloft as Hospitality) | Sales | Before Phase 2 | Missing | Name-only drafts are in "Other" until Sales confirms |
| Project photography (new, not the old JPGs) | Sales | Before Phase 2 | Missing | Old JPGs are reference only |
| Brochures (E-Brochure PDFs), floor plans | Sales | Before Phase 2 | Missing | |
| RAJUK approval refs for every project | Sales | Before Phase 2 | Missing | Only Park Valley and Biz Centre have refs from the old page |
| Price bands / "starting from" (decision Q7) | Sales / Management | Before Phase 2 | Missing | No prices are published until Q7 is answered |
| Construction progress data per project | Sales / Engineering | Before Phase 2 | Missing | Feeds the progress table in Phase 2 |

## Phase 2 project verification (2026-11-22)

Phase 2 code is complete, but **0 of the 28 seeded projects are published**.
A project may only be published (in the admin panel, by a reviewer) once
Sales has verified every item in the "Still to verify" column for it.
A project with only a name is never published; empty fields stay empty —
never guessed. Prices are not shown anywhere until decision Q7 is answered
(see the Projects table above).

Publication checklist (applies to every project): cover image (new
photography, not the old JPGs), At A Glance fields (type, status, total
units, unit size, floors, basement, road size, land size, land area in
katha, RAJUK ref), at least one gallery image, verified status
(Upcoming / Ongoing / Completed), brochure and floor plans where they
exist, construction-progress work items where the project is ongoing.

| Project | Seeded data (unverified, from the old site) | Still to verify before publish |
|---|---|---|
| Borak Park Valley | 16 katha, 24 units, 15 floors, 1 basement, 48 parking, architect DOORS, RAJUK 1262/4/46 (17-01-2012), unit sizes 3190 & 6380 sft in source note | Status (seeded Upcoming — confirm), cover + gallery photography, "Unit size" / "Road size" specification items, coordinates, brochure / floor plans |
| Borak Zahir Tower | 19.03 katha, 24 floors (4B+20), 84 parking, architect Nusrat Jahan, 3949–8856 sft per floor | Status (seeded Upcoming — old page is silent; confirm whether ongoing or completed), RAJUK ref, cover + gallery photography, specification items, coordinates, brochure / floor plans |
| Borak Biz Centre | GF+12, architect Ajmal Ahmed, RAJUK 5437 TIP, 3749 sft per floor (approx.) | Land area and address (not stated on the old page — obtain from Sales), status (seeded Upcoming — confirm), cover + gallery photography, specification items, coordinates, brochure / floor plans |
| Unique Promenade | Address "UN Road, Baridhara"; old page says "Completed and handed over" | Everything else: units, land size, floors, RAJUK ref, cover + gallery photography, specification items, coordinates, brochure / floor plans |
| Borak Minerva | Address "Road 59, North Gulshan"; "upcoming lakeside luxurious residential" | All specs, land size, floors, RAJUK ref, status, cover + gallery photography |
| At Rampura | Location only | Real project name, and every other field |
| Progoti Soroni | Location only | Real project name, and every other field |
| Gulshan Main Avenue | Location only | Real project name, and every other field |
| Hatirjheel | Location only | Real project name, and every other field |
| Unique Castle | Name only | Address, status, all specs, photography |
| Borak Mehnur | Name only | Address, status, all specs, photography |
| Borak Lavendar | Name only | Address, status, all specs, photography |
| Unique Heights | Name only | Address, status, all specs, photography |
| Acropolis | Name only | Address, status, all specs, photography |
| The Westin Dhaka | Name only | Address, status, all specs, photography; confirm category (Hospitality) |
| Banani DCC Unique Complex | Name only | Address, status, all specs, photography |
| Unique Trade Center | Name only | Address, status, all specs, photography |
| South Park | Name only | Address, status, all specs, photography |
| Unique Oval | Name only | Address, status, all specs, photography |
| Unique Corner | Name only | Address, status, all specs, photography |
| Unique Garden | Name only | Address, status, all specs, photography |
| Unique Lake Side | Name only | Address, status, all specs, photography |
| Unique Lake View | Name only | Address, status, all specs, photography |
| Unique Loft | Name only | Address, status, all specs, photography |
| Unique Park View | Name only | Address, status, all specs, photography |
| Unique View | Name only | Address, status, all specs, photography |
| Proposed Aloft | Name only | Address, status, all specs, photography; confirm category (Hospitality) |
| Red Crescent Borak Tower | Name only | Address, status, all specs, photography |

## Design & launch

| Item | Owner | Needed by | Status | Notes |
|---|---|---|---|---|
| Homepage hero direction (pick 1 of 3) | Management | Before Phase 1 | Missing | See `docs/HERO_DIRECTIONS.md` |
| Hosting / DNS / staging owner, cutover + rollback owner | IT (Unique Group) / HASAN | Before Phase 6 | Missing | Decision Q12 |
| Analytics choice (privacy-respecting?) | Management / IT | Before Phase 4 | Missing | Decision Q10 |
| Project category list confirmation (Q11) | Sales | Phase 0 done in part | Partial | Seeded: Residential, Commercial, Land, Condominium, Shopping / Retail, Hospitality, Mixed-use, Other. Sales to confirm the full list |
