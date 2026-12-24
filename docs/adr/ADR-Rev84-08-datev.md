# ADR-Rev84-08 — Existing DATEV/CSV export stack extended (D8)

- **Status:** Accepted (2026-12-24)
- **Decision:** extend `accounting_timelog_export.php` + `cli/payroll_export.php` (+ `payroll_rules.php`); no new dependencies or export frameworks.
- **Consequence:** payroll CSV adds surcharge-minute columns and cost centers; DATEV XML automatically carries the new row fields.
