# 02 — SOFTWARE ARCHITECTURE, REPOSITORY STRUCTURE & BUG AUDIT

> **Roles:** *Lead Senior Software Engineer & Architect* + *Structure Analyst*
> **Codebase:** PHP 8.5 (no framework, no Composer, no bundler) · MariaDB 11.4 (`cinemagsys`) · Apache mod_php
> **Date:** 2026-12-19 · **HEAD:** `65809c2` · **Method:** full read of the booking/auth/API/CLI chains + repo-wide greps; runtime items `UNVERIFIED (host gate)`.

---

## 0. Remediation status — Rev. 52 (2026-12-20, executed in the live Docker stack)

| ID | Status | Runtime / static evidence after the fix |
|---|---|---|
| **B-01** | ✅ FIXED | `views/seats.php` now posts `screening` / `modus=combo` / `seats` (form action carries `modus=combo`). Before: browser-equivalent POST (`screening=50`, `sitze=1-1`, `modus=kombi`) → HTTP 200 + *"Bitte mindestens einen Sitz im Plan auswählen."*, **0** rows. After: `e2e_booking_form.sh` → `POST booking form HTTP 200 – Reservierung gespeichert` |
| **B-02** | ✅ FIXED — **blast radius corrected** | The predicted HTTP 500s were **not reproducible**: `archive_filters.php:62-64,130-133` and `personalities.php` (`Never throws: missing tables return an empty list`) catch `Throwable`. Live before: `?seite=archive` 200, API `persoenlichkeiten` → `{"persoenlichkeiten":[]}`, `?seite=film&film=10` 200. Real damage = **silent empty data** + schema drift. Fix: guarded DDL+seeds of `03`/`09` merged into `cinehausdb.sql` (now 1950 lines, all `CREATE TABLE IF NOT EXISTS`, `ADD COLUMN IF NOT EXISTS`, `information_schema`-guarded indexes/FKs); import executed **twice** on the live DB = no-op; 35 → **39 tables**; API `persoenlichkeiten` now returns George Lucas et al. |
| **B-03** | ✅ FIXED | SQL proof of the defect: `'B-2026-00042' LIKE CONCAT('B-2026','-','2026','-%')` → **0**; single-year pattern → **1**; `MAX(SUBSTRING(BuchungsNummer,-5))` with the double-year predicate → **0** while the correct series was already at **30274**. Fix: one year parameter, `SUBSTRING_INDEX(…,-1)` + `REGEXP '^[0-9]+$'`, retry exhausted ⇒ `RuntimeException` instead of `%05dX`/`random_int`. Live: `B-2026-30275`, `…30276`; invoice `RE-2026-30240` (seed series ended at `RE-2026-30239`) |
| **B-06** | ✅ FIXED | live `?seite=chat_vorschlaege` → **200** `{"vorschlaege":["Was läuft heute?", …]}` (before: **404**, 10 068 B HTML) |
| **B-07** | ✅ FIXED — **root cause was deeper** | Audit assumed only a wrong host. Runtime: the simulators listen on **8081-8084** (`SIM_PORT`/`SIM_MAIL_HTTP`) while `simctl.sh` published `818x:818x` (nothing listening), and they ran on Docker's default `bridge` network while `web` sits in `ch_core`/`ch_edge`/`cinehaus_integration` → **no route at all** (every probe `000`, incl. `host.docker.internal`). Fix: `simulator_basis_url()` in `includes/integrations.php`, provider table `8081/8082/8083` + host ports `8181/8182/8183`, `simctl.sh` `-p 818x:808x --network cinehaus_integration`. Verified: `web → cinehaus-sim-paypal:8081` reachable, host `localhost:8181` reachable, `mail_einstellungen()['sim_url'] = http://cinehaus-sim-mail:8084` |
| **B-04** | ✅ FIXED | `(int)($e->errorInfo[1] ?? 0) === 1062` in `controllers/seats.php` + `cli/seed_test_data.php`; live parallel race: HTTP **200/200**, exactly one `Reservierung gespeichert`, one `… ist bei dieser Vorstellung schon belegt` |
| **B-05** | ✅ FIXED | loop var → `$belegteZeile` (`controllers/seats.php:154,316`); static guard asserts exactly one `$b =` assignment |
| **B-10** | ✅ FIXED | `mail_via_simulation()` sends `anlagen[]` (+ legacy single fields); simulator stores the list. Live mail: `anlagen= 2 ['Buchungsbestaetigung.pdf', 'Rechnung_RE-2026-30240.pdf']` |
| **B-14** | ✅ FIXED | prod vhost: `X-Frame-Options SAMEORIGIN`, CSP `frame-ancestors 'self'`, YouTube `frame-src` removed (matches `security.php:36`) |
| **B-16** | ✅ FIXED | `controllers/login.php`: `ORDER BY (Email = ?) DESC, ID_Benutzer LIMIT 1` |
| **B-19** | ✅ FIXED | prod compose: `stalwart_data:/var/lib/stalwart` + `stalwart_config:/etc/stalwart` (dev parity; dev volume already 78 MB there) |
| **B-08** | ⏳ OPEN (policy: stay gated) | Live DB: `zahlung_anbieter=keine`, `zahlung_modus=simulation` → adapters inert. Owner decision #2 adopted: keep gated until the approve/capture + refund flow (F-04) ships |
| **B-09, B-11, B-12, B-13, B-15, B-17, B-18** | ⏳ OPEN | Phase P2 (specs unchanged) |
| **NEW N-01** | ✅ FIXED | Live dev DB lacked `WebhookQueue` (used by `webhooks.php:109,178,200,205` + `cli/webhook_cron.php`) → retry queue dead, silently swallowed (`webhooks.php:119`). Resolved by the idempotent re-import; `WebhookQueue` now present (39 tables) |
| **NEW N-03** | ✅ FIXED | see B-07 (network + port contract) |

**New regression tests added** (`dev_and_test/tests/`): `test_booking_contract_static.py`, `test_numbers_static.py`, `test_schema_completeness.py`, `e2e_booking_form.sh`.

## 1. Architecture map (verified)

```
kino/index.php (279 ln)      Front controller: backed enum Seite (49 routes) + German alias map,
                             route_guard() BEFORE any output, ob_start, admin-shell embedding
kino/pages/ (51)             thin delegators (18-line include include)
kino/controllers/ (50)       logic/state; kino/views/ (49) pure output (scope = caller)
kino/includes/ (38)          auth/RBAC, security, i18n, integrations, payments, mail, receipt, pdf,
                             ai/rag/llm_bridge/image_bridge, ldap/nextcloud/docker clients,
                             poster, rss, members, voucher, webhooks, gallery, stats
kino/db.php (144 ln)         PDO singleton, e(), csrf_token/verify, seite(), konfiguration(), icon()
kino/config.php (49 ln)      .env loader (real env vars win), zero hardcoded secrets
kino/api/index.php (609 ln)  stateless REST v1: token auth, lockout, rate limit, 25 distinct endpoints
kino/api/ai.php (177 ln)     POST concierge (LlmBridge), idempotency key, IP rate limit
kino/cli/ (24) + kino/tools/ seeders, backup, gdpr, prune, iam_sync, generators
dev_and_test/                docker_containers (10 services), tools_dev (GUI/proxy/stack model/audit),
                             tests (10 static py + shell + PHP), simulations (4 mock servers), e2e
```

**Verdict:** the architecture is fundamentally sound. The failures are **contract drift, schema drift and a verification blind spot** — not structural rot.

## 2. What is demonstrably good (keep, do not touch)

- **Fail-closed RBAC:** `route_guard()` (`includes/auth.php:344-362`) runs before any output; unregistered `admin_*` routes are denied; `seiten_recht_map()` (`:188-220`) is the single source; grep verified every `admin_*.php` controller additionally guards itself, every controller with POST calls `csrf_verify()` and no raw superglobal is echoed.
- **Role hierarchy** `kunde ⊂ mitarbeiter ⊂ mgmt` (`auth.php:153-163`) + fine-grained `hat_recht()` (`:251-261`).
- **Sessions:** httponly + SameSite=Lax + proxy-aware Secure (`auth.php:43-98`), fixation protection via `session_regenerate_id(true)` on login (`:441`).
- **API:** lockout before token compare (`api/index.php:133-158`), per-IP rate limit (`:188-200`), audit, error envelope `{error:{code,message}}` + legacy keys (`:58-65`).
- **Booking:** server-side price truth (`controllers/seats.php:124-209`), voucher redemption inside the transaction with status-conditioned UPDATE (`includes/voucher.php:139-150`), UNIQUE-seat DB constraint.
- **Integration contract:** `integration_enabled()` json → env → OFF (`includes/integrations.php`); clients return `{ok,data,error}` and never throw; `MailOutbox` queue + webhook retry with backoff (`includes/webhooks.php:97-216`).
- **AI:** provider registry (`ai.php:116-158`), mock mode (`ki_mock_aktiv()`), Docker-aware endpoint rewrite (`ai.php:63-79`).
- **Zero** `TODO/FIXME`, **zero** `echo $_GET`, **zero** mysqli/`bind_param` callers (`db.php:7-10`).

---

## 3. Repository structure & dependency graph (Structure Analyst)

### 3.1 Tracked junk and ignore gaps (verified `git ls-files`)

| Path | Issue |
|---|---|
| `Films` | 0-byte orphan, tracked |
| `cinehaus_control_gui.py`, `stalwart_service.py` (root) | Stalwart panel violates the Rev-46 `dev_and_test/` rule; root GUI shares the filename of the *other* `dev_and_test/tools_dev/cinehaus_control_gui.py` |
| `docker-compose.yml.bak`, `dev_and_test/docker_containers/docker-compose.yml.bak`, `dev_and_test/tools_dev/stack_registry.json.bak` | tracked backups |
| `dev_and_test/docker_containers/ldap/acl/olcAccess-backup-20261217-230049.ldif` | tracked LDAP ACL backup |
| `kino/config.php` | tracked AND listed in `.gitignore:15` — contradictory |
| `test_credentials.md` | gitignored (`.gitignore:13`), untracked — contradicts README/AGENT (D-04) |
| `data/`, `config/*.json`, `kino/cache/` | **not gitignored**: prod Stalwart volume, Stalwart SMTP password JSON (`stalwart_service.py:53,75`), RSS cache (`rss.php:115-117`) |
| `__pycache__/` | present in tree (ignored ✔) |

### 3.2 Taxonomy
- `docs/` fragmentation: `00_PROJECT_TEMPLATES/`, `01_project_topics/` (typo), `flach/`, `guidelines/`, `legacy/`, `01_project_topics/09_Testing_QA_and_Operations/archive/…`; 3 divergent template copies; path typos `old requset`, `rcode_capture-code-implementer`, `finel_prozese_plaung`, `audit_Planung_dodu`, `closet_finale`, `_project_projekt_manahmet tempalet` (trailing space).
- Asset sprawl: `kino/media/poster/` (88 files, canonical), `kino/assets/img/poster/` (1 duplicate), `kino/assets/img/posters/` (9 test WebPs); `assets/img/hall/` (2 PNGs) vs `assets/img/halls/` (9 SVGs).
- `kino/sql/`: 15 files vs the "ONE SQL file" rule (B-02 shows the numbered files are functionally required).

### 3.3 Dependency graph
- Acyclic: `db.php` ← `includes/*` ← `controllers/*` ← `pages/*` ← `index.php`; views receive controller scope (`phpstan.neon:25-28` documents it).
- **Audit-scope blind spot:** `dev_and_test/tools_dev/code_audit.py:34-54` scans 19 PHP files incl. `kino/pages/{admin_containers,admin_nextcloud,admin_employees,login}.php` — now ~18-line delegators. `controllers/*.php` (50 files) and `views/*.php` are never audited → the gate reports "clean" while B-01…B-03 exist.
- **Dead UI target:** `docker_proxy.py:49,64` still targets `coturn` (service removed Rev 51) → `admin_containers` shows a permanently `not_found` row (D-19).

---

## 4. Bug register — CRITICAL (P1)

### B-01 🔴 Booking form ↔ controller contract broken (interactive seat booking cannot succeed)
| Where | Line | What |
|---|---|---|
| `kino/views/seats.php` | `:91` | posts `name="sitze"` (hidden field filled by `assets/js/seats.js:16`) |
| `kino/controllers/seats.php` | `:109` | reads `$_POST['seats']` → always empty → every POST fails with "Bitte mindestens einen Sitz im Plan auswählen." |
| `kino/views/seats.php` | `:89` | posts `name="modus" value="kombi"` |
| `kino/controllers/seats.php` | `:24` | compares `=== 'combo'` → on POST combo mode is lost, snacks/voucher ignored, total recomputed tickets-only (**financial correctness bug**; GET entry `views/combo.php:50` uses `modus=combo`) |
| `kino/views/seats.php` | `:87` | posts unused `name="auffuehrung"` (controller resolves screening from the action URL GET param at `controllers/seats.php:27`) |

**Effect:** the primary revenue path (interactive seat + combo booking) is dead in the browser. Invisible to all existing tests: `smoke.sh` is GET-only; `dev_and_test/tests/checkout_chain_test.php:58-63` inserts the reservation by SQL and calls `beleg_nach_buchung()` — it never submits the form.
**Fix (2 files, 3 replacements):**
```php
// kino/views/seats.php
:87  <input type="hidden" name="screening" value="<?= $auffuehrungId ?>">
:89  <input type="hidden" name="modus" value="combo">
:91  <input type="hidden" name="seats" id="sitze-auswahl" value="">
```
(keep `id="sitze-auswahl"` — `seats.js:6` selects by id). **Acceptance:** new static contract test (`08` §4.1) green; host gate: POST with `seats=1-1` returns the success alert.

### B-02 🔴 Consolidated schema incomplete → fresh installs 500 on archive / film / personalities
- `kino/sql/cinehausdb.sql` contains **35** `CREATE TABLE`; grep for `FilmReihe|CastCrew` = **0**. Missing tables: `FilmReihe`, `CastCrew`, `FilmCastCrew`, `SpecialCastCrew` (only in `03_archive_migration.sql` / `09_castcrew_migration.sql`); missing `Film` columns `is_classic`, `series_id`, `series_order`, `Erscheinungsjahr`, `Regisseur`.
- Consumers: `includes/archive_filters.php:57,91-122` (`?seite=archive`, API `archiv`), `includes/personalities.php:51-104` (API `film`/`persoenlichkeiten`, film detail).
- Fresh-install importers load **only** `cinehausdb.sql`: README quickstart, `dev_and_test/docker_containers/initdb/05_cinehausdb.sh:29` (`SQL_FILE="/opt/cinehaus/sql/cinehausdb.sql"`), prod `docker-compose.yml:70`.
- README Rev 30/30.1 declares migrations "merged/deprecated/deleted" — false; `kino/cli/seed_all.php:33-34` still lists `01_seed_konten.sql` + `02_seed_bulk.sql` as prerequisites.
**Fix (owner decision required — two admissible paths):**
- **(a) recommended:** merge the guarded DDL of `03_archive_migration.sql` + `09_castcrew_migration.sql` into `cinehausdb.sql` (the `information_schema`-guarded ALTER pattern already exists at `cinehausdb.sql:1049-1074,1632-1640`), append `INSERT IGNORE` seeds for `FilmReihe`/`CastCrew`/links; archive the numbered files per the ONE-SQL policy.
- **(b)** formally adopt numbered migrations: add `kino/cli/migrate.php` + `SchemaVersion` table, import 01–10 in `initdb/05_cinehausdb.sh` and prod compose, update README/AGENT.
**Acceptance:** fresh import (host gate) then `SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME IN ('FilmReihe','CastCrew','FilmCastCrew','SpecialCastCrew')` = 4; `?seite=archive` → 200.

### B-03 🔴 Number generator: double-year LIKE → random suffixes, invoices not gapless
- `kino/includes/numbers.php:22-26`: pattern `CONCAT(?, '-', ?, '-%')` with args `[$prefix.'-'.$jahr, $jahr]` → `B-2026-2026-%`, never matches `B-2026-00042` → `MAX()` always 0 → candidates `00001…00005` collide after the first bookings → fallback `:69` / `:86` returns `%s-%s-%05dX` with `random_int(1,99999)`.
**Fix:**
```php
// kino/includes/numbers.php:21-27
$stmt = pdo()->prepare(
    "SELECT COALESCE(MAX(CAST(SUBSTRING(`$spalte`, -5) AS UNSIGNED)), 0) AS mx
       FROM `$tabelle` WHERE `$spalte` LIKE CONCAT(?, '-%')"
);
$stmt->execute([$prefix . '-' . $jahr]);
```
**Acceptance:** static test asserts the single-parameter pattern; host gate: 8 consecutive bookings → `B-YYYY-00001…00008`, no `X`. Gapless guarantee needs the transactional allocator (F-03, `09`).

---

## 5. Bug register — HIGH (P1/P2)

### B-04 🟠 Dead 1062 race handler → concurrent double-booking = HTTP 500 (prior B-2, still open)
`kino/controllers/seats.php:265` and `kino/cli/seed_test_data.php:280`: `if ($e->getCode() === 1062)`. For `pdo_mysql`, `getCode()` returns SQLSTATE `'23000'`; the driver code is `$e->errorInfo[1]`.
**Fix:** `if ((int)($e->errorInfo[1] ?? 0) === 1062)` in both files. **Acceptance:** static test asserting the `errorInfo` pattern; host gate: two concurrent seat POSTs → second gets the friendly retry message.

### B-05 🟠 `$b` (user) shadowed by seat loops → logged-in prefill always empty (prior B-1, still open)
`controllers/seats.php:65` sets `$b = benutzer()`; `:152` and `:311` `while ($b = …->fetch())` overwrite it; `views/seats.php:125,130` read `$b['Name']` / `$b['Email']`.
**Fix:** rename the two loop variables to `$belegteZeile` (lines 152–153 and 311–314). **Acceptance:** `grep -n '$b =' kino/controllers/seats.php` shows only line 65; static test.

### B-06 🟠 `chat_vorschlaege` endpoint unreachable — admin quick questions never load
`controllers/chat_endpoint.php:76-91` handles `$roh === 'chat_vorschlaege'`; the router never forwards it: no enum case in `kino/index.php:110-113` (`ChatStatus`, `ChatSend`, `ChatKontakt`) and `index.php:231` only routes `chat_status|chat_send|chat_kontakt` → 404 HTML; `assets/js/chat.js:172` fetches `index.php?seite=chat_vorschlaege`. Admin path: `admin_system.php` action `chat_vorschlaege_speichern` → config `ki_chat_vorschlaege` (seeded `cinehausdb.sql:1285`).
**Fix:** add `case ChatVorschlaege = 'chat_vorschlaege';` to the enum, a `titel()` match arm, and add `chat_vorschlaege` to the JSON-endpoint condition at `index.php:231`. **Acceptance:** `curl …?seite=chat_vorschlaege` → 200 JSON `{vorschlaege:[…]}`.

### B-07 🟠 Simulator fallback URLs point at the app itself / wrong host
`includes/payments.php:57` default `'http://localhost:8081'` (= web app port; simulator ports 8181/8182/8183 seeded at `cinehausdb.sql:1404-1406`); `includes/mail.php:25` default `'http://localhost:8184'`. Inside the web container `localhost` is the container itself.
**Fix:** provider-aware defaults `http://host.docker.internal:8181|8182|8183` (payments) and `:8184` (mail); DB value stays the override.

### B-08 🟠 Live payment adapters not production-ready
`payments.php:123` captures PayPal immediately **without buyer approval**; `payments.php:168` maps Stripe `requires_capture` → `'bestätigt'` although no capture is performed; `:169` `requires_payment_method` → `'fehlgeschlagen'`.
**Fix:** map `requires_capture → 'ausstehend'`; gate the live path behind explicit config (`zahlung_live_aktiv = '1'`) + warning banner in `views/admin_system.php`; simulation/offline stay untouched. Real approve/capture flow = F-04 (`09`).

---

## 6. Bug register — MEDIUM (P2)

| ID | Finding | Evidence | Fix |
|---|---|---|---|
| B-09 | API date-window off-by-one: `BETWEEN ? AND ?` with date-only `$bis` (midnight) excludes the whole end day for datetime columns (`reservierungen`, `umsatz`, `zahlungen`) | `api/index.php:337,400,426` vs `api_datum()` `:203-208` | append ` 23:59:59` to `$bis` or use `>= ? AND < DATE_ADD(?, INTERVAL 1 DAY)` |
| B-10 | Mail simulation silently drops the 2nd attachment (invoice PDF): only `$anlagen[0]` is sent | `includes/mail.php:141` | send an array of attachments in the payload; extend `simulations/mail/server.py` |
| B-11 | Minimal SMTP client ignores all response codes (EHLO/STARTTLS/AUTH/MAIL/RCPT/DATA) — proceeds even after auth failure | `includes/mail.php:82-134` | check `334` after AUTH LOGIN user/pass, `250` on MAIL/RCPT, abort with detail |
| B-12 | `rag_cosinus()` compares mismatched-dimension vectors over the common prefix (`min(count)`) → silently wrong similarity after model change | `includes/rag.php:38-56` | `if (count($a) !== count($b)) return 0.0;` |
| B-13 | `receipt_preview.php:20` `requireRolle('mgmt')` — standalone endpoint has no `$GLOBALS['CINEHAUS_SEITE']`, so the RBAC fallback (`auth.php:316-320`) never fires → employees with `receipts.preview` get 403 | `kino/receipt_preview.php:16-20` | use `if (!hat_recht('receipts.preview')) { requireRecht('receipts.preview'); }` |
| B-14 | Prod vhost sets `X-Frame-Options DENY` + CSP `frame-ancestors 'none'` (`Header always set`) while PHP sends `SAMEORIGIN` (`security.php:36`) → `admin_receipts` PDF iframe broken in the prod image; CSP still allows YouTube frames (feature removed Rev 24) | `docker/apache-vhost.conf:26,32` | align to `SAMEORIGIN` + `frame-ancestors 'self'`; drop youtube frame-src; host gate verify |
| B-15 | Classic checkout `reservation_ticket` allows **guest** bookings without `ID_Benutzer` while seat checkout requires login (FR-5) | `controllers/reservation_ticket.php:34-121` vs `controllers/seats.php:92-95` | add the same login guard or record the guest policy explicitly |
| B-16 | Login identity lookup `WHERE Email = ? OR Name = ? LIMIT 1` without `ORDER BY` → nondeterministic row on collisions (compounds S-02) | `controllers/login.php:62` | `ORDER BY (Email = ?) DESC, ID_Benutzer LIMIT 1` |
| B-17 | Membership join not transactional: payment + `UPDATE MitgliedAbo` + `UPDATE Benutzer` + `INSERT MitgliedAbo` can half-apply; `mitglied_status()` issues a write (UPDATE) on every read | `includes/members.php:72,111-180` | wrap join in `beginTransaction/commit`; move the lazy-expiry UPDATE into `cli/prune.php` cron |
| B-18 | API 404 help text lists endpoint `gutscheine` — actual case is `vouchers` | `api/index.php:605` vs `:301` | fix the message |
| B-19 | Prod Stalwart data loss: compose mounts `./data/stalwart-mail:/opt/stalwart` (`docker-compose.yml:107`) but image v1.3.1 stores data in `/var/lib/stalwart` + `/etc/stalwart` (dev compose fixed at `:389-391`) | dev/prod parity | use named volumes `stalwart_data`/`stalwart_config` in prod too |

---

## 7. Code quality / debt (P3)

| ID | Item | Location | Action |
|---|---|---|---|
| Q-1 | Dead ternary: both branches `seite('login')` | `includes/auth.php:323` | collapse to `$ziel = seite('login');` |
| Q-2 | Fragile `(int)($stmt->fetch(...) ?: null)['n']` — relies on COUNT(*) always returning a row | `includes/auth.php:387`; `api/index.php:100,194`; `controllers/chat_endpoint.php:125,169`; `controllers/admin_films.php:26,241`; `includes/numbers.php:27` | explicit fetch → `(int)($row['n'] ?? 0)` |
| Q-3 | `curl_close()` leftovers — deprecated in PHP 8.5 (Rev-48 cleanup incomplete) | `includes/webhooks.php:65`; `includes/image_bridge.php:390,410,428`; `includes/tmdb_client.php:83`; `includes/nextcloud_client.php:86`; `kino/tools/fetch_posters.php:75` | remove (PHP ≥ 8.0 auto-closes), keep the `PHP_VERSION_ID < 80000` guard style from `docker_client.php:89-91` |
| Q-4 | `e(?string)` under `strict_types` → `TypeError` on int/float callers | `kino/db.php:47` | widen to `string\|int\|float\|null` |
| Q-5 | `PDO::ATTR_EMULATE_PREPARES => true` — interacts with B-04 error-code semantics | `kino/db.php:29` | switch to `false` after a full regression run (host gate) |
| Q-6 | Session timeout calls `session_unset()` without regenerating the ID | `includes/auth.php:91-96` | `session_regenerate_id(true)` after the unset |
| Q-7 | `.env` loader: no `export ` prefix, no inline comments | `kino/config.php:20-31` | strip leading `export ` (2-line change) + document |
| Q-8 | `secrets.php` AES-256-CBC **without HMAC** + base64 "plain:" fallback when `KINO_SECRET_KEY` missing | `kino/includes/secrets.php:34-52` | prefer AES-256-GCM (`openssl_encrypt(…,'aes-256-gcm')` with tag); log a startup warning when in plain mode (see `07` §3) |
| Q-9 | `ki_post()` has no `CURLOPT_CONNECTTIMEOUT` and a 120 s total timeout → dead LLM endpoint blocks Apache workers | `includes/ai.php:197-214` | add `CURLOPT_CONNECTTIMEOUT => 3`; consider timeout from config |
| Q-10 | Webhooks silently become **unsigned** when `KINO_WEBHOOK_SECRET` is empty | `includes/webhooks.php:19-34` | surface an admin warning in `admin_api` when the secret is empty |
| ✅ | Zero `TODO/FIXME`, zero raw superglobal echoes, CSRF verified on every POST controller (grep) | — | keep |

---

## 8. Refactoring roadmap (feeds `05`)

| Phase | Scope | Files | Gate |
|---|---|---|---|
| **P1-1** | B-01, B-04, B-05, B-06, Q-1, Q-2 | `views/seats.php`, `controllers/seats.php`, `cli/seed_test_data.php`, `index.php`, `includes/auth.php`, `api/index.php`, `chat_endpoint.php`, `admin_films.php` | static contract/regression tests (`08` §4), `php -l` (CI), `code_audit.py` exit 0 |
| **P1-2** | B-02 (owner decision) + B-03 | `kino/sql/cinehausdb.sql`, `kino/includes/numbers.php`, `initdb/05_cinehausdb.sh` | fresh-import + 8-booking sequence test (host gate) |
| **P1-3** | B-07, B-08, S-03…S-06 (see `07`), B-19 | `includes/payments.php`, `includes/mail.php`, `api/index.php`, `api/ai.php`, `includes/auth.php`, `admin_films.php`, `admin_gallery.php`, `docker-compose.yml` | host gates + targeted tests |
| **P2** | B-09…B-18, Q-3…Q-10, structural cleanup (`02` §3) | as listed | `verify_all.sh` + CI runtime job (`03`) |

**UNVERIFIED (host gate):** every runtime behaviour claim above (PHP syntax, HTTP POST flows, DB imports) — no PHP/Docker/MariaDB on this host. All P1 code changes are small, syntax-checkable in CI (`php-gates` job) and covered by the static tests in `08`.



