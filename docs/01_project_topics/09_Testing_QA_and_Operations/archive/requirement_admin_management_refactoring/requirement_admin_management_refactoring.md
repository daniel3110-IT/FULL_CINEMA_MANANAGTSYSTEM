# Requirement — Admin & Management Interface Refactoring (Rev. 57)

> Status: IMPLEMENTED · 20.12.2026 · UI/UX & Performance
> Source: user request (`_New_Topics.md` intake item 1)
> Main project: `requirement_admin_management_refactoring/`

## Goal

The Admin-Interface and the Management-Interface are cleanly separated and share one
panel shell (sidebar + full-width workspace). Obsolete reporting links are gone from the
Admin-Interface, customer accounts can be deleted (promotion to admin removed), the
Management landing page no longer duplicates navigation as cards, the public News page is
a split-screen (internal news articles | RSS feed), and pages load faster (RSS cache
fallback, asset cache-busting, session lock release).

## Scope

| In scope | Out of scope |
|---|---|
| Admin-Interface cleanup (Auswertung links, quick links, `admin_users`) | New feature modules |
| Management-Interface shell parity + "Bereiche" card removal | POS sales modules |
| Full-width layout for all `admin_*` / `management` routes | Public site redesign |
| News split-screen (news \| RSS) + responsive stacking | RSS content changes |
| Performance: RSS stale-cache fallback, asset cache-busting, `session_write_close()` | Database schema changes |
| Documentation updates (hub README, status, topic queue, project folder) | New permissions/roles |

## Business rules

- Server-side gates stay: `route_guard()` + `requireRolle()` — never rely on hidden menu items.
- Roles: `kunde ⊂ mitarbeiter ⊂ mgmt`; Admin-Interface is mgmt-only, Management is `mitarbeiter+`.
- Promotion of customers to admin is impossible by design (Rev. 57).
- All output escaped via `e()`, all forms CSRF-protected, state changes audited via `audit()`.
- No frameworks, no CDN, no Composer; pure PHP 8.5 + the `ch-*` CSS design system.
- Project rule: no Git actions by AI (see hub README §9).

## Functional requirements

| # | Requirement | Priority |
|---|---|---|
| FR-1 | Remove "Auswertung - Statistiken" and "Vorführ-Zeitplan" from the Admin-Interface navigation and quick links | Must |
| FR-2 | Remove "Zu Admin befördern" (button + backend handler); add "Kunde löschen" with confirm dialog, CSRF, mgmt gate, role check, transaction + audit | Must |
| FR-3 | Management-Interface uses the same panel shell/layout/sidebar mechanics as the Admin-Interface; `management`, `admin_statistics`, `admin_timeline` render inside the shell | Must |
| FR-4 | Remove the redundant "Bereiche" card grid from the management landing page — navigation only via the sidebar | Must |
| FR-5 | Full viewport width for every `admin_*` route and `management` (no centred 1100 px cap) | Must |
| FR-6 | News page: two-column split (left: news articles, right: RSS), stacked on mobile/tablet | Must |
| FR-7 | Performance: RSS stale-cache fallback + shorter feed timeout; `?v=filemtime` asset cache-busting; `session_write_close()` before blocking RSS/LLM work | Should |

## Non-functional requirements

| # | Requirement | Target |
|---|---|---|
| NFR-1 | Responsive stacking of the news split view | stacked below 960 px |
| NFR-2 | No new dependencies; audit gate | `code_audit.py` exit 0 |
| NFR-3 | i18n: all new labels through `__t()` | DE/EN |

## Acceptance criteria

- Admin sidebar lists only `admin_panel` and `admin_users`; no `admin_statistics` / `admin_timeline` entries.
- `admin_users` shows no "Zu Admin befördern"; customers show a "Kunde löschen" button with confirmation dialog.
- POST `aktion=loeschen` deletes only role `kunde` accounts inside a transaction (`LoginVersuch`, `ChatNachricht`, `Benutzer`) and writes an audit entry.
- `?seite=management` renders inside the shared shell with the management sidebar; no "Bereiche" heading/grid in the view.
- All `admin_*` and `management` pages receive `ch-container--full` (full width).
- `views/news.php` renders `.ch-news-split` (2fr/1fr at ≥960 px, stacked below).
- RSS cache: fresh (< 60 min) served directly; on total source failure the stale cache is served (mtime touched as retry backoff); fetch timeout 4 s.
- CSS/JS links carry `?v=<filemtime>`.
- `python3 dev_and_test/tools_dev/code_audit.py` exit 0.

## Dependencies & affected files (planned → delivered)

| Area | Path / item | Note |
|---|---|---|
| Navigation | `kino/includes/admin_nav.php`, `kino/includes/management_nav.php` | route ownership (single source of truth) |
| Shell | `kino/includes/admin_panel_shell.php` | interface-aware breadcrumb / H1 / command palette |
| Router | `kino/index.php` | shell routes extended |
| Layout | `kino/includes/header.php`, `kino/assets/css/cinehaus.css`, `kino/assets/css/components.css` | full width, split-screen CSS |
| Admin users | `kino/controllers/admin_users.php`, `kino/views/admin_users.php` | promotion removed, delete added |
| Management | `kino/controllers/management.php`, `kino/views/management.php` | Bereiche removal, shell guard |
| Statistics / Timeline | `kino/views/admin_statistics.php`, `kino/views/admin_timeline.php` | shell guards |
| News | `kino/views/news.php` | split-screen |
| Performance | `kino/includes/rss.php`, `kino/includes/footer.php` | cache fallback, session release |
| Docs | `docs/01_project_topics/*` | hub + status + topic queue |

## Implementation plan (draft)

1. Navigation + quick-link cleanup in the Admin-Interface.
2. `admin_users`: remove promotion, add customer delete.
3. Shell integration for `management`, `admin_statistics`, `admin_timeline`; management nav restructure.
4. Remove "Bereiche" grid + inline sidebar from management view/controller.
5. Full-width routing in header; CSS form override.
6. News split-screen view + CSS.
7. Performance: RSS cache fallback, cache-busting, session release.
8. Docs sync.

## Verification gates

| Gate | Expectation |
|---|---|
| `python3 dev_and_test/tools_dev/code_audit.py` | exit 0 |
| `php -l <changed files>` | UNVERIFIED (host gate: php CLI not installed) — fallback `php_lint_fallback.py`: 15 changed files + 241 tree files, 0 findings |
| Manual check `?seite=admin_panel` / `?seite=management` / `?seite=news` | no regression |

## Roles & FinOps

- Lead: PLAN MODE (`qwen/qwen3.6-plus`) · Support: ACT MODE (`deepseek/deepseek-v4.1-flash-1214`)
- Tier: Low · High-End model: **No** · Cost ceiling: negligible (local models)

## Risks & open questions

- Shell route ownership is keyed on `managementGruppen`; adding a route there moves it to the management sidebar (intentional single source of truth).
- `admin_panel` quick links still deep-link into management-owned operational pages (shortcut, not navigation duplication).
- **Open:** none.
