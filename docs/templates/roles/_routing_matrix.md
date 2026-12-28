# _routing_matrix.md — Dynamic Expert Routing

> **Load only what the task + tier require.** This is the token-bloat firewall.
> Path columns are relative to `roles/`.

## 1. Task → personas

| Task type | Primary persona(s) | Supporting (load if the task touches their area) |
|---|---|---|
| Greenfield architecture / boundaries | `architecture/senior-principal-software-architect.md` | `architecture/senior-principal-system-architect.md`, `architecture/discovery-domain-analyst.md` |
| Infra/hosting/toolbox/IaC | `architecture/senior-principal-infrastructure-architect.md` | `engineering/senior-infrastructure-engineer.md`, `quality-docs/security-hardening-auditor.md` |
| Cross-system integration / NFRs | `architecture/senior-principal-system-architect.md` | `engineering/senior-system-engineer.md` |
| CI/CD topology / release strategy | `architecture/senior-principal-devops-architect.md` | `engineering/senior-devops-engineer.md` |
| LLM/RAG/agent architecture, model choice | `architecture/elite-ai-systems-architect.md` | `engineering/senior-ai-engineer.md`, `strategy-management/ai-engineering-lead.md` |
| Feature coding / refactor / bug fix | `engineering/senior-software-engineer.md` | `blueprints/*`, `workflows/05` |
| Server/container implementation | `engineering/senior-infrastructure-engineer.md` | `security/*` |
| OS/network/runtime troubleshooting | `engineering/senior-system-engineer.md` | `workflows/04` |
| Pipeline/automation/deploy scripts | `engineering/senior-devops-engineer.md` | `blueprints/cicd/*` |
| Prompt/RAG/bridge implementation | `engineering/senior-ai-engineer.md` | `finops/llm-token-optimization.md`, `engineering/ai-prompt-eval-engineer.md` |
| Build tooling / codegen / generators | `engineering/senior-automation-architect-engineer.md` | – |
| Flows / layouts / components / a11y | `design-ux/senior-ui-ux-designer.md` | `blueprints/testing/layout-regression.md` |
| Design system / brand / visual audit | `design-ux/lead-designer.md` | `senior-ui-ux-designer.md` |
| AI roadmap / model policy / evals | `strategy-management/ai-engineering-lead.md` | `architecture/elite-ai-systems-architect.md` |
| Delivery model / platform / SLOs | `strategy-management/devops-strategist.md` | `architecture/senior-principal-devops-architect.md` |
| Tech-selection trade-offs | `strategy-management/lead-technical-strategist.md` | `research-specialist.md` |
| Scope / sequencing / risk / comms | `strategy-management/lead-senior-project-manager.md` | `senior-coordinator.md` |
| Cross-role orchestration / hand-offs | `strategy-management/senior-coordinator.md` | – |
| Documentation / ADRs / runbooks | `quality-docs/senior-documentation-specialist.md` | – |
| Code/security/compliance audit | `quality-docs/lead-senior-audit-specialist.md` | domain specialists |
| Vendor/API/model research | `quality-docs/research-specialist.md` | – |
| Pre-code discovery / domain modeling | `architecture/discovery-domain-analyst.md` | `workflows/01`, `skills/spec-writing/` |
| Model-tier escalation / budget audit | `strategy-management/finops-controller.md` | `finops/*`, `skills/finops/` |
| Prompt templates / JSON output / model-migration evals | `engineering/ai-prompt-eval-engineer.md` | `finops/llm-token-optimization.md` |
| Host/network hardening / exposure gate | `quality-docs/security-hardening-auditor.md` | `blueprints/security/*`, `engineering/senior-system-engineer.md` |
| Backups, DR, snapshots, rollback timers, post-mortem | `engineering/sre-disaster-recovery.md` | `workflows/04`, `architecture/senior-principal-infrastructure-architect.md` |
| Advanced network edge (VPN, proxy, DNS, dual-stack) | `engineering/network-edge-specialist.md` | `architecture/senior-principal-infrastructure-architect.md` |
| Multi-language UI / locale formatting | conditional skill `skills/localization-i18n/SKILL.md` (no persona) | `design-ux/senior-ui-ux-designer.md` — Design/Media + frontend only |
| Local AI runtime / model choice / quantization / VRAM budget | `engineering/local-ai-runtime-engineer.md` | `skills/local-inference-routing/SKILL.md`, `blueprints/ai-local/local-llm-adapter.md` |
| n8n / ComfyUI flows, webhooks, async jobs | `engineering/automation-workflow-architect.md` | `skills/workflow-json-handling/SKILL.md`, `blueprints/automation/node-workflow-integration.md` |
| PowerShell / Bash / Python operational & setup scripts | `engineering/system-scripting-specialist.md` | `skills/cross-platform-scripting/SKILL.md`, `blueprints/language-stacks/scripting-standards.md` |
| Electron / Tauri / Python GUI desktop client | `engineering/desktop-client-architect.md` | `skills/desktop-ipc-security/SKILL.md`, `blueprints/desktop/standalone-app-architecture.md` |
| Onboard a custom / unknown tool or setup script | `engineering/system-scripting-specialist.md` | `skills/universal-tool-onboarding/SKILL.md`, `blueprints/universal/universal-tool-and-setup-adapter.md` |
| Project capability & tool binding (`PROJECT_PROFILE.yaml`) | `strategy-management/senior-coordinator.md` | `AGENTS.md` §2f, `roles/_routing_matrix.md` §5.1 |

## 2. Tier → personas (default active set)

| Persona | T1 | T2 | T3 | T4 |
|---|:--:|:--:|:--:|:--:|
| Senior Software Engineer | ✅ | ✅ | ✅ | ✅ |
| Senior UI/UX Designer | ✅ | ✅ | ✅ | ✅ |
| Senior Coordinator | ✅ | ✅ | ✅ | ✅ |
| Senior Principal Software Architect | – | ✅ | ✅ | ✅ |
| Senior Documentation Specialist | – | ✅ | ✅ | ✅ |
| Senior Principal System Architect | – | – | ✅ | ✅ |
| Senior System Engineer | – | – | ✅ | ✅ |
| Senior DevOps Engineer | – | – | ✅ | ✅ |
| Senior AI Engineer | – | opt | ✅ | ✅ |
| Senior Principal Infrastructure Architect | – | – | – | ✅ |
| Senior Principal DevOps Architect | – | – | – | ✅ |
| Senior Infrastructure Engineer | – | – | – | ✅ |
| Elite AI Systems Architect | – | – | opt | ✅ |
| Senior Automation Architect & Engineer | – | – | opt | ✅ |
| Lead Designer | – | – | opt | ✅ |
| AI Engineering Lead | – | – | opt | ✅ |
| DevOps Strategist | – | – | – | ✅ |
| Lead Technical Strategist | – | – | – | ✅ |
| Lead Senior Project Manager | – | opt | ✅ | ✅ |
| Lead Senior Audit Specialist | – | opt | ✅ | ✅ |
| Research Specialist | opt | ✅ | ✅ | ✅ |
| Discovery & Domain Analyst | opt | ✅ | ✅ | ✅ |
| Security & Hardening Auditor | opt | opt | ✅ | ✅ |
| AI Prompt & Eval Engineer | – | opt | ✅ | ✅ |
| FinOps & Token-Routing Controller | opt | opt | ✅ | ✅ |
| Site Reliability & Disaster Recovery Engineer | – | opt | ✅ | ✅ |
| Network & Edge Specialist | – | – | opt | ✅ |
| Local AI Runtime Engineer | opt | opt | ✅ | ✅ |
| Automation & Workflow Architect | opt | opt | ✅ | ✅ |
| System & Scripting Specialist | opt | ✅ | ✅ | ✅ |
| Desktop Client Architect | opt | opt | ✅ | ✅ |

`✅` active · `–` not active · `opt` load only if the task touches that area.

## 3. Conflict resolution

When personas disagree, precedence is:
**Architect (quality gate) → Audit (compliance) → Engineer (feasibility) → PM (scope/time)**.
The PM may override only with an explicit, recorded trade-off (ADR).

## 4. Lead-to-Specialist chain of command (Rev. 52 model routing, Dec 2026)

Two operating modes, strictly separated. **PLAN produces specs only; ACT executes them.**

| Mode | Roles | Model (OpenRouter ID) | Output |
|---|---|---|---|
| **PLAN** | Lead Senior Software Engineer & Architect · Lead Senior DevOps Engineer & Architect · Product & Delivery Lead · Design & UI/UX Lead · FinOps & AI-Workflow Lead · QA & Release Lead | **`qwen/qwen3.6-plus`** (default) · escalation **`qwen/qwen4-max`** only with explicit approval (<5 % of plan tokens) | audit/architecture specs + Deepdrift reports (`docs/reference/deepdrift_reports/`, ≤10 `.md`/cycle) with acceptance commands |
| **ACT** | Senior Full-Stack & DevOps Implementer · UI/UX Craft Specialist · Documentation & Template Steward | **`deepseek/deepseek-v4.1-flash-1214`** (aux: `deepseek/deepseek-v4.1-flash`, `qwen/qwen3.6-flash`, `qwen/qwen4-35b-a3b`) | code/doc diffs strictly per plan + Proof-of-Work log |

**Persona mapping (template roster → DSH roles):** `architecture/senior-principal-software-architect` → Lead Software Architect · `architecture/senior-principal-devops-architect` → Lead DevOps Architect · `strategy-management/lead-senior-project-manager` → Product & Delivery Lead · `design-ux/lead-designer` → Design & UI/UX Lead · `strategy-management/ai-engineering-lead` → FinOps & AI-Workflow Lead · `quality-docs/lead-senior-audit-specialist` → QA & Release Lead · `engineering/senior-software-engineer` + `senior-devops-engineer` → Full-Stack & DevOps Implementer · `design-ux/senior-ui-ux-designer` → UI/UX Craft Specialist · `quality-docs/senior-documentation-specialist` → Documentation & Template Steward.

**Hard rules:** no auto-switch to any frontier model (stop + ask); 85/12/3 cost distribution (cheap/medium/frontier); Deepdrift report set is the hand-off artefact from PLAN to ACT.

## 5. Domain overrides (`02_design_and_media`, `03_infrastructure_and_sysadmin`, `04_universal_and_local_stack`)

Domain packages live in `examples/01_software_engineering/` (default), `examples/02_design_and_media/`,
`examples/03_infrastructure_and_sysadmin/`. The §1/§2 software core set stays valid — the
domain adds or removes specialists **on top** of it.

| Domain | Add / activate | Do NOT load |
|---|---|---|
| Software engineering (`01_…`, default) | §1/§2 unchanged; greenfield → `architecture/discovery-domain-analyst.md` | – |
| Design & media (`02_…`) | `design-ux/lead-designer.md`, `design-ux/senior-ui-ux-designer.md`; conditional skill `skills/localization-i18n/SKILL.md` only when a locale set is requested; `blueprints/frontend/opendesign-integration.md` for UI/design-system tasks only (`DESIGN.md` + `od mcp`) | `engineering/network-edge-specialist.md`, `engineering/sre-disaster-recovery.md` (unless the project also ships infra) |
| Infrastructure & sysadmin (`03_…`) | `architecture/senior-principal-infrastructure-architect.md`, `engineering/senior-infrastructure-engineer.md`, `engineering/senior-system-engineer.md`, `quality-docs/security-hardening-auditor.md`, `engineering/sre-disaster-recovery.md`; `engineering/network-edge-specialist.md` at T3–T4 only | `design-ux/*`, `skills/localization-i18n/` (**infra stays English-only**) |
| Universal & local stack (`04_…`) | capability-driven only — see §5.1: `engineering/system-scripting-specialist.md`, `engineering/local-ai-runtime-engineer.md`, `engineering/automation-workflow-architect.md`, `engineering/desktop-client-architect.md` plus the matching skills/blueprints | capabilities not declared in `PROJECT_PROFILE.yaml`; any cloud LLM provider while `security_mode: local-only` |

Tier 1 design/media projects still load only their 3–4 core personas; the design-ux pair
replaces frontend blueprints rather than adding to them. The single exception is
`blueprints/frontend/opendesign-integration.md`: UI/design-system tasks only (never
backend/infra).

**Infrastructure safety protocol (binding for every infra-domain persona — infra architect,
infra engineer, system engineer, security & hardening auditor, SRE/DR, network-edge):**

**read-only discovery → snapshot/rollback plan → execute → update `SYSTEM_INVENTORY.md`**

1. **Read-only discovery** — inspect current state (`ip a`, `ufw status`, `docker ps`, `zpool status`); no mutation.
2. **Snapshot / rollback plan** — snapshot or a timed rollback (e.g. `at`-scheduled revert) before executing.
3. **Execute** — the smallest reversible, idempotent change.
4. **Update `SYSTEM_INVENTORY.md`** — topology, ports, subnets, hosts/VM/containers, capacities.

### 5.1 Domain `04_universal_and_local_stack` — capability → persona/skill binding (v1.7.0)

`PROJECT_PROFILE.yaml` declares the project's capabilities (`AGENTS.md` §2f); this table is the
mapping. **An undeclared capability is not activated** — no persona, skill or blueprint is
loaded for it.

| `PROJECT_PROFILE.yaml` key | Persona (`roles/`) | Operator skill (`skills/`) | Blueprint |
|---|---|---|---|
| `capabilities.scripting` | `engineering/system-scripting-specialist.md` | `skills/cross-platform-scripting/SKILL.md` | `blueprints/language-stacks/scripting-standards.md` |
| `capabilities.local_ai` | `engineering/local-ai-runtime-engineer.md` | `skills/local-inference-routing/SKILL.md` | `blueprints/ai-local/local-llm-adapter.md` |
| `capabilities.automation` | `engineering/automation-workflow-architect.md` | `skills/workflow-json-handling/SKILL.md` | `blueprints/automation/node-workflow-integration.md` |
| `capabilities.desktop_client` | `engineering/desktop-client-architect.md` | `skills/desktop-ipc-security/SKILL.md` | `blueprints/desktop/standalone-app-architecture.md` |
| `custom_tools[]` + `setup` | `engineering/system-scripting-specialist.md` | `skills/universal-tool-onboarding/SKILL.md` | `blueprints/universal/universal-tool-and-setup-adapter.md` |

Rules:
1. **`security_mode: local-only`** ⇒ no persona may route to an external LLM host; only the
   loopback `local_endpoints` are legal (`AGENTS.md` §2f).
2. **Every `custom_tools[]` entry** goes through the universal contract — declare → `verify_env`
   → isolated adapter → dry-run guard. No core template file is edited to onboard a tool.
3. **Local stack is Dev/Test only** — the §2e production boundary is unchanged; the
   infrastructure safety protocol above does not apply to loopback services.
4. **Tier defaults** — these four personas are `opt` at T1/T2 (except the scripting specialist,
   active from T2) and `✅` at T3–T4; see §2.

