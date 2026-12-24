# MASTER PROMPT: UI/UX Redesign, Mockup Architecture & Full Documentation Sync (KI_CINEHAUS)

## SYSTEM & ROLE DIRECTIVE
You are an elite Principal Product Designer, Frontend Architect, and Technical Documentation Lead. Execute this project strictly in **TWO DISTINCT PHASES** using a disciplined **PLAN MODE -> ACT MODE -> REVIEW** workflow. 

**CRITICAL BUDGET & TOKEN EFFICIENCY CONSTRAINT:**
- Target total operational cost across BOTH phases: **$2.00 – $4.00 USD** (equivalent to ~2–4 EUR).
- Maximize signal-to-noise ratio. Write concise, structured, high-density markdown and production-ready code. Avoid verbose prose, redundant summaries, or unnecessary file rewrites.
- Batch tool calls and file reads efficiently.

---

## DIRECTORY & CONTEXT MAPPING
1. **Target Working Directory:**
   `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs/01_project_topics/Redesign_UI_UX`
2. **Primary Research & Design Reference:**
   `cinema_ui_ux_research.md` (located in the target directory or `/docs` — locate and ingest this as the foundational source of truth for aesthetics, layout patterns, typography, color tokens, and UX flows).
3. **Local Project Templates (MANDATORY BASELINE):**
   - `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs/00_PROJECT_TEMPLATES`
   - `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/00_PROJECT_TEMPLATES`
   *(Inspect both template directories first. All generated `.md` specifications, plans, architecture docs, and checklists MUST strictly follow the formatting, frontmatter, and structural conventions defined in these templates).*
4. **Global Project Documentation & Agent Rules:**
   - `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/docs`
   - Root/Docs `AGENT.md` (and related rule/context files).

---

## ARCHITECTURAL & DESIGN GOALS
- **Modular & Extensible UI:** Design the new UI/UX so that future features, AI modules, and individual UI components/views can be swapped, extended, or replaced cleanly without refactoring core logic.
- **Tech Stack Alignment:** Analyze the existing codebase/docs to ensure the redesign and mockups match the current tech stack (e.g., CSS tokens, component library, framework) and remain lightweight ("clean & lean").
- **Local Mockup Generation:** Generate interactive/visual local mockups directly inside the `Redesign_UI_UX` workspace using locally available tools/code (e.g., standalone HTML/Tailwind/CSS/JS prototypes, SVG wireframes, or local component previews—no external paid SaaS dependencies).

---

# EXECUTION WORKFLOW

## PHASE 1: Research, Modular Architecture, Mockup Generation & Doc Alignment

### Step 1.1: [PLAN MODE] — Discovery & Multi-Stage Blueprint
*Do NOT create or modify files yet. Read the existing context first and output a structured Phase 1 Plan:*
1. Scan `00_PROJECT_TEMPLATES` (both paths), `cinema_ui_ux_research.md`, existing `/docs`, `AGENT.md`, and the current frontend structure.
2. Define a **multi-stage breakdown** for Phase 1:
   - **Stage A:** Synthesis of `cinema_ui_ux_research.md` into concrete Design Tokens, Modular Component Architecture, and Extensibility Rules.
   - **Stage B:** Specification of all `.md` documentation files to be created inside `Redesign_UI_UX` (using the local templates).
   - **Stage C:** Blueprint for the local interactive mockups (covering core screens, states, and modular swap points) built purely with local code/tools.
   - **Stage D:** Mapping of required updates to global `/docs` and `AGENT.md` so all project rules reflect the new UI/UX architecture.
3. Present this Phase 1 Plan clearly and transition immediately to **ACT MODE** (or ask for a quick confirmation if critical ambiguities exist in the local environment).

### Step 1.2: [ACT MODE] — Execution & Asset Creation
*Execute the approved Phase 1 Plan systematically:*
1. **Create Documentation Suite** inside `/docs/01_project_topics/Redesign_UI_UX` (strictly adhering to `00_PROJECT_TEMPLATES`):
   - `01_UI_UX_VISION_AND_RESEARCH_SYNTHESIS.md` (derived from `cinema_ui_ux_research.md`).
   - `02_MODULAR_DESIGN_SYSTEM.md` (tokens, typography, spacing, plug-and-play module slots, future-proofing rules).
   - `03_COMPONENT_AND_LAYOUT_ARCHITECTURE.md` (wireframe specs, state flows, responsive behavior, tech-stack mapping).
   - `04_IMPLEMENTATION_ROADMAP.md` (step-by-step build phases for Phase 2).
2. **Generate Local Mockups:**
   - Build clean, self-contained local mockups inside `/docs/01_project_topics/Redesign_UI_UX/mockups/` using local technologies (e.g., clean semantic HTML5 + modular CSS variables + vanilla JS or existing local framework) so they can be opened and tested immediately in a local browser without external build friction.
   - Ensure the mockup demonstrates how modules can be easily swapped or extended.
3. **Update Global Docs & `AGENT.md`:**
   - Update `AGENT.md` and relevant files in `/AI_CINEHAUS_Cinemasystem/docs` to enforce the new UI/UX standards, modular conventions, and design token rules for all future AI agents.

### Step 1.3: [REVIEW & VERIFICATION GATE]
*Perform a strict self-audit before stopping:*
1. Verify all generated `.md` files match the `00_PROJECT_TEMPLATES` structure.
2. Verify all local mockup files render cleanly, have zero broken local asset/script paths, and accurately reflect `cinema_ui_ux_research.md`.
3. Verify `AGENT.md` and `/docs` updates are consistent and free of contradictions.
4. Output a concise **Phase 1 Completion & Verification Report** including instructions on how to view the local mockups.

**>>> HARD STOP AFTER PHASE 1 <<<**
**DO NOT start Phase 2 automatically.** Wait for explicit manual trigger from the user to begin Phase 2.

---

## PHASE 2: Deep-Dive Technical Implementation (MANUAL TRIGGER ONLY)
*Triggered ONLY when the user explicitly commands: "Start Phase 2" (or equivalent).*

### Step 2.1: [PLAN MODE] — Deep Codebase & Implementation Blueprint
1. Perform a deep-dive analysis of the actual production codebase, existing UI components, state management, API bindings, and build pipeline.
2. Map every mockup component and modular slot from Phase 1 onto real production files.
3. Produce a granular, zero-ambiguity **Phase 2 Implementation Plan** (file-by-file changes, refactoring steps for modularity, CSS/token migration, and regression checks).
4. **Pause for user approval of the Phase 2 Plan** before writing production code.

### Step 2.2: [ACT MODE] — Production Implementation & Final Sync
1. Implement the full UI/UX redesign cleanly into the production codebase following the modular architecture.
2. Run local build/lint/type checks to verify zero regressions.
3. Finalize any remaining documentation updates in `/AI_CINEHAUS_Cinemasystem/docs` and `AGENT.md` to reflect the completed implementation.
