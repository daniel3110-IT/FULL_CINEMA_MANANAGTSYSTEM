# future_saas_cinema_website.md — Research & Roadmap: CINEHAUS as a SaaS cinema website system

> Phase "Extension" item 8, December 2026. Question: **Which features are missing for CINEHAUS
> to be marketable as a SaaS ("Software as a Service") for multiple cinemas/venue operators?**
> Research: live web research partially limited (vendor pages partly blocked);
> substantiated sources: Veezi (Vista Group) feature set retrieved 12/2026, IMAX characteristics (Wikipedia);
> further market data from industry knowledge — validate before investment decisions.

## 1. Market references (researched)

### 1.1 Veezi (Vista Group) — feature benchmark (retrieved 12/2026)
Cloud-based cinema software for independent cinemas with: **Point of Sale (cash desk), Kiosk,
UsherPoint app (admission), digital signage, time & attendance (staff), loyalty,
vouchers & gift cards, inventory (storage), cinema management, film programming, reporting,
Movie Mailer (email marketing), V-Tix internet ticketing/web shop**, 24/7 support,
free-trial model. → This is the feature horizon of a complete cinema operations system;
CINEHAUS already covers web shop + vouchers + inventory + program + basic reporting today.

### 1.2 Further providers (industry knowledge, not retrievable live)
ShowBox-/Tekmat-/utec-Cinema equivalents additionally offer: multi-screen/multi-site, POS
integrations (POS/TSE export), seating dynamics (prices by time/day), membership/subscriptions,
app feeds, dynamic pricing rules, report builders, multi-tenant/chain capability.

### 1.3 IMAX/format characteristics (substantiated for A3 planning)
IMAX halls: very large screen (~1.43:1), steep row ordering, laser projection,
2D and 3D screenings; relevant for the format flag `2D|3D` per screening (implemented in A3).

## 2. Target picture: "CINEHAUS SaaS" in 3 expansion stages

| Stage | Goal | Core |
|---|---|---|
| **S1 — Multi-venue (realistic today)** | One operator, multiple venues/locations | Tenant column `ID_Mandant` in all domain tables; venue switch in admin; shared design, own content/seeds per tenant |
| **S2 — Self-service tenants** | Third-party cinemas register themselves | Onboarding wizard (venue data, halls, program template), domain mapping (subdomain/custom domain), central config/update management, dashboard per tenant |
| **S3 — Platform** | Payment model + ecosystem | Billing (monthly subscription per number of halls), Stripe/PayPal, TMDB key per tenant, AI configuration per tenant, marketplace for designs/modules |

> **Implementation guideline (client order):** All SaaS implementations follow the
> icon rules (only existing/code-generated icons via `dev_and_test/tools_dev/code_audit.py`
> checked generators / `app/tools/icon_generator.php`) and
> test data rules (fakenamegenerator.com / impressum-generator.de for test instances only)
> from `improvement_architecture_security.md` chapter 9. Per-tenant branding tokens (S1)
> do **not** replace the static assets with third-party graphics.

## 2a. CINEHAUS Lite — MVP module subset (Rev. 46, M-1)

Minimal deployable footprint for new tenants / demo instances (documented in
`dev_and_test/tools_dev/stack_registry.json` → top-level `lite` block):

| Tier | Modules / routes |
|---|---|
| **Core (always on)** | `home`, `program`, `film`, `screening`, `seats`, `reservation`, `reservation_ticket`, `register`/`login`/`logout`/`account`, `imprint`, `privacy`, `news`, `admin_films` (read/edit), `admin_schedule`, `admin_reservations`, `admin_panel`, `admin_system` |
| **Optional (tenant flags)** | `snacks`, `combo` (Kombi-Builder), `vouchers`, `specials`, `deals`, `reviews`/`write_review` (M4 ratings), `archive` (classics/franchises), `members` (Mitgliedschaft), `ai_chat` (Kinobot/RAG), `admin_ai`, `admin_knowledge`, `admin_api`, `admin_statistics`, `admin_employees`, `admin_nextcloud`, `admin_containers` |
| **Integrations (already flag-gated, default OFF)** | `ldap`, `nextcloud`, `payment_sim`, `mail_sim`, `llm` (see `integration_enabled()`; Rev. 49: `mailcow` entfernt) |

Proposed tenant switch (future implementation): `CINEHAUS_INTEGRATION_LITE=1`
hides all optional navigation entries and returns 404 for optional routes; the
core flows keep working exactly as today (same pattern as the integration flags:
json → env → default FULL).

## 3. Gap analysis CINEHAUS → SaaS (as-is/target)

| Area | Today (Rev. 11) | Missing for SaaS | Effort |
|---|---|---|---|
| Multi-tenancy | Single-tenant (one DB `cinodamenDB`) | `ID_Mandant` in all tables + compound FKs + row scope in every query (or DB per tenant) | **XL** |
| Onboarding | manual seeds (`seed_mgmt`, `cinehausdb.sql`) | Wizard + template venue (9-hall template from A3) + domain setup | L |
| Theme/branding | one design (`ch-*`, CINEHAUS logo) | Logo/color tokens per tenant (tokens.css generated at runtime), color-name halls (A3) as template | M |
| Language | DE only (A5) | i18n + tenant languages (A5 is a prerequisite) | L |
| AI/RAG | one knowledge base | Per-tenant WikiArticles/chunks; embedding model per tenant; cost/rate budget | M |
| Payment | voucher/combo logic without real money | **Real-money gateway** (Stripe/PayPal/MOLLIE) + cancellation/refund + accounting export | **XL** |
| POS/cash desk | web booking | POS integration/webhook reception (basis exists), TSE/cash-book compliance (DE: KassenSichV) | XL (observe the law) |
| Reporting | revenue via API | Report builder (utilization, revenue per hall/day, combo conversion), PDF/CSV | M |
| Marketing | Movie Mailer missing | Newsletter/mail templates per tenant (GDPR: double opt-in) | M |
| Operations | Docker single | Migration runner (`cli/migrate.php`), version management, backup/restore **per tenant** (N1 tightened) | L |
| Security | good (Rev. 11) | Test tenant isolation (cross-tenant access), API token per tenant | M |
| Legal | imprint/GDPR pages | DPA contract, TOM documentation, AI processing (tenant's key!), liability | M (docs) |

## 4. Architecture recommendation (MVP-close, incremental)

1. **Don't** go multi-tenant "big bang" immediately. Recommended: **shared DB with `ID_Mandant`**
   (compound keys, helper `mandant_id()` from session/subdomain) — schema is idempotent and
   versioned, migration as `cli/migrate.php` with dry run.
2. **Central configuration** from `Konfiguration` → `Mandant.Konfiguration`; secrets stay
   global via env, never per row.
3. **Design tokens at runtime:** generate `tokens.css` as a PHP endpoint from tenant settings —
   keeps the bundler-free approach.
4. **REST API v1 + webhooks** are already the foundation for integrations/ecosystem
   (finish I1–I3 from the improvement doc first).
5. **Tests:** smoke tests for tenant switching; `seed_test_data.php` per tenant.

## 5. Prioritized SaaS roadmap

| Wave | Content |
|---|---|
| SaaS-0 (preparation) | Finish improvement P1/P2 (secrets, headers, backups, API contracts); **new (Rev. 11.1):** live migration test of the 9-hall schema (color names/IMAX/lounge) + `generate_halls.php` + `smoke.sh`; prepare consent banner texts for multilingualism/tenants |
| SaaS-1 | Tenant columns + row scope + `cli/migrate.php`; onboarding wizard (**template venue = A3 hall template: 9 color-name halls incl. IMAX + 2 lounge**); branding tokens; **knowledge base sync (`knowledge_pages_sync.php`) per tenant run** |
| SaaS-2 | Payment gateway (MOLLIE/Stripe), cancellation flow, accounting export; report builder; **consent per tenant (own privacy texts)**; owner/imprint fields per tenant (model A1) |
| SaaS-3 | Self-service registration + billing; AI/RAG per tenant (AI default on → onboarding default, cost/rate budget per tenant); marketplace options |

## 6. Recommendation (architect's view)

CINEHAUS is functionally already **considerably further than a pure cinema website generator**
(RAG chat, REST API, webhooks, vouchers, combo builder). The biggest lever toward SaaS capability
is not a new feature but **multi-tenancy + payment + onboarding** — in this
order. Before every SaaS stage applies: the P1 security points from the improvement doc
(secrets rotation, security headers, backups) are a basic prerequisite to be able to
be liable as a platform with third-party data.

## 7. Reconciliation after Rev. 11.1 (implementation pass, December 2026)

The implementation pass (see `current_state.md` chapter 3a and `requirement_client.md`
"Implementation status") delivered several building blocks that are incorporated
directly into the SaaS roadmap:

| Newly implemented (Rev. 11.1) | Significance for SaaS | SaaS wave |
|---|---|---|
| **A3 hall rebuild as schema/seeds** (9 color-name halls, IMAX type, 2 lounge halls, seat class "Lounge") | ready **"template venue"** for the onboarding wizard: geometries/couple-seat rules are deterministic and replicable per tenant | SaaS-1 |
| **AI default on** (`ki_aktiv='1'`) | new tenants start with an active chat widget; **note:** per-tenant AI configuration (endpoint/embedding model) + cost/rate budget needed, otherwise 400 errors like in `current_state.md` chapter 2 | SaaS-1/SaaS-3 |
| **Consent banner** (`consent.js`, 4 categories) | becomes a **tenant feature**: own privacy texts/branding per tenant, consent evaluable server-side (A4 dual mode) | SaaS-2 |
| **Knowledge sync CLI** (`knowledge_pages_sync.php`) | executable per tenant run (tenant's legal pages into its knowledge base); ID ranges 101+ are tenant-scalable | SaaS-1 |
| **A1 owner model** (imprint takes owner from central source) | model for **owner/imprint fields per tenant** (legally independent, not from test generators) | SaaS-2 |
| **A7 archive/delete with reference check** | standard domain feature, reusable without SaaS effort | – (done) |

**Adjustments/risks from the reconciliation:**
1. **Hall renaming breaks external assumptions:** API consumers/webhook receivers
   expecting "Großer Saal 1/2" must switch to color names → **API versioning
   (v1 stays, v2 with new names)** or mapping table in `api/index.php` (I1/I2).
2. **Migration test before SaaS-0 completion:** `cinehausdb.sql` is idempotent, but the seat rebuild
   logic (80/30/25) is new — live test on a copy of the production DB + `smoke.sh` is
   a mandatory part of SaaS-0.
3. **Lounge halls (type `lounge`) are still freely bookable** — the event lock (app logic) must
   be built before the first productive tenant with lounge halls (A3 follow-up work 1).
4. **Test data policy also applies to SaaS demos:** demo tenants use
   fakenamegenerator.com data (marked), never real imprint data.