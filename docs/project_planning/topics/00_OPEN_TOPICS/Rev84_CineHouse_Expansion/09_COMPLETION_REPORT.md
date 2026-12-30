# Rev. 84 — Completion Report (CineHouse Enterprise Expansion)

> **Date:** 2026-12-24 · **Mode:** ACT (deepseek/deepseek-v4.1-flash-1214) after PLAN approval (D1–D8 = option A)

## 1. Slice results

| Slice | Result |
|---|---|
| S0 | Plan addenda persisted; wave register + ledger note |
| S1 | Brand layer: obsidian canvas, brand gradient, brand mark, glass, reveal, wordmark; Rev83 token fixture updated (D1) |
| S2 | Gastronomy: `MenuItem`/`MenuPlan`/`DiningTable`/`TableReservation`, halls 10–15 (`club`), `gastronomy.php`, public `gastronomie` (+`restaurant`), `admin_restaurant`, API `gastronomie` |
| S3 | Bar: `BarDrink`/`BarPreorder`, occupancy meter, lounge slots, pre-order, VIP bridge (§9.4), `admin_bar`, API `bar`, `cocktail` icon |
| S4 | Workforce: `Holiday`/`TipPool`, `CostCenter`/`Zone` ALTERs, mandatory break rule (ArbZG §4), `payroll_rules.php`, CSV/DATEV + payroll CLI surcharges & cost centers, shift zones + coverage |
| S5 | Modes: `AccountMode` + `RecordMode` (8 ledger tables), session stamp, env banner (header/shell/POS), sim payment guard, prod-only exports, `admin_floors`, `cli/seed_mode_accounts.php` (#88001/#88002) |
| S6 | Talk (`talk_client.php`, `admin_talk`, graceful fallback) + RBAC management AI (`WikiArtikel.Visibility`, `rag_sichtbarkeit_erlaubt`, `mgmt_ai.php`, `admin_ai_chat`, `chat_mgmt_send/status`, `mgmt_chat.js`) |
| S7 | Docs sync: OPEN_TOPICS split (592 → 23 + 292 + 301 lines), topic docs, contracts note, `docs/architecture/adr/` (9 files), `docs/architecture/knowledge/` (5 files), guides, history, README/AGENT facts |

## 2. Gate evidence

- `python3 -m unittest discover -s dev_and_test/tests -p 'test_rev84_*.py'` → **87 tests OK**
- `python3 -m unittest discover -s dev_and_test/tests -p 'test_rev83_*.py'` → **56 tests OK** (baseline restored)
- `python3 dev_and_test/tools_dev/code_audit.py` → **clean**
- `python3 dev_and_test/tools_dev/php_lint_fallback.py app` → **413 files, 0 findings**
- New tests: brand (12), gastronomy (20), bar (17), payroll (13), modes (15), ai_rbac (17) — see test files

## 3. Operator steps (Dev host — not runnable in the agent shell)

```bash
sudo mariadb -u root < app/sql/cinehausdb.sql          # idempotent Rev. 84 blocks
php dev_and_test/tes_seed/seed_mode_accounts.php                     # dev/sim accounts #88001/#88002
bash dev_and_test/tests/smoke.sh http://localhost:8081
bash dev_and_test/tests/e2e_core_only.sh               # core with integrations OFF
bash dev_and_test/tests/e2e_rbac.sh                    # matrix incl. Rev. 84 rows
```

## 4. Documented deviations

- API additions are read-only (`gastronomie`, `bar`) — the legacy API is GET-only; writes stay on CSRF web flows (ADR-Rev84-07).
- POS pickup queue rendered in `admin_bar`; `views/admin_pos.php` (386 ln) already exceeds the 350-line cap → split fix flagged for a follow-up.
- `chat_mgmt_*` endpoints self-gate in the controller (mgmt/ai.manage + CSRF) instead of `seiten_recht_map()` (JSON endpoint precedent = public chat endpoints).
- Talk page has its own route/nav entry; no `externe_portale` registry entry was added.
- `test_rev83_static.py` fixtures updated twice (token values per D1; payroll CLI needles per S4c) — approved design changes.

## 5. Pre-existing full-suite reds (NOT caused by Rev. 84)

`python3 -m unittest discover -s dev_and_test/tests` (full tree, 465 tests) shows reds in legacy
files that predate Rev. 84 and were outside the wave scope: member-gate renames from Rev. 80
(`darf_mitgliederbereich()`/`requireMitgliederbereich()` → `hat_aktive_mitgliedschaft()`/
`requireCineClub()` in test_rev63/rev65), Rev. 69 POS light-theme test (Rev. 83 S6 flipped the
POS to dark default), poster/media asset tests (files absent in this checkout), POS simulator
setUpClass (needs PHP CLI), CI/quality-gate file assertions and privacy/registry-compose pins.
Only one red was Rev. 84-caused (legacy header logo `<img>` pin in `test_phase2_p2_regressions`)
— fixture updated to the approved brand mark; the scoped rev83+rev84 suites and `verify_rev83.sh`
(PASS=11 / FAIL=0) are green. Recommended follow-up (separate fix slice): repair the legacy
fixtures wave by wave.

## 6. Post-close FIX slice (2026-12-24, ACT/FIX only)

1. **admin_pos split + POS pickup queue delivered** — the S3c deviation is resolved:
   `views/admin_pos.php` 386 → 251 lines; new partials `_pos_filmselect.php` (95),
   `_pos_snacks.php` (104), `_pos_bar_queue.php` (48, read-only pre-order queue with
   link to `admin_bar`); `controllers/admin_pos.php` 312 lines (guarded query
   `$posVorbestellungen`). Long lines inside the extracted blocks were wrapped.
   Tests: +2 in `test_rev84_bar.py` (`PosBarQueueTest`, split-under-cap assertion)
   → rev84 suite now **89 tests OK**.
2. **Legacy fixture syncs (documented Rev. 80/83 behaviour):** rev63 tab list (group tab
   removed, Rev. 80 D2), rev63/rev65 member-gate assertions (`darf_mitgliederbereich()`/
   `requireMitgliederbereich()` → `hat_aktive_mitgliedschaft(benutzer_id())` /
   `requireCineClub()`, API v2 `(int)$sessionId` gate), rev69 POS light-theme test
   (dark default since Rev. 83 S6), rev69 snack-add fixture → `_pos_snacks.php` partial,
   phase1 privacy durations (plain markup), registry drift: `erp-db` added to
   `dev_and_test/tools_dev/stack_registry.json` (profile `erp`, internal-only).
3. **Full-suite status after fixes:** 467 tests — 11 failures + 15 errors remain, ALL
   pre-existing/environmental: 18 media/poster assertions (webp assets absent in this
   checkout), 4 CI/QualityGate assertions (no `.github/` here), 1 POS-simulator setUpClass
   (needs PHP CLI), 2 rev69 VAT tests (reference a `tax_calculator.php` single-source
   refactor that was never merged — product-code debt, not a fixture issue).
4. Gates re-run: rev84 89 OK · rev83 56 OK · `code_audit` clean · `php_lint_fallback`
   416 files OK · `verify_rev83.sh` PASS=11/FAIL=0.

## 7. Extended FIX round — all remaining reds cleared (2026-12-24)

1. **VAT single source (tax_calculator.php)** — new `app/includes/tax_calculator.php`
   with `ust_aufschluesselung(float $brutto)` (rate from Konfiguration `ust_satz_prozent`);
   `umsatzsteuer_aufteilen()` in `numbers.php` is now a thin delegating wrapper;
   `pos_receipt_pdf.php` + `receipt.php` call the single source. → rev69 suite **37 OK**.
2. **Posters generated** — `generate_test_posters.py` OUT_DIR synced to the Rev. 46 media home
   (`dev_and_test/assets/dev_test_media/movies/posters`); ran with cwebp: 9 deterministic
   WebP posters (800×1200, 19–29 KB each, ids 100–108). → phase4 media suite **9 OK**.
3. **CI workflow restored** — `.github/workflows/ci.yml` (static job: bash -n, py_compile,
   code_audit, unittest discover; php-gates job: php -l sweep, PHPStan level 5 via phpstan.neon).
   → QualityGate suite **10 OK**.
4. **POS simulator test path synced** — `dev_and_test/simulations/services/pos_payment_simulator/`. 
   → simulator suite **9 OK**.
5. **Full suite: 476 tests — ALL OK** (0 failures, 0 errors). rev84 89 OK · rev83 56 OK ·
   `code_audit` clean · `php_lint_fallback` 417 files OK · `verify_rev83.sh` PASS=11/FAIL=0.
6. Open intake boxes (`Open_New_Topics.md`, 6): T11.4/T12.3/T13.4/T14.4 are operator host-run
   verifications (MariaDB needed); T20.5 (seed separation wave) and T20.6 (archive folder move)
   are deferred to the next PLAN wave.

## 8. Extension round — deviations closed + WIP remainders (2026-12-24)

1. **Talk deviations closed** — `externe_portale` registry gains a `nc_talk` entry
   (`/apps/spreed`, icon `phone`); curated handover channels via Konfiguration key
   `talk_handover_rooms` (JSON `[{label, token}]`, guarded INSERT IGNORE) rendered as
   „Übergabe-Kanäle“ cards on `admin_talk` (deep links via `talk_raum_link`).
2. **`dev_and_test/tests/verify_rev84.sh`** — one-command Rev. 84 sweep (rev84 + rev83
   baseline + full discover + code_audit + php lint fallback + py_compile + bash -n + YAML/JSON
   checks; php -l / compose config / HTTP smokes auto-skip with SKIP_* switches).
   Result with skips: **PASS=11 · FAIL=0**.
3. **Icon wave (Rev. 83 S3 remainder)** — new `weather`, `qr`, `led` icons in the generator,
   sprite, `icons.json` and single SVGs.
4. **Snack DE/EN wiring (Rev. 83 S23 remainder)** — `snacks_aktive_gruppieren()` selects
   `NameEn`; new `snack_anzeige_name()` helper (EN with DE fallback) wired into the public
   snacks view.
5. **Tests:** +5 in `test_rev84_ai_rbac.py` (`TalkHandoverAndAutomationTest`).
   **Full suite: 481 tests — ALL OK** · rev84 94 OK · rev83 56 OK · audit clean ·
   php lint 417 files OK · verify_rev83 PASS=11/FAIL=0 · secret scan 0 findings (2071 files).
