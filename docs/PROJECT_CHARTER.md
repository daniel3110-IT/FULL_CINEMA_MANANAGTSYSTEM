# PROJECT CHARTER — AI_CINEHAUS_Cinemasystem

> Created via the `00_PROJECT_TEMPLATES` integration (2026-12-17).
> Single source of truth for the workstation: `docs/SYSTEM_INVENTORY.md` (symlink).

## 1. Mission
AI_CINEHAUS_Cinemasystem is a cinema management + AI-assisted media-production project: a
PHP 8.5 / MariaDB 11.4 booking & admin platform (`app/`) extended with a
3-tier AI pipeline for generating cinema assets (posters, trailers, icons,
audio, TTS, content images).

## 2. Current state (summary)
- Web app: `app/` (no framework, no Composer, no build step). Details: `AGENT.md` §3/§4.
- Tests/dev stack: `dev_and_test/` (smoke, e2e, simulators, docker_containers).
- Docs: `docs/` (architecture, guidelines, guides, status).
- Added: `AGENT.md` §12 (3-tier pipeline), `docs/processes/PIPELINE_SPEC.md`,
  `docs/processes/API_ROUTING_MATRIX.md`, `docs/SYSTEM_INVENTORY.md` (symlink).

## 3. Scope
| In scope | Out of scope |
|---|---|
| Web platform feature/dev | framework/Composer/npm adoption (forbidden) |
| Cinema asset generation (3-tier) | dark-pattern/legal text without client decision |
| Docs, tests, local infra | Git history actions (manual by user) |

## 4. Constraints & assumptions
- Hardware/tools/AI stack: `docs/SYSTEM_INVENTORY.md` (do not duplicate).
- Cost is a first-class NFR — 3-tier routing + budget ledger (`docs/reference/finops/ledger.md`).
- Radeon 680M iGPU is thermally limited — keep local AI jobs short; escalate heavy video.
- All code/identifiers/docs in English; secrets only from `.env`.

## 5. Stakeholders
| Role | Responsibility |
|---|---|
| Product owner (Daniel) | scope / priorities / approvals |
| AI agent | implementation within `AGENT.md` rules |
| Operators | deployment / monitoring |

## 6. Success criteria
- [ ] 3-tier pipeline respected for every asset (Tier 1 tried first).
- [ ] Pipeline docs (`PIPELINE_SPEC`, `API_ROUTING_MATRIX`) kept in sync.
- [ ] Verification gates green (`AGENT.md` §8).
- [ ] No paid API call without a recorded cost/benefit note + approval.

## 7. Milestones
| # | Deliverable | Gate |
|---|---|---|
| M1 | Template integration (docs + AGENT §12) | files verified |
| M2 | Asset generators wired to cinema assets | Tier-1 placeholders produced |
| M3 | Pinokio/ LM Studio workflows documented | local draft success |
| M4 | Cloud escalation workflow + ledger | approved + logged |

## 8. References (single source of truth)
- `docs/SYSTEM_INVENTORY.md` · `../AI_PROJECT_TEMPLATES/rules/3-tier-pipeline.md` (template library)
- `docs/processes/PIPELINE_SPEC.md` · `docs/processes/API_ROUTING_MATRIX.md` · `AGENT.md`
