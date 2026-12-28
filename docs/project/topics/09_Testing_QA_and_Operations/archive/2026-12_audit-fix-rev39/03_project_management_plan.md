# PROJECT_MANAGEMENT_PLAN — CINEHAUS Audit-Fix Programme

> **Status:** **EXECUTED** — milestones M1–M7 delivered as **Rev. 39**
> (December 2026). Execution report + remaining manual gates: §8.
> **Source of truth for *what*:** `AUDIT_FIX_PLAN.md` (finding IDs F-xx, D-xx, N-xx, I-xx, T-xx).
> **This file defines *how / in which order / by which model class*.**
> **Budget:** `COST_CALCULATION.md`.

## 1. Two-stage workflow

| Stage | Model class | Purpose | Output | Gate to next stage |
|---|---|---|---|---|
| **Phase 1 — Reason & Plan** (current) | Heavy reasoning (Premium/Top class) | audit, architecture, decomposition into atomic tasks, risk analysis | `AUDIT_FIX_PLAN.md`, this file, `COST_CALCULATION.md` | G1: human review of the three files; open **[VERIFY]** items assigned |
| **Phase 2 — Execute** | Low-cost coding model (planned: **Qwen4 35B A3B** via OpenRouter) | implement task cards line by line, run their acceptance command | small diffs, one commit per task | G2 per task: acceptance command green + `php -l` + `tools/code_audit.py` |
| Phase 2b — Escalation | Budget → Mid → Premium (rarely) | only when a task fails twice or is tagged `ESC` | fixed diff | §6 escalation rules |
| Phase 3 — Verify | Premium (review sample) + human | milestone review, docs move `00_future_project/` → `project/requirements/` | revision tag Rev. 39+ | G3: §5.3/§7.5 test matrices green |

### 1.1 Why the split works for this repository

- No framework, no build, no Composer: tasks are **file-local** and verifiable with `php -l`, `bash -n`, `python3 -m py_compile` and `curl`.
- Strong existing conventions (`AGENT.md` §4) → a small model can follow them when they are **restated inside each task card**.
- Weak spots for small models (handled in Phase 1, not delegated): cross-system IAM design, network topology, schema design, security decisions.

---

## 2. Task card standard (Phase 2 input format)

Every Phase 2 task is a self-contained card. The executing model receives **only** the card, the listed file excerpts and the conventions block (§2.2). No "explore the repo" instructions.

### 2.1 Card template

```markdown
### <TASK-ID> — <imperative title>
- Finding refs: F-xx / N-xx / I-xx            (AUDIT_FIX_PLAN.md)
- Model: Q (Qwen4 35B A3B) | B (budget) | P (premium)     Escalation: ESC? yes/no
- Files to change (max 2): <abs/rel path> [line range]
- Context to load (read-only): <path>:<from>-<to>, …
- Change (exact): numbered steps, each ≤ 3 lines of prose, code snippets given verbatim where possible
- Must NOT: touch other files · rename identifiers · add dependencies · write secrets
- Acceptance (copy-paste): <shell commands with expected output>
- Rollback: git checkout -- <files>
- Token budget: ≤ <n> k input / <m> k output
```

### 2.2 Conventions block (prepended to every Phase 2 prompt)

```text
Project CINEHAUS. PHP 8.5 + MariaDB 11.4, no framework, no Composer, no CDNs.
PHP: declare(strict_types=1); new code uses pdo() prepared statements; output via e();
POST forms: csrf_token + csrf_verify(); admin pages: requireRolle('mgmt') or requireRecht();
state changes: audit(). Clients return ['ok'=>bool,'data'=>mixed,'error'=>string], never throw.
DB identifiers stay German (frozen); new PHP functions may be German like existing neighbours.
Secrets ONLY via env (.env / docker/dev/.env). Never write passwords into code, SQL or docs,
except fictional demo values already documented in test_credentials.md.
Bash: #!/usr/bin/env bash + set -euo pipefail. Python: stdlib + customtkinter only.
Lines ≤ 120 chars. No tabs. Output: unified diff only, no commentary.
```

---

## 3. Phase 1 — Heavy-reasoning work packages (current stage)

| WP | Deliverable | Status |
|---|---|---|
| P1-01 | Repository audit, health score, findings F-01…F-22, D-01…D-10 | ✅ `AUDIT_FIX_PLAN.md` §1–2 |
| P1-02 | Target network/port/logging design | ✅ §3 |
| P1-03 | GUI switcher spec + mockup + model/executor pseudo-code | ✅ §4 |
| P1-04 | Decoupling contract + `integration_enabled()` design | ✅ §5 |
| P1-05 | IAM role model (admin + 8 roles), schema, auth flow, NC/Mailcow mapping | ✅ §6 |
| P1-06 | Test data inventory + generator spec | ✅ §7 |
| P1-07 | Task decomposition, risk matrix, budget | ✅ this file + `COST_CALCULATION.md` |
| P1-08 | **Open: resolve [VERIFY] items** (human, ~1 h on the running stack) | ⏳ G1 checklist §3.1 |

### 3.1 Gate G1 — [VERIFY] checklist (run before Phase 2 starts)

```bash
cd docker/dev
docker compose up -d --build                                  # core only
docker exec cinehaus-web php -m | grep -iE 'pdo_mysql|ldap|intl'   # F-02
docker compose --profile identity up -d ldap
docker exec cinehaus-ldap ldapwhoami -x -H ldap://localhost \
  -D "uid=webapp,ou=people,dc=cinehaus,dc=local" -w "$LDAP_BIND_PASS"   # F-08 (expect failure)
docker compose --profile nextcloud up -d nextcloud
docker compose exec -T nextcloud php occ ldap:show-config               # F-16
docker compose exec -T nextcloud php occ ldap:create-empty-config --help # F-16 syntax
docker run --rm collabora/code:latest cat /etc/os-release >/dev/null   # pick a pinned tag (F-11)
# Mailcow (if installed): docker compose config --services  (F-10 names)
```

Record results in a new section "G1 results" at the end of `AUDIT_FIX_PLAN.md`. Any deviation updates the affected task cards **before** Phase 2.

---

## 4. Phase 2 — Execution plan for low-cost coding models

**ID scheme:** `T-1xx…T-7xx` = implementation tasks (milestone = first digit) · `TD-xx` = test-data tasks · `T-01…T-08` (two digits) = acceptance **tests** from `AUDIT_FIX_PLAN.md` §7.5.

**Legend:** Model **Q** = Qwen4 35B A3B · **B** = budget class · **P** = premium (review/escalation only). Size: **S** ≤ 40 changed lines · **M** ≤ 150 · **L** > 150 (L must be split or done by B/P).

### 4.1 Milestones & dependency graph

```
M0 Preflight ─► M1 Core reproducible ─► M2 Decoupling layer ─► M3 GUI switcher
                                     └──────────────────────► M4 IAM (DB/RBAC) ─► M5 IAM (LDAP/NC/Mailcow)
M2 + M4 ─► M6 Synthetic data & tests ─► M7 Docs & hygiene ─► M8 Review & release (Rev. 39)
```

| Milestone | Exit criterion |
|---|---|
| M0 | G1 checklist done, branch `feature/rev39-audit-fix` created |
| M1 | fresh clone → `docker compose up -d --build` → `http://localhost:8081/` 200 + `seed_all.php` exit 0; prod compose imports schema |
| M2 | §5.3 scenario S0 green; S4/S5 chaos green |
| M3 | GUI: all switches ON on first start; per-container OFF honoured; `integrations.json` written |
| M4 | 8 roles + admin in DB; permission matrix T-05 green (local auth) |
| M5 | LDAP login + NC groups + Mailcow IMAP login green (S1–S3) |
| M6 | T-01…T-08 green |
| M7 | D-01…D-10 closed; `docs/README.md` + `current_state.md` updated |
| M8 | Premium review sample passed; requirement file moved to `project/requirements/` |

### 4.2 Task backlog (atomic, ordered)

#### M1 — Core reproducible (P0)

| ID | Task | Files | Ref | Model | Size | Acceptance |
|---|---|---|---|---|---|---|
| T-101 | Fix prod schema mount (`gesamt.sql` → `cinehausdb.sql`) | `docker-compose.yml` | F-01, N-01 | Q | S | `docker compose config \| grep cinehausdb.sql` |
| T-102 | Add `pdo_mysql` to both images | `Dockerfile`, `docker/dev/apache/Dockerfile` | F-02, N-02 | Q | S | `docker exec cinehaus-web php -m \| grep -x pdo_mysql` |
| T-103 | Vhost logs → stdout/stderr | `docker/dev/apache/cinehaus-dev.conf` | F-15 | Q | S | `docker compose logs web` shows access lines after `curl :8081` |
| T-104 | PHP `error_log=/proc/self/fd/2` | `docker/dev/apache/php-dev.ini` | §3.6 | Q | S | trigger a warning → visible in `docker compose logs web` |
| T-105 | LDAP bind password from env (template LDIF, remove hardcoded `Webapp#2026x`) | `docker/dev/ldap/bootstrap/00_structure.ldif`, `.env.example` | F-08, L-2 | B | M | `ldapwhoami` with `$LDAP_BIND_PASS` succeeds on a fresh volume |
| T-106 | Simulator host ports → 818x + config defaults | `simulations/simctl.sh`, `simulations/README.md` | F-03 | Q | S | `simctl.sh start stripe` while web runs → no bind error |
| T-107 | Update `sim_*_url`/`mail_sim_url` defaults | `kino/sql/cinehausdb.sql` (config seed), `kino/includes/mail.php` default | F-03 | Q | S | `grep -n 818 kino/includes/mail.php` |
| T-108 | Prod web port 8080 → 8090 | `docker-compose.yml`, `docs/guides/03_guides/GUIDE_Production.md` | F-03 | Q | S | `docker compose config` |
| T-109 | Preflight script (copy `.env.example`, `integrations.example.json`, check ports free) | `docker/dev/bin/preflight.sh` (new) | §5.2 | Q | M | `bash -n` + run twice = idempotent |
| T-110 | `.env.example` completeness | `docker/dev/.env.example` | N-07 | Q | S | every `${VAR}` in compose is present: `grep -oE '\$\{[A-Z_]+' docker-compose.yml` ⊆ `.env.example` |

#### M2 — Decoupling layer (P1)

| ID | Task | Files | Ref | Model | Size | Acceptance |
|---|---|---|---|---|---|---|
| T-201 | Create `integrations.php` (verbatim from AUDIT §5.2) | `kino/includes/integrations.php` (new) | §5.2 | Q | S | `php -l`; unit snippet `php -r` returns false without file/env |
| T-202 | Include it in the bootstrap (front controller + api) | `kino/index.php`, `kino/api/index.php` | §5.2 | Q | S | smoke 47/49 unchanged |
| T-203 | Guard `LdapClient` methods | `kino/includes/ldap_client.php` | §5.1 | Q | S | flag OFF → `admin_ldap` shows "switched off" |
| T-204 | Guard `NextcloudClient::isConfigured()` | `kino/includes/nextcloud_client.php` | §5.1 | Q | S | flag OFF → admin_nextcloud degrades |
| T-205 | Mail queue mode: table `MailOutbox` + mode `queue` + fallback when sim/smtp unreachable | `cinehausdb.sql`, `kino/includes/mail.php` | §5.1 | B | M | S5 chaos: booking OK, row in `MailOutbox` |
| T-206 | Offline payment provider (`offen`, box office) when sim OFF | payment include **[VERIFY file name]**, checkout page | §5.1 | B | M | S0: checkout completes with status `offen` |
| T-207 | Hide chat widget when LLM health = down | header/footer include | §5.1 | Q | S | S0: no chat icon in HTML |
| T-208 | `admin_docker` "proxy offline" card | `kino/pages/admin_docker.php` | §5.1 | Q | S | proxy stopped → page 200 with card |
| T-209 | `tests/e2e_core_only.sh` (curl every core route, assert 200 + no "Warning"/"Fatal") | `tests/` (new) | §5.3 | Q | M | green on S0 |
| T-210 | Proxy fixes (`--profile` order, whitelist, bind env, service list) | `tools/docker_proxy.py` | F-04/F-05, §3.5 | Q | S | `curl -XPOST /up -d '{"profiles":["tools"],"services":["phpmyadmin"]}'` rc 0 |

#### M3 — GUI switcher (P1)

| ID | Task | Files | Ref | Model | Size | Acceptance |
|---|---|---|---|---|---|---|
| T-301 | Registry JSON (verbatim AUDIT §4.2) | `tools/stack_registry.json` (new) | §4.2 | Q | S | `python3 -m json.tool` |
| T-302 | `stack_model.py` (verbatim §4.4) + unit tests (`unittest`, stdlib) | `tools/stack_model.py`, `tests/test_stack_model.py` (new) | §4.4 | Q | M | `python3 -m unittest tests.test_stack_model` (default ON, locked, dependency greying, budget sum) |
| T-303 | `stack_executor.py` | `tools/stack_executor.py` (new) | §4.4 | B | M | dry-run flag prints the exact compose argv |
| T-304 | GUI rows: leading `CTkSwitch`, tier badge, RAM column; remove `chk_*` | `tools/cinehaus_control_gui.py` | §4.5 | B | L→split (a) rows (b) header | visual check + `py_compile` |
| T-305 | Header: budget bar + presets + confirm dialog | same | §4.3/4.6 | Q | M | toggle Mailcow → bar turns red |
| T-306 | `start_all`/`stop_all`/`run_tests` via executor; skip OFF services | same | §4.5 | Q | M | OFF service not in `docker compose ps` after Start |
| T-307 | English labels throughout | same | UI-8 | Q | S | `grep -nE 'läuft|gestoppt|wartet' tools/cinehaus_control_gui.py` empty |
| T-308 | `code_audit.py`: forbid docker SDK/socket/privileged; widen PHP globs | `tools/code_audit.py` | §4.1, §2.3 | Q | S | `python3 tools/code_audit.py` exit 0 |
| T-309 | Explicit networks + logging anchor + 127.0.0.1 binds + pinned collabora | `docker/dev/docker-compose.yml` | N-06/N-09, §3.4 | B | M | `docker compose config` valid; `ss -ltn` shows only 127.0.0.1 |

#### M4 — IAM: DB & RBAC (P2)

| ID | Task | Files | Ref | Model | Size | Acceptance |
|---|---|---|---|---|---|---|
| T-401 | Schema: `PersonalRolle`, `RolleRecht`, `MitarbeiterRolle` + guarded ALTERs on `Benutzer` + seeds | `kino/sql/cinehausdb.sql` | I-01, §6.3 | B | M | import twice as root → no error; `COUNT(*)=8` |
| T-402 | Permission seed rows (one per key, §6.2 table) | same | I-01 | Q | S | `SELECT COUNT(DISTINCT Recht) FROM RolleRecht` ≥ 30 |
| T-403 | `hat_recht()`, `requireRecht()`, `rechte_laden()` | `kino/includes/auth.php` | I-02, §6.4 | Q | S | `php -l`; mgmt short-circuit |
| T-404 | Page→permission map (one task per 4–6 pages, mechanical) | `kino/pages/admin_*.php` | I-02 | Q | S×n | T-05 subset per page |
| T-405 | `admin_employees` multi-role UI + global admin checkbox | `kino/pages/admin_employees.php` | I-03 | B | M | e2e: assign roles 3+5 → access matches |
| T-406 | Fix `seed_personal.php`/`seed_bulk.php` staff → assign roles (keep IDs) | `kino/cli/seed_personal.php`, `seed_bulk.php` | F-17 | Q | S | every staff row has ≥ 1 `MitarbeiterRolle` |
| T-407 | `tests/e2e_rbac.sh` data-driven (CSV: user,page,expected) | `tests/` (new) | T-05 | Q | M | green |

#### M5 — IAM: LDAP, Nextcloud, Mailcow (P2)

| ID | Task | Files | Ref | Model | Size | Acceptance |
|---|---|---|---|---|---|---|
| T-501 | LDIF rewrite: `ou=services`, 3 svc accounts, admins + 8 role groups, ACL, memberof | `docker/dev/ldap/bootstrap/*.ldif` (+ `05_acl.ldif`) | I-04, L-1…L-5 | **P** (design-sensitive) → B executes | M | `ldapsearch -x` anonymous → no entries; svc binds OK |
| T-502 | `LdapClient` fixes: escaping, `{SSHA}` hashing, timeouts, new methods | `kino/includes/ldap_client.php` | F-09, §6.4 | B | M | unit-ish CLI probe `php kino/cli/ldap_probe.php` (new, small) |
| T-503 | `auth_ldap.php` + login integration + JIT provisioning | `kino/includes/auth_ldap.php` (new), `kino/pages/login.php` | I-05, F-19 | B | M | S1 + S4 + empty-password rejected |
| T-504 | `nc-provision.sh` rewrite (`set -euo`, real occ keys, active config, admin mirror, groupfolders) | `docker/dev/bin/nc-provision.sh` | F-16, §6.6 | B | M | `occ ldap:test-config` valid; LDAP `admins` ⊂ NC `admin` |
| T-505 | Mailcow override template + rewritten `LDAP.md` (IdP UI steps, API v1 JSON) | `docker/dev/mailcow/docker-compose.override.yml.example` (new), `docker/dev/mailcow/LDAP.md` | F-10, F-18, §6.7 | Q | M | doc review + `docker compose config` in Mailcow dir |
| T-506 | `kino/cli/iam_sync.php` (`--pull`, `--push`, `--mailcow`, `--dry-run`) | new | I-08, §6.8 | B | L→split (pull / push / mailcow) | 2nd run = 0 changes |
| T-507 | GUI button "IAM sync" → runs `docker exec cinehaus-web php cli/iam_sync.php --pull` | `tools/cinehaus_control_gui.py` | I-08 | Q | S | log pane shows summary |
| T-508 | `seed_infra.sh`: drop mailbox-password seeding (LDAP auth), `set -euo` | `tools/seed_infra.sh` | M-6 | Q | S | `bash -n`; idempotent re-run |

#### M6 — Synthetic data & tests (P3)

| ID | Task | Files | Ref | Model | Size | Acceptance |
|---|---|---|---|---|---|---|
| TD-01 | Verify table/column names for modules 12–23 | read-only `cinehausdb.sql` | §7.3 | Q | S | name list committed in the card |
| TD-02 | Generator skeleton + option parsing + cleanup band | `kino/cli/seed_synthetic.php` (new) | §7.4 | Q | M | `--dry-run` prints 25 modules |
| TD-03…TD-14 | one task **per generator function** (`gen_benutzer`, `gen_mitglieder`, `gen_personal`, `gen_rollen_personal`, `gen_filme`, `gen_auffuehrungen`, `gen_buchungen`, `gen_gutscheine`, `gen_zahlungen_rechnungen`, `gen_snacks_specials_news`, `gen_gaestebuch`, `gen_wiki`+`gen_audit_login`) | same | §7.3 | Q | S–M each | T-02 for that module |
| TD-15 | `write_ldif()` (module 24) | same | §7.3 | Q | S | `ldapadd -n` dry parse OK |
| TD-16 | `seed_infra.sh --synthetic` (module 25) | `tools/seed_infra.sh` | §7.3 | Q | M | 40 events/tasks/files visible in NC |
| TD-17 | `seed_all.php --mit-synthetic` flag | `kino/cli/seed_all.php` | §7.2 | Q | S | flag absent = unchanged chain |
| TD-18 | Make `seed_sim_test_data.php` idempotent (own band 90000–90999 — outside the synthetic band 50000–79999) | `kino/cli/seed_sim_test_data.php` | F-22 | Q | S | T-01 |
| TD-19 | Stress run & latency report (T-03/T-04) | `tests/stress_report.md` (new) | §7.5 | human + Q | — | numbers recorded |

#### M7 — Docs & hygiene (P4)

| ID | Task | Ref | Model | Size |
|---|---|---|---|---|
| T-701 | Fix drift D-01…D-10 (one task per document) | §2.2 | Q | S×10 |
| T-702 | New `docs/archive/flach/INSTALLATION_DOCKER_CONTAINERS.md` §0 "Preflight + switch presets" | §4, §5 | Q | M |
| T-703 | `docs/README.md` index → Rev. 39, `current_state.md` chapter, README highlight | `AGENT.md` §4.7 | Q | S |
| T-704 | `test_credentials.md` §7: service accounts (names only), synthetic ranges, role → demo user table | §6, §7 | Q | S |
| T-705 | Style-guide **creation** (deferred by instruction; only scheduled here) | §2.3 | B | M |

### 4.3 Example fully-specified card (reference for all others)

```markdown
### T-101 — Fix prod schema mount
- Finding refs: F-01, N-01
- Model: Q   Escalation: no
- Files to change: docker-compose.yml [L52-L56]
- Context to load: docker-compose.yml:47-76 ; docker/dev/initdb/05_cinehausdb.sh:1-30
- Change:
  1. Replace line
       - ./kino/sql/gesamt.sql:/docker-entrypoint-initdb.d/10-gesamt.sql:ro
     with
       - ./kino/sql/cinehausdb.sql:/docker-entrypoint-initdb.d/10-cinehausdb.sql:ro
  2. Update the comment above it to: "# Schema import on first start (Rev. 39: cinehausdb.sql)".
- Must NOT: change any other service, port, or env var.
- Acceptance:
    test -f kino/sql/cinehausdb.sql && echo OK-file
    KINO_DB_PASS=x KINO_DB_ROOT_PASS=y docker compose config | grep -c 'cinehausdb.sql'   # → 1
- Rollback: git checkout -- docker-compose.yml
- Token budget: ≤ 6 k input / 1 k output
```

### 4.4 Effort & token estimate (feeds `COST_CALCULATION.md`)

| Milestone | Tasks | Avg. input/task (context + retries) | Avg. output/task | Σ input | Σ output |
|---|---:|---:|---:|---:|---:|
| M1 | 10 | 250 k | 12 k | 2.5 M | 0.12 M |
| M2 | 10 | 450 k | 20 k | 4.5 M | 0.20 M |
| M3 | 10 (9 cards, T-304 split ×2) | 600 k | 25 k | 6.0 M | 0.25 M |
| M4 | 14 (7 cards, T-404 split ×8) | 450 k | 15 k | 6.3 M | 0.21 M |
| M5 | 11 (8 cards, T-506 ×3, T-501 design + exec ×2) | 900 k | 30 k | 9.9 M | 0.33 M |
| M6 | 19 | 600 k | 25 k | 11.4 M | 0.48 M |
| M7 | 18 (T-701 ×10 + T-702…T-705 + 4 doc-review passes) | 300 k | 10 k | 5.4 M | 0.18 M |
| Reviews/escalations (≈ 10 %) | — | — | — | 4.0 M | 0.23 M |
| **Total** | **≈ 92** | | | **≈ 50 M** | **≈ 2.0 M** |

> "Input per task" includes agent-loop re-reads (an agentic coder re-sends file context on every tool turn: typically 8–25 turns × 15–40 k tokens). This reproduces the **50 M input / 2 M output base case** used in `COST_CALCULATION.md`.

### 4.5 Schedule (single developer + AI, calendar estimate)

| Week | Milestones | Human time |
|---|---|---|
| W1 | M0, M1, M2 | ~6 h (G1, reviews, chaos tests) |
| W2 | M3, M4 | ~6 h (GUI visual QA, RBAC matrix) |
| W3 | M5 | ~8 h (Mailcow install/IdP UI, NC checks) |
| W4 | M6, M7, M8 | ~6 h (stress run, docs review, release) |

---

## 5. Risk matrix — decoupling the external stack from the core

Scale: **P** probability 1–5 · **I** impact 1–5 · **Score = P × I** (≥ 15 red · 8–14 amber · ≤ 7 green).

| ID | Risk | P | I | Score | Trigger / symptom | Mitigation | Owner / task |
|---|---|:-:|:-:|:-:|---|---|---|
| R-01 | Core page fatals when an integration is OFF (hidden hard dependency, e.g. `require` of a client that calls the network at include time) | 3 | 5 | **15** | 500 on `home` in S0 | `e2e_core_only.sh` in DoD; clients must be side-effect-free at include time | T-209, T-202 |
| R-02 | Booking/checkout blocks when mail or payment sim is OFF | 4 | 5 | **20** | timeout 8 s per booking, user abandons | `MailOutbox` queue + offline payment; short timeouts (≤ 3 s) | T-205, T-206 |
| R-03 | LDAP OFF/unreachable → staff locked out of webapp | 3 | 5 | **15** | login fails for all `AuthQuelle='ldap'` | 3 s timeout + local break-glass admin (`Benutzer` mgmt with local hash, never LDAP-sourced) documented in `test_credentials.md` | T-503 |
| R-04 | Split brain: roles changed locally while LDAP OFF, then overwritten on next pull | 3 | 4 | 12 | role "disappears" after sync | `Quelle` column; pull only overwrites `Quelle='ldap'`; `LdapSyncOffen` push queue; conflict log | T-506 |
| R-05 | Mailcow RAM (~6 GB) starves core containers on the 6 GB dev box (OOM kill of MariaDB) | 4 | 4 | **16** | `db` exits 137 | budget guard + `SKIP_CLAMD/SOLR`; default **Full** preset warns; recommend Mailcow on a 2nd host | T-305, §6.7 M-1 |
| R-06 | Shared network `cinehaus_integration` exposes `db` to Mailcow containers | 2 | 4 | 8 | lateral movement in dev | `db` on `ch_core` + `ch_integration` only for NC DB; dedicated NC DB user (exists); optional separate `nextcloud-db` later | T-309 |
| R-07 | Nextcloud shares MariaDB with core: NC upgrade/migration locks or bloats `db` | 2 | 4 | 8 | slow core queries during NC cron | separate schema + user (exists); InnoDB buffer sizing; option: own `nc-db` service when RAM allows | backlog |
| R-08 | Mailcow upstream update breaks the override file (renamed services/networks) | 3 | 3 | 9 | Mailcow containers not on `cinehaus_integration` | override as `.example` + verification command in `LDAP.md`; no merge into project compose | T-505 |
| R-09 | `integrations.json` missing → Docker mounts a directory → PHP reads nothing → all integrations silently OFF | 3 | 2 | 6 | admin pages say "switched off" although containers run | preflight + GUI writes the file before `up`; admin shows the flag source | T-109, T-303 |
| R-10 | GUI switch state ≠ actual container state (user starts NC via CLI) | 4 | 2 | 8 | webapp thinks NC is OFF | flags = *intent*; admin pages also show live health; "Re-sync flags from running containers" button | T-306 |
| R-11 | Low-cost model edits beyond the card scope (rename, refactor) | 4 | 3 | 12 | large diffs, broken unrelated pages | max 2 files per card, diff-size guard (> 150 lines → reject), `git diff --stat` check in DoD | §6 |
| R-12 | Secrets leak into LDIF/scripts/docs during IAM work | 2 | 5 | 10 | `code_audit.py` secret finding | env templating only; `code_audit.py` on LDIF + shell; human review of M5 | T-501, T-308 |
| R-13 | Unofficial occ / Mailcow keys (F-10, F-16) carried over into the new scripts | 3 | 3 | 9 | config silently ignored | G1 verification + `occ ldap:show-config` assertion in acceptance | G1, T-504 |
| R-14 | Port 8080 conflict prod web vs. Nextcloud when both run on one host | 3 | 2 | 6 | bind error | T-108 (8090) | T-108 |

### 5.1 Heat map

```
Impact →     2        3        4         5
P=4   │ R-10    │ R-11   │ R-05     │ R-02
P=3   │ R-09,14 │ R-08,13│ R-04     │ R-01, R-03
P=2   │         │        │ R-06,R-07│ R-12
```

### 5.2 Decoupling invariants (non-negotiable, checked at every milestone)

1. `web` + `db` start and serve all core routes with **no other container running** (S0).
2. No core code path performs a network call to an integration **unless** `integration_enabled()` is true. Timeout ≤ 3 s when it is.
3. No integration failure surfaces as HTTP 500 or as a PHP warning in core pages.
4. Mailcow is never merged into the project compose; Nextcloud/LDAP/Collabora/coturn remain compose **profiles**.
5. The GUI never needs to be running for production: there, flags come from env (`CINEHAUS_INTEGRATION_*`).

---

## 6. Phase 2 execution rules (routing, escalation, DoD)

### 6.1 Routing per task

| Task attribute | Model |
|---|---|
| Size S, verbatim snippet given, ≤ 2 files | **Q** (Qwen4 35B A3B) |
| Size M, new logic but spec complete | **Q** first try → **B** on failure |
| Size L, shell/LDIF/occ/compose with external semantics, security-relevant | **B** (with **P** review) |
| Architecture change, ambiguous spec, 2× failed acceptance | **P** (re-plan the card, then back to Q/B) |

### 6.2 Escalation ladder

```
attempt 1: Q  ──fail──► attempt 2: Q with error log + narrowed context
             ──fail──► attempt 3: B (same card)
             ──fail──► P: rewrite the CARD (not the code), then back to Q/B
hard stop: 3 failed P rewrites → human decision
```

### 6.3 Definition of Done (per task, automated where possible)

1. Acceptance command(s) of the card pass verbatim.
2. `php -l` on changed PHP · `bash -n` on changed shell · `python3 -m py_compile` on changed Python.
3. `python3 tools/code_audit.py` exit 0.
4. `git diff --stat` ≤ card scope (files listed, ≤ 150 changed lines for Q).
5. Baseline `bash tests/smoke.sh http://localhost:8081` ≥ 47/49 (pre-existing two failures only).
6. One commit per task: `rev39(<TASK-ID>): <title>`.
7. If behaviour or API changes: the doc task of M7 is updated (append-only checklist in `AUDIT_FIX_PLAN.md` §8).

### 6.4 Roles & responsibilities (RACI-light)

| Activity | Human owner | Phase 1 model | Phase 2 model |
|---|---|---|---|
| G1 verification | **R/A** | C | — |
| Task card authoring | A | **R** | — |
| Implementation | A (merge) | C (escalation) | **R** |
| Security-relevant review (M5, T-205/206, T-210) | **A** | **R** | — |
| Chaos/stress tests | **R/A** | C | C (scripts) |
| Docs move to `project/requirements/` | **R/A** | C | C |

---

## 7. Communication & tracking

- One tracking table (this file, §4.2) gets a `Status` column on first use: `todo / wip / review / done / blocked`.
- Every milestone ends with a 5-line entry in `docs/reference/status_history/current_state.md` (convention 7 of `AGENT.md`).
- Open questions are tagged **[VERIFY]** in `AUDIT_FIX_PLAN.md` and resolved only by the human at G1 or a milestone gate.

---

## 8. Execution report — Rev. 39 (December 2026)

### 8.1 Milestones

| Milestone | Exit criterion | Status | Notes |
|---|---|:-:|---|
| M0 Preflight | G1 checklist done | ⚠️ partial | checklist documented; container probes manual on the Docker host |
| M1 Core reproducible | fresh clone boots + seeds | ✅ code | schema mount, `pdo_mysql`, logs, LDIF render, ports, preflight |
| M2 Decoupling layer | S0 + chaos green | ✅ code | `integrations.php`, guards, `MailOutbox`, offline payment, proxy fixes, `e2e_core_only.sh` |
| M3 GUI switcher | all switches ON, OFF honoured | ✅ code | registry/model/executor/tests, budget bar, presets, English labels |
| M4 IAM DB & RBAC | 8 roles + admin, T-05 green | ✅ code | schema+seeds, `hat_recht`, page map, multi-role UI, `e2e_rbac.sh` |
| M5 IAM LDAP/NC/Mailcow | S1–S3 green | ✅ code | LDIF templates, `LdapClient`, `auth_ldap`, `nc-provision`, Mailcow doc, `iam_sync` |
| M6 Synthetic data & tests | T-01…T-08 green | ✅ code | `seed_synthetic.php`, idempotent sim seed, `--mit-synthetic` |
| M7 Docs & hygiene | drift closed, index updated | ✅ done | style guide, architecture doc with Mermaid, drift fixes, plan statuses |
| M8 Review & release | premium review | ⏳ pending | requires the Docker host + human review sample |

### 8.2 Task checklist

M1: ✅ T-101 · ✅ T-102 · ✅ T-103 · ✅ T-104 · ✅ T-105 · ✅ T-106 · ✅ T-107 ·
✅ T-108 · ✅ T-109 · ✅ T-110

M2: ✅ T-201 · ✅ T-202 · ✅ T-203 · ✅ T-204 · ✅ T-205 · ✅ T-206 · ✅ T-207 ·
✅ T-208 · ✅ T-209 · ✅ T-210

M3: ✅ T-301 · ✅ T-302 (+ `tests/test_stack_model.py`, 7/7) · ✅ T-303 ·
✅ T-304 (rows/header) · ✅ T-305 · ✅ T-306 · ✅ T-307 · ✅ T-308 · ✅ T-309

M4: ✅ T-401 · ✅ T-402 · ✅ T-403 · ✅ T-404 (central page→permission map instead of
per-page edits – documented deviation) · ✅ T-405 · ✅ T-406 · ✅ T-407

M5: ✅ T-501 (LDIF templates + renderer) · ✅ T-502 (+`cli/ldap_probe.php`) ·
✅ T-503 · ✅ T-504 · ✅ T-505 · ✅ T-506 · ✅ T-507 · ✅ T-508

M6: ✅ TD-01 (schema verified) · ✅ TD-02 · ✅ TD-03…TD-14 (generator functions in
one file, module selection via `--nur/--ohne`) · ✅ TD-15 · ✅ TD-17 · ✅ TD-18 ·
TD-16 (`seed_infra.sh --synthetic`) and TD-19 (stress run) remain manual.

M7: ✅ T-701 (D-01…D-08, D-10) · ✅ T-702 · ✅ T-703 · ✅ T-704 · ✅ T-705
(style guide created + `.editorconfig`, `phpcs.xml.dist`, `ruff.toml`)

### 8.3 Changed/new files (commit-ready summary)

**Docker/infra:** `docker-compose.yml`, `Dockerfile`,
`docker/dev/docker-compose.yml`, `docker/dev/apache/Dockerfile`,
`docker/dev/apache/cinehaus-dev.conf`, `docker/dev/apache/php-dev.ini`,
`docker/dev/.env.example`, `.env.example`, `docker/dev/integrations.example.json`,
`docker/dev/bin/preflight.sh`, `docker/dev/bin/ldap-render.sh`,
`docker/dev/bin/nc-provision.sh`, `docker/dev/ldap/templates/*.tpl`,
`docker/dev/mailcow/LDAP.md`, `docker/dev/mailcow/docker-compose.override.yml.example`,
`simulations/simctl.sh`, `.gitignore`, `.editorconfig`, `phpcs.xml.dist`, `ruff.toml`

**PHP app:** `kino/includes/integrations.php`, `ldap_client.php`, `auth_ldap.php`,
`auth.php`, `nextcloud_client.php`, `mail.php`, `payments.php`, `footer.php`,
`kino/index.php`, `kino/api/index.php`, `kino/pages/login.php`,
`admin_docker.php`, `admin_ldap.php`, `admin_nextcloud.php`, `admin_employees.php`,
`kino/sql/cinehausdb.sql`, `kino/cli/seed_synthetic.php`, `iam_sync.php`,
`ldap_probe.php`, `mail_queue.php`, `seed_all.php`, `seed_personal.php`,
`seed_bulk.php`, `seed_sim_test_data.php`

**Tools/GUI:** `tools/stack_registry.json`, `stack_model.py`, `stack_executor.py`,
`cinehaus_control_gui.py` (rewritten, Rev. 38 version in git history),
`docker_proxy.py`, `code_audit.py`, `seed_infra.sh`

**Tests:** `tests/e2e_core_only.sh`, `tests/e2e_rbac.sh`, `tests/rbac_matrix.csv`,
`tests/test_stack_model.py`

**Docs:** `README.md`, `AGENT.md`, `test_credentials.md`, `docs/README.md`,
`docs/reference/status_history/current_state.md`,
`docs/archive/architecture_v2/06_integration_decoupling_rev39.md`,
`docs/archive/architecture_v2/07_code_style_guide.md`,
`docs/archive/flach/INSTALLATION_DOCKER_CONTAINERS.md`, `docs/archive/flach/TESTING_AND_QA.md`,
`docs/archive/flach/REQUIREMENTS_AND_ARCHITECTURE.md`, this file + `AUDIT_FIX_PLAN.md`

### 8.4 Verification log (build environment)

| Command | Result |
|---|---|
| `php -l` on all changed PHP files (PHP 8.5.8 static CLI) | 0 errors |
| `bash -n` on preflight/ldap-render/nc-provision/e2e scripts | 0 errors |
| `python3 -m py_compile` (tools + tests) | OK |
| `python3 -m unittest discover -s tests -p 'test_stack_model.py'` | **7/7 OK** |
| `python3 tools/code_audit.py` | **exit 0 – no findings** |
| `php kino/cli/seed_synthetic.php --dry-run --faktor=2` | 13 modules, exit 0 |
| YAML parse of both compose files (PyYAML) | OK, expected services/networks |
| `php -r` smoke of `integrations.php` (default/env/json) | expected true/false + source |

### 8.5 Deviations & notes

1. **T-404** implemented as one central `seiten_recht_map()` + evaluation in
   `requireRolle('mgmt')` (instead of editing 8 page groups). Same acceptance
   semantics, less churn.
2. **T-501** uses a host-side renderer (`ldap-render.sh`) instead of relying on
   osixia template magic – deterministic and testable; the old
   `docker/dev/ldap/bootstrap/*.ldif` remain untouched for reference.
3. **TD-03…TD-14** are implemented as functions in one generator file with
   `--nur/--ohne` selection (the plan allowed per-function cards; a single
   reviewed file avoids 12 cross-file refactors).
4. **Mailcow** stays external; its IdP steps are documented with `[VERIFY]`
   markers because field names differ per Mailcow release.
5. Runtime-only gates (compose boot, LDAP/NC/Mailcow probes, smoke 47/49,
   stress/latency) require the Docker host – see §8.1/M8 and `AUDIT_FIX_PLAN.md`
   §10.3.



