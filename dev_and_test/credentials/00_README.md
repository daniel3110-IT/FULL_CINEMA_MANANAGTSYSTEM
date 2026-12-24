# `dev_and_test/credentials/` — Canonical Dev/Test Credentials (Rev. 60C)

> **Fictional test/demo data only** — committed by design (Rev. 24 policy).
> Machine secrets live exclusively in the gitignored `.env` (template: `.env.example`).
> **Production boundary:** `dev_and_test/` is never shipped or imported into Production;
> production images/mounts include `app/` only.

## Files

| File | Content |
|---|---|
| `01_ldap_accounts.md` | LDAP server, bind DNs, bootstrap users, groups, ports |
| `02_app_accounts.md` | Website accounts (admin, staff, demo RBAC, archive, media) |
| `03_rbac_matrix.md` | Role → permission expectations incl. `pos.use` / `links.*` (Rev. 60) |
| `04_seed_data.md` | Seed commands, vouchers, pricing/loyalty/QR defaults |
| `05_pos_simulation.md` | POS test scenarios (Bar/Karte, terminal state file) |
| `credentials.json` | Machine-readable source for scripts/containers |
| `env_test.example` | Test environment template (no real secrets) |

## Import contract

- Scripts/containers read **only `credentials.json`** (`schema_version: 1`).
- Markdown files are for humans; keep them in sync with the JSON.
- Example (Python):

```python
import json
creds = json.load(open("dev_and_test/credentials/credentials.json", encoding="utf-8"))
```

- Example (PHP):

```php
$creds = json_decode((string)file_get_contents(__DIR__ . '/dev_and_test/credentials/credentials.json'), true);
```

## Append rule (new fixtures)

1. Add a new file `06_<topic>.md` for human docs.
2. Add a new top-level key to `credentials.json` (never rename existing keys).
3. Append one row to the Files table above.
4. Bump `schema_version` only on breaking changes (ask the human first).

## Production exclusion

- `dev_and_test/` is Dev/Test only — excluded from handover packages.
- Test accounts/seeds must not exist in Production (rotate all credentials before go-live).
- Legacy monolith `test_credentials.md` (repo root) stays as pointer; its body remains
  valid for historical reference until trimmed.
