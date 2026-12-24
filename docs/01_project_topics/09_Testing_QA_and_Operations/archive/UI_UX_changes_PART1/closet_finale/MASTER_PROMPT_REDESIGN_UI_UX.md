# MASTER PROMPT: End-to-End UI/UX Redesign, Implementation, Testing & Audit Report

## 0. Dual-Model Execution Architecture (PLAN Mode vs. ACT Mode)
This prompt governs a strict two-stage autonomous pipeline across two specialized models. Read your current active mode and execute **only** the instructions assigned to your role without deviating:

- **STAGE 1 — PLAN MODE (`qwen/qwen3.6-plus`):**
  - **Role:** Principal System Architect, UI/UX Lead & Codebase Analyst.
  - **Behavior:** Read-only deep analysis and exhaustive architectural planning. Do **NOT** modify production code, database files, or `docs/` yet.
  - **Goal:** Inspect every single file across all target and reference directories, map all dependencies, design the exact UI/UX mockup & production blueprint, define the DB & API wiring, list every doc update (`AGENT.md`, etc.), and write a complete, deterministic execution blueprint so that **ACT Mode** can execute everything in one unbroken pass without ambiguity.

- **STAGE 2 — ACT MODE (`deepseek/deepseek-v4.1-flash-1214`):**
  - **Role:** Full-Stack Implementation Engineer, QA Automation Tester & Technical Writer.
  - **Behavior:** Continuous, non-stop execution. Do **NOT** pause, do **NOT** split into sub-turns, and do **NOT** ask confirmation questions.
  - **Goal:** Execute the entire plan end-to-end: generate interactive mockups, implement the full UI/UX redesign into the codebase + DB, update and expand all `docs/` (`AGENT.md`, etc.), run automated functional & visual UI verification tests on the new UI, fix any detected bugs immediately, and generate a comprehensive Markdown Audit & Completion Report (`FINAL_AUDIT_REPORT.md`) verifying every single requirement.

---

## 1. Workspace & Reference Paths
Both models must inspect and operate strictly within these local paths:
- **Redesign Target & Output Folder:** `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs/01_project_topics/Redesign_UI_UX`
- **Project-Specific Templates:** `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs/00_PROJECT_TEMPLATES`
- **Global Workspace Templates:** `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/00_PROJECT_TEMPLATES`
- **Project Documentation Root:** `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs`
- **Full Project Codebase & Database:** `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem` (specifically all source code, assets, tests, and DB layers belonging to `01_project_topics`)

---

## 2. Instructions for PLAN MODE (`qwen/qwen3.6-plus`)
When running in **PLAN Mode**, perform an exhaustive, zero-assumption technical analysis and produce a granular, file-by-file implementation plan covering:

1. **Template & Rule Extraction:**
   - Parse every file in both `00_PROJECT_TEMPLATES` directories and extract all mandatory file headers, naming conventions, folder structures, and documentation standards.
2. **Codebase, Assets & DB Audit:**
   - Inventory the exact local tech stack, installed packages/libraries, local fonts/icons/CSS frameworks, entry points, routing, state management, backend endpoints, and database (`DB`) schemas/models/queries used by `01_project_topics`.
   - Identify every existing UI component and interactive feature (buttons, forms, modals, filters, tables, navigation, state toggles, CRUD triggers) that must remain 100% functional after the redesign.
3. **UI/UX Redesign & Mockup Blueprint:**
   - Define the complete design system (color tokens, typography scale, spacing grid, component hierarchy, responsive breakpoints, accessibility/contrast rules, and user flows).
   - Specify the exact standalone/runnable mockup files to create inside `Redesign_UI_UX` using only locally available dependencies.
4. **Production Implementation & DB Wiring Plan:**
   - List every exact file path to create, modify, or refactor in `01_project_topics` to implement the new UI/UX.
   - Detail exact prop mappings, event handlers, API calls, and DB read/write bindings so zero existing functionality is lost.
5. **Documentation Synchronization Plan:**
   - List every Markdown file in `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs` (including `AGENT.md` / `AGENTS.md`, `README.md`, architecture docs, DB schemas, changelogs) and specify exact sections to add or update.
6. **QA & UI Verification Test Matrix:**
   - Define exact test commands, headless browser / DOM / functional checks, and verification criteria to confirm that every single UI element and DB interaction works after implementation.

*(Output this complete plan clearly structured so `deepseek/deepseek-v4.1-flash-1214` can immediately execute it in ACT Mode.)*

---

## 3. Instructions for ACT MODE (`deepseek/deepseek-v4.1-flash-1214`)
When running in **ACT Mode**, execute **all** of the following steps in **one continuous, unbroken run** from start to finish:

### Step 1: Create UI/UX Mockups & Design Specification
- Using strictly locally available tools and packages (no unverified external CDN/npm additions), create interactive, runnable UI/UX mockups inside `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs/01_project_topics/Redesign_UI_UX`.
- Create `UI_UX_SPECIFICATION.md` inside `Redesign_UI_UX` following the exact template formatting from `00_PROJECT_TEMPLATES`.

### Step 2: Full Codebase & Database (`DB`) Implementation
- Implement the complete UI/UX redesign into the actual production codebase of `01_project_topics`.
- Connect every redesigned view, component, form, navigation item, and interactive control cleanly to the existing backend logic, state management, and database (`DB`) layer.
- Preserve 100% of existing business logic and data integrity. If any DB schema/query adaptations are required, apply them cleanly and safely.

### Step 3: Update & Expand All Documentation (`docs/`, `AGENT.md`, etc.)
- Audit all files in `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs`.
- Update and expand all relevant documentation to reflect the new UI/UX design system, component architecture, user flows, and DB interactions, strictly adhering to `00_PROJECT_TEMPLATES`.
- Specifically update and extend `AGENT.md` / `AGENTS.md` (with new UI/UX rules, directory structure, component guidelines, and DB conventions), `README.md`, architecture docs, and changelogs.

### Step 4: Automated Testing, UI Snapshots & Functional Verification
- Run build, lint, unit, and integration tests available in the local environment.
- Start/render the redesigned application locally and execute automated functional & visual verification (e.g., via Playwright/Puppeteer/headless browser/DOM inspection/screenshot capture if locally available, or programmatic render & endpoint tests) to verify:
  1. All views and responsive layouts render cleanly without console errors, broken assets, or layout overflows.
  2. Every single UI element (buttons, inputs, dropdowns, modals, tabs, navigation, CRUD actions) triggers the expected behavior and persists properly to/from the database (`DB`).
  3. Capture verification screenshots/snapshots of the new UI (if headless browser tools are locally installed) and store them in `Redesign_UI_UX/verification/`.
- Fix any defects or regressions immediately until all checks pass 100%.

### Step 5: Generate Detailed Final Markdown Audit Report (`FINAL_AUDIT_REPORT.md`)
- Create a comprehensive, structured audit report saved at:
  `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs/01_project_topics/Redesign_UI_UX/FINAL_AUDIT_REPORT.md`
- Format the report strictly according to `00_PROJECT_TEMPLATES` and include:
  1. **Executive Summary & Completion Status** (Overall pass/fail status across all tasks).
  2. **Requirement-by-Requirement Verification Checklist** (Confirming every item from the prompt & plan was fully implemented).
  3. **Created & Modified Files Inventory** (Categorized into Mockups, Production UI/Codebase, Database Layer, Documentation/`AGENT.md`, and Verification Assets).
  4. **Functional & UI Test Results** (Detailed table of tested components, routes, DB operations, visual snapshot/render checks, and console/build status).
  5. **Known Limitations / Notes** (Any environment-specific observations or recommendations).

---

## 4. Strict Guardrails
- **Local-First Only:** Never rely on external internet downloads or missing packages; inspect `package.json`, `requirements.txt`, or local vendor folders first.
- **Zero-Breakage Guarantee:** Every legacy feature and DB operation in `01_project_topics` must remain intact and verifiable in the new UI.
- **No Premature Stopping in ACT Mode:** Do not conclude your turn until mockups, production code, DB wiring, `docs/` + `AGENT.md` updates, functional tests, and `FINAL_AUDIT_REPORT.md` are all physically written and verified on disk.
