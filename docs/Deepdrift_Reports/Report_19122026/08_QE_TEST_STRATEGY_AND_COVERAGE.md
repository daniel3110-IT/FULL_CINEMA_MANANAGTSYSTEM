# 08 — QUALITY ENGINEERING, TEST STRATEGY & COVERAGE

> **Roles:** *Principal QE Architect* + *QA & Release Lead*
> **Date:** 2026-12-19 · **HEAD:** `65809c2` · **Host:** Python 3 only → runtime suites `UNVERIFIED (host gate)`.
> **Scope:** every test asset in `dev_and_test/`, the static analyzer `code_audit.py`, the CI workflow, and the test gaps mapped to the bugs found in `02`/`07`.

---

## 1. Existing test inventory

| Suite | Path | Type | Covers | Blind spots / status |
|---|---|---|---|---|
| Static guards ×8 | `dev_and_test/tests/test_*_static.py` (archive_filter, phase1_security, phase2_foundation, phase4_catalog_m4, phase4_media, phase6_features, price_state_truth) | string-presence unittest | asserts that markers/strings exist in source files | never executes PHP; passes on syntactically broken or semantically wrong code |
| Seed checks | `test_sql_seeds.py` | static SQL assertions | seed row markers | no DB execution |
| Stack model/executor | `test_stack_model.py`, `test_stack_executor.py` | real unit tests | Control Center model, registry, executor | the only true unit tests |
| Smoke | `smoke.sh` | curl GET/status + optional mariadb checks | public routes 200, admin 403, 404, assets, seed counts | **GET-only**; no POST/form flows; default BASE is legacy path (`:23`); baseline 47/49 (2 known seat-data deviations) |
| API | `api_smoke.php`, `api_probe.php`, `api_bruteforce_test.php` | PHP CLI/curl | endpoint status, token lockout | host-gated; host-gated; no payload validation tests |
| Checkout chain | `checkout_chain_test.php` | PHP CLI + DB | `beleg_nach_buchung()` (number, payment row, invoice, PDF, mail/outbox) | **inserts the reservation directly via SQL** (`:58-63`) — never exercises the HTTP form → cannot catch B-01; never checks number sequence → cannot catch B-03 |
| AI | `ki_mock_test.php` | PHP CLI | mock provider, chat/embedding determinism (`KINO_KI_MOCK=1`) | host-gated |
| E2E shell | `e2e_core_only.sh`, `e2e_rbac.sh`, `e2e_admin_shell.sh`, `e2e_rev16/23/32.sh`, `e2e_g802_guards.sh`, `health_probe.sh`, `restore_test.sh` | bash + curl | RBAC matrix, core-only mode, admin shell routes, revisions, health, restore | all host-gated; HTTP-status based (no DOM assertions) |
| E2E browser | `dev_and_test/e2e/test_all_services_auth.py` (32 KB) + `conftest.py` | Playwright/pytest | auth across web/LDAP/Nextcloud/etc. | host-gated; result JSON + screenshots gitignored |
| Simulators | `dev_and_test/simulations/*/server.py` | self-testing mock servers | payment/mail simulation | not wired into CI |
| Static analyzer | `dev_and_test/tools_dev/code_audit.py` | regex scanner | strict_types, tabs, long lines, mysql_*, eval, interpolation, secrets, TODO, YAML `:latest`, shell strict mode | **false-clean** — §2 |

**Static gate run in this cycle:** `python3 dev_and_test/tools_dev/code_audit.py` → `code_audit: clean – no findings.` exit 0.

---

## 2. Coverage reality check — why the current gate lied

1. `code_audit.py:34-54` lists 19 PHP files. Four of them (`kino/pages/admin_containers.php`, `pages/admin_nextcloud.php`, `pages/admin_employees.php`, `pages/login.php`) are ~18-line post-MVC delegators. The **50 controllers, 49 views, 38 includes (apart from 10 listed) and 609-line API** are never scanned.
2. All 8 static test suites assert **string presence**. They cannot detect that the booking form field is `sitze` while the controller reads `seats` (B-01), that a LIKE pattern is built with two year parameters (B-03), or that a schema table is missing from the consolidated import (B-02).
3. `smoke.sh` only issues GET requests. `checkout_chain_test.php` bypasses HTTP entirely. Result: the two most critical defects of this cycle are **invisible to every existing suite**.
4. The CI workflow has no runtime job (`ci.yml:28-30`), so none of the host-gated suites ever runs automatically.

PoW consequence: `code_audit.py` exit 0 may only be quoted as proof **after** P2-2 widens its scope.

---

## 3. Blind-spot → bug map

| Blind spot | Bugs it hides | New test (`§4`) |
|---|---|---|
| No form↔controller contract check | B-01 (booking), same class for `reservation_ticket`, `account`, `login`, `register`, `write_review` | 4.1 |
| No sequence/number test | B-03 | 4.2 |
| No schema-completeness check | B-02 (and any future table added in code but not in SQL) | 4.3 |
| No DOM assertions | UI-4/UI-6/UI-7, B-06 chips, form fields | 4.4 |
| No concurrency test | B-04 (1062), B-17 (membership join) | 4.5 |
| No registration flow test | B-06 (`chat_vorschlaege` 404) — only caught by an HTTP status test | 4.6 |

---

## 4. New test specifications (build in P1/P2)

### 4.1 Form ↔ controller contract test — `dev_and_test/tests/test_booking_contract_static.py` (catches B-01)
```python
import re, unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent

def src(rel: str) -> str:
    return (ROOT / rel).read_text(encoding="utf-8")

class BookingContractTest(unittest.TestCase):
    def test_seat_form_fields_match_controller(self) -> None:
        view = src("kino/views/seats.php")
        ctrl = src("kino/controllers/seats.php")
        # the hidden field must be named exactly like the controller reads it
        self.assertRegex(view, r'name="seats"\s+id="sitze-auswahl"')
        self.assertNotIn('name="sitze"', view)
        self.assertIn("$_POST['seats']", ctrl)
        # combo mode value must match the controller's comparison literal
        self.assertIn('name="modus" value="combo"', view)
        self.assertIn("=== 'combo'", ctrl)
        # no stale German hidden field
        self.assertNotIn('name="auffuehrung"', view)

    def test_other_forms_match_their_controllers(self) -> None:
        pairs = [("kino/views/reservation_ticket.php", "kino/controllers/reservation_ticket.php"),
                 ("kino/views/login.php", "kino/controllers/login.php"),
                 ("kino/views/register.php", "kino/controllers/register.php"),
                 ("kino/views/write_review.php", "kino/controllers/write_review.php")]
        for view_rel, ctrl_rel in pairs:
            for field in re.findall(r'name="([a-z_]+)"', src(view_rel)):
                self.assertIn(f"'{field}'", src(ctrl_rel), f"{view_rel}: field {field} not read by {ctrl_rel}")

if __name__ == "__main__":
    unittest.main()
```

### 4.2 Number-sequence tests — `dev_and_test/tests/test_numbers_static.py` + `test_number_sequence.php` (catches B-03)
```python
class NumbersStaticTest(unittest.TestCase):
    def test_single_year_parameter(self) -> None:
        n = src("kino/includes/numbers.php")
        self.assertIn("LIKE CONCAT(?, '-%')", n)      # one placeholder, not two
        self.assertNotIn("CONCAT(?, '-', ?", n)
```
```php
<?php // dev_and_test/tests/test_number_sequence.php  (CLI, host gate)
$root = getenv('KINO_ROOT') ?: dirname(__DIR__, 2) . '/kino';
require $root . '/db.php';
require $root . '/includes/numbers.php';
$jahr = date('Y');
pdo()->prepare('DELETE FROM Reservierung WHERE BuchungsNummer LIKE ?')->execute(["B-$jahr-999%"]);
pdo()->prepare("INSERT INTO Reservierung (ID_Auffuehrung, Name, Mail, Anzahl, Status, GesamtPreis, BuchungsNummer)
                VALUES ((SELECT MIN(ID_Auffuehrung) FROM Auffuehrung), 'T', 't@example.org', 1, 'reserviert', 0, ?)")
   ->execute(["B-$jahr-99901"]);
$seq = nummern_naechste_sequenzenummer('Reservierung', 'BuchungsNummer', 'B', $jahr);
exit($seq === 2 ? 0 : 1);   // must be 2, not 1 (double-year pattern returned 0 → 1)
```

### 4.3 Schema-completeness test — `dev_and_test/tests/test_schema_completeness.py` (catches B-02)
```python
import re, unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent

IGNORE = {"SELECT", "IF", "DUAL", "information_schema", "VALUES", "SET"}
# tables intentionally created only by numbered migrations (empty after P1-2)
MIGRATION_ONLY: set[str] = {"FilmReihe", "CastCrew", "FilmCastCrew", "SpecialCastCrew"}

class SchemaCompletenessTest(unittest.TestCase):
    def test_every_table_used_in_code_is_in_cinehausdb(self) -> None:
        sql = (ROOT / "kino/sql/cinehausdb.sql").read_text(encoding="utf-8")
        declared = set(re.findall(r"CREATE TABLE(?: IF NOT EXISTS)? `(\w+)`", sql))
        used: set[str] = set()
        for p in (ROOT / "kino").rglob("*.php"):
            t = p.read_text(encoding="utf-8", errors="replace")
            used |= set(re.findall(r"\b(?:FROM|JOIN|INTO|UPDATE)\s+`?([A-Z]\w+)`?", t))
        used -= IGNORE
        missing = sorted(used - declared - MIGRATION_ONLY)
        self.assertEqual(missing, [], f"tables missing from cinehausdb.sql: {missing}")
    def test_migration_only_tables_are_present(self) -> None:
        # after P1-2 (recommended option a) this must become zero: MIGRATION_ONLY = set()
        sql = (ROOT / "kino/sql/cinehausdb.sql").read_text(encoding="utf-8")
        missing = [t for t in ("FilmReihe", "CastCrew", "FilmCastCrew", "SpecialCastCrew") if f"`{t}`" not in sql]
        self.assertEqual(missing, [], f"migration-only tables missing from consolidated schema: {missing}")

if __name__ == "__main__":
    unittest.main()
```

### 4.4 DOM render check — `dev_and_test/tests/test_dom_render.php` (catches UI-4/6/7, B-06 chips)
```php
<?php // php dev_and_test/tests/test_dom_render.php http://127.0.0.1:8081
declare(strict_types=1);
$base = $argv[1] ?? 'http://127.0.0.1:8081';
$pages = ['home', 'program', 'seating_chart', 'login', 'register', 'seats&screening=1'];
$fail = 0;
foreach ($pages as $seite) {
    $html = @file_get_contents($base . '/index.php?seite=' . $seite);
    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML((string)$html);
    $x = new DOMXPath($dom);
    $checks = [
        'title'    => $x->query('//title')->length === 1,
        'h1'       => $x->query('//h1[contains(@class,"ch-title")]')->length === 1,
        'nav'      => $x->query('//nav[@aria-label]')->length >= 1,
        'skip'     => $x->query('//a[contains(@class,"ch-skip")]')->length === 1,
    ];
    if ($seite === 'seats&screening=1') {
        $checks['seat_form'] = $x->query('//input[@name="seats"]')->length === 1
            && $x->query('//button[contains(@class,"sitz")]')->length > 0;
    }
    foreach ($checks as $name => $ok) {
        if (!$ok) { fwrite(STDERR, "FAIL $seite: $name\n"); $fail++; }
    }
}
echo $fail === 0 ? "DOM OK\n" : "DOM FAIL ($fail)\n";
exit($fail === 0 ? 0 : 1);
```

### 4.5 Booking form E2E + seat-race test — `dev_and_test/tests/e2e_booking_form.sh` (catches B-01, B-04)
```bash
#!/usr/bin/env bash
# Expects a running stack + seeded user session cookie (login flow described in the header comments).
set -euo pipefail
BASE="${1:-http://127.0.0.1:8081}"
# 1) login → cookie jar + CSRF token (extract from the seats page hidden input)
# 2) GET seats page → extract csrf_token, pick a free seat from the rendered grid
# 3) POST the form exactly as the browser would: seats=R-S, modus=combo, name/mail
curl -sS -b jar -c jar -X POST "$BASE/index.php?seite=seats&screening=1&modus=combo" \
  --data-urlencode "csrf_token=$CSRF" --data-urlencode "seats=$SEAT" \
  --data-urlencode "name=Test" --data-urlencode "mail=test@example.org" \
  | grep -q 'Reservierung gespeichert' || { echo "FAIL booking form POST"; exit 1; }
# 4) race: two parallel POSTs for the same seat — exactly one success, one friendly message, no HTTP 500
( curl -sS -o /tmp/r1 -w '%{http_code}' -b jar ... & curl -sS -o /tmp/r2 -w '%{http_code}' -b jar ... & wait )
grep -q 'gerade belegt' /tmp/r1 /tmp/r2 || echo "FAIL 1062 handled message missing"
```

### 4.6 Smoke additions (`dev_and_test/tests/smoke.sh`)
```bash
pruefe "Chat-Vorschläge (JSON)" "$BASE/index.php?seite=chat_vorschlaege" 200 "vorschlaege"
pruefe "Archiv"                  "$BASE/index.php?seite=archive"          200 "Archiv"
pruefe "API health (header)"     "$BASE/api/index.php?endpunkt=health"    200 "status"
```

---

## 5. `code_audit.py` scope fix (P2-2)

```python
# dev_and_test/tools_dev/code_audit.py — replace PHP_GLOBS (lines 34-54) with:
PHP_GLOBS = [
    "kino/**/*.php",                 # all controllers, views, includes, api, cli, tools
]
```
Exclusions to keep the gate actionable: `kino/backups/**`, generated/sidecar files; keep `LEGACY_FILES` for `kino/index.php`, `kino/config.php` (style rules informational only). Expect a first run of legitimate findings (long German comments etc.) — either fix them or record a reviewed allowlist; **do not** re-narrow the globs.

---

## 6. Determinism rules

- `KINO_KI_MOCK=1` (or `Konfiguration.ai_mock=1`) for every AI path in CI (`includes/ai.php:92-98`).
- Seed data uses fixed ID bands (`100–105`, `201–220`, `501–506`, `9001–9990`, `30000–30274`, `50000–79999` synthetic) — tests must not depend on auto-increment values outside those bands.
- `checkout_chain_test.php` cleans up its own rows (`:41-47,105`) and receipt files (`:94-103`).
- Date-dependent seeds (`MitgliedBis 2025-12-31` expired fixtures) are intentionally in the past; do not "fix" them.
- `CURDATE()`-dependent checks (e.g. today's screenings) must query future rows (`checkout_chain_test.php:49-52` already does).

---

## 7. Regression gate matrix (per Phase-1 task in `05`)

| Task | New/updated test | Type | Runs in |
|---|---|---|---|
| P1-1 (B-01) | `test_booking_contract_static.py` (§4.1) + `e2e_booking_form.sh` (§4.5) | static + runtime | CI static always; runtime in `runtime-gates` |
| P1-2 (B-02) | `test_schema_completeness.py` (§4.3); fresh-import SQL check | static + host | CI static; import in `runtime-gates` |
| P1-3 (B-03) | `test_numbers_static.py` + `test_number_sequence.php` (§4.2) | static + host | CI static; runtime in `runtime-gates` |
| P1-4 (B-04/B-05/Q-1/Q-2) | `test_phase1_security_static.py` extension (`errorInfo` pattern, `$b` only once) | static | CI static |
| P1-5 (S-01/B-14) | curl 403 probe in `health_probe.sh` / `e2e_core_only.sh` | runtime | host gate |
| P1-6 (S-02/B-16) | static guard test (no `OR Name = ?` adoption) + LDAP drill | static + host | CI static; host LDAP drill |
| P1-7 (B-06) | `smoke.sh` marker (§4.6) | runtime | `runtime-gates` |
| P1-8 (B-07/B-08) | status-map unit test (PHP CLI) | static/host | `runtime-gates` |
| P1-9 (S-07) | `git ls-files | grep -Ei 'backup|\.bak'` must be empty | script | CI static |
| P1-10 (B-19/S-06) | `docker compose -f docker-compose.yml config -q` + port check | config | CI `runtime-gates` |
| P1-11 (S-03/S-04/S-05) | `api_smoke.php` header-only; throttle static tests; SVG upload rejected test | mixed | CI static + `runtime-gates` |

---

## 8. Smoke baseline policy

- Current baseline: **47/49** with a DB client (2 pre-existing seat-data deviations per the prior cycle; "33 curl-only" without DB per `AGENT.md:75`). The deviations are **known and accepted** — do not silently change them (AGENT §10). A client decision is required to fix or re-baseline.
- After P1-1/P1-3/P1-7 the smoke/checkout suites must be re-baselined with the new checks and the result recorded (`PASS count / FAIL count / command`).
- The E2E Playwright suite (`dev_and_test/e2e/test_all_services_auth.py`) stays the deep auth regression; it is **not** a substitute for the deterministic curl/PHP suites in CI.

---

## 9. Test pyramid target (summary)

| Layer | Count today | Target |
|---|---|---|
| Static contract/guard tests (Python) | 10 files, string-presence | +4 files (§4.1–4.3 + widened `code_audit.py` scope) with real structural assertions |
| Unit (stack model/executor) | ✅ | keep; add number-sequence PHP CLI test |
| Integration/runtime (curl/PHP CLI) | written, host-gated | wired into CI `runtime-gates` (mariadb:11 + `php -S`) |
| E2E browser (Playwright) | 1 large file, host-gated | keep; add booking flow; run on host at least once per phase |
| DOM/visual | none | `test_dom_render.php` + screenshot evidence per UI task |

**Definition of green for P1/P2:** every row above that can run on the CI host is green, and every host-gated row has a recorded command + exit code from the `05` §4 runbook.



