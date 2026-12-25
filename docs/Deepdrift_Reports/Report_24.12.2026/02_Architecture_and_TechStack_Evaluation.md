# 02 — Architecture & Tech Stack Evaluation

> **Wave:** Deepdrift Audit · 2026-12-24 · Rev. 85 · T3 multi-service · English.
> Scope: architecture, boundaries, stack, data & security design. No code changes.

## 1. Architecture as built

| Layer | Implementation | Assessment |
|---|---|---|
| Frontend | Server-rendered PHP views + `ch-*` CSS design system + 15 vanilla ES-module JS files; no SPA, no bundler | coherent for T3 budget; FE↔BE contract is HTML + JSON endpoints |
| Backend | PHP 8.5 monolith: front controller (96-route enum), MVC trios, 93 includes, 38 CLIs | strong domain coverage; large single files (auth 731, api 683) |
| API surface | REST v1 (token, 29 labels), v2 (session+CSRF, 21+ routes), internal v1 (12 GET, service tokens) + OpenAPI specs | versioned contracts exist and are tested statically |
| Container split | 5 app-modes via `CINEHAUS_APP_MODE`; data gateway (`CINEHAUS_DATA_MODE`) | mode allowlists work; gateway still `direct` everywhere (S16 open) |
| Persistence | MariaDB 11.4, single guarded schema (89 tables), DML-only app user | idiomatic and safe; single-schema rule is the project's migration law |
| Integrations | LDAP, Nextcloud, Collabora, Stalwart, Authentik (sso), Dolibarr/Invoice Ninja (erp), MQTT, LM Studio AI | all flag-switchable (`integrations.json` → env → OFF), never-throw clients |
| Dev/Test tooling | Python 3.12 stdlib (sims, audits), customtkinter GUI (ContainerControl, 63 targets), bash runbooks | excellent Dev/Test ergonomics for zero deps |
| Prod topology | 5-container compose + db, human-run runbook, checksummed handover | correct AI-free boundary; first boot not runtime-tested by AI |

## 2. Strengths

- **Hard architectural rules that are actually enforced** (no framework/CDN, single schema,
  DML-only runtime user, guarded migrations, English-only identifiers, never-throw clients).
- **Versioned contracts with tri-level API** (public token, member session, internal service)
  and static tests pinning route↔permission↔OpenAPI consistency.
- **Clean Dev/Test ↔ Prod boundary** (`dev_and_test/` isolation, prod-guard in `demo.sh`,
  checksums + human runbook per AGENTS §2e).
- **Zero-dependency simulation tooling** (stdlib HTTP sims) — trivially portable.

## 3. Weaknesses & debt (evidence-based)

| Debt | Evidence | Consequence |
|---|---|---|
| FE↔BE boundary not fully separated | views do presentation + some inline logic; business rules partly in controllers | acceptable for budget; risk of logic duplication |
| Oversized files | `auth.php` 731, `api/index.php` 683, `views/admin_system.php` 853, `seed_synthetic.php` 801 | context-cost, review friction |
| Transitional container data path | `CINEHAUS_DATA_MODE=direct`; UI containers on `ch_core` with DB creds | prod hardening incomplete (S16) |
| Dual registries | `stack_registry.json` (55) vs `container_registry.json` (63) | ops telemetry divergence |
| Simulation depth | 33 identical generic counters (no domain behaviour, no scenarios, no persistence) | limited test value for the money (RAM/ports) |
| Doc drift | 17 md ≥350 ln, stale metrics, broken links | onboarding friction |
| Static analysis ceiling | phpstan level 5, code_audit baseline = 152 findings tolerated | latent type issues (runtime gates UNVERIFIED on this host) |
| Unpinned prod images | `mariadb:11`, `dolibarr:latest`, `dozzle:latest` | reproducibility risk (pin-waivers documented) |

## 4. Stack evaluation per layer — keep or adopt?

| Layer | Current | Alternatives considered | Verdict |
|---|---|---|---|
| Language/runtime | PHP 8.5 + Apache mod_php | PHP-FPM + nginx; PHP 8.4 LTS | **keep** (rule-bound); optional FPM tuning later |
| Framework | none (custom MVC) | Laravel/Symfony | **do not adopt** — violates no-dependency rule, migration cost ≫ benefit for T3 |
| Database | MariaDB 11.4 | PostgreSQL | **keep**; DB is healthy, single-schema discipline works |
| Frontend | server-rendered + vanilla JS | Vue/React SPA, HTMX | **keep**; optional progressive enhancement without deps |
| Contracts | hand-written OpenAPI + JSON fragments | schema-first codegen | **keep**; contract tests partly present — extend |
| Queue/async | DB queues (`MailOutbox`, `WebhookQueue`) + cron CLIs | Redis/RabbitMQ workers | **keep** for current volume; revisit only if queue latency SLOs fail |
| Sim mesh | 33 single-purpose containers | k8s/namespaces; consolidated processes | **consolidate to 6 `fcms-sim-*`** (report 03) |
| Analysis | phpstan L5 + code_audit + unittest static | phpstan L6+, PHPUnit | **adopt gradually**: L6 on `includes/`; PHPUnit only if allowed without Composer |
| Messaging bus | mosquitto (sim-bus) | — | **keep** Dev/Test only |
| Prod edge | operator TLS/proxy | Traefik/Caddy include | optional operator convenience; no mandate |

(Per AGENTS §2c: recommendations only — no spend, no new dependency without a separate human decision.)

## 5. Data architecture assessment

- **Single-tenant by design** (Rev. 57); tenancy-adjacent features (`Organization`,
  `ServiceIntegrationInstance`) are properly scoped.
- **One idempotent schema file** with `IF NOT EXISTS` + `information_schema` guards is the
  project's law — it works; trade-off is whitespace churn (3616 lines).
- **ID bands** in seeders (100–, 2000–, 50000–, 80000–, 90000–, 95000–) prevent collisions;
  `seed_manifest.json` documents them — good pattern.
- **No caching layer beyond `query_cache.php` + OPcache**; fine at this scale.

## 6. Security architecture summary

Positive: CSRF on forms + v2/DELETE, HMAC webhooks, service-token internal API, RBAC + union
engine, argon2id, lockout + rate limit, secrets-only-`.env`, gitignored live `config.php`,
GDPR delete CLI, security-header toggles, SSO single-session logout.
Open items (report 04): dev defaults in compose, S16 transitional state, `:latest` waivers,
LDAP TLS off in dev (intended, documented).

## 7. Verdict

**Architecture is fit for purpose at T3.** Do not re-platform. Highest-leverage actions:
(1) simulation consolidation (report 03), (2) registry unification + S16 gateway completion
(report 04), (3) static-analysis level bump + <350-line splits (report 04), (4) the
documentation sync performed in this audit.

