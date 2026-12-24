# External Quality Check Report — Rev. 57 / Rev. 58

> Auditor view (independent QA perspective) · 20.12.2026
> Codebase: `FULL_CINEMA_MANANAGTSYSTEM` · PHP 8.5 · MariaDB 11.4 · Apache mod_php
> Method: static gates (`code_audit.py`, `php_lint_fallback.py`), grep structural audits,
> document truth-sync review. Runtime/browser gates: `UNVERIFIED (host gate: php CLI / browser)`.

## 1. Verdict

**PASS (static analysis) — conditional.** All available static gates are green
(`code_audit.py` exit 0, fallback PHP lint 0 findings on 243 files, zero grep
residue for misplaced routes/Container-Status nav entries). The conditional part:
real `php -l`, rendered-UI and E2E checks still have to be executed on the runtime
host by the owner.

## 2. Scorecard (static confidence, 1–10)

| Dimension | Score | Rationale |
|---|---:|---|
| Architecture & routing | 8 | Single shell + data-driven route ownership (`management_nav.php` keys); legacy redirects defined |
| Security (static) | 8 | RBAC map intact (29 entries), CSRF on every POST, `e()` escaping, `audit()` on writes |
| Performance & caching | 8 | 4 layers: RSS stale-cache (Rev. 57), query file cache + invalidation, asset `?v=filemtime`, panel `no-store` |
| UI/UX structure | 8 | Full-width panels, accordion + edit mode, filter bars, collapsible classic views |
| Code quality & modularity | 8 | Largest touched file 323 lines (< 350 cap); helper/partial split |
| Documentation truth-sync | 9 | Workspace docs, hub README tree/§4/§6/§10, status §12+§13 updated |
| Runtime verification | n/a | `UNVERIFIED (host gate: php CLI, browser, docker)` |

## 3. Findings register

| ID | Severity | Status | Finding | Recommendation |
|---|---|---|---|---|
| Q-01 | Medium | Open | `admin_timeline` legacy redirect: route guard maps it to `planner.gantt`, target `admin_schedule` requires `mgmt`/`screenings.manage` → an employee holding only `planner.gantt` passes the redirect route, then hits 403 | Align `seiten_recht_map()['admin_timeline']` with `screenings.manage` (or mgmt-only) in a follow-up |
| Q-02 | Low | Accepted | Query cache tag `schedule` is invalidated on schedule writes only; film/hall/special renames elsewhere stay stale up to the 60 s TTL | Acceptable (TTL-bounded); optional: also invalidate on film/saal/special writes |
| Q-03 | Low | Open | `kino/cache/query/` needs web-server write permission; JSON files accumulate per filter/week/date variant; no pruning job | Ensure dir permissions in deployment; add cron cleanup (>7 days) |
| Q-04 | Low | Open | Deprecated leftovers remain reachable: `admin_containers` route + page/controller/view, `docker_client.php`, `docker_proxy.py` (guarded) | Later cleanup pass per `completion_report_rev58.md` §5 |
| Q-05 | Info | By design | Edit mode covers Uhrzeit/Saal/Special only (Datum/Film immutable; no schema change) | Keep documented in requirement (done) |
| Q-06 | Low | Open | `views/_schedule_timeline.php` contains an inline `<style>` block with hex colour literals (ported Rev. 25 CSS) | Later token pass (move to `ch-*` tokens) |
| Q-07 | Info | Pre-existing | `admin_shifts`, `admin_analytics`, `admin_forecasting`, `admin_tenant` (Rev. 55/56) still outside panel shell/nav | Navigation-completeness pass |
| Q-08 | Info | OK | `views/admin_timeline.php` reduced to fallback stub; redirect exits before view include | none |
| Q-09 | Info | Host gate | Real `php -l` not executed (no PHP CLI); fallback lint is structural, not a full parser | Run `php -l` on runtime host |
| Q-10 | Low | OK | Reservation tables rewritten with wrapped lines (32+ long lines fixed); semantics unchanged | none |
| Q-11 | Info | OK | File-size cap honoured: `controllers/admin_schedule.php` 323, `views/admin_schedule.php` 269, `views/admin_reservations.php` 255, `admin_panel_shell.php` 279 | none |
| Q-12 | Info | OK | Inline `onsubmit` confirm text now from static `$loeschFrage` variable — no DB content in JS strings | none |

## 4. Verified positives (evidence in `VERIFICATION_EVIDENCE_REV58.md`)

- Zero system/HR/integration entries in `management_nav.php`; all 8 present in `admin_nav.php`.
- Zero active nav links to Container-Status; dead `docker_status_widget.php` neutralized to a no-op stub.
- `admin_schedule` hosts `#kinoplan` + `#zeitplan`; `_schedule_timeline.php` included; `admin_timeline` redirects with `#zeitplan`.
- `admin_reservations` renders `Alle Reservierungen` + `.ch-filterbar` on first load.
- `admin_api_view` renders `.ch-api-frame` + `<details class="ch-api-item">` endpoints (16 parsed from `api/docs/index.php`).
- `query_cache_holen` / `query_cache_invalidieren('schedule')` wired in the schedule controller.
- No new dependencies; RBAC/CSRF/escaping/audit unchanged.

## 5. Exit criteria for the owner

1. Run `php -l` over the changed files on the runtime host.
2. Smoke-check `?seite=admin_panel`, `?seite=admin_api_view`, `?seite=admin_reservations`,
   `?seite=admin_schedule` (edit mode + filters), `?seite=admin_timeline` (redirect).
3. Optionally address Q-01 (permission alignment) before closing Rev. 58.
4. Commit manually (Git is user-only).
