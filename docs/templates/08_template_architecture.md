---
title: Architecture Document Template
type: template
version: 1.0
updated: 2026-12-17
---

# 08_template_architecture.md — Architecture Document Template

> **How to use:** copy this file to `docs/archive/architecture_v2/<topic>_architecture.md`
> (or into `requirement_<name>/docs/`). Replace every `«placeholder»`.
> Keep it current — a drifting architecture doc is worse than none. One diagram
> that answers a question beats one giant diagram.
> Language: **English only**. Style: `docs/architecture/guidelines/GUIDELINES.md`.

---

# Architecture — «System / Project Name»

> Status: «DRAFT | ACTIVE | SUPERSEDED» · «DD.MM.YYYY» · Owner: «role / person»
> Scope: «components / modules covered» · Requirement: «`requirement_<name>.md`»

## 1. Context & goals

«Two or three lines: what the system does, who uses it, and the quality goals
(performance, security, cost).»

## 2. System overview

```
«Diagram (ASCII or Mermaid) — boxes = components, arrows = data / control flow»
```

## 3. Components & responsibilities

| Component | Responsibility | Technology | Owner |
|---|---|---|---|
| «…» | «…» | «…» | «role» |

## 4. Data model & storage

| Store | Content | Owner | Backup / retention |
|---|---|---|---|
| «…» | «…» | «…» | «…» |

## 5. Interfaces & contracts

| Interface | Direction | Protocol / contract | Notes |
|---|---|---|---|
| «…» | inbound / outbound | «REST / SQL / event» | «spec link» |

## 6. Cross-cutting concerns

- **Security:** «authentication, RBAC, secrets, transport»
- **Observability:** «logging, metrics, health probes»
- **i18n:** «language policy, translation mechanism»
- **Performance / budget:** «targets, caching, limits»

## 7. Deployment & environments

| Environment | Purpose | How to run | Notes |
|---|---|---|---|
| dev | «…» | «…» | «…» |
| prod | «…» | «…» | «…» |

## 8. Architecture decisions (ADR index)

| ID | Decision | Status | Date | Link |
|---|---|---|---|---|
| ADR-01 | «…» | accepted / superseded | «DD.MM.YYYY» | «…» |

## 9. Constraints, risks & open points

- «Hard constraint → consequence»
- **Open:** «question still to be decided»

## 10. Related documents

- «`docs/…`» · «`requirement_<name>.md`» · «diagrams»
