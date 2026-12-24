# Analysis — Rev. 58 Admin/Management Re-Separation & UI/UX Enhancements

> Status: APPROVED · 20.12.2026 · Author: PLAN MODE (`qwen/qwen3.6-plus`)
> Requirement: `requirement_rev58_admin_mgmt_separation.md` · Mode: **PLAN MODE**
> Governance: `00_AI_PROJECT_TEMPLATES` v1.8.0 (roles/_routing_matrix.md, AGENTS.md, workflows/05-vertical-slice-protocol.md)

## 1. Current state & gap analysis (Rev. 57 baseline)

| Area | Current state | Gap |
|---|---|---|
| Admin nav | Start (`admin_panel`) + Benutzerverwaltung (`admin_users`) | System/HR/integration modules misplaced in Management |
| Management nav | 7 groups incl. Personalverwaltung + System & Einstellungen + Container-Status | Must lose system/HR/integration + Container-Status |
| Container-Status | Active nav entry in Management | Deprecate, zero nav residue |
| API-Ansicht | `.ch-frame` 72vh iframe, no endpoint overview | Full-height frame + expandable endpoint viewer |
| Reservierungen | Requires screening/user selection before any data | Flat all-reservations list + filter bar default |
| Kinoplan / Zeitplan | Two separate pages (`admin_schedule`, `admin_timeline`) | Merge with accordion + edit mode + filters |
| Caching | RSS cache + asset busting (Rev. 57); no query cache | File query cache + invalidation + no-store headers |
| Layout | Full width via `ch-container--full` (Rev. 57) | Verify only — no change |

## 2. Role routing (5 roles, per master prompt)

| Role | Phase | Deliverable |
|---|---|---|
| System Architect & Domain Analyst | PLAN (review gate) | Route/RBAC map, deprecation plan, multi-hall state model, cache blueprint |
| Lead & Senior UI/UX Designer | PLAN + ACT | Full-width verification, API view, accordion/edit UX, reservations filter UX |
| Full-Stack & Performance Engineer | ACT primary | Slices 1–5 implementation |
| Documentation & QA Verification | PLAN + ACT | READMEs, specs, grep audits |
| FinOps & Anti-Drift Controller | Continuous | Context hygiene, model routing, 3-failure circuit breaker |

## 3. Vertical slices (implemented)

| Slice | Scope | Files | Status |
|---|---|---|---|
| 1 | Full-width verify; Container-Status deprecation | `management_nav.php`, `admin_panel_shell.php`, `auth.php` (comment), `views/admin_containers.php` | ✅ |
| 2 | Nav migration (8 routes → Admin) + API-Ansicht redesign | `admin_nav.php`, `management_nav.php`, `views/admin_api_view.php`, `components.css` | ✅ |
| 3 | Reservierungen complete list + filter bar | `controllers/admin_reservations.php`, `views/admin_reservations.php` | ✅ |
| 4 | Merged Kinoplan + Zeitplan + edit mode + filters | `controllers/admin_schedule.php`, `views/admin_schedule.php`, `views/_schedule_timeline.php`, `controllers/admin_timeline.php`, `views/admin_timeline.php` | ✅ |
| 5 | Caching | `includes/query_cache.php`, `index.php` (no-store), schedule cache wiring, localStorage accordion | ✅ |

## 4. Multi-hall screening state model

- Filter state (GET): `?saal[]=1&saal[]=3&film=5` — parsed to `$filterSaal` (int[]), `$filterFilm` (int); applies to BOTH panels.
- Edit state (GET/POST): `?modus=bearbeiten` + POST `aktion=bearbeiten` (`id_auffuehrung`, `uhrzeit`, `id_saal`, `id_special`).
- Uniqueness: hall conflict = same `ID_Saal` + same `Datum` + same `Uhrzeit`; edit excludes self (`ID_Auffuehrung <> ?`).
- Multi-hall badges: computed from plan rows grouped by film → halls; rendered as `.ch-badge` list.
- Week state: `?woche=YYYY-MM-DD` (Monday base), anchors `#kinoplan` / `#zeitplan`.
- No ID collisions: one film can appear in any number of halls/days — each row keyed by `ID_Auffuehrung`.

## 5. Caching blueprint (implemented layers)

| Layer | Mechanism | Invalidation |
|---|---|---|
| Backend query cache | `query_cache_holen('schedule:<rest>', 60, fn)` → JSON file `kino/cache/query/schedule__<md5>.json` | `query_cache_invalidieren('schedule')` after every successful create/edit/delete |
| HTML responses | `Cache-Control: no-store` + `Pragma: no-cache` for `admin_*`/`management` (index.php) | n/a (live data) |
| Static assets | `?v=filemtime` (Rev. 57) | automatic on file change |
| Frontend state cache | `localStorage` `ch_sched_<panel>` for accordion open state | per user |

## 6. Verification plan & results

| Gate | Result |
|---|---|
| `python3 dev_and_test/tools_dev/code_audit.py` | exit 0 (after wrapping 34+2 long lines) |
| `python3 dev_and_test/tools_dev/php_lint_fallback.py kino` | 243 files, 0 findings |
| `php -l` | UNVERIFIED (host gate: no PHP CLI) |
| Grep audit | see `completion_report_rev58.md` §3 |
