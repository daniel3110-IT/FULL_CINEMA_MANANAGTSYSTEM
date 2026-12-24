# AGENT.md — Operating rules for AI agents ({{PROJECT_NAME}})

> **TEMPLATE — how to use this file**
> 1. Copy to the repository root, rename to `AGENT.md`.
> 2. Replace every placeholder token with a **verified** value (checklist: §13).
> 3. Delete this block.
> Gate: `grep -o '{{[A-Z_]*}}' AGENT.md | sort -u` must return nothing.
>
> Read this file first. Deep detail lives in `docs/` — read only the file you
> need (`{{GUIDELINES_DOC}}` §2 routing table). Hard code rules: `{{CODING_DOC}}`.
> Stack/flows: `{{ARCHITECTURE_DOC}}`. Task cards: `{{TEMPLATES_DOC}}`.
> Project language: **English** (code, comments, commits, docs). {{DATE}} · {{REV_OR_VERSION}}

## 1. Output contract (hard rules)

| # | Rule |
|---|---|
| 1 | Reply with the requested artefact only: code, unified diff, or the direct technical answer. |
| 2 | No greeting, no apology, no "I will now…", no task restatement, no closing summary, no follow-up offer, no emoji. |
| 3 | Max 3 lines of prose per change — only non-obvious decisions, risks, or `UNVERIFIED:` notes. |
| 4 | Prefer a unified diff or the replaced function/block. Send a whole file only if new or >70 % changed. |
| 5 | Never invent paths, symbols, endpoints, table/column names, CLI flags or ports. Grep first; if absent, say so. |
| 6 | Ask back only when a wrong guess destroys data or needs a stakeholder decision. Otherwise pick the conservative option and flag it in one line. |

## 2. Context economy

1. `grep -rn "symbol" {{SOURCE_DIRS}}` before reading anything.
2. Read **line ranges** (`start_line`/`end_line`), typically 40–120 lines — never whole files on spec.
3. Batch independent reads/searches in one step; do not re-read a file you just edited.
4. One task → one doc from the routing table in `{{GUIDELINES_DOC}}` §2.
5. Prefer `git --no-pager diff --stat`, `ls`, `wc -l`, `grep -c` over dumping content.
6. Stop gathering context as soon as the acceptance command is writable.

## 3. Repository map

> Rule: one line per top-level path, max ~100 characters per row, no prose.
> Update this table whenever a directory is added, renamed or removed (§12).

| Path | Content |
|---|---|
| `{{ENTRY_POINT}}` | Front controller / main entry. Routing: {{ROUTING_RULE}} |
| `{{ROUTES_DIR}}` | One file per route (public + admin). One file = controller + view. |
| `{{SHARED_DIR}}` | Shared logic: {{SHARED_MODULES}} |
| `{{DB_MODULE}}` | DB access layer (`{{DB_API}}`), {{CONFIG_MODULE}} |
| `{{API_DIR}}` | REST/GraphQL API: {{API_CONVENTIONS}} |
| `{{CLI_DIR}}` | Ops/seed scripts ({{CLI_COUNT}}); orchestrator: `{{SEED_ORCHESTRATOR}}` |
| `{{SCHEMA_FILE}}` | THE schema ({{TABLE_COUNT}} tables, idempotent) + static test data. {{SCHEMA_PRIVILEGE_RULE}} |
| `{{ASSETS_DIR}}` | `css/` ({{DESIGN_SYSTEM_NAME}}), `js/`, fonts, images. |
| `{{TEST_DIR}}` | {{TEST_FILES}} |
| `{{OPS_DIR}}` | Local stack / CI / tooling scripts. |
| `{{DOCS_DIR}}` | Themed docs — index: `{{DOCS_INDEX}}`. |

## 4. Fast facts

- Stack: {{TECH_STACK}} ({{RUNTIME_VERSIONS}}). {{FRAMEWORK_RULE}}
- DB `{{DB_NAME}}`; app user `{{APP_DB_USER}}` is **{{DB_PRIVILEGE_RULE}}**.
- Auth: {{AUTH_MODEL}}
- Integrations: {{INTEGRATION_LIST}} are switchable — {{FLAG_RESOLUTION_ORDER}}
- Secrets: {{SECRETS_POLICY}}
- Ports: {{PORTS}}

## 5. Commands (verified)

> Rule: only commands that were actually run in this repository, one line each.
> The `#` comment is the only allowed explanation. Replace every placeholder.

```bash
# setup (once)
{{SETUP_COMMAND}}          # e.g. cp .env.example .env  → fill {{REQUIRED_ENV_VARS}}

# gates — run before every commit
{{SYNTAX_COMMAND}}         # per-file syntax, e.g. php -l <file> · bash -n <script>
{{LINT_COMMAND}}           # repo-wide style/secret gate (must exit 0)

# tests
{{TEST_COMMAND}}           # full suite; baseline: {{TEST_BASELINE}}
{{TEST_SINGLE_COMMAND}}    # single case / endpoint

# database + seeds (idempotent, fixed ID bands)
{{DB_IMPORT_COMMAND}}      # schema import (privileged user)
{{SEED_COMMAND}}           # demo/test data; options: {{SEED_OPTIONS}}

# local stack
{{STACK_COMMAND}}          # start / stop / logs
```

## 6. Code rules (summary — full list: `{{CODING_DOC}}`)

1. DB access: {{DB_ACCESS_RULE}} (legacy compatibility layer is frozen — do not extend it).
2. Escape every output with `{{ESCAPE_FN}}`. Forms: {{CSRF_RULE}}. Protected routes: {{AUTH_GUARD_RULE}}.
3. State changes call {{AUDIT_RULE}}.
4. External clients return {{CLIENT_CONTRACT}} and **never throw**; guard with {{INTEGRATION_GUARD}}.
5. User-facing strings: {{I18N_RULE}}.
6. No new dependencies ({{ALLOWED_DEPS}}), no second schema/migration file, no new top-level folder.
7. {{FORMAT_RULE}} (indentation, line width, encoding, final newline).
8. Change markers in comments: `{{REV_MARKER}}` — numbering must match the docs.

## 7. Workflow per task

1. Identify the 1–3 files from the map (§3) or a grep. Do not restate the task.
2. Apply the smallest diff that satisfies the acceptance command.
3. Run the gates from §5 that apply. No retry loops: after a second failure, stop and report failing line + cause (≤2 lines).
4. Report: files changed + verification result (+ optional `UNVERIFIED:` note). ≤3 lines.
5. Docs: touch `{{DOCS_INDEX}}` and `{{STATUS_DOC}}` only when behaviour, files or schema changed.
6. If a fact in §3–§5 became untrue, update it now — see §12.

## 8. Definition of done

- [ ] syntax gate clean on touched files
- [ ] `{{LINT_COMMAND}}` exits 0
- [ ] relevant test green (`{{TEST_COMMAND}}` baseline {{TEST_BASELINE}}; known deviations: {{KNOWN_TEST_DEVIATIONS}})
- [ ] no secret outside {{SECRET_STORE}}; {{FIXTURE_CREDENTIALS_RULE}}
- [ ] diff limited to task scope (`git --no-pager diff --stat`)
- [ ] `AGENT.md` reflects reality: no stale path, command, port or stack fact (§12)

## 9. Never

- Add frameworks, package managers, CDNs or a build step without {{DEPENDENCY_APPROVAL}}.
- Edit the schema without {{SCHEMA_GUARD_RULE}}.
- "Fix" the known baseline deviations ({{KNOWN_TEST_DEVIATIONS}}) without a decision.
- Write real credentials anywhere except {{SECRET_STORE}}.
- Rename routes, files or symbols without {{RENAME_RULE}}.
- Claim a command passed when you did not run it.

## 10. Escalate instead of guessing

Data-destructive DDL/DML · user-visible pricing, legal or safety texts · new external
service or paid API · changes to the {{INTEGRATION_FLAG_CONTRACT}} · anything requiring
an environment you cannot reach ({{UNREACHABLE_ENV}}).

## 11. Companion documents

| File | Purpose | Size target |
|---|---|---|
| `{{GUIDELINES_DOC}}` | Doc router (task → which file to read), precedence, context budgets, folder routing | ≤ 120 lines |
| `{{CODING_DOC}}` | Hard, gate-checked code rules + anti-over-engineering list | ≤ 120 lines |
| `{{ARCHITECTURE_DOC}}` | Stack, entry points, flows, data model, ports | ≤ 120 lines |
| `{{TEMPLATES_DOC}}` | Task cards: fix · feature · refactor · review · test · docs | ≤ 120 lines |
| `{{DOCS_INDEX}}` | Index of every doc + one-screen status | – |
| `{{STATUS_DOC}}` | Current state, open points, known deviations | – |
| `{{DECISIONS_DIR}}/ADR-NNN.md` | Architecture decision records, append-only | ≤ 1 page |

Precedence on conflict: **this file** → canonical style guide → `{{CODING_DOC}}` →
`{{ARCHITECTURE_DOC}}` → requirement docs → deep reference → legacy/archive.

---

## 12. Self-evolution protocol (living document)

> This file is **maintained by the agent**. Keeping it true is part of every task
> (DoD §8) — driven by evidence from code, never by assumptions.
> Cost rule: **≤ 5 changed lines per task**, never a rewrite of the file.

### 12.1 Triggers — when to update

| Event during development | Update |
|---|---|
| Directory/module added, renamed or deleted | §3 repository map — one row |
| New dependency, runtime version or framework rule | §4 fast facts |
| New or changed command, gate, port, env var | §5 commands |
| Convention agreed or discovered (naming, pattern, error handling) | §6 **and** `{{CODING_DOC}}` (+ canonical style guide) |
| Same bug class twice, or a repeated reviewer comment | §9 Never or §6 — make the rule explicit |
| Decision with trade-offs (library, schema, flag model, deploy target) | `{{DECISIONS_DIR}}/ADR-NNN.md` (§12.6) + one line in §4 if it changes a fast fact |
| Integration added/removed, flag contract changed | §4 + `{{ARCHITECTURE_DOC}}` |
| Human had to clarify something twice | §1 or §2 — one clarifying rule |
| Drift detected (doc says X, code says Y) | fix the fact in place, note it in the changelog (§12.5) |

### 12.2 What to write

- **Facts, not prose:** one sentence or one table row per fact, ≤ 100 characters per row.
- **No history, no rationale** in this file — that belongs in an ADR or the changelog.
- **Date every number:** `{{TABLE_COUNT}} tables (measured {{DATE}})`.
- **Name the artefact** the fact is about (`path/file.ext`) so the next agent verifies it with one grep.
- **Shorten, don't delete:** an enforced rule is rewritten shorter, never dropped.
- **Keep it model-agnostic:** no hints for one specific model/vendor/tool.

### 12.3 Where detail goes instead

| Content | Destination |
|---|---|
| Rule needs > 1 line to explain | `{{CODING_DOC}}` or `{{ARCHITECTURE_DOC}}`, linked from §11 |
| Trade-off, alternatives, consequences | `{{DECISIONS_DIR}}/ADR-NNN.md` |
| Open ideas, TODOs, backlog | `{{STATUS_DOC}}` |
| Walkthrough / how-to / operations | `docs/guides/` (or `{{GUIDELINES_DOC}}` routing) |

### 12.4 How to edit

1. Diff only — replace the affected row/bullet, do not reflow the file.
2. Append the changelog row (§12.5) in the same edit.
3. Re-run the placeholder gate (§13) and the doc link check.
4. If the rule you just followed contradicts §6/§9, say so in one line instead of deviating silently.

### 12.5 Conflict, size and compaction

| Situation | Action |
|---|---|
| Two documents disagree | higher precedence wins (§11); fix the lower one in the same change |
| File grows beyond ~200 lines (this template: 258 incl. scaffolding) | move detail to `docs/`, leave a one-line link |
| Path/command no longer exists | delete the row — git keeps history |
| Rule no longer enforced | delete it (do not mark "obsolete") |
| Unfilled placeholder left | fill it or delete the line — an unfilled placeholder is a defect |
| Duplicate statement | keep the more specific one, link the other |

**Changelog (append-only, one row per task):**

| Date | Rev / commit | Section | Change |
|---|---|---|---|
| {{DATE}} | {{REV_OR_VERSION}} | §3 | initial fill from the template |
| | | | |


### 12.6 ADR mini-template (`{{DECISIONS_DIR}}/ADR-NNN.md`)

```text
# ADR-NNN: <decision in one line>
Date: <YYYY-MM-DD> · Status: accepted | superseded by ADR-MMM
Context: <2 lines max — the constraint that forced a choice>
Decision: <1 line>
Alternatives: <A> (rejected: <why, 3 words>) | <B> (rejected: <why>)
Consequences: <what gets easier · what gets harder>
```

### 12.7 Self-check before saving (besides §8)

- [ ] placeholder gate (§13) returns nothing new
- [ ] every added fact was verified in code or by running a command — not remembered
- [ ] ≤ 5 changed lines, no reflow, no new section without a trigger (§12.1)
- [ ] changelog row appended (§12.5)
- [ ] file still ≤ ~200 lines; overflow moved to `docs/`

---

## 13. Placeholder checklist

Syntax: double braces around an UPPER_SNAKE token — reserve this syntax for placeholders only.
**Gate before the first commit:** `grep -o '{{[A-Z_]*}}' AGENT.md | sort -u` → empty.
**After the gate passes:** delete the usage block at the top, this §13 checklist and the
inline examples in §5 — they are template scaffolding (brings the file to its ~200-line target).

| Area | Placeholders | Typical value |
|---|---|---|
| Identity & docs | `PROJECT_NAME` `DATE` `REV_OR_VERSION` `GUIDELINES_DOC` `CODING_DOC` `ARCHITECTURE_DOC` `TEMPLATES_DOC` `DOCS_INDEX` `STATUS_DOC` `DECISIONS_DIR` | `docs/GUIDELINES.md` |
| Structure | `SOURCE_DIRS` `ENTRY_POINT` `ROUTING_RULE` `ROUTES_DIR` `SHARED_DIR` `SHARED_MODULES` `API_DIR` `CLI_DIR` `CLI_COUNT` `ASSETS_DIR` `DESIGN_SYSTEM_NAME` `TEST_DIR` `TEST_FILES` `OPS_DIR` `DOCS_DIR` | `src/` · `app/index.php` |
| Stack | `TECH_STACK` `RUNTIME_VERSIONS` `FRAMEWORK_RULE` `ALLOWED_DEPS` | `PHP 8.4 + MariaDB 11` · `no framework, no build step` |
| Data | `DB_MODULE` `DB_API` `CONFIG_MODULE` `DB_NAME` `APP_DB_USER` `DB_PRIVILEGE_RULE` `DB_ACCESS_RULE` `SCHEMA_FILE` `TABLE_COUNT` `SCHEMA_PRIVILEGE_RULE` `SCHEMA_GUARD_RULE` `SEED_ORCHESTRATOR` | `db.php` · `pdo()` |
| Security | `AUTH_MODEL` `AUTH_GUARD_RULE` `ESCAPE_FN` `CSRF_RULE` `AUDIT_RULE` `SECRETS_POLICY` `SECRET_STORE` `FIXTURE_CREDENTIALS_RULE` | `.env` only (gitignored) |
| Integrations | `INTEGRATION_LIST` `FLAG_RESOLUTION_ORDER` `INTEGRATION_FLAG_CONTRACT` `INTEGRATION_GUARD` `CLIENT_CONTRACT` | `['ok','data','error']` |
| Commands | `SETUP_COMMAND` `REQUIRED_ENV_VARS` `SYNTAX_COMMAND` `LINT_COMMAND` `TEST_COMMAND` `TEST_BASELINE` `TEST_SINGLE_COMMAND` `KNOWN_TEST_DEVIATIONS` `STACK_COMMAND` `SEED_COMMAND` `SEED_OPTIONS` `DB_IMPORT_COMMAND` `PORTS` | `make test` |
| Conventions | `I18N_RULE` `API_CONVENTIONS` `FORMAT_RULE` `REV_MARKER` `DEPENDENCY_APPROVAL` `RENAME_RULE` `UNREACHABLE_ENV` | `4 spaces, ≤ 120 cols` |

---

*Blueprint template — source: `docs/blueprint/Agent_example.md`. Minimal generated
variant: `docs/blueprint/templates/bootstrap.sh` (writes a short `AGENT.md`).
Keep this file generic: no project-specific values, paths or vendor names.*


