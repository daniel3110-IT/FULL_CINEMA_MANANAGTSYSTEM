# ADR-001 — Mail backend: keep, replace, or retire Mailcow

**Status:** ACCEPTED — **Option C (retire Mailcow); Mailcow komplett entfernt (Rev. 49, 17.12.2026)**
**Date:** 2026-12-17 · **Rev. 46 (H-12 / WP-3.1)** · **Rev. 49: removal executed**
**Source requirements:** `docs/project/topics/requirement_mailcow_evaluation.md`,
`requirement_stalwart_mail_server.md`, `requirement_webmail_client_integration.md`

## Context

Facts from the repository (not measured live — no Docker host in the planning
environment):

| Fact | Evidence |
|---|---|
| Mailcow runs as an **external stack**, not in the dev compose file; controlled via `MAILCOW_DIR` (skipped when unset) | `requirement_mailcow_evaluation.md` §Architecture; `06_integration_decoupling_rev39.md` §1 |
| Mailcow UI `:8083`, API `:8443`; LDAP sync via `cn=svc_mailcow,ou=services` + `iam_sync.php --mailcow` | `06_integration_decoupling_rev39.md` §3.2 |
| `stack_registry.json` budgets **5200 MB** total but reserves **6144 MB** for Mailcow → keeping it always needs the over-budget confirmation | `dev_and_test/tools_dev/stack_registry.json`; `requirement_mailcow_evaluation.md` §Risks |
| Mailcow includes SOGo groupware (CalDAV/CardDAV) which **overlaps Nextcloud** (already deployed on `:8080`) | `requirement_mailcow_evaluation.md` |
| Stalwart proposal: single binary, JMAP/IMAP4rev2/SMTP, LDAP bind, NFR ≤ 256 MB, new compose profile, new flag channel `integration_enabled('mail')` | `requirement_stalwart_mail_server.md` |
| The webapp's mail queue (`MailOutbox`, `includes/mail.php`) is independent of the transport choice | `includes/mail.php`, `dev_and_test/tes_seed/mail_queue.php` |

## Options

| Option | Summary | Pros | Cons |
|---|---|---|---|
| **A — Keep Mailcow** | Mailcow remains the MTA/MDA; SOGo optionally dropped in favour of Nextcloud groupware | No migration; proven stack | 6144 MB > 5200 MB budget; MySQL user table instead of direct LDAP bind; SOGo/Nextcloud overlap |
| **B — Replace with Stalwart** (recommended) | Stalwart container behind a compose profile (never core), LDAP bind, Maildir migration, MX cutover after parallel run | LDAP-native, one binary, ≤ 256 MB target, JMAP+IMAP ready for webmail | New service = escalated decision; ports 993/587/465 unassigned; flag contract change |
| **C — Retire Mailcow, Nextcloud owns groupware** | No dedicated mail backend; webapp keeps `MailOutbox` simulation/offline mode | Minimal footprint | No real mailboxes for staff (webmail requirement M-9 becomes impossible) |

## Recommendation

**Option B (replace with Stalwart)**, preceded by a parallel run (Stalwart +
Mailcow side by side, DNS MX unchanged) to collect the dated measurements the
evaluation requirement asks for (RAM/container counts, LDAP bind, delivery
latency). Until the decision is accepted:

- `integration_enabled('mailcow')` stays unchanged (no flag contract change);
- M-8 (Stalwart container) and M-9 (webmail) stay **blocked**;
- the webapp keeps `MailOutbox` transport unchanged.

## Migration & rollback (Option B, outline)

1. Parallel run on the dev stack; record measurements (dated table in the
   evaluation doc).
2. Render Stalwart LDAP bind from `.env` (pattern: `ldap-render.sh`).
3. Maildir copy (idempotent `rsync`), sieve rules converted 1:1 where possible.
4. New flag channel `integration_enabled('mail')` — requires the AGENT.md §10
   contract decision and a `06_integration_decoupling_rev39.md` update.
5. MX cutover in a ≤ 30 min parallel window; **rollback** = point MX back to
   Mailcow (Mailcow stack stays installed for one release cycle).

## Open questions (block the final ADR status)

- SOGo features (external calendar participants) — verify Nextcloud covers them.
- Port allocation for 993/587/465 (host conflicts possible) — `ARCHITECTURE.md` §7.
- `MAILCOW_DIR` default and the `integration_enabled('mailcow')` contract.
- Webmail client choice (JMAP-native vs. IMAP) — see `requirement_webmail_client_integration.md`.

## Decision

**ACCEPTED — Option C: retire Mailcow and remove it completely (17.12.2026, Rev. 49).**

Owner decision: Mailcow is not part of the system anymore; the evaluation
(`requirement_mailcow_evaluation.md`) is closed. All Mailcow code/config/docs
were removed: `stack_registry.json` row, `MAILCOW_DIR` handling in stack
executor/model, Control Center row + probes, `iam_sync.php --mailcow` and
`iam_mailcow*()`, LDAP service account `svc_mailcow` (+ `LDAP_MAILCOW_BIND_PASS`),
`dev_and_test/docker_containers/mailcow/`, `MAILCOW_*` env keys, docs and tests.
The webapp keeps `MailOutbox` (queue/simulation) unchanged.
Stalwart (M-8 / WP-5.0) and webmail (M-9 / WP-5.1) remain future work — now
without any Mailcow dependency; the `integration_enabled('mail')` contract
decision stays open (AGENT.md §10).
