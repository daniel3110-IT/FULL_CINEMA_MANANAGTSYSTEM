# _routing_matrix.md — Dynamic Expert Routing

> **Load only what the task + tier require.** This is the token-bloat firewall.
> Path columns are relative to `roles/`.

## 1. Task → personas

| Task type | Primary persona(s) | Supporting (load if the task touches their area) |
|---|---|---|
| Greenfield architecture / boundaries | `architecture/senior-principal-software-architect.md` | `architecture/senior-principal-system-architect.md` |
| Infra/hosting/environments/IaC | `architecture/senior-principal-infrastructure-architect.md` | `engineering/senior-infrastructure-engineer.md` |
| Cross-system integration / NFRs | `architecture/senior-principal-system-architect.md` | `engineering/senior-system-engineer.md` |
| CI/CD topology / release strategy | `architecture/senior-principal-devops-architect.md` | `engineering/senior-devops-engineer.md` |
| LLM/RAG/agent architecture, model choice | `architecture/elite-ai-systems-architect.md` | `engineering/senior-ai-engineer.md`, `strategy-management/ai-engineering-lead.md` |
| Feature coding / refactor / bug fix | `engineering/senior-software-engineer.md` | `blueprints/*`, `workflows/05` |
| Server/container implementation | `engineering/senior-infrastructure-engineer.md` | `security/*` |
| OS/network/runtime troubleshooting | `engineering/senior-system-engineer.md` | `workflows/04` |
| Pipeline/automation/deploy scripts | `engineering/senior-devops-engineer.md` | `blueprints/cicd/*` |
| Prompt/RAG/bridge implementation | `engineering/senior-ai-engineer.md` | `finops/llm-token-optimization.md` |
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

`✅` active · `–` not active · `opt` load only if the task touches that area.

## 3. Conflict resolution

When personas disagree, precedence is:
**Architect (quality gate) → Audit (compliance) → Engineer (feasibility) → PM (scope/time)**.
The PM may override only with an explicit, recorded trade-off (ADR).
