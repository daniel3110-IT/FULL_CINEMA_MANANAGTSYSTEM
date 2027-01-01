# output_test — E2E System Audit Artifacts (2027-01-01)

> Read-only end-to-end audit of the CINEHAUS Dev/Test environment against `/docs`.
> No application source code, UI, or database was modified. Everything below is audit output.

## Start here

1. [`00_MASTER_AUDIT_SUMMARY.md`](00_MASTER_AUDIT_SUMMARY.md) — consolidated result, top findings
2. [`phase1/PHASE1_EXECUTION_REPORT.md`](phase1/PHASE1_EXECUTION_REPORT.md) — Phase 1: every account × every surface login matrix + browser login proofs
3. [`phase2/DEFECT_REPORTS.md`](phase2/DEFECT_REPORTS.md) — Phase 2: dedicated defect & deviation reports with reproductions
4. [`soll_ist_gap_analysis/04_findings_matrix.md`](soll_ist_gap_analysis/04_findings_matrix.md) — all findings F-01…F-22 (severity + evidence)
5. [`account_coverage_matrix.md`](account_coverage_matrix.md) — every documented account: tested / result
6. [`interaction_audit/00_INTERACTION_AUDIT_SUMMARY.md`](interaction_audit/00_INTERACTION_AUDIT_SUMMARY.md) — autonomous discovery + 51 executed interactions + workflow tests
7. Per-system reports: `01_public_web/SYSTEM_REPORT.md` … `08_dolibarr/SYSTEM_REPORT.md`

## Directory map

```
output_test/
├── 00_MASTER_AUDIT_SUMMARY.md        consolidated audit result
├── README.md                         this index
├── 01_public_web/                    Public Web (8081)
│   ├── SYSTEM_REPORT.md
│   ├── screenshots/<account>/*.png   every step has a paired screenshot
│   ├── e2e_logs/walkthrough_<account>.md   1:1 step ↔ screenshot logs
│   └── reports/walkthrough_<account>.csv   machine-readable step rows
├── 02_management/                    Management Center (8098) — accounts: super_admin, qa01, qa02
├── 03_pos_kiosk/                     POS Kiosk (8099)
├── 04_cinemacontrol_web/             CinemaControl WEB (8100)
├── 05_kino_display/                  Kino-Display (8101) + screenshots/root/ (pairing screen)
├── 06_nextcloud/                     Nextcloud (8080)
├── 07_invoice_ninja/                 Invoice Ninja (8093)
├── 08_dolibarr/                      Dolibarr (8092)
├── soll_ist_gap_analysis/
│   ├── 01_ui_ux_deficiencies.md      UI/UX + interactive-map findings
│   ├── 02_missing_features.md        missing/unfinished features vs docs
│   ├── 03_environment_backoffice_issues.md
│   ├── 04_findings_matrix.md         F-01…F-21 master register
│   ├── route_status_matrices.md      auto-generated route × account HTTP matrix
│   └── runtime_anomalies.md          auto-generated anomaly list
├── interaction_audit/                autonomous discovery + executed interactions (pass 2)
│   ├── 00_INTERACTION_AUDIT_SUMMARY.md
│   ├── inventory_<system>_<account>.csv   every interactive element per page
│   ├── interaction_plan.json         curated safe-action plan
│   ├── interactions_<system>_<account>.md 51 executed interactions (1:1 shots)
│   ├── workflows.md / workflow_fixups.md  E2E workflow tests (fake data)
│   └── shots/*.png                   interaction + workflow screenshots
├── logs/
│   ├── batch_walkthrough.log         main walkthrough batch log
│   ├── batch_stage2.log / batch_stage3.log
│   ├── login_sweep_ldap.csv / _summary.md     253/253 LDAP logins OK
│   ├── login_sweep_app.csv           username sweep (1 ok / 12 fail → lockout guard)
│   ├── login_sweep_app_email.csv     e-mail sweep part 1
│   ├── login_sweep_app_email_part2.csv  e-mail sweep part 2 (after lockout window)
│   ├── surface_probes.md             display root / pos route / API probes
│   └── …
└── scripts/
    ├── cdp.py                        stdlib RFC6455 CDP client (no deps)
    ├── audit_lib.py                  system/account/route inventory
    ├── run_walkthrough.py            login → route sweep → logout + 1:1 screenshots
    ├── run_batch.sh / run_stage2.sh / run_stage3.sh
    ├── run_login_sweep.py            HTTP login sweep (LDAP + app)
    ├── run_email_sweep.py / run_email_sweep2.py
    ├── run_third_party.py            Nextcloud / Invoice Ninja / Dolibarr audit
    ├── probe_surfaces.py             extra surface probes
    ├── analyze_results.py            matrices + anomalies generator
    └── gen_system_reports.py         per-system SYSTEM_REPORT.md generator
```

## 1:1 screenshot protocol

Every step in every `e2e_logs/walkthrough_*.md` row references exactly one screenshot file
(`screenshots/<account>/<NNNN>_<name>.png`). Login page, filled form, submit result,
every visited route and the logout are each logged and paired. Step tables contain:
Step · Action · URL · HTTP status · Screenshot link · Notes (title, links, forms,
details, overflow px, console errors).

## Reproduction

```bash
# Chrome with CDP (headless)
/opt/google/chrome/chrome --headless=new --remote-debugging-port=9333 --no-sandbox \
  --disable-dev-shm-usage --user-data-dir=/tmp/chrome_audit_profile about:blank &

cd output_test/scripts
python3 run_walkthrough.py --system 01_public_web --account Test   # one walkthrough
bash run_batch.sh                                                  # full batch
python3 run_login_sweep.py all                                     # HTTP sweeps
python3 run_third_party.py                                         # NC/IN/Dolibarr
python3 analyze_results.py && python3 gen_system_reports.py       # regenerate reports
```

Constraints kept: no source-code edits, no DB writes, no data seeding; outputs only in `output_test/`.
