# Code-Audit-Findings (A-11)

> **Zweck:** Lint-/Audit-Findings (PHP, Python, Shell) sammeln.
> **Quellen (15.12.2026):** `tools/code_audit.py` (ausgeführt mit `python3`), `phpcs.xml.dist` (PSR-12, 120 cols), `ruff.toml` (line-length 120, py311), statische Scans über `kino/**/*.php` (116 Dateien), `python3 -m py_compile` über `tools/*.py` + `tests/*.py`.
> **Status:** `[x]` G1-03 (A-11) — ausgeführt, soweit Werkzeuge verfügbar; nicht verfügbare Tools ehrlich als `[!]` markiert.

## 1. Verfügbarkeit der Werkzeuge

| Werkzeug | Status (Phase 2) | Ergebnis |
|---|---|---|
| `python3` | vorhanden (`/usr/bin/python3`) | `python3 tools/code_audit.py` ausgeführt → 1 Finding |
| `python3 -m py_compile tools/*.py tests/*.py` | vorhanden | `PY_COMPILE_OK` (keine Syntaxfehler) |
| `php -l` | `[!]` im Sandbox-Shell nicht sichtbar | **Nachtrag 15.12.2026:** via `flatpak-spawn --host` ausgeführt → 116 Dateien, 0 Fehler |
| `phpcs` | `[!]` im Sandbox-Shell nicht sichtbar | **Nachtrag 15.12.2026:** Ruleset war ungültig (§1a), nach Fix ausgeführt → siehe Tabelle unten |
| `ruff` | `[!]` im Sandbox-Shell nicht sichtbar | **Nachtrag 15.12.2026:** via Host → 40 Findings, nach Fix 0 |

### 1a. Nachtrag 15.12.2026 — Tools über `flatpak-spawn --host` (Details: `code_gates_2026-12-15.md`)

| Werkzeug (Host) | Version | Erstes Ergebnis | Nach Fixes |
|---|---|---|---|
| `php -l` | PHP 8.5.4 | 116 Dateien, 0 Fehler | unverändert 0 |
| `phpcs --standard=phpcs.xml.dist kino/` | 4.0.4 | Exit 16: `phpcs.xml.dist` ungültig (Zeile 3 enthielt `--standard` in XML-Kommentar → „Double hyphen within comment") | **0 Errors, 294 Warnings** (nur `Generic.Files.LineLength` = 120-Zeichen-Warnungen) |
| `ruff check tools tests` | 0.17.7 | 40 Findings (`W292`, `F401`, `I001`, `UP031`, `E402`, `B904`, `SIM115`, `B905`, `SIM105`, `F541`, `E401`, `UP035`, `UP015`) | **All checks passed** |
| `python3 tools/code_audit.py` | – | 1 Finding (`tools/_gen_docs.py:2` long-line) | **clean – no findings** |
| `python3 -m unittest discover -s tests -p 'test_*.py'` | – | 4 Tests (1 Datei) | **27 Tests OK** (1 skipped) |

**phpcs-Maßnahmen:** `phpcbf` (1517 + 13 Auto-Fixes, 116 Dateien), `kino/includes/footer.php` manuell,
12 Terminator-Kommentare in `kino/api/index.php`, Methoden-Renames
`ImageBridge::verbindungTesten()` und `LdapClient::sshaHash()`;
Ruleset-Ausnahmen (dokumentiert): `PSR1.Classes.ClassDeclaration.MissingNamespace` (kein Namespaces/Autoloader im Stack),
`PSR1.Classes.ClassDeclaration.MultipleClasses` (mysqli-Shim `db.php` bis G3-01),
`PSR1.Methods.CamelCapsMethodName` nur für `kino/db.php`.
**Semantik-Check:** Token-Vergleich Backup ↔ jetzt (ohne Whitespace/Kommentare) zeigt nur die beabsichtigten Änderungen.

## 2. Findings (Datei:Zeile | Kategorie | Schwere | Fix-Step)

| Datei:Zeile | Kategorie | Schwere | Fix-Step |
|---|---|---|---|
| `tools/_gen_docs.py:2` | long-line (151 > 120 chars) — `code_audit.py` (auch `--strict`) | niedrig | G3-14 (Code-Gates) |
| `kino/pages/write_review.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/reservation.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/reviews.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/specials.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/accessibility.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/vouchers.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/seating_chart.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/screening.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/snacks.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/_snack_form_fields.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/reservation_ticket.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/program.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/combo.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/imprint.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/deals.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/privacy.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/pages/home.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/includes/header.php:1` | fehlendes `declare(strict_types=1);` | niedrig | G3-14 / G3-01-Serie |
| `kino/includes/members.php:147` | Query-Interpolation-Heuristik (UPDATE … `$idSicher`) | info (kein Finding: `$idSicher = (int)$benutzerId` Z.146) | – |
| `kino/**/*.php` | lange Zeilen > 120 (313 Vorkommen, phpcs `lineLimit=120`) | niedrig (stilistisch) | G3-14 |

## 3. Statische Stichliste (Ergebnis)

| Prüfung | Ergebnis |
|---|---|
| PHP-Dateien gesamt (`kino/**/*.php`) | 116 |
| `declare(strict_types=1);` fehlt | **18 Dateien** (alle oben gelistet) |
| `echo`/`print` / `<?=` mit rohem `$_GET/$_POST/$_REQUEST/$_COOKIE/$_SERVER` | `echo`/`print`: **0**; `<?=`: 4 Treffer, **alle sicher** — `account.php:295/298` u. `admin_ai.php:395` via `e(...)`, `admin_knowledge.php:245` via `(int)`-Cast |
| Prepared Statements | `prepare(`: **256** Vorkommen; `bind_param(`: **183** Vorkommen |
| `eval(` / `mysql_query|connect|fetch` | **0** Vorkommen |
| `TODO`/`FIXME`/`XXX`/`HACK` in `kino/` | **0** (einziger Grep-Treffer war Binärdatei `kino/assets/fonts/OpenSans.ttf`) |
| Tab-Einrückung in `kino/**/*.php` | **0** Dateien (phpcs-Regel `DisallowTabIndent`) |
| Zeilen > 120 Zeichen in `kino/**/*.php` | 313 (vor phpcbf) → **294** nach phpcbf (phpcs-Warnungen) |
| Python `py_compile` (`tools/*.py`, `tests/*.py`) | OK |
| `tools/code_audit.py` (normal + `--strict`) | 1 Finding: `tools/_gen_docs.py:2 [long-line]`; Exit 1 (normal) → **nach Fix: clean – no findings** |

## 4. Abnahme G1-03

- [x] Findings dokumentiert (Datei:Zeile | Kategorie | Schwere | Fix-Step).
- [x] `code_audit.py` ausgeführt (Ergebnis oben); `py_compile` OK.
- [x] **Nachtrag 15.12.2026:** `php -l`, `phpcs`, `ruff` über `flatpak-spawn --host` ausgeführt
  (PHP 8.5.4 / PHPCS 4.0.4 / ruff 0.17.7) — Ergebnisse §1a; verbleibende `[!]`-Punkte ersetzt.
  Details: `code_gates_2026-12-15.md`.
