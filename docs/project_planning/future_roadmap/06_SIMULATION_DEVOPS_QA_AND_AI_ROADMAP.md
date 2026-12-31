# Future Roadmap 06 — Simulation, DevOps, QA & AI (F-167 … F-200)

> Part of the Phase I future roadmap (6 files, 200 specs) · 2026-12-30 · English only
> Scope: 10 sim bundles, compose lifecycle, seeds, test suites, quality gates, local AI toolbox
> Hard budgets: ≤ 15 simulation containers total (currently 10 bundles / 39 functions) · ≤10 events/cycle.

| ID | Feature | Scope (1-line spec) | Area | Perm | Prio | Effort |
|---|---|---|---|---|---|---|
| F-167 | Sim health standardization | Every bundle serves `/health` (200 JSON); fix 8 unhealthy healthchecks | Sim | – | P1 | S |
| F-168 | Sim control unification | One API for simctl.sh, web page, GUI (start/stop/status/group-event) | Sim | sim.manage | P1 | M |
| F-169 | Scenario library | Recorded group events (≤10 functions) replayable from UI/CLI | Sim | sim.manage | P2 | M |
| F-170 | Chaos catalog + guardrails | Named chaos scenarios with auto-stop timers and blast-radius notes | Sim | sim.manage | P2 | S |
| F-171 | Payment sim presets UI | ok/reject/timeout toggles surfaced in admin sim page | Sim | sim.manage | P1 | S |
| F-172 | TSE serial continuity | Verify monotonically increasing TSE serials across sales | Sim/QA | – | P2 | S |
| F-173 | Mail sim outbox API | JSON endpoint listing mock mails for test assertions | Sim | – | P2 | S |
| F-174 | Data validators report | SEPA/DATEV/DSFinV-K validation summaries per export | Sim/QA | – | P2 | S |
| F-175 | Foyer sim playlists | Playlist fixture states for signage tests | Sim | – | P3 | S |
| F-176 | Gate scan fixtures | QR/NFC fixture set with expected admission outcomes | Sim/QA | – | P2 | S |
| F-177 | A11y audit runner | axe-core pass per surface with baseline diff | QA | – | P2 | M |
| F-178 | Transit map states | Deterministic state feeds for interactive map tests | Sim | – | P3 | S |
| F-179 | Hardware telemetry dashboards | Sim telemetry charts (thermals, lamp hours, cctv states) | Sim | sim.manage | P3 | M |
| F-180 | 10-event guard UI | Live counter + block when `max_events_per_cycle` reached | Sim | sim.manage | P1 | S |
| F-181 | Compose profile matrix | Automated up/down matrix per profile (sso/nextcloud/erp/sim) | DevOps | – | P2 | M |
| F-182 | Preflight 34-container check | preflight covers every container + ports + creds | DevOps | – | P1 | S |
| F-183 | One-command bootstrap | `bootstrap.sh`: stack + seed + sims with smoke verification | DevOps | – | P1 | M |
| F-184 | Seed dry-run + rollback | Manifest-driven dry run; rollback marker per band | DevOps | – | P2 | M |
| F-185 | Demo manifest integrity | CI gate: seed manifest ↔ SQL files ↔ credentials.json | DevOps | – | P1 | S |
| F-186 | E2E pytest expansion | Per-surface smoke suites (public/mgmt/pos/control/display) | QA | – | P2 | M |
| F-187 | Playwright harness in CI | audit_e2e_screenshots.py as pipeline stage (pass A/B) | QA | – | P2 | M |
| F-188 | Visual regression baselines | Screenshot diffs per viewport against baseline set | QA | – | P3 | M |
| F-189 | RBAC matrix auto-gen | Generate ACCOUNT_PERMISSION_TEST_MATRIX from auth maps + run | QA | – | P2 | S |
| F-190 | Quality gate consolidation | lint + secret + syntax + code_audit in one gate with summary | DevOps | – | P2 | S |
| F-191 | Security headers CI | Assert hardened headers on every surface | Security | – | P2 | S |
| F-192 | Image version monitor | Track container image tag drift with update PR checklist | DevOps | – | P3 | S |
| F-193 | Log rotation policy | Compose logging caps verified for all services | DevOps | – | P2 | S |
| F-194 | Incident runbook automation | Health fail → runbook hint + alert entry | Ops | – | P3 | M |
| F-195 | LM Studio routing dashboard | Loopback-only model routing overview (no cloud egress) | AI | – | P3 | S |
| F-196 | RAG knowledge refresh | Scheduled chunk refresh + quality report (ai_chunks) | AI | – | P2 | M |
| F-197 | Concierge eval set | Golden Q/A set for the chat concierge with pass rates | AI | – | P3 | M |
| F-198 | AI media pipeline | Phase II: mascot + ad generation into media slots via PROTECTED toolbox | AI/Media | – | P2 | M |
| F-199 | FinOps ledger integration | Record generation costs per asset in `docs/reference/finops/ledger.md` | AI | – | P3 | S |
| F-200 | Model catalog guardrails | Curated model list + hard $15 budget cap in toolbox config | AI | – | P2 | S |

## Delivery guardrails
- Simulation budget rules stay binding: ≤10 functions per cycle, group-first, sequential activation, ≤15 sim containers total (SIMULATION_CONTROLLER_PROTOCOL.md).
- `docs/toolbox/ai_toolbox/` is PROTECTED; AI items respect `security_mode` + the $15 Phase II budget cap (F-200).
- No paid API call without the §2c decision gate; local LM Studio endpoint stays loopback-only.
- All QA gates are non-destructive and Dev/Test-only; production stays AI-free (§2e).

