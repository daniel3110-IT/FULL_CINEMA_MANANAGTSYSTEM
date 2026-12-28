# Requirement — Admin/Management Re-Separation & UI/UX Enhancements (Rev. 58)

> Status: IMPLEMENTED · 20.12.2026 · UI/UX & Architecture
> Source: role-routed master prompt (Redesign_UI_UX, Rev. 58)
> Main project: `Redesign_UI_UX/`

## Goal

Re-separate system/HR/integration modules from the Management-Interface into the
Admin-Interface (operational cinema tabs stay in Management), deprecate Container-Status,
redesign the API view, turn Reservierungen into a complete searchable list, merge
Kinoplan + Vorführungs-Zeitplan into one collapsible page with edit mode and multi-hall
filters, and add file-based query caching with invalidation.

## Scope

| In scope | Out of scope |
|---|---|
| Nav migration 10 system/HR/integration modules → Admin | New modules; POS sales features |
| Container-Status deprecation (route kept, no nav entries) | Full removal of docker proxy / `docker_client.php` |
| API-Ansicht redesign (full-height frame + endpoint viewer) | OpenAPI spec changes |
| Reservierungen flat list + top filter bar + pagination | New reservation workflows |
| Merged Kinoplan + Zeitplan (accordion, edit mode, filters, multi-hall badges) | Schema changes (`Auffuehrung` unchanged) |
| Query cache helper + invalidation + panel no-store headers + localStorage state | External cache services (Redis) |

## Functional requirements

| # | Requirement | Priority |
|---|---|---|
| FR-1 | Full-width layout for Management + Admin interfaces (verify Rev. 57 rule, no narrow boxes) | Must |
| FR-2 | Remove every navigation reference to Container-Status; mark route deprecated | Must |
| FR-3 | Move `admin_employees`, `admin_system`, `admin_ai`, `admin_knowledge`, `admin_api`, `admin_nextcloud`, `admin_api_view`, `admin_webhooks` from Management nav to Admin nav | Must |
| FR-4 | Keep operational tabs (films, archive, schedule, specials, reservations, vouchers, snacks, receipts, pricing, loyalty, scan, guestbook, news, gallery) in Management | Must |
| FR-5 | API-Ansicht: full-height responsive frame + expandable endpoint list + fallback new-tab link | Must |
| FR-6 | Reservierungen: complete flat table visible by default, top search/filter bar (text, status, date range), pagination 50/page | Must |
| FR-7 | Merge Kinoplan + Vorführungs-Zeitplan into `admin_schedule` with collapsible `<details>` panels; `admin_timeline` redirects | Must |
| FR-8 | Edit-mode toggle with inline row editing (Uhrzeit, Saal, Special) + server conflict check excluding self | Must |
| FR-9 | Persistent filter bar: Säle (checkboxes) + Film (select); multi-hall badges for films in >1 hall | Must |
| FR-10 | Query cache (file JSON, tag `schedule`, TTL 60 s) invalidated on every schedule write; panel HTML `no-store`; accordion state in localStorage | Should |

## Non-functional requirements

| # | Requirement | Target |
|---|---|---|
| NFR-1 | No new dependencies; token-only CSS (`ch-*`), no hex literals in components.css | audit clean |
| NFR-2 | RBAC, CSRF, `e()`, `audit()` unchanged | `seiten_recht_map()` intact |
| NFR-3 | All new labels via `__t()` (DE/EN) | German UI stays |
| NFR-4 | Modular files < 350 lines; targeted diffs | `wc -l` check |

## Acceptance criteria

- `kino/includes/management_nav.php` contains zero `admin_system|admin_ai|admin_knowledge|admin_api|admin_nextcloud|admin_api_view|admin_webhooks|admin_employees|admin_containers` entries.
- `kino/includes/admin_nav.php` contains all of them except `admin_containers` (deprecated, no entry).
- `/kino/views/admin_containers.php` renders a deprecation alert.
- `admin_api_view` renders `.ch-api-frame` + `<details>` endpoint list.
- `admin_reservations` shows `Alle Reservierungen` table with `filterbar` form on first load.
- `admin_schedule` contains `<details id="kinoplan">` and `<details id="zeitplan">`; `admin_timeline` redirects with `#zeitplan`.
- Edits invalidate `kino/cache/query/schedule__*.json`.
- `python3 dev_and_test/tools_dev/code_audit.py` exit 0; `php_lint_fallback.py kino` 0 findings.

## Dependencies & affected files

| Area | Path | Note |
|---|---|---|
| Navigation | `kino/includes/admin_nav.php`, `kino/includes/management_nav.php` | route ownership |
| Shell | `kino/includes/admin_panel_shell.php` | reciprocal Management link in Admin topbar; deprecated title |
| Auth | `kino/includes/auth.php` | deprecation comment on `admin_containers` guard |
| Container-Status | `kino/views/admin_containers.php` | deprecation alert, no nav entry |
| API view | `kino/views/admin_api_view.php` | full-height frame + endpoint viewer |
| Reservations | `kino/controllers/admin_reservations.php`, `kino/views/admin_reservations.php` | flat list + filters + pagination |
| Schedule | `kino/controllers/admin_schedule.php`, `kino/views/admin_schedule.php`, `kino/views/_schedule_timeline.php` | merged page + edit mode |
| Timeline | `kino/controllers/admin_timeline.php`, `kino/views/admin_timeline.php` | redirect + stub |
| Cache | `kino/includes/query_cache.php` | new helper |
| Router | `kino/index.php` | panel no-store headers |
| CSS | `kino/assets/css/components.css` | `.ch-api-frame`, `.ch-api-item`, `.ch-details-card`, `.ch-filterbar` |

## Verification gates

| Gate | Expectation |
|---|---|
| `python3 dev_and_test/tools_dev/code_audit.py` | exit 0 |
| `python3 dev_and_test/tools_dev/php_lint_fallback.py kino` | 0 findings |
| `php -l <changed files>` | UNVERIFIED (host gate: php CLI not installed) |
| Manual check | `?seite=admin_panel`, `?seite=admin_api_view`, `?seite=admin_reservations`, `?seite=admin_schedule`, `?seite=admin_timeline` |

## Roles & FinOps

- PLAN: System Architect & Domain Analyst · Lead/Senior UI/UX Designer · QA/Docs · FinOps (`qwen/qwen3.6-plus`)
- ACT: Full-Stack & Performance Engineer · UI/UX · QA/Docs (`deepseek/deepseek-v4.1-flash-1214`)
- Tier: Mid · High-End model: No · Cost ceiling: negligible (local models)

## Risks & open questions

- Merged schedule page size → split view + partial keeps files < 350 lines.
- Edit mode does not change Datum/Film (conflict logic scoped to same date); documented.
- **Open:** full removal of Container-Status route + docker proxy left to a later cleanup pass.
