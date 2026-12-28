# PROMPT_TEMPLATES.md — Task cards for deterministic agent runs

> Copy one block, fill the `<…>` slots, send. Designed for small context budgets:
> every template names the exact files and the acceptance command, so the agent
> never has to explore. Behaviour rules: [`../../AGENT.md`](../../../AGENT.md).
> Rev. 39 · 14.12.2026.

## 1. Rules of use

1. **One card = one task = one commit.** Never combine two templates.
2. Always fill `FILES` and `ACCEPT` — an empty slot forces the agent to guess (burns tokens, risks hallucination).
3. Paste error output instead of describing it (max 15 relevant lines).
4. The agent replies with a diff + ≤3 lines. If it explains more, the card is missing a rule — fix the card, not the chat.

## 2. Common header (all cards)

| Field | Meaning |
|---|---|
| `REV` | Revision the change belongs to (e.g. `Rev. 40`) |
| `TASK` | Task id from the plan, or `adhoc` |
| `FILES` | Exact paths the agent may touch (comma-separated, max 5) |
| `ACCEPT` | Command whose green result defines "done" |
| `NOT` | Explicit non-goals (optional, one line) |

## 3. T-FIX — bug fix

```text
T-FIX  REV=<Rev. N>  TASK=<ID>
SYMPTOM: <observed> | EXPECTED: <expected>
REPRO: <command or route + params>
ERROR:
<≤15 lines of log/stack trace>
FILES: <max 3 paths>
ACCEPT: <command that must pass>
NOT: <no refactor / no schema change / …>
OUTPUT: unified diff only + ≤3 lines (root cause in one line).
```

## 4. T-FEAT — feature slice

```text
T-FEAT  REV=<Rev. N>  TASK=<ID>
GOAL: <one sentence, user-visible behaviour>
RULES: <bullet data/validation rules from the requirement doc>
FILES: <route file>, <include>, <api + openapi.yaml if API>, <test>
ACCEPT: <route/endpoint check + test command>
SCHEMA: <none | table + columns + ID band>
OUTPUT: diff + one-line note on the permission/recht key used.
```

## 5. T-REFACTOR — behaviour must not change

```text
T-REFACTOR  REV=<Rev. N>  TASK=<ID>
SCOPE: <symbol(s)> in <file>
TARGET PATTERN: <e.g. mysqli shim → pdo()->prepare()>
INVARIANT: identical output/status for: <routes or functions>
FILES: <exact paths>
ACCEPT: <test command> + <route returns same status/markers>
NOT: renaming public symbols, changing HTML, adding helpers outside <path>
OUTPUT: diff only, grouped per file.
```

## 6. T-REVIEW — read-only audit

```text
T-REVIEW  REV=<Rev. N>  TASK=<ID>
SCOPE: <paths or symbols>            (read only — no edits)
CHECK: <secrets | injection | dead code | style | doc drift | …>
BUDGET: <max files to open>
OUTPUT: table  | severity | file:line | finding | fix (≤1 line) |
        + one line "no findings" if empty. No code blocks unless asked.
```

## 7. T-TEST — add/extend a test

```text
T-TEST  REV=<Rev. N>  TASK=<ID>
COVERS: <route / function / flag matrix>
FILE: dev_and_test/tests/<name>.(sh|php|py)
CASES: <n> positive · <n> negative (list inputs)
EXPECT: <status codes / markers / DB rows>
ACCEPT: <test command> exits 0; baseline 47/49 unchanged for smoke.sh
OUTPUT: file content (new file) or diff + one line on the ID band used.
```

## 8. T-DOCS — documentation sync

```text
T-DOCS  REV=<Rev. N>  TASK=<ID>
TRIGGER: <code change being documented>
UPDATE: <exact files>           (index: docs/README.md · status: current_state.md)
CONSTRAINTS: English · tables > prose · no new numbers without a measurement date
ACCEPT: `grep` finds the new wording in every listed file; links resolve
OUTPUT: diff only, max 3 lines of prose.
```

## 9. Output contract (applies to every card)

| Expected | Forbidden |
|---|---|
| Unified diff or the replaced block | "Here is the updated file…" |
| ≤ 3 prose lines (decision, risk, `UNVERIFIED:`) | step-by-step narration, summaries, apologies |
| `ACCEPT` result quoted verbatim (1 line) | claiming a command ran when it did not |
| `UNVERIFIED: <what>` when a fact could not be checked | inventing paths, flags, table or column names |

**Good:** `diff --git … ` + `ACCEPT: dev_and_test/tests/smoke.sh 47/49 ✓` + `Note: uses requireRecht('admin_snacks') — key exists in seiten_recht_map().`
**Bad:** "Sure! I have analysed the codebase and below you will find a detailed explanation of the changes I made…"

