---
title: Auto-provision Nextcloud Mail accounts for LDAP users (Stalwart)
type: requirement
version: 1.0
updated: 2026-12-18
status: DRAFT
---

# Requirement — Auto-provision Nextcloud Mail for LDAP users + Office out-of-the-box

> Status: **DRAFT** · 18.12.2026 · Infrastructure / IAM
> Source: client request (Rev. 51 follow-up)
> Main project: standalone

## Goal
When an LDAP user logs into Nextcloud, Mail (send/receive) should work automatically and
Office (Collabora) should be active so they can create/edit documents without manual setup.

## Scope

| In scope | Out of scope |
|---|---|
| Stalwart: complete bootstrap setup once (wizard -> config + permanent admin) | Full production DNS/DKIM/SPF setup |
| Provision domain `cinehaus.local` + mailboxes for LDAP users | External mail providers |
| Auto-configure Nextcloud Mail account per LDAP user | Shared mailboxes |
| Office: wopi_url internal + public_wopi_url for browser (done Rev. 51.2) | |

## Functional requirements

| # | Requirement | Priority |
|---|---|---|
| FR-1 | Stalwart setup wizard completed (domain + admin) | Must |
| FR-2 | Mailboxes for LDAP users (e.g. admin@cinehaus.local) created | Must |
| FR-3 | Nextcloud Mail app pre-configures IMAP/SMTP per LDAP user | Should |
| FR-4 | Office/Collabora editing works in browser | Must |

## Prerequisites / current blockers

- Stalwart 1.3.1 is in **bootstrap mode** (no config). One-time wizard at http://localhost:8091/admin
  (temporary admin creds printed via `docker logs cinehaus-stalwart-mail`).
- After the wizard: create domain `cinehaus.local` + mailboxes; set Nextcloud Mail SMTP `stalwart-mail:8025`.

## Acceptance criteria

- LDAP user (e.g. `admin@cinehaus.local`) can connect the Mail app and send/receive.
- Opening a docx/ods in Nextcloud loads Collabora editor without error.

## Risks

- Wizard is a browser one-time step (cannot be fully automated via API/CLI per Stalwart docs).
- DNS/TLS in dev are minimal; production needs proper DNS records.
