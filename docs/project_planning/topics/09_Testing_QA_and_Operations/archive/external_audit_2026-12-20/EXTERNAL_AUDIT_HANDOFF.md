# EXTERNAL_AUDIT_HANDOFF — Audit package entry point (Rev. 56)

> **Status:** delivered · **For:** external security/architecture audit · **Date:** 20 Dec 2026
> Project: `FULL_CINEMA_MANANAGTSYSTEM` · Language: English · Fictional test data only (`test_credentials.md`)

## 1. What this package contains

| File | Purpose |
|---|---|
| `EXTERNAL_AUDIT_HANDOFF.md` | This entry point: scope, inventory, audit instructions |
| `CODE_METRICS_2026-12-20.md` | Measured code metrics (dated 20.12.2026) |
| `SECURITY_POSTURE.md` | Security controls, findings register (S-1..S-8), hardening Rev. 53-56 |
| `VERIFICATION_EVIDENCE.md` | Verification runs and captured results (Rev. 53-56) |
| `CHAT_EXPORT_REV53-56.md` | AI-assisted development chat export (summarised transcript) |
| `FEATURE_MATRIX_REV56.md` | Feature status matrix after Rev. 56 |
| `../IMPLEMENTATION_STATUS.md` | Living implementation tracker (existing; sections Rev. 53-56) |

## 2. Scope and ground rules

- Stack: PHP 8.5 + MariaDB 11.4, Apache mod_php; no framework, no Composer, no build step, no CDN.
- Single idempotent schema: `kino/sql/cinehausdb.sql` (guarded ALTERs via `information_schema`, `INSERT IGNORE` seeds).
- Entry points: `kino/index.php` (62 routes, `enum Seite`), `kino/api/index.php` (26 GET endpoint cases), `kino/cli/*.php` (25).
- Secrets live only in `.env` (gitignored). `test_credentials.md` is intentionally committed and fictional.
- Governance: `docs/architecture/guidelines/` (10 files) and `AGENT.md`.

## 3. Suggested audit path

1. `docs/architecture/guidelines/GUIDELINES.md` — precedence and routing.
2. `docs/architecture/guidelines/CODING_GUIDELINES.md` — hard rules (gate-enforced by `dev_and_test/tools_dev/code_audit.py`).
3. `docs/architecture/guidelines/SECURITY_AUDIT.md` then `SECURITY_POSTURE.md` — controls and register.
4. Spot-check code: `kino/controllers/seats.php` (seat holds + pricing + loyalty + QR), `kino/includes/seats_lock.php`, `pricing_rules.php`, `loyalty.php`, `qr_ticket.php`.
5. Reproduce the gates (see `VERIFICATION_EVIDENCE.md` §1).

## 4. Reproduce the gates (Docker dev stack)

```bash
cd dev_and_test/docker_containers && docker compose up -d --build
bash dev_and_test/tests/smoke.sh http://localhost:8081
python3 dev_and_test/tools_dev/code_audit.py
bash dev_and_test/tests/e2e_admin_shell.sh
bash dev_and_test/tests/e2e_rbac.sh
```

## 5. Known limitations (disclosed)

| Item | Note |
|---|---|
| Multi-tenant | REMOVED in Rev. 57 — single-tenant deployment only; `Mandant` table, `includes/tenant.php` and `admin_tenant` deleted |
| QR scan | Manual payload paste at `?seite=admin_scan`; camera scan not implemented |
| Loyalty | Earn + redemption implemented; no refund clawback |
| AI forecasting | Needs a configured LLM endpoint; degrades to a friendly error without one |
| WOFF2 font | Not generated (TTF 520 KB still served) |
| Smoke baseline | 42 OK without DB client; 2 seat-data deviations are intentional (documented) |
| POS | Read-only KPI window (`admin_pos`); no sales/cash module |

## 6. Disclosure data

- Fictional credentials: `test_credentials.md` (§0 LDAP, §1 web accounts, §9-§12 Rev. 53-56 test data).
- Verification logs summary: `VERIFICATION_EVIDENCE.md`.
- Change history in chat form: `CHAT_EXPORT_REV53-56.md`.
