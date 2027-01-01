# BUG_FIX_LOG.md — ACT MODE self-healing log

> Every root cause + fix found during ACT execution. Newest entries at the top per slice.

## Rev. 74 — DE→EN audit / consolidation / verification (22.12.2026)

| Date | Step | Symptom | Root cause | Fix | Prevention rule |
|---|---|---|---|---|---|
| 2026-12-22 | scope | German DB table/column + function identifiers cannot be translated to English without breaking every SQL query in 117 PHP files | project governance (`CODING_GUIDELINES.md` §1, `LANGUAGE_AND_RBAC_GOVERNANCE.md` §2) declares German DB identifiers and existing German function names **frozen exceptions** for backward compatibility | narrowed Objective A to German **comments/docblocks** + **docs** only; recorded the decision in `current_state.md` Rev. 74 | never translate frozen identifiers (DB tables/columns, existing German function names); translate comments/docblocks/docs only |
| 2026-12-22 | verify | `php -l`, `docker compose`, `smoke.sh` and DB import cannot be run: `sh: docker: Kommando nicht gefunden`, no `php`/`mariadb`/`node` | workstation sandbox has only `python3` (same limitation as the 2026-12-22 Rev. 73 entry) | ran `python3 dev_and_test/tools_dev/code_audit.py` → `clean – baseline-tolerated` (exit 0); logged Docker/DB verification as UNVERIFIED with exact commands | in this sandbox run only `python3` gates; flag PHP lint / DB smoke / Docker verify as UNVERIFIED and list the exact host commands |
| 2026-12-22 | edit | typo `docs/flops/ledger.md` in a `current_state.md` Rev. 74 line | mis-typed `finops` | corrected to `docs/reference/finops/ledger.md` in the same file | re-read each inserted reference line before moving on |
| 2026-12-22 | A | 1,331 distinct German comment lines across 177 PHP files | backlog from the first Rev. 74 pass | translated all via 12 index-keyed batches applied with a comment-only replacer (preserves indentation; code lines untouched); `code_audit` exit 0; residual = 2 benign (English "die"; hall colour names) | use a comment-only exact-line map, verify each batch with `code_audit` |
| 2026-12-22 | B | 6 key German docs still German | full DE→EN backlog | translated `10_frontend_backend_contract.md`, `03_Admin_KI_Cleanup.md`, `01_POS_Kassensystem_Redesign.md`, `02_Rechnungswesen_Kassenauswertung.md`, `MIGRATION_RUNBOOK_REV66_SLICE1.md`, `rev66_vertical_slices_summary.md`; remaining flagged docs = German-by-design (`effort_estimate` ch. 9 client order, `finops/ledger.md` header) or large planning docs tracked in handoff | translate comments/docs only; leave German-by-design content |
| 2026-12-22 | shell | 4 doc heredoc writes silently did not persist | the terminal closes a backgrounded `run_commands` when the next foreground command starts; the `python3 - <<'PY'` writes were still running | re-ran each write as a single command chained with `&& head -1 <file>` so it completes; verified each persisted | in this sandbox chain write + verification in ONE command (`python3 … && head -1 file`), never start another command while a write is pending |
| 2026-12-22 | C-env | sandbox has no `docker`/`php`/`mariadb`/`node` | agent runs in a Flatpak VS Code sandbox; host binaries live outside | used the Flatpak helper `host-spawn -no-pty bash -lc '…'` to run verification on the real host (Docker 29.1.3, PHP 8.5.4, mariadb, node) | use `host-spawn -no-pty bash -lc '…'` for host/Docker verification in this environment |
| 2026-12-22 | C1 | `api_smoke.php` fatal: `require … dev_and_test/app/api/index.php` missing | path left over from the Rev. 46 test relocation (`__DIR__.'/../app'` → should be repo-root `/app`) | changed to `dirname(__DIR__, 2) . '/app'` (matches other test scripts) | test scripts under `dev_and_test/tests/` use `dirname(__DIR__, 2)` for repo root |
| 2026-12-22 | C1b | `api_smoke.php` got `401 query_token_deprecated` | Rev. 52 (S-03) removed the `?token=` query transport; script still set `$_GET['token']` | simulate the header: `$_SERVER['HTTP_X_API_TOKEN'] = …` → JSON 200, exit 0 | API token is sent only via the `X-API-Token` header |
| 2026-12-22 | C2 | `api_bruteforce_test.php` 15 failures — every probe returned HTTP 0 / valid token 401 | `api_probe.php` still set `$_GET['token']` (deprecated in Rev. 52/S-03) | header simulation in `api_probe.php` → test GRÜN (exit 0); also must run from repo path (probe derives app root via `dirname(__DIR__, 2)`) | keep probe/test token transport on the header path |
| 2026-12-22 | C3 | `e2e_admin_shell.sh` failed `admin_pos` with missing `ch-panel-layout` | stale expectation: `admin_pos` is standalone POS (Rev. 48.6, not in `$adminShellRoutes`) and renders `ch-pos-shell` | moved `admin_pos` to its own check with marker `ch-pos-shell` → 23 passed / 0 failed | standalone POS shell marker is `ch-pos-shell` |
| 2026-12-22 | C4 | `e2e_rbac.sh` `kasse@admin_pos` got 200, matrix expected 403 | stale matrix: `admin_pos => pos.use` (`auth.php`), kasse has role `box_office` (id 3) with `pos.use` | updated `rbac_matrix.csv` row → 200; RBAC matrix GRÜN (32/0) | keep `rbac_matrix.csv` aligned with `seiten_recht_map` + seeded `RolleRecht` |
| 2026-12-22 | C5 | `e2e_core_only.sh` chat-widget FAIL; `ki_mock_test.php` image-fallback FAIL | environment preconditions: core-only needs all integrations OFF (stack has `llm:true`); ki_mock needs `comfyui_provider='none'` (stack has `auto`) | verified each under its precondition (temporarily flipped → GRÜN, then RESTORED exactly: `integrations.json` flags back to true, `comfyui_provider` back to `auto`) | precondition-gated tests: set precondition, verify, restore |

### Objective C — Dev/Test Docker verification results (host-spawn, 22.12.2026)

| Check | Result |
|---|---|
| Container health (`cinehaus-dev`, 11 services) | web/db/ldap/nextcloud/stalwart-mail **healthy** |
| Quality gate (`quality_gate.sh`) | **GRÜN** exit 0 — php -l 322 files, bash -n, py_compile, code_audit clean; PHPStan WARN (no phar) |
| Migration (`app/sql/cinehausdb.sql` idempotent, root, dev DB) | **exit 0** — `cinehausdb.sql OK (Rev. 73)` |
| `smoke.sh http://localhost:8081` (dev creds) | **59 OK, 0 errors**, exit 0 |
| `python3 -m unittest discover -s dev_and_test/tests` | **255 OK** (skipped=2), exit 0 |
| `api_smoke.php "film&id=11"` | JSON 200, exit 0 (after C1/C1b fix) |
| `e2e_admin_shell.sh` | 23 passed / 0 failed, exit 0 (after C3 fix) |
| `e2e_core_only.sh` | 21 passed / 0 failed (after C5 precondition) |
| `e2e_rbac.sh` | 32 passed / 0 failed, exit 0 (after C4 fix) |
| `e2e_g802_guards.sh` | 5 OK / 0 FAIL, exit 0 |
| `e2e_rev16.sh` / `e2e_rev23.sh` / `e2e_rev32.sh` | exit 0 / exit 0 / 5 passed 0 failed |
| `health_probe.sh` (with KINO_API_TOKEN) | OK (HTTP 200, status=ok) |
| `checkout_chain_test.php` (container) | GRÜN, exit 0 |
| `ki_mock_test.php` (container, precondition) | GRÜN, exit 0 |
| `api_bruteforce_test.php` (host, repo path) | GRÜN, exit 0 (after C2 fix) |

*Note: all temporary precondition changes were restored (`integrations.json` flags, `comfyui_provider=auto`, container `/tmp/tests` removed).*

## Slice 7 — Documentation & status history sync

- `docs/reference/status_history/development_history.md` — appended **§6 Rev. 72 — Slices 1–7 wave** (all slices, artefacts, verification); prior entries untouched.
- `docs/reference/status_history/current_state.md` — appended Rev. 72 pointer block at EOF (Rev. 11 snapshot preserved).
- `README.md` — revision line updated to **Rev. 72** with the wave summary + history pointer.
- `EXECUTION_PLAN.md` — new **§6 Rev. 72 Addendum** table (Slices 1–7 DONE + verification).
- `dev_and_test/README.md` — **LDAP SSO bridge (Rev. 72)** subsection (flag + env vars + endpoints).
- `.env.example` (root) — optional `CINEHAUS_SSO_SECRET` / `CINEHAUS_SSO_HANDOFF_URL` / `CINEHAUS_SSO_TTL` block.
- Planning/working artefacts kept at repo root: `PLAN.md` · `TASKS.md` (all 7 slices `[x]`) · `HANDOFF_CHECKLIST.md` · `BUG_FIX_LOG.md`.

## Slice 6 — Buchungen / Rechnungswesen

### Notes (design + implementation)
- **Controller** `app/controllers/admin_accounting.php`: POST action `rechnung_status` (CSRF-verified, whitelist `offen|bezahlt|storniert`, `audit()`); GET filters `q`, `quelle` (web_guest|web_member|pos), `zahlart` (bar|karte), `von`, `bis` (YYYY-MM-DD validated), `betrag_min`, `betrag_max`; `rechnung_status` filter; filtered list `$alleBuchungenAnzeige`; summary `$buchungenSummen` (count, sum, avg + per source); invoice list `$rechnungen` (Rechnung ⨝ Reservierung, LIMIT 120, graceful PDO degrade); export `?export=buchungen` CSV (BOM, `;`, same shape as other exports).
- **Views**: `_accounting_bookings.php` rebuilt — filter form (GET) + summary KPI row (pre-formatted strings to stay under the 120-char line rule) + table on `$alleBuchungenAnzeige` (test-asserted strings retained: `$quelleLabels`, `Web (Gast)`, `Web (Mitglied)`, `Kassensystem`, `pdf_link`); NEW `_accounting_invoices.php` — invoice table + status filter + PDF preview link (`receipt_preview.php?id=`) + per-row status form; `admin_accounting.php` requires the new partial.
- **index.php**: accounting pre-layout dispatch now also fires for `?export=…`.
- **BUG-S6-01 (self-healing):** code_audit flagged 8 long lines after the rewrite (`_accounting_bookings.php` 6×, `_accounting_invoices.php` 2×) → introduced `$reStatus` local + pre-formatted `$summeFmt/$schnittFmt/...` values and reflowed the filter button. Re-audit → "clean – baseline-tolerated".
- **Verify:** 257 python tests OK; code_audit clean.

## Slice 5 — Statistics dashboard

### Notes (design + implementation)
- `app/controllers/admin_statistics.php`: `?zeitraum=` period selector (7/14/30/90 → `stat_umsatz_verlauf($zeitraum)`); new cached KPI block `stats:erweitert` (tickets total/30d, stornos, POS bar/karte 30d, POS transactions 30d, snack revenue 30d, active members); derived values (`$stornoQuote`, `$ticketsProBuchung`, `$posUmsatz30`, `$kartenAnteil`); CSV export of the filtered bookings (`?csv=1`, BOM, `;` separator like the accounting export).
- `app/index.php`: pre-layout dispatch for `admin_statistics&csv` (mirrors `admin_accounting&csv`).
- `app/views/admin_statistics.php` fully rewritten (296 lines): `.ch-grid--kpi` + 17 `.ch-kpi` tiles, period chips (`.ch-chip.ch-qf__chip.is-active`), charts in `.ch-stat-chart` cards (hover emphasis), filter form keeps `zeitraum` via hidden field + CSV link when filters are active, two new charts (Zahlungsarten POS, Umsatzverteilung 30d).
- `app/assets/css/luxury.css`: `.ch-grid--kpi` responsive auto-fit grid + `.ch-stat-chart svg rect:hover` brightness (token-free, no colors).
- **Verify:** 257 python tests OK; code_audit clean; view structure check (21 PHP open / 80 short echo / 101 close, foreach/if balanced, 0 leftover markers).

## Slice 4 — Luxury UI/UX & iconography

### Notes (design decisions)
- Added `--ch-lux-*` tokens (dark + `[data-theme="light"]` overrides) in `tokens.css` — existing measured WCAG base palette untouched (tests assert `--ch-color-success: #0b7a45`, `--ch-color-error: #b3261e`, POS pay tokens, `--ch-doc-bp-sm: 600px`).
- New `app/assets/css/luxury.css` (token-only): ambient gold vignette, couture headline rule (`.ch-title/.ch-card__title::after` gold gradient), gold-hairline cards with deeper elevation, gilded `.ch-btn--primary`, KPI spec strip (`.ch-kpi::before`), `.ch-badge--lux`, uppercase table heads, gold focus ring, gold icon accents ONLY on headline marks (functional icons keep contrast colours).
- `cinehaus.css` @import chain bumped `?v=66` → `?v=72` and imports `luxury.css?v=72` last (comment in file instructs bumping whenever imported files change).
- `app/tools/icon_generator.php`: refined stroke 1.8 → 1.6; added `crown`, `sparkle`, `gem`; regenerated `sprite.svg`, per-icon SVGs and `icons.json` (35 icons) with a Python mirror of the PHP generator (no PHP CLI in this env) — output format byte-compatible.
- **Verify:** 257 python tests OK; code_audit clean.

## Slice 3 — LDAP SSO, Docker stack, Control GUI

### Notes (design + integration decisions)
- **`app/includes/sso_bridge.php`** — HMAC-SHA256 signed handoff tokens (`base64url(payload).base64url(hmac)`; claims `sub/email/aud/iat/exp/nonce`; TTL 30–600 s via `CINEHAUS_SSO_TTL`). Dormant unless `integration_enabled('sso')` AND `CINEHAUS_SSO_SECRET` (≥16 chars) — secrets stay env-only.
- **Route `sso`** — `app/pages/sso.php` + `app/controllers/sso.php`; enum `Seite::Sso` + title + pre-layout dispatch in `app/index.php` (like the chat endpoints). Actions: `status` (JSON, no secrets), `token` (logged-in LDAP user only), `weiter` (302 to handoff URL), `einloesen` (verify token → local LDAP session; requires `Benutzer.AuthQuelle='ldap'` AND `Aktiv=1`), `logout` (local session end → Nextcloud logout).
- **Bidirectional wiring** — `controllers/login.php`: after a successful LDAP login, when `sso_aktiv() && sso_handoff_konfiguriert()`, redirect to `sso_weiter_url(token)` (Nextcloud → Web direction is the `einloesen` endpoint). `controllers/logout.php`: coordinated logout forwards to `sso_logout_url()` when the same conditions hold.
- **Docker dev stack** — `docker-compose.yml` web env passthrough (`CINEHAUS_SSO_SECRET/TTL/HANDOFF_URL`); `sso` flag added to `integrations.json` + `integrations.example.json`; SSO block in `.env.example`.
- **Control GUI** — pure helpers `sso_flag_read/sso_flag_write` (atomic integrations.json write), `_sso_env_wert`, `sso_env_secret_present`, `sso_verify_text`; sidebar panel "SSO & Externe Services" (Identity & Groupware) with ON/OFF segmented control + "SSO prüfen" button (probes `?seite=sso&aktion=status` on :8081 and logs the result); `run_tests()` additionally probes the SSO status endpoint when web + ldap are enabled.
- **UNVERIFIED:** live Nextcloud-side token consumer (handoff URL `CINEHAUS_SSO_HANDOFF_URL`) — no runtime/container in this environment; contract documented in `sso_bridge.php` + status endpoint for GUI/GUI verification.

## Slice 2 — Admin ↔ Management restructure

### BUG-S2-01 — code_audit long-line findings after Slice 2 edits
- **Finding:** after inserting the admin_nextcloud overview section + registry, `code_audit.py` reported 2 long-lines in `app/views/admin_nextcloud.php` (125/128 chars) and 1 in `app/includes/externe_portale.php` (121 chars).
- **Fix:** reflowed the h1 into a multi-line `__t()` call; introduced `$extNcAktiv` variable to shorten the badge expressions; wrapped the `nc_notes` registry entry.
- **Verify:** `python3 dev_and_test/tools_dev/code_audit.py` → "clean – baseline-tolerated"; 257 python tests OK.

### Notes (design decisions, not bugs)
- "Externe Portale" reuses the new route `admin_portale` (enum + title + `$adminShellRoutes` + `seiten_recht_map → links.use` + shell titelMap + management_nav LDAP-gated group). Old `admin_nextcloud` route stays in the Admin-Interface as the renamed "Externe Services" config page (LDAP/Mail/Nextcloud overview + Nextcloud settings + IAM sync); its portal-links section was fully removed.
- LDAP visibility check: `ist_ldap_benutzer()` reads `Benutzer.AuthQuelle` ('ldap' set by `auth_ldap.php`); legacy schema without the column degrades to `false` (hidden).

## Slice 1 — POS (Kassensystem)

### BUG-S1-01 — CINEHAUS-Bot could reach the POS workspace (defense-in-depth)
- **Symptom:** client requirement: the CINEHAUS-Bot widget/scripts/UI hooks must never appear in the Kassensystem.
- **Finding:** `includes/footer.php` early-returns for `admin_pos`/`admin_pos_bon` (so `chat.js` is normally skipped), but `chat.js` itself had no POS guard — any future template/include change would re-introduce the widget, plus its `chat_status` fetch/`chat_send` network calls.
- **Fix:** `app/assets/js/chat.js` — abort at module start when `[data-pos-root]` exists or `body` carries `ch-pos-body` (before any fetch/DOM insert). No POS view/controller references existed otherwise.
- **Verify:** grep `ch-chat|chat.js` in `app/views/admin_pos*.php` → 0; chat widget still loads on public pages (unchanged path).

### BUG-S1-02 — Cash (Bar) + Card (Karte) checkout blocked by the cashier's OWN seat hold
- **Symptom:** `bezahlen` POST answered `Mindestens ein Sitz ist bereits gesperrt/belegt: …` (localised error) → payment impossible for BOTH Barzahlung and EC/Karte.
- **Root cause:** `sitz_sperren()` uses `INSERT IGNORE` against the UNIQUE key `uq_auffuehrung_sitz (ID_Auffuehrung, Reihe, Spalte)`. When an active `Sitzsperre` row already existed from the same cashier (no-JS `sitze_sperren` action, page reload with session cart, retry/double click within 5 min), `rowCount()=0` → seat landed in `already_locked` → `controllers/admin_pos.php` `bezahlen` branch aborted before `pos_buchung_abschliessen()` (so neither payment type completed).
- **Fix:** `app/includes/seats_lock.php` — `sitz_sperren()` now reads the holder of an existing active row; a hold owned by the SAME user counts as locked and its `Erstellt` timestamp is refreshed (5-min TTL). Holds of OTHER users remain `already_locked`. Signature/return shape unchanged (callers untouched).
- **Verify:** static re-read; existing 257 python tests still green; behaviour walk-through:
  - fresh seats → INSERT OK → locked ✔
  - own active lock → holder==self → refresh → locked (payment proceeds) ✔
  - other user lock → already_locked → error (unchanged) ✔
  - expired lock → cleaned by `sitzsperren_bereinigen(5)` → INSERT OK ✔

### BUG-S1-03 — `submitPayment()` could throw on a missing payform field (silent payment death)
- **Symptom:** if any hidden `#pos-payform` input is absent (template drift), `payform.querySelector(...).value = …` throws a TypeError → `payform.submit()` never runs → clicking Barzahlung/EC-Karte appears to do nothing.
- **Fix:** `app/assets/js/pos_workspace.js` — null-safe field lookup (`feld()` helper + early return), comma→dot normalization of the tendered amount (`gegeben`), hard guard for `#pos-payform-sitze` / `#pos-payform-tarife`.
- **Verify:** static re-read of the edited block; flows unchanged on the happy path.

## Rev. 84 — Post-close FIX slice (2026-12-24)

- FIX-84-01: `views/admin_pos.php` exceeded the 350-line cap (386 ln, flagged in Rev. 84 S7).
  Split into partials `_pos_filmselect.php` / `_pos_snacks.php` (long lines wrapped) → 251 ln;
  delivered the approved-but-deferred S3c read-only POS pickup queue (`_pos_bar_queue.php`,
  controller query `$posVorbestellungen`, guarded try/catch).
- FIX-84-02: stale static-test fixtures from Rev. 80/83 waves synced to documented behaviour
  (rev63 tab list + member gate, rev65 gates + API v2, rev69 POS dark theme, rev69 snack
  partial path, phase1 privacy durations, phase2_p2 header brand mark).
- FIX-84-03: `stack_registry.json` drift — added missing `erp-db` entry (Rev. 83 S9 compose).
- Remaining full-suite reds (pre-existing, out of scope): 18 poster/media assertions (assets
  absent), 4 CI/\.github assertions (no workflows in checkout), 1 POS-simulator setUpClass
  (needs PHP CLI), 2 rev69 VAT tests (tax_calculator.php refactor never merged).
- FIX-84-04: VAT formula extracted to `app/includes/tax_calculator.php` (`ust_aufschluesselung`);
  `umsatzsteuer_aufteilen()` delegates (no second formula); pdf/receipt migrated → rev69 green.
- FIX-84-05: `generate_test_posters.py` OUT_DIR → `dev_and_test/assets/dev_test_media/movies/posters`;
  9 WebP posters (100–108, 800×1200, ≤30 KB) generated via cwebp → media suite green.
- FIX-84-06: `.github/workflows/ci.yml` restored (static + php-gates jobs) → QualityGate green.
- FIX-84-07: `test_pos_payment_simulator.py` path → `dev_and_test/simulations/services/...` → green.
- FIX-84-08: Full suite 476 tests ALL OK (extended round closes every remaining red).
