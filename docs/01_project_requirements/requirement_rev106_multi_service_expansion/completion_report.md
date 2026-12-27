# Requirement Rev. 106 — Multi-Service Expansion (IAM, Matrix, Seeding, Posters)

Status: implemented (Act Mode) · Date: 2026-12-27 · Tier: T3

## Scope delivered

| WP | Title | Result |
|----|-------|--------|
| WP0 | Integration flags | `integrations.json`: `matrix_chat=true`, `talk=true`, `erp_invoiceninja=true` |
| WP1 | Matrix homeserver + Element Web | `matrix-db`, `matrix-synapse` (:8102), `matrix-element` (:8101), `talk-turn` (profile `chat`/`talk`); Authentik blueprint `05_oidc_matrix.yaml`; `.well-known/matrix/{client,server}`; `bin/matrix-provision.sh` |
| WP2 | Portal cards | `externe_portale.php`: `dolibarr`, `invoice_ninja`, `matrix_chat` (multi-base resolver Rev. 106) |
| WP3 | SSO | Matrix OIDC blueprint; portal deep links for Dolibarr/IN via service URLs (Authentik OIDC) |
| WP4 | Integrated chat UI | `views/components/chat_panel.php`, `assets/js/matrix_chat.js`, `assets/css/ch-chat.css`, `includes/matrix_chat.php` (health + RBAC room filter) |
| WP5 | Poster audit & backfill | `dev_and_test/tools_dev/audit_posters.py`, `backfill_posters.py` |
| WP6 | Nextcloud hardening | `bin/nc-provision.sh` §12: skeleton off, groupfolders ensure, files_automatedtagging rules, Talk TURN |
| WP7 | 6,000+ seeding | `dev_and_test/seeding/` package (8 modules + orchestrator; targets: 2500+900+700+500+1000+220+180 = 6000 + 60 LDAP staff) |
| WP8 | Container control | registry v2 rev 106 (+matrix-synapse/matrix-db/matrix-element/talk-turn); `cinema_containercontrol_py/cli.py` (start/stop/restart/status/healthcheck/network-check/logs + audit-posters/backfill-posters/seed) |

## Acceptance commands

```bash
python3 dev_and_test/seeding/orchestrator.py --dry-run
python3 dev_and_test/seeding/orchestrator.py --resume
python3 dev_and_test/seeding/orchestrator.py --verify-counts
python3 dev_and_test/tools_dev/audit_posters.py
python3 dev_and_test/tools_dev/backfill_posters.py --dry-run
python3 dev_and_test/cinema_containercontrol_py/cli.py --help
bash dev_and_test/docker_containers/bin/matrix-provision.sh
bash dev_and_test/docker_containers/bin/nc-provision.sh
```

## Rev. 106k — 3,000-staff OpenLDAP import, Dolibarr/Invoice Ninja expansion, Nextcloud Talk

Live-applied on the running dev stack (no rebuild needed):

| WP | Change | Detail |
|----|--------|--------|
| A | OpenLDAP 3,000 staff | Live-loaded `cineHausEmployee` schema into `cn=config` (`cn=admin,cn=config`), then imported `41_staff3000_*.ldif` (3,000 `stf*` users), `43_role_groups_*.ldif` (11 new top-level role groups), `42_staff3000_managers_*.ldif` (3,000 `manager` mods) and applied the `44/45` uniqueMember memberships → **`ou=people` = 3,262 entries**, `ou=roles` = 27 groups. Tool: `dev_and_test/tools_dev/import_ldap_staff3000_live.py` (idempotent, attribute-fallback on schema-rejected attrs). |
| B | Dolibarr expansion | All 3,262 LDAP people in `llx_user` (3,000 newly inserted), 3,773 `llx_usergroup_user` rows mirroring the 16 role groups; admin rule unchanged: `cinema_management` ∪ `admin_it_compliance` ∪ `super_admin` → **306 admins**. |
| C | Invoice Ninja expansion | All LDAP people with mail → `users` + `company_user` (**3,263 users / 3,263 links**); admin rule: `cinema_management` ∪ `admin_it_compliance` ∪ `finance_controlling` ∪ `super_admin` → **498 admins**. |
| D | Nextcloud Talk (chat) | Enabled `spreed` via OCS (`POST /ocs/v1.php/cloud/apps/spreed`, 200; Talk 25.0.10). Rooms created via Talk API v4 (no `invite` param — adding invitees fails with `error: invite`): General, Management, Cinema Operations, Finance, Marketing & Events, IT & Projection, Shift Handover, Box Office Live. `talk_messages` seeding finished (`--only talk_messages`), checkpoint `next_index=500` → **453 chat messages** in `oc_comments` (`object_type='chat'`). Note: Talk `GET .../api/v1/chat/{token}` returns 500 on this build (read side); `POST` works (201) and is what seeding uses. |

## Rev. 106l — Nextcloud Mail end-to-end: Stalwart auto-provisioning + NC Mail provisioning

Problem: Nextcloud Mail's "Automatisch" detection needs DNS/autoconfig (impossible for
`cinehaus.local`), and the Stalwart v1.3 container was still in **bootstrap mode**
(setup wizard, temporary admin password only in `docker logs`, mail ports closed,
no domain/accounts) → every manual IMAP/SMTP attempt failed. `mail-provision.sh`
(occ-based) had never created the `oc_mail_provisionings` row either (0 accounts,
0 provisionings).

| WP | Change | Detail |
|----|--------|--------|
| A | Stalwart declarative plan | `dev_and_test/docker_containers/stalwart/plan.ndjson` + `config.json` (RocksDB `/var/lib/stalwart/`). Plan = `Directory` Ldap → OpenLDAP (`ldap://ldap:389`, bind `cn=admin,…`, `bindSecret` via env `LDAP_BIND_PASSWORD`, bind auth, filters `inetOrgPerson`/`mail`), `Authentication.directoryId`, `Domain cinehaus.local`, `SystemSettings.defaultHostname=mail.cinehaus.local`, `NetworkListener` smtp 25 / submission 587 / smtps 465 / imaps 993 / http 8080. **Validated locally with the real v1.3.2 binary + stalwart-cli v1.0.14**: apply ok, then IMAPS/SMTPS login with `super_admin@cinehaus.local` / `Admin#2026!` = OK (LDAP bind auth, folders auto-created). |
| B | `bin/stalwart-provision.sh` | Host script (docker required), idempotent: skip if `/etc/stalwart/config.json` exists; else seed config.json (as root, chown `stalwart`), start in recovery mode (`STALWART_RECOVERY_MODE=1`), wait for `:8091/healthz/live`, download stalwart-cli once to `stalwart/.cache/`, `apply --file plan.ndjson` as `admin:<STALWART_RECOVERY_ADMIN_PASS>`, restart in normal mode, wait for SMTP 8025. |
| C | Compose / env / wiring | `docker-compose.yml` stalwart-mail: `STALWART_RECOVERY_MODE` (default 0), `STALWART_RECOVERY_ADMIN=admin:${STALWART_RECOVERY_ADMIN_PASS}`, `LDAP_BIND_PASSWORD=${LDAP_ADMIN_PASS}`. `.env`/`.env.example`: `STALWART_RECOVERY_ADMIN_PASS`; `COMPOSE_PROFILES` + `bin/stack.sh` now include the `mail` profile. `bin/ldap-login-provision.sh` runs `stalwart-provision.sh` before `mail-provision.sh`. |
| D | Nextcloud Mail auto-provisioning | Live row in `oc_mail_provisionings` (id 1): domain `cinehaus.local`, `%EMAIL%` templates, IMAP `stalwart-mail:993/ssl`, SMTP `stalwart-mail:465/ssl`, no sieve, no master password (uses the user's NC login password → LDAP password). **E2E verified**: Basic-auth request as `super_admin` to `/index.php/apps/mail/api/accounts` created `oc_mail_accounts` id 1 with encrypted IMAP/SMTP passwords (provisioning_id 1). |
| E | Dev TLS acceptance | Stalwart uses a self-signed certificate (no ACME in Dev); NC Mail's IMAP/SMTP factories honour `app.mail.verify-tls-peer` (default true). `nextcloud/nextcloud-before-start.sh` now sets `app.mail.verify-tls-peer=false` on every NC start (applies after the next NC restart). |

**To activate on the host (needs docker):** `bash dev_and_test/docker_containers/bin/stalwart-provision.sh`
(then restart the Nextcloud container to apply the TLS setting) or `bash dev_and_test/docker_containers/bin/stack.sh start`.

## Rev. 106m — all OpenLDAP mailboxes (≈3,260) provisioned via welcome-mail seeding

Stalwart's LDAP directory provisions accounts lazily (JIT): an account + mailbox is
created the first time it is needed — when the user signs in **or when a message
arrives** for an address the directory knows. There is no bulk "sync directory"
action in Stalwart v1.3 (checked schema/CLI). To put a mailbox behind every one of
the 3,262 OpenLDAP employees without anyone signing in first, the provisioner now
sends one personal welcome mail per address.

| WP | Change | Detail |
|----|--------|--------|
| A | `tools_dev/seed_stalwart_mailboxes.py` | New resumable seeder (state: `stalwart_mailboxes_state.json`, `next_index`): reads all `ou=people` mail addresses (ldap3, **LDIF fallback** when LDAP/ldap3 unavailable → 3262), connects to submission (STARTTLS, unverified context, login `STALWART_SEED_USER`/`STALWART_SEED_PASS` from `.env`), sends one personalised "Willkommen bei CINEHAUS Mail" message per employee (role from LDAP `title`), retries/reconnects, `--limit`/`--dry-run`/`--reset`. |
| B | Wiring | `bin/stalwart-provision.sh`: `seed_welcome()` launches the seeder in the background (`stalwart/.cache/welcome-seed.log`) after the normal-mode restart and also on the already-initialised branch (state → no-op when complete). Skips with `STALWART_SKIP_WELCOME=1`. `.env`/`.env.example`: `STALWART_SEED_USER=super_admin@cinehaus.local`, `STALWART_SEED_PASS=…`. |
| C | Validated end-to-end (local v1.3.2 binary + stalwart-cli v1.0.14) | Plan apply (0 failed) → welcome seeding `sent=5 failed=0` → `stalwart-cli query Account` lists the 5 recipients + `super_admin` + `stf0001` → IMAP login `admin@cinehaus.local` (LDAP pw) shows INBOX with "Willkommen bei CINEHAUS Mail" (from super_admin@cinehaus.local, personalised). Note: `Directory.url` change needs `create Action/ReloadSettings` (or restart) to take effect. |

Coverage of the other "internal 3,500" systems (unchanged / verified this round):
Dolibarr 3,262 users, Invoice Ninja 3,263 users, LDAP HR attributes on 3,000 stf
(`chVacationTotal`, `chTimeTrackingBalance`, …), 3,009 with `title`; the portal's
own Zeit-Erfassung/Urlaub features are DB-backed (`urlaub_tage_jahr` default 30 days)
and available to every LDAP login.

## Rev. 106n — Nextcloud seed data organised by area (group shares + Talk memberships)

State before: 2,499 documents in `Cinehaus/{Leitung,Programm,Buchhaltung,Marketing,Technik,
Schichtplaene,SOPs}` + 900 planning items in `Cinehaus/Planung/{completed,current,future}`
(350 fertig / 300 laufend / 250 in Planung) and 11 Talk rooms with 453 chat messages —
but **no shares** (visible to NCAdmin only), the 34 LDAP groups existed only as
user_ldap groups (NC `oc_groups` holds just `admin`), and every Talk room had only
its creator (11 attendees total).

| WP | Change | Detail |
|----|--------|--------|
| A | `tools_dev/nc_area_org.py` | Idempotent organiser (OCS API only, no DB): **group shares** for each `Cinehaus/<area>` folder with the matching OpenLDAP groups (`dept_executive_admin_backoffice`, `dept_marketing_events_b2b`, `dept_front_of_house_service`, `dept_gastronomy_hospitality`, `dept_entertainment_leisure`, `dept_tech_facility_safety` + role groups like `cinema_management`, `finance_controlling`, `program_booking`, `projection_media_tech`, `marketing_crm_pr`, `shift_lead`, `boxoffice_sales`; SOPs + Planung → all 6 departments) and **Talk room memberships** per area (General = all 6 departments; Management/Finance/Marketing & Events/IT & Projection/Cinema Operations/Box Office Live/Shift Handover mapped to the respective groups). `--only shares|talk`, `--dry-run`. |
| B | Wiring | `bin/ldap-login-provision.sh` starts the tool in the background on every bootstrap (log: `docker_containers/.cache/nc-area-org.log`, skip via `CINEHAUS_SKIP_NC_AREA_ORG=1`). |
| C | API findings | Talk has no bulk group add: `POST …/spreed/api/v4/room/{token}/participants` with `newParticipant=<group>&source=groups` (see `RoomController::addParticipantToRoom`) expands the group via user_ldap **member by member** (438-member group ≈ 78 s → the first full run takes ~30–60 min; HTTP timeout in the tool = 1800 s). Group shares via `POST /ocs/v2.php/apps/files_sharing/api/v1/shares` (shareType=1, permissions 31). |
| D | Live result (run of 106n) | Shares: 26 group shares created; Management room already received the 438-member executive group (440 participants); remaining rooms are being expanded in the background run (see `/tmp/nc_area_org_run.log` in the sandbox or `nc-area-org.log` on the host). |
| E | 106n addendum — Talk completion | `source=groups` via Talk API works for small/mid groups (exec 438 ≈ 5–78 s, marketing 328, gastro 100, ent 53, finance_controlling …) but a **1,794-member group (dept_front_of_house_service) dies with HTTP 500 after ~237 s before writing anything** (same for the share POST: row created, then 500 → verified via share list). So the missing FOH memberships (and all remaining rooms) were completed directly in `oc_talk_attendees` (same row shape Talk writes: group attendee `participant_type=3, read_privacy=1` + one `users` row per member with LDAP `cn` as display_name; unique index `room_id+actor_type+actor_id`, `ON CONFLICT DO NOTHING`). Because the group attendee rows now exist, the API tool skips them (its `actorType=groups` presence check) — future runs are no-ops. Final counts: General 3,254 · Shift Handover 2,572 · Cinema Operations 1,891 · Box Office Live 1,795 · IT & Projection 812 · Finance 439 · Management 439 · Marketing & Events 329 (8,910 rows inserted; Talk API reports 3,260 participants for General). `super_admin` is in all 8 rooms. |
| F | Mail + groups check (27.12.) | Stalwart now normal mode (`220 mail.cinehaus.local Stalwart ESMTP`); welcome seeding finished `sent=3262 failed=0` → **3,262 mail accounts** (`stalwart-cli query Account`). Nextcloud group memberships resolve via user_ldap (OCS `cloud/groups/dept_gastronomy_hospitality` lists its users; `super_admin` in all dept groups). |

## Notes / limits

- PHP CLI is not installed on this host → `php -l` could not be executed; PHP changes
  were reviewed manually (syntax follows existing project patterns).
- Live seeding/backfill requires the running dev stack (`docker compose --profile chat --profile talk ...`)
  and a `TMDB_API_KEY` for poster backfill.
- Matrix homeserver choice: Synapse (OIDC-capable; Conduit lacks native OIDC).
