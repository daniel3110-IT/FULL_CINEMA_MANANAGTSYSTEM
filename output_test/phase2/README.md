# Phase 2 — Exhaustive Soll-Ist Gap, Software Comparison & Defect Reports

> All Phase 2 deliverables live in this folder and in `soll_ist_gap_analysis/`.
> Every entry references its step-by-step evidence screenshots inside `output_test/`.

## Phase 2 artifact index

| Artefact | Content |
|---|---|
| [`DEFECT_REPORTS.md`](DEFECT_REPORTS.md) | Dedicated defect & deviation reports D-01…D-16 with reproduction steps, expected vs. actual, evidence screenshots |
| [`../soll_ist_gap_analysis/01_ui_ux_deficiencies.md`](../soll_ist_gap_analysis/01_ui_ux_deficiencies.md) | UI/UX + interactive-map comparison against `/docs/interactive_map/` + `site_and_facility/` |
| [`../soll_ist_gap_analysis/02_missing_features.md`](../soll_ist_gap_analysis/02_missing_features.md) | Missing/unfinished features vs `/docs` (groups, maintenance, refunds, shifts, deactivation, ad slots, Phase II plan) |
| [`../soll_ist_gap_analysis/03_environment_backoffice_issues.md`](../soll_ist_gap_analysis/03_environment_backoffice_issues.md) | Stability, integrations, backoffice data (Nextcloud · Invoice Ninja · Dolibarr) |
| [`../soll_ist_gap_analysis/04_findings_matrix.md`](../soll_ist_gap_analysis/04_findings_matrix.md) | Master register F-01 … F-21 (severity · Soll per docs · Ist · evidence) |
| [`../soll_ist_gap_analysis/05_native_software_comparison.md`](../soll_ist_gap_analysis/05_native_software_comparison.md) | Native feature comparison for Nextcloud / Invoice Ninja / Dolibarr (capabilities, modules, gaps) |
| [`../soll_ist_gap_analysis/route_status_matrices.md`](../soll_ist_gap_analysis/route_status_matrices.md) | Route × account HTTP matrix (auto-generated) |
| [`../soll_ist_gap_analysis/runtime_anomalies.md`](../soll_ist_gap_analysis/runtime_anomalies.md) | Non-200 statuses, console errors, overflow (auto-generated) |
| [`../01_public_web/SYSTEM_REPORT.md`](../01_public_web/SYSTEM_REPORT.md) … `../08_dolibarr/SYSTEM_REPORT.md` | Per-system reports with verdicts |

## Severity legend
S1 blocker · S2 broken feature · S3 degraded/tech-debt · S4 nit

## Quick summary of defect classes (details in DEFECT_REPORTS.md)
- **S2:** D-01 maintenance CSRF 400 · D-02 UI logout → authentik DNS error · D-03 admin_craft 404/405 ·
  D-04 14 username logins rejected · D-05 eva.testadmin rejected · D-06 archive credentials fail ·
  D-07 Invoice Ninja local admin missing (SSO workaround)
- **S3:** D-08 facility_map collapsed · D-09 no home ad slot · D-10 DOM weight · D-11 surface routes 404 ·
  D-12 qa01/qa02 99/100 routes · D-13 member 403 non-member · D-15 Phase II 21/26 open · D-16 CineClub doc drift
- **S4:** D-14 console errors on 4xx pages
