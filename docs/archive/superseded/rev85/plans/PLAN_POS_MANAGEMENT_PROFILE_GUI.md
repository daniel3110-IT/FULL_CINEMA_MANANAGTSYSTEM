# Implementation Plan — POS / Management / Profile / Control GUI (Rev. 67)

Status: approved for execution · Scope: Dev/Test only (AGENTS.md §2e) · Language: English.

## Work Package 1 — Mein CineClub: seat preferences merged into the profile

Goal: seat preferences (Sitzpräferenzen) live directly inside the "Profil" tab of
Mein CineClub — standalone tab removed, legacy deep link `&tab=sitz` resolves to
`&tab=profil`.

| File | Change |
|---|---|
| `app/controllers/member.php` | Drop `sitz` from `$tabs`; alias `sitz` → `profil`; load `$praeferenzen` in the `profil` branch; POST `sitzpraeferenz` redirects to `profil`; new POST action `sitzpraeferenz_entfernen` |
| `app/views/member.php` | Remove the `Sitzpräferenzen` tab label |
| `app/views/member/profile.php` | Embed seat-preferences form + list (with delete button) below the master-data form |
| `app/views/member/sitz.php` | Deleted (merged into `profil.php`) |
| `app/includes/member_actions.php` | New `member_sitzpraeferenz_entfernen()` (ownership-scoped DELETE) — completes CRUD (read/validate/upsert/delete) |
| `app/api/v2.php` + `v2_openapi.yaml` | New `DELETE members/{id}/seat-preferences/{sid}` route (session auth + CSRF + ownership like all member routes) |

Server-side validation stays in `member_sitzpraeferenz_speichern()` (seat must
exist in the hall, note truncated to 120 chars) — no business logic in the view.

## Work Package 2 — Kassensystem (POS) design overhaul

Goal: POS aligns with the public cinema website design system (dark/cinema
theme tokens, typography, pill buttons, card shadows, spacing).

| File | Change |
|---|---|
| `app/assets/css/tokens.css` | `--ch-pos-*` tokens now reference the main brand tokens (`--ch-color-bg`, `--ch-color-surface*`, `--ch-color-accent`, …) instead of the desaturated muted literals |
| `app/assets/css/pos.css` | Pill buttons (match `.ch-btn`), brand accent + `--ch-color-on-accent` text, `--ch-btn-primary-bg-hover`, card shadow `--ch-shadow-1`, focus-visible states, spacing polish |

Reference image: POS screenshot supplied in the task (current sections and flow).

## Work Package 3 — Management: Buchungen / Rechnungswesen subpage + RBAC visibility

Goal: Tagesabschluss + Kassenbuch move out of the POS into a dedicated
Management-Interface subpage, strictly gated to Admin + Buchhaltung, with
role-based sidebar rendering. Cashiers must not see or reach closing/ledger
totals in the POS screen.

| File | Change |
|---|---|
| `app/pages/admin_accounting.php` | NEW page (controller + view delegate) |
| `app/controllers/admin_accounting.php` | NEW controller: Tagesabschluss (all open KassenSessions) + closing action `kasse_schliessen`; Kassenbuch of the current (latest open) session |
| `app/views/admin_accounting.php` | NEW view: empty states "Keine offene Kasse – kein Abschluss nötig" / "Keine Buchungen in dieser Session." |
| `app/index.php` | New route enum `AdminAccounting = 'admin_accounting'`, title, `$adminShellRoutes` entry |
| `app/includes/auth.php` | `seiten_recht_map()['admin_accounting'] = 'accounting.view'` (fail-closed route guard → 403) |
| `app/includes/management_nav.php` | New category "Buchhaltung / Accounting" with `admin_accounting` |
| `app/includes/admin_panel_shell.php` | Role-based sidebar filter: pages without `hat_rolle('mgmt') || hat_recht(<mapped right>)` are not rendered; categories with zero visible pages are hidden; `titel_für_panel` entry |
| `app/views/admin_pos.php` | Remove Tagesabschluss + Kassenbuch sections and the cash/card session sums in Kassenstatus |
| `app/controllers/admin_pos.php` | Remove `kasse_schliessen` action and `$kassenbuch`/`$sessionSummen` computation |
| `app/includes/pos_session.php` | `pos_session_schliessen(..., bool $nurEigene = true)`, new `pos_session_holen()`, `pos_sessions_offen()`, `pos_session_summen()`, `pos_session_kassenbuch()` helpers |
| `app/sql/cinehausdb.sql` | Idempotent `RolleRecht` seed: role 8 (accounting / Buchhaltung) ← `accounting.view` |

RBAC matrix (server-side truth):

| Principal | `admin_pos` (pos.use) | `admin_accounting` (accounting.view) | POS ledger/closing data |
|---|---|---|---|
| Admin (`mgmt`) | yes | yes (short-circuit) | in accounting only |
| Buchhaltung (PersonalRolle 8) | no | yes | in accounting only |
| Kasse (PersonalRolle 3) | yes | no (403) | not rendered, not loaded |
| Other roles | per their rights | no (403) | — |

## Work Package 4 — cinehaus_control_gui.py service group reassignment

| File | Change |
|---|---|
| `dev_and_test/tools_dev/stack_registry.json` | phpMyAdmin `group: tools → core` (next to MariaDB); Redis entry moved directly after Collabora and `group: identity` added |
| `dev_and_test/tools_dev/cinehaus_control_gui.py` | `SERVICE_GROUP_MAP` fallback: `phpmyadmin → core`, `redis → identity` (matches the registry) |

## Verification steps (per slice)

1. `php -l` on every touched PHP file.
2. Static tests: `python3 -m unittest` over `dev_and_test/tests/test_*static*.py`.
3. Stack tests: `python3 -m unittest dev_and_test/tests/test_stack_model.py dev_and_test/tests/test_stack_executor.py`.
4. `python3 dev_and_test/tools_dev/code_audit.py` (repo style/secret gate).
5. `python3 <templates>/scripts/audit/secret_scanner.py` (template secret scanner, if runnable).
6. RBAC checks by grep: route map entry, nav filter, no ledger SQL left in `admin_pos` controller.
