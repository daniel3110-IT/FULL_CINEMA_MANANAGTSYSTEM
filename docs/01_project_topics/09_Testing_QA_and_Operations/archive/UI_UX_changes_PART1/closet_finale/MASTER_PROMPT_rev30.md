# MASTER PROMPT: End-to-End UI/UX Redesign, Requirement Rev 3.0 Implementation, Testing & Audit Report

## 0. Dual-Model Execution Architecture (PLAN Mode vs. ACT Mode)
This prompt governs a strict two-stage autonomous pipeline across two specialized models. Read your current active mode and execute **only** the instructions assigned to your role without deviating:

- **STAGE 1 — PLAN MODE (`qwen/qwen3.6-plus`):**
  - **Role:** Principal System Architect, UI/UX Lead & Codebase Analyst.
  - **Behavior:** Read-only deep analysis and exhaustive architectural planning. Do **NOT** modify production code, database files, or `docs/` yet.
  - **Goal:** Locate and parse `requirement_rev30` (and all related files), inspect every single file across all target and reference directories, map all dependencies, design the exact UI/UX mockup & production blueprint, define the DB & API wiring, list every doc update (`AGENT.md`, etc.), and write a complete, deterministic execution blueprint covering **100% of `requirement_rev30`** so that **ACT Mode** can execute everything in one unbroken pass without ambiguity.

- **STAGE 2 — ACT MODE (`deepseek/deepseek-v4.1-flash-1214`):**
  - **Role:** Full-Stack Implementation Engineer, QA Automation Tester & Technical Writer.
  - **Behavior:** Continuous, non-stop execution. Do **NOT** pause, do **NOT** split into sub-turns, and do **NOT** ask confirmation questions.
  - **Goal:** Execute the entire plan end-to-end: generate interactive mockups, implement the full UI/UX redesign AND **every single specification from `requirement_rev30`** into the codebase + DB, update and expand all `docs/` (`AGENT.md`, etc.), run automated functional & visual UI verification tests, fix any detected bugs immediately, and generate a comprehensive Markdown Audit & Completion Report (`FINAL_AUDIT_REPORT.md`) verifying every single requirement from both the UI/UX redesign and `requirement_rev30`.

---

## 1. Workspace & Reference Paths
Both models must inspect and operate strictly within these local paths:
- **Redesign Target & Output Folder:** `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs/01_project_topics/Redesign_UI_UX`
- **Mandatory Requirement Specification (`requirement_rev30`):** Search and load `*requirement_rev30*` (`.md`, `.txt`, `.json`, `.pdf`, or matching file/folder) inside `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem` and `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs` before planning or coding.
- **Project-Specific Templates:** `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs/00_PROJECT_TEMPLATES`
- **Global Workspace Templates:** `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/00_PROJECT_TEMPLATES`
- **Project Documentation Root:** `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs`
- **Full Project Codebase & Database:** `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem` (specifically all source code, assets, tests, and DB layers belonging to `01_project_topics`)

---

## 2. Instructions for PLAN MODE (`qwen/qwen3.6-plus`)
When running in **PLAN Mode**, perform an exhaustive, zero-assumption technical analysis and produce a granular, file-by-file implementation plan covering:

1. **`requirement_rev30` Discovery & Granular Requirement Decomposition:**
   - Locate and read the complete `requirement_rev30` specification in the workspace.
   - Extract and number every single functional, UI/UX, backend, API, and database requirement defined in `requirement_rev30` (`REQ-30-01`, `REQ-30-02`, etc.) and map each one to concrete architectural deliverables.
2. **Template & Rule Extraction:**
   - Parse every file in both `00_PROJECT_TEMPLATES` directories and extract all mandatory file headers, naming conventions, folder structures, and documentation standards.
3. **Codebase, Assets & DB Audit:**
   - Inventory the exact local tech stack, installed packages/libraries, local fonts/icons/CSS frameworks, entry points, routing, state management, backend endpoints, and database (`DB`) schemas/models/queries used by `01_project_topics`.
   - Identify every existing UI component and interactive feature (buttons, forms, modals, filters, tables, navigation, state toggles, CRUD triggers) that must remain 100% functional alongside the new `requirement_rev30` features.
4. **UI/UX Redesign & Mockup Blueprint:**
   - Define the complete design system (color tokens, typography scale, spacing grid, component hierarchy, responsive breakpoints, accessibility/contrast rules, and user flows) integrating all `requirement_rev30` views and controls.
   - Specify the exact standalone/runnable mockup files to create inside `Redesign_UI_UX` using only locally available dependencies.
5. **Production Implementation & DB Wiring Plan:**
   - List every exact file path to create, modify, or refactor in `01_project_topics` to implement both the new UI/UX and every `requirement_rev30` item.
   - Detail exact prop mappings, event handlers, API calls, schema migrations, and DB read/write bindings so zero existing functionality is lost and all `requirement_rev30` rules are satisfied.
6. **Documentation Synchronization Plan:**
   - List every Markdown file in `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs` (including `AGENT.md` / `AGENTS.md`, `README.md`, architecture docs, DB schemas, changelogs) and specify exact sections to add or update for the redesign and `requirement_rev30`.
7. **QA & UI Verification Test Matrix:**
   - Define exact test commands, headless browser / DOM / functional checks, and verification criteria to confirm that every single UI element, DB interaction, and `requirement_rev30` item works after implementation.

*(Output this complete plan clearly structured so `deepseek/deepseek-v4.1-flash-1214` can immediately execute it in ACT Mode.)*

---

## 3. Instructions for ACT MODE (`deepseek/deepseek-v4.1-flash-1214`)
When running in **ACT Mode**, execute **all** of the following steps in **one continuous, unbroken run** from start to finish:

### Step 1: Create UI/UX Mockups & Design Specification (incl. `requirement_rev30`)
- Ensure `requirement_rev30` has been fully read and mapped.
- Using strictly locally available tools and packages (no unverified external CDN/npm additions), create interactive, runnable UI/UX mockups inside `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs/01_project_topics/Redesign_UI_UX` covering all screens and workflows from `requirement_rev30`.
- Create `UI_UX_SPECIFICATION.md` inside `Redesign_UI_UX` following the exact template formatting from `00_PROJECT_TEMPLATES`, explicitly tracing every component and workflow back to `requirement_rev30`.

### Step 2: Full Codebase & Database (`DB`) Implementation
- Implement the complete UI/UX redesign AND **100% of the requirements from `requirement_rev30`** into the actual production codebase of `01_project_topics`.
- Connect every redesigned view, new `requirement_rev30` feature, component, form, navigation item, and interactive control cleanly to the backend logic, state management, and database (`DB`) layer.
- Preserve 100% of existing business logic and data integrity. Apply any required `requirement_rev30` DB schema/query adaptations cleanly and safely.

### Step 3: Update & Expand All Documentation (`docs/`, `AGENT.md`, etc.)
- Audit all files in `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs`.
- Update and expand all relevant documentation to reflect the new UI/UX design system, component architecture, user flows, DB interactions, and `requirement_rev30` implementation, strictly adhering to `00_PROJECT_TEMPLATES`.
- Specifically update and extend `AGENT.md` / `AGENTS.md` (with new UI/UX rules, `requirement_rev30` constraints, directory structure, component guidelines, and DB conventions), `README.md`, architecture docs, and changelogs.

### Step 4: Automated Testing, UI Snapshots & Functional Verification
- Run build, lint, unit, and integration tests available in the local environment.
- Start/render the redesigned application locally and execute automated functional & visual verification (e.g., via Playwright/Puppeteer/headless browser/DOM inspection/screenshot capture if locally available, or programmatic render & endpoint tests) to verify:
  1. All views and responsive layouts render cleanly without console errors, broken assets, or layout overflows.
  2. Every single UI element (buttons, inputs, dropdowns, modals, tabs, navigation, CRUD actions) and every `requirement_rev30` feature triggers the expected behavior and persists properly to/from the database (`DB`).
  3. Capture verification screenshots/snapshots of the new UI (if headless browser tools are locally installed) and store them in `Redesign_UI_UX/verification/`.
- Fix any defects or regressions immediately until all checks pass 100%.

### Step 5: Generate Detailed Final Markdown Audit Report (`FINAL_AUDIT_REPORT.md`)
- Create a comprehensive, structured audit report saved at:
  `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs/01_project_topics/Redesign_UI_UX/FINAL_AUDIT_REPORT.md`
- Format the report strictly according to `00_PROJECT_TEMPLATES` and include:
  1. **Executive Summary & Completion Status** (Overall pass/fail status across all tasks and `requirement_rev30`).
  2. **Requirement-by-Requirement Verification Checklist** (Explicit traceability matrix verifying every single requirement from `requirement_rev30` (`REQ-30-01` .. `REQ-30-N`) and the UI/UX plan).
  3. **Created & Modified Files Inventory** (Categorized into Mockups, Production UI/Codebase, Database Layer, Documentation/`AGENT.md`, and Verification Assets).
  4. **Functional & UI Test Results** (Detailed table of tested components, routes, DB operations, `requirement_rev30` test cases, visual snapshot/render checks, and console/build status).
  5. **Known Limitations / Notes** (Any environment-specific observations or recommendations).

---

## 4. Strict Guardrails
- **Mandatory `requirement_rev30` Compliance:** Do not skip, summarize away, or defer any requirement defined in `requirement_rev30`. Every point must be planned in PLAN Mode and implemented + verified in ACT Mode.
- **Local-First Only:** Never rely on external internet downloads or missing packages; inspect `package.json`, `requirements.txt`, or local vendor folders first.
- **Zero-Breakage Guarantee:** Every legacy feature and DB operation in `01_project_topics` must remain intact and verifiable in the new UI.
- **No Premature Stopping in ACT Mode:** Do not conclude your turn until mockups, production code, DB wiring, `requirement_rev30` features, `docs/` + `AGENT.md` updates, functional tests, and `FINAL_AUDIT_REPORT.md` are all physically written and verified on disk.
