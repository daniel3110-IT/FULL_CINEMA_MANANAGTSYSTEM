# improvement_architecture_security.md — Structure, security & navigation optimization

> Phase 3 of the takeover review, December 2026. Assessment framework: MVP focus,
> interfaces, security, infrastructure, navigation clarity.
> Priorities: P1 = immediately, P2 = next iteration, P3 = expansion stage (SaaS-preparing).

## 1. Structure & architecture (MVP assessment)

**Strengths (keep):** front controller with enum whitelist routing (fail-safe, 404),
clear layer separation (`includes/` / `pages/` / `api/` / `cli/` / `tools/`),
server-side price calculation ("never trust the client"), idempotent SQL seeds.

**Improvements:**

| # | P | Finding | Recommendation |
|---|---|---|---|
| S1 | P2 | No autoloader/Composer; `includes/` grows (10 files, require chains in pages) | `composer.json` with autoloader OR central `bootstrap.php` that loads all includes deterministically |
| S2 | P2 | Configuration scattered: `config.php` (DB), table `Konfiguration` (domain/AI values), env (secrets) | document configuration matrix + `cli/config_check.php` validating all keys |
| S3 | P2 | `pages/` without folder contract; admin and public pages mixed | separate `pages/admin/` + `pages/public/` (adjust routing path) |
| S4 | P3 | No quality gate | extend `dev_and_test/tests/smoke.sh` with `php -l` (all files) + PHPStan (level 5); CI optional |
| S5 | P3 | MVP scope large (14 phases) | define "CINEHAUS Lite" as MVP subset for new tenants (see SaaS doc) |

## 2. Interfaces (API & internal contracts)

| # | P | Finding | Recommendation |
|---|---|---|---|
| I1 | P2 | REST API v1 without OpenAPI description | maintain `api/openapi.yaml` (health, filme, vorstellungen, reservierungen, umsatz, lager, benutzer) |
| I2 | P2 | API error formats not unified | enforce `{error:{code,message}}` globally (also in `chat_endpoint.php`) |
| I3 | P3 | Webhooks only event `reservierung_geaendert` | add events `film_geaendert`, `reservierung_storniert`; retry queue with backoff |
| I4 | P3 | AI error handling inconsistent | `ki_chat()` should also only throw `RuntimeException` with admin-reportable message (Rev. 11 implemented this for `ki_embedding()` — follow for chat too) |

## 3. Security

| # | P | Finding | Recommendation |
|---|---|---|---|
| C1 | **P1** | ~~`config.php` contains plaintext fallback password~~ **Rev. 19 done:** `config.php` has no fallback anymore; secrets exclusively via `.env` (gitignored, template `.env.example`) or env variables; `test_credentials.md` collects all values in one place | Production: rotate `.env`/env values, password manager instead of project folder |
| C2 | P1 | No security headers enforced | Apache vhost/Docker: `Strict-Transport-Security`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, minimal `Content-Security-Policy` (self + assets), `Referrer-Policy` |
| C3 | P2 | `session.cookie_secure` follows `$_SERVER['HTTPS']` — behind reverse proxy possibly wrong detection | evaluate `X-Forwarded-Proto` or env switch `KINO_SECURE_COOKIES=1` |
| C4 | P2 | Role check per page file — easy to forget on new pages | central route table in `index.php`: role mapping per page (single source of truth) |
| C5 | P2 | API token without lockout on brute force | counting in `ApiZugriff` + temporarily blocking foreign IPs after N failed attempts |
| C6 | P3 | Uploads: posters currently only via generator | with real posters (requirement A4): MIME whitelist, size limit, Imagick resize |
| C7 | P3 | GDPR: chat history + contact requests stored | disclosure/deletion procedure (`cli/` or admin); define retention for `KiLog`/`ApiZugriff` |

## 4. Infrastructure & operation

| # | P | Finding | Recommendation |
|---|---|---|---|
| N1 | **P1** | No backup concept for MariaDB volume `cinehaus-db` | `cli/backup.php` (dump + rotation, cron) or volume snapshots; document restore test |
| N2 | P2 | No monitoring | API `health` as uptime probe; alert on error rate in `KiLog`/`ApiZugriff` |
| N3 | P2 | Compose without healthchecks/resource limits | `healthcheck:` for web/db, `mem_limit`, log rotation |
| N4 | P3 | PHP version inconsistency (development 8.5, "target 8.6" comments) | pin version in README/Docker, test matrix |

## 5. Navigation & surface consolidation

**Current state:** main nav 6 entries + info dropdown (3) + login status bar (every page) + admin nav with **11 flat entries**; chat dock on all pages.

| # | P | Recommendation |
|---|---|---|
| V1 | P1 | **Group admin nav:** "Programming" (films, cinema program), "Sales" (reservations, specials & deals, vouchers), "Catalog" (snacks), "House" (users, guest book), "System" (AI, knowledge, API & sync) — as dropdown or 5 collection pages with tiles |
| V2 | P2 | **Consolidate public nav:** specials + deals + vouchers + snacks under top menu "Offers" (4 → 1 cluster); hall plan/reviews/imprint stay in the info dropdown |
| V3 | P2 | Integrate login status bar into the header (right: account chip) instead of a separate bar — calmer surface |
| V4 | P3 | Adopt hall naming concept (requirement A3, color-based) consistently in navigation/hall plan (color dot before name) |

## 6. Knowledge base & chat searchability (RAG expansion, client order) — ✓ implemented (Rev. 11.1: `cli/knowledge_pages_sync.php`)

**Goal:** the Kinobot should not only find the four seed articles (opening hours & contact,
tickets & reservation, house rules, snacks/drinks/vouchers) but make **all
internal pages** searchable — in particular **privacy, imprint,
accessibility and reviews** (as well as specials/deals/hall plan info).

**Implementation (proposal):**
- New CLI `dev_and_test/tes_seed/knowledge_pages_sync.php`: reads the static pages
  (`pages/privacy.php`, `pages/imprint.php`, `pages/accessibility.php`) in
  text mode (remove tags, preserve paragraphs) and writes them as WikiArtikel in
  their own ID range (e.g. 101+, category "Legal"/"House") — idempotent, with
  content hash against unnecessary re-indexing.
- **Reviews** (dynamic DB content): as own seed article "Reviews &
  guest book" (description + moderated excerpt) instead of raw data import.
- "Administration → Knowledge": note/button "Reconcile static pages" (calls the CLI);
  after changes to legal pages → force re-indexing (index status column).
- Embedding prerequisite remains (ki_embedding_modell set, cf. Rev.-11 fix; since Rev. 48
  there is no fallback to the chat model anymore).

**Acceptance criteria:**
- [ ] Questions like "What is your privacy policy?" / "What applies in the house rules?" /
      "Are you accessible?" deliver answers **with source chip** of the respective page
- [ ] `wissen_seiten_sync` is runnable multiple times; changes to legal pages are detected
- [ ] Reviews are searchable as a topical article (no raw junk data in the RAG)

## 7. Chat functions: combo recommendation, booking flow, further services (client order)

**Minimum goal:** the chat can (a) **assemble combo packages as a recommendation**
(tickets + snacks/drinks from the catalog, prices server-side) and (b) on request
**initiate bookings** — as well as offer further services.

**Implementation (proposal, Rev. 12):**
- **Structured intents instead of free-text-only:** `chat_send` can deliver an
  `aktion` object next to `antwort`, e.g. `{typ:'kombi_vorschlag', film:<ID>, positionen:[...]}` or
  `{typ:'reservierung_start', vorstellung:<ID>, plaetze:[...]}`. The widget (`chat.js`)
  renders cards/chips from it with links to the real pages
  (`index.php?seite=reservation&film=…&vorstellung=…`).
- **Combo engine:** uses the existing combo logic (`includes/snacks.php`, specials) —
  suggestions e.g. "2 tickets + 1 popcorn + 2 drinks = X € (server-calculated)".
- **Booking only as handover:** the chat does NOT create a reservation autonomously; it
  leads to the reservation page with pre-selection. Final booking happens only in the existing,
  confirmed flow (CSRF, transaction, voucher logic). Handover "Talk to a human"
  remains available.
- **Further services (backlog, sorted):** screening search ("What is on today at 8 pm?"),
  voucher balance check (logged-in users), list/cancel own reservations
  (identity-checked), hall/seat recommendations (color halls A3, lounge events), answer in
  user language (A5/i18n).

**Security rules:** rate limit (existing 20/10 min) stays; intent actions only with
valid session/CSRF; no payment or cancellation actions in the chat (until SaaS payment wave);
prompt injection protection: RAG context stays "verified facts", intents only from whitelisted
fields.

## 8. Cookie/consent banner & data collection (client order, P1 before A4) — ✓ basis implemented (Rev. 11.1: `consent.js`/`consent.css` + privacy supplement; YouTube dual mode follows with A4)

**Current state:** no banner; chat stores `ChatNachricht`/`KontaktAnfrage`; future YouTube trailers
(A4) would transfer data to Google without consent.

**Requirements:**
- **Minimal banner** (level 1): categories "Necessary / Functional / Statistics / Marketing"
  with Accept / Reject (**equal buttons!**) / Details; storing the choice in the
  cookie (`ch_consent`, 6–12 months) + optionally at the user account
- **YouTube dual mode:** before consent only link preview (no player, no Google cookies);
  after consent embedded player (A4 trailer DE/EN)
- **Chat transparency:** widget notice links that conversations are stored
  (retention, cf. C7); the contact form is already documented
- **Legal linking:** banner links to privacy + imprint (A1: owner data
  Max Mustermann)
- **SaaS note:** with multi-tenancy (SaaS doc) consent per tenant (own
  privacy texts/branding)

**Acceptance criteria:**
- [ ] Banner appears on first visit; choice is persisted and can be revoked
- [ ] Without "Statistics/Marketing" consent no external content/embeds
- [ ] Privacy page describes banner, chat storage and trailer dual mode

## 9. Icon & test data policy for all implementations (client order)

**Applies to all implementations** from `improvement_architecture_security.md`,
`future_saas_cinema_website.md` and `requirement_client.md`:

1. **Icons:** for new features (combo cards in chat, consent banner, archive buttons,
   language chip, hall color chips, admin dashboard tiles …) **existing icons from
   the sprite** (`assets/img/icons/sprite.svg`, `icon()` helper) are used or **new icons
   code-generated in the same style** (`tools/icon_generator.php` + extend `icons.json`,
   regenerate sprite). **No** external icon CDNs/libraries, no foreign graphics.
2. **Test data:** for realistic-fictional test/dev data (names, addresses, test imprints)
   generator services may be used, e.g.
   **https://www.fakenamegenerator.com/** (names/address data) and
   **https://impressum-generator.de/** (lorem text for test imprints). Rules:
   - Only in **test/dev instances** (seed ranges, e.g. `seed_test_data.php`), never productive
   - The productive imprint comes from A1 (Max Mustermann, real details) — **not** from
     the generator
   - Generated content is marked as test data and removable before production
3. **Asset license:** code-generated assets remain own/original (existing
   license concept of the README kept).

## 10. Prioritized roadmap (summary, updated)

1. **P1:** C1 rotate secrets, C2 security headers, N1 backups, V1 group admin nav,
   chapter 6 (pages into knowledge base) and chapter 8 (consent banner) **before** A4 posters/trailers
2. **P2:** S1/S2/S3 structure, I1/I2 API contracts, C3/C4/C5, N2/N3, V2/V3,
   chapter 7 (chat combo recommendation + booking handover)
3. **P3:** S4/S5, I3/I4, C6/C7, N4, V4, chapter 7 backlog (further chat services) — as well as the
   client requirement roadmap (`requirement_client.md`) and the SaaS roadmap
   (`future_saas_cinema_website.md`)

## 11. Implementation audit Rev. 11.3 (code comparison of all chapters)

> Check: is every point of this doc (and the sibling docs) already in the code?
> State after the Rev. 11.3 pass (corporate design + audit fixes).
> Legend: ✓ implemented · ◐ partially · ○ open (backlog).

| Point | Status | Evidence/follow-up |
|---|---|---|
| S1 Autoloader/Bootstrap | ○ | Composer/bootstrap decision pending (P2) |
| S2 Configuration matrix + check | ✓ | **new:** `cli/config_check.php` (mandatory keys, env refs, AI, hall capacities; exit code) |
| S3 `pages/admin` + `pages/public` | ○ | folder separation open (adjust routing) |
| S4 Quality gate (`php -l`, PHPStan) | ○ | `smoke.sh` extension open |
| S5 MVP subset "CINEHAUS Lite" | ○ | documented in SaaS doc, implementation open |
| I1 OpenAPI spec | ✓ | **new:** `api/openapi.yaml` (endpoints, token schemes, error codes) |
| I2 unified error format | ◐ | API `api_fehler()` exists; chat uses `{fehler}` — unification open |
| I3 further webhook events + retry | ○ | |
| I4 `ki_chat()` error hardening | ○ | only `ki_embedding()` after Rev. 11 |
| C1 Secrets rotation/fallbacks | ◐ | docs+`test_credentials.md` notes; `config.php` fallback remains until rotation (production step) |
| C2 Security headers | ✓ | **new:** `docker/apache-vhost.conf` (nosniff, DENY, Referrer-Policy, Permissions-Policy, CSP; HSTS prepared for HTTPS) |
| C3 Proxy/secure cookie | ○ | `KINO_SECURE_COOKIES` switch open |
| C4 central role mapping table | ○ | |
| C5 API brute-force lockout | ○ | |
| C6 Upload whitelist | ◐ | A4 uses external TMDB URLs (no uploads); whitelist for manual upload open |
| C7 GDPR disclosure/deletion | ✓ | **new:** `cli/gdpr_delete.php` (delete/`--anonymisiert`, transaction, reservation anonymization) |
| N1 Backups | ✓ | **new:** `cli/backup.php` (SQL dump, rotation `--behalten=N`, `.htaccess` protection) + cron note |
| N2 Monitoring/uptime | ◐ | API `health` exists; outer probe/alert open |
| N3 Compose hardening | ✓ | **new:** `docker-compose.yml` (healthchecks web+db, `depends_on: service_healthy`, 512M limit, log rotation, TMDB env comment) |
| N4 Version pinning | ○ | |
| V1 Admin nav grouping | ✓ | **new (Rev. 11.3):** `header.php` — 5 groups (programming/sales/catalog/house/system) as `<details>` |
| V2 Offers cluster | ✓ | **new (Rev. 11.3):** `header.php` — "Offers" (specials/deals/vouchers/snacks) + "Info" |
| V3 Login bar → account chip | ✓ | **new (Rev. 11.3):** `header.php` D1 — avatar chip with dropdown; status bar removed; CSS in `components.css` |
| V4 Hall color coding consistent | ◐ | `saal_farbchip()` in combo/seats; hall plan page open |
| Chapter 6 knowledge base pages | ✓ | `cli/knowledge_pages_sync.php` (Rev. 11.1) |
| Chapter 7 Chat intents (combo/booking) | ○ | backlog (risky without live tests) |
| Chapter 8 Consent + dual mode | ✓ | `consent.js` (Rev. 11.1) + trailer click-to-load (Rev. 11.2) |
| Chapter 9 Icon/test data policy | ◐ | policy documented + kept; generator-based test data seed open |
| Corporate design (A6/D1–D3, D6) | ✓ | **new (Rev. 11.3):** `tokens.css` modernized (names stable), header refresh, components.css extension |

**New live test commands (target system):**
```
php -l dev_and_test/tes_seed/backup.php && php -l dev_and_test/tes_seed/config_check.php && php -l dev_and_test/tes_seed/gdpr_delete.php
php -l app/includes/header.php
php dev_and_test/tes_seed/config_check.php          # expectation: 0 errors (embedding warning possible)
php dev_and_test/tes_seed/backup.php                # check dump + rotation (app/backups/)
docker compose config -q               # check compose syntax (healthchecks)
apache2ctl -t / httpd -t               # vhost syntax (security headers) — target system
```