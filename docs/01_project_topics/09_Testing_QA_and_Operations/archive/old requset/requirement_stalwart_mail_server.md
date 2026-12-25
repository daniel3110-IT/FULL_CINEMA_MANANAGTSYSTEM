# Requirement — Stalwart Mail Server (JMAP/IMAP/SMTP, LDAP integration)

> Status: NOT IMPLEMENTED · Roadmap (16.12.2026, Phase 05) · Workstream 7
> Source: Master planning Phase 5 (future infrastructure) · Companion:
> `requirement_webmail_client_integration.md`, `requirement_mailcow_evaluation.md`

## Executive summary & scope

Introduce **Stalwart Mail Server** as a self-hosted mail service for CINEHAUS:
JMAP, IMAP4rev2 and SMTP in a single binary, LDAP-backed authentication and
DNS deliverability (SPF/DKIM/DMARC). The stack stays core-first: the webserver
and DB remain unaffected when Stalwart or LDAP is off.

| In scope | Out of scope |
|---|---|
| Compose service (new profile), LDAP bind, DNS records, TLS | Rewriting the CINEHAUS mail queue (`MailOutbox`) |
| Maildir storage + SQLite index on a named volume | Retiring Mailcow (done: ADR-001 Option C, Rev. 49) |
| Verification gates (JMAP/IMAP/SMTP/DKIM) | Webmail UI (`requirement_webmail_client_integration.md`) |

## Architecture (proposed)

| Layer | Proposal | Notes |
|---|---|---|
| Container | `stalwart` (single binary, named volume `stalwart_mail_data`) | compose **profile** (never merged into core services) |
| Network | `ch_integration` to reach `ldap`; `ch_edge` only if a host port is published | matches the existing network plan |
| Ports (dev) | loopback `127.0.0.1`: JMAP, IMAP submission, SMTP submission, SMTPS | exact ports are **pending decision** (see risks) |
| LDAP | bind as a new read-only service account in `ou=services,dc=cinehaus,dc=local` (e.g. `cn=svc_mail`) | `svc_mailcow` was removed with Mailcow (Rev. 49); `dc=cinehaus,dc=local` |
| User search | `(&(objectClass=inetOrgPerson)(mail=%s))` | same attribute the webapp resolves (`auth_ldap.php`) |
| Storage | Maildir on the named volume, SQLite (WAL) index for JMAP | no external object store |
| Integration flag | new flag channel through `integration_enabled('mail')` | **escalate**: changes the flag contract (AGENT.md §10) |

## Functional requirements

| # | Requirement | Priority |
|---|---|---|
| FR-1 | JMAP endpoint (RFC 8620 session object at `/jmap`) | Must |
| FR-2 | IMAP4rev2 over TLS | Must |
| FR-3 | SMTP submission with STARTTLS; SMTPS option | Must |
| FR-4 | Authenticate `inetOrgPerson` entries against `dc=cinehaus,dc=local` | Must |
| FR-5 | Empty passwords rejected before bind (OpenLDAP accepts unauthenticated binds) | Must |
| FR-6 | DKIM signing per domain (key stored outside git) | Must |
| FR-7 | `MailOutbox` delivery via the new transport without blocking bookings | Must |
| FR-8 | SPF + DMARC records documented and validated for the dev domain | Must |
| FR-9 | Sieve filtering (user rules) | Should |
| FR-10 | Per-user quota | Should |
| FR-11 | Rate limit / lockout after repeated failed binds | Should |
| FR-12 | Admin view of queue/auth failures via `error_log` path (no secrets) | Could |

## Non-functional requirements

| # | Requirement | Target |
|---|---|---|
| NFR-1 | No new app dependencies; client code stays `includes/mail.php` | no Composer, no third-party PHP lib |
| NFR-2 | Container memory baseline | ≤ 256 MB (budget entry in `stack_registry.json`) |
| NFR-3 | Failure never surfaces as HTTP 500 on a core page | `integration_guard()` contract |
| NFR-4 | Timeouts in the PHP client | ≤ 3 s (CODING_GUIDELINES §4) |
| NFR-5 | Backup | daily archive of the named volume, documented in a guide |
| NFR-6 | TLS | TLS 1.3 in prod, dev loopback only |
| NFR-7 | Secrets | env only (`docker_containers/.env`), never in compose or docs |

## Implementation plan (draft)

1. Add the `stalwart` service behind a new compose profile; wire `ch_integration`.
2. Render its LDAP bind from `.env` (reuse the `ldap-render.sh` pattern).
3. Publish ports on loopback in dev; document prod TLS/certificate handling.
4. Extend `kino/includes/mail.php` with the new transport behind the flag.
5. Add `preflight.sh` port checks; add the RAM row to `stack_registry.json`.
6. Author `tests/e2e_mail_server.sh` (probes below).
7. Document DNS (SPF, DKIM, DMARC) and mailbox provisioning in a guide.

## Verification gates

| Gate | Expectation |
|---|---|
| JMAP session probe for a LDAP test user | HTTP 200 with `accountId` |
| IMAP auth with an LDAP test user | login succeeds, INBOX listed |
| SMTP submission + local delivery | message present in the recipient mailbox |
| Empty-password bind attempt | rejected |
| DKIM/SPF/DMARC records | present in the dev domain, `dkim=pass` on outbound |
| `bash dev_and_test/tests/e2e_core_only.sh` | still green with the flag OFF |
| `python3 tools/code_audit.py` | exit 0 |

## Roles & FinOps

- Lead: `devops/senior-devops.md`
- Support: `engineering/senior-software-engineer.md` (LDAP + transport),
  `security/senior-security-engineer.md` (DNS, TLS, lockout)
- Tier: Mid (one new container) · High-End: **No** · Cost ceiling: ≈ $2 (FINOPS report §5)

## Risks & open questions

- **Integration flag contract change** — new `mail` flag needs an explicit
  decision + `06_integration_decoupling_rev39.md` update (AGENT.md §10).
- **LDAP semantics** — verify that `inetOrgPerson` + `userPassword` works with
  Stalwart's bind; the existing schema uses clear-text bind over the compose net.
- **Ports** — 993/587/465/465 are not yet assigned in `ARCHITECTURE.md` §7;
  decide before implementing (conflict with host services possible).
- **Coexistence** — Mailcow wurde in Rev. 49 komplett entfernt (ADR-001
  Option C); eine Parallelphase zu Mailcow entfällt. DNS MX cutover gilt
  ausschließlich für die spätere Stalwart-Einführung.
- **Migration** — sieve rules do not copy 1:1; Maildir is compatible.
