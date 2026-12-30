> **⚠️ MOVED (2026-12-28):** canonical copy now at
> [`../02-architecture/coding-guidelines.md`](../coding-guidelines.md).
> Content below is a frozen copy kept for link compatibility — edit the new file.


# CODING_GUIDELINES.md — Hard rules for AI-written code

> Condensed, gate-checked subset of
> [`archive/architecture_v2/07_code_style_guide.md`](../../archive/architecture_v2/07_code_style_guide.md)
> (canonical) and the machine configs (`.editorconfig`, `phpcs.xml.dist`, `ruff.toml`).
> If this file and the style guide disagree → style guide wins, fix this file.
> Long-form rationale (German): [`CODE_GUIDELINES.md`](CODE_GUIDELINES.md).
> Rev. 39 · 14.12.2026.

## 1. Universal rules

| Rule | Value |
|---|---|
| Indentation / width | 4 spaces, no tabs · ≤ 120 columns |
| Encoding | UTF-8, LF, final newline, no trailing whitespace |
| PHP header | `<?php` + `declare(strict_types=1);` |
| Language | code, comments, commits, docs = **English**; new user-facing labels English |
| Frozen exceptions | DB column/table names (German), existing German function names, quoted UI labels |
| Secrets | env only (`.env`, `dev_and_test/docker_containers/.env`); never in code, SQL, LDIF, docs or tests |
| Dependencies | none beyond PHP stdlib/extensions, Python stdlib + `customtkinter`; no CDN, no bundler |
| Dead code | delete it — no commented-out blocks, no "reserved for later" |
| Copy-paste | a second usage → extract a helper in `includes/` (once), not a third copy |

## 2. Per-language quick rules

| Lang | Do | Never |
|---|---|---|
| PHP | `pdo()->prepare('… WHERE x = ?')->execute([$v])` · `e($v)` for output · `csrf_token()`+`csrf_verify()` · `requireRolle`/`requireRecht` · `audit()` on writes | new `bind_param` code (shim is legacy), raw `echo $_GET[…]`, `die('detail')`, `error_reporting` fiddling |
| Python | type hints on public functions, `from __future__ import annotations`, pure logic in testable modules (`dev_and_test/tools_dev/stack_model.py`) | `shell=True`, `import docker`, `/var/run/docker.sock`, blocking calls on the GUI thread |
| Shell | `#!/usr/bin/env bash` + `set -euo pipefail`, quote every variable, compose flags **before** the subcommand | global `export`, `cd` without an explicit exit guard, unquoted globs |
| SQL | one idempotent file `app/sql/cinehausdb.sql`, `CREATE TABLE IF NOT EXISTS`, guarded `ALTER` via `information_schema`, `INSERT IGNORE` with fixed ID bands | a second SQL/migration file, DDL from app code, unknown ID ranges |
| YAML/Compose | 2-space indent, anchors for repeated blocks, pinned image tags, published ports on `127.0.0.1` | `:latest`, `privileged:`, tabs |
| JS/CSS | vanilla ES modules, `ch-*` classes, tokens from `tokens.css` | framework, bundler, inline style stacks |

## 3. Where new code goes

| Intent | Target |
|---|---|
| New page/route | `app/pages/<route>.php` + `case` in `enum Seite` (`app/index.php`) + `seiten_recht_map()` entry |
| Shared logic used ≥ 2× | `app/includes/<domain>.php` (e.g. `voucher.php`, `poster.php`) |
| New REST endpoint | `app/api/index.php` (`case '<name>'`) + `app/api/openapi.yaml` |
| Ops/seed task | `dev_and_test/tes_seed/<verb>_<object>.php`, register in `seed_all.php` if it seeds |
| Asset generation | `app/tools/generate_*.php` / `*.py` |
| Schema/seed data | `app/sql/cinehausdb.sql` (append to the matching block) |
| Dev tooling | `tools/` (Python) |
| Test | `dev_and_test/tests/<type>_<scope>.{sh,php,py}` |

## 4. Error handling & external calls

```php
$res = ldap_client()->suche($filter);            // never throws
if (!$res['ok']) { error_log('[ldap] ' . $res['error']); /* degrade, keep page alive */ }
```

- Client contract: `['ok'=>bool,'data'=>mixed,'error'=>string]`, timeout ≤ 3 s, no exceptions, no `die()`.
- Guard integrations with `integration_guard('<name>')` — OFF means no network call at all.
- User-visible errors: generic message; details go to `error_log()` (never to the browser).
- DB failures: let `PDOException` bubble to the front controller; wrap multi-step writes in a transaction.
- Never swallow an error silently — log it, then degrade.

## 5. Modularity & size limits (soft limits — flag if exceeded)

| Unit | Target | Over limit → |
|---|---|---|
| Function | ≤ 40 lines, one job, ≤ 3 params | extract helper |
| Page file | ≤ 600 lines | move logic to `includes/` |
| Include file | ≤ 700 lines | split by domain |
| Query | explicit columns, ≤ 2 joins | helper function instead of inline SQL |
| Comment | explains **why**, never **what**; `// Rev. N: reason` | delete |

## 6. Security checklist (every change touching input or output)

- [ ] SQL: prepared statement only (`?` placeholders)
- [ ] Output: `e()` on every DB/request value (including attributes and JS strings)
- [ ] POST: `csrf_token()` field + `csrf_verify($_POST['csrf_token'])`
- [ ] Access: `requireRolle()` / `requireRecht()` before any output
- [ ] Path/upload: whitelist extension + `basename()`, never concatenate user input
- [ ] No secret printed, logged, committed or echoed back
- [ ] Write action: `audit('aktion','objekt','detail')`

## 7. Anti-over-engineering (do not)

- No new abstraction layer, repository pattern, DI container, event bus or "manager" class for one call site.
- No helper file for a single consumer, no generic util module, no config for a value that never changes.
- No defensive `try/catch` around code that cannot throw; no duplicate validation on both sides.
- No refactor outside the task scope; no renamed symbols inside a bug-fix diff.
- No speculative flags, "future" parameters or unused getters.

## 8. Known legacy exceptions (leave as-is unless the task says otherwise)

`db()` mysqli shim · German identifiers and function names · `.sitzplan` / `.sitz` CSS classes ·
payment provider id `kreditkarte`, config keys `sim_kreditkarte_url`, `beleg_mail_aktiv`, `beleg_pdf_aktiv` ·
German route alias map in `app/index.php` · German admin UI labels · the 2 known smoke deviations (seat data).

## 9. Gates & commits

```bash
php -l <file> ; bash -n <script> ; python3 -m py_compile <file>
python3 dev_and_test/tools_dev/code_audit.py                     # must exit 0
phpcs --standard=phpcs.xml.dist <file>          # optional, if installed
ruff check <file>                               # optional, if installed
```

Commit: `revN(<TASK-ID>): <imperative title>` — one commit per task, no drive-by changes.
Full DoD: [`../../AGENT.md`](../../../AGENT.md) §8.

## 10. Rev. 53 helper rules (mandatory)

- Seat state: use `sitz_sperren()` / `sitz_entsperren()` / `gesperrte_sitze_holen()` (`includes/seats_lock.php`); never write `Sitzsperre` directly from a page.
- Ticket prices: only via `dynamischen_preis_berechnen()` (`includes/pricing_rules.php`); never hardcode prices in views.
- Loyalty: grants via `punkte_gutschrift()`, redemption via `punkte_abzug()`; never update `TreuePunkteGuthaben` outside `includes/loyalty.php`.
- QR payloads: `qr_payload_erzeugen()` / `qr_payload_pruefen()` (`includes/qr_ticket.php`); key via `secret_schluessel()` — fail-closed without `KINO_SECRET_KEY`.
- New admin pages: register in the `Seite` enum (`app/index.php`), `seiten_recht_map()` (`includes/auth.php`), `$adminShellRoutes`, and add the MVC trio (page/controller/view).


## 11. Rev. 55 helper rules (mandatory)

- Loyalty redemption: validate with `punkte_guthaben()` then deduct via `punkte_abzug()`; never touch `TreuePunkteGuthaben` directly.

## 12. Rev. 57 — single-tenant cleanup (removed)

The Rev. 55/56 analytics, AI-forecasting, multi-tenant and staff-shift helpers were removed in Rev. 57. Do not reference `includes/analytics.php`, `includes/forecasting.php`, `includes/tenant.php`, `includes/shifts.php`, `admin_analytics`, `admin_forecasting`, `admin_tenant`, `admin_shifts`, `analytics.view`, `forecasting.view`, `tenant.manage` or `shifts.manage` — they no longer exist.
