> **⚠️ MOVED (2026-12-28):** canonical copy now at
> [`../02-architecture/high-level-architecture.md`](../high-level-architecture.md)
> (updated to Rev. 97+ facts — 96 routes, 89 tables). Content below is a frozen Rev. 39 copy.


# ARCHITECTURE.md — CINEHAUS as built (Rev. 39)

> One-screen architecture summary for agents. Deep detail:
> [`SYSTEM_INFRASTRUCTURE.md`](SYSTEM_INFRASTRUCTURE.md) ·
> [`archive/architecture_v2/06_integration_decoupling_rev39.md`](../../archive/architecture_v2/06_integration_decoupling_rev39.md) ·
> [`flach/ARCHITECTURE.md`](../../archive/flach/ARCHITECTURE.md).
> Measured 14.12.2026: 381 files / 48 851 lines · 117 PHP files / 20 902 lines · 48 pages · 23 CLIs.

## 1. Stack

| Layer | Choice | Hard rule |
|---|---|---|
| Runtime | PHP 8.5, Apache `mod_php` (`pdo_mysql`, `ldap`, `intl`) | no framework, no Composer, no build step |
| Database | MariaDB 11.4, `cinemagsys`, user `cinehaus_app` = DML-only | schema changes only via root import |
| Frontend | server-rendered PHP + vanilla JS/CSS (`ch-*` design system) | no CDN, assets local |
| AI | OpenAI-compatible HTTP, configured in admin panel | DB-first, env fallback, **no AI container** |
| Tooling | Python 3.11+ stdlib + `customtkinter` | no pip dependencies |
| Orchestration | Docker Compose dev stack (8 services) + prod compose | Rev. 49: Mailcow komplett entfernt |

## 2. Layers & entry points

| Entry | Path | Responsibility |
|---|---|---|
| Web | `app/index.php` | security headers → session → i18n switch → enum `Seite` routing (+ legacy alias map) |
| Pages | `app/pages/*.php` (48) | one file = controller + view, `?seite=<route>` |
| REST API | `app/api/index.php`, `api/ai.php` | own router, `X-API-Token`, 20 routes, 300 req/min/IP |
| API spec | `app/api/openapi.yaml`, `docs/reference/openapi/cinehaus-api-v2.yaml` | v1 current, v2 target |
| CLI | `dev_and_test/tes_seed/*.php` (23) | seeds (`seed_all.php`), `backup`, `config_check`, `gdpr_delete`, `iam_sync`, `mail_queue` |
| Generators | `app/tools/*` | posters/trailers, icons, content/AI images, SQL seed files |
| Control Center | `dev_and_test/tools_dev/cinehaus_control_gui.py` (steuert compose), `docker_proxy.py` (read-only Status), `stack_model.py`, `stack_executor.py` | writes `dev_and_test/docker_containers/integrations.json`, drives `docker compose` |
| Tests | `dev_and_test/tests/*` | `smoke.sh`, `api_smoke.php`, `e2e_rev16/23/32`, `e2e_core_only.sh`, `e2e_rbac.sh` |

## 3. Request flow (web)

```mermaid
flowchart LR
  B["Browser ?seite=route"] --> I["app/index.php"]
  I --> S["security headers, session, i18n"]
  S --> R{"enum Seite + alias map"}
  R --> P["app/pages/<route>.php"]
  P --> C["includes/* (auth, header, footer, i18n)"]
  P --> D[("db.php pdo() → MariaDB")]
  P --> F{"integration_enabled()"}
  F -->|"on"| X["LDAP · Nextcloud · mail · payment · LLM"]
```

- Protected page: `requireRolle('mgmt')` | `requireRecht('<key>')` → `header.php` → logic → `footer.php`.
- State change: `csrf_verify()` → `pdo()` transaction → `audit('aktion','objekt','detail')`.
- A switched-off or failing integration never breaks a core page.

## 4. Integration contract

| Flag source (first hit wins) | Used by |
|---|---|
| `dev_and_test/docker_containers/integrations.json` | dev stack, written by the Control Center, mounted read-only |
| `CINEHAUS_INTEGRATION_<NAME>` = `0` / `1` | prod / LAMP without GUI |
| default `false` | safe core-only mode |

- Guard every call with `integration_guard('<name>')`.
- Clients (`ldap_client`, `nextcloud_client`, `mail`, `payments`, `llm_bridge`, `image_bridge`, `docker_client`) return `['ok'=>bool,'data'=>mixed,'error'=>string]`, never throw, timeout ≤ 3 s.
- The admin DB switch (e.g. `nextcloud_aktiv`) is AND-ed with the flag.

## 5. Identity & access

| Part | Location | Note |
|---|---|---|
| LDAP | `dev_and_test/docker_containers/ldap/templates/*.ldif.tpl` → `ldap/generated/` | `bin/ldap-render.sh` injects secrets from `.env`; service accounts in `ou=services` |
| Webapp auth | `includes/auth.php`, `includes/auth_ldap.php` | roles `kunde` ⊂ `mitarbeiter` ⊂ `mgmt`; RBAC 8 roles / 31 permissions via `hat_recht()` + `seiten_recht_map()` |
| Break-glass | local argon2id hash (`AuthQuelle='lokal'`) | LDAP accounts use `PassHash='!ldap'`, no local fallback |
| Session | `session_start_secure()` | httponly, SameSite, timeout |

## 6. Data model — 41 tables, one file

| Group | Tables |
|---|---|
| Program | `Film`, `Saal`, `Platz`, `Sitzklasse`, `Auffuehrung`, `Special` |
| Booking | `Reservierung`, `Res_position`, `Res_beinh_Platz`, `Gutschein`, `Snack` |
| People & roles | `Benutzer`, `LoginVersuch`, `Mitarbeiter`, `PersonalRolle`, `RolleRecht`, `MitarbeiterRolle` |
| Money | `Zahlung`, `Rechnung`, `MitgliedAbo`, `MailOutbox` |
| Content & AI | `News`, `WikiArtikel`, `KiChunk`, `KiLog`, `ChatNachricht`, `gaestebuch`, `KontaktAnfrage` |
| System | `Konfiguration`, `AenderungsLog`, `ApiZugriff`, `Webhook`, `WebhookLog` |
| Realtime & SaaS (Rev. 53) | `Sitzsperre` (seat holds), `Preisregel` (dynamic pricing), `TreuePunkte` (loyalty) |

Source of truth: `app/sql/cinehausdb.sql` (idempotent, guarded `ALTER`s via `information_schema`).
ER diagram: [`archive/architecture_v2/02_data_model.md`](../../archive/architecture_v2/02_data_model.md).

## 7. Ports

| Service | Endpoint |
|---|---|
| CINEHAUS app (dev) | http://localhost:8081 |
| Nextcloud | http://localhost:8080 |
| phpMyAdmin (`tools`) | http://localhost:8082 |
| phpLDAPadmin (`identity`) | http://localhost:8085 |
| OpenLDAP | `ldap://ldap:389` (Compose network only) |
| Simulators | 8181 paypal · 8182 stripe · 8183 credit_card · 8184 mail (SMTP 2525) |
| Docker proxy (host) | 9736 |
| Production compose | http://127.0.0.1:8090 |

## 8. Deeper references

[`SYSTEM_INFRASTRUCTURE.md`](SYSTEM_INFRASTRUCTURE.md) (tech matrix, env vars) ·
[`06_integration_decoupling_rev39.md`](../../archive/architecture_v2/06_integration_decoupling_rev39.md) (flags, IAM/RBAC, network plan) ·
[`02_data_model.md`](../../archive/architecture_v2/02_data_model.md) · [`flach/ARCHITECTURE.md`](../../archive/flach/ARCHITECTURE.md) (C4 + ADRs).

## 9. Rev. 53 — SaaS extensions (added 20.12.2026)

- Seat locking: `includes/seats_lock.php` + table `Sitzsperre` (5-minute hold) wired into `controllers/seats.php`; view class `.sitz-gesperrt`.
- Dynamic pricing: `includes/pricing_rules.php` + table `Preisregel`; admin page `admin_pricing_rules`.
- Loyalty: `includes/loyalty.php` + table `TreuePunkte` + `Benutzer.TreuePunkteGuthaben`; admin page `admin_loyalty`.
- QR e-ticket: `includes/qr_ticket.php` + `Reservierung.QrHash` (HMAC via `KINO_SECRET_KEY`, fail-closed).
- Webhook queue UI: `admin_webhooks` (worker `dev_and_test/tes_seed/webhook_cron.php` unchanged).
- Totals: **41 tables · 52 routes**; full status: `project/topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md`.

## 10. Rev. 80 — Admin/Membership/POS Refactor (added 22.12.2026)

- **Routes (+1 → 54):** public `gruppenkino` (guest, logged-in, POS — universal access);
  `admin_accounting_config` remains routable but its nav entry was merged into
  `admin_nextcloud` ("Externe Services", accordion sub-section "Externe Buchhaltung").
- **Auth:** `hat_aktive_mitgliedschaft()` / `requireCineClub()` (auth.php) — "Mein CineClub"
  is now gated on an ACTIVE membership (staff without membership → 403; nav hidden).
- **Mein Konto (`account`):** tabbed interface — Profil (+ Zahlungsmethoden via
  `Benutzer.Zahlungsinfo`), Buchungen & Reservierungen, CINEHAUS-Mitgliederprogramm
  (kunde only), Mitarbeiterrabatte + Zeiterfassung (staff only, Tag/Woche/Monat/Jahr).
- **POS:** collapsible film-select bar (`<details id="pos-filmselect-toggle">`, sessionStorage);
  `simulator_mode` values normalized `deaktiviert | dev | aktiviert` (write-error handling).
- **Accounting:** sort/group/JSON/DATEV exports; all sections collapsible.
- Status: `docs/reference/status_history/current_state.md` §Rev. 80; history:
  `docs/reference/status_history/development_history.md` §Rev. 80.

