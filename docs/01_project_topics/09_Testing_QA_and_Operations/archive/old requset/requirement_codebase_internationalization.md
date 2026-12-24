# Requirement — Codebase & Repository Internationalization (English)

> Status: NOT IMPLEMENTED · Roadmap (16.12.2026, Phase 05) · Workstream 5
> Source: `docs/00_future_project/Open_New_Topics.md` §1 · Standard: `AGENT.md` §9 Rule 1

## Goal

Audit and rename every remaining German artefact in source code, comments, file
and folder names and documentation to English, and prepare the repository for a
clean public GitHub publication. Public German UI labels stay (default locale).

## Scope

| In scope | Frozen exception (`CODING_GUIDELINES.md` §8) |
|---|---|
| Comments, PHPDoc, docstrings, shell comments | Existing German DB table/column names |
| Variable/function/module names in touched code | Established German function names (`benutzer()`, `seite()`) |
| File and folder names under `kino/`, `dev_and_test/`, `docs/` | Public German UI strings (`__t()` DE default) |
| Technical documentation prose in `docs/` | German route alias map in `kino/index.php` |
| GitHub scaffolding (`CONTRIBUTING.md`, `SECURITY.md`, templates) | Seeded demo values (fictional German names) |

## Business rules (draft)

- `AGENT.md` §9 Rule 1 (Codebase English Mandate) is the acceptance standard.
- File renames use `git mv` so history survives; no route/API/DB change.
- One rename topic per commit: `revN(<TASK-ID>): <imperative title>`.
- Every rename commit leaves smoke/E2E green — structural change only.
- No secret or real credential in any committed file; `.env` stays ignored.
- GitHub publication package added: issue/PR templates, `SECURITY.md`,
  `CONTRIBUTING.md`, `CODE_OF_CONDUCT.md`, English root `README.md`.

## Functional requirements

| # | Requirement |
|---|---|
| FR-1 | Produce a grep-based inventory of German identifiers in `kino/`, `dev_and_test/`, `docs/` |
| FR-2 | Rename German file/folder names to English `snake_case` via `git mv` |
| FR-3 | Translate German comments, PHPDoc and docstrings in touched files |
| FR-4 | Update every reference after a rename (grep + gates) |
| FR-5 | Translate outstanding German prose in technical docs (quoted UI labels stay) |
| FR-6 | Add GitHub scaffolding (templates, `CONTRIBUTING.md`, `SECURITY.md`) |
| FR-7 | Publish one clean, secret-free repository state on GitHub |

## Non-functional requirements

| # | Requirement |
|---|---|
| NFR-1 | No behavioural change: smoke baseline 47/49, E2E gates green |
| NFR-2 | `python3 tools/code_audit.py` exits 0 after every commit |
| NFR-3 | Diff limited to the rename topic; no drive-by edits |
| NFR-4 | History remains auditable (no squash without an ADR) |

## Acceptance criteria

- Grep inventory for the touched scope returns no German identifiers/comments.
- Smoke, E2E and RBAC gates stay green after the rename series.
- `python3 tools/code_audit.py` exit 0; no secrets committed.
- `docs/README.md` index reflects renamed files; all relative links resolve.
- GitHub scaffolding present; root `README.md` is English.

## Implementation plan (draft)

1. Generate the German-identifier inventory per directory; rank by risk.
2. Rename per directory (docs → dev_and_test → kino), gate after each step.
3. Translate comments/docstrings in the files touched by the renames.
4. Update the docs index; verify every relative link.
5. Add GitHub scaffolding, finalize the root `README.md`, run final gates.

## Verification gates

| Gate | Expectation |
|---|---|
| `python3 tools/code_audit.py` | exit 0 |
| `bash dev_and_test/tests/smoke.sh http://localhost:8081` | baseline 47/49 |
| `bash dev_and_test/tests/e2e_core_only.sh` / `e2e_rbac.sh` | green |
| `git status` | clean after each commit |

## Roles & FinOps

- Lead: `engineering/senior-software-engineer.md`
- Support: `docs-technical-writer/technical-writer.md`, `project-management/tech-lead.md`
- Tier: Low (structural + docs) · High-End: **No** · Cost ceiling: ≈ $0.5 (FINOPS report §5)

## Risks & open questions

- Rename risk: stale references → grep before each rename plus gates.
- Open: remove the compatibility symlinks in the same step
  (`requirement_dev_test_consolidation.md`)?
- Open: squash history for the public repository or keep the audit trail?
