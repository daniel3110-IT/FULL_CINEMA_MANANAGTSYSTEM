# Integration Architecture

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Senior Principal System Architect

## Executive Summary
All external touchpoints are optional and resolved through `integration_enabled($name)`
(`app/includes/integrations.php`): flag file `integrations.json` → env
`CINEHAUS_INTEGRATION_<NAME>` → default **OFF**. Clients return a standard shape when off:
`['ok'=>false,'data'=>null,'error'=>"Integration 'x' is switched off."]` — and make **no**
network call.

## 1. Flag Resolution

```mermaid
flowchart LR
    A[integrations.json flags] -->|key present| R[enabled?]
    B["ENV CINEHAUS_INTEGRATION_NAME"] -->|no key| R
    R -->|nothing| OFF[default OFF]
```

| Flag | Consumer | Notes |
|---|---|---|
| `ldap` | `LdapClient`, login flow | OpenLDAP identity |
| `nextcloud` | NC client / `admin_nextcloud` | groupware links |
| `payment_sim` / `mail_sim` | simulators (8181–8184) | Rev. 24 mocks |
| `llm` | `LlmBridge` (LM Studio→Ollama→cloud) | Admin-panel config first |
| **`pos_sim`** | `pos_payment_client.php` gateway | **Rev. 61** + `POS_SIM_BASE_URL` |
| `office`, `talk` | Collabora, coturn | dev profiles |

## 2. External SaaS Links (Rev. 60B)
- Registry table `ExternerLink` (Name, UrlVorlage with `${VAR}` placeholders, `LdapGruppe`,
  Sortierung, Aktiv); admin CRUD `admin_external_links` (`links.manage`), management page
  `admin_saas_links` (`links.use`).
- Resolution: `includes/external_links.php` → `externer_link_url()` (env placeholders),
  `meine_ldap_gruppen()` (RBAC role keys = LDAP group names), `externe_links_fuer_mich()`.
- Missing env var → link card disabled (never emits unresolved `${…}`).
- Env: `NEXTCLOUD_URL`, `EXT_BOOKING_URL` in `.env.example`.

## 3. POS Payment Simulator (Rev. 61)
- `PosPaymentClient` + `pos_zahlung_gateway()` — HTTP/JSON to `cinehaus-pos-simulator`
  (`http://127.0.0.1:9090`, profile `sim`) when `pos_sim` ON + `POS_SIM_BASE_URL` set.
- Contract: `/health`, `/api/v1/payments/card/authorize`, `/api/v1/payments/cash/settle`,
  `/api/v1/simulator/{config,transactions,reset}` — idempotency 5 min; presets
  `auto|approved|declined|timeout|insufficient_funds|random_realistic`.
- Failure handling: `terminal_offline` → fallback to local file simulator
  (`includes/pos_payment.php` + `dev_and_test/simulations/pos_terminal_state.json`).
- Details: [`external analysis contract`](../09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/06_POS_SIMULATOR_CONTRACT.md).

## 4. Webhooks & REST API
- Outgoing webhooks: `webhook_zustellen()` + queue `WebhookQueue`, worker `app/cli/webhook_cron.php`,
  admin UI `admin_webhooks`; HMAC signature via `KINO_WEBHOOK_SECRET`.
- REST v1 (`app/api/index.php`): `X-API-Token` header only (query `?token=` → 401
  `query_token_deprecated`), 300 req/min, lockout 10/15 min.
- See [webhooks & events](../04_Backend_and_API/04_webhooks_and_events.md).

## 5. Edge Cases
- Flag writes via Control Center happen before `compose up` (`integrations.json` mounted ro).
- Integration OFF must never block booking: gateway fallback covers simulator absence.

## Cross-References
- [API design guidelines](../04_Backend_and_API/01_api_design_guidelines.md)
- [Infrastructure](../08_DevOps_Security_and_Deployment/01_infrastructure_and_containers.md)
- [Slice blueprint 02b](../02_Architecture_and_SystemDesign/slice_blueprints/02b_pos_payment_simulator_container.md)

## Rev. 84 additions (2026-12-24)

- **Nextcloud Talk (optional, flag `talk`, default OFF)** — `app/includes/talk_client.php`
  (`talk_raeume` / `talk_raum_link` / `talk_status`) wraps the OCS Spreed API
  (`/apps/spreed/api/v4/room`) via `NextcloudClient::ocs()`, never throws
  (`{ok,data,error}`), guarded by `integration_guard('talk')`. The management page
  `admin_talk` renders a fallback panel when Talk is off/unreachable — core cinema/POS
  is never affected (decoupling blueprint).
- **Management AI chat (in-app, RBAC-scoped)** — `admin_ai_chat` + JSON endpoints
  `chat_mgmt_send` / `chat_mgmt_status` (`controllers/chat_mgmt_endpoint.php`,
  management-only via role `mgmt`/`ai.manage`, CSRF, audit `mgmt_ai_frage`). Context
  builders (`includes/mgmt_ai.php`) are permission-gated per section (employees.manage →
  shift coverage, accounting.view/export → cost centers). Widget hidden when `llm` flag
  is OFF or `ki_aktiv()` is off; loaded only on its own page (`mgmt_chat.js`).
- **AI routing (D5)** — LM Studio endpoint per `PROJECT_PROFILE.yaml` via the existing
  `llm_bridge` chain; cloud fallback OFF unless separately approved (AGENTS.md §2c).
