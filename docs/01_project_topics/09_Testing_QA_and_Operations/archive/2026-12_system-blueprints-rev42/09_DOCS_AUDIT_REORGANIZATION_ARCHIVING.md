# 09_DOCS_AUDIT_REORGANIZATION_ARCHIVING.md — Docs audit & archiving (Rev. 42)

> **Status:** execution plan (moves/renames require user confirmation) · **Date:** 14.12.2026
> **Findings:** F-DOC-01 through F-DOC-05

## 1. AGENT.md update diffs (apply AFTER implementation)

### 1.1 Route file count (AGENT.md §3)
**Current:** `kino/pages/ | 47 route files`
**Fix:** `kino/pages/ | 48 route files (incl. _snack_form_fields.php)`

### 1.2 Add admin shell test command (§5)
After smoke.sh line: `bash tests/e2e_admin_shell.sh  # all 17 admin-shell routes 200`

### 1.3 Add code rule (§6)
Rule 9: `$panelAktiv` must be set by router before admin shell include. Sub-pages render `<h1>` only when `$inAdminShell` is empty.

## 2. Folder reorganization

### 2.1 Fix typo: `arcive/` -> `archive/`
`git mv docs/00_future_project/arcive docs/00_future_project/archive`

### 2.2 Doc duplication recommendations
| Topic | Files | Recommendation |
|---|---|---|
| Code guidelines | CODE_GUIDELINES.md, CODING_GUIDELINES.md, 07_code_style_guide.md | Keep CODING + 07_style_guide. Move CODE_GUIDELINES to legacy/. |
| Design system | DESIGN_SYSTEM.md, 04_design_system.md | Keep DESIGN_SYSTEM.md. Move 04_design_system to legacy/ or merge. |
| Architecture | ARCHITECTURE.md (root), flach/ARCHITECTURE.md, 01_system_overview.md | Keep 01_system_overview + flach/ARCHITECTURE. Move root ARCHITECTURE.md to legacy/. |

## 3. Requirements archiving (needs user confirmation)

Move these delivered requirements to `01_project_requirements/archive/`:
requirement_client.md, requirement_i18n_news.md, requirement_rev21.md, rev24 through rev31.

**Keep active:** rev37 (open decision on standalone), rev38 (verification pending).

## 4. Status drift fixes (F-DOC-01)
Update rev25–29 headers from "In implementation" to "Implemented".

## 5. Numbering fix in current_state.md (F-DOC-05)
Two chapters numbered "3q" — renumber second to "3r".

## 6. Verification
- [ ] `arcive/` renamed to `archive/`
- [ ] All doc links in docs/README.md resolve
- [ ] GUIDELINES.md precedence table updated
- [ ] No broken internal links
