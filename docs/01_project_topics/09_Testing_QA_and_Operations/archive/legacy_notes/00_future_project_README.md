# 00_future_project — Backlog & Requirement Drafting Hub

This folder is the **staging ground for future work**: new features, backlog
items, bug tickets and raw topics that are **not yet implemented**. It is the
entry point for every client order / idea before it becomes code.

> **Separation of concerns**
> - **`docs/00_future_project/`** (this folder) — ideation, backlog, raw topic
>   intake, and **drafting** of `requirement_<name>.md`.
> - **`docs/01_project_requirements/`** — active requirement **execution**:
>   planning, implementation, completion reports and `/docs` synchronization.

## 1. Intake & drafting lifecycle

```
_New_Topics.md  →  requirement_<name>.md (draft, here)  →  handover to 01_project_requirements/
```

1. **Capture** the raw topic in [`_New_Topics.md`](../../../01_Vision_and_Concept/05_topic_intake_queue.md) (numbered
   `1…n`, status `[NEW]`).
2. **Draft** a standardized `requirement_<name>.md` using
   [`_project-templates/template_requirement.md`](../../../02_Architecture_and_SystemDesign/slice_blueprints/template_requirement.md).
   Group related requirements into a main project folder (e.g.
   [`Redesign_UI_UX/`](../Redesign_UI_UX/README.md)).
3. **Handover rule:** once a requirement is **ready for implementation**, it
   **moves** into `docs/01_project_requirements/` — it does not stay here.
   Empty = healthy.

> **Automation (for the AI agent):** when the user adds items to `_New_Topics.md`
> and triggers processing, the agent consults `README.md`, `AGENT.md`,
> `_project-templates/` and `docs/00_PROJECT_TEMPLATES/` and generates the
> standardized `requirement_<name>.md` files. See `_New_Topics.md` §2 for the
> parsing rules and `AGENT.md` §11 for the full lifecycle contract.

## 2. Handover to `docs/01_project_requirements/`

When a requirement is selected for implementation:

1. Create `docs/01_project_requirements/requirement_<name>/`.
2. **Move** `requirement_<name>.md` from here into that folder.
3. Run the mandatory **PLAN MODE** (analysis + implementation plan) and then
   **ACT MODE** (implementation + `completion_report.md`) per
   `docs/01_project_requirements/README.md`.

## 3. ⚠️ Strict Security Rule — No Git Actions by AI

> The AI agent must **never** run repository-mutating Git commands — no
> `git add`, `git commit`, `git push`, `git pull`, `git merge`, `git branch`,
> `git reset`, `git checkout`, `git stash`, or `gh`. All Git and GitHub
> operations are performed **manually by the user** for security reasons.
> At most, read-only inspection (`git status`) is allowed. The same rule applies
> in `AGENT.md` and across every template in `_project-templates/` and
> `docs/00_PROJECT_TEMPLATES/`.

## 4. Main project — `Redesign_UI_UX/`

The UI/UX Redesign initiative is grouped under [`Redesign_UI_UX/`](../Redesign_UI_UX/README.md)
with the standard sub-folder taxonomy (`docs/`, `analysis/`, `bugs/`,
`proposals/`, `chats/`). It contains the migrated UI/UX/design requirements
(M1–M3) plus the new Admin/Management page redesign requirement.

## 5. Requirements in this folder

### Roadmap M4–M5 (16.12.2026, Phase 05)

| File | Milestone |
|---|---|
| `requirement_m4_ratings_reviews.md` | M4 — Movie ratings & reviews (stars, reviews, moderation) |
| `requirement_m5_testing_external_apis.md` | M5 — Extended test suite & external cinema/movie metadata APIs |

*(M1 photo gallery, M2 UI/UX redesign and M3 design system & branding moved to `Redesign_UI_UX/`.)*

Each stub carries: goal, business rules, acceptance criteria, assigned lead role, AI model
tier + cost ceiling (FinOps matrix `docs/_project-templates/finops/FINOPS_MODEL_OPTIMIZATION_REPORT.md` §5).

### Open & new topics (16.12.2026, Phase 05)

| File | Topic |
|---|---|
| `requirement_codebase_internationalization.md` | Codebase & repository internationalization (English rename/audit, GitHub publishing) |
| `requirement_dev_test_consolidation.md` | Dev/test consolidation & cleanup (symlink audit, `dev_and_test/` verification, host gates) |
| `requirement_identity_ldap_audit.md` | Identity & LDAP audit (credential matrix, admin accounts, addon logins) |
| `requirement_stalwart_mail_server.md` | Stalwart mail server (JMAP/IMAP/SMTP, LDAP integration, DNS) |
| `requirement_webmail_client_integration.md` | Webmail / client integration (browser-based mail access, LDAP login) |
| `requirement_mailcow_evaluation.md` | Mailcow evaluation (keep, replace or retire — ADR) |
| `requirement_film_catalog_expansion.md` | Film catalog expansion (16 new films, 5 franchises, 5 cast/crew personalities DE/EN for special launch events) |
| `REQUIREMENTS_MEDIA_AND_SEED_DATA.md` | Media reorganization, 9 AI movie posters, SQL seed architecture & Master Admin Account (+ ACT-mode Master Prompt) |

Source list: `Open_New_Topics.md` (§1–2) plus the Phase 05 planning items.

## 6. Rules

- Only requirements that are **not yet implemented** live here — the folder
  must not become a graveyard. Empty = healthy.
- Implemented requirements move to `01_project_requirements/` (single source
  of truth for the delivered state).
- Research-only / outlook documents (e.g. the SaaS roadmap) stay in
  `04_status_and_history/` — this folder is for concrete, actionable requirements.
- **English only**; naming `requirement_<topic>.md`; style `docs/guidelines/GUIDELINES.md`.
- **No Git Actions by AI** (see §3).

## 7. Planning / Audit 12/2026

Phase-1 audit and Phase-2 implementation planning live in
`docs/01_project_requirements/archive/rcode_capture-code-implementer/`:
`audit_Planung_dodu/` (01–08), `analyse_implementierung/` (01–04) and working
results in `doku/` (G1 verification reports, chat export).

> Note: the `Vorbereitung_Phase/` folder referenced in older audit notes is not
> present in this workspace (documented gap — see
> `analyse_implementierung/04_doku_updates_ki_cinehaus.md` §K).
