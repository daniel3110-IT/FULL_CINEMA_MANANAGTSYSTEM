# OpenRouter & Cline Project Template: Cost-Efficient Model Routing & Multi-Phase Workflow (No Anthropic)

> **Purpose:** Reusable master project template for AI-assisted software architecture, UI/UX design, infrastructure automation, and multi-file implementation using **Cline** and **OpenRouter** (strictly excluding Anthropic models).  
> **Reference Baseline:** Pricing, context windows, and benchmark metrics calibrated to **December 2026** market rates.

---

## 1. Project Configuration Variables (Customize Before Use)

Replace the following placeholders with your target project parameters before executing the prompts in Section 5:

| Variable | Description | Example Value |
| :--- | :--- | :--- |
| `{{PROJECT_NAME}}` | Name of the target project or module | `AI_CINEHAUS_Cinemasystem` / `rcode_capture-code-implementer` |
| `{{TARGET_PROJECT_DIR}}` | Absolute path to the specific feature/project folder | `/path/to/project/docs/00_future_project/target_module` |
| `{{GLOBAL_DOCS_DIR}}` | Absolute path to parent architecture & convention docs | `/path/to/project/docs` |
| `{{PLANNING_OUTPUT_DIR}}` | Directory where Phase 1B planning artifacts are saved | `{{TARGET_PROJECT_DIR}}/analyse_implementierung/` |
| `{{BUDGET_CAP_USD}}` | Target OpenRouter budget ceiling for a full run | `$10.00 – $20.00` (Expected burn: `~$2.40 – $4.10`) |

---

## 2. Standard Cline Model Assignment (Fixed Daily Setup)

To eliminate constant manual model switching while balancing reasoning depth, multimodal vision capabilities, and execution speed, configure Cline with the following static baseline:

| Cline Mode | Primary Model (OpenRouter ID) | List Price (In / Out per 1M) | Cached Read Price | Core Role & Technical Strengths |
| :--- | :--- | :--- | :--- | :--- |
| **PLAN Mode** *(Standard Default)* | **`qwen/qwen3.6-plus`** | `$0.325 / $1.95` | `~$0.0325 / 1M` | **All-Round Architect:** Covers multimodal UI/design checks, code audits (`73.4% SWE-bench`), and infra (`53.2% Terminal-Bench 2.1`) with a `1M` context window. Saves `~70%` vs. flagship models. |
| **PLAN Mode** *(Final QA / Sign-Off)* | **`qwen/qwen4-max`** | `$1.425 / $4.275` | `~$0.071 / 1M` | **Flagship Auditor:** Used exclusively in Phase 3 final verification, critical core migrations, and complex multi-system architectures (`74% Vibe Code Bench`). |
| **ACT Mode** *(Permanent Default)* | **`deepseek/deepseek-v4.1-flash-1214`** | `$0.036 / $0.50` *(or `$0.018 / $0.45` base tier)* | `~$0.005 / 1M` | **High-Speed Implementer:** Optimized for parallel tool calls and computer use (`296 tok/s`, `1.05M` context). Handles `~90%` of file writes, refactoring, scripts, and Markdown generation. |

### Key Model Selection Trade-Offs
* **Why `qwen/qwen3.6-plus` over `nvidia/nemotron-3-ultra` for PLAN Mode:** Although `nvidia/nemotron-3-ultra` (`$0.25 / $2.00`) excels at Linux/K8s infrastructure, it **lacks vision capabilities**, making it unsuitable when screenshots or UI layouts need inspection.
* **Why `deepseek/deepseek-v4.1-flash-1214` over `qwen/qwen4-35b-a3b` for ACT Mode:** While `qwen/qwen4-35b-a3b` (`$0.024–$0.029 / $0.175`) is slightly cheaper on output and multimodal, `deepseek-v4.1-flash-1214` delivers superior multi-file refactoring accuracy and fewer conversation turns via parallel tool execution.

---

## 3. Domain-Specific Routing Matrix (85 / 12 / 3 Rule)

For specialized tasks outside the default Cline setup, follow the **85 / 12 / 3 allocation rule**:
* **85% Daily Execution (Workers):** Ultra-low-cost models (`~$0.005–$0.015 / 1M` effective cached cost) for routine code, CSS, scripts, and logs.
* **12% Planning & Audits (Mid-Tier):** Strong reasoning models (`~$0.05–$0.20 / 1M` effective) for security, database schemas, and architecture.
* **3% Frontier Edge Cases (Flagship):** Reserved for critical migrations, multi-cluster rollouts, or holistic video/UX audits (`~$0.25–$0.45 / 1M` effective).

### 3.1 UI / UX Design, Frontend & Visual Checks
| Task Tier | Recommended Model | List Price (In / Out) | Effective Cached Cost | Best Use Case |
| :--- | :--- | :--- | :--- | :--- |
| **Routine UI / CSS / SVG** | `qwen/qwen4-35b-a3b` | `$0.029 / $0.175` | `~$0.007 / 1M` | Multimodal Tailwind/CSS tweaks and component implementation. |
| **Screenshot-to-Code & Layout** | `nvidia/nemotron-3.5-super-vl` | `$0.06 / $0.35` | `~$0.015 / 1M` | Specialized vision model for layout verification and UI diffs. |
| **Zero-Cost UI Sub-Agent** | `nvidia/nemotron-3-nano-omni` | `$0.00 / $0.00` | `$0.00 / 1M` | Free multimodal checks (text/image/video) for rapid visual regression. |
| **Design System & Figma Audit** | `google/gemini-3.8-flash` or `qwen/qwen3.6-plus` | `$0.82 / $4.13` *(Qwen: `$0.325 / $1.95`)* | `~$0.08–$0.15 / 1M` | Frontend architecture planning and design-token consistency audits. |
| **Frontier UI & Video Audits** | `qwen/qwen4-max` or `google/gemini-4-carbon` | `$1.425 / $4.275` *(Gemini: `$4.00 / $20.00`)* | `~$0.25–$0.45 / 1M` | Holistic UX video walkthrough audits (`Gemini 4 Carbon`) or complex UI systems (`Qwen4 Max`). |

### 3.2 Software Engineering, Refactoring & Security
| Task Tier | Recommended Model | List Price (In / Out) | Effective Cached Cost | Best Use Case |
| :--- | :--- | :--- | :--- | :--- |
| **Daily Coding & Bugfixes** | `deepseek/deepseek-v4.1-flash-1214` | `$0.018 / $0.45` | `~$0.005 / 1M` | Primary workhorse covering 90% of daily implementation tasks. |
| **TDD Loops & Sub-Agent** | `z-ai/glm-5.3` or `qwen/qwen3.8-27b` | `$0.07 / $1.40` *(Qwen: `$0.06 / $1.96`)* | `~$0.015 / 1M` | Fast test-driven development loops and `1M`-context code checks. |
| **Deep Refactoring & Security** | `deepseek/deepseek-v4-pro` | `$0.90 / $1.50` | `~$0.15 / 1M` | Database schema design and security reviews with low output cost. |
| **Standard Architecture Plan** | `z-ai/glm-5.4` or `nvidia/nemotron-3-ultra` | `$1.20 / $4.00` *(Ultra: `$0.25 / $2.00`)* | `~$0.05–$0.20 / 1M` | High-speed flagship reasoning (`GLM-5.4` at `196 tok/s`) for clean system design. |
| **Core Migrations & Deep Audit** | `qwen/qwen4-max` or `meta/muse-wonder` | `$1.425 / $4.275` *(Meta: `$4.00 / $20.00`)* | `~$0.25–$0.45 / 1M` | Large multi-file refactorings (`Muse Wonder`: `53.5%` Terminal-Bench; `Qwen4 Max`: `49.5%`). |

### 3.3 Infrastructure, DevOps & Automation (Docker, Proxmox, Ansible, Terraform)
| Task Tier | Recommended Model | List Price (In / Out) | Effective Cached Cost | Best Use Case |
| :--- | :--- | :--- | :--- | :--- |
| **Scripts & Log Analysis** | `deepseek/deepseek-v4.1-flash-1214` | `$0.018 / $0.45` | `~$0.005 / 1M` | Parsing large syslogs (`1M` context) and writing Python/Bash automation. |
| **YAML, HCL & CIS Compliance** | `z-ai/glm-5.3` or `qwen/qwen-3-coder` | `$0.07 / $1.40` *(Qwen: `$0.32 / $1.28`)* | `~$0.015–$0.05 / 1M` | Configuration validation, CIS hardening checks, and IaC boilerplate. |
| **Terraform & Network Audits** | `deepseek/deepseek-v4-pro` | `$0.90 / $1.50` | `~$0.15 / 1M` | Detecting logic flaws in Terraform states, VLAN setups, and Ansible idempotency. |
| **Critical Infra & HA Clusters** | `nvidia/nemotron-3-ultra` or `z-ai/glm-5.4` | `$0.25 / $2.00` *(GLM: `$1.20 / $4.00`)* | `~$0.05–$0.20 / 1M` | Linux kernel tuning, Kubernetes, and High-Availability cluster architecture. |
| **Multi-Cluster DR & Zero-Trust** | `qwen/qwen4-max` or `meta/muse-wonder` | `$1.425 / $4.275` *(Meta: `$4.00 / $20.00`)* | `~$0.25–$0.45 / 1M` | Disaster recovery rollouts (`Qwen4 Max`: `72.6% AutomationBench`) and zero-trust designs. |

---

## 4. Cost Estimation & Operational Guardrails

### 4.1 Expected End-to-End Run Cost (Including Cline Context Overhead)
Estimates account for Cline's repeated system prompt transmission, file tree context, and prompt-cache invalidations after file edits:

| Workflow Phase | Cline Mode Flow | Model Transition | Objective | Estimated Cost |
| :--- | :--- | :--- | :--- | :--- |
| **Phase 1** *(Task 1)* | **PLAN** $ightarrow$ **ACT** | `qwen/qwen3.6-plus` $ightarrow$ `deepseek/deepseek-v4.1-flash-1214` | 4-pillar audit & generation of `.md` planning blueprints in `{{PLANNING_OUTPUT_DIR}}` | `~$1.20 – $1.80` |
| **Phase 2** *(New Task 2)* | **PLAN** $ightarrow$ **ACT** | `qwen/qwen3.6-plus` $ightarrow$ `deepseek/deepseek-v4.1-flash-1214` | Sequential implementation of code fixes, refactorings & global doc updates | `~$0.80 – $1.50` |
| **Phase 3** *(New Task 3)* | **PLAN** *(+ ACT if needed)* | **`qwen/qwen4-max`** *(+ `deepseek-v4.1-flash-1214`)* | Independent final QA sign-off against Phase 1 plans and checklists | `~$0.40 – $0.80` |
| **Total Project Cycle** | — | — | **Full audit, implementation, and flagship QA verification** | **`~$2.40 – $4.10`** |

### 4.2 Mandatory Operational Rules
1. **Disable Terminal Execution (`execute_command`):** Never allow Cline to run shell commands if terminal integration hangs in your environment. Restrict prompts strictly to built-in file tools (`list_files`, `read_file`, `search_files`, `write_to_file`, `replace_in_file`).
2. **Enforce Task Splitting (`New Task +`):** Always open a fresh Cline task before starting **Phase 2** and **Phase 3** to prevent stale conversation history from inflating per-turn input token costs.
3. **Parallel File Reads:** Instruct models to batch `read_file` calls in parallel to minimize round-trips and maximize prompt-cache hits.
4. **Top-Up Fee Buffer:** Account for OpenRouter's `~5.5%` credit top-up fee (`~$0.55` per `$10` or `~$1.10` per `$20`).

---

## 5. Copy-Paste Master Prompts for Cline

### 5.1 Phase 1 & Phase 2 Master Prompt (Audit, Blueprint & Execution)

**Execution Steps:**
1. Open a **New Task (+)** in Cline.
2. Set Mode to **PLAN** (`qwen/qwen3.6-plus`) and paste the prompt below (with your paths filled in).
3. After **Phase 1A** finishes, switch to **ACT** (`deepseek/deepseek-v4.1-flash-1214`) in the same task and send: `Proceed with Phase 1B`.
4. Open a **New Task (+)** for **Phase 2**, set Mode to **PLAN**, and send: `Proceed with Phase 2A` (then switch to **ACT** and send: `Proceed with Phase 2B`).

```text
# MASTER WORKFLOW: AUDIT, ARCHITECTURE PLANNING & STEP-BY-STEP IMPLEMENTATION

## 0. CRITICAL SYSTEM & TOOL CONSTRAINTS (STRICTLY ENFORCED ACROSS ALL PHASES)
- **NO TERMINAL COMMANDS:** NEVER use `execute_command` or run any shell/terminal commands under any circumstances (terminal shell integration hangs indefinitely in this environment).
- **ALLOWED TOOLS ONLY:** Use exclusively Cline's built-in file tools: `list_files`, `read_file`, `search_files`, `write_to_file`, and `replace_in_file`.
- **TOKEN & CONTEXT EFFICIENCY:** Read files in parallel batches whenever possible to minimize conversation rounds and token overhead.
- **PATHS:**
  - **Target Project Directory:** `{{TARGET_PROJECT_DIR}}`
  - **Parent Reference & Global Docs Directory:** `{{GLOBAL_DOCS_DIR}}`
  - **Generated Planning Output Directory:** `{{PLANNING_OUTPUT_DIR}}`

---

## 1. CURRENT ACTIVE STEP: PHASE 1A — DEEP-DIVE AUDIT & PLANNING (PLAN MODE)
You are currently in **PLAN MODE** (`qwen/qwen3.6-plus`). Do NOT modify or create any files yet. Execute the following discovery and deep-dive analysis right now:

1. **Full Discovery & Parallel Read:**
   - Run recursive `list_files` on both `{{TARGET_PROJECT_DIR}}` and `{{GLOBAL_DOCS_DIR}}`.
   - Read all files inside `{{TARGET_PROJECT_DIR}}` (and its subdirectories) as well as all relevant architectural, design, and convention files inside `{{GLOBAL_DOCS_DIR}}`.
   - Note: Everything inside `{{TARGET_PROJECT_DIR}}` represents the preparation, specification, and documentation blueprint for this project.

2. **Comprehensive 4-Pillar Audit:**
   - **Pillar 1 — Logical Consistency & Gap Analysis:** Identify contradictions, missing edge cases, ambiguous workflows, undefined interfaces, or incomplete specifications across all Markdown files.
   - **Pillar 2 — Code Structure, Refactoring & Modularity:** Audit proposed directory structures, module boundaries, data flows, error handling, and refactoring needs.
   - **Pillar 3 — Design & UX/UI Architecture:** Evaluate structural design patterns, user/developer flows, and interface specifications for clarity and completeness.
   - **Pillar 4 — Alignment with Global Documentation:** Compare everything against the global project standards, naming conventions, and architecture in `{{GLOBAL_DOCS_DIR}}`. Identify every parent documentation file that requires updates or cross-references.

3. **Master Implementation Blueprint Output:**
   - Present a complete, deeply structured, step-by-step master implementation plan in this response.
   - Every single step must include exact file paths, concrete technical/structural specifications, dependencies, and clear acceptance criteria so that it can be split into standalone Markdown planning documents and executed later by an ACT model (`deepseek/deepseek-v4.1-flash-1214`) without any guesswork.

---

## 2. SUBSEQUENT WORKFLOW DEFINITION (FOR NEXT STEPS AFTER YOUR PLAN)
Once you finish Phase 1A above, the user will switch to **ACT MODE** (`deepseek/deepseek-v4.1-flash-1214`) and instruct you to execute **Phase 1B**, followed later by **Phase 2** in a fresh task:

- **Phase 1B (ACT Mode — Create Planning Docs):**
  Using ONLY `write_to_file`, split your approved master blueprint into detailed, self-contained Markdown files inside `{{PLANNING_OUTPUT_DIR}}`:
  1. `01_audit_und_fehleranalyse.md` (All audit findings categorized by severity: Critical, Major, Minor)
  2. `02_architektur_und_design_plan.md` (Target architecture, folder layout, module specs, and UX/design structure)
  3. `03_step_by_step_implementierung.md` (Granular `- [ ] Step X` checklist with exact file paths, code/refactoring rules, and verification criteria)
  4. `04_doku_updates_global.md` (Exact updates and cross-references needed in `{{GLOBAL_DOCS_DIR}}`)

- **Phase 2 (Fresh Task — Controlled Execution & Documentation Updates):**
  1. **Phase 2A (PLAN Mode):** Read `{{PLANNING_OUTPUT_DIR}}` and verify step dependencies before starting edits.
  2. **Phase 2B (ACT Mode):** Execute `03_step_by_step_implementierung.md` sequentially using ONLY `read_file`, `write_to_file`, and `replace_in_file`, apply all fixes/refactorings in `{{TARGET_PROJECT_DIR}}`, update `{{GLOBAL_DOCS_DIR}}` per `04_doku_updates_global.md`, and mark completed steps as `[x]`.

---

**BEGIN NOW WITH PHASE 1A (PLAN MODE): Discover and read the files, perform the full 4-pillar audit, and output the complete Master Implementation Blueprint.**
```

---

### 5.2 Phase 3 Prompt: Final Flagship QA & Sign-Off Audit (`qwen/qwen4-max`)

**Execution Steps:**
1. Open a **New Task (+)** in Cline.
2. Change the Cline **PLAN** model in settings to **`qwen/qwen4-max`** (keep **ACT** on `deepseek/deepseek-v4.1-flash-1214`).
3. Set Mode to **PLAN** and paste the prompt below:

```text
# PHASE 3: FINAL QUALITY ASSURANCE & VERIFICATION AUDIT (PLAN MODE)

## CRITICAL SYSTEM CONSTRAINTS
- DO NOT use `execute_command` or any terminal/shell commands under any circumstances.
- Use ONLY Cline's built-in file tools (`list_files`, `read_file`, `search_files`).
- Read files in parallel batches to keep context rounds minimal.

## YOUR TASK
Perform a strict, independent final verification audit of everything completed in Phases 1 and 2 across:
1. `{{TARGET_PROJECT_DIR}}`
2. `{{PLANNING_OUTPUT_DIR}}`
3. `{{GLOBAL_DOCS_DIR}}`

## VERIFICATION CHECKLIST
1. **Checklist & Scope Completeness:** Verify that every item in `03_step_by_step_implementierung.md` is actually implemented in the target files—not just checked off as `[x]`.
2. **Audit Findings Resolution:** Cross-check `01_audit_und_fehleranalyse.md` to confirm that all Critical, Major, and Minor issues were genuinely resolved without introducing new regressions or contradictions.
3. **Architecture & Design Integrity:** Validate all modified/created files against `02_architektur_und_design_plan.md` (naming conventions, modularity, edge-case handling, UI/UX flows).
4. **Global Documentation Sync:** Verify that all required updates and cross-references listed in `04_doku_updates_global.md` were accurately applied inside `{{GLOBAL_DOCS_DIR}}`.

## OUTPUT FORMAT
- Provide a clear **Pass / Needs Fix** verdict for each of the 4 areas.
- If any discrepancies, leftover TODOs, or subtle bugs remain, list them as a concise, prioritized **Final Fix List** with exact file paths and instructions so I can switch to ACT mode (`deepseek/deepseek-v4.1-flash-1214`) to fix them immediately.
```

> **Post-Audit Cleanup:** If any fixes are required, switch to **ACT** and send: `Apply all fixes from your Final Fix List now`. Afterwards, reset the Cline **PLAN** model back to `qwen/qwen3.6-plus`.
