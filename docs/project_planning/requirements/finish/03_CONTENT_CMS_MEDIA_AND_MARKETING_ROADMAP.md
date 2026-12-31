# Future Roadmap 03 — Content, CMS, Media & Marketing (F-069 … F-114)

> Part of the Phase I future roadmap (6 files, 200 specs) · 2026-12-30 · English only
> Scope: film content, media library, news/FAQ CMS, campaigns, advertising, mascot/asset management
> Legend: Prio P1 next wave · P2 near-term · P3 later — Effort S (<1 slice) · M (1–2 slices) · L (epic)
> Note: `docs/toolbox/ai_toolbox/` is PROTECTED and is the only sanctioned image pipeline (Phase II).
> Rev. 2026-12-31: all marketing / signage-promo / promo / mascot specs consolidated under **Mgmt marketing** (`marketing.manage`, 5 Admin UI sub-tabs); F-103 … F-114 added. Implementation blueprint: root `PLAN.md` + `TASKS.md`.

| ID | Feature | Scope (1-line spec) | Area | Perm | Prio | Effort |
|---|---|---|---|---|---|---|
| F-069 | Film editor lifecycle | Poster state chips (original/placeholder/missing) + backfill trigger | Mgmt films | films.manage | P1 | S |
| F-070 | Media library browser | Browse movies/posters/backdrops/ads/mascots with size + usage info | Mgmt media | films.manage | P1 | M |
| F-071 | Bulk media upload | Multi-upload with auto WebP/AVIF derivatives + alt-text prompt | Mgmt media | films.manage | P2 | M |
| F-072 | News CMS pair enforcement | DE/EN pair must exist before publish (routing rule §9.2) | Mgmt news | news.manage | P1 | S |
| F-073 | FAQ/knowledge editor | Visibility-gated articles (RAG flags), markdown preview | Mgmt knowledge | knowledge.manage | P2 | M |
| F-074 | Landing block builder | Toggle/reorder home blocks (hero, program rail, promos, mascot slot) | Mgmt content | content.manage | P3 | L |
| F-075 | Gallery manager | Vector/PhotoCraft/map subcategories with caption metadata | Mgmt gallery | gallery.manage | P2 | S |
| F-076 | Campaign calendar | Month view of campaigns, ads, emails, social posts | Mgmt marketing | marketing.manage | P2 | M |
| F-077 | Ad slot manager | Define slots per surface (foyer 21:9, kiosk 9:16, web 16:9) | Mgmt marketing | marketing.manage | P1 | M |
| F-078 | Fake-brand ad library | 8 canonical fake-brand ads, replaceable per slot, licence = fictional | Mgmt marketing | marketing.manage | P2 | S |
| F-079 | Social post composer | Draft + schedule to channels (manual export fallback) | Mgmt marketing | marketing.manage | P3 | M |
| F-080 | Email campaign builder | Template + segment + send via Stalwart/mail sim path | Mgmt marketing | marketing.manage | P3 | L |
| F-081 | Promo code analytics | Redemption funnel per code/campaign | Mgmt marketing | marketing.manage | P2 | S |
| F-082 | Mascot asset manager | 7 poses, alt text, per-surface variants, do/don't preview | Mgmt marketing | marketing.manage | P2 | S |
| F-083 | Document template editor | Invoice/ticket layouts with variable preview | Mgmt templates | template.manage | P2 | M |
| F-084 | AI toolbox status page | Read-only status/budget/models + deep link to local GUI | Mgmt AI | ai.manage | P2 | S |
| F-085 | Prompt library | Preset prompts per media type (poster/banner/portrait) | Mgmt AI | ai.manage | P3 | S |
| F-086 | Media usage reporter | Where-used map + unused asset list | Mgmt media | films.manage | P2 | S |
| F-087 | Auto image optimization | Optimize on upload (WebP q80 target, max width policy) | Media pool | films.manage | P1 | S |
| F-088 | SEO metadata fields | Meta title/description/OG image per film/news/event | Mgmt content | content.manage | P2 | S |
| F-089 | RSS feed curation | Choose which news items appear in `news_rss` | Mgmt news | news.manage | P3 | S |
| F-090 | Content approval workflow | Draft → review → publish states with role gates | Mgmt content | content.manage | P3 | M |
| F-091 | Localization QA queue | List DE/EN pairs with diff highlighting for review | Mgmt i18n | content.manage | P2 | S |
| F-092 | Trailer/backdrop ingest | Per-film video references (trailers/previews dirs) with poster frame | Mgmt films | films.manage | P2 | M |
| F-093 | Rights/licence metadata | Per-asset licence + source + expiry notes | Mgmt media | films.manage | P3 | S |
| F-094 | Fan shop product CMS | Images, variants, stock display for `fanshop_items` | Mgmt fanshop | shop.manage | P2 | M |
| F-095 | Combo marketing cards | Editable combo cards (image + copy + price badge) | Mgmt marketing | marketing.manage | P2 | S |
| F-096 | Event page builder | Premieres, school cinema, private events micro-pages | Mgmt content | content.manage | P3 | M |
| F-097 | Floor map editor | Rooms, POI, accessible routes linked to `facility_map` | Mgmt facility | facility.manage | P3 | L |
| F-098 | Signage playlist editor | Per-screen playlists with durations + fallback image | Mgmt marketing | marketing.manage | P2 | M |
| F-099 | Dayparting campaigns | Time-window scheduling for display/kiosk ads | Mgmt marketing | marketing.manage | P2 | S |
| F-100 | Content version history | Versions + restore for pages/news/films | Mgmt content | content.manage | P3 | M |
| F-101 | Broken media checker | Scheduled scan for missing files referenced by DB rows | Mgmt media | films.manage | P1 | S |
| F-102 | Content export bundle | JSON+media export for staging parity | Mgmt content | content.manage | P3 | M |
| F-103 | Promo code generator | Create/edit/deactivate discount codes (pct, fixed, 2-for-1, validity window, per-user/global limits) feeding into F-081 | Mgmt marketing | marketing.manage | P1 | M |
| F-104 | Audience & list manager | Newsletter subscribers, interest tags, dynamic segments, DOI status, GDPR opt-out logs feeding into F-080 | Mgmt marketing | marketing.manage | P2 | M |
| F-105 | Ad impression & click tracker | Lightweight view/click tracking per ad slot (F-077) across web and kiosk surfaces with a CTR dashboard | Mgmt marketing | marketing.manage | P2 | S |
| F-106 | Social channel connector | OAuth/API credential settings + connection health for channels used by F-079 (manual export fallback when disconnected) | Mgmt marketing | marketing.manage | P3 | M |
| F-107 | QR code & UTM builder | Standardized UTM campaign links + downloadable/printable QR codes (SVG/PNG) for foyer posters, tickets, print ads | Mgmt marketing | marketing.manage | P2 | S |
| F-108 | A/B campaign testing | Split-test two creatives in an ad slot (F-077) or two email subject lines (F-080) with automatic winner metrics | Mgmt marketing | marketing.manage | P3 | M |
| F-109 | Automated trigger rules | Event-driven workflows (birthday voucher, abandoned cart reminder, post-visit feedback) with opt-out respect | Mgmt marketing | marketing.manage | P3 | L |
| F-110 | Press & media kit manager | Public or gated press releases, cinema logos, high-res film still bundles via media pool helpers | Mgmt marketing | marketing.manage | P3 | S |
| F-111 | Partner & sponsor portal | Local sponsor ad placements, contract date ranges, slot assignments, proof-of-play reports | Mgmt marketing | marketing.manage | P2 | M |
| F-112 | AI marketing copywriter | Bilingual DE/EN ad copy, social captions, email subject lines strictly via protected `docs/toolbox/ai_toolbox/` pipeline | Mgmt marketing | marketing.manage | P2 | S |
| F-113 | Push & in-app banners | Top announcement bars, urgent schedule alerts, promo banners across website and kiosk displays | Mgmt marketing | marketing.manage | P1 | S |
| F-114 | Marketing ROI dashboard | Unified analytics correlating campaign/ad activity + promo redemptions (F-081) with ticket and combo sales | Mgmt marketing | marketing.manage | P3 | M |

## Delivery guardrails
- `docs/toolbox/ai_toolbox/` is PROTECTED: media generation runs only through it (Phase II), with the $15 budget cap and the 3 named models (flux.2-pro, seedream-5-5, qwen-image-3-pro).
- Bilingual content pairs (news, FAQ) stay DE/EN synchronized (§9 rule 2); admin UI labels use `__t()`.
- Media slots and dimensions follow the 4 presets: movie_poster 2:3 · display_landscape 16:9 · display_portrait 9:16 · marketing_banner 21:9.
- No direct file paths in content: assets resolve through the media pool helpers.

## Mgmt marketing consolidation (2026-12-31)

All marketing, digital-signage promo, promo and mascot operations live under the single
**Mgmt marketing** module (`marketing.manage`) with 5 Admin UI sub-tabs:

| Sub-tab | Features |
|---|---|
| Overview & Analytics | F-076 · F-081 · F-114 |
| Campaigns & Channels | F-079 · F-080 · F-104 · F-106 · F-108 · F-109 · F-112 |
| Ad Slots & Screens | F-077 · F-098 · F-099 · F-105 · F-111 · F-113 |
| Promos & Offers | F-095 · F-103 · F-107 |
| Brand & Media Assets | F-082 · F-078 · F-110 |

Re-homed (area/permission moved to `Mgmt marketing` / `marketing.manage`):
F-098, F-099 (was Mgmt signage / signage.manage) · F-095 (was Mgmt content / content.manage) ·
F-082, F-078 (was Mgmt media / films.manage).
Atomic implementation plan: repo-root `PLAN.md` + `TASKS.md` + `HANDOFF_CHECKLIST.md`.

