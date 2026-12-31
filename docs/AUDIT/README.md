# docs/AUDIT/ — Reusable Audit & Screenshot Documentation Suite

> Modular, reusable audit playbook extracted from the 2026-12-30 Management
> Center forensic audit (`output_test/pruefungmanagmnetseite`, emptied after
> verification). English only · every file < 350 lines.

## Files

| File | Purpose |
|---|---|
| [AUDIT_AND_SCREENSHOT_PLAYBOOK.md](AUDIT_AND_SCREENSHOT_PLAYBOOK.md) | Master workflow: server/auth setup, automated screenshot capture (CDP), viewport matrix, console/network error checks, `output_test/<audit_name>/` structure, execution rules |
| [01_DEEP_CODE_AND_UI_CHECKLIST.md](01_DEEP_CODE_AND_UI_CHECKLIST.md) | Standardized deep-code, state/RBAC, performance, accessibility and UI/UX inspection checklist |
| [02_REPORT_AND_MATRIX_TEMPLATES.md](02_REPORT_AND_MATRIX_TEMPLATES.md) | Reusable Markdown report templates (master summary, findings matrix, performance report) + Plan/Act prompt templates |

## Target surfaces

| Surface | URL | Notes |
|---|---|---|
| Public website | http://localhost:8081 | customer pages + public display API (`api_public_display`) |
| Management Center | http://localhost:8098 | `CINEHAUS_APP_MODE=admin`; login `super_admin` (LDAP) |
| CinemaControl Center | http://localhost:8100 | standalone dark shell |
| POS / Kassensystem | http://localhost:8099 | kiosk routes only |
| Kino-Display | http://localhost:8101 | pairs via 6-char code; ads rotation + offline M7 |

## Usage

1. Copy the templates from `02_REPORT_AND_MATRIX_TEMPLATES.md` into a fresh
   `output_test/<audit_name>/` directory.
2. Run the capture pipeline described in the playbook (scripts referenced in §5).
3. Cross-check findings with the checklist, then verify fixes with the dual-pass
   gate (static → runtime → cleanup).
