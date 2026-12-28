# Requirement Rev. 31 — Nextcloud Integration (Admin Portal) + Live API View

> **Status:** implemented (config + pages) — Dec 2026. Source: client follow-up
> order (Rev. 30). Research-backed, English (project rule).

## Table of contents

- [1. Decoded client requirements](#1-decoded-client-requirements)
- [2. Research](#2-research) — [2.1 Local Nextcloud instance](#21-local-nextcloud-instance-found-in-the-workspace) · [2.2 Nextcloud integration APIs](#22-nextcloud-integration-apis-docsnextcloudcom-developer-manual) · [2.3 Planned functions](#23-planned-integration-functions-after-config-rev-32)
- [3. Implementation (Rev. 31)](#3-implementation-rev-31)
- [4. Kalkulation (separate estimate)](#4-kalkulation-separate-estimate)
- [5. Acceptance criteria](#5-acceptance-criteria)

## 1. Decoded client requirements

| # | Requirement (decoded) | Rev. 31 scope |
|---|---|---|
| N1 | Admin portal gets a **Nextcloud integration configuration page**; consider the APIs/functionality of the local Docker Nextcloud (`05PoduktiveSysteme/Docker`). | ✅ Page `admin_nextcloud` (mgmt only) + config keys `nextcloud_*` in `cinehausdb.sql`. |
| N2 | The config page **may only be used by admins**. | ✅ `requireRolle('mgmt')` + nav entry inside the mgmt-only admin nav. |
| N3 | Admin portal gets a **page showing how the API works** — a pure view/embed, switchable back and forth (portal ↔ API view). | ✅ Page `admin_api_view`: embedded interactive API docs (`kino/api/docs/`, Rev. 25) in an iframe + "open in new tab" + back links (API & Sync, panel, management). |
| N4 | Research → requirements MD → implement → extend docs. | ✅ This file + implementation + doc updates. |

## 2. Research

### 2.1 Local Nextcloud instance (found in the workspace)
`05PoduktiveSysteme/Docker/compose.yaml` defines the **Nextcloud AIO** service
(image `nextcloud/aio:latest`, profile `aio`):
- First-start wizard / web GUI: `http://localhost:8080` (later HTTPS `:8081`),
- domain env `NEXTCLOUD_AIO_DOMAIN` (default `localhost`),
- state persists in `./daten/nextcloud-aio` (survives restarts/reboots),
- start: `docker compose --profile aio up -d` (multi-GB first download),
- same stack also offers n8n (`:5678`), Mailpit (`:8025`/SMTP `:1025`),
  Portainer (`:9443`), OnlyOffice Docs (`:8090`) — relevant for future workflows.

### 2.2 Nextcloud integration APIs (docs.nextcloud.com developer manual)
| API | Endpoint pattern | Auth | Use for CINEHAUS |
|---|---|---|---|
| **WebDAV** | `/remote.php/dav/files/{user}/{path}` | Basic (app password) / Bearer | upload invoices (`kino/receipts/` PDFs), knowledge-base exports |
| **OCS/REST – users** | `/ocs/v2.php/cloud/users` | admin token / app password | staff user mirror (read-only status) |
| **OCS/REST – capabilities/apps** | `/ocs/v2.php/cloud/capabilities` | app password | detect server version/features |
| **Activity/webhooks** | app-specific (e.g. News, Tables) | app password | optional: notify staff about new cloud files |

**Auth rule:** Nextcloud **app passwords** (Settings → Security → Devices &
sessions), stored as **env-var names only** (`nextcloud_user_env`,
`nextcloud_app_password_env`) — the project secret rule (Rev. 24/29): values
never in DB/docs, only in `.env`.

### 2.3 Planned integration functions (after config, Rev. 32+)
1. **Beleg-Backup:** generated invoice/confirmation PDFs (`kino/receipts/`,
   gitignored) uploaded to Nextcloud WebDAV folder `CINEHAUS/Belege/`.
2. **Wissens-Export:** knowledge-base articles (WikiArtikel) exported as MD
   to Nextcloud folder `CINEHAUS/Wissen/`.
3. **Benutzer-Spiegel:** read-only staff list from Nextcloud user API for
   onboarding checks.
4. **n8n trigger:** webhook into the same test stack for automated flows.

## 3. Implementation (Rev. 31)

- **Config keys** (`cinehausdb.sql`, admin-editable): `nextcloud_aktiv` (default
  `0`), `nextcloud_url` (default `http://localhost:8080`), `nextcloud_user_env`,
  `nextcloud_app_password_env`, `nextcloud_sync_pfad` (default
  `/remote.php/dav/files`).
- **Page `admin_nextcloud`** (routes `?seite=admin_nextcloud`, mgmt only):
  form + AIO stack info + secret-rule note; saves via upsert + `audit()`;
  PRG redirect after save.
- **Page `admin_api_view`** (routes `?seite=admin_api_view`, mgmt only):
  iframe embed of `kino/api/docs/index.php` + new-tab button + back links
  (hin und her schalten: portal ↔ API view).
- **Nav:** System group entries "Nextcloud" (icon `key`) + "API-Ansicht"
  (icon `info`) — inside the mgmt-only admin nav.

## 4. Kalkulation (separate estimate)

| Work package | Dev days | AI-assisted (≈30 %) | Status |
|---|---|---|---|
| Research (AIO stack + Nextcloud APIs) | 0.5 | 0.2 | ✅ done |
| Config page + keys + nav + route | 1.5 | 0.5 | ✅ done Rev. 31 |
| Live API view (embed + switching) | 0.5 | 0.2 | ✅ done Rev. 31 |
| WebDAV connector (Beleg-/Wissens-Upload) | 2 | 0.7 | ◐ Rev. 32 |
| User-API mirror + n8n webhook | 2 | 0.7 | ◐ Rev. 32+ |

Remaining cost: ≈ **2,600 € (dev)** / ≈ **900 € AI-assisted** (+ no licence
costs — Nextcloud AIO is AGPL, self-hosted).

## 5. Acceptance criteria

1. `?seite=admin_nextcloud` opens only for `mgmt` (403 otherwise); config
   saves are audit-logged; secrets stored as env NAMES only.
2. `?seite=admin_api_view` shows the interactive API docs inside the portal;
   new-tab + back buttons work (iframe fallback documented).
3. Both entries appear in the admin nav (System group) — invisible to
   customers and (because the admin nav is mgmt-only) to employees.
4. Config defaults point at the local AIO stack (`http://localhost:8080`).