# skills/ — Reusable Operator Skills

Self-contained, executable procedures an agent can run for a class of task. Each skill
lives in its own folder as `SKILL.md` with a metadata header (`tier`, `trigger`,
`inputs`, `outputs`, `acceptance`).

## Catalog

| Skill | Trigger | Output |
|---|---|---|
| `spec-writing/` | vague idea / new feature | an unambiguous spec with acceptance criteria |
| `report-audit/` | audit / pre-release review | a findings register (ID, severity, evidence, owner) |
| `refactor/` | code smell / structural change | a scoped, behaviour-preserving refactor + tests |
| `testing/` | need tests for a change | unit/contract/integration tests + green result |
| `debugging/` | something broke | root cause + regression test + (post-mortem) |
| `finops/` | cost concern / new AI feature | routing + budget + ledger entries |

## How a skill is used
1. Confirm the trigger matches.
2. Load **only** that `SKILL.md`.
3. Follow the steps; produce the declared output.
4. Run the acceptance check; if red, fix within the skill (no scope creep).

## Adding a skill
- Create `skills/<name>/SKILL.md` with the metadata header + steps + acceptance.
- Register it in `_manifest.md` and the catalog above.
- Keep it single-purpose; if it needs another skill, link it rather than inline it.
