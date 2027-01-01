# FinOps Ledger — AI_CINEHAUS_Cinemasystem (Single Source of Truth)

> **Purpose (G9-01 / C-01 / m-04):** single budget source for AI/infra costs.
> Duplicated budget tables in `01`–`08` should point here.
> **Updated:** 21.12.2026 (Rev. 65 — measured OpenRouter period 3 added;
> effort report ch. 15).

## 1. Budget-Header

```
Project: AI_CINEHAUS_Cinemasystem            Tier: T3 (Multi-Service)
Start date:              15.12.2026

PERIODE 1 (15.12.2026, abgeschlossen):
  Cap:                   $20.00
  Alert thresholds:      50% = $10.00 · 80% = $16.00 · 100% = $20.00   owner: project-lead
  Spent (getrackt):      $0.24 (Phase-1-Audit)
  Spent (ACTUALS):       $73.91  ← OpenRouter-Export 2026-11-15→12-15 (8 Modelle, 2,056 Mrd. Tokens, 7.066 Requests)
  STATUS:                ⚠️ CAP ÜBERSCHRITTEN (3,7×) — Ursache: 78,7 % des Spend auf Eskalations-/Frontier-Modelle
                         (Opus 5.5 $28.09 · Qwen3.6 Plus $25.43 · Qwen4 Max $4.20 · Haiku $0.41 = $58.13)
                         Details: docs/_project-templates/finops/FINOPS_MODEL_OPTIMIZATION_REPORT.md

PERIODE 2 (16.12.2026 →, ab Phasenplan finel_prozese_plaung/):
  Cap:                   $15.00 (VORSCHLAG — Genehmigung durch Owner ausstehend)
  Alert thresholds:      50% = $7.50 · 80% = $12.00 · 100% = $15.00
  Spent:                 $0.00
  Routing:               streng nach FINOPS-Report §5 (Low ≤85 % · Mid ≤12 % · High ≤3 % nur mit Freigabe)

PERIODE 3 — MEASURED (15.12.2026 → 21.12.2026, OpenRouter dashboard 21.12.2026):
  Spend (7-day activity): $102.51   ·   Profile 7-day view: $89.06 (+64.2 % vs prev)
  Requests:               9,210     ·   Token volume: 2.61 B
  Cache hit rate:         95.9 %    ·   Blended: $0.04 / 1 M tokens
  Credits this month:     $121.86   ·   All-time visible total: ≈ $143
  Top models (7-day spend): Qwen 3.6 Plus $51.40 (57.7 %) ·
    DeepSeek V4.1 Flash 1214 $17.15 (19.3 %) · Qwen4 Max $16.30 (18.3 %) ·
    DeepSeek V4 Pro 0423 $3.06 · DeepSeek V4.1 Flash 1017 $1.15
  STATUS:                 ⚠️ above the proposed $15 period cap — measured reality
                          documented (see effort_estimate ch. 15)
  Levers:                 95.9 % cache hit rate; trim PLAN volume (Qwen 3.6 Plus is
                          the top line); enforce Qwen4 Max escalation discipline
```

## 2. Modell-Policy-Snapshot (Rev. 52 — OpenRouter Plan/Act; früher G10-06 / BUD-01)

| Tier | Modell (OpenRouter ID) | Rolle | $/1M In | $/1M Out | $/1M Cache-Read | Einsatz |
|---|---|---|---:|---:|---:|---|
| **Plan (primär)** | Qwen 3.6 Plus (`qwen/qwen3.6-plus`) | Plan | 0.325 | 1.950 | 0.0325 | Architektur, Planung, Feature-Breakdowns, Refactoring-Strategien, Multi-File-Kontext (1M-Kontextfenster) |
| Plan-Eskalation (selten, < 5 % der Plan-Tokens) | Qwen4 Max (`qwen/qwen4-max`) | Plan/Eskalation | 1.425 | 4.275 | 0.07125 | tiefe Code-Strukturanalyse, komplexe Architektur-Bottlenecks, Root-Cause-Debugging |
| **Act (primär)** | DeepSeek V4.1 Flash 1214 (`deepseek/deepseek-v4.1-flash-1214`) | Act | 0.036 | 0.380 | ~0.002 | Code-Implementierung, Datei-Edits, Terminal-Kommandos, Test-Generierung, iteratives Bugfixing |
| Act (unterstützend) | DeepSeek V4.1 Flash (`deepseek/deepseek-v4.1-flash`), Qwen 3.6 Flash (`qwen/qwen3.6-flash`), Qwen4 35B A3B (`qwen/qwen4-35b-a3b`) | Act/Aux | — | — | — | leichte Hilfsaufgaben, schnelle Diffs, Fallback-Routing |

**Token-Split:** Act ~80–85 % · Plan-Standard ~14–18 % · Plan-Eskalation ~1–2 % ·
Routing ausschließlich über **OpenRouter** (ein API-Key, eine Abrechnung; 5,5 % Credit-Fee) ·
Kostenmodell: `docs/reference/status_history/effort_estimate_ai_vs_developers.md` Kap. 7, 10.4, 14.

**Regeln (G10-07/08/09):** Cap **$20,00** · Prompt-Caching an (stabile Präfixe) · Kontext prunen
(Zeilenspannen statt Voll-Dumps) · frischer Thread je Aufgabenwechsel · **kein Auto-Switch**
auf Qwen4 Max (stoppen + Nutzer fragen) · Budget-Checkpoints 50/80/100 % je Phase.

> **Historie:** Die Periode-1-Actuals (Opus 5.5, Qwen3.6 Plus, Qwen4 Max, Haiku u. a.)
> sind Messwerte des Exports vom 15.12.2026 und dokumentieren die damalige Modellmischung
> — sie gilt nicht mehr.

## 3. Usage-Ledger

| Periode | Phase/Work | Input M | Output M | Modell-Tier | Kosten | Notizen |
|---|---|---:|---:|---|---:|---|
| 2026-12 | Phase 1 — Audit & Planung (G0–P1B) | n/a | n/a | Plan | $0.24 | laut Auftrag verbucht; Rest $19.76 |
| 2026-12-24 | Rev. 83 — deep audit (PLAN, qwen3.6-plus) → ACT slices S0–S2 (deepseek-v4.1-flash-1214) | n/a | n/a | Plan→Act (no switch) | (Tracking) | 0 frontier; no-switch rule; register: docs/project/topics/00_OPEN_TOPICS/Rev83_Unified_Luxury/ |
| 2026-12 | Phase 2 — Implementierung (G1–G10) | n/a | n/a | Act/Plan | (Tracking) | Tool-Nutzung hier nicht separat metert; Checkpoints in diesem Ledger pflegen |
| 2026-12-11→15 | Rev. 11–45 — OpenRouter-Export 15.12.2026 23:04 UTC | 2 056 M (gesamt) | (in enth.) | mixed (78,7 % Esk./Frontier) | **$73.91 ACTUAL** | 8 Modelle · 7 066 Requests · Breakdown: `finel_prozese_plaung/chat_handoff/finops_pdf_extract_2026-12-16.md` · Perioden-Cap überschritten (3,7×) |
| 2026-12-16 | finel_prozese_plaung Phasen 00–02 | – | – | Low/Mid | (nach Abschluss zu erfassen) | Grundlage: FINOPS-Report §5 |
| 2026-12-20 | Rev. 65 — governance onboarding + OT-001…OT-005 slices | n/a | n/a | Act | (session ledger) | Tasks + verification: `docs/project/topics/OPEN_TOPICS_STATUS.md` |
| 2026-12-21 | Rev. 70 — repo cleanup (OT-006), POS receipts modal (OT-007), clean-install split (OT-008), language map (OT-009) | n/a | n/a | Act/Plan | (same period-3 actuals, no new metering) | See `OPEN_TOPICS_STATUS.md` §Rev. 70 + `docs/architecture/guidelines/LANGUAGE_IDENTITY_MAP.md` |

## 4. Infra-Ledger

| Service | Limits (CPU/RAM) | Est. monthly | Actual | Notizen |
|---|---|---|---|---|
| app (web) | keine (Rev. 47 entfernt) | dev/lokal | n/a | ehemals `cpus 0.75` / `memory 512M` (Rev. 35–46, per `docker inspect` verifiziert); Healthcheck `healthy` |
| db (MariaDB) | keine (Rev. 47 entfernt) | dev/lokal | n/a | ehemals `cpus 1.00` / `memory 1G`; Healthcheck `healthy` (Startfenster 60s Erstimport) |
| Integrationen (LDAP, Nextcloud) | keine (Rev. 47 entfernt) | dev/lokal | n/a | Flags über `integrations.json`; Healthchecks für ldap/lam/nextcloud-db/nextcloud, keine für collabora/coturn (Upstream-Image ohne Standard-Probe); Rev. 49: Mailcow entfernt |

**Rev. 47 (Kundenauftrag):** alle `deploy.resources.limits` wurden aus `docker-compose.yml` (prod)
und `dev_and_test/docker_containers/docker-compose.yml` (dev) entfernt — die frühere Worst-Case-Summe
(5 376 MB / 4,85 vCPU, Stand Rev. 39–46) entfällt. Die RAM-Werte im Control Center
(`stack_registry.json`) bleiben nur als Schätzwerte für den Budget-Hinweis.

## 5. Checkpoints

**Periode 1 (Cap $20.00):**
- [x] 50 % ($10.00) — erreicht
- [x] 80 % ($16.00) — erreicht
- [x] 100 % ($20.00) — **überschritten: $73.91 actual (16.12.2026 festgestellt)**

**Periode 2 (Cap $15.00 Vorschlag):**
- [ ] 50 % ($7.50)
- [ ] 80 % ($12.00)
- [ ] 100 % ($15.00)

## 6b. Roadmap-Budget (Milestones M1–M5, Phase 05, 16.12.2026)

> Planungszeilen — aktiv nur nach Freigabe; Details: `FINOPS_MODEL_OPTIMIZATION_REPORT.md` §5.

| Milestone | Lead-Rolle | Tier | High-End? | Kosten-Deckel (API, ca.) | Status |
|---|---|---|---|:--:|---|
| M0 — Production MVP (Phasen 01–04) | — | Low/Mid | No | ≈ $2–5 gesamt | ✅ abgeschlossen (16.12.2026; Docker-Host-Gates offen) |
| M1 — Fotogalerie | design-ux/senior-ui-ux-designer | Low + Mid | No | ≈ $1 | geplant |
| M2 — UI/UX Redesign | design-ux/senior-ui-ux-designer (Vision-Mid) | Mid | No | ≈ $0.5–2 je Seiten-Batch | geplant |
| M3 — Design System & Branding | design-ux/lead-designer | Mid | No | ≈ $0.5–2 | geplant |
| M4 — Filmbewertungen | engineering/senior-software-engineer | Mid | No | ≈ $0.6–2.5 | geplant |
| M5 — Tests + externe Metadaten-APIs | engineering/senior-devops-engineer | Low + Mid | No | ≈ $0.3–1.5 | geplant |
| Σ M1–M5 (Obergrenze) | | | | **≈ $15** | |

## 6. Referenzen

- `docs/_project-templates/finops/FINOPS_MODEL_OPTIMIZATION_REPORT.md` (Baseline vs. Optimierung, Task-Matrix, 16.12.2026)
- `finel_prozese_plaung/chat_handoff/finops_pdf_extract_2026-12-16.md` (Rohdaten des Exports)
- `05_ROLES_PERMISSIONS_AND_ADMIN.md` (Budget-/Routing-Details, Phase 5)
- `docs/_project-templates/finops/{cost-tracking-template,model-routing-table,llm-token-optimization,infrastructure-cost-control}.md`
- `app/includes/ai.php`, `KiLog`, `ApiZugriff` — Retention seit 15.12.2026 über
  `dev_and_test/tes_seed/prune.php` (G9-05): KiLog 90 Tage, ApiZugriff/LoginVersuch/ChatNachricht 30 Tage
  (Defaults über Konfiguration `retention_*_tage` überschreibbar, `--dry-run` verfügbar).

## Rev. 84 — CineHouse Enterprise Expansion (2026-12-24)

- PLAN approved (D1–D8 = option A); ACT via `deepseek/deepseek-v4.1-flash-1214`.
- Wave register: `docs/project/topics/00_OPEN_TOPICS/Rev84_CineHouse_Expansion/00_EXECUTION_PLAN.md`.
- Budget: no additional paid APIs; management AI local-first (LM Studio endpoint per PROJECT_PROFILE), cloud fallback OFF unless separately approved (§2c).

## Rev. 85 ledger note (2026-12-24)
- Wave: Rev. 85 CineHaus IAM + full DE/EN i18n + multi-instance integration hub.
- Models: PLAN qwen/qwen3.6-plus (plan complete, this set) -> ACT deepseek/deepseek-v4.1-flash-1214.
- Budget: 85/12/3; no frontier escalation; external IMDb/TMDB API OFF (D-85-07); cloud instances OFF (D-85-10).

## Deepdrift audit ledger note (2026-12-24)
- Cycle: Deepdrift architectural/codebase/UI-UX/docs audit at Rev. 85 baseline (docs-only: 10 new .md
  + 1 export + targeted updates of ~35 existing docs; zero code/compose/schema edits; zero deletions).
- Models: PLAN qwen/qwen3.6-plus → ACT deepseek/deepseek-v4.1-flash-1214 (fresh-chat handoff, no mode hopping).
- Findings: 96 routes / 89 tables / 38 sim services / 63 container targets measured; 12 bug/security
  findings + consolidation blueprint (38 → 6 `fcms-sim-*`) + P0–P5 roadmap in docs/reference/deepdrift_reports/01…06.

## Phase II — Asset Generation ledger (S4-001…S4-004, 2026-12-31)

- Budget caps set BEFORE generation (S4-001): `budget.total = 15.00` ·
  `daily openrouter = 15.00` · `monthly openrouter = 15.00` (toolbox status shows 0.00/15.00).
- Generations: **23 assets** (7 mascots + 16 ads) · 24 history records (23 + 1 duplicate
  M1 retry) in `docs/toolbox/ai_toolbox/output/history.json`.
- Models: `qwen/qwen-image-3-pro` ×8 (mascots M1–M7 + retry) ·
  `black-forest-labs/flux.2-pro` ×16 (ads A1–A8 × banner/poster).
- Est. spend: **$0.096** (sum of history `est_cost` ≈ $0.004 per image) — 0.6 % of the
  $15.00 cap; checkpoints 50 % ($7.50) / 80 % ($12.00) / 100 % ($15.00) not reached.
- Files: `app/media/marketing/mascots/runtime/cino_*.png` (7, exact dims per preset) +
  `app/media/marketing/ads/runtime/*_{banner,poster}.png` (16, 2560×1097 / 1080×1620);
  total 41.8 MB, all non-zero.
- Wiring (S4-005): 16 `marketing_ads` rows (8 banner + 8 poster, channels
  `["lobby","preshow","web"]` / `["lobby","print"]`, priorities 10…3, slot_weight 2/1).
- Status: ✅ within cap — spend ≤ $15.00.

### Media expansion run (2026-12-31, post-Phase II)

- 40 images via OpenRouter `black-forest-labs/flux.2-pro` — est. **$0.16**
  (history.json: 40 records); cumulative Phase II est. spend ≈ $0.256 ≤ $15.00.
- Destinations (all verified: exact dims, non-zero, 71.03 MB):
  `app/media/gallery/` 8 (1920×1080) · `app/media/events/` 6 (1080×1620) ·
  `app/media/marketing/mascots/runtime/` 6 style variants (1024×1024, with
  CineOwl reference) · `app/media/marketing/ads/fake-brands-poster/` 5
  (1080×1620) · `app/media/marketing/ads/fake-brands-banner/` 5 raster
  (2560×1097) · `app/media/marketing/ads/runtime/` 10 Cinehaus self-promo ads
  (5 themes × banner + poster).
- Styles: 2D cartoon · 3D animation · anime · retro/synthwave · ultra-realistic.
- Fake brands (existing SVG identities): CineCrunch (snack), FizzPop (soda),
  KinoPerle (neighbourhood cinema), RetroVision (retro TV), TempusLux (watch).
- Videos: **not generated** — OpenRouter has no video endpoint
  (`/api/v1/video/generations` → 404) and lists no Wan models (491 models
  checked); fal_ai key missing; local ComfyUI offline (port 8188).
  User decision 2026-12-31: images only.

### Media expansion run II (2026-12-31 — facility-aligned campaign set)

- 40 images via OpenRouter `black-forest-labs/flux.2-pro` — est. **$0.16**;
  cumulative Phase II est. spend ≈ $0.42 ≤ $15.00 cap.
- Categories: gallery 10 · special events 8 · CineOwl mascots 8 · fake-brand
  ads 6 · CineHouse self-promo ads 8 (incl. 2 branding-template campaign art).
- Styles: 2d 5 · 3d 6 · anime 7 · photoreal 22; formats 16x9 (1920×1080),
  9x16 (1080×1920), 1x1 (1024×1024), 4x3 (1440×1080).
- Facility references: `docs/reference/site_and_facility` (Hall 1 IMAX 420 seats /
  Atmos, Hall 5 VIP Luxury 64, main foyer 410 m², concessions, cocktail bar,
  kids lounge, arcade & gaming zone, laser projection booth OG, open-air
  arena in the park).
- Registration diffs: `GalerieController` `$mkRoots` (fake-brands-banner,
  fake-brands-poster, ads/runtime, branding_template, media/events) ·
  `app/media/marketing/ads/ai_media_campaign_manifest.json` · gallery metadata
  `galerie_eintraege` (bilingual DE/EN titles, 21 entries).

### Media expansion run II — review follow-up (2026-12-31)

- User review: mascots discontinued; gallery images and the mascot folders
  (`mascots/{comic,kids,runtime}`, 10 gallery + 8 mascot files of this run)
  were removed from disk; manifest updated to the **22 remaining assets**
  (events 8 · fake-brands 6 · CineHouse ads 8).
- Advertising consolidated to **exactly 32 web-enabled ads** in `marketing_ads`
  (16 existing + 16 new = 32 rows, all enabled, channel incl. `web`).
- Public display switched to a **discreet footer footnote banner**:
  `renderMarketingAdFootnote()` in `app/includes/marketing_web_ads.php`, hooked
  into `app/core/ui/shell/footer.php` (public/all mode only) — exactly ONE
  rotating horizontal banner (34 px, opacity .55, label "Anzeige") on every
  public page; per-view ad strips and all mascot placements reverted
  (home, seats, combo, program, specials, gastronomie, bar, galerie, 404, POS).
- Stale `galerie_eintraege` config row removed (files deleted);
  `GalerieController` `$mkRoots` no longer lists `media/marketing/mascots`.
- Verification: 15/15 public pages 200 · footnote=1 · mascot refs=0 ·
  php -l clean · quality gate GRÜN.

### Media Expansion III — 70-asset campaign (2026-12-31)

- 70 AI images via OpenRouter `black-forest-labs/flux.2-pro` (~$0.004/img):
  gallery 15 (ultra-real facility: foyer/box office, halls, VIP balcony,
  restaurant, bar, stage, open-air arena) · in-house mascot cartoons 10
  (2D/3D lynx) · photoreal in-house branding ads 10 (people + 3D mascot) ·
  events 10 (mascot event posters) · fake-company ads 25 for 7 fictional
  companies — catalogue: `app/media/marketing/ads/ads_catalog.md`.
- Spend: est. ≈ $0.4–0.6 incl. re-runs after session interruptions
  (`docs/toolbox/ai_toolbox/output/history.json`); cumulative Phase II ≈ ≤ $1.5
  of the $15.00 cap.
- Registration: `app/media/marketing/ads/media_expansion_iii_manifest.json`;
  gallery titles via `configurations` key `galerie_eintraege` (15 bilingual
  entries); `GalerieController` `$mkRoots` gains
  `media/marketing/ads/fake-companies` + `media/marketing/inhous_ad_branding`.
- Docs & relocations: `docs/site_and_facility/` → `docs/reference/site_and_facility/`
  (all references updated); new English guide
  `docs/reference/MEDIA_GENERATION_GUIDE.md`;
  hall-plan SVGs `app/assets/img/cinema_assets/halls/` →
  `app/media/cinema_assets/halls/` (const `MEDIA_CINEMA_ASSETS_WEB`);
  toolbox `output/` emptied after sorting (only `history.json` remains).
- Follow-up: featured fake companies get real-looking banner + poster sets —
  **5 companies** (Glutwerk Burger · Sprudelkunst · Nordkraft Studio ·
  Kornwerk Backhaus · Nordfaser) = 10 images
  (`fake-brands-banner/*_banner_21x9.png` 2560×1097 and
  `fake-brands-poster/*_poster_2x3.png` 1080×1620), generated with the
  fake-company creatives as `--reference`.
- Web optimization (2026-12-31): all raster assets in `app/media/gallery/` +
  `app/media/marketing/` converted to **WebP q82** (77 files, 125.5 MB → 7.3 MB,
  −94 %); `marketing_ads.media_path` (32 rows) and `galerie_eintraege` updated
  to `.webp`, `GalerieController` accepts webp, manifests/catalog updated;
  4 lynx sprites in `mascots/new_reference/` kept PNG (icon generator).

## Rev. 123 — Roadmap 06 Phase I Part 06 (F-167 … F-201, 2027-01-01)

- Wave: Simulation, DevOps, QA & AI — flagship **F-201 Continuous Guest & Event
  Sim** (dual-mode orchestration: Test/Chaos vs. always-on guest sim).
- **$15 budget cap REMOVED (F-200):** `docs/toolbox/ai_toolbox/config/config.json`
  budget block is now empty (`daily: {}` · `monthly: {}`) — caps are opt-in only.
  `get_budget_total()` returns 0.0 → unlimited; `check_and_record()` never blocks
  without a configured cap.
- **Manual chat-driven media workflow (F-198):** media assets (mascots, promo
  ads, signage graphics) are NOT generated by an automated paid pipeline. They
  are created manually on demand inside the user's AI chat and then imported
  into the target media slots (`cinema_import.py import-chat-assets`).
- **Ledger logging optional (F-199):** manually created chat assets MAY be
  logged here as informational rows (asset path, slot, estimated cost); there
  is **no hard spending block** and no automated metering obligation.
- Boundaries unchanged: `docs/toolbox/ai_toolbox/` stays PROTECTED,
  `security_mode` enforced, LM Studio strictly loopback-only (no cloud egress),
  production stays AI-free (§2e).
- Models: PLAN qwen/qwen3.6-plus → ACT deepseek/deepseek-v4.1-flash-1214
  (fresh-chat handoff, no mode hopping). No paid API calls in this wave.
