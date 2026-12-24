# QA Release Checklist

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** QA / Release Lead

## Executive Summary
Checklist applied before any slice/release is signed off. Every box must be ticked with
evidence, or explicitly marked `UNVERIFIED` with the reason (e.g. host gate, shell outage).

## 1. Static Gates
- [ ] `python3 dev_and_test/tools_dev/code_audit.py` → exit 0
- [ ] `python3 dev_and_test/tools_dev/php_lint_fallback.py kino` → 0 findings
- [ ] (if PHP CLI present) `php -l` on changed PHP files → no syntax errors
- [ ] No hex values outside `tokens.css` (component CSS scan)

## 2. Unit / Integration
- [ ] `python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py'` → all ok
- [ ] `python3 -m unittest discover -s dev_and_test/tests -p 'test_pos_payment_simulator.py'` → 10 ok
- [ ] `bash dev_and_test/tests/quality_gate.sh` → green
- [ ] Schema re-import twice: `sudo mariadb -u root < app/sql/cinehausdb.sql` → idempotent

## 3. Runtime Smoke (S1–S5)
- [ ] S1: both panel UIs render `<aside>` + `#ki-leiste`; stats filters + collapse; receipts preview/layout persist
- [ ] S2: `kasse` → `admin_pos` 200; seat hold row in `Sitzsperre`; Bar (change) + Karte (ok/reject/timeout)
- [ ] S2: `kunde`/anon → 403; `admin_pos_config` mgmt-only
- [ ] S3: `admin_external_links` CRUD; `admin_saas_links` gating matrix (admin/dkrause/lbergmann/kunde)
- [ ] S4: `credentials.json` parses; GUI `--self-check`; `--set-pos-bar reject` round-trip
- [ ] S5: `docker compose --profile sim up -d pos-simulator`; `/health`; card approved; cash change 701

## 4. Docs & Hygiene
- [ ] `09_Testing_QA_and_Operations/04_implementation_status_tracker.md` updated (new section)
- [ ] Task checklist ticked only after gates pass
- [ ] No secrets in repo; credentials are fictional (`dev_and_test/credentials/`)
- [ ] Relative links resolved (Master README TOC + cross-refs)
- [ ] No Git commands executed by AI; handover package excludes `dev_and_test/` + `services/`

## 5. Sign-off Template
```text
Revision: Rev. XX  ·  Slice: Sx  ·  Date: YYYY-MM-DD
Gates: code_audit=PASS/FAIL · php_lint=PASS/FAIL · unittest=n/n ok · quality_gate=PASS/FAIL
Runtime: smoke=PASS/UNVERIFIED(reason) · container=PASS/UNVERIFIED(reason)
Approved by: <role>            Open points: <list or none>
```

## Cross-References
- [Testing strategy](./01_testing_strategy.md) · [Runbooks](./03_runbooks_and_monitoring.md)
- [Implementation tracker](./04_implementation_status_tracker.md)
