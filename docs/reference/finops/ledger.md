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
