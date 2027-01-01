# 02-architecture/ — Architecture, Rules & Decisions

> Canonical home for the system architecture summary, agent routing rules,
> coding guidelines and Architecture Decision Records.
> **Last updated:** 2026-12-28 · **Master index:** [`../README.md`](../README.md)

---

## 1. Files

| File | Content | Source |
|---|---|---|
| [`code-style-guide.md`](code-style-guide.md) | Code style single source of truth — gate-enforced (promoted from archive 2027-01-01) | `archive/architecture_v2/07_code_style_guide.md` |
| [`high-level-architecture.md`](high-level-architecture.md) | CINEHAUS as built — stack, entry points, flows, ports (updated to Rev. 97+) | updated from `guidelines/ARCHITECTURE.md` |
| [`coding-guidelines.md`](coding-guidelines.md) | Hard rules for AI-written code | `guidelines/CODING_GUIDELINES.md` |
| [`agent-routing.md`](agent-routing.md) | Doc router — which doc for which task (archived paths removed) | `guidelines/GUIDELINES.md` |
| [`adr/README.md`](adr/README.md) | Architecture Decision Records index | new (was missing) |

## 2. Related sources (still at original paths)

| Doc | Path |
|---|---|
| Prompt templates (task cards) | [`guidelines/PROMPT_TEMPLATES.md`](guidelines/PROMPT_TEMPLATES.md) |
| Language & RBAC governance | [`guidelines/LANGUAGE_AND_RBAC_GOVERNANCE.md`](guidelines/LANGUAGE_AND_RBAC_GOVERNANCE.md) |
| Security audit | [`guidelines/SECURITY_AUDIT.md`](guidelines/SECURITY_AUDIT.md) |
| Testing & QA guideline | [`guidelines/TESTING_AND_QA.md`](guidelines/TESTING_AND_QA.md) |
| Design system | [`guidelines/DESIGN_SYSTEM.md`](guidelines/DESIGN_SYSTEM.md) |
| System infrastructure | [`guidelines/SYSTEM_INFRASTRUCTURE.md`](guidelines/SYSTEM_INFRASTRUCTURE.md) |
| Operator behaviour contract | [`../../AGENT.md`](../../AGENT.md) |

## 3. Precedence (highest first)

1. [`../../AGENT.md`](../../AGENT.md) — agent behaviour, output contract, DoD
2. [`code-style-guide.md`](code-style-guide.md) — code style (gate-enforced)
3. [`coding-guidelines.md`](coding-guidelines.md) — condensed hard rules (subset of #2)
4. [`high-level-architecture.md`](high-level-architecture.md) — stack, entry points, flows
5. [`../project/topics/`](../project/topics) — active requirements hub
6. Deep reference — [`guidelines/`](guidelines) deep docs
7. Historical — `archive/` (reference only, never active routing)
