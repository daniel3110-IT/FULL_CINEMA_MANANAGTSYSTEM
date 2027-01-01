# High-Level Architecture — CINEHAUS as built (updated 2026-12-28)

> One-screen architecture summary for agents and humans. Updated from the Rev. 39
> `guidelines/ARCHITECTURE.md` with Rev. 83–97 facts (AGENT.md §4).
> **Measured (Rev. 85, 2026-12-24):** 96 enum route cases · 89 tables · 38 simulation services.
> Deep detail: `guidelines/SYSTEM_INFRASTRUCTURE.md` · `project/topics/02_Architecture_and_SystemDesign/` ·
> [`knowledge/`](knowledge/README.md) (reusable patterns).

---

## 1. Stack

| Layer | Choice | Hard rule |
|---|---|---|
| Runtime | PHP 8.5, Apache `mod_php` (`pdo_mysql`, `ldap`, `intl`) | no framework, no Composer, no build step |
| Database | MariaDB 11.4, `cinemagsys`, user `cinehaus_app` = DML-only | schema changes only via root import |
| Frontend | server-rendered PHP + vanilla JS/CSS (`ch-*` design system, `tokens.css`, `cinehouse.css`) | no CDN, assets local |
| AI | OpenAI-compatible HTTP, DB-first config, env fallback | **no AI container** |
| Tooling | Python 3.11+ stdlib + `customtkinter`; ContainerControl GUI `dev_and_test/cinema_containercontrol_py/` (Python; no Rust source in the current tree — roadmap N-11) | no pip dependencies |
| Orchestration | Docker Compose dev stack (8 services) + split apps stack + prod compose (Rev. 83/87/94) | compose only — strict lifecycle |
| Internationalisation | `__t('Deutsch','English')` — DE default locale, EN secondary; admin UI bilingual (Rev. 83) | see governance doc |

## 2. Layers & entry points

| Entry | Path | Responsibility |
|---|---|---|
| Web | `app/index.php` | security headers → session → i18n switch → enum `Seite` routing (+ legacy alias map) — **96 enum route cases** (Rev. 85) |
| Pages | `app/pages/*.php` | route entry files; Rev. 45 MVC split: thin delegators to `app/controllers/` (logic) + `app/views/` (output); legacy one-file pages remain (H-1 migration open) |
| REST API | `app/api/index.php`, `app/api/internal.php` | own router, `X-API-Token`, rate limit 300 req/min/IP, brute-force lockout (Rev. 46) · internal service API (Rev. 83) |
| API spec | `app/api/openapi.yaml`, `docs/reference/openapi/cinehaus-api-v2.yaml` | v1 current, v2 target · internal contract `docs/reference/openapi/cinehaus-internal-api-v1.yaml` |
| CLI | `dev_and_test/tes_seed/*.php` | seeds (`seed_all.php`), backups, `webhook_cron`, `gdpr_delete`, `iam_sync`, `seed_mode_accounts` |
| Generators | `app/tools/*` | posters/trailers, icons, content/AI images, gallery art, extra posters |
| ContainerControl | `dev_and_test/cinema_containercontrol_py/` — Python GUI (`customtkinter`) | compose lifecycle, shared registry v2 |
| Tests | `dev_and_test/tests/*` | `smoke.sh`, `api_smoke.php`, `e2e_*`, `rbac_matrix.csv`, `quality_gate.sh` |
| Admin shell | `app/includes/admin_panel_shell.php` + `mgmt_meganav.php` | two-tier mega-menu (8 categories); System & Infrastruktur = 4 tabs (Rev. 115); RBAC gates from `seiten_recht_map()` |

## 3. Request flow (web)

```mermaid
flowchart LR
  B["Browser ?seite=route"] --> I["app/index.php"]
  I --> S["security headers, session, i18n"]
  S --> R{"enum Seite + alias map"}
  R --> P["app/pages/<route>.php"]
  P --> C["controllers/ + views/ (Rev. 45 MVC)"]
  P --> D[("db.php pdo() → MariaDB")]
  P --> F{"integration_enabled()"}
  F -->|"on"| X["LDAP · Nextcloud · mail · payment · LLM · ERP"]
```

- Protected page: `requireRolle('mgmt')` | `requireRecht('<key>')` → `header.php` → logic → `footer.php`.
- State change: `csrf_verify()` → `pdo()` transaction → `audit('aktion','objekt','detail')`.
- A switched-off or failing integration never breaks a core page.
- `$panelAktiv` is set by the router before any admin shell include (AGENT.md §6 rule 9).

## 4. Integration contract

| Flag source (first hit wins) | Used by |
|---|---|
| `dev_and_test/docker_containers/integrations.json` | dev stack, written by the Control Center |
| `CINEHAUS_INTEGRATION_<NAME>` = `0` / `1` | prod / LAMP without GUI |
| default `false` | safe core-only mode |

- Guard every call with `integration_guard('<name>')`; OFF = no network call at all.
- Clients (`ldap_client`, `nextcloud_client`, `mail`, `payments`, `llm_bridge`, `image_bridge`,
  `integration_orchestrator` + `includes/sync/`, Rev. 85) return `['ok'=>bool,'data'=>mixed,'error'=>string]`, never throw, timeout ≤ 3 s.
- The admin DB switch is AND-ed with the flag.

## 5. Identity & access

| Part | Location | Note |
|---|---|---|
| LDAP | `dev_and_test/docker_containers/ldap/` | templates → `ldap/generated/`; service accounts in `ou=services`; 16 consolidated roles across 6 departments (Rev. 92) |
| Webapp auth | `includes/auth.php`, `includes/auth_ldap.php` | roles `kunde` ⊂ `mitarbeiter` ⊂ `mgmt`; RBAC via `hat_recht()` + `seiten_recht_map()`; permission union (`Department`/`DepartmentRecht`, Rev. 85) |
| Account modes | `Benutzer.AccountMode` + `RecordMode` (D6, Rev. 84) | dev/sim accounts via `cli/seed_mode_accounts.php` |
| Break-glass | local argon2id hash (`AuthQuelle='lokal'`) | LDAP accounts use `PassHash='!ldap'`, no local fallback |
| Session | `session_start_secure()` | httponly, SameSite, timeout |

## 6. Data model — 89 tables, one file

| Group | Tables (selection) |
|---|---|
| Program | `Film`, `Saal`, `Platz`, `Sitzklasse`, `Auffuehrung`, `Special` |
| Booking | `Reservierung`, `Res_position`, `Res_beinh_Platz`, `Gutschein`, `Snack` |
| People & roles | `Benutzer` (`members` rename wave Rev. 91), `LoginVersuch`, `Mitarbeiter`, `PersonalRolle`, `RolleRecht`, `MitarbeiterRolle` |
| Money | `Zahlung`, `Rechnung`, `MitgliedAbo`, `MailOutbox` |
| Realtime & SaaS (Rev. 53) | `Sitzsperre` (seat holds), `Preisregel` (dynamic pricing), `TreuePunkte` (loyalty) |
| Gastronomy (Rev. 84/88) | `MenuItem`, `MenuPlan`, `DiningTable`, `TableReservation`, `BarDrink`, `BarPreorder`, `Holiday`, `TipPool`, `OpsZone` |
| System | `Konfiguration`, `AenderungsLog`, `ApiZugriff`, `Webhook`, `WebhookLog` |

Source of truth: `app/sql/cinehausdb.sql` (idempotent, guarded `ALTER`s via `information_schema`).

## 7. Ports

| Service | Endpoint |
|---|---|
| CINEHAUS app (dev) | http://localhost:8081 |
| Nextcloud | http://localhost:8080 |
| phpMyAdmin | http://localhost:8082 |
| phpLDAPadmin | http://localhost:8085 |
| OpenLDAP | `ldap://ldap:389` (Compose network only) |
| Simulators | 8181 paypal · 8182 stripe · 8183 credit_card · 8184 mail (SMTP 2525) |
| Split-stack landing ports (Rev. 87) | :8081/:8098/:8099/:8100 |
| ERP (Rev. 94) | Dolibarr :8092 · Invoice Ninja :8093 |
| Production compose | http://127.0.0.1:8090 |

## 8. Revision highlights (Rev. 53 → 104)

| Rev. | Milestone |
|---|---|
| 53–55 | Seat holds, dynamic pricing, loyalty, QR tickets, webhook queue; loyalty redemption at checkout |
| 57 | Single-tenant cleanup (Mandant, shifts, analytics, forecasting removed) |
| 83 | Unified luxury UI, 5-container apps compose, internal service API, guarded `Schicht` + `Snack.NameEn` |
| 84 | Public brand CineHouse, gastronomy/bar/lounge, 77 tables, ADRs, PROJECT_KNOWLEDGE |
| 85 | 96 routes, 89 tables, permission union, multi-instance hub, 38 simulation services |
| 86–87 | ContainerControl GUI (documented as Rust; current tree holds only the Python package); remediation wave — compose profile merge (`--profile sso`), unified login |
| 88 | Dolibarr gastronomy integration, unified gastro catalog UI |
| 91–93 | `cinemagsys` DB rename, English schema mapping, LDAP role consolidation, main test account seed |
| 94 | Stack `.env` COMPOSE_PROFILES=sso,nextcloud,erp — complete stack by default |
| 97 | Full-stack fix & UI overhaul: SSO, POS cash, 1-year schedule, accordion nav |
| 99 | ComfyUI/PhotoCraft/VectorCraft asset pipeline ([`../toolbox/pipelines/README.md`](../toolbox/pipelines/README.md)) |
| 104 | 2D vector floor plan & interactive seat-map blueprint |
| 115 | Management Center audit fixes: System & Infrastruktur → 4 tabs; admin_sso + simulator-health session caches; chat widget suppressed in admin container; device-registration bulk approve/purge; status chips; audit suite in [`../reference/audit/README.md`](../reference/audit/README.md) |

## 9. Deeper references

- [`knowledge/README.md`](knowledge/README.md) — reusable architecture patterns (modules 01–04)
- `project/topics/02_Architecture_and_SystemDesign/` — C4 overview, ADRs, slice blueprints
- `project/topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md` — authoritative status
- `guidelines/SYSTEM_INFRASTRUCTURE.md` — tech matrix, env vars

