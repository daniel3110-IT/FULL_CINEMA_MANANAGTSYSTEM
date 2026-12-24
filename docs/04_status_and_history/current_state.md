# current_state.md — CINEHAUS project status (takeover review, Rev. 11)

> State: December 2026 · Initiator: project takeover after the predecessor's departure.
> Methodology: complete read of the codebase (measured 15.12.2026: 643 files total —
> 126 PHP, 264 Markdown, 20 Python via `find`/`wc` without `.git`; 32 files in
> `app/includes/`, 23 CLI scripts in `app/cli/`), live test of the
> AI runtime (LM Studio on `:1234`), reproduction of the reported error, code fixes.
>
> **Rev. 46 (M-11) re-measured 17.12.2026** (excluding `.git`/`__pycache__`):
> **841 files total** — 222 PHP, 371 Markdown, 22 Python; 33 files in
> `app/includes/`, 24 CLI scripts in `app/cli/`, 47 `pages/` + 47 `controllers/`
> + 46 `views/` (Rev. 45 MVC split), 36 `CREATE TABLE` definitions in
> `app/sql/cinehausdb.sql`. The earlier 643-file figure is stale.

## 1. Project overview

- **Type:** server-side rendered PHP ≥ 8.1 **without framework**; front controller
  `app/index.php` (enum routing, 49 routes; Rev. 45: `pages/` delegates to
  `controllers/` + `views/`), layers `includes/` (auth/DB/helper/AI),
  `pages/` (public + `admin_*`, delegators), `api/` (REST v1), `cli/` + `tools/` (CLI only).
- **DB:** MariaDB `cinodamenDB` (utf8mb4), schema `app/sql/cinehausdb.sql` (idempotent),
  app user `cinehaus_app` (DML only).
- **Feature state (per README Rev. 10):** P1–P14 implemented (core functions, frontend,
  admin CRUD, AI/chat/RAG, REST API, webhooks). Tests: `tests/smoke.sh` (asset routes),
  live runs on the target system.
- **Deploy:** `Dockerfile` + `docker-compose.yml` (DB port internal, secrets via env).

## 2. Reported error: "Administration → Knowledge: Re-index all active articles — Article #1: Embedding could not be created (HTTP 400)"

### 2.1 Diagnosis (live reproduced)
| Check step | Result |
|---|---|
| LM Studio endpoint `http://localhost:1234/v1/models` | **reachable**, 10 models listed (chat models + `text-embedding-nomic-embed-text-v1.5`) |
| `POST /v1/embeddings` with chat model `qwen/qwen4-35b-a3b` | **HTTP 400** — `{"error":"No models loaded. Please load a model in the developer page or use the 'lms load' command."}` ← **exact error reproduction** |
| `POST /v1/embeddings` with `text-embedding-nomic-embed-text-v1.5` | **HTTP 200** — embedding delivered correctly |

### 2.2 Root-cause chain
1. **`ki_embedding_modell` is empty** → `ki_embedding()` falls back to the **chat model**
   *(historical Rev. 11 diagnosis; since **Rev. 48** this fallback is removed — an empty
   embedding model raises a clear error; chat and connection test need no embedding model)*.
   Chat models usually do not deliver embeddings.
2. **Model not loaded in LM Studio** → runtime answers with HTTP 400 ("No models loaded").
3. **Code weakness:** `ai.php` threw only `HTTP <status>` without the runtime error message →
   in "Administration → Knowledge" the **cause was invisible**. Additionally,
   `rag_artikel_indexieren()` deleted the old chunks **first** → on failure the
   article remains **index-less**. And "index all" **aborted** at the 1st error.

### 2.3 Implemented fixes (Rev. 11, code-side — verified)
| File | Fix |
|---|---|
| `app/includes/ai.php` | `ki_embedding()` extracts `error.message` of the runtime, writes it to the server log and **shows it to the admin** + action-guiding check hints (runtime reachable? model loaded? set embedding model?) |
| `app/includes/rag.php` | `rag_artikel_indexieren()` creates **all** embeddings first, then replaces the old index → on runtime failure the previous valid index is preserved |
| `app/pages/admin_knowledge.php` | "Index all": **pre-test** (one short embedding) with clear error cause; afterwards **no abort** anymore — all articles run through, errors collected individually, partial success reported |
| `app/pages/admin_ai.php` | **banner** when `ki_embedding_modell` is empty (cause No. 1 for HTTP 400) incl. recommendation `text-embedding-nomic-embed-text-v1.5` (LM Studio) / `nomic-embed-text` (Ollama) — since **Rev. 48** an `info` banner (no chat-model fallback anymore) |

### 2.4 Manual steps (once, on the target system)
1. LM Studio: **load** embedding model `text-embedding-nomic-embed-text-v1.5`
   (developer page or `lms load text-embedding-nomic-embed-text-v1.5`).
2. "Administration → AI": enter field **embedding model** = `text-embedding-nomic-embed-text-v1.5`, save.
   Alternatively via SQL:
   `INSERT INTO Konfiguration (Schlüssel, Wert) VALUES ('ki_embedding_modell','text-embedding-nomic-embed-text-v1.5') ON DUPLICATE KEY UPDATE Wert=VALUES(Wert);`
3. "Administration → Knowledge" → "Re-index all active articles" → expectation: 4 seed articles × 1–2 chunks each, `KiLog` without HTTP errors.
4. Chat test ("Kinobot"): question about opening hours → source chip "Opening hours & contact" must appear.

## 3. Overall status assessment

| Area | Status | Note |
|---|---|---|
| Core functions (program, hall plan, reservation, snacks, combo, vouchers, specials) | 🟢 OK | transactional, server-side price calculation |
| Auth/roles/CSRF/rate limit/audit | 🟢 OK | argon2id, session hardening |
| Admin area (22 admin routes) | 🟢 OK | navigation flat — details in improvement doc |
| AI/chat/RAG | 🟡 fix implemented | root cause + hardening in Rev. 11; manual steps (2.4) pending |
| REST API/webhooks | 🟢 OK | token/secret only via env |
| Secrets handling | ✅ Rev. 19 done | secrets exclusively via `.env` (gitignored, template `.env.example`) or env variables; `config.php` without hardcode fallback; `test_credentials.md` collects all values (gitignored) |
| Tests | 🟡 partial | `smoke.sh` static; live tests manual; no CI |
| Docs | 🟢 OK | `docs/01–04` + guides; these takeover docs complement |

## 3a. Implementation status Rev. 11.1 (second pass "implement everything")

**Code-side IMPLEMENTED (statically verified; PHP/mariadb not available in this working environment
– live tests see below):**

| Feature | Files | Status |
|---|---|---|
| AI default on (`ki_aktiv='1'`) | `includes/ai.php`, `sql/cinehausdb.sql` | ✓ implemented |
| A1 owner Max Mustermann | `README.md`, `pages/imprint.php`, `test_credentials.md` | ✓ implemented (complete imprint data of the owner still pending) |
| A7 films archive/delete | `pages/admin_films.php` | ✓ implemented (archive toggle + delete with reference check, audit) |
| Chapter 6 knowledge base pages | **new:** `cli/knowledge_pages_sync.php` | ✓ implemented (articles 101–104, idempotent, content comparison) |
| Chapter 8 consent banner | **new:** `assets/js/consent.js`, `assets/css/consent.css`, `includes/header.php`, `includes/footer.php`, `pages/privacy.php` | ✓ implemented (4 categories, 180 days, equivalent buttons) |
| A2 combo extension | `sql/cinehausdb.sql` (`Snack.Kombifaehig`, `kombi_rabatt_prozent/ab`), `includes/snacks.php`, `pages/seats.php`, `pages/admin_snacks.php`, `pages/_snack_form_fields.php` | ✓ implemented (Rev. 11.2): combo flag per item (admin checkbox + table badge), server validation in combo context (non-combo-capable items rejected), combo discount "X % from N items" from configuration, disabled selects in the builder |
| A3 halls new-build (schema/seeds) | `sql/cinehausdb.sql` | ◐ schema/seeds: 9 color-name halls (Rot/Blau/Grün/Gelb/Orange/Türkis/Violett=IMAX/Gold+Platin=Lounge), type enum, seat class 4 "Lounge", geometries 80/30/25 + couple-seat rules. **Rev. 11.2 added:** lounge booking lock (only events with special reference, `seats.php` + list filter in `combo.php`/`film.php`), IMAX/lounge badges, hall color coding (`saal_farbchip()` in `db.php`, used in combo/seats). **Rev. 20 completed (chapter 3g):** `Saal.Formate` (Rot + IMAX = 2D+3D), 3D/lounge validation in `admin_schedule.php`, color coding + correct type labels on the hall plan page, all 9 SVG seat plans in `assets/img/cinema_assets/halls/` (80/80/80 · 30×4 · 25×2) |
| A4 posters/trailers DE+EN | `sql/cinehausdb.sql` (`Film.TrailerEnUrl`, `Film.PosterUrl`), **new:** `tools/fetch_posters.php` (TMDB CLI), `pages/film.php`, `pages/admin_films.php`, `includes/footer.php` (TMDB attribution) | ✓ implemented (Rev. 11.2): admin fields + validation, TMDB fetcher (env `TMDB_API_KEY`, poster w400 + trailer DE/EN, old values remain), poster priority external>local>placeholder, trailer **click-to-load** (GDPR dual mode instead of auto iframe), attribution in footer. **Follows:** get TMDB API key + first fetch run live |

**Live test commands (run on the target system with Apache+PHP+MariaDB):**
```
php -l app/cli/knowledge_pages_sync.php        # syntax check of all changed files:
php -l app/pages/admin_films.php
php -l app/pages/imprint.php
php -l app/pages/privacy.php
php -l app/includes/ai.php
mariadb -u root cinodamenDB < app/sql/cinehausdb.sql   # migration (idempotent), check output:
                                                     # Rot/Blau/Violett=80 (4 pair groups),
                                                     # Grün/Gelb/Orange/Türkis=30 (1), Gold/Platin=25 (0)
php app/tools/generate_halls.php               # regenerate SVG plans for all 9 halls
php app/cli/knowledge_pages_sync.php             # pages 101–104 into knowledge base + index
bash tests/smoke.sh                             # routes/assets smoke (consent.css/js callable?)
# Rev. 11.2 (A2/A4):
php -l app/pages/admin_snacks.php && php -l app/pages/film.php && php -l app/pages/combo.php
export TMDB_API_KEY='***'                    # key: themoviedb.org → Settings → API
php app/tools/fetch_posters.php               # posters+trailers DE/EN for films without PosterUrl
php app/tools/fetch_posters.php --alle        # optional: reconcile all active films
```
**Manually check:** banner appears on first visit and disappears after choice;
Administration → Films: archive/reactivate/delete (delete with a scheduled film
is rejected with message); Kinobot answers "What is the privacy policy?"
with source chip.

## 3b. Rev. 11.3 — audit fixes + corporate design refresh

**Audit result:** all points from `improvement_architecture_security.md`,
`requirement_client.md` and `future_saas_cinema_website.md` were reconciled against the code —
complete status table: **improvement doc chapter 11**.

**Newly implemented (Rev. 11.3):**
| Building block | Files |
|---|---|
| Security headers (C2) | `docker/apache-vhost.conf` (CSP, nosniff, X-Frame-Options DENY, Referrer/Permissions-Policy; HSTS prepared) |
| Compose hardening (N3) | `docker-compose.yml` (healthchecks web+db, `depends_on: service_healthy`, memory limit, log rotation) |
| Backup CLI (N1) | **new:** `app/cli/backup.php` (SQL dump + rotation + `.htaccess` protection) |
| Config check (S2) | **new:** `app/cli/config_check.php` (keys, env refs, AI endpoint, hall capacities; exit code) |
| GDPR deletion (C7) | **new:** `app/cli/gdpr_delete.php` (delete/`--anonymisiert`, transactional) |
| OpenAPI (I1) | **new:** `app/api/openapi.yaml` |
| **Corporate design (A6/D1–D3, D6, V1–V3)** | `assets/css/tokens.css` modernized (ink navy, soft radii, glow; variable names stable → all ch-* components remain valid); `includes/header.php` new (account chip instead of status bar, nav clusters "Offers"/"Info", admin nav in 5 groups); `assets/css/components.css` extended (chip + group styles) |

**Additional live test commands:**
```
php -l app/includes/header.php && php -l app/cli/backup.php \
  && php -l app/cli/config_check.php && php -l app/cli/gdpr_delete.php
php app/cli/config_check.php     # expectation: 0 errors
php app/cli/backup.php           # dump under app/backups/ + rotation
docker compose config -q          # check compose syntax
```

## 3c. Rev. 14 — client order "posters, archive, offering, PDO" (December 2026)

**Implemented (all points live verified):**

| Area | Implementation |
|---|---|
| Poster naming convention | original posters: `media/movies/poster/<film-slug>_original.<ext>`; fallback: `<film-slug>_placeholder.svg` (SVG). Slug via `film_slug()` in `includes/poster.php` (umlauts → ae/oe/ue/ss). Legacy `film_<ID>.*` remains recognized; migration: `php tools/fetch_posters.php --rename` |
| Poster sources (without API key) | `tools/fetch_posters.php`: TMDB (if `TMDB_API_KEY`) → **Wikipedia DE/EN** (article search + `og:image`, real infobox poster in original resolution; pageimages API deliberately NOT — delivers no posters + 429). Quality gate: ≥150×200 px, ≥8 KB |
| Trailer DE/EN | YouTube search without key (`<title> Trailer Deutsch` / `<title> official trailer`); channel priorities in `YT_KANAL_PRIO` (kinopilot, cinesta, kino, filmstart, teamwork); if DE==EN a different EN video is preferred; embedding remains click-to-load (GDPR) in `pages/film.php` |
| Archive behavior | `pages/admin_films.php`: active toggle off ⇒ poster to `media/movies/poster/archiveposter/` (`poster_archivieren()`); on ⇒ back (`poster_wiederherstellen()`); permanent delete ⇒ `poster_loeschen()` removes all files belonging to the film; audit log entries added |
| Generic placeholders | `media/movies/poster/coming_soon_placeholder.svg` (future premiere without own poster, last level in `poster_pfad()`) and `special_placeholder.svg` (tiles on `pages/specials.php`) |
| Film offering extended | **new:** `app/cli/seed_films.php` (idempotent, native PDO): 3 premiere films (Dune: Part Three 2026-12-18, Avengers: Doomsday 2026-12-24, Star Wars: Starfighter 2027-05-28) + 5 international/foreign-language films (All Quiet on the Western Front, Anatomy of a Fall, Parasite, RRR, Perfect Days); plans screenings (hall rotation without collisions), preview premieres (Special 1) before premiere start + Wednesday surprises (Special 4) |
| PDO migration | `app/db.php` completely on **PDO** (ERRMODE_EXCEPTION, utf8mb4, emulated prepares): `pdo()` (native, recommended) + `db()` (mysqli-compatible shim `DbConn`/`DbStmt`/`DbResult` with bind_param/get_result/fetch_assoc/fetch_all/num_rows/insert_id/transactions/real_escape_string) — all 135 prepared statements run unchanged via PDO; `cli/backup.php` switched to native PDO; all `catch (mysqli_sql_exception)` → `catch (PDOException)` (7 files) |

**Live test commands Rev. 14:**
```
php -l app/db.php && php -l app/includes/poster.php && php -l app/cli/seed_films.php
php app/cli/seed_films.php                 # idempotent: 8 films + dates (only 1st run)
php app/tools/fetch_posters.php            # posters/trailers for new films
php app/tools/fetch_posters.php --rename   # rename legacy files
php app/tools/generate_poster.php          # placeholder <slug>_placeholder.svg
php app/cli/backup.php                     # PDO dump + rotation
bash tests/smoke.sh http://localhost/RecodeKI_WebsieteKino/kino
```

**Note PDO shim:** the compatibility shim is deliberate (risk minimization
at 48 files/135 statements). Recommended next step: switch file by file to
`pdo()->prepare()`, then remove the shim.

## 3d. Rev. 16 — client order "dashboard, demo data, accounts, costs" (Dec 12, 2026, afternoon)

**Implemented (all points live verified, E2E test `tests/e2e_rev16.sh` green):**

| Area | Implementation |
|---|---|
| Admin dashboard | **new:** `pages/admin_statistics.php` (route `admin_statistiken`, nav group "Evaluation"): 7 counter tiles (revenue 7/30 days, bookings total/7/30 days, films + screenings, customers/admins, vouchers, assortment, API/chat 24 h) + 5 inline SVG diagrams (revenue trend 14 days with hover titles, bookings per weekday, top films, voucher status, genres). No external libraries (project rule). |
| Demo data (150) | **new:** `cli/seed_demo_data.php` (idempotent, `mt_srand` fixed seed): 20 users (ID 201–220, password see test_credentials.md), 80 reservations (9100–9179; status mix picked up/reserved/cancelled; GeaendertAm distributed over 30 days → fills revenue charts), ~20 snack positions (UNIQUE per booking+snack respected), 15 vouchers (8100–8114), 15 guest book entries (7100–7114). |
| Accounts separated | `pages/admin_users.php`: two sections — "Administrators/Management" (only **username**, no email column) and "Customers" (email + name). Actions (role/status) per section. |
| Login | `pages/login.php`: login via **email OR username** (`WHERE Email = ? OR Name = ?`), input type text. Test account (user ID 100; access see test_credentials.md) created. |
| Passwords | all test/demo accounts: uniform password (value + accounts **only** in `test_credentials.md`; code: `seed_test_data.php` $PASSWORT, `seed_demo_data.php`, Python seeds). |
| PDO shim | `affected_rows` added in DbStmt + DbConn — fixes the error "Voucher is not (longer) open" in seed_testdaten (check `affected_rows !== 1` ran against NULL). |
| Docs | README Rev.-16 block; this chapter; GUIDE_Test_Environment (accounts table + new seeds); effort estimate extended by OpenRouter costs + UI/UX designer. |

**E2E test results (`tests/e2e_rev16.sh`, runs against localhost):**
```
login Test: 302 → home ✓        konto (kunde): 200 ✓
admin_statistiken as customer: 403 ✓ (role protection)
login Eva Testadmin (mgmt): 302 ✓
admin_statistiken: 200 ✓ (all 5 diagrams + counters present)
admin_benutzer: 200 ✓ (admin section without emails, customer section with)
```

**New commands:**
```
php app/cli/seed_demo_data.php                  # 150 demo records
bash tests/e2e_rev16.sh                          # E2E: login + dashboard + accounts
```

## 3e. Rev. 17 — client order "language switch + news + GitHub readiness" (Dec 12, 2026, evening)

**Implemented (code verified; news data waits for the one-time root migration):**

| Area | Implementation |
|---|---|
| i18n | **new:** `includes/i18n.php` — language via session+cookie (default **de**), `__t('DE','EN')` inline pattern, `i18n_relativ()` ("3 days ago"/"vor 3 Tagen"), language links. `index.php`: `?sprache=` handler with PRG redirect + require. `<html lang>` dynamic. |
| Shell bilingual | `header.php` (nav labels, DE·EN switch in the main navigation, account chip, admin nav entry "News") + `footer.php` (all links/legal labels). |
| News public | **new:** `pages/news.php` — list (newest first, max. 50) + detail (`?news=<ID>`); only active, non-expired entries; category badges; graceful degradation without table. |
| News CMS | **new:** `pages/admin_news.php` (mgmt) — CRUD, **active toggle**, **expiry date** (automatic disappearance), status badges (public/expired/inactive), audit log. Nav: administration → house → news. |
| Schema | `News` table in `sql/cinehausdb.sql` (fresh installs) + **new:** `sql/news_tabelle.sql` (one-time migration as root, since `cinehaus_app` deliberately has DML rights only). |
| Demo data | **new:** `cli/seed_news.php` — 6 test news of scattered age (3 days / 2 weeks / 1 month / 4 months / 8 months / 2 years) + 1 expired demo (ID 6001–6007, idempotent). |
| Requirement doc | **new:** `docs/01_project_requirements/requirement_i18n_news.md` — detailed requirements (i1–i8, n1–n7, c1–c6, d1–d3, g1–g5), **research** (WPML/Polylang/TranslatePress, Post-Expirator, Next.js/Astro/Hugo i18n, subdomain/subpath/query patterns, cinema industry), architecture, test plan + **English summary**. |
| GitHub/GitLab | **new:** MIT `LICENSE`; README with **English summary** section; doc index updated. |

**Verification (code level):** `php -l` all files clean · `?seite=news` → 200
(notice without table) · nav switch present · `?sprache=en` → 302 without
parameter · smoke test stays green.

**One-time operational step (legacy DB):**
```
sudo mariadb cinodamenDB < app/sql/news_tabelle.sql   # table (root)
php app/cli/seed_news.php                             # 6+1 demo news
```

## 3f. Rev. 19 — client order "secrets via .env + .gitignore" (Dec 12, 2026, evening)

| Area | Implementation |
|---|---|
| `.env` mechanism | **new:** `.env.example` (template, committed) + local `.env` (gitignored, created with real values from `test_credentials.md` → local test operation immediately possible). `app/config.php` loads the `.env` via its own KEY=VALUE loader (no library); real env variables (Docker) take precedence. |
| config.php hardened | **No password fallback anymore** (C1 risk from the security doc thus addressed): `'pass' => (string)getenv('KINO_DB_PASS')` — without `.env`/env the app deliberately does not connect. |
| `.gitignore` extended | secrets (`.env`, `.env.*` with `!/.env.example` exception, `*.pem`, `*.key`, `id_rsa*`), artifacts (`app/backups/`, `*.log`, `*.sql.bak`), caches (`__pycache__/`, `*.pyc`), OS/editor junk (`.DS_Store`, `Thumbs.db`, `.idea/`, `.vscode/` …). |
| Tests | `tests/smoke.sh` loads the `.env` automatically for the DB checks (skips them only with a notice if neither env nor `.env` is set). Python test scripts use `KINO_DB_PASS` from the env (Rev. 18) — take over via `set -a; . ./.env; set +a`. |
| Docs | README (quick start + Rev.-19 point + security notes), GUIDE_Test_Environment (new chapter 1b), this chapter 3f, `test_credentials.md` (note: `.env` mirrors the values locally). |

**Verification:** `php -l config.php` clean · home 200 (DB connection via `.env`) ·
REST API with `X-API-Token: lokal-test-token` (from `.env`) → 200 ·
`bash tests/smoke.sh` loads `.env` and runs DB checks.

## 3g. Rev. 20 — client order "seat plans complete + IMAX/2D-3D concept" (Dec 12, 2026)

**Cause:** on the hall plan page (`?seite=seating_chart`) the seat plans of Violett/Gold/Platin
were defective (SVG files missing entirely), the type labels wrongly showed "small hall" for
IMAX/lounge, and `saal_1/2.svg` were old plans ("Großer Saal 1/2", 60 seats).

**Implemented:**

| Area | Implementation |
|---|---|
| Hall concept (A3) | 9 halls: **3 large** – Rot (80, **2D+3D**), Blau (80), Violett = **IMAX** (80, **2D+3D**); **4 small** – Grün/Gelb/Orange/Türkis (each 30, exactly 1 couple seat last row center); **2 luxury lounges** – Gold/Platin (each 25 recliner seats, events only). |
| Schema | **new:** `Saal.Formate` ENUM `2D\|2D+3D` in `sql/cinehausdb.sql` (CREATE + guarded ALTER + idempotent UPDATEs: Rot/Violett = 2D+3D, all others = 2D; type follow-up 7=imax, 8/9=lounge). |
| Hall plan page | `pages/seating_chart.php`: correct type labels (`saal_typ_label()`: large hall/IMAX hall/small hall/luxury lounge), 2D+3D or event notice, color coding via `saal_farbchip()` (design D4). |
| Generator | `tools/generate_halls.php`: reads `Saal.Formate` too, type texts via `typ_text()`, singular correction "1 couple seat". |
| Cinema program validation | `pages/admin_schedule.php`: 3D films only in the 3D-capable halls (Rot/Violett); lounges (Gold/Platin) only with special/deal assignment; hall selection shows type + format. |
| SVG seat plans | **all 9 files** in `assets/img/cinema_assets/halls/` regenerated (exact generator format): saal_1 Rot, saal_2 Blau, saal_7 Violett (each 8×10 = 80 seats, 4 couple seats in row 5 + 8 outside), saal_3–6 (5×6 = 30), saal_8/9 (5×5 = 25, lounge class); legend incl. lounge entry. |

**Special solution (research/implementation):** the shell/CLI was not available in this working
environment – the SVG files were therefore created **directly as files** in the deterministic
generator format (geometry firmly derived from `cinehausdb.sql`: SITZ=34, LUECKE=8,
REIHEN_ABSTAND=12; 8×10 / 5×6 / 5×5 per hall group). A later
`php app/tools/generate_halls.php` run after the `cinehausdb.sql` import regenerates identical
plans (live verification).

**Verification (pending on the target system):**
```
sudo mariadb -u root < app/sql/cinehausdb.sql     # migration (idempotent)
php app/tools/generate_halls.php              # regenerate 9 SVGs
# → ?seite=seating_chart: 9 plans, correct labels, Rot/Violett with "2D + 3D"
```

## 3h. Rev. 21 — client order "events, archive view, big statistics, news + RSS, trailers" (Dec 12, 2026, evening)

**Details + research (feed tests, oEmbed verification): `docs/01_project_requirements/requirement_rev21.md` (R1–R5).**

| Area | Implementation |
|---|---|
| R1 events | `Special.Kategorie` += `event`, `Special.ID_Film` (FK, ON DELETE SET NULL, guarded ALTERs); seeds: community screening (small hall Grün), premiere event (IMAX Violett), lounge gala (Gold) + screenings 25–27; `admin_specials`: category option + film dropdown + list with film title; `specials.php`: event section with film links; cinema program dropdown: event label |
| R2 archive | `admin_films.php`: toggle "Active films / Archive" (`?ansicht=archiv`) with archive counter + archiveposter note (soft delete A7 remains the basis) |
| R3 statistics | `admin_statistics.php`: diagrams enlarged (viewBox 700, bar height 30, fonts 14–16), **hover `<title>` on EVERY bar**, grid minmax 430px; still server-side inline SVG (no libraries) |
| R4 news + RSS | **new:** `includes/rss.php` (file cache 60 min, RSS 2.0 + Atom fallback, graceful on failure); `news.php`: section "Latest news from the web" + **defensive `is_file` require check** (missing helper ⇒ no fatal error, section just omitted); `admin_news.php`: RSS configuration; config keys `news_rss_url` (default tagesschau – verified via curl) + `news_rss_aktiv`; the 6 articles are delivered by `cli/seed_news.php`. **Operational note:** with incompletely synced webserver copies first sync `includes/rss.php` + all Rev. 21 files (see `requirement_rev21.md`) |
| R5 trailers | `film.php`: trailer button **directly under the description** + document-wide click-to-load listener (GDPR dual mode); trailer URLs for films 7–10 in `cinehausdb.sql` – all IDs **verified** (oEmbed or Piped search API + oEmbed: Marvel Entertainment, Pixar, Rotten Tomatoes, KinoCheck/20th Century); films 8/9 with one button (EN field empty) |

**Operational steps (target system, once):**
```
sudo mariadb -u root < app/sql/cinehausdb.sql    # migration R1/R4/R5 (idempotent)
php app/cli/seed_news.php                    # R4: 6 news articles + demo
```

## 3i. Rev. 22 — client follow-up "archive buttons, archive without editing, news/RSS stability" (Dec 12, 2026)

**Cause:** client feedback after Rev. 21: (1) archiving lacked a recognizable
button – it should become clear that the **existing** film moves into the archive
(and no longer appears under "Active"); (2) in the archive there should be **no
editing**, only deleting; (3) the news page still looked "missing".

**Diagnosis (live):**
- News: in Apache PHP (8.5.4) the extension **`simplexml` was not loaded** →
  `rss_news_holen()` produced a fatal error (`Call to undefined function
  simplexml_load_string()`) → the page broke right after the header.
  Proven via the temporary script `_diag_rev21.php` (removed again after the fix).
- Trailer/film detail page: verified via live HTML comparison – trailer buttons +
  click-to-load markup are present; no code defect found.
- Webroot sync: `diff -rq` project ↔ `/var/www/html/…/kino` = synced (only
  runtime-generated poster files differ).

| Area | Implementation |
|---|---|
| R2+ archive buttons | `admin_films.php`: **explicit "Archive" button BELOW the delete button** in the active view (`aktiv_toggle` + confirmation; moves the existing film Aktiv 1→0, no new record, poster moves with it to `archiveposter/`). Archive view: **no** edit link anymore, only **delete** (+ note: reactivate via the status field). |
| R4 news/RSS stability | `includes/rss.php`: **regex fallback parser** (RSS 2.0 + Atom, CDATA-aware) for servers without `simplexml`; otherwise unchanged (60-min cache, graceful `[]`). No external libraries (project rule). |
| Cleanup | `_diag_rev21.php` removed (was only diagnosis, header "DELETE AFTER FIX!"). |

**Operational note:** optionally `php8.5-xml` can be installed + Apache restarted
so that the faster native SimpleXML path applies – functionally **not**
necessary (fallback takes over).

**Verification:** `php -l` clean · live `?seite=news` renders completely
(article list instead of abort) · `?seite=film&film=1` with trailer actions.

## 3j. Rev. 23 — client order "System → general settings (AI emergency off, RSS sources)" (Dec 12, 2026)

**Cause:** client request for a central subpage under **System** in which global
settings are managed: AI deactivatable **incl. chat icon** (default: on),
RSS feed activatable/deactivatable and the RSS sources created/changed/switched/deleted –
collapsible and switchable per click, not publicly visible.

| Area | Implementation |
|---|---|
| New page | `pages/admin_system.php` (`?seite=admin_system`, `requireRolle('mgmt')`, start page for administration only); route in `index.php` (`enum Seite::AdminSystem`), nav entry "System → General" (`header.php`). Sections as native `<details>` (collapsible without JS), all switches per click button (each own form + CSRF + audit + PRG). |
| AI & chat icon | Global emergency off via existing key `ki_aktiv` (default **on**): at 0 `chat.js` hides the chat icon publicly and `chat_endpunkt` rejects chat requests server-side (live verified via `chat_status`: `aktiv:false/true`). Fine configuration remains under Administration → AI. |
| RSS | Master switch (`news_rss_aktiv`) + sources CRUD in **new** config key `rss_quellen` (JSON `[{id,name,url,aktiv}]` – no schema change, app user stays DML-only). `includes/rss.php` new: `rss_quellen_liste()` (with **legacy fallback** to the single URL `news_rss_url` from Rev. 21), multi-source fetch with dedupe, parser in `rss_feed_meldungen()` (SimpleXML or regex fallback from Rev. 22). Cache is cleared immediately on every source change. |
| News CMS | Old RSS block in `admin_news.php` removed → note + link "To general administration". |
| Test | **New:** `tests/e2e_rev23.sh` (login mgmt → page 200, AI toggle with reset, source add/visible/delete, 403 without login). |

**Verification (live):** `php -l` clean (5 files) · webroot sync ok ·
`e2e_rev23.sh` fully green (toggle reset, no residual data) ·
news page renders with RSS section (regex fallback active, since server PHP without `simplexml`).

**Addendum (client feedback):** the global switch "Activate AI (global switch /
emergency off)" was **removed** from `admin_ai.php` and placed on `admin_system` under "AI &
chat icon" **with larger font**. Important: in `admin_ai.php` `ki_aktiv` was
additionally taken from the save array – otherwise every save of the
AI fine settings would have accidentally set the emergency off to "0". E2E test extended
(check: no `ki_aktiv` checkbox anymore in `admin_ki`, large emergency off switch in
`admin_system` present).

## 3k. Rev. 24 — client order "payment system, email/PDF invoices, Docker simulations" (Dec 13, 2026)

Implemented according to `docs/01_project_requirements/requirement_rev24_payment_email_pdf.md`
(source text: `Bezahlsystem_emailerechnung_implementieren_offen.txt`):

**Payment system:** provider abstraction (`includes/payments.php`) for PayPal
(live: orders-v2 best-effort via env credentials), Stripe (live: PaymentIntents
via `STRIPE_SECRET_KEY`) and credit card (gateway-side). Operating mode per
configuration `simulation` (Docker mocks) or `live`; configuration via
Administration → System → "Payment". Credit cards are deliberately NOT directly
integrated (PSD2/compliance outside the project scope).

**Simulations:** new top-level folder `simulations/` with one
dependency-free Python stdlib mock each (paypal :8081, stripe :8082,
credit_card :8083, mail :8084+SMTP :2525, Mailpit-like with web view/API).
Ephemerality mandatory: `docker run --rm -d`, stop deletes the container. Control
from `admin_system` (section "Simulations", mgmt-only, whitelist, audit-
logged) or via `simulations/simctl.sh`. Fake test data
(Luhn-compliant cards, sandbox accounts) are generated at container start;
overview is written by `cli/seed_sim_test_data.php` to `test_credentials.md`.

**Email & PDF:** number ranges customers `K-######` / booking `B-YYYY-#####` /
invoice `RE-YYYY-#####` (migration `app/sql/rev24_zahlungen_rechnungen.sql`,
idempotent); new tables `Zahlung`, `Rechnung`. `includes/mail.php` with modes
`php`/`smtp`/`simulation`; `includes/pdf.php` = pure PHP PDF writer (without
dependencies!) with layouts "Booking confirmation" and "Invoice" (§14 UStG
mandatory data from admin company data); storage `app/receipts/` (gitignored).
Orchestration `includes/receipt.php::beleg_nach_buchung()` hooks into both
booking pages (`seats.php`, `reservation_ticket.php`) and never breaks the booking.

**API:** endpoints `zahlungen` + `rechnungen` (CRM/ERP receipt exchange),
OpenAPI raised to 1.3.0.

**Further points of the same order:** YouTube trailer feature completely
removed (film/home/footer/consent.js/admin_filme; DB columns remain as
legacy data); i18n follow-up `Film.TitelEn`/`Film.BeschreibungEn` with
DE fallback on the film detail page + admin maintenance fields; `logindaten.txt` →
`test_credentials.md` renamed (.gitignore + all references updated);
`.env.example` extended by PAYPAL_/STRIPE_/SMTP variables; seeder
`cli/seed_sim_test_data.php` generates 30 payment/receipt records each.

**Migration note:** before first operation apply the migration as root:
`sudo mariadb -u root < app/sql/rev24_zahlungen_rechnungen.sql`

## 3m. Rev. 26 — client order "location new-build, bar & lounge, PDF preview" (Dec 13, 2026)

Implemented according to `docs/01_project_requirements/requirement_rev26_bar_lounge_location.md`:

- **Location:** CINEHAUS is a new-build in the commercial area between Frankfurt am Main and
  Bad Homburg (not downtown, free parking lot directly in front of the house).
  Configurable notice (`standort_info_text`) in the footer of every page + as
  "Note" line in the booking confirmation PDF; maintenance in Administration → System →
  "Website texts".
- **PDF preview in admin:** new page `admin_receipts` (mgmt) lists all invoices;
  "PDF preview" opens the generated document inline via the secured viewer
  `app/receipt_preview.php` (whitelist receipts/*.pdf, audit-logged) — so the
  administration sees exactly how invoice/confirmation look. Linked from admin nav and
  admin panel ("Sales & POS").
- **Integrated bar:** snack category ENUM extended by `bar_cocktail`, `bar_alkoholfrei` and
  `fingerfood` (idempotent MODIFY); assortment per seed (fixed IDs 9401+):
  12 cocktails, 7 non-alcoholic drinks, 12 finger-food specialties with
  allergen information (research: German-speaking cinema/gastro bar standards). Snacks page
  and snack admin take over the new categories automatically (category-driven design).
- **Lounge packages:** three specials seeded (NOT-EXISTS-guard): "Lounge Signature",
  "Premiere Complete" (complete package for premiere events in the luxury lounges) and
  "Fingerfood-&-Spritzer-Abend"; booking happens via existing mechanics (lounge halls
  Rev. 20, specials/events Rev. 21).
- **Migration:** `app/sql/rev26_bar_lounge_standort.sql` (idempotent) + end-state part
  in `cinehausdb.sql`; quickstart/AGENT commands extended.

## 3l. Rev. 25 — client order "Neu_Kunde_Anfforderung.txt" (Dec 13, 2026)

Implemented according to `docs/01_project_requirements/requirement_rev25_client_order.md`:

- **Opening hours:** configurable footer text (`oeffnung_zeit_text`), maintained in
  Administration → System → "Website texts", displayed globally in the footer.
- **News RSS right:** RSS section of the news page floats from ≥1024 px into the right
  column (`.ch-rss-aside`); second source list `rss_quellen_zusatz` with cinema
  feeds DE+EN (seed, individually activatable), mixed in `rss_quellen_liste()`.
- **User info + customer ID:** profile fields phone/birth date/street/ZIP/city
  (account form), customer number visible in the account AND in the admin user list
  (+ phone/city column). Migration `app/sql/rev25_kunde_neu.sql`.
- **Film offerings:** start page gets "Soon / Upcoming premieres" (future
  premiere dates, max. 6, EN titles with fallback).
- **Seasonal specials:** `Special.Saison` + `Special.Zielgruppe`, code-generated SVG badges
  (`includes/season.php`) in specials/deals, maintenance fields in the specials admin, seed examples
  (Christmas/Easter/Halloween, target groups kids/family/adults).
- **Knowledge base/chatbot:** 7 Markdown files under `app/knowledge/` + idempotent importer
  `cli/import_knowledge.php` (WikiArtikel upsert); chat prompt chips are loaded from
  `ki_chat_vorschlaege` (`chat_vorschlaege` endpoint + chat.js fallback), maintained in
  Administration → System.
- **Test data:** `seed_sim_test_data.php --benutzer=N` (recommended 45) creates test customers
  incl. complete receipt pipeline.
- **Admin panel:** new page `admin_panel` (classic left link navigation over ALL
  admin functions + KPI cards + real-time search; planning doc
  `docs/02_architecture_and_design/admin_panel_planning.md`); toggle "Admin panel"
  (public, mgmt) or "← Back to website" (admin nav). Statistics charts received
  unit/period captions.
- **Screening schedule:** new page `admin_zeitplan` — weekly Gantt per hall
  (bar width = runtime+buffer, conflicts outlined red, click → program editing).
- **API docs:** dependency-free interactive swagger-like page under
  `app/api/docs/index.php` (try-it with token, all endpoints incl. zahlungen/rechnungen).

**Addendum (second iteration):** `testlogindaten.txt` → **`test_credentials.md`**
(Markdown, English, table structure; removed from `.gitignore` and deliberately
checked in — contains only fictional test/simulator data; real local secrets
pulled beforehand into the `.env` as `CINEHAUS_*` block). Language switch in the
main navigation now with **inline SVG flags** (DE/EN) + hint text/tooltips
(`i18n_flagge()` in `includes/i18n.php`, CSS in `cinehaus.css`). Complete
test configuration documented directly in `GUIDE_Test_Environment.md`
(section 0 overall checklist + section 4d simulations). Details:
requirement doc chapter 7 (addendum).

## 3n. Rev. 27 — client order "membership program (monthly/annual membership, special offers)" (Dec 13, 2026)

Implemented according to `docs/01_project_requirements/requirement_rev27_membership.md`
(with research part on German-speaking cinema membership models):

- **Opt-in by design:** registered users are NOT members automatically — joining
  deliberately via the account page. Tariffs as configuration: default **€4.90/month** or
  **€49.00/year**, cancellable at any time (runs until period end), no minimum term.
- **Data model:** `Benutzer.Mitgliedschaft/MitgliedSeit/MitgliedBis`, new table
  `MitgliedAbo` (history with payment Txn reference), migration `rev27_mitglieder.sql`
  (idempotent) + end-state part in `cinehausdb.sql`.
- **Membership page (account):** status card, joining form with tariff choice,
  cancel button, admin-maintainable benefits list (`mitglied_vorteile`) and
  exclusive special offers (`mitglied_angebote`, JSON).
- **Checkout discount:** active members receive a configurable percentage
  (default 15 %) automatically on the pure ticket sum — integrated in `seats.php`
  AND `reservation_ticket.php`; voucher/combo discount logic untouched; guests without account
  without discount. Payment of the fee runs via the existing payment infrastructure
  (Rev. 24: simulation or live; without provider demo direct activation).
- **Deals page:** public section "Exclusive special offers for members" with
  joining teaser (🔒 notice + CTA) for non-members.
- **API extended (mandatory item):** new endpoint `mitglieder` (filter
  `?status=`), `benutzer` now delivers membership columns; OpenAPI v1.4.0;
  interactive API docs extended by the endpoint.

## 3o. Rev. 28 — client order "local images, compression/performance, code standard & EN" (Dec 13, 2026)

Implemented according to `docs/01_project_requirements/requirement_rev28_images_performance_i18n.md`
(with research part on image source licenses and compression methods):

- **Images locally:** new tool `app/tools/generate_content_images.php` generates six
  consistent SVG illustrations (own work, no third-party rights, ~1 KB per file) in
  `app/assets/img/cinema_assets/content/`: hero evening view, bar counter, finger-food plate,
  lounge package, membership card, location card (FFM/Bad Homburg + P icon).
  Idempotent (same output on re-run). Stock/AI sources documented as optional paths with
  documentation duty.
- **Embedding:** footer shows the location card at the location note; the start page
  receives a welcome banner (hero + bar/finger-food thumbnails); the deals page shows
  the membership card in the joining teaser. All with `loading="lazy"` + fixed dimensions (CLS).
- **Compression/performance:** new CLI `app/cli/optimize_images.php` (report over all
  JPG/PNG/WEBP/SVG under assets/, optional `--apply` generates WebP sidecars via `cwebp`,
  if available — otherwise clear notice instead of silent failure). The Apache vhost
  (`docker/apache-vhost.conf`) receives mod_deflate (text/JS/CSS/SVG) and
  expires caching (assets 30 days, CSS/JS 7 days).
- **Code standard/i18n:** structure audit confirms one-module-one-responsibility includes;
  user-facing strings of the Rev. 25..27 features (membership program: badges,
  buttons, deals texts, alt texts) are now fully `__t('DE','EN')`-covered —
  the language switch (flags, Rev. 24) translates them. Admin surfaces remain
  deliberately German.
- **API:** no change required (asset topic; media registry deliberately rejected —
  decision documented in the requirement doc).

## 3p. Rev. 29 — client order "security hardening + admin settings, icon generation, API" (Dec 13, 2026)

Implemented according to `docs/01_project_requirements/requirement_rev29_security_icons.md`
(research table: existing mechanisms vs. newly hardened):

- **Security header suite:** new `includes/security.php` sends on every request
  X-Frame-Options (SAMEORIGIN), X-Content-Type-Options (nosniff), Referrer-Policy and
  Permissions-Policy; optional HSTS/CSP per admin switch (both default OFF —
  reasons in the doc: HTTPS requirement or deliberate inline JS/CSS architecture).
  Embedded early in `index.php`; migration `rev29_sicherheit.sql` (config keys,
  idempotent) + end-state part in `cinehausdb.sql`.
- **Admin backend settings:** new section "Security" in Administration → System
  (three switches with status badge, changes audited, effective from next request;
  uses the new icon `shield`).
- **Icon audit & generation:** all 19 names used in code were defined (no
  gaps); proactively four new icons (`shield`, `gauge`, `image`, `key`) added to the
  reproducibility generator `tools/icon_generator.php` and sprite/single files/icons.json regenerated (now 32 icons).
- **API extended:** read-only endpoints `security` (hardening status, no secrets) and
  `icons` (sprite inventory); OpenAPI v1.5.0; interactive API docs extended.

### 3q — Rev. 30/30.1/31 (client order: staff management, SQL consolidation, English file names, Nextcloud)

- **Rev. 30:** role hierarchy `mgmt ⊇ mitarbeiter ⊇ kunde` (`hat_rolle()` +
  `ist_personal()`); `Benutzer.Email` nullable → staff/admins log in with
  USERNAME only; new `Mitarbeiter` table (admins are employees too, employees
  only creatable by admins); page `admin_employees` (mgmt only); management
  interface `management` (ordered, extensible via config `verwaltung_bereiche`)
  + nav button for all staff; POS config keys `kasse_*` (cash + EC/Girocard,
  provider research-backed); RSS feeds replaced by the verified DE/EN list
  (legacy tagesschau feed removed; Filmstarts.de has no public feed —
  documented in the requirement doc).
- **Rev. 30.1:** ALL SQL consolidated into ONE file **`app/sql/cinehausdb.sql`**
  (former per-revision migrations deleted); ALL German file names renamed to
  English (routes included — old URLs keep working via the alias map in
  `index.php`); `test_credentials.md` (ex testlogindaten.md); new
  `cli/seed_personal.php` (8 test customers, 4 staff accounts with a shared
  password, admin demo `admin@cinehaus.local`, 2 member accounts);
  `seed_all.php` pre-checks the DB connection (clear 1045 hint: `.env` vs
  classic login); `import_knowledge.php` variable bug fixed.
- **Rev. 31:** Nextcloud integration config page `admin_nextcloud` (mgmt only;
  target = local Nextcloud AIO Docker stack `http://localhost:8080`; secrets as
  env-var NAMES only) + live API view `admin_api_view` (embedded interactive
  API docs, switchable back and forth).
- Details + Kalkulation: `docs/01_project_topics/09_Testing_QA_and_Operations/archive/2026-12_requirements-rev21-38/
  requirement_rev30_employees_management_pos.md` +
  `requirement_rev31_nextcloud_api_view.md`; schema: `02_data_model.md` §3.

## 3q. Rev. 39 — audit-fix programme (executed December 2026)

The full enterprise audit (`docs/01_project_topics/09_Testing_QA_and_Operations/archive/2026-12_audit-fix-rev39/01_audit_fix_plan.md`, 22 findings
F-01…F-22, 10 doc drifts D-01…D-10) was executed as Rev. 39. Summary:

| Area | Result |
|---|---|
| Reproducibility | prod compose imports `app/sql/cinehausdb.sql` (was a non-existent `gesamt.sql`); `pdo_mysql` compiled in **both** images; simulator host ports 818x; prod web on `127.0.0.1:8090` |
| Decoupling | `app/includes/integrations.php` flag resolver (json → env → default OFF); LDAP/Nextcloud/mail/payment/LLM guarded; `MailOutbox` queue; offline payment (`Status='offen'`); chat widget hidden when LLM down; `tests/e2e_core_only.sh` (S0) |
| Control Center | `tools/stack_registry.json` + `stack_model.py` + `stack_executor.py`; per-container switches (default ON, core locked), dependency greying, RAM budget bar, presets, English labels, IAM-sync button; unit tests 11/11 (model + executor) |
| IAM/RBAC | `PersonalRolle`/`RolleRecht`/`MitarbeiterRolle` + guarded `Benutzer` ALTERs; 8 roles / 31 permissions; `hat_recht()`/`requireRecht()`; page→permission map; multi-role employee UI; `tests/e2e_rbac.sh` |
| LDAP/NC/Mailcow | LDIF **templates** rendered from `.env` (`docker/dev/bin/ldap-render.sh`) → no hardcoded passwords; service accounts in `ou=services`; `LdapClient` escaping/{SSHA}/timeouts; LDAP login + JIT provisioning; `nc-provision.sh` rewritten (real occ keys, active config, admin mirror, groupfolders); Mailcow IdP doc + override template; `app/cli/iam_sync.php` |
| Test data | `app/cli/seed_synthetic.php` (13 modules, +40/role, deterministic, idempotent band 50000–79999, LDIF export); `seed_sim_test_data.php` idempotent; `seed_all.php --mit-synthetic` |
| Docs & hygiene | style guide + `.editorconfig`/`phpcs.xml.dist`/`ruff.toml`; drift fixes D-01…D-10; port/GUI/IAM docs updated |

Validation executed in the build environment: `php -l` (PHP 8.5.8, all changed
files), `bash -n` (all new scripts), `python3 -m py_compile`, `unittest` (11/11),
`python3 tools/code_audit.py` (exit 0), `seed_synthetic.php --dry-run`.
Container-runtime acceptance steps (compose up, LDAP/NC/Mailcow probes, smoke
47/49) require the Docker host and are documented as manual gates in
`docs/01_project_topics/09_Testing_QA_and_Operations/archive/2026-12_audit-fix-rev39/03_project_management_plan.md` §8.

## 3r. Rev. 41 — Control Center: web/db switchable, LM Studio removed (Dec 14, 2026)

- **Registry** (`tools/stack_registry.json`): `web` and `db` moved from tier
  `core` to `tool` and unlocked (`locked: false`); the new flag
  `core_preset: true` keeps the "Core only" preset at web + db (matches the S0
  gate `tests/e2e_core_only.sh`). The `lmstudio` (host probe) row was removed.
- **Model** (`tools/stack_model.py`): `Service.core_preset` + `_core_ids()`
  drive `preset("core")`/`current_preset()`; the integration flag `llm` is
  now a stable `true` — AI endpoints are configured in the admin panel and the
  webapp still gates the chat on `integration_enabled('llm')`, `ki_aktiv` and
  provider health (`app/includes/footer.php`).
- **GUI** (`tools/cinehaus_control_gui.py`): LM Studio row, status probe, log
  entry and connection test removed; hint/help texts updated (every row is
  switchable, the state is persisted in `~/.config/cinehaus/control_center.json`).
- **Tests**: `tests/test_stack_model.py` covers `core_preset` and guards the
  shipped registry (web/db unlocked, no `lmstudio`).

## 3s. Rev. 41 — generated SQL seeds fixed (Dec 14, 2026)

- `app/tools/generate_sql_seeds.py`: the chunked `INSERT` writers ended every
  non-final block with `,` instead of `;` (`Reservierung`, `Res_beinh_Platz`,
  `Res_position`) and the MitgliedAbo `INSERT … SELECT` carried one closing
  parenthesis too many → `ERROR 1064` in `01_seed_accounts.sql` (line 130) and
  `02_seed_bulk.sql` (first chunk).
- `app/sql/01_seed_accounts.sql` (one parenthesis) and `app/sql/02_seed_bulk.sql`
  (13 statement terminators, regenerated with the fixed generator) repaired;
  the argon2 hashes stay unchanged because `01` was not regenerated.
- `tests/test_sql_seeds.py` guards both files (no `,` before the next
  `INSERT`, balanced parentheses) and compares the generator output
  byte-for-byte (`02`) / hash-normalised (`01`) when `argon2-cffi` is present.

## 3t. Rev. 41 — LDAP bootstrap & healthcheck fixed (Dec 14, 2026)

- `docker/dev/ldap/templates/10_test_users.ldif.tpl`: `department` →
  `departmentNumber` (OpenLDAP has no `department` attribute) — the osixia
  bootstrap aborted with status 17 (undefinedAttributeType) and left a
  half-initialised volume behind.
- `app/includes/ldap_client.php`: requests/creates `departmentNumber` and maps
  it back to the existing UI key `department` (admin page unchanged).
- `docker/dev/docker-compose.yml`: the LDAP healthcheck now binds as admin
  (`ldapsearch -D cn=admin,… -w $$LDAP_ADMIN_PASSWORD …`) because osixia's
  default ACL ends with `by * none`; the anonymous probe always returned 32 and
  kept the container permanently "unhealthy" (blocking phpLDAPadmin through
  `depends_on: service_healthy`).
- `docker/dev/ldap/generated/` re-rendered from a user-owned directory (the
  previous folder was root/NFS-owned); `.gitignore` ignores such orphan folders.

## 3u. Rev. 41 — Admin panel & read-only container status (Dec 14, 2026)

- `includes/header.php`: grouped `ch-adminnav` bottom bar removed; its links
  live in `pages/admin_panel.php` via the new `includes/admin_nav.php`.
  `admin_panel` + `admin_containers` use `ch-container--full` (100 % width,
  viewport height below the header).
- Removed pages/routes: `admin_docker.php` (+ enum/title) and `admin_ldap.php`;
  `admin_system.php` lost the Docker "Simulationen" section incl. `exec()`
  start/stop handlers (container control via CLI / Control Center only).
- New read-only page `admin_containers` (mgmt; Dev badge when `KINO_DEBUG=1`)
  with the eight targets; data via `GET /containers` on the token-protected
  proxy. `tools/docker_proxy.py` and `docker_client.php` are read-only now
  (POST → 405; `action()/up()` removed). Docker mode: proxy bind `172.17.0.1`.
- SSO fixed: new `docker/dev/ldap/templates/05_acl.ldif.tpl` grants
  `svc_webapp` write and `svc_nextcloud`/`svc_mailcow` read (osixia's default
  ACL ended on `by * none`, so binds worked but searches failed). Website login
  (LDAP first + JIT), Nextcloud `user_ldap` and Mailcow IdP can now read the DIT.
  `nc-provision.sh` runs `occ` as uid 33 (config owner).
- `.env` and `docker/dev/.env` were tracked although `.gitignore` lists them →
  removed from the index (`git rm --cached`); local files stay in place.
- SSO untouched: website LDAP-first login, Nextcloud `user_ldap`
  (`nc-provision.sh`), Mailcow IdP/LDAP docs; the `admin_ldap` UI is not
  required for any of these flows.
- Docs/tests: RBAC matrix uses `admin_containers`; README, AGENTS and the
  architecture guides updated.

## 3v. Rev. 41 — Rev.-37 compliance audit (Dec 14, 2026)

- Audited `requirement_rev37_standalone_control_gui_socket.md` against the code:
  the standalone extraction (`cinehaus-control-center` repo, `--mock` backend,
  configurable paths/services, `PROTOCOL.md`, protocol tests) is **not**
  implemented in this repository. The legacy components (GUI, proxy,
  simulations, `db_probe`) exist.
- Rev. 41 deliberately changed the web contract to read-only and removed
  `admin_docker.php`; FR-S1/FR-S8/NFR-8 of Rev. 37 therefore deviate by design.
  Full table: spec §8 ("Compliance-Audit").
- Current contract documented in
  `docs/02_architecture_and_design/08_control_center_protocol.md` (endpoints,
  `/containers` schema, auth, timeouts, bind addresses).
- Security: `.gitignore` inline comments fixed (patterns now effective) and
  `.env`/`docker/dev/.env` removed from the index (`git rm --cached`).
- Open decision: implement the standalone control-center repo, or keep Rev. 37
  as superseded. No in-repo code change was made that would undo Rev. 41.

## 4. Known residual risks (short list, details in improvement doc)

- Backup: `app/cli/backup.php` exists (Rev. 11.3/N1); cron example + a
  reproducible restore test (`dev_and_test/tests/restore_test.sh`) are documented
  in `docs/03_guides/GUIDE_Production.md` §C (Rev. 46/K-4). No off-host copy by default.
- Security headers: applied by `includes/security.php` (Rev. 29 suite); CSP/HSTS
  stay opt-in via `Konfiguration` (`security_csp_aktiv`, `security_hsts_aktiv`) —
  check the Apache vhost for TLS. (Rev. 46/M-11: the earlier „not set" line was stale.)
- No Composer/autoloader – growing `includes/` list without directory contract.
- Embedding search is brute-force cosine in PHP – for a single knowledge base OK,
  for SaaS tenants (SaaS phase) unsuitable.

## 3x. Rev. 42 — Forensic audit & remediation blueprint (Dec 14, 2026, evening)

- **Analysis pipeline:** since **Rev. 52 (18.12.2026)** Plan Mode **Qwen 3.6 Plus** (`qwen/qwen3.6-plus`), escalation **Qwen4 Max** (`qwen/qwen4-max`, < 5 % of planning tokens) — the Rev. 42 mix is superseded
- **Implementation pipeline (downstream):** since **Rev. 52** Act Mode **DeepSeek V4.1 Flash 1214** (`deepseek/deepseek-v4.1-flash-1214`), supporting `deepseek/deepseek-v4.1-flash` · `qwen/qwen3.6-flash` · `qwen/qwen4-35b-a3b` — all via OpenRouter; the Rev. 42 mix is superseded
- **Scope:** end-to-end audit of codebase (295 text files, ~48 851 lines), infrastructure (docker/dev + root compose), design system (tokens.css + components), and documentation (85 md files)
- **Findings:** 7 infrastructure (F-INF-01 to F-INF-07), 7 code/architecture (F-COD-01 to F-COD-07), 6 design/UX (F-DES-01 to F-DES-06), 5 documentation (F-DOC-01 to F-DOC-05) = **25 findings**
- **Deliverables:** 10 execution blueprints (00–09) — created for
  `docs/00_future_project/`, consolidated (Rev. 46) into the archive:
  `docs/01_project_topics/09_Testing_QA_and_Operations/archive/2026-12_system-blueprints-rev42/`:
  - `00_MASTER_SYSTEM_ARCHITECTURE.md` — full findings register + target architecture
  - `01_FIX_DOCKER_DEV_STACK_EXECUTION.md` — P0 Docker dev stack fix (SQL errors, LDAP, credential sync)
  - `02_EXECUTION_PLAN_INFRASTRUCTURE_PROD_HOST.md` — prod compose DB identity, .dockerignore, NFS, backups
  - `03_EXECUTION_PLAN_BACKEND_CORE_ROUTING.md` — P0 `$panelAktiv` TypeError, auth order, widget dedup, 404 fix, PDO burn-down
  - `04_EXECUTION_PLAN_API_CONTRACTS.md` — OpenAPI sync, error envelope, contract gate
  - `05_EXECUTION_PLAN_FRONTEND_ARCHITECTURE.md` — CSS token fix (contrast collapse), dead style.css removal, token-lint gate
  - `06_EXECUTION_PLAN_UI_UX_LAYOUT_RESTORATION.md` — Rev. 38 acceptance re-verification, WCAG AA contrast, a11y
  - `07_EXECUTION_PLAN_INTEGRATION_TESTING.md` — e2e_admin_shell.sh, probe bug fix, CI workflow
  - `08_IMPLEMENTATION_SEQUENCE_AND_VERIFICATION_PROTOCOL.md` — strict phase order, health gates, rollback protocol
  - `09_DOCS_AUDIT_REORGANIZATION_ARCHIVING.md` — AGENT.md diffs, doc dedup, requirements archiving
- **Verification constraint:** sandbox had neither `docker` nor `php` in PATH; all runtime checks specified as explicit host gates

## 3y. Rev. 45 — Archiv & LDAP (15.12.2026)

- **Archive feature (Rev. 44/45):** `FilmReihe` table + `Film` metadata (`is_classic`, `series_id`, `series_order`, `Erscheinungsjahr`, `Regisseur`), `gaestebuch` review fields, archive indexes (`IDX_Film_classic/_serie/_jahr`), route `?seite=archive` with filters, API `archiv`/`archive`. Details: `docs/02_architecture_and_design/09_archive_feature.md`.
- **LDAP / phpLDAPadmin fix:** guide: `docs/03_guides/LDAP_AUTH.md`; source notes: `LDAP_AUTH_FIX.md`.
- **Revision naming:** see `docs/04_status_and_history/rev44_bugfix_summary.md` (Rev. 44a — Membership · KB-Upload · AI-Config); Rev. 45 = archive migration & LDAP.
- **Doc verification (G1/G2, 15.12.2026):** 34 tables, 28 unique FKs, 21 API endpoints — see `docs/01_project_topics/09_Testing_QA_and_Operations/archive/rcode_capture-code-implementer/doku/`.

## 3z. Rev. 46 — Open-topics implementation wave (17.12.2026)

Tracker with per-package evidence: `docs/01_project_topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md`.

- **Security (Phase 1):** K-1 proxy-aware secure cookie (`KINO_SECURE_COOKIES`,
  `X-Forwarded-Proto`); K-2 API brute-force lockout (10 failures/15 min → 429,
  success resets, lockout audit, `api_bruteforce_test.php`); K-3 central
  `route_guard()` with default-deny for unregistered `admin_*` routes; H-5
  unified `{error:{code,message}}` envelope (API + chat, legacy keys kept,
  openapi 1.6.0); H-6 `ki_chat()` runtime error detail (staff-only in chat);
  H-8 PHP 8.5 pin + `config_check` version check; K-4 `restore_test.sh` + cron
  docs; K-5 G1/Rev. 42 blueprints located in the archive and references fixed;
  G-6 retention documented in the privacy view.
- **Foundation (Phase 2):** `stack_registry.json` synced with compose
  (`nextcloud-db`); `preflight.sh` validates `docker compose config`;
  `quality_gate.sh` + `phpstan.neon` (level 5) + CI `php-gates` job (H-4/G-3);
  `health_probe.sh` + alarm thresholds (H-7); G-4 confirmed already covered by
  `seed_synthetic.php`; **compat symlinks removed** — root `tools/`, `tests/`,
  `simulations/`, `docker/dev` deleted, every caller switched to canonical
  `dev_and_test/...` paths (`integrations.php`, `e2e_rbac.sh`, tools/tests,
  scripts, docs; no broken symlinks).
- **Content (Phase 4.0 / M-6):** 9 deterministic WebP test posters
  (`app/media/movies/posters/`, `generate_test_posters.py`), seed
  `app/sql/08_seed_media_and_test.sql` (films 100–108, screenings 200–217,
  Master Admin `admin@ki-cinehaus.local`), `poster.php` accepts the plural
  folder, `test_credentials.md` §8.1.
- **Decisions:** `docs/02_architecture_and_design/ADR-001-mail-stack.md` written
  (status PROPOSED — M-8/M-9 stay blocked until the owner decides).
- **Open:** Phase 3.0 LDAP live audit (host-gated), Phase 4.1/4.2 (M-5, M4),
  Phase 5 (mail), Phase 6 (i18n, M5 tests, chat intents, webhooks, Lite, upload
  whitelist, hall chip). PHP/Docker runtime gates open on this host — runbook in
  `IMPLEMENTATION_STATUS.md`.
- **Verification this wave (static only):** 85 unittests green, `code_audit.py`
  exit 0, `py_compile`/`bash -n` clean; `php -l`/PHPStan/DB/smoke/E2E = host gates.
- **Wave 2 (same day, Stage 2 ACT):** WP-4.1 film catalog expansion — 16 verified
  real films (IDs 109–124: 9 running Mar–Nov 2026 + 7 upcoming 2027), 5 new
  franchises (6–10: Star Wars, Pirates of the Caribbean, Toy Story, The Hunger
  Games, Spider-Man), 10 archive completions (125–134), 18 screenings (300–317),
  `CastCrew` migration 09 (+down) and 5 personalities with DE/EN fallback
  (`includes/personalities.php`), archive filter `person=`, film/special surface,
  API `persoenlichkeiten` (openapi 1.8.0). WP-4.2 M4 ratings & reviews — guarded
  `gaestebuch.Status`/`UQ_Gaestebuch_UserFilm`/`IDX_Gaestebuch_Film_Status`,
  login-only 1–5-star upsert (`pending`), moderation in `admin_guestbook`,
  approved-only aggregates on film + program, API `film_ratings`, GDPR
  anonymisation. Phase 6 — chat `aktion` intents (H-9), `WebhookQueue` +
  `film_geaendert`/`reservierung_storniert` (M-2), GD upload hardening (M-4),
  CINEHAUS Lite doc+registry (M-1), `tmdb_client.php` (M-7); M-3 confirmed
  already implemented. **Verification:** 120 unittests green, code_audit exit 0;
  full report: `docs/01_project_topics/FINAL_VERIFICATION_REPORT_REV46.md`.

## 3z.1. Rev. 48 — No provider/model presets · embedding strictly for RAG (17.12.2026)

Client order (bug report): "User should enter provider and model themselves — nothing
should be preset in the system" + "embedding model is only needed for knowledge
base/RAG, not for the connection".

- **No preset values in Admin → AI anymore:** `ki_endpoint` and `ki_modell` are empty
  by default and no longer `required` in the form; the operator enters provider and
  model themselves. The provider preset is an optional helper only (selecting it
  just fills the endpoint field); `ki_provider_preset` is saved on submit and
  defaults to `benutzerdefiniert`. Removed hardcoded defaults: `ki_post()` no longer
  falls back to `http://localhost:11434/v1`, `ki_chat()` no longer falls back to
  `qwen4-35b-a2b`. The dead helper `ki_provider_default_endpoint()` was removed.
- **No fallback from embedding model to chat model anymore:** `ki_embedding()`
  throws a clear `RuntimeException` when `ki_embedding_modell` is empty (Rev. 11
  silently used `ki_modell` → HTTP 400). `rag_artikel_indexieren()` keeps its
  explicit gate; the dead `ki_modell` fallback in `rag.php` was removed.
- **Embedding model is ONLY needed for knowledge base/RAG:** chat and the
  connection test (`/models`) work without an embedding model. The admin banner
  for a missing embedding model is now `ch-alert--info` (not error) and states
  that chat/connection test are unaffected.
- **Validation loosened:** an endpoint must be a valid URL only when non-empty;
  an empty model no longer blocks saving (partial configuration allowed).
- **Seeds & env templates cleaned:** `app/sql/cinehausdb.sql` no longer presets
  `ki_endpoint`/`ki_modell` (both empty); the `.env.example` templates no longer
  set `KINO_LLM_MODEL=local-model`; `LlmBridge` now resolves the model DB-first
  (Admin → AI wins over `KINO_LLM_MODEL`) and returns a structured error when the
  model is empty instead of silently using `local-model`.
- **PHP 8.5 deprecation fixed:** removed no-op `curl_close()` calls in
  `app/includes/ai.php` and `app/includes/llm_bridge.php` (deprecated since
  PHP 8.5, no effect since PHP 8.0).
- **Applied on the dev database (17.12.2026):** `ki_endpoint=http://localhost:1234/v1`,
  `ki_modell=google/gemma-4-e2b`, `ki_embedding_modell=text-embedding-nomic-embed-text-v1.5`,
  `ki_provider_preset=lmstudio`; 11 active articles re-indexed → 11 `KiChunk`
  rows, `KiLog` without errors, `ki_verbindung_testen()` → 10 models reachable.
  Note: the LM Studio desktop server binds `127.0.0.1:1234` only; containers
  reach it via the `host.docker.internal` gateway → run LM Studio with
  `lms server start --bind 0.0.0.0` (or enable "serve on local network") or
  keep a `socat TCP-LISTEN:1234,bind=172.17.0.1 → 127.0.0.1:1234` forwarder.
- **Docs updated:** `docs/03_guides/GUIDE_Test_Environment.md` §4b,
  `docs/03_guides/GUIDE_Production.md` §D,
  `docs/02_architecture_and_design/01_system_overview.md` §2/§4,
  `docs/flach/AI_INTEGRATION_GUIDE.md` §1,
  `docs/guidelines/SYSTEM_INFRASTRUCTURE.md` (AI table),
  `docs/02_architecture_and_design/improvement_architecture_security.md` §6.

| File | Change |
|---|---|
| `app/includes/ai.php` | no default endpoint/model; explicit errors for empty chat model / embedding model; `ki_provider_default_endpoint()` removed; docblocks |
| `app/includes/rag.php` | fallback to `ki_modell` removed; docblock |
| `app/views/admin_ai.php` | inputs no longer prefilled/required; preset defaults to `benutzerdefiniert`; info banner |
| `app/views/admin_knowledge.php` | hint text updated (embedding model required, no "empty = chat model") |
| `app/controllers/admin_ai.php` | endpoint/model optional; `ki_provider_preset` stored; docblock |
| `app/includes/llm_bridge.php` | model DB-first (Admin → AI wins over `KINO_LLM_MODEL`); no `'local-model'` default; empty model → structured error |
| `app/sql/cinehausdb.sql` | seed no longer presets `ki_endpoint`/`ki_modell` (both `''`); `ki_embedding_modell` description updated |
| `.env.example`, `dev_and_test/docker_dev/.env.example` | `KINO_LLM_MODEL` empty (no `local-model` preset) |
| `docs/03_guides/GUIDE_Production.md`, `docs/flach/AI_INTEGRATION_GUIDE.md` | "nothing is preset" + embedding-for-RAG note |

## 3z.3. Rev. 58 — KI-Verbindungstest: „HTTP 0" diagnostizierbar (20.12.2026)

Report: Admin-Interface → KI → „Verbindung testen" meldet
*„Fehler: Nicht erreichbar (HTTP 0). Endpoint und ggf. Env-Key prüfen."*,
obwohl LM Studio läuft und Modelle geladen sind.

- **Ursache (live verifiziert):** `HTTP 0` = curl bekam gar keine HTTP-Antwort.
  LM Studio meldete `lms server status` → **„Server: OFF"** (Modelle `IDLE`),
  auf dem Host lauschte nichts auf `:1234`; `cinehaus-web` löste
  `host.docker.internal` → `172.17.0.1` auf, im Web-Log stand
  `Could not connect to server`. DB-Konfiguration war korrekt
  (`ki_endpoint=http://localhost:1234/v1` → normalisiert
  `http://host.docker.internal:1234/v1`, `ki_modell=google/gemma-4-e2b`).
- **Fix Host (einmalig, nicht im Repo):** `lms server start --port 1234` +
  `socat TCP-LISTEN:1234,bind=172.17.0.1,reuseaddr,fork TCP:127.0.0.1:1234`
  (kein LAN-Exposure). Danach: `ki_verbindung_testen()` →
  `OK – 10 Modell(e) am Endpoint verfügbar.`
- **Fix Code:** `ki_verbindung_testen()` nennt bei Fehlern die geprüfte
  (normalisierte) URL, die Curl-Meldung und drei Prüfschritte
  (Runtime/HTTP-Server gestartet? Endpoint/Port? Container→Host-Pfad?).
- **Neu:** `dev_and_test/tools_dev/lmstudio_bridge.sh` (Host-Helfer, idempotent:
  startet LM-Studio-Server + socat-Brücke, `--status` / `--stop`).
- **Docs:** `docs/flach/AI_INTEGRATION_GUIDE.md` §1 (Abschnitt „Host runtime
  (local): HTTP 0").

| File | Change |
|---|---|
| `app/includes/ai.php` | `ki_verbindung_testen()`: URL + Curl-Fehler + Prüfschritte in der Meldung |
| `dev_and_test/tools_dev/lmstudio_bridge.sh` | neu: LM-Studio-Server + Docker-Bridge (Host) |
| `docs/flach/AI_INTEGRATION_GUIDE.md` | Troubleshooting-Abschnitt „HTTP 0" |

## 3z.2. Rev. 49 — Mailcow komplett entfernt (17.12.2026)

Owner decision (ADR-001): **Option C — retire Mailcow, complete removal** from code,
config, tests and active docs.

- **Stack/Control Center (Python):** Mailcow row removed from `stack_registry.json`;
  `stack_model.plan()` has no `mailcow` bucket anymore, `integrations_flags()` no
  longer emits `mailcow`; `stack_executor.py` lost `_mailcow_dir`/`mailcow_dir`/
  `MAILCOW_MISSING`, `MAILCOW_DIR` planning, start/stop branches and `stop_mailcow`;
  `cinehaus_control_gui.py` has no mailcow row/status/probe/log paths;
  `docker_proxy.py` has no `mailcow_ui` check and no `mailcow` container group.
  Tests updated (`test_stack_model.py`; MailcowPlanTest removed from
  `test_stack_executor.py`) → 115 tests OK.
- **Webapp (PHP):** `iam_sync.php --mailcow` and `iam_mailcow*()` removed; LDAP
  client `gruppenMitglieder()` removed; integration doc lists cleaned; admin texts
  (SMTP / Nextcloud) no longer mention Mailcow; `cinehausdb.sql` description updated.
- **Dev stack/LDAP:** `svc_mailcow` + `LDAP_MAILCOW_BIND_PASS` removed from LDAP
  templates (generated LDIF re-rendered); `dev_and_test/docker_dev/mailcow/`
  deleted; `.env`/`.env.example` Mailcow keys removed; `seed_infra.sh` mailbox
  seeding removed; compose/preflight/simctl/e2e comments cleaned.
- **Docs:** ADR-001 ACCEPTED (Option C); `requirement_mailcow_evaluation.md` DONE;
  `requirement_stalwart_mail_server.md` + `requirement_webmail_client_integration.md`
  updated; README/ROADMAP/AGENT/test_credentials/docs/README/flach/guidelines/
  finops/SYSTEM_INFRASTRUCTURE updated. Historical Rev. 32–41 reports stay as
  records.

| File | Change |
|---|---|
| `dev_and_test/tools_dev/stack_registry.json` | mailcow row removed |
| `dev_and_test/tools_dev/stack_model.py` | no `mailcow` plan bucket/flag |
| `dev_and_test/tools_dev/stack_executor.py` | all `MAILCOW_DIR` logic removed |
| `dev_and_test/tools_dev/cinehaus_control_gui.py` | mailcow row/status/probe/log code removed |
| `dev_and_test/tools_dev/docker_proxy.py` | mailcow connection test/container group removed |
| `dev_and_test/tests/test_stack_model.py`, `test_stack_executor.py` | mailcow tests removed/adapted |
| `app/cli/iam_sync.php`, `app/includes/iam_sync_lib.php` | `--mailcow`, `iam_mailcow*()` removed |
| `app/includes/ldap_client.php` | `gruppenMitglieder()` removed |
| `app/views/admin_system.php`, `admin_nextcloud.php`, `app/sql/cinehausdb.sql` | Mailcow wording removed |
| `dev_and_test/docker_dev/.env(.example)`, `bin/ldap-render.sh`, `ldap/templates/*.tpl` | `svc_mailcow`/`MAILCOW_*` removed |
| `dev_and_test/docker_dev/mailcow/` | deleted |
| `dev_and_test/tools_dev/seed_infra.sh`, compose/preflight/simctl/e2e comments | cleaned |
| docs (ADR-001, requirements, README, ROADMAP, ...) | updated |

---

## 3z.4. Rev. 70 — repository cleanup, POS receipts modal, clean-install split (21.12.2026)

- **English standardization wave:** German files renamed with all references updated
  (`admin_films_archive` route + `admin_films_archiv` legacy alias, `reset_password.php`,
  `_pos_receipts_modal.php`, `_accounting_bookings.php`, `_accounting_members.php`,
  `member/receipts.php` tab `receipts`, `00_setup_db_and_users.sql`, `01_seed_accounts.sql`);
  33 `Seite` enum cases renamed to English in `app/index.php`; `$snackTeile` → `$snackParts`.
  Map + deferred German identifiers: `docs/guidelines/LANGUAGE_IDENTITY_MAP.md`.
- **POS receipts modal (Slice 1):** `.ch-modal__dialog.ch-pos-belege` widened
  `min(620px)` → `min(960px)`; nowrap classes for time/amount/payment/change;
  table `min-width: 760px`; header nowrap — fixes the wrapped vertical text stacks
  seen in the receipts modal screenshot.
- **Two-mode initialisation:** `app/cli/install_clean.php` (Mode A: schema without
  demo/test seeds + initial website admin from `.env`); `.env.example` gains
  `KINO_ADMIN_LOGIN` / `KINO_ADMIN_PASSWORD` + optional `KINO_DB_ROOT_USER/PASS`.
  Mode B (Dev/Test seed bundle) documented in `docs/setup/seed_dev_test.md`.
- **Docs:** `docs/setup/quick_start.md`, `docs/setup/seed_dev_test.md`,
  `docs/operations/production_runbook.md`, `docs/operations/initial_configuration.md`
  updated; `OPEN_TOPICS_STATUS.md` Rev. 70 wave (OT-006…OT-009).
- **Gates:** static reference sweeps + Python compile clean; PHP lint / DB smoke /
  browser render UNVERIFIED (no php/MariaDB/browser in the sandbox).

---

## Rev. 72 pointer (Dec 22, 2026)

This document is the Rev. 11 takeover snapshot and stays unchanged. The latest
wave — **Rev. 72 Slices 1–7** (POS payment fixes, Externe Portale / Externe
Services, LDAP SSO bridge, luxury UI layer, interactive statistics, expanded
accounting) — is fully documented in `development_history.md` §6 and
`BUG_FIX_LOG.md`.

---

## Rev. 73 — Time Tracking, Accounting Export, External Accounting Config, Collapsible UI (Dec 22, 2026)

**Vertical slices (all code-side, statically verified; PHP lint/DB smoke pending in container):**

| Slice | Scope | Files |
|---|---|---|
| 1 | DB schema + permissions | `app/sql/cinehausdb.sql` (tables `MitarbeiterZeiterfassung`, `ZeiterfassungPause`; config keys `accounting_*` default OFF; `RolleRecht` seeds `timetracking.view/manage`, `accounting.export`), `app/includes/auth.php` (`seiten_recht_map`: `admin_time_tracking` → `timetracking.view`, `admin_accounting_config` → `accounting.manage`) |
| 2 | Time tracking backend | **new** `app/includes/time_tracking.php` (clock in/out, break start/end, net hours, entries, staff selector; local + LDAP via `Quelle`/`AuthQuelle`; never throws), **new** `app/controllers/admin_time_tracking.php`, **new** `app/pages/admin_time_tracking.php` |
| 3 | Time tracking UI | **new** `app/views/admin_time_tracking.php` (self-service + manage view, KPIs, filters), **new** `app/views/_timetracking_profile.php` (per-employee block), `app/controllers/admin_employees.php` + `app/views/admin_employees.php` (profile data + section) |
| 4 | Accounting extension | `app/controllers/admin_accounting.php` (time log data + export dispatch `timelogs_csv`, `timelogs_json`, `timelogs_datev_xml`), **new** `app/includes/accounting_timelog_export.php` (exporter module, keeps the controller < 350 lines), **new** `app/views/_accounting_timelogs.php`, `app/views/admin_accounting.php` (section include) |
| 5 | Admin accounting config | **new** `app/controllers/admin_accounting_config.php`, **new** `app/pages/admin_accounting_config.php`, **new** `app/views/admin_accounting_config.php` (feature toggle default OFF, API URL/endpoint, encrypted API key via `includes/secrets.php`, export toggles, DATEV mapping JSON) |
| 6 | Collapsible navigation | `app/includes/admin_panel_shell.php` (nav groups default collapsed — `open` removed; `is-active` + localStorage persist unchanged; title map extended), `app/views/admin_panel.php` (standalone nav groups → `<details>`, content sections → `<details>`), `app/views/management.php` (content sections → `<details>`), `app/views/admin_employees.php` (directory details default collapsed) |
| 7 | Routing + docs | `app/index.php` (enum cases `AdminTimeTracking`, `AdminAccountingConfig` + titles + `$adminShellRoutes`), this section |

**New permissions:** `timetracking.view` (all 8 employee roles — self clock-in/out),
`timetracking.manage` (Theaterleitung 1 + Buchhaltung 8 + mgmt short-circuit),
`accounting.export` (Buchhaltung 8), `accounting.manage` (mgmt only).

**New routes:** `admin_time_tracking` (Management-Interface → group „Personal"),
`admin_accounting_config` (Admin-Interface → System & Einstellungen → „Externe Buchhaltung").

**Exports (accounting view):** CSV (`;`-separated, UTF-8 BOM, DATEV-compatible column
names: Personalnummer/Name/Datum/Beginn/Ende/PauseMinuten/Stunden/Projekt/Quelle),
JSON (`{"export":"zeiterfassung","erstellt":…,"eintraege":[…]}`), DATEV-compatible XML
(`<DATEVExport version="1.0" typ="Zeiterfassung">`). Manual import by accounting — no
automated DATEV push (feature toggle default OFF, core works standalone).

**Verification commands:**
```bash
php -l app/includes/time_tracking.php
php -l app/controllers/admin_time_tracking.php
php -l app/controllers/admin_accounting_config.php
php -l app/views/admin_time_tracking.php
php -l app/views/admin_accounting_config.php
bash dev_and_test/tests/quality_gate.sh
sudo mariadb -u root < app/sql/cinehausdb.sql
bash dev_and_test/tests/e2e_admin_shell.sh
python3 dev_and_test/tools_dev/code_audit.py
```

---

## Rev. 74 — DE→EN comment/docs translation audit + repo consolidation + effort estimate update (22.12.2026)

**Scope note (governance):** existing German DB table/column names and German function identifiers
remain **frozen** per `CODING_GUIDELINES.md` §1 and `LANGUAGE_AND_RBAC_GOVERNANCE.md` §2 (backward
compatibility). Only German **comments/docblocks** and German **documentation** are translated; UI
labels in `__t()`/quoted UI strings and admin (German by design) stay untouched.

**Slice A — German code-comment translation (COMPLETE):**
- Inventory: **177 PHP files / 1,331 distinct German comment lines** translated to English via 12 index-keyed batches applied with a comment-only replacer (preserves indentation; executable code never touched).
- Residual after pass: **2 benign lines** (English word "die"; hall colour names `Grün/Gelb/Orange/Türkis` / `Gold/Platin`) — frozen data, left as-is.
- Frozen UI strings (e.g. `Der Service ist derzeit nicht verfügbar…`) remain German by design. `code_audit.py` exit 0 after every batch.
- Seed translated fully earlier: `app/db.php` (header + docblocks/inline comments).

**Slice B — German documentation translation (key docs COMPLETE):**
- Translated 6 substantive German docs to English: `02_architecture_and_design/10_frontend_backend_contract.md`, `01_project_topics/99_Unsort/03_Admin_KI_Cleanup.md`, `01_project_topics/99_Unsort/01_POS_Kassensystem_Redesign.md`, `01_project_topics/99_Unsort/02_Rechnungswesen_Kassenauswertung.md`, `03_guides/MIGRATION_RUNBOOK_REV66_SLICE1.md`, `04_status_and_history/rev66_vertical_slices_summary.md`.
- Remaining flagged docs (≈25) are German-by-design (`effort_estimate` chapter 9 per client order Rev. 37, `finops/ledger.md` budget header) or large planning docs tracked in the handoff snapshot.

**Slice C — repository audit / consolidation:**
- Audited the tree (1,847 files excluding `.git`/`node_modules`/`__pycache__`): active docs live under `docs/01_project_topics/`, `docs/02_architecture_and_design/`, `docs/03_guides/`, `docs/04_status_and_history/`, `docs/flach/`, `docs/setup/`, `docs/guidelines/`, `docs/finops/`; superseded content is already quarantined under `docs/01_project_topics/09_Testing_QA_and_Operations/archive/` (multi-batch, dated). No structural deletion performed in this session (no git; destructive removals need a stakeholder pass).
- `code_audit.py` baseline stays clean (`clean – baseline-tolerated`, exit 0).

**Slice D — Dev/Test Docker verification (VERIFIED via host-spawn, 22.12.2026):**
- Host reached through the Flatpak helper `host-spawn` (Docker 29.1.3, PHP 8.5.4, mariadb, node). Dev stack `cinehaus-dev` (11 services) healthy (`cinehaus-web`/`cinehaus-db` etc.).
- **Quality gate** `quality_gate.sh` → GRÜN (exit 0): php -l 322 files, bash -n, py_compile, code_audit clean; PHPStan WARN (no phar).
- **Migration** `app/sql/cinehausdb.sql` imported idempotently as root → exit 0 (`cinehausdb.sql OK (Rev. 73)`).
- **Smoke** `smoke.sh http://localhost:8081` → 59 OK, 0 errors (dev-stack DB creds). **Unit tests** 255 OK (skipped 2). **api_smoke.php** JSON 200. **e2e_admin_shell** 23/0, **e2e_core_only** 21/0, **e2e_rbac** 32/0, **e2e_g802_guards** 5/0, **e2e_rev16/23/32** exit 0, **health_probe** OK, **checkout_chain_test** GRÜN, **ki_mock_test** GRÜN, **api_bruteforce_test** GRÜN.
- **Fixes applied during verification** (logged in `BUG_FIX_LOG.md`): `api_smoke.php` path + header token, `api_probe.php` header token, `e2e_admin_shell.sh` standalone-POS marker, `rbac_matrix.csv` kasse@admin_pos → 200. Precondition-gated tests verified under their precondition and restored (`integrations.json`, `comfyui_provider`).

**Slice E — effort estimate:** chapter 16 added to `docs/04_status_and_history/effort_estimate_ai_vs_developers.md` (PLAN/ACT split + measured ledger reconciliation).

## Rev. 80 — Admin/Management/Membership/Time Tracking/POS Refactor (Dec 22, 2026)

- **Admin-Interface:** "Externe Buchhaltung" merged into "Externe Services" as a collapsed
  accordion sub-section (6 `<details>`, default collapsed; sync trigger, DATEV mapping, service
  logs). POS `simulator_mode` bug fixed — normalized `deaktiviert|dev|aktiviert`, legacy migration
  and explicit write-error feedback. Role selection grid `.ch-grid--roles` full-width responsive.
- **Management-Interface:** Buchungen/Rechnungswesen sortable (datum/betrag/status/zahlungsart/
  quelle), groupable (periode|zahlart accordion), CSV/JSON/DATEV exports; all sections
  collapsible. Zeiterfassung nav entry removed (route stays for accounting context).
- **Mein Konto:** tabbed interface (Profil + Zahlungsmethoden, Buchungen & Reservierungen,
  CINEHAUS-Mitgliederprogramm kunde-only, Mitarbeiterrabatte + Zeiterfassung staff-only with
  Tag/Woche/Monat/Jahr); `Benutzer.Zahlungsinfo` guarded ALTER; "Sitzpräferenz speichern" removed.
- **Mein CineClub:** strict active-membership gate (`requireCineClub()`), nav link hidden for
  non-members; Gruppenkino tab removed.
- **Gruppenkino:** public route `?seite=gruppenkino` (guest session code / logged-in join+pay /
  POS redemption) + public nav entry.
- **Kassensystem:** collapsible film-select bar (`<details id="pos-filmselect-toggle">`).
- Details: `docs/04_status_and_history/development_history.md` §Rev. 80.

## Rev. 81 — Navigation cleanup + POS configuration persistence fix (Dec 22, 2026)

- **Navigation:** Gruppenkino link removed from the public main navigation (feature on hold;
  the public route `?seite=gruppenkino` stays registered and reachable by direct URL).
- **Kassensystem:** POS configuration (and receipt layout) can be saved again — `app/cache/`
  ships with the repo (`app/cache/.gitkeep`), runtime JSON is gitignored, the `Dockerfile`
  creates + chowns the directory, the local checkout needs `chmod 0777 app/cache`. The
  controller now checks `is_writable()` and logs the real path on failure.
- **Design:** CSS chain is versioned per file (`includes/assets.php` → `css_links()` with
  `?v=filemtime`) instead of the pinned `@import …?v=72` — the wrongly cached `components.css`
  left the new "Mein Konto" tab bar (`.ch-tabs`) unstyled. `tokens.css` now sets `color-scheme`
  per theme (light/dark) so native date-picker/select controls match.
- **Gruppenkino in Mein Konto (erweitert):** new account tab `gruppenkino`
  (`?seite=account&tab=gruppenkino`) — per-group `<details>` cards (screening, share/open/total,
  participants, reserved seats, join code), collapsible create/join forms, extended actions
  `gruppe_verlassen` + `gruppe_stornieren` (`includes/account_gruppenkino.php`). Public route
  `?seite=gruppenkino` redirects logged-in users to the tab (guest flow stays public).
- **Buchungen & Reservierungen:** everything collapsible — section `<details>` per block, one
  `<details>` per booking, plus a "Gruppenbuchungen (Gruppenkino)" block.
- **LDAP (Externe Services):** container/env auto-config stays the default (`LDAP_HOST`,
  `LDAP_PORT`, `LDAP_BASE_DN`, `LDAP_BIND_DN`, `LDAP_BIND_PASS`, `LDAP_MAIL_DOMAIN`), but the
  connection can now be configured manually in the admin UI (`includes/ldap_config.php`:
  `ldap_konfig()` manual > env, `ldap_ist_aktiv()` tri-state auto/on/off, bind password
  encrypted). LDAP section gets an effective-value table, a connection test and the manual form
  (`views/_admin_nextcloud_ldap.php`, actions `ldap_konfiguration_speichern` / `ldap_test`).
- **Kinoplan (Management):** sort control at the top — `sort` (Datum/Uhrzeit/Saal/Film/Special)
  + `dir` (asc/desc) in the filter bar, whitelisted in `includes/schedule_helpers.php`, part of
  the schedule cache key; multi-hall badges alphabetical.
- **Externe Systeme (Management):** `${NEXTCLOUD_URL}` now falls back to the `Konfiguration`
  key `nextcloud_url` (env → config), so the link resolves to a working „Öffnen ↗" button;
  missing variable is named; cross-links to „Externe Services konfigurieren" (mgmt) and
  „Externe Portale öffnen" (LDAP accounts).
- Details: `docs/04_status_and_history/development_history.md` §Rev. 81.


## Rev. 84 — CineHouse Enterprise Expansion (2026-12-24)

Implemented S0–S6 + docs sync (S7): CineHouse brand layer (`cinehouse.css`, `reveal.js`, brand
mark icon, obsidian canvas `#090A0F`/`#12141D`, crimson→amber brand gradient, champagne
`.ch-scope-lux` scopes); public gastronomy & bar pages (`gastronomie`/`restaurant`, `bar`/
`lounge-bar`) with showtime-synced reservations, occupancy meter and queue-free pre-orders;
halls 10–15 (`club` enum); workforce extensions (mandatory break rule, shift zones + coverage,
`payroll_rules.php` surcharges/tips/cost centers in CSV/DATEV + payroll CLI); dev/sim isolation
(`AccountMode`/`RecordMode`, env banner, prod-only exports, sim payment guard, `admin_floors`);
Nextcloud Talk page (flag `talk`, graceful fallback) and the RBAC-scoped management AI
(`admin_ai_chat`, `WikiArtikel.Visibility` filter). Enum routes now 87; schema 77 tables.
Static gates: 87 Rev. 84 tests + 56 Rev. 83 tests OK, `code_audit` clean, php lint 413 files OK.
Runtime gates (schema import, smoke/e2e) remain operator steps on the Dev host.
Details: `docs/01_project_topics/00_OPEN_TOPICS/Rev84_CineHouse_Expansion/09_COMPLETION_REPORT.md`.

## Rev. 85 (2026-12-24) — CineHaus IAM / i18n / Integration Hub
- Two-tier LDAP (6 departments, 60 bilingual roles, 253 accounts), permission union engine (roles ∪ departments).
- Guarded schema: 12 new tables + bilingual ALTERs; i18n dictionary + localized_field + global switcher.
- IntegrationOrchestrator + 5 sync adapters; hall-tech guard; IMDb dataset + instant search endpoint `seite=api_rev85`.
- Max-size seeds: 500 customers + 100 orgs, 400 F&B, 400 movies+IMDb, 60 fan-shop, 20 news, 12 events.
- Admin pages: admin_iam/services/fanshop/templates/halltech/imdb/organizations + public fanshop.
- Wave: docs/01_project_topics/00_OPEN_TOPICS/Rev85_CineHaus_IAM_i18n_Integration/.
