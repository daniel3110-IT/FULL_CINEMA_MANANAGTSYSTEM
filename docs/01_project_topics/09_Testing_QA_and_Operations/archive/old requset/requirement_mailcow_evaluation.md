# Requirement — Mailcow Evaluation (keep, replace, or retire)

> Status: DONE — Mailcow retired & removed completely (Rev. 49, 17.12.2026) · Roadmap (16.12.2026, Phase 05) · Workstream 7
> Source: Master planning Phase 5 (infrastructure decision) · Relates to
> `requirement_stalwart_mail_server.md`

## Executive summary & scope

Decide the future role of the **external Mailcow stack**: keep it as the mail
backend, replace it with Stalwart, or retire it and let Nextcloud own the
groupware. The outcome is a recorded ADR plus a migration/rollback plan — not
code in this step.

> **Decision (Rev. 49, 17.12.2026): Option C — Mailcow retired and removed completely.**
> ADR-001 is ACCEPTED. Registry row, executor/model handling, Control Center
> row, IAM Mailcow sync, `svc_mailcow` LDAP account, docker_containers mailcow folder,
> env keys and docs were removed; `MailOutbox` stays as queue/simulation.

| In scope | Out of scope |
|---|---|
| Feature, RAM, LDAP and ops comparison (dated measurements) | Implementing Stalwart (own requirement) |
| ADR with decision, rationale, rollback, timeline | Changing `integration_enabled('mailcow')` |
| Migration path (Maildir copy, sieve, MX cutover) | DNS changes outside the documented cutover |

## Architecture (as built)

| Aspect | Current state | Reference |
|---|---|---|
| Placement | external stack, NOT in `docker_compose.yml` | `06_integration_decoupling_rev39.md` §1 invariant 4 |
| Control | `MAILCOW_DIR` in `docker_containers/.env`; skipped when unset | `stack_executor.py` Rev. 40 |
| Ports | UI `:8083`, API `:8443` | `ARCHITECTURE.md` §7 |
| LDAP sync | `cn=svc_mailcow,ou=services,dc=cinehaus,dc=local` + `iam_sync.php --mailcow` | `06_integration_decoupling_rev39.md` §3.2 |
| Flag | `integration_enabled('mailcow')`, switch row in the Control Center | `stack_registry.json` (6144 MB estimate) |
| Groupware overlap | SOGo (CalDAV/CardDAV) vs. Nextcloud (already deployed) | this evaluation |

## Functional requirements (evaluation)

| # | Requirement | Priority |
|---|---|---|
| FR-1 | Feature matrix: MTA/MDA, webmail, groupware, spam, antivirus, full-text | Must |
| FR-2 | LDAP comparison: MySQL user table vs. direct LDAP bind | Must |
| FR-3 | Resource comparison: container count, RAM, disk (dated measurement) | Must |
| FR-4 | Operational comparison: upgrades, backup, monitoring effort | Must |
| FR-5 | Migration plan: Maildir copy, sieve conversion, MX cutover, rollback | Must |
| FR-6 | Security comparison: DKIM/SPF/DMARC, TLS, rate limit, scanning | Should |
| FR-7 | Cost of retention vs. replacement (FinOps note) | Should |
| FR-8 | ADR documented under `02_architecture_and_design/` | Must |

## Non-functional requirements

| # | Requirement | Target |
|---|---|---|
| NFR-1 | Evaluation is reproducible (commands + dated measurements) | no unsourced numbers |
| NFR-2 | No downtime during evaluation | parallel operation only |
| NFR-3 | No data loss in a migration | Maildir copy is idempotent |
| NFR-4 | Runtime cutover window (if chosen) | ≤ 30 min parallel + DNS TTL |
| NFR-5 | `code_audit.py` exit 0 | no secret in the ADR |

## Implementation plan (draft)

1. Run both stacks in parallel (dev) and record RAM/container counts.
2. Measure LDAP bind, delivery latency and resource usage (dated).
3. Compare groupware overlap: SOGo vs. Nextcloud calendar/contacts.
4. Dry-run a Maildir copy; convert one sieve rule set; test JMAP/IMAP read.
5. Write the ADR (decision, rationale, rollback, timeline, flag impact).
6. Execute the decision: update `stack_registry.json`, docs and flags where needed.

## Verification gates

| Gate | Expectation |
|---|---|
| Measurement table | every number dated and reproducible |
| ADR | decision + rationale + rollback recorded |
| If "retire": `integration_enabled('mailcow')` off by default, row removed | grep + registry diff |
| If "replace": migration dry-run | mail readable via JMAP/IMAP after copy |
| `python3 tools/code_audit.py` | exit 0 |

## Roles & FinOps

- Lead: `devops/senior-devops.md`
- Support: `architecture/senior-principal-software-architect.md` (ADR),
  `engineering/senior-software-engineer.md` (flag/LDAP impact)
- Tier: Low (analysis only until the ADR) · High-End: **No** · Cost ceiling: ≈ $0.5 (FINOPS report §5)

## Risks & open questions

- **Groupware gap**: SOGo features (e.g. external calendar participants) may
  block retiring Mailcow — verify before the ADR.
- **RAM budget**: the Control Center reserves 6144 MB for Mailcow; the stack
  budget is 5200 MB (`stack_registry.json`), so keeping Mailcow always needs
  the over-budget confirmation.
- **Open**: third option — keep Mailcow for MTA/MDA, drop SOGo and let
  Nextcloud own calendar/contacts?
- **Open**: does the ADR also decide the `MAILCOW_DIR` default and the
  `integration_enabled('mailcow')` contract change (AGENT.md §10)?
- **Open**: MX record TTL for the cutover (standard vs. lowered for migration)?
