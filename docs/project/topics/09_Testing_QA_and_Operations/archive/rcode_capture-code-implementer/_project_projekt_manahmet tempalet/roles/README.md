# roles/ — Modular Expert Personas

Each file is a self-contained expert persona with six sections: Mission,
Responsibilities, Mental model, Decision framework, Quality gates, Activation
triggers (see `../EXPERT_ROLES.md` §3 for the contract).

## Layout

| Folder | Personas |
|---|---|
| `architecture/` | 5 principals (software, infrastructure, system, devops, elite-AI) |
| `engineering/` | 6 seniors (software, infrastructure, system, devops, AI, automation) |
| `design-ux/` | 2 (senior UI/UX, lead designer) |
| `strategy-management/` | 5 (AI lead, devops strategist, technical strategist, PM, coordinator) |
| `quality-docs/` | 3 (documentation, audit, research) |

## How to load a persona (dynamic routing)

1. Open `_routing_matrix.md`.
2. Find the row for your **task type** and your project **tier**.
3. Load **only** the personas listed (normally 1–3; Tier 4 may load more).
4. Adopt the persona's mental model and quality gates for the task, then drop it.

Do **not** preload all 21 personas. That is the single largest avoidable token
cost in AI-assisted work and it reduces answer quality by diluting focus.

## Adding a persona

- Copy an existing file, keep the six-section structure, keep it ≤ ~90 lines.
- Add it to `_routing_matrix.md` (both task and tier tables).
- Add it to `../EXPERT_ROLES.md` §1.
- If the persona needs deep procedures, put those in a `skills/` file and link it.
