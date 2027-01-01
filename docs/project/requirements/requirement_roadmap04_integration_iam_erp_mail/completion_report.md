# Completion Report — Roadmap 04: Integration, IAM, ERP & Mail Architecture (Rev. 122)

> Scope delivered in this wave: **Wave 1 (P1, F-108/F-120/F-135/F-119/F-110/F-112/F-115/F-116)
> + Wave 2 (P2, F-103/F-106/F-107/F-111/F-113/F-114/F-118/F-131)**.
> Wave 3 (P3, F-104/F-105/F-109/F-117/F-121..F-130/F-132..F-136) remains queued.

## 1. Core architecture (non-negotiable requirements)

| Requirement | Status | Where |
|---|---|---|
| Unified 4-key non-throwing contract `['ok','data','error','disabled']` | Done | `app/includes/integration_contract.php`, `integration_guard()` (+`disabled` key), `erp_client.php` |
| Disabled integration → immediate `['ok'=>false,'disabled'=>true,'error'=>'Integration disabled']`, no network call | Done | `integration_result_disabled()` + guards in every new client wrapper |
| All integrations optional (zero-flag Operation) | Done | `integrations.json` (25 flags incl. new `collabora`, `hw_telemetry`, `stalwart`), all-off fixture, graceful disabled states in all new admin pages |
| OpenLDAP read-only enforcement + CI gate (F-108) | Done | `dev_and_test/e2e/test_ldap_readonly.py`, `dev_and_test/tests/e2e_ldap_ro.sh` (ADD/MODIFY/DELETE must return result 50) |
| Core-only contract gate (F-120) | Done | `dev_and_test/tests/test_integration_contract_static.py`, `dev_and_test/tests/fixtures/integrations-all-off.json`, wired into `quality_gate.sh` |
| Credential drift check (F-135) | Done | `dev_and_test/tools_dev/check_credential_drift.py` (credentials/*.md ↔ credentials.json ↔ ldap/generated LDIF; no secret in root .env.example), wired into `quality_gate.sh` |

## 2. Schema (Rev. 122 block in `app/sql/cinehausdb.sql`)

New tables (guarded, idempotent): `sync_logs`, `idempotency_keys`, `device_tokens`,
`external_health_checks`. New mail template seeds (`order_confirmation`,
`ticket_issued`, `cancellation` DE/EN in `document_templates`). New permission
keys seeded: `mail.manage`, `office.manage`, `finance.manage`, `sim.manage`.

## 3. Routes delivered (13, all wired enum + title + RBAC + admin shell + page)

| Feature | Route | Permission | Files |
|---|---|---|---|
| F-119 | `admin_integrations` | `system.manage` | controller/view/page + `includes/integrations_schema.php` |
| F-110 | `admin_dolibarr_sync` | `erp.manage` | controller/view/page + `includes/sync_log.php` |
| F-112 | `admin_invoiceninja_sync` | `erp.manage` | controller/view/page |
| F-115 | `admin_mail_templates` | `mail.manage` | controller/view/page + `includes/mail_template_engine.php` (runtime SMTP/mail_sim toggle in `mail.php`) |
| F-116 | `admin_mail_outbox` | `mail.manage` | controller/view/page (list, failure reasons, resend) |
| F-103 | `admin_iam_roles` | `iam.manage` | controller/view/page (ou=roles ↔ RBAC mapping, drift, read-only pull) |
| F-106 | `admin_sso_telemetry` | `sso.manage` | controller/view/page |
| F-107 | `admin_nc_status` | `nextcloud.manage` | controller/view/page |
| F-111 | `admin_fanshop_mirror` | `erp.manage` | controller/view/page + `includes/idempotency_guard.php` |
| F-113 | `admin_invoice_trigger` | `erp.manage` | controller/view/page |
| F-114 | `admin_mailbox_lifecycle` | `mail.manage` | controller/view/page |
| F-118 | `admin_erp_cache` | `erp.manage` | controller/view/page (TTL inspect + force invalidate) |
| F-131 | `admin_device_tokens` | `api.manage` | controller/view/page + `includes/device_tokens.php` |

## 4. Verification (run in ACT MODE)

- `python3 dev_and_test/tools_dev/check_credential_drift.py` → **F-135 PASS**
- `python3 -m unittest dev_and_test.tests.test_integration_contract_static` → **6/6 OK** (incl. all 13 routes wired)
- `python3 -m py_compile` on all new Python files → ok
- `bash -n dev_and_test/tests/e2e_ldap_ro.sh` → ok
- Brace/paren tokenizer scan over all new PHP files → balanced
- `php -l` and the Docker-based gates (`quality_gate.sh`, `e2e_core_only.sh`,
  `e2e_ldap_ro.sh` against the live stack) — `UNVERIFIED:` PHP is not installed
  on the workstation; run them on the dev stack / CI.
- Pre-existing unittest failures (149F/40E) are legacy assertions against
  removed doc paths (`docs/04_status_and_history/…`, `app/cli/…`) — none
  reference Rev. 122 files.

## 5. Remaining: Wave 3 (queued)

F-104, F-105, F-109, F-117, F-121, F-122, F-123, F-124, F-125, F-126, F-127,
F-128, F-129, F-130, F-132, F-133, F-134, F-136 — follow the same vertical
slice pattern (Backend Contract → DB/Service → Controller/API → Admin UI → Test).
DB groundwork for F-133 already exists (`external_health_checks`).
