# Phase 04 — Template Audit & Standalone GitHub Repository Export (Workstream 4)

> Status: **DONE** (16.12.2026) · Depends on: Phase 02 (FinOps report in suite) · Gate: `code_audit.py` exit 0, TREES_EQUAL, secret scan clean

## 1. Objective

1. Audit the entire `docs/_project-templates/` suite (integrating the role definitions from
   `docs/01_project_requirements/rcode_capture-code-implementer/_project_projekt_manahmet tempalet/roles/`)
   for consistency, completeness and reusability; fix outdated templates.
2. Assess GitHub readiness, rewrite the README for standalone usage, and **copy** the finalized
   suite to `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/KI_PROJECT_TEMPLATES/`.

## 2. Known input (verified in Plan Mode)

- `docs/_project-templates/` — v1.0.0: `AGENTS.md`, `EXPERT_ROLES.md`, `TEMPLATE_INDEX.md`,
  `README.md`, `roles/` (21 personas, `_routing_matrix.md`), `blueprints/` (incl. FE/BE/api-contract),
  `tiers/`, `workflows/`, `skills/`, `finops/` (+ `reference/model-routing-recommendations.md`).
- Diverged duplicate: `…/rcode_capture-code-implementer/_project_projekt_manahmet tempalet/`
  — older directory map (no FE/BE/api blueprints section in README). **Reconcile → `_project-templates/` is canonical.**
- Export target `KI_PROJECT_TEMPLATES/` does **not** exist yet (clean export).

## 3. Target files

| File | Action |
|---|---|
| `docs/_project-templates/**` | audit; fix drift; integrate `finops/FINOPS_MODEL_OPTIMIZATION_REPORT.md`; integrate roles from the tempalet copy if diverged |
| `docs/_project-templates/README.md` | rewrite for standalone GitHub usage (installation, folder structure, role usage, FinOps guidelines) |
| `…/_project_projekt_manahmet tempalet/` | reduce to pointer + roles (no role content deleted) |
| `KI_PROJECT_TEMPLATES/**` (export) | **create** (git init optional; `.gitignore`/LICENSE present) |
| `docs/README.md` | index note |

## 4. Assigned role

- Lead: `quality-docs/lead-senior-audit-specialist.md`
- Support: `quality-docs/senior-documentation-specialist.md`, `strategy-management/lead-technical-strategist.md` (reusability/trade-offs)

## 5. Model tier

**Mid** audit (DeepSeek V4 Pro); **Low** bulk edits — **High-End required: No.**

## 6. Step-by-step checklist — COMPLETED 16.12.2026

- [x] Tree diff: 13 differences (canonical newer on every differing file; 6 canonical-only files: `blueprints/api|frontend|backend`, `finops/FINOPS_MODEL_OPTIMIZATION_REPORT.md`, 2 OpenRouter analyses) — nothing newer in the tempalet copy
- [x] Consolidation decision: canonical = `docs/_project-templates/` (nothing to copy back from tempalet)
- [x] GitHub-readiness audit: no real credentials (secret scan clean: ghp_/sk-/PRIVATE KEY grep → 0 hits), LICENSE present, `.gitignore` added (canonical + export), English-only, `TEMPLATE_INDEX.md` complete
- [x] Rewrote `_project-templates/README.md` for standalone GitHub — v1.1.0: problem/guardrails table, installation A/B/C, folder structure, role usage (`_routing_matrix`), FinOps guidelines (85/12/3 + empirical $73.91→$16.88), reading order, tiers, principles, versioning
- [x] Copied suite → `KI_PROJECT_TEMPLATES/` (outside repo root) — **TREES_EQUAL**, 99 files + `.gitignore` = 100
- [x] Tempalet copy: README → pointer text (roles/ untouched, nothing deleted)
- [x] `docs/README.md` updated (v1.1.0 canonical + export mention) + handoff

**GitHub publish reminder (user action):** `cd ../KI_PROJECT_TEMPLATES && git init && git add -A && git commit -m "Initial template suite v1.1.0"` then push + enable "Template repository" in GitHub settings.

## 7. Verification criteria

- Link checker / grep: no broken relative links inside the exported suite.
- Secret scan clean (`code_audit.py`-style patterns + manual grep for `$`-values / passwords).
- Exported tree matches canonical suite 1:1.
- Source repo gates still green (`code_audit.py` exit 0).
- `docs/README.md` updated.

## 8. Handoff duty

Update `chat_handoff/EXTERNAL_CHAT_HANDOFF.md` → Phase 04 DONE + snapshot; next: `05_phase_mvp_and_roadmap.md`.
