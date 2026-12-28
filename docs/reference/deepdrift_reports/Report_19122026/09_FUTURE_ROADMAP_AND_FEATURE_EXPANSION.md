# 09 — FUTURE ROADMAP & FEATURE EXPANSION

> **Roles:** *Future Roadmap & Feature Expansion Architect* + *Lead Project Manager & Product Strategist*
> **Date:** 2026-12-19 · **HEAD:** `65809c2`
> **Rule:** every feature below is gated by the P1/P2 stabilization phase in `05`. Prerequisites list the exact bug/security items that must be closed first.

---

## 1. Future-readiness verdict

| Dimension | Verdict | Why |
|---|---|---|
| Domain model | 🟢 Ready | normalized schema (39 tables after full import), fixed ID bands, idempotent seeds |
| Extension seams | 🟢 Good | `integration_enabled()` flag contract, provider registry (`ai_provider` JSON), JSON-in-`Konfiguration` module pattern (`verwaltung_bereiche`, `galerie_eintraege`, `rss_quellen`), `kino/contracts/` fixtures, webhook event bus |
| AI extensibility | 🟡 Partial | provider abstraction exists (`ai.php`, `llm_bridge.php`, `image_bridge.php`), but two parallel chat stacks and a brute-force RAG (A-1) |
| Frontend extensibility | 🟡 Partial | token-based design system, ES modules without bundler; no build step limits component reuse to PHP partials |
| Multi-tenancy | 🔴 Not ready | global `Konfiguration`, no tenant column (strategic, F-16) |
| Observability | 🔴 Not ready | no `/healthz`, no structured logs (F-08) |

**Bottom line:** the foundation is sound and extensible; the blockers are contract drift and absent verification — not architecture.

---

## 2. Feature proposals

### F-01 — Booking contract repair + browser E2E *(stabilization enabler, do first)*
- **Value:** restores the revenue path; unlocks every booking-related feature.
- **Integration:** `views/seats.php` field renames (B-01); new `dev_and_test/tests/e2e_booking_form.sh` + Playwright case in `dev_and_test/e2e/test_all_services_auth.py`.
- **Prerequisites:** none (P1-1).

### F-02 — Schema consolidation v2 + migration runner
- **Value:** reproducible fresh installs; ends the SQL-policy drift (D-03).
- **Integration:** merge `03_archive_migration.sql` + `09_castcrew_migration.sql` (+guarded ALTERs + seeds) into `kino/sql/cinehausdb.sql`; optionally `kino/cli/migrate.php` + `SchemaVersion` table; update `initdb/05_cinehausdb.sh:29`, prod compose `:70`, README/AGENT.
- **Prerequisites:** B-02 owner decision (P1-2).

### F-03 — Transactional number service (GoBD)
- **Value:** legally safe gapless invoices; removes the `MAX()+1` race.
- **Integration:** new table `NummernKreis (Praefix, Jahr, LetzteSeq)` + `SELECT … FOR UPDATE` allocation inside the booking transaction in `includes/numbers.php`; keep the public function signatures; backfill from existing `Reservierung`/`Rechnung`.
- **Prerequisites:** B-03 fix, B-04 fix, B-02 decision.

### F-04 — Real payment flows
- **Value:** live revenue readiness; honest payment status.
- **Integration:** PayPal create-order → `controllers/payment_return.php` (new enum route) approve redirect → capture; Stripe PaymentIntent + client confirmation (requires a CDN exception decision) or Checkout Session redirect; provider webhook endpoint updating `Zahlung`/`Rechnung` (HMAC verify); `payments.php` refund helper; admin refund button in `views/admin_reservations.php`.
- **Prerequisites:** B-07, B-08, S-03, owner compliance decision.

### F-05 — Streaming AI chat + intent deep-links
- **Value:** modern concierge UX; higher conversion from chat to booking.
- **Integration:** SSE variant of `controllers/chat_endpoint.php` (`"stream":true` in `ai.php:ki_post`), `assets/js/chat.js` EventSource renderer; extend the whitelist `aktion` object (`chat_endpoint.php:282-295`) with prefilled booking URLs resolved from today's `Auffuehrung` rows.
- **Prerequisites:** B-06, Q-9 (connect timeout), S-04 (chat IP limit).

### F-06 — RAG hardening + KB analytics
- **Value:** correct answers after KB edits; safe model changes.
- **Integration:** dimension guard in `includes/rag.php:38-56`; invalidate `cinehaus_rag_*` cache file in `rag_artikel_indexieren()`; store model+dim in `KiChunk.Modell` and filter mismatches in `rag_suche()`; admin "index health" widget in `admin_knowledge`.
- **Prerequisites:** B-12, A-1 (performance), F-07.

### F-07 — Unified AI gateway
- **Value:** one config/logging/error surface; fewer duplicated code paths (`ai.php` vs `llm_bridge.php`).
- **Integration:** fold the `LlmBridge` provider chain into `ai.php` behind `ki_provider_registry()` (or vice versa); per-purpose routing (chat/embed/image) exposed in `admin_ai`; keep `{ok,data,error}` envelope and `KiLog` writes.
- **Prerequisites:** Q-9, F-06, mock-mode tests.

### F-08 — Observability pack
- **Value:** operability; SLO/alerting readiness.
- **Integration:** `/healthz` API endpoint (DB ping + integration flags + provider health — no secrets) in `api/index.php`; structured JSON `error_log` wrapper in `includes/security.php` or a new helper; admin status tile reusing `docker_client.php`; `kino/cli/metrics.php` daily aggregates.
- **Prerequisites:** DV-12, P2-1.

### F-09 — Performance layer
- **Value:** scale on the same host; lower CLS; fewer worker stalls.
- **Integration:** OPcache ini in `Dockerfile`; `CURLOPT_CONNECTTIMEOUT` everywhere (`ai.php:207-214`); ETag/Last-Modified for public program/news pages; WebP sidecar automation in `kino/cli/optimize_images.php` + `<picture>` in poster cards (`04` §4.2); move membership expiry to `cli/prune.php` cron (A-3).
- **Prerequisites:** Q-9, B-17, UI-5.

### F-10 — POS expansion + QR check-in
- **Value:** on-site revenue and faster entry.
- **Integration:** `kasse_provider` (sumup/zettle) adapter behind `payments.php`; QR code on PDFs (pure-PHP generator in `includes/pdf.php`); check-in scan route gated by existing `bookings.checkin` permission; `admin_pos` standalone window already exists (`index.php:241`).
- **Prerequisites:** F-03, B-13, owner provider decision.

### F-11 — Membership lifecycle automation
- **Value:** recurring revenue, lower churn, no manual follow-up.
- **Integration:** renewal/dunning queue modeled on `MailOutbox` (`MitgliedAbo` status cron in `kino/cli/`), retry via F-04, member analytics tile in `admin_statistics`.
- **Prerequisites:** B-17, F-04.

### F-12 — Stalwart completion + newsletter
- **Value:** staff mail + opt-in marketing channel.
- **Integration:** fix prod volumes (B-19), define the `integration_enabled('mail')` contract (G-3), SMTP transport from `MailOutbox` to Stalwart, opt-in newsletter honoring `consent.js` marketing category.
- **Prerequisites:** S-06, B-19, owner decision (G-3).

### F-13 — TMDB metadata sync
- **Value:** richer catalog with less manual data entry.
- **Integration:** cron using existing `includes/tmdb_client.php` + `kino/tools/fetch_posters.php` with rate-limit/cache/fallback; `tmdb_id` column on `Film` (guarded ALTER); admin button in `admin_films`.
- **Prerequisites:** F-02, `TMDB_API_KEY` in env.

### F-14 — Typed module registry / plugin seam
- **Value:** extensibility without schema churn; future modules (offers, loyalty, events) plug in.
- **Integration:** formalize the JSON-in-`Konfiguration` pattern into `kino/contracts/module_*.json` validated on save (pattern: `kino/contracts/module_envelope.json`); internal event bus extending `webhook_ereignis()`; management areas remain list-driven (`verwaltung_bereiche`).
- **Prerequisites:** A-5, F-02, F-08.

### F-15 — Accessibility pass + theme switcher
- **Value:** compliance and polish; public light/dark toggle.
- **Integration:** seat-button ARIA (`04` §4.3), contrast pass on `--ch-color-muted`, focus trap in chat panel (`04` §4.4), public theme toggle (the `data-theme="light"` token set already exists, `tokens.css:99-119`) persisted via the existing i18n-style cookie pattern.
- **Prerequisites:** UI-6, UI-8, P2-8.

### F-16 — SaaS / multi-tenant outlook *(strategic, later)*
- **Value:** product evolution per `docs/reference/status_history/future_saas_cinema_website.md`.
- **Integration:** tenant scoping of `Konfiguration`/`Saal`/`Film`, per-tenant secrets, subdomain routing in `index.php`; requires F-02/F-03/F-08 first.
- **Prerequisites:** P1+P2 complete, all earlier features stable.

---

## 3. Dependency & sequencing

```
P1 stabilization ──► F-01 ─┬─► F-03 ──► F-04 ──► F-10 / F-11
        │                  ├─► F-02 ──► F-13 / F-14
        │                  ├─► F-06 ──► F-07 ──► F-05
        │                  └─► F-08 ──► F-09
        └──────────────► F-15 ──► (F-16 last)
```

| Horizon | Features | Effort tier |
|---|---|---|
| Horizon 1 (after P1) | F-01 (done in P1-1), F-03, F-04 | S / M / L |
| Horizon 2 (after P2) | F-02, F-06, F-07, F-08, F-09, F-15 | M / M / M / S / M / S |
| Horizon 3 | F-05, F-10, F-11, F-12, F-13, F-14 | M / L / M / M / S / L |
| Horizon 4 (strategic) | F-16 | XL |

---

## 4. Effort tiers & FinOps routing

| Tier | Rule |
|---|---|
| **S** (≤1 day agent work) | Low/Mid models only (`deepseek-v4.1-flash-1214`, `qwen3.6-plus` plan); no escalation |
| **M** (2–5 days) | Low/Mid; plan with Qwen 3.6 Plus; escalation only with owner approval |
| **L / XL** | explicit owner approval + budget checkpoint in `docs/reference/finops/ledger.md` before start (C-5) |

No feature may introduce frameworks, Composer, npm or CDNs (AGENT §6/§10); no new SQL file without resolving B-02; every feature adds at least one static test and one host-gate command.

---

## 5. Open owner decisions (blocking one or more items)

| Decision | Blocks | Recommendation |
|---|---|---|
| Schema policy: merge migrations into `cinehausdb.sql` vs. formal migration runner | B-02, D-01/D-03, F-02, F-13 | merge (option a) — keeps the ONE-SQL rule and fresh-install parity |
| `test_credentials.md` policy: gitignore (current) vs. commit fictional-only | D-04 | keep gitignored; state so in README/AGENT |
| Live payment compliance (PayPal/Stripe approve/capture, Stripe.js CDN exception) | B-08, F-04 | keep simulation until F-04 is approved |
| External SMTP / Stalwart flag contract (`integration_enabled('mail')`) | G-3, F-12 | loopback-only dev, opt-in flag contract |
| `Open_New_Topics.md` `[PROCESSED]` wording | D-17 | mark processed with link to catalog work |
| GitHub scaffolding (`CONTRIBUTING.md`, `SECURITY.md`), English commit hygiene | G-4, H-6/H-7 | add templates, enforce conventional commits |
| Host-gate window | DV-1, P2-3 | run the `05` §4 runbook once per phase |

