# Requirement — Webmail / Client Integration (browser-based mail access)

> Status: NOT IMPLEMENTED · Roadmap (16.12.2026, Phase 05) · Workstream 7
> Source: Master planning Phase 5 (future infrastructure) · Depends on the mail
> backend (`requirement_stalwart_mail_server.md`; Mailcow wurde in Rev. 49 entfernt)

## Executive summary & scope

Provide a **browser-based webmail client** for staff mailboxes, authenticated
by the existing directory (`dc=cinehaus,dc=local`) and deployed as a separate
container behind a profile — the CINEHAUS webapp stays untouched on its core
routes and the webmail never stores mail state locally.

| In scope | Out of scope |
|---|---|
| Container behind a new profile + loopback port in dev | Mail server implementation (own requirement) |
| LDAP login (staff only), mailbox read/compose/send | Groupware calendar/contacts (Nextcloud owns that) |
| Theming through `ch-*` tokens where the client supports it | A custom client with business logic |
| Verification gates for login, read, send, attachments | Mail queue / `MailOutbox` changes |

## Architecture (proposed)

| Layer | Proposal | Notes |
|---|---|---|
| Container | one webmail service (e.g. webmail client container) behind a compose profile | isolated lifecycle, never merged into core |
| Network | `ch_integration` + `ch_edge` (published port on `127.0.0.1` in dev) | matches the network plan |
| Auth | LDAP bind per login (or SSO token) against `dc=cinehaus,dc=local` | no local webmail user table |
| Access rule | only entries with a `mail` attribute (staff/`inetOrgPerson`) | customers (`kunde`) never log in (RBAC rule R-3) |
| Transport | JMAP if the mail backend supports it, else IMAP/SMTP | JMAP support depends on client choice |
| State | stateless container; all mail data stays in the mail server | no new DB, no volumes for mail |
| Theming | reuse `kino/assets/css` tokens (`ch-*`, `tokens.css`) | no CDN, assets local |

## Functional requirements

| # | Requirement | Priority |
|---|---|---|
| FR-1 | Login page + LDAP authentication for staff accounts | Must |
| FR-2 | Mailbox view: folders, message list, message body | Must |
| FR-3 | Compose and send through the mail backend | Must |
| FR-4 | Attachment download/view | Must |
| FR-5 | Server-side search (JMAP query or IMAP SEARCH) | Should |
| FR-6 | Contacts lookup from LDAP (`inetOrgPerson`) | Should |
| FR-7 | Spam/junk folder with the backend's filter | Should |
| FR-8 | Shared mailboxes for management roles | Could |
| FR-9 | Calendar/contacts handoff to Nextcloud (CalDAV/CardDAV) | Could |

## Non-functional requirements

| # | Requirement | Target |
|---|---|---|
| NFR-1 | No framework, no CDN, no bundler in the CINEHAUS app | project rule §6 |
| NFR-2 | Container footprint | ≤ 128 MB RAM (registry entry) |
| NFR-3 | Page load on dev network | < 2 s |
| NFR-4 | Accessibility | WCAG 2.1 AA on login + read view |
| NFR-5 | Security | CSRF, XSS escaping, session timeout, TLS in prod |
| NFR-6 | Failure mode | webmail down never affects CINEHAUS core routes |

## Implementation plan (draft)

1. Choose the client (JMAP support vs. IMAP maturity, bundle size, theming).
2. Add the compose service behind a new profile; publish on loopback in dev.
3. Configure LDAP auth (bind DN, base DN, filter, TLS off inside the compose net).
4. Restrict access to staff accounts (mail attribute / group rule).
5. Apply branding overrides through `tokens.css` variables where supported.
6. Add `preflight.sh` port check; add the RAM row to `stack_registry.json`.
7. Author `tests/e2e_webmail.sh` (probes below) and document login in
   `test_credentials.md`.

## Verification gates

| Gate | Expectation |
|---|---|
| `curl -sI http://127.0.0.1:<port>/` | 200, login form present |
| LDAP staff account login | succeeds, mailbox renders |
| Customer (`kunde`) login attempt | rejected |
| Compose + send to a local mailbox | message delivered and readable |
| Attachment download | responds with the uploaded file |
| `python3 tools/code_audit.py` | exit 0 |
| `bash dev_and_test/tests/e2e_core_only.sh` | still green (webmail off) |

## Roles & FinOps

- Lead: `design-ux/senior-ui-ux-designer.md`
- Support: `engineering/senior-software-engineer.md`, `devops/senior-devops.md`
- Tier: Mid (new container) · High-End: **No** · Cost ceiling: ≈ $1 (FINOPS report §5)

## Risks & open questions

- **Client choice**: JMAP-native clients are still rare; IMAP path is the safe
  fallback — decide after the Stalwart evaluation.
- **Scope**: a custom JMAP viewer would grow into a frontend project — keep it
  out unless mandated (no-framework rule).
- **Open**: separate service vs. a PHP page inside `kino/pages/` (lifecycle
  coupling vs. deployment simplicity)?
- **Open**: shared mailboxes (`info@`, `buchhaltung@`) as LDAP aliases or
  dedicated backend accounts?
- **Open**: attachment size limit (align with backend default and booking rules)?
