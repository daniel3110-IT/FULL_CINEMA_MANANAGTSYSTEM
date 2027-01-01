# 01 — Deep Code & UI Checklist (Standardized Inspection)

> Use with every Management Center / CinemaControl / POS audit. Each item is
> pass/fail with evidence (file:line, screenshot name, or log excerpt).

## A. Architecture & Structure (code level)

- [ ] Single routing entry point (`app/index.php`) with backed enum `Seite` — no orphaned route cases.
- [ ] MVC split: `app/pages/<route>.php` delegates to controller + view; entry files hold no logic.
- [ ] Business logic isolated in `app/includes/*.php` helpers — no inline SQL in views.
- [ ] PDO exclusively (`pdo()->prepare(...)->execute([...])`) — no legacy `db()` shim in new code.
- [ ] Output escaping: every interpolated value wrapped in `e($v)`.
- [ ] CSRF tokens on all POST forms (`csrf_token()` hidden input + `csrf_verify()`).
- [ ] `declare(strict_types=1);` at the top of every PHP file.
- [ ] Length: Markdown files < 350 lines or with a table of contents (`wc -l`); code files have no line limit.
- [ ] No new frameworks, CDNs, Composer/npm or build steps.

## B. Navigation & menu integrity

- [ ] Mega-menu registry (`mgmt_nav_categories.php`) matches sidebar registry (`management_nav.php`).
- [ ] No duplicate route keys across categories/groups.
- [ ] Every menu `requires` gate resolves to a known permission in `seiten_recht_map()`.
- [ ] Staff-free entries match governance (staff never see membership CTAs).
- [ ] Group ≤ 6 items, category ≤ 11 items (or tabbed).
- [ ] Dynamic device entries (`device_type_definitions()`) render per `menu_entry` toggle.
- [ ] Tabbed categories expose `role="tablist"` / `role="tab"` / `aria-selected` + hidden panels.

## C. Performance & load

- [ ] Cold load TTFB < 500 ms; landing page render < 150 ms.
- [ ] Per-route TTFB < 100 ms (excluding documented blocking endpoints).
- [ ] Zero resources > 300 ms response time.
- [ ] Blocking network I/O moved out of the request path (cached or async).
- [ ] Health checks / probes cached with TTL (≥ 30 s).
- [ ] No redundant DB queries on repeated page visits.

## D. Console & network errors

- [ ] Zero `console.error` entries on authenticated page views.
- [ ] Zero HTTP 4xx/5xx on normal navigation.
- [ ] All referenced images/fonts/CSS return 200.
- [ ] Chat widget polls suppressed or served on the admin container.
- [ ] No broken `<img>` placeholders in rendered pages.

## E. Accessibility & UX

- [ ] `aria-label` on interactive groups (toolbars, tablists, nav regions).
- [ ] `role="tablist"` + `role="tab"` tab components with arrow-key standard.
- [ ] Status indicators use colour + icon + text (never colour-only); chips
      `.chip--online/.chip--offline/.chip--pending`.
- [ ] Skeleton loaders (`.skeleton`) paint within 100 ms for async/cached sections.
- [ ] Empty states show actionable messaging (not blank space).
- [ ] Keyboard focus flow works through modals, dialogs, command palette.
- [ ] `<details>` count per page ≤ 10 (hard cap); no nested `<details>`.
- [ ] `:focus-visible` outlines + `prefers-reduced-motion` respected.

## F. State & data integrity

- [ ] Device registration: pending pairings visible with bulk approve/purge actions.
- [ ] Heartbeat thresholds documented and enforced (15 s interval / 30 s offline).
- [ ] Session persistence survives page navigation (cookie-based).
- [ ] Permission denials redirect to login with the `?redirect=` param preserved.
- [ ] Destructive actions (delete/purge) carry CSRF + audit() entries.

## G. Documentation & reproducibility

- [ ] Audit output follows `output_test/<audit_name>/` anatomy (Playbook §2).
- [ ] Screenshots at all 5 viewports per route.
- [ ] `timings.csv` row count equals route count.
- [ ] RBAC mirror report L1–L4 generated and cross-checked.
- [ ] All reports English, `< 350` lines each or with a table of contents.
- [ ] Cleanup executed only after the dual verification gate is green.

## Evidence rules

- Each finding cites `file:line` or screenshot/log filename.
- No assumption-based findings: verify with a repro or a live check.
- Severity scale: S1 blocker (security/outage) · S2 broken feature ·
  S3 degraded/tech debt · S4 nit.
