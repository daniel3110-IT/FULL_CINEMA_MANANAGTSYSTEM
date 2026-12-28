# Code style guide (Rev. 39)

> **Single source of truth** for code style. Agent short form (same rules, condensed):
> [`../guidelines/CODING_GUIDELINES.md`](../../architecture/guidelines/CODING_GUIDELINES.md) — if the two disagree, this file wins.
> Until Rev. 38 the rules were
> spread over `AGENT.md` §4, `CHANGELOG_AND_MIGRATION.md` §1.2 and a partial
> `dev_and_test/tools_dev/code_audit.py`; some of them contradicted each other. This file
> consolidates them and is enforced by `dev_and_test/tools_dev/code_audit.py` + the machine
> configs (`.editorconfig`, `phpcs.xml.dist`, `ruff.toml`).

## 1. General rules (all languages)

| Rule | Value |
|---|---|
| Indentation | 4 spaces (PHP/Python/YAML/Shell), no tabs |
| Line length | ≤ 120 characters |
| Encoding | UTF-8, LF line endings |
| Files | final newline, no trailing whitespace |
| Language of identifiers | DB columns **German (frozen)**; new PHP/Python functions may be German like their neighbours; **new user-facing labels English** (UI-8) |
| Secrets | only via env (`.env` / `dev_and_test/docker_containers/.env`); never in code, SQL, LDIF or docs (exception: fictional demo values in `test_credentials.md`) |
| Dependencies | none beyond PHP stdlib/extensions, Python stdlib + `customtkinter`, no CDNs |

## 2. PHP (8.5, no framework, no Composer)

```php
<?php
declare(strict_types=1);
```

* **DB access:** new code uses `pdo()` with prepared statements:
  `pdo()->prepare('… WHERE x = ?')->execute([$v]);`. The `db()` mysqli shim is
  legacy-only; do not add new `bind_param` code.
* **Output:** always `e($value)` (HTML escaping). Never echo raw request data.
* **Forms:** `csrf_token()` hidden field + `csrf_verify($_POST['csrf_token'])`.
* **Auth:** `requireRolle('mgmt')` or `requireRecht('key')` on every protected
  page; page→permission mapping in `seiten_recht_map()`.
* **State changes:** call `audit('aktion', 'objekt', 'detail')`.
* **Clients** (LDAP, Nextcloud, mail, payments, docker proxy) return
  `['ok' => bool, 'data' => mixed, 'error' => string]` and **never throw**.
  Guard external calls with `integration_guard('name')`.
* Docblocks: `@param` / `@return` with array shapes
  (`array{ok:bool,data:mixed,error:string}`) – no PHPDoc inheritance magic.
* SQL: keywords upper case, one clause per line, identifiers in backticks.

Lint gate: `php -l <file>` (PHP 8.5) + `phpcs.xml.dist` (PSR-12, lines ≤ 120).

## 3. Python (3.11+, stdlib + customtkinter)

* Type hints on public functions; `from __future__ import annotations`.
* `subprocess` without `shell=True`; never `import docker`, never
  `/var/run/docker.sock`, never `privileged:` in compose.
* GUI code: worker threads + `after()` for UI updates (no blocking calls).
* Pure logic lives in testable modules (`dev_and_test/tools_dev/stack_model.py`).

Gate: `python3 -m py_compile`, `python3 -m unittest discover -s tests`, `ruff`.

## 4. Shell

```bash
#!/usr/bin/env bash
set -euo pipefail
```

* Quote all variables (`"$var"`), no `cd` without `|| exit`.
* `docker compose` flags: **global options before the subcommand**.
* Secrets from `.env` via `set -a; . ./.env; set +a`, never `export` globally.

Gate: `bash -n <script>` (shellcheck recommended).

## 5. YAML / Compose

* No tabs; 2-space indent; anchors for repeated blocks (`x-logging`).
* Pin image tags (no `:latest`), bind published ports to `127.0.0.1`.
* Rev. 49: Mailcow entfernt (kein externer Mail-Stack mehr).

Gate: `docker compose config --quiet` + `python3 dev_and_test/tools_dev/code_audit.py`.

## 6. SQL

* One consolidated, idempotent file: `app/sql/cinehausdb.sql`
  (`CREATE TABLE IF NOT EXISTS`, guarded ALTERs via `information_schema`).
* Seeds: `INSERT IGNORE` with explicit IDs inside documented ranges.
* No DDL for the app user – schema import runs as root.

## 7. Tests & commits

* Test scripts in `dev_and_test/tests/`, data bands documented in the file header.
* Commit format: `rev39(<TASK-ID>): <imperative title>` – one commit per task.
* Definition of Done: acceptance command green, `php -l`/`bash -n`/`py_compile`,
  `code_audit.py` exit 0, `git diff --stat` within the card scope.

## 8. Documentation

* One topic → one primary file (`docs/README.md` index is authoritative).
* Mermaid for diagrams; keep tables instead of prose where possible.
* Update `docs/reference/status_history/current_state.md` at every milestone.
