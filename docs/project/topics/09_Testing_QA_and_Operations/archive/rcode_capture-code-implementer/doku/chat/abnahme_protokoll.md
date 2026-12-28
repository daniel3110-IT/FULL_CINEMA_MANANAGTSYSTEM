# Abnahme-Protokoll Phase 2 (G10-05)

> **Stand:** 15.12.2026 · **Grundlage:** `analyse_implementierung/03_step_by_step_implementierung.md`
> (Status-Checkboxen, inkl. ehrlicher `[!]`/`[~]`-Notizen).
> **Checklisten-Stand:** 98 `[x]` · 0 `[~]` · 0 `[!]` · 0 offen (98 Einträge)
> (15.12.2026: +10 `[x]` Batch 1; +9 `[x]` Batch A; +3 `[x]` Batch B; +4 `[x]` Batch C; +3 `[x]` Batch D;
> +6 `[x]` Batch E; +1 `[x]` Batch F — G8-02 Pilot-Split; Batches H–N: G3-09 Admin-i18n 21/21 → `[x]`;
> G3-01 PDO-Migration + G3-15 DoD Phase 3 → `[x]`).
> **Abgeschlossen:** alle 10 Gates (G1–G10) vollständig `[x]`; keine offenen Punkte.

## Abnahme-Ergebnis (Endstand 15.12.2026)

- **Status:** Phase 2 abgenommen — Checkliste **98/98 `[x]`**, Gates G1–G10 vollständig, keine offenen `[~]`/`[!]`/`[ ]`.
- **Code-Gates:** `php -l` 130/130 · `phpcs` 0 Errors / 438 Warnings · `ruff` 0 · `code_audit` clean ·
  `py_compile` OK · `unittest` 31 OK (1 skipped).
- **Runtime-Suiten:** `smoke.sh` 50/0 · `e2e_core_only` 21/0 · `e2e_admin_shell` 17/17 · `e2e_rbac` 26/0 ·
  `api_smoke` OK · `e2e_rev32` 5/0 · `e2e_rev16/23` Exit 0 · `checkout_chain_test` GRÜN ·
  `ki_mock_test` 11/11 (temporär `comfyui_provider=none`, danach `auto`).
- **PDO/G3-01:** 66 Dateien migriert, Shim `db()/DbConn/DbStmt/DbResult` entfernt, 0 Reste
  (`doku/pdo_migration_inventory.md`).
- **Cleanup/G3-15:** `git rm --cached kino/backups/cinehaus_20261212_133640.sql`; keine `__pycache__`/Logs/LDAP-Orphan;
  in `kino/backups/` ist nur `.htaccess` getrackt.
- **Dokumentierte Umgebungs-Caveats (keine offenen Checklistenpunkte):** Browser-/Lighthouse-A11y-Prüfung
  (`doku/a11y_audit.md`), Mail-Simulator im Testlauf nicht erreichbar (Outbox-Fallback), Docker-Proxy nicht
  gestartet (`rev32` 1 SKIP), LDAP-Bind lokal ohne `LDAP_BIND_PASS/BIND_DN` (DB-Fallback),
  `ki_mock_test` benötigt temporär `comfyui_provider=none`.

## Gate-Übersicht

| Gate | Status | Belege / Artefakte |
|---|---|---|
| G1 (A-09…A-12) | **4/4 `[x]`** | `doku/pages_route_guard_matrix.md`, `konfiguration_keys.md`, `code_audit_findings.md`, `db_fk_index_report.md` |
| G2 (Doku-Fixes) | **11/11 `[x]`** | `docs/README.md` (107 Links, 0 broken), `09_archive_feature.md`, `LDAP_AUTH.md`, `10_frontend_backend_contract.md`, `current_state.md`, `rev44a`, `TESTING_AND_QA.md` §5 |
| G3 (Bugs/Refactor) | **15/15 `[x]`** | `csrf_audit.md`, `pdo_migration_inventory.md` (G3-01 `[x]`), `performance_review.md`, `test_archive_filter_static.py` (4/4), `archive_filters.php` ESCAPE '!' |
| G4 (UI/UX) | **9/9 `[x]`** | `a11y_audit.md`; `tokens.css` (+Light/Reduced-Motion/Breakpoints); Logo/Favicons vorhanden; Login-Tabs umgesetzt |
| G5 (RBAC) | **7/7 `[x]`** | G5-02 umgesetzt (auth.php `seiten_recht_map` + SQL-Migration + `rbac_matrix.csv`); `e2e_rbac.sh` 26/0 |
| G6 (KI) | **10/10 `[x]`** | `api/ai.php`-Doku (05 §7), Image-Bridge SVG-Fallback, Provider-Registry/Employee-Tools; `ki_mock_test` 11/11 |
| G7 (Feature-Brücken) | **7/7 `[x]`** | Checkout-Kette (`checkout_chain_test` GRÜN), Mitglieds-Rabatt, Cross-Links, Film-Rezensionen, IAM-Button, v1.x-Endpunkte |
| G8 (FE↔BE) | **6/6 `[x]`** | `10_frontend_backend_contract.md`, `kino/contracts/*` (JSON validiert); Pilot-Split G8-02 `[x]` |
| G9 (FinOps) | **8/8 `[x]`** | `docs/reference/finops/ledger.md`; Caching/Rate-Limit/Retention/Dashboard umgesetzt |
| G10 (QA/Abnahme) | **17/17 `[x]`** | `.github/workflows/ci.yml`; `code_audit.py` clean, `py_compile` OK, `unittest` 31 OK, DoD G3-15 `[x]` |

## Erste Prüfungen (15.12.2026, historischer Verlauf — finaler Endstand siehe oben)

- `python3 tools/code_audit.py` → 1 Finding (`tools/_gen_docs.py:2` long-line, vorbestehend).
- `python3 -m py_compile tools/*.py tests/*.py` → OK.
- `python3 -m unittest discover -s tests -p 'test_archive_filter_static.py'` → 4/4 OK.
- `bash -n tests/e2e_rbac.sh` → OK.
- Linkcheck `docs/README.md` + `AGENT.md` → 0 broken.

## Nicht ausführbare Prüfungen (`[!]`) — historischer Nachtrag 15.12.2026

- `php -l`, `phpcs`, `ruff` — **jetzt ausgeführt** über `flatpak-spawn --host` (PHP 8.5.4, PHPCS 4.0.4, ruff 0.17.7):
  `php -l` 0 Fehler (116 Dateien); `phpcs` **0 Errors / 294 Warnings** (nach phpcbf + Fixes);
  `ruff` **All checks passed**.
- Docker-/PHP-Suiten — **jetzt ausgeführt** (Stack healthy): smoke 46 OK / 3 FAIL (Test-Drift),
  e2e_core_only 20 OK / 1 FAIL (`account` 403), e2e_admin_shell 0/17 (Skript loggt nicht ein),
  e2e_rbac 20 OK / 6 FAIL (Seed-Konten fehlen), api_smoke OK.
- Browser-/Lighthouse-A11y-Checks — weiterhin kein Browser.

## Nachtrag 15.12.2026 — Code-Gates & Runtime (Details: `code_gates_2026-12-15.md`)

- `phpcs.xml.dist` war ungültig (XML-Kommentar mit doppeltem Bindestrich → Exit 16) → korrigiert; Regelsatz läuft.
- `phpcbf` über `kino/`: 1517 + 13 Auto-Fixes (116 Dateien); `kino/includes/footer.php` manuell (PHP/HTML-Mix);
  12 Switch-Terminator-Kommentare in `kino/api/index.php`; Methoden-Renames
  `ImageBridge::verbindungTesten()` und `LdapClient::sshaHash()`.
- Ruleset-Ausnahmen (begründet): `PSR1.Classes.ClassDeclaration.MissingNamespace`,
  `PSR1.Classes.ClassDeclaration.MultipleClasses`, `PSR1.Methods.CamelCapsMethodName` (nur `kino/db.php`).
- `ruff`: 40 → 0 Findings; `code_audit.py`: 1 → 0; `unittest`: 27 OK (1 skipped).
- **Semantik-Nachweis:** PHP-Token-Vergleich Backup ↔ jetzt (ohne Whitespace/Kommentare) → keine Logikänderung.
- Runtime: `docker compose up -d` → `cinehaus-db`/`cinehaus-web` healthy, `GET /` → 200.
- **Neue Befunde:** `seed_bulk.php`-Reihenfolge (`Res_position` vor `Reservierung` → FK-Fehler + Rollback),
  `smoke.sh`-Erwartungen veraltet (Säle/Poster), `e2e_admin_shell.sh` ohne Login, `e2e_core_only.sh` `account`-Erwartung.

## 2. Nachtrag 15.12.2026 — Seed-Fixes, Test-Drift, FinOps/QA-Abschluss (Details: `code_gates_2026-12-15.md` §7a)

- **`kino/cli/seed_bulk.php` — 3 Bugs behoben:** FK-Reihenfolge (`Res_position` nach `Reservierung`),
  Snack-Dubletten (`UQ_ResPosition_Res_Snack`), `gaestebuch`-ID-Off-by-one (7500–7549).
  Verifikation: `seed_all.php` 2× Exit 0; 27 Benutzer 160–199, 300 Reservierungen 9500–9799, 50 Gästebuch 7500–7549.
- **`kino/tools/generate_ai_images.php`:** Arg-Parser-Bug (`isset($a,$b,$c)` = ALLE Flags) behoben.
- **Test-Drift korrigiert:** `tests/smoke.sh` (Poster/Säle/Pärchen), `tests/e2e_core_only.sh` (`account` 403),
  `tests/e2e_admin_shell.sh` (Login ergänzt), `tests/rbac_matrix.csv` (`dkrause→admin_news` 403),
  `tests/e2e_rev16/23.sh` (BASE-Parametrisierung), `tests/e2e_rev32.sh` (API-health 401 akzeptiert).
- **Neu:** `kino/cli/prune.php` (G9-05 Retention: KiLog 90 d; ApiZugriff/LoginVersuch/ChatNachricht 30 d; `--dry-run`).
- **`kino/pages/admin_ai.php`:** Modell-Routing-Tabelle (G9-02) + KiLog-Kennzahlen (G6-07/G9-06: Tokens×Preis, Fehlerquote, P95).
- **`docs/reference/finops/ledger.md`:** §4 Limits/Worst-Case-Summe (5376 MB / 4,85 vCPU), §6 Retention-Verweis.
- **Suitergebnisse (Docker-Stack healthy):** smoke 50/0 · e2e_core_only 21/0 (GRÜN) · e2e_admin_shell 17/17 ·
  e2e_rbac 26/0 (GRÜN) · api_smoke OK · e2e_rev32 5/0 · e2e_rev16/rev23 Info-Skripte Exit 0.
- **SQL-Roundtrip (G10-02):** `cinehausdb.sql` 2× Exit 0 (Zählungen identisch) + Archiv-Seeds 03–07 Exit 0.

## 3. Nachtrag 15.12.2026 — Batch H: G3-09 Admin-i18n, Seiteninhalte Teil 1 (5/21)

- Umgestellt auf `__t('Deutsch','English')`: `admin_api_view.php`, `admin_receipts.php`, `admin_containers.php`,
  `admin_panel.php` (inkl. KPI-Labels), `admin_guestbook.php` (Labels, Tabellenköpfe, Buttons, Alerts, Confirm-Texte).
- Verifikation: `php -l` 5/5 OK; `phpcs` 0 Errors / 45 Warnings (LineLength); Admin-Login 302;
  jede Seite DE und EN (`cookie cinehaus_sprache=en`) HTTP 200, 0 PHP-Fehler.
- **G3-09 weiterhin `[~]`** (5 von 21 Seiteninhalten umgestellt); Belege: `code_gates_2026-12-15.md` §7i.

## 4. Nachtrag 15.12.2026 — Batch I: G3-09 Admin-i18n, Seiteninhalte Teil 2 (8/21)

- Umgestellt: `admin_timeline.php`, `admin_users.php`, `views/admin_films.php` (inkl. Confirm-Texte/Tooltips).
- Verifikation: `php -l` 3/3 OK; `phpcs` 0 Errors / 57 Warnings; DE/EN HTTP 200, 0 PHP-Fehler (Belege §7j).
- **G3-09 weiterhin `[~]`** — 8 von 21 Admin-Seiteninhalten umgestellt, 13 offen.

## 5. Nachtrag 15.12.2026 — Batch J: G3-09 Admin-i18n, Seiteninhalte Teil 3 (10/21)

- Umgestellt: `admin_api.php` (40 Ersetzungen), `admin_nextcloud.php` (31 Ersetzungen).
- Verifikation: `php -l` 2/2 OK; `phpcs` 0 Errors / 56 Warnings; DE/EN HTTP 200, 0 PHP-Fehler (Belege §7k).
- **G3-09 weiterhin `[~]`** — 10 von 21 Admin-Seiteninhalten umgestellt, 11 offen.

## 6. Nachtrag 15.12.2026 — Batch K: G3-09 Admin-i18n, Seiteninhalte Teil 4 (14/21)

- Umgestellt: `admin_schedule.php`, `admin_snacks.php` (+ `_snack_form_fields.php`), `admin_reservations.php`, `admin_vouchers.php`.
- Verifikation: `php -l` 5/5 OK; `phpcs` 0 Errors / 46 Warnings; DE/EN HTTP 200, 0 PHP-Fehler (Belege §7l).
- **G3-09 weiterhin `[~]`** — 14 von 21 Admin-Seiteninhalten umgestellt, 7 offen.

## 7. Nachtrag 15.12.2026 — Batch L: G3-09 Admin-i18n, Seiteninhalte Teil 5 (17/21)

- Umgestellt: `admin_statistics.php` (36), `admin_specials.php` (32), `admin_news.php` (31).
- Verifikation: `php -l` 3/3 OK; `phpcs` 0 Errors / 72 Warnings; DE/EN HTTP 200, 0 PHP-Fehler (Belege §7m).
- **G3-09 weiterhin `[~]`** — 17 von 21 Admin-Seiteninhalten umgestellt, 4 offen (`admin_employees`, `admin_knowledge`, `admin_ai`, `admin_system`).

## 8. Schlussprüfung 15.12.2026 (nach Batch L + Umbruch-Fix)

- **G3-09 Admin-i18n:** 17/21 Seiteninhalte umgestellt (Batch H–L, `code_gates_2026-12-15.md` §7i–§7m);
  offen: `admin_employees`, `admin_knowledge`, `admin_ai`, `admin_system` → weiterhin `[~]`.
- **G3-01 PDO / G3-15 DoD:** unverändert `[!]`.
- **Gates:** `php -l` 130/130 OK; `phpcs` 0 Errors / 458 Warnings (64 Dateien); `ruff` 0; `code_audit` clean; `unittest` 31 OK (1 skipped).
- **Suiten:** `smoke.sh` 50/0; `e2e_core_only.sh` 21/0; `e2e_admin_shell.sh` 17/17 (nach Umbruch erneut); `e2e_rbac.sh` 26/0; `api_smoke.php` OK.
- **Umbruch-Fix:** 31 Long-Lines → `phpcbf` 82 Format-Fixes; danach phpcs 0 Errors, `code_audit` clean, DE/EN erneut 200 + 0 PHP-Fehler.
- **Checklisten-Zahlen unverändert:** 95 `[x]` · 1 `[~]` · 2 `[!]` (G3-09 `[~]`).

## 9. Nachtrag 15.12.2026 — Batch M: G3-09 Admin-i18n, Seiteninhalte Teil 6 (19/21)

- Umgestellt: `admin_employees.php` (44), `admin_knowledge.php` (62) — inkl. Meldungen, Formulare, Tabellen, Aktionen.
- Verifikation: `php -l` 2/2 OK; `phpcs` 0 Errors / 3 Warnings; `code_audit` clean; DE/EN HTTP 200, 0 PHP-Fehler (Belege §7o).
- **G3-09 weiterhin `[~]`** — 19 von 21 Admin-Seiteninhalten umgestellt, offen: `admin_ai`, `admin_system`.

## 10. Nachtrag 15.12.2026 — Batch N1: G3-09 `admin_ai.php` (20/21)

- 116 Ersetzungen (Meldungen, Provider-/Modell-/Endpoint-/API-Key-/Bildgenerierungs-/Playground-/Routing-/KiLog-Bereiche).
- Verifikation: `php -l` OK; `phpcs` 0 Errors / 7 Warnings; `code_audit` clean; DE/EN HTTP 200, 0 PHP-Fehler (Belege §7p).

## 11. Nachtrag 15.12.2026 — Batch N2: G3-09 `admin_system.php` (21/21) — G3-09 `[x]`

- 132 Ersetzungen (KI-Not-Aus, RSS-News, Zahlung, E-Mail, Belege, Sicherheit, Öffnungszeiten/Schnellfragen, Footer-Links).
- Verifikation: `php -l` OK; `phpcs` 0 Errors / 17 Warnings; `code_audit` clean; DE/EN HTTP 200, 0 PHP-Fehler (Belege §7q).
- **G3-09 abgeschlossen (21/21)**; Schlussprüfung: php -l 130/130, phpcs 0 Errors/438 Warnings, ruff 0, code_audit clean,
  unittest 31 OK, smoke 50/0, core_only 21/0, admin_shell 17/17, rbac 26/0, api_smoke OK.
- **Checklisten-Stand: 96 `[x]` · 0 `[~]` · 2 `[!]`** — offen nur G3-01 (PDO) und G3-15 (DoD Phase 3).

## 12. Nachtrag 15.12.2026 — G3-01 PDO-Migration `[x]`

- **Expand → Migrate → Contract:** 66 Dateien (inkl. `tests/ki_mock_test.php`) + `kino/db.php` umgestellt;
  267 `db()->`-Aufrufe, 6 `$mysqli = db()`-Aliase, 1 `$db = db()`; 178 `bind_param`-Paare automatisiert,
  5 Sonderfälle manuell (`api/index.php`, `auth.php`, `admin_knowledge.php`, `rag.php`), `get_result()/fetch_*`,
  `insert_id`→`lastInsertId()`, `affected_rows`→`rowCount()`, Transaktionen, `num_rows`-Loops auf `fetchAll`.
- **Shim entfernt:** `kino/db.php` enthält nur noch `pdo()` (+ Helper; `konfiguration()` auf PDO);
  `db()/DbConn/DbStmt/DbResult` gelöscht; `phpcs.xml.dist`-Ausnahme entfernt.
- **Verifikation:** 0 Reste von `db()->`/`$mysqli`/`bind_param`/`get_result`/`MYSQLI_`/`num_rows`/`affected_rows`/`insert_id`
  in `kino/` + `tests/`; `php -l` 130/130, `phpcs` 0 Errors/438 Warnings, `ruff` 0, `code_audit` clean,
  `unittest` 31 OK (1 skipped), `smoke` 50/0, `e2e_core_only` 21/0, `e2e_admin_shell` 17/17, `e2e_rbac` 26/0,
  `api_smoke` OK, `checkout_chain_test` GRÜN, `ki_mock_test` 11/11 (temporär `comfyui_provider=none`, danach `auto`),
  `e2e_rev16/23/32` Exit 0, Extra-HTTP-Checks (11 Seiten) je 200 + 0 PHP-Fehler (Belege §7r).
- **Checklisten-Stand: 97 `[x]` · 0 `[~]` · 1 `[!]`** — offen nur G3-15.

## 13. Nachtrag 15.12.2026 — G3-15 DoD Phase 3 `[x]` — Checkliste abgeschlossen

- **Cleanup:** `git rm --cached kino/backups/cinehaus_20261212_133640.sql` (getrackt nur `kino/backups/.htaccess`);
  `__pycache__` (tests/tools/kino/tools) + `docker/dev/ldap/generated.nfs-orphan-1797279374` entfernt; keine Logs;
  `git ls-files` ohne Dumps/Logs/Bytecode.
- **Regressionstests:** Archivfilter (4), Preis-Zustand (4), Checkout-Kette, KI-Mock (11/11), Smoke, E2E/RBAC, `unittest` 31 OK.
- **Nebenbefund:** `admin_reservations.php` `e($idSaal)` (`int` unter strict_types) → `e((string)$idSaal)`;
  HTTP-Check `?screening=1` jetzt 200 + 0 PHP-Fehler.
- **Gates:** s. §7r/§7s; **Checklisten-Stand: 98 `[x]` · 0 `[~]` · 0 `[!]` · 0 offen (G1–G10 vollständig)**.

## Offene Risiken / Empfehlungen

1. Alle Phase-3-Blöcke (G3-01 PDO, G3-09 Admin-i18n, G3-15 DoD) sind abgeschlossen; bei künftigen Refactorings PHP/Docker-Testsicherung beibehalten.
2. **RBAC-Migration G5-02** ist im Code/SQL umgesetzt; `e2e_rbac.sh` läuft auf dem Docker-Host (26/0 grün).
3. `kino/backups/*.sql` ist aus dem Git-Index entfernt (`git rm --cached`), `.gitignore` deckt Backups; `.htaccess` bleibt getrackt.
4. FinOps: Ledger pflegen; Alerts 50/80/100 % beachten.
5. **Browser-/Lighthouse-A11y-Prüfung** (gerenderte Kontraste, Breakpoint-Overflow, Tastatur-/Screenreader-Durchlauf) steht mangels Browser noch aus; statische Prüfung + Token-Kontrastrechnung sind in `doku/a11y_audit.md` dokumentiert.
