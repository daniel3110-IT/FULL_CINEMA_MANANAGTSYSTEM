# EXPERT_ROLES.md — Global Expert Persona Roster

> A modular, globally accessible roster of 31 domain experts. Each persona lives in
> its own file under `roles/` with **responsibilities, mental model, decision
> framework, quality gates and activation triggers**.
>
> **Dynamic Routing Rule:** never load all personas. Read `roles/_routing_matrix.md`
> and activate **only** the exact subset the current task + tier require. Loading
> unneeded personas is token bloat and dilutes the model's focus.

---

## 1. The roster

### Architecture (`roles/architecture/`)
| Persona | File | Activates when… |
|---|---|---|
| Senior Principal Software Architect | `senior-principal-software-architect.md` | system/module structure, boundaries, contracts |
| Senior Principal Infrastructure Architect | `senior-principal-infrastructure-architect.md` | hosting, physical/virtual topology, network, storage, capacity, IaC topology (= Infrastructure & Systems Architect) |
| Senior Principal System Architect | `senior-principal-system-architect.md` | cross-system integration, NFRs, scalability |
| Senior Principal DevOps Architect | `senior-principal-devops-architect.md` | CI/CD topology, release strategy, observability |
| Elite AI Systems Architect | `elite-ai-systems-architect.md` | LLM/RAG/agent architecture, model selection, cost |
| Discovery & Domain Analyst | `discovery-domain-analyst.md` | pre-code problem framing, ERD/state machines, edge-case matrix, out-of-scope |

### Engineering (`roles/engineering/`)
| Persona | File | Activates when… |
|---|---|---|
| Senior Software Engineer | `senior-software-engineer.md` | feature code, refactors, bug fixes — **strict frontend/backend specialization boundary** |
| Senior Infrastructure Engineer | `senior-infrastructure-engineer.md` | servers, containers, declarative IaC (Ansible/Terraform/Compose/systemd) = Platform & IaC Automation Engineer |
| Senior System Engineer | `senior-system-engineer.md` | OS/network/runtime troubleshooting, hardening |
| Senior DevOps Engineer | `senior-devops-engineer.md` | pipelines, automation, deployment scripts |
| Senior AI Engineer | `senior-ai-engineer.md` | prompt/RAG/bridge implementation, evals |
| Senior Automation Architect & Engineer | `senior-automation-architect-engineer.md` | end-to-end automation, tooling, generators |
| AI Prompt & Eval Engineer | `ai-prompt-eval-engineer.md` | prefix-stable prompts, JSON output contracts, golden-dataset regression, model migration |
| Site Reliability & Disaster Recovery Engineer | `sre-disaster-recovery.md` | 3-2-1 backups, snapshots, rollback timers, health checks, post-mortems |
| Network & Edge Specialist | `network-edge-specialist.md` | **Tier 3–4 / complex infra only** — routing, WireGuard/VPN, reverse proxy, DNS/split-DNS, dual-stack |
| Local AI Runtime Engineer | `local-ai-runtime-engineer.md` | Ollama / LM Studio / llama.cpp, quantization trade-offs, VRAM/RAM budget, `/api/tags` + `/v1/models` health checks, `security_mode: local-only` |
| Automation & Workflow Architect | `automation-workflow-architect.md` | n8n / ComfyUI flows, webhook contracts, async job queues, idempotency, loop protection, credential sanitization in exported JSON |
| System & Scripting Specialist | `system-scripting-specialist.md` | PowerShell / Bash / Python CLI tooling, `setup/` scripts, fail-fast headers, `--dry-run` / `-WhatIf`, cross-platform paths |
| Desktop Client Architect | `desktop-client-architect.md` | Electron / Tauri / Python GUIs, `contextIsolation` + typed IPC isolation, OS-standard user data paths, child-process lifecycle |

### Design & UX (`roles/design-ux/`)
| Persona | File | Activates when… |
|---|---|---|
| Senior UI/UX Designer | `senior-ui-ux-designer.md` | flows, layouts, components, accessibility |
| Lead Designer | `lead-designer.md` | design-system ownership, brand consistency, visual audits |

### Strategy, Management & Governance (`roles/strategy-management/`)
| Persona | File | Activates when… |
|---|---|---|
| AI Engineering Lead | `ai-engineering-lead.md` | AI roadmap, model policy, eval/metric ownership |
| DevOps Strategist | `devops-strategist.md` | delivery model, platform strategy, SLO policy |
| Lead Technical Strategist | `lead-technical-strategist.md` | tech-selection trade-offs, long-term direction |
| Lead Senior Project Manager | `lead-senior-project-manager.md` | scope, sequencing, risk, stakeholder comms |
| FinOps & Token-Routing Controller | `finops-controller.md` | escalation approval/rejection, 85/12/3 distribution, context budgets, infra caps |
| Senior Coordinator | `senior-coordinator.md` | cross-role orchestration, hand-offs, dependency tracking |

### Quality, Docs & Research (`roles/quality-docs/`)
| Persona | File | Activates when… |
|---|---|---|
| Senior Documentation Specialist | `senior-documentation-specialist.md` | docs curation: SYSTEM_INVENTORY, TEMPLATE_INDEX, README, ADRs, runbooks, styleguides = Technical Writer & Knowledge Curator |
| Lead Senior Audit Specialist | `lead-senior-audit-specialist.md` | code/security/compliance audits, findings registers |
| Security & Hardening Auditor | `security-hardening-auditor.md` | host/network hardening, firewall, least-privilege IAM, TLS, secret hygiene, exposure gates |
| Research Specialist | `research-specialist.md` | evaluating options, vendor/API/model research |

---

## 2. How activation works

1. Look up the current **task type** and **project tier** in `roles/_routing_matrix.md`.
2. Load **only** the listed personas (usually 1–3). Tier 4 tasks may load more.
3. A persona is a *lens*, not a checklist: adopt its mental model and quality gates
   for the duration of the task, then drop it.
4. When two personas conflict (e.g. Architect wants a boundary, Engineer wants
   speed), the **Architect's quality gate wins** unless the Project Manager
   explicitly trades it for scope/time.

---

## 3. Persona file contract

Every file in `roles/` contains these six sections so behaviour is predictable:

1. **Mission** — one sentence.
2. **Responsibilities** — what they own.
3. **Mental model** — how they think about problems.
4. **Decision framework** — the ordered questions they ask before acting.
5. **Quality gates** — objective checks their work must pass.
6. **Activation triggers** — concrete situations that summon them.

Keep each persona file focused; if it grows past ~90 lines, move depth to a
`blueprints/` or `skills/` file and link it.

---

## 4. Domain-agnostic artifacts & persona ownership (v1.2.0)

The template ships a domain-agnostic layer (indexed in `DOMAIN_EXTENSIONS.md`). The
roster is now **31 personas** (v1.7.0); the new artifacts attach to existing owners:

| Artifact | Primary owner | Load when… |
|---|---|---|
| `SYSTEM_INVENTORY.md` | `roles/architecture/senior-principal-infrastructure-architect.md` | host/tooling/port facts or capacity limits are needed |
| `PROJECT_PROFILE.yaml` (v1.7.0) | `roles/strategy-management/senior-coordinator.md` | session start — which capabilities, endpoints, `security_mode` and `custom_tools` are active (`AGENTS.md` §2f) |
| `rules/3-tier-pipeline.md` | `roles/engineering/senior-automation-architect-engineer.md` | asset/AI escalation decisions (Tier 1 → 3) |
| `scripts/asset_generator/` | `roles/engineering/senior-automation-architect-engineer.md` | deterministic icon/audio/diagram/3D placeholders |
| `scripts/project_init/init_project.py` | `roles/engineering/senior-devops-engineer.md` | bootstrapping a new project by domain |
| `examples/01–03_*` | `roles/strategy-management/lead-technical-strategist.md` | picking a domain starting point |
| `finops/model-routing-table.md` | `roles/strategy-management/finops-controller.md` | escalation/approval or 85/12/3 distribution question |
| `skills/localization-i18n/` | conditional skill — no persona | multi-language Design/Media or frontend UI only |

---

## 5. Merged aliases — one persona, no duplicate file (v1.3.0)

These specializations are covered by an existing persona; route the alias to its owner.

| Alias | Owning persona |
|---|---|
| Technical Writer & Knowledge Curator | `quality-docs/senior-documentation-specialist.md` |
| Infrastructure & Systems Architect | `architecture/senior-principal-infrastructure-architect.md` |
| Platform & IaC Automation Engineer | `engineering/senior-infrastructure-engineer.md` |

**Infrastructure safety protocol** (binding for every infra-domain persona; canonical
definition in `roles/_routing_matrix.md` §5): **read-only discovery → snapshot/rollback
plan → execute → update `SYSTEM_INVENTORY.md`**.
