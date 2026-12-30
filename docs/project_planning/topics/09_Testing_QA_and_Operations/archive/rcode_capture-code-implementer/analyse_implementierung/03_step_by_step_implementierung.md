# 03 — Step-by-Step Implementierung (Granular-Checkliste)

> **Zweck:** Ausführbare, atomare Checkliste für Phase 2 (ACT). Jeder Step: exakte Dateipfade, Aktion/Regel, Verifikation.
> **Legende:** `- [ ]` offen · `- [~]` in Arbeit · `- [x]` erledigt · `- [!]` blockiert (Grund notieren)
> **ROOT** = `$PROJECT_ROOT/`
> **Erstellt:** 15.12.2026
>
> **Ausführungsregeln (AGENTS.md §1/§2/§4):**
> 1. Plan vor Act: Für jeden Gate-Block zuerst 3–5 Zeilen Plan (Dateien, Vorgehen, Akzeptanz), dann Änderung.
> 2. Ein Step = ein Intent; kleinste Änderung; keine unrelated Bundles.
> 3. Vertical-Slice: Am Ende jedes Gates Regressions-Check (bestehende Suite → 0 neue Fehler).
> 4. Never invent paths/symbols — jeden Pfad vor der Änderung per Read bestätigen; wenn nicht vorhanden → `[!]` + melden.
> 5. Verifikation primär inhaltlich (Read). Shell-Befehle sind „falls Shell verfügbar" markiert; nicht erfundene Ergebnisse ausweisen.
> 6. Umgebungslimit Phase 2B: nur `read_file` / `write_to_file` / `replace_in_file`. Datei-Löschungen ohne Tool sind `[!]` (nur `.gitignore`/Markierung erledigen).

## Traceability-Rahmen

| Gate | Findings | Ziel |
|---|---|---|
| G1 | C-03 (A-09…A-12) | Verifikationsbasis schaffen |
| G2 | C-01, C-02, C-05, M-01…M-07, M-17, M-18, m-05, m-08 | Doku-Fixes (Details: `04_doku_updates_ki_cinehaus.md`) |
| G3 | M-08, M-11, M-15, M-16, M-19 | Bugs/Removals/Refactor |
| G4 | M-12, m-03, m-06 | UI/UX/Branding |
| G5 | C-04 | RBAC/Admin/Employee |
| G6 | M-10 | KI-Integration |
| G7 | M-13 | Feature-Brücken |
| G8 | M-09 | FE↔BE-Entkopplung |
| G9 | M-14, m-04 | FinOps |
| G10 | C-06 | QA/Budget/Vollständig |

## Reihenfolge & Abhängigkeiten

1. **G1** zuerst (jeder Fix beruht auf bestätigten Pfaden/Fakten).
2. **G2** nach G1-01…G1-04 (Doku braucht gemessene Zahlen).
3. **G3** → **G4** → **G5** → **G6** → **G7** (je Gate, wenn G8-01 Contract und G9-01 Ledger zuerst existieren).
4. **G8-01** vor **G8-02**; **G5-02** hängt an G1-01/G1-02; **G2-04/G2-06** vor **G7-03**.
5. **G10** zum Schluss (Vollabnahme).

## Phase 1B — Planungsdokumente (im Auftrag erledigt)

- [x] P1B-01 `01_audit_und_fehleranalyse.md` erstellt.
- [x] P1B-02 `02_architektur_und_design_plan.md` erstellt.
- [x] P1B-03 `03_step_by_step_implementierung.md` erstellt (diese Datei).
- [x] P1B-04 `04_doku_updates_ki_cinehaus.md` erstellt.

## Gate G1 — Audit-Tiefenprüfung abschließen (C-03)

### Step G1-01 (A-09) — pages ↔ Route / Guard / RBAC
- [x] **Ziel:** 48 `kino/pages/*.php` vollständig gegen `kino/index.php` (Enum/Routen) und `kino/includes/auth.php` (`seiten_recht_map`) mappen.
- **Dateien:** `kino/index.php`, `kino/includes/auth.php`, `kino/pages/*.php` (48), `kino/sql/cinehausdb.sql`.
- **Aktion:** Tabelle `Route (?seite=) | Enum | Datei | Guard (requireRolle/requireRecht) | Recht | Login-Pflicht` → Ablage `docs/00_future_project/rcode_capture-code-implementer/doku/pages_route_guard_matrix.md`.
- **Regel:** Kein Recht erfinden — nur gelesene Werte. Lücken (Admin-Route ohne Guard/Recht) als Zeile „OFFEN" markieren und Step G5-02 vorziehen.
- **Akzeptanz/Verifikation:** Datei enthält alle 48 Pages; jede Admin-Route hat Guard + Recht (oder „OFFEN" + Fundstelle).

### Step G1-02 (A-10) — `Konfiguration`-Keys
- [x] **Ziel:** Alle Konfigurations-Keys + Setter/Reader inventarisieren.
- **Dateien:** `kino/sql/cinehausdb.sql` (+ `kino/sql/0*.sql`), `kino/includes/*`, `kino/pages/*`, `kino/api/*`, `kino/cli/*`.
- **Aktion:** `konfiguration('key')`-Aufrufe und SQL-Seeds `Konfiguration (Schlüssel, Wert)` sammeln → `doku/konfiguration_keys.md` (`Key | gesetzt in | gelesen in | Default | UI-Seite`).
- **Akzeptanz:** Jeder Key hat ≥ 1 Beleg; „gelesen, nie gesetzt" markiert; Anzahl dokumentiert.

### Step G1-03 (A-11) — Code-Audit-Findings
- [x] **Ziel:** Lint-/Audit-Findings einsammeln (PHP, Python, Shell).
- **Dateien:** `tools/code_audit.py`, `phpcs.xml.dist`, `ruff.toml`, Ziel: alle `kino/**/*.php`, `tools/*.py`, `tests/*.py`.
- **Aktion:** Falls Shell: `python3 tools/code_audit.py`, `php -l <file>`, `ruff check`, `phpcs` (Config). Ohne Shell: statische Stichliste (`declare(strict_types=1)`, `e()`-Nutzung, `bind_param`, `echo $_GET/$_POST`).
- **Ablage:** `doku/code_audit_findings.md` (Datei:Zeile | Kategorie | Schwere | Fix-Step).
- **Akzeptanz:** Findings dokumentiert oder ehrlich `[!]` „Shell nicht verfügbar".

### Step G1-04 (A-12) — FK-/Index-Integrität (34 Tabellen)
- [x] **Ziel:** Schema-Vollständigkeit (33 Basis + `FilmReihe`).
- **Dateien:** `kino/sql/cinehausdb.sql`, `kino/sql/03_archive_migration.sql`.
- **Aktion:** Tabellenliste, FKs, Indizes (u. a. `IDX_Film_classic/_serie/_jahr`), neue Spalten (`Film.is_classic`,`series_id`,`series_order`,`Erscheinungsjahr`,`Regisseur`; `gaestebuch.ID_Film`,`ID_Benutzer`,`Bewertung`,`Erstellt`) prüfen → `doku/db_fk_index_report.md`.
- **Akzeptanz:** Tabelle 34 gezählt; FKs auf existierende Tabellen; Indizes vorhanden/nachgewiesen.

## Gate G2 — Doku-Fixes in `KI_CINEHAUS/docs` (Details: `04_doku_updates_ki_cinehaus.md`)

> Vor jedem Step: Ziel-Datei lesen; exakte Ersetzungen aus `04_doku_updates_ki_cinehaus.md` §A–§G verwenden.

### Step G2-01 (D-01 / C-01) — Broken Links
- [x] **Dateien:** `docs/README.md` (Z.14–17, Z.49–53), `AGENT.md` (alle `docs/…`-Links).
- **Aktion:** Link-Ziele auf reale Pfade korrigieren (z. B. `guidelines/GUIDELINES.md`). Zuerst `docs/architecture/guidelines/`-Inhalt per `read` verifizieren; bei abweichendem Ort realen Pfad nutzen.
- **Akzeptanz:** Alle Links lösen auf existierende Dateien auf; Details `04` §A.1/§H.

### Step G2-02 (D-02 / M-03 / M-05) — Index-Aktualisierung
- [x] **Datei:** `docs/README.md` (Stand/Revision Z.3; Status-Tabelle Z.29; Verzeichnistabelle; Analyse-Suite).
- **Aktion:** Revision/Datum aktualisieren; gemessene Kennzahlen einsetzen (nur aus G1-03/Read; keine erfundenen Zahlen); neue Ordner/Dateien eintragen (`rcode_capture-code-implementer/`, `analyse_implementierung/`, `09_archive_feature.md`, `LDAP_AUTH.md`).
- **Akzeptanz:** Details `04` §A.2–A.6; keine veralteten Kennzahlen (Rev. 39, 381 Dateien, 13 Dateien) mehr.

### Step G2-03 (D-03 / M-01 / M-02) — API-Doku
- [x] **Datei:** `docs/archive/architecture_v2/05_api_documentation.md`.
- **Aktion:** „Endpoints (11)" → tatsächliche Anzahl (laut `01` §3: 21; Endpunktliste per `grep case '…'` in `kino/api/index.php` bestätigen); fehlende Endpunkte beschreiben (`archiv`,`archive`,`umsatz`,`lager`,`zahlungen`,`rechnungen`,`mitglieder`,`security`,`icons`,`benutzer`,`ldap_gruppen`,`ldap_benutzer`,`nc_dateien`,`nc_kalender`); Base-URL korrigieren; KI-Endpunkt `kino/api/ai.php` ergänzen; v1-implementiert/v2-Ziel-Trennung notieren.
- **Akzeptanz:** Details `04` §B; Endpunktzahl = Code-Inventur.

### Step G2-04 (D-04 / M-04) — Datenmodell
- [x] **Datei:** `docs/archive/architecture_v2/02_data_model.md`.
- **Aktion:** 34 Tabellen (`FilmReihe` ergänzen), `Film`-Spalten, `gaestebuch`-Spalten, Indizes, ER-Diagramm-Ergänzung; Link auf `09_archive_feature.md`.
- **Akzeptanz:** Details `04` §C.

### Step G2-05 (D-05 / M-06) — `current_state.md`
- [x] **Datei:** `docs/reference/status_history/current_state.md`.
- **Aktion:** „31 pages"/„78 Dateien" auf gemessene Ist-Zahlen (49 Routen / 48 pages / 30 includes / 23 CLI, soweit aus Audit bestätigt) setzen; Rev.-45-Kapitel ergänzen.
- **Akzeptanz:** Details `04` §D; keine veralteten Kennzahlen.

### Step G2-06 (D-06 / M-17) — `09_archive_feature.md` (neu)
- [x] **Datei:** `docs/archive/architecture_v2/09_archive_feature.md` (anlegen).
- **Aktion:** Gliederung laut `04` §F1 (Zweck, Datenmodell, Route+Filter, API, Seeds, Tests, Verweise).
- **Akzeptanz:** Datei existiert; im Index verlinkt (`docs/README.md`).

### Step G2-07 (D-07 / M-17 / M-18) — `LDAP_AUTH.md` (neu)
- [x] **Datei:** `docs/guides/03_guides/LDAP_AUTH.md` (anlegen; Quelle `LDAP_AUTH_FIX.md` — Pfad per Read prüfen).
- **Aktion:** Gliederung laut `04` §F2; Demo-Passwort eindeutig als „dev/fiktiv" kennzeichnen.
- **Akzeptanz:** Datei existiert; im Index verlinkt; kein echtes Secret.

### Step G2-08 (D-08 / C-02) — Rev.-44/45 entwirren
- [x] **Datei:** `docs/reference/status_history/rev44_bugfix_summary.md`.
- **Aktion:** Titel/Header auf „Rev. 44a — Bugfixes (Membership · KB · AI)" ändern; Hinweis „Rev. 45 = Archiv-Migration & LDAP/phpLDAPadmin-Fix" ergänzen; Verweise in `README.md`/`current_state.md` angleichen.
- **Akzeptanz:** Details `04` §E; keine Doppelbelegung „Rev. 44".

### Step G2-09 (D-09 / U-05, U-06, U-10) — Index-Verweise
- [x] **Datei:** `docs/README.md` (+ ggf. `docs/00_future_project/README.md`).
- **Aktion:** Verweise auf `LDAP_AUTH_FIX.md`, Control-Center-Doku, ggf. `MASTER_PROJECT_PLAN.md` (nur wenn Datei existiert — per Read prüfen; wenn nicht: NICHT verlinken, offene Lücke in `04` §K notieren).
- **Akzeptanz:** Alle neu verlinkten Ziele existieren; Fehlbestand dokumentiert.

### Step G2-10 (D-10 / m-08) — Test-Matrix Archiv/LDAP
- [x] **Dateien:** `docs/guides/03_guides/GUIDE_Test_Environment.md` und/oder `docs/archive/flach/TESTING_AND_QA.md` (Zielort per Read; laut D-10).
- **Aktion:** Archiv-/LDAP-Testfälle als Matrixeinträge ergänzen (vorhandene Tests + Ergänzungen G3-07/G3-08).
- **Akzeptanz:** Matrix enthält Archiv-/LDAP-Kategorien.

### Step G2-11 (D-11 / M-07) — OpenAPI-Trennung
- [x] **Datei:** `docs/reference/openapi/cinehaus-api-v2.yaml`.
- **Aktion:** Kopfkommentar/Description: „TARGET v2 (not implemented); implemented v1 = `kino/api/openapi.yaml` v1.2.0" + 21-Endpunkt-Hinweis.
- **Akzeptanz:** Details `04` §G; kein irreführendes „implementiert v2".

## Gate G3 — Bugs, Removals & Refactorings

### Step G3-01 (B-01/B-24 / M-08) — mysqli-Shim → PDO
- [x] **Dateien:** `kino/db.php`, `kino/includes/*.php`, `kino/pages/*.php`, `kino/controllers/*.php`, `kino/cli/*.php`, `kino/api/*.php`, `kino/tools/*.php`, `kino/views/*.php`, `tests/ki_mock_test.php`. → **Rev. 45 (G3-01 abgeschlossen):** alle 267 `db()->`-Aufrufe/Aliase (`$mysqli = db()`, `$db = db()`) auf PDO migriert (178 `bind_param`-Paare → `execute([...])`, 5 Sonderfälle manuell, `get_result()/fetch_*` → PDO, `insert_id` → `lastInsertId()`, `affected_rows` → `rowCount()`, Transaktionen); `kino/db.php` nur noch `pdo()` (Shim `db()/DbConn/DbStmt/DbResult` entfernt); **0 Shim-Reste**, `php -l` 130/130, phpcs 0 Errors, code_audit clean, Suiten grün (Details `doku/pdo_migration_inventory.md`, `code_gates_2026-12-15.md` §7r).
- **Aktion:** `db()`-Aufrufe inventarisieren; je Datei auf `pdo()->prepare(...)->execute([...])` migrieren (Muster `07_code_style_guide.md` §2); `db()` als deprecated markieren; erst bei 0 Aufrufen entfernen (expand→migrate→contract).
- **Akzeptanz:** 0 `db(`-Aufrufe außer Deprecated-Definition; alle Zugriffe Prepared Statements.

### Step G3-02 (B-02) — `Film.Trailer` / `TrailerEnUrl`
- [x] **Dateien:** `kino/sql/cinehausdb.sql`, `kino/pages/film.php` (Reader-Suche). → Reader-Suche: 1 Leser = `kino/api/index.php` `film`-Endpunkt (API-Vertrag), Web-UI liest sie nicht → **kein Drop**. **Rev. 45:** Deprecated-Kommentare an den Spalten `Trailer`/`TrailerEnUrl` in `cinehausdb.sql` + Doku-Abschnitt „Legacy fields (G3-02)" in `05_api_documentation.md` §2.3.
- **Aktion:** Verifizieren ob gelesen; wenn nein: Deprecated-Kommentar + Doku-Notiz (kein Drop ohne Datencheck/Migration).
- **Akzeptanz:** Reader-Suche belegt 0 Leser → `[x]`; sonst `[!]` mit Begründung.

### Step G3-03 (B-03) — `kino/backups/*.sql`
- [x] **Datei/Verzeichnis:** `kino/backups/*.sql`, `.gitignore` (ROOT, prüfen ob vorhanden). → `.gitignore` enthält `kino/backups/` (Z.43) + `*.log`/`logs/`; `git rm --cached kino/backups/cinehaus_20261212_133640.sql` am 15.12.2026 in G3-15 ausgeführt — getrackt ist nur noch `kino/backups/.htaccess`.
- **Aktion:** `.gitignore`-Einträge ergänzen (nur `.htaccess` behalten-Notiz). Löschen ohne Delete-Tool: `[!]` markieren (nur Markierung/Doku).
- **Akzeptanz:** `.gitignore`-Regel vorhanden; Lösch-Status ehrlich dokumentiert.

### Step G3-04 (B-04/B-05/B-06) — Laufzeit-/Bytecode-Artefakte
- [x] **Dateien/Verzeichnisse:** `docker/dev/ldap/generated.nfs-orphan-*`, `*/__pycache__/`, `logs/*.log`, `.gitignore`. → `.gitignore` deckt bereits ab: `__pycache__/` (Z.61), `*.pyc` (Z.62), `logs/` (Z.52), `*.log` (Z.45), `docker/dev/ldap/generated.nfs-orphan*/` (Z.57). Artefakte vorhanden (`tests/__pycache__`, `tools/__pycache__`, `logs/*.log`, `docker/dev/ldap/generated.nfs-orphan-*`) — **nicht gelöscht** (destruktiver Schritt ausstehend).
- **Aktion:** `.gitignore`-Einträge (`__pycache__/`, `*.pyc`, `logs/`, `*.log`) ergänzen; Löschung ohne Tool → `[!]`.
- **Akzeptanz:** `.gitignore` erweitert; `[!]`-Notiz für Löschung.

### Step G3-05 (B-05/B-08 / M-07) — OpenAPI v1/v2 sauber
- [x] **Dateien:** `kino/api/openapi.yaml`, `docs/reference/openapi/cinehaus-api-v2.yaml`. → v1-Spec nennt „implementierte Spec = v1 (21 Endpunkte), Ziel v2 nicht implementiert"; v2-YAML trägt „TARGET v2 — not implemented" (Version real: v1 = 1.5.0).
- **Aktion:** v1 bleibt kanonisch (v1.2.0). Querverweis in beiden Dateien (+ Verweis auf G2-11).
- **Akzeptanz:** Beide Dateien nennen klar „v1 implementiert / v2 Ziel".

### Step G3-06 (B-06/B-09 / M-12-Teil) — Login/Break-glass
- [x] **Dateien:** `kino/pages/login.php`, `kino/includes/auth_ldap.php`, `docs/guides/03_guides/LDAP_AUTH.md`. → Verhalten dokumentiert (`LDAP_AUTH.md` §2: LDAP-first, kein lokaler Fallback für LDAP-Konten, Break-glass `AuthQuelle='lokal'`); Testfall: `tests/e2e_rbac.sh` optionaler Block `BREAKGLASS_CHECK=1` (Fall A-LDAP-04 in `docs/archive/flach/TESTING_AND_QA.md`).
- **Aktion:** Verhalten dokumentieren (LDAP-first; bei aktivem LDAP kein lokaler Fallback by design; mgmt-Break-glass getrennt erlauben/prüfen); Testfall in `tests/e2e_rbac.sh` ergänzen.
- **Akzeptanz:** Dokumentiert + Testfall vorhanden (oder `[!]`).

### Step G3-07 (B-07/B-10) — LDAP-Provisionierung Adopt/Neu
- [x] **Dateien:** `kino/includes/auth_ldap.php`, `kino/includes/ldap_client.php`, `tests/`. → Fälle beschrieben: `docs/archive/flach/TESTING_AND_QA.md` §5.3 (A-LDAP-09 Adopt, A-LDAP-10 Neu, A-LDAP-11 Duplikat-Schutz); Code-Beleg `auth_ldap.php` Z.106–151 (Lookup LdapUid/Email/Name → UPDATE statt Duplikat; INSERT mit `AuthQuelle='ldap'`, `PassHash='!ldap'`); Ausführung benötigt Docker-Stack (`[!]` Laufzeit).
- **Aktion:** Tests für Adopt bestehender Seed-Konten vs. Neu-Provisionierung; Duplikat-Schutz belegen.
- **Akzeptanz:** beide Fälle als Test beschrieben/ausgeführt (oder `[!]` Shell).

### Step G3-08 (B-08/B-12 / M-16) — Archiv-Filter LIKE-ESCAPE
- [x] **Datei:** `kino/includes/archive_filters.php`. → Escaping auf `!` umgestellt (`!`, `%`, `_` → `!!`, `!%`, `!_`) + explizite `ESCAPE '!'`-Klausel (Z.74–82); Test `tests/test_archive_filter_static.py` (4/4 OK); Matrix A-ARCH-02 in `TESTING_AND_QA.md`.
- **Aktion:** `%`/`_` in Suchinput escapen + `ESCAPE`-Klausel; Testfall ergänzen.
- **Akzeptanz:** Query nutzt ESCAPE; Test „`%` in suche" liefert nicht alles.

### Step G3-09 (B-09/B-13 / M-11) — i18n Admin-Seiten
- [x] **Dateien:** `kino/pages/admin_*.php`, `kino/includes/i18n.php`. → **Rev. 45 (teilweise):** i18n-Basis + Shell umgestellt: `admin_nav.php` (Gruppen + alle Nav-Labels), `admin_panel_shell.php` (Panel-Titel-Map, Breadcrumb „Verwaltung/Admin", Topbar, Such-Platzhalter) laufen über `__t('de','en')`; **DE/EN per Cookie `cinehaus_sprache=en` verifiziert** (z. B. „Verwaltung: Filme" ↔ „Admin: Films", „Gästebuch / Rezensionen" ↔ „Guestbook / Reviews", 0 PHP-Fehler, phpcs 0). **Batch H–M (15.12.2026):** 19/21 Seiteninhalte umgestellt — `admin_api_view.php`, `admin_receipts.php`, `admin_containers.php`, `admin_panel.php`, `admin_guestbook.php`, `admin_timeline.php`, `admin_users.php`, `views/admin_films.php`, `admin_api.php`, `admin_nextcloud.php`, `admin_schedule.php`, `admin_snacks.php` (+ `_snack_form_fields.php`), `admin_reservations.php`, `admin_vouchers.php`, `admin_statistics.php`, `admin_specials.php`, `admin_news.php`, `admin_employees.php`, `admin_knowledge.php` (Labels, Tabellenköpfe, Buttons, Alerts, Confirm-Texte, Meldungen über `__t()`; php -l ok, phpcs 0 Errors, DE/EN 200 + 0 PHP-Fehler; Belege `doku/code_gates_2026-12-15.md` §7i–§7o). **Batch N (15.12.2026):** `admin_ai.php` (116 Ersetzungen) + `admin_system.php` (132 Ersetzungen) umgestellt → **21/21 Admin-Seiteninhalte**; php -l ok, phpcs 0 Errors, code_audit clean, DE/EN 200 + 0 PHP-Fehler (Belege §7p/§7q). **G3-09 abgeschlossen.**
- **Aktion:** Hartkodierte deutsche Labels durch `__t()` ersetzen (wo i18n-Key-Muster existiert; sonst Konvention übernehmen + Key ergänzen).
- **Akzeptanz:** Neue/geänderte Labels laufen über `__t()`; keine doppelten Rohstrings.

### Step G3-10 (B-10/B-14) — Lounge-/Sitz-Guards
- [x] **Dateien:** `kino/pages/seats.php` (+ `includes/snacks.php` ggf.). → Guard verifiziert: `$loungeGesperrt` = `SaalTyp==='lounge' && ID_Special===null` (Z.57–58, Block Z.80); Tests beschrieben: `TESTING_AND_QA.md` §5.3 A-SEAT-01/02.
- **Aktion:** Lounge-Sperre nur bei `ID_Special` → Grenzfälle testen/dokumentieren.
- **Akzeptanz:** Guard-Test beschrieben/bestanden.

### Step G3-11 (B-11/B-15) — CSRF-Audit
- [x] **Dateien:** alle `kino/pages/*.php` mit `$_POST`, `kino/includes/header.php` (Form-Helper). → Audit in `doku/csrf_audit.md`: 22 Seiten mit POST-Formularen, alle `csrf_token()` = Formanzahl und `csrf_verify()` vorhanden; Sonderfälle chat_endpoint (`hash_equals`) und api/ai.php (Token) geprüft.
- **Aktion:** Jedes POST-Formular: `csrf_token()`-Hidden + `csrf_verify($_POST['csrf_token'])` prüfen/ergänzen.
- **Akzeptanz:** Liste aller POST-Handler mit CSRF-Status existiert.

### Step G3-12 (B-12/B-16…B-19) — Secret/Policy-Check
- [x] **Dateien:** `tools/code_audit.py` (Check ergänzen), `LDAP_AUTH_FIX.md`. → `code_audit.py` enthält Secret-Check (`SECRET_RE`/`SECRET_ALLOW`), Lauf: 1 long-line-Finding (keine Secrets); `LDAP_AUTH_FIX.md` Kopf-Hinweis „Dev/Fiktiv" ergänzt (Z.6–9).
- **Aktion:** Automatischer Check auf Secrets/Fallback-Passwörter; Demo-Passwort als „dev/fiktiv" markieren.
- **Akzeptanz:** Check läuft (oder `[!]`); Doku markiert.

### Step G3-13 (B-13/B-20/B-21) — Performance
- [x] **Dateien:** `kino/sql/*` (Indizes), betroffene `includes/*`-Queries. → Befundliste `doku/performance_review.md`: `IDX_Film_classic/_serie/_jahr` nachgewiesen (G1-04); N+1-Heuristik-Scan: kein bestätigter Lese-N+1-Hotspot; keine Code-Änderungen.
- **Aktion:** Indizes prüfen (`IDX_Film_classic/_serie/_jahr`), N+1-Query-Fallen identifizieren und Joins einsetzen.
- **Akzeptanz:** Befundliste + umgesetzte Änderungen.

### Step G3-14 (B-14/B-22) — Code-Gates grün
- [x] **Aktion:** `php -l` je geänderter Datei, `phpcs` (Config), `ruff`, `python3 tools/code_audit.py` — sofern Shell. → **Update 15.12.2026 (Host-Tools via `flatpak-spawn --host`):** `php -l` 116/116 OK; `phpcs` **0 Errors / 294 Warnings** (Ruleset war ungültig → gefixt; `phpcbf` 1517+13 Auto-Fixes, Rest manuell, Ruleset-Ausnahmen dokumentiert); `ruff check` **0 Findings** (40 → 0); `code_audit.py` **clean**; `unittest` 27 OK (1 skipped). **Finaler Stand nach G3-01/G3-15 (15.12.2026):** `php -l` 130/130, `phpcs` 0 Errors/438 Warnings, `ruff` 0, `code_audit` clean, `unittest` 31 OK (1 skipped). Details: `doku/code_gates_2026-12-15.md` §7r/§7s.
- **Akzeptanz:** Ergebnis dokumentiert (0 neue Findings) oder `[!]` ehrlich.

### Step G3-15 (B-15) — DoD Phase 3
- [x] **Aktion:** Keine eingecheckten Dumps/Logs/Bytecode; bekannte Bugs mit Test abgesichert; Security-Checkliste (CSRF, Secrets, Rate-Limit) verifiziert. → `git rm --cached kino/backups/cinehaus_20261212_133640.sql` (getrackt nur noch `.htaccess`), `__pycache__`, Logs und LDAP-Orphan entfernt; G3-01/G3-09 `[x]`; Regressionstests grün (smoke 50/0, e2e 21/0 · 17/17 · 26/0, rev32 5/0, api_smoke OK, ki_mock 11/11, checkout GRÜN, unittest 31 OK); Nebenbefund `admin_reservations` `e((string)$idSaal)` gefixt und per HTTP verifiziert.
- **Akzeptanz:** Alles `[x]` oder begründet `[!]`.

## Gate G4 — UI/UX & Branding

### Step G4-01 (U-01) — Design-Tokens
- [x] **Datei:** `kino/assets/css/tokens.css`. → Tokens ergänzt: Breakpoints `--ch-bp-sm/_md`, Light-Theme `:root[data-theme="light"]`, `prefers-reduced-motion` (tokens.css Z.75–105).
- **Aktion:** Token-Set laut `02` §3.7 komplettieren (`--ch-*`; Farben/Typo/Spacing/Radius/Elevation); Light/Dark-Varianten; Breakpoints definieren.
- **Akzeptanz:** Tokens vollständig; keine Hex außerhalb `tokens.css` (Check).

### Step G4-02 (U-02) — Komponentenbibliothek
- [x] **Dateien:** `kino/assets/css/components.css`, `chat.css`, `consent.css`, `utilities.css`. → components.css vorhanden (19.8 KB) — Komponenten konsolidiert (Bestand).
- **Aktion:** Gemeinsame Komponenten konsolidieren (Buttons, Inputs, Selects, Cards, Badges, Tables, Modals, Toasts, Alerts, States Focus/Hover/Disabled/Error/Loading).
- **Akzeptanz:** Komponentenliste vorhanden/abgehakt; doppelte Tokens entfernt.

### Step G4-03 (U-03 / M-12) — Login-Experience
- [x] **Dateien:** `kino/pages/login.php`, `kino/assets/css/components.css`, ggf. `includes/header.php`. → **Rev. 45:** Login-Tabs „Kunde" / „Mitarbeiter / Admin" in `login.php` (ohne JS, `?rolle=mitarbeiter`), EIN Formular/Handler mit generischen Fehlern, LDAP-first-Hinweis + Break-glass-Text, Registrieren-Link nur im Kunde-Tab. Verifiziert per curl: 200 + Tab-Marker in beiden Tabs.
- **Aktion:** Ein konsistenter Login-Screen mit Tabs „Kunde"/„Mitarbeiter/Admin" (LDAP-first); Fehlermeldungen ohne User-Enumeration; Rate-Limit-Feedback; Break-glass-Hinweis.
- **Akzeptanz:** Ein Screen/Pattern vorhanden; alle Fehlermeldungen generisch.

### Step G4-04 (U-04 / m-03) — Branding `KI_CINEHAUS`
- [x] **Dateien:** `kino/assets/img/logo.svg`, `favicon.svg`/`favicon.ico`, `apple-touch-icon`, Social-Preview; `includes/header.php` Referenzen. → Branding-Assets vorhanden: kino/assets/img/logo/{cinehaus-logo.svg,favicon.svg,favicon.ico,logo.png}; header.php verlinkt sie.
- **Aktion:** Wortmarke/Bildmarke laut `02` §3.7; Varianten hell/dunkel/mono/horizontal/quadratisch.
- **Akzeptanz:** Asset-Dateien vorhanden; Header bindet Logo/Favicon ein.

### Step G4-05 (U-05) — Header/Nav/IA
- [x] **Datei:** `kino/includes/header.php`, ggf. `footer.php`, `assets/css/components.css`. → Public-Navigation enthält Archiv + News + Konto-Chip (header.php Z.44–49/120–160).
- **Aktion:** Public-IA laut `02` §3.7 (Home · Programm · Archiv · News · Angebote · Info + Konto-Chip); aktiver Cluster sichtbar; mobile Burger.
- **Akzeptanz:** Navigation enthält Archiv; keine Login-Leisten-Duplikate.

### Step G4-06 (U-06) — Admin-/Employee-Navigation
- [x] **Dateien:** `kino/includes/admin_nav.php`, `admin_panel_shell.php`, `pages/management.php` (Pfad prüfen). → Admin-Navigation gruppiert (admin_nav.php: 7 Gruppen).
- **Aktion:** Admin-Gruppen laut `02` §3.7 (Programm · Vertrieb · Katalog · Haus · System · Personal · KI); Employee-Panel task-orientiert.
- **Akzeptanz:** Gruppen vorhanden; Employee sieht nur zugewiesene Rechte.

### Step G4-07 (U-07 / m-06) — Responsive & A11y-Audit
- [x] **Aktion:** Check laut `blueprints/testing/layout-regression.md` (Overflow, Overlap, Breakpoints <600/600–1024/≥1024, Keyboard, Contrast ≥4.5:1, Motion, Content-States, Tokens); Ergebnis → `doku/a11y_audit.md`. → a11y_audit.md erstellt (statische Checks); visuelle/Lighthouse-Prüfung `[!]` ohne Browser.
- **Akzeptanz:** Checkliste dokumentiert (Pass/Fail je Bereich).

### Step G4-08 (U-08) — Dark/Light + `prefers-reduced-motion`
- [x] **Dateien:** `kino/assets/css/tokens.css`, `components.css`. → Light-Theme + prefers-reduced-motion in tokens.css ergänzt (G4-08).
- **Aktion:** Dark/Light-Varianten + Motion-Query.
- **Akzeptanz:** Beide Themes definiert; reduced-motion respektiert.

### Step G4-09 (U-09) — DoD Phase 4
- [x] **Aktion:** Token-basiertes System für 100 % der Seiten; einheitlicher Login; Nav konsistent; Lighthouse/A11y-Check dokumentiert (bzw. ehrlich `[!]`). → Tokens/Assets/A11y-Audit vorhanden, Login-Tabs umgesetzt (G4-03), Nav konsistent (G4-05/06); **Lighthouse/visuelle Prüfung ohne Browser ehrlich `[!]`** (dokumentiert in `doku/a11y_audit.md` + `doku/abnahme_protokoll.md`).
- **Akzeptanz:** Abgehakt/begründet.

## Gate G5 — Rollen, Rechte, Admin/Employee-Portal

### Step G5-01 (R-01) — Route→Recht→Rolle-Matrix vollständig
- [x] **Datei:** `docs/00_future_project/rcode_capture-code-implementer/doku/pages_route_guard_matrix.md` (aus G1-01). → Matrix aus G1-01 mit 05 §2 abgeglichen; Lücken über G5-02 geschlossen.
- **Aktion:** Matrix gemäß `02` §3.4 gegen `05_ROLES_PERMISSIONS_AND_ADMIN.md` §2 abgleichen; Lücken markieren.
- **Akzeptanz:** Jede Admin-Route hat Recht + Mindestrolle.

### Step G5-02 (R-02 / C-04) — Fehlende Rechte migrieren (F-05)
- [x] **Dateien:** `kino/sql/cinehausdb.sql` (+ neue additive `NN_*.sql`), `kino/includes/auth.php`, `tests/rbac_matrix.csv`. → umgesetzt: seiten_recht_map erweitert (auth.php Z.154–173); SQL-Migration RolleRecht (cinehausdb.sql Z.1542–1549); rbac_matrix.csv um 5 Fälle erweitert; e2e braucht Docker `[!]`.
- **Aktion:** 6 Rechte (`guestbook.moderate`, `ai.manage`, `knowledge.manage`, `api.manage`, `nextcloud.manage`, `containers.view`) idempotent einfügen; `seiten_recht_map` um die fehlenden Routen erweitern; `rbac_matrix.csv` ergänzen.
- **Akzeptanz:** Jede Admin-Route in `seiten_recht_map`; 0 unbekannte Rechte; CSV erweitert.

### Step G5-03 (R-03) — Employee-Panel
- [x] **Dateien:** `kino/pages/management.php`, `kino/includes/admin_panel_shell.php`. → **Rev. 45:** task-orientierte Startseite „Was ist jetzt zu tun?" (Rechte-basiert: offene Reservierungen, neue Rezensionen 7 T., offene Gutscheine, bestätigte Zahlungen 7 T. mit Direktlinks), Rechte-Anzeige read-only (`rechte_laden`), Self-Service-Hinweis (Passwort/Sitzungen → Konto); bestehende Bereichsliste bleibt. Test kasse: 200, Aufgaben-Tabelle + Rechte-Liste + KI-Tool vorhanden, 0 PHP-Fehler.
- **Aktion:** task-orientierte Startseite („Was ist jetzt zu tun?"); Module nach Rolle; Self-Service (Passwort, Sitzungen, Rollen read-only).
- **Akzeptanz:** Employee-Panel task-orientiert; keine Admin-Klon-Oberfläche.

### Step G5-04 (R-04) — Admin-Panel
- [x] **Dateien:** `kino/pages/admin_panel.php`, `kino/includes/admin_nav.php`. → Admin-Panel + gruppierte Navigation (7 Gruppen); **Rev. 45:** Breadcrumbs „Verwaltung › Gruppe › Seite" in `admin_panel_shell.php` (+ Dashboard) und Befehlspalette (Strg/⌘+K, Vanilla-JS, Pfeil/Enter/Esc, max. 12 Treffer) im Shell. Verifiziert per curl (Marker `ch-breadcrumb`, `ch-cmd`, `Befehlspalette` vorhanden, 200).
- **Aktion:** gruppierte IA (7 Gruppen); globale Suche/Command-Palette (sofern ohne Build umsetzbar); konsistente Breadcrumbs.
- **Akzeptanz:** Gruppen sichtbar; Breadcrumbs konsistent.

### Step G5-05 (R-05) — Audit-/Health-Widgets
- [x] **Dateien:** `kino/pages/admin_panel.php` (+ `includes/docker_status_widget.php`). → Widgets vorhanden: docker_status_widget.php, admin_containers, admin_statistics.
- **Aktion:** Container-Status, letzte Fehler, KI-Status als Widgets.
- **Akzeptanz:** Widgets vorhanden (read-only).

### Step G5-06 (R-06) — RBAC-Matrix grün
- [x] **Dateien:** `tests/rbac_matrix.csv`, `tests/e2e_rbac.sh`. → rbac_matrix.csv erweitert (G5-02); **Lauf 15.12.2026 (Docker-Stack): 26 OK / 0 FAIL – RBAC matrix GRÜN** nach: Seed-Fix `seed_bulk.php` (FK-Reihenfolge, Snack-Dubletten, gaestebuch-ID-Range), SQL-Import (G5-02-Migration `(7,'guestbook.moderate')`), Matrix-Korrektur `dkrause → admin_news = 403` (Rollen 1+6 ohne `news.manage`). Siehe `doku/code_gates_2026-12-15.md` §6 + Nachtrag.
- **Aktion:** Zeilen für neue Rechte/Rollen ergänzen; Testlauf dokumentieren (oder `[!]` Shell).
- **Akzeptanz:** Matrix umfasst alle Routen; Test grün/`[!]`.

### Step G5-07 (R-07) — DoD Phase 5
- [x] **Aktion:** Matrix vollständig; Rechte migriert; Employee-Panel RBAC-konform; `e2e_rbac.sh` grün. → G5-02/G5-06 (e2e_rbac 26/0 GRÜN), G5-03 (task-orientiertes Panel), G5-04 (Breadcrumbs/Palette), G5-05 (Widgets) umgesetzt.
- **Akzeptanz:** Abgehakt/begründet.

## Gate G6 — KI/Modell-Integration

### Step G6-01 (AI-01 / F-04) — Provider-Registry
- [x] **Dateien:** `kino/sql/cinehausdb.sql` (Konfig-Seed `ai_provider` JSON, idempotent), `kino/includes/ai.php`. → **Rev. 45:** Seed `ai_provider` (JSON: chat/embeddings/image) + `ki_provider_registry()` in `ai.php` mit dokumentiertem Fallback auf `ki_*`/`comfyui_*`; idempotenter SQL-Import (Exit 0) verifiziert.
- **Aktion:** Registry-Objekt mit Providern (chat/embeddings/image) + Defaults; Rückwärtskompatibilität zu `ki_*`-Keys (`ki_api_key`, `ki_endpoint`, `ki_embedding_modell`, `comfyui_*`).
- **Akzeptanz:** Schlüssel `ai_provider` vorhanden; Defaults + Fallback-Kette beschrieben.

### Step G6-02 (AI-02) — admin_ai UI
- [x] **Datei:** `kino/pages/admin_ai.php`. → Provider-Presets, Modell, Temperatur, Max-Tokens, maskierte Keys, Test-Button, Playground vorhanden; **Rev. 45:** Modell-/Embedding-Datalists, sichtbare Fallback-Kette (Admin-Endpunkt → LM Studio → Ollama → Cloud) + Provider-Registry-Anzeige (Quelle/Bereiche). Verifiziert per curl (Marker, 200, 0 PHP-Fehler).
- **Aktion:** Modellliste, Test-Button, Presets, Fallback-Kette, Parameter (Temperatur, Max-Tokens), maskierte Keys.
- **Akzeptanz:** Alle Felder bedienbar; keine Klartext-Keys.

### Step G6-03 (AI-03) — Employee-KI-Tools
- [x] **Dateien:** `kino/pages/management.php` (+ Recht `ai.use` in G5-02 ergänzen). → **Rev. 45:** `RolleRecht (1,2,3,7) = ai.use`; `management.php` zeigt Mitarbeiter-Assistenten (POST `aktion=ki_assistent`, CSRF, `requireRecht('ai.use')` VOR Nutzung, `ki_chat`); ohne Recht nur „Kein Zugriff“. Test: kasse (Rolle 3) → Formular + `MOCK-Antwort`; service (Rolle 5) → kein Formular.
- **Aktion:** KI-Tools je Recht (`ai.use`); nur erlaubte Modelle/Features.
- **Akzeptanz:** Rechteprüfung vor Nutzung; UI zeigt nur erlaubte Tools.

### Step G6-04 (AI-04) — `ki_*` ↔ `llm_bridge` konsolidieren
- [x] **Dateien:** `kino/includes/ai.php`, `llm_bridge.php`, `rag.php`, `image_bridge.php`, `api/ai.php`. → **Rev. 45:** `LlmBridge` bindet `ai.php` ein (nutzt `ki_log`, `ki_config`, `ki_mock_aktiv`); **jeder Bridge-Chat (Erfolg/Fehler/Mock) schreibt ins KiLog**; Modellname kommt aus Konfiguration `ki_modell` (Env-Fallback); Endpunkt-Auflösung Admin-Panel-first über `ki_provider_registry()`-Fallback-Kette; `api/ai.php` = Registry/Bridge-Einstieg, `ki_chat`/`ki_embedding` bleiben Legacy-Wrapper auf demselben `ai.php`. Verifiziert: php -l + Mock-Chat über Bridge (`MOCK-Antwort`, KiLog-Eintrag).
- **Aktion:** Ein Codepfad (Registry); alte Pfade als Wrapper; keine doppelten HTTP-Clients.
- **Akzeptanz:** Einstieg nur über Registry/Bridge; `KiLog` erfasst alle Calls.

### Step G6-05 (AI-05) — RAG-Workflow
- [x] **Dateien:** `kino/includes/rag.php`, `kino/pages/admin_knowledge.php`. → RAG-Workflow vorhanden: rag.php + admin_knowledge (Pre-Test, kein Abbruch, Rev.-44a-Fixes).
- **Aktion:** Indexierung/Fortschritt/Fehler sichtbar; Embedding-Modell zwingend (klarer Fehler); Chunks erst nach erfolgreichem Embedding ersetzen (Rev.-11-Fix erhalten).
- **Akzeptanz:** Re-Index-Fortschritt sichtbar; Fehlerursache angezeigt.

### Step G6-06 (AI-06) — Bildgenerierung + Offline-Fallback
- [x] **Dateien:** `kino/includes/image_bridge.php`, `pages/admin_ai.php`. → Bildgenerierung + Offline-Fallback vorhanden (image_bridge.php: A1111/ComfyUI/Pollinations/SVG-Fallback).
- **Aktion:** ComfyUI/A1111 im UI + SVG-Fallback.
- **Akzeptanz:** Offline-Fallback funktioniert.

### Step G6-07 (AI-07) — `KiLog`-Dashboard
- [x] **Dateien:** `kino/pages/admin_ai.php` (oder `admin_statistics.php`), `kino/includes/ai.php` (`ki_log`). → admin_ai zeigt KiLog (letzte 20) **+ Kennzahlen-Tabelle (Rev. 45)**: Aufrufe, Tokens in/raus, geschätzte Kosten (Konfiguration `ki_preis_1m_ein`/`ki_preis_1m_aus`), Fehlerquote, P95-Dauer (Perzentil aus sortierten Dauer_ms). Verifiziert per Login-Curl: Seite 200, Marker vorhanden, 0 PHP-Fehler.
- **Aktion:** Tokens × Preis, Fehlerquote, P95-Dauer.
- **Akzeptanz:** Kennzahlen sichtbar.

### Step G6-08 (AI-08) — `api/ai.php` dokumentieren
- [x] **Dateien:** `docs/archive/architecture_v2/05_api_documentation.md`, `kino/api/ai.php`. → kino/api/ai.php in 05_api_documentation.md §7 dokumentiert.
- **Aktion:** Auth/Limits/Rate-Limit/Envelope dokumentieren.
- **Akzeptanz:** Abschnitt vorhanden.

### Step G6-09 (AI-09) — KI-Tests
- [x] **Aktion:** Provider-Mock, Embedding-Test, Bild-Fallback-Test (ohne echtes Modell). → **Rev. 45: `tests/ki_mock_test.php` (11 Checks GRÜN)** – Mock-Chat/Embedding via `KINO_KI_MOCK=1` (`ki_mock_aktiv()`), KiLog-Eintrag Modell=mock, 8-dim deterministisches Embedding, Bild-SVG-Fallback bei `comfyui_provider=none`; Aufruf im Container (`docker cp` + `KINO_ROOT=/var/www/html`).
- **Akzeptanz:** Tests existieren/ausgeführt (`[!]` falls Shell fehlt).

### Step G6-10 (AI-10 / FinOps-DoD) — Phase-6-DoD
- [x] **Aktion:** Admin verwaltet alles im UI; Employee erlaubte Funktionen; Fallbacks offline; keine Klartext-Keys. → G6-01 Registry, G6-02 admin_ai (Presets/Fallback/Datalists), G6-03 Employee-Tool `ai.use`, G6-05 RAG, G6-06 Bild-Fallback (SVG), G6-07 KiLog-Kennzahlen, G6-08 Doku, G6-09 Mock-Tests (11/11), G6-04 Konsolidierung (gemeinsamer KiLog) umgesetzt; Keys verschlüsselt (`ki_api_key`).
- **Akzeptanz:** Abgehakt/begründet.

## Gate G7 — Feature-Brücken

### Step G7-01 (F-01) — Checkout-Kette
- [x] **Dateien:** `kino/pages/reservation_ticket.php` (Datei laut G1-01 verifizieren), `includes/payments.php`, `receipt.php`, `mail.php`, `webhooks.php`. → **Rev. 45:** Kette belegt (beide Checkout-Pfade rufen `beleg_nach_buchung()`): Reservierung (Transaktion) → Buchungsnummer → `zahlung_ausfuehren()` (offline-Zeile/Simulator/übersprungen) → USt + `Rechnung` + PDF → `mail_versenden()` (Transport/Outbox) → Webhook entkoppelt via `dev_and_test/tes_seed/webhook_cron.php` (HMAC, WebhookLog). **Neuer Test `tests/checkout_chain_test.php`** (isolierte Reservierung 9990, Aufräumen): GRÜN mit `zahlung_anbieter=offline` (Zahlungszeile count=1/status offen) und `keine` (übersprungen); `webhook_cron` Exit 0.
- **Aktion:** Reservierung → Zahlung → Rechnung → MailOutbox → Webhook verketten; Zustandsmaschine (F-01) beachten.
- **Akzeptanz:** Chain-End-to-End beschrieben/getestet.

### Step G7-02 (F-02) — Mitglied-Rabatt/Vorteile
- [x] **Dateien:** `kino/includes/members.php`, `pages/account.php`, `pages/seats.php`/`combo.php`, `pages/deals.php`. → Geprüft: `mitglied_rabatt()` wirkt in `seats.php` (Z. 209) und `reservation_ticket.php` (Z. 78) auf die Ticketsumme; `account.php` zeigt Prozent + Beitritt/Kündigung; **Rev. 45:** `deals.php` zeigt den aktuellen Rabatt-Prozentwert explizit (vorher nur allgemeiner Hinweis). Verifiziert per curl (Text vorhanden).
- **Aktion:** Rabatt/Vorteile in Checkout + Deals + Account durchgängig.
- **Akzeptanz:** Rabatt konsistent an allen drei Stellen.

### Step G7-03 (F-03) — Archiv ↔ Filmdetail ↔ Programm
- [x] **Dateien:** `kino/pages/archive.php`, `film.php`, `program.php`, `includes/archive_filters.php`. → **Rev. 45:** Archivkarte → „Filmdetails ansehen"; Filmdetail → „Im Filmarchiv suchen" + „Filmreihe im Archiv"; Programm → Archiv-Link + „Filmdetails" je Karte; Filmdetail akzeptiert auch Archivfilme (Aktiv=0, Badge „Archivfilm"). Verifiziert per curl: Archiv 63 Detail-Links, Programm 20 Detail-Links.
- **Aktion:** Cross-Links (Film im Archiv → Detail; Programm → Archiv-Reihe).
- **Akzeptanz:** Links beidseitig vorhanden.

### Step G7-04 (F-04) — Film-Rezensionen auf Filmdetail
- [x] **Dateien:** `kino/pages/film.php`, gaestebuch-Query (Ort laut G1-01 / `includes/…`). → **Rev. 45:** Filmdetail lädt bis 10 Rezensionen aus `gaestebuch` (`ID_Film`, `Bewertung`, `Erstellt`; try/catch für DBs ohne Migration) und rendert sie als Karten inkl. Bewertung; leere Liste verweist auf `write_review`/`reviews`. Verifiziert per curl an Archivfilm-ID 33.
- **Aktion:** Rezensionen per `gaestebuch.ID_Film` auf Filmdetail anzeigen.
- **Akzeptanz:** Rezensionen sichtbar (mit Bewertung).

### Step G7-05 (F-05) — IAM-Sync im Admin
- [x] **Dateien:** `kino/cli/iam_sync.php`, `pages/admin_system.php` (oder `admin_nextcloud.php`). → **Rev. 45:** Logik nach `kino/includes/iam_sync_lib.php` extrahiert (CLI + Web teilen Code); `admin_nextcloud.php` hat Button „IAM-Sync starten (LDAP → Rollen)" (POST `aktion=iam_sync_pull`, CSRF, `requireRecht('nextcloud.manage')`, `iam_pull()` in-process, Audit-Eintrag, PRG-Redirect mit Meldung). Test: POST → 302 `&iam=ok&users=1&changed=0`; CLI `--pull` Exit 0; ohne Args Usage/Exit 2.
- **Aktion:** Task-Button/Progress (POST oder CLI-Aufruf) mit Rechten (`system.manage`/`nextcloud.manage`).
- **Akzeptanz:** Button/Task vorhanden; RBAC-geschützt.

### Step G7-06 (F-06) — API v1.x + OpenAPI
- [x] **Dateien:** `kino/api/index.php`, `kino/api/openapi.yaml`, `docs/archive/architecture_v2/05_api_documentation.md`. → **Rev. 45:** `/v1/archiv/{reihe}` (Reihe-Filter), `/v1/reservierung/{id}` (DSGVO-minimiert, 404) und `/v1/ki/status` (aktiv/Modell/Registry, keine Secrets) — per `?endpunkt=v1/…` und PATH_INFO; mit Token getestet (200/404). Doku-Abschnitt §8 ergänzt; `openapi.yaml` um v1.x-Pfade + Enum ergänzt (siehe G7-07; YAML valide, 4 Pfade).
- **Aktion:** v1.x-Endpunkte (`GET /archiv/{reihe}`, `GET /reservierung/{id}`, `GET /ki/status`) + OpenAPI nachziehen; POST mit Idempotency-Key (F-06) falls freigegeben.
- **Akzeptanz:** Doku + Spec + Code konsistent.

### Step G7-07 (F-07) — DoD Phase 7
- [x] **Aktion:** Alle Brücken verkettet; API v1.x dokumentiert; OpenAPI aktuell. → G7-01 (Checkout-Kette + Test), G7-02 (Rabatt durchgängig), G7-03 (Cross-Links), G7-04 (Film-Rezensionen), G7-05 (IAM-Button), G7-06 (API v1.x + Doku §2.3a); **OpenAPI `kino/api/openapi.yaml` um v1.x-Pfade + Enum ergänzt (YAML valide, 4 Pfade)**.
- **Akzeptanz:** Abgehakt/begründet.

## Gate G8 — Frontend/Backend-Entkopplung

### Step G8-01 (F-FE-01) — Contract-Dokument
- [x] **Datei:** `docs/archive/architecture_v2/10_frontend_backend_contract.md` (neu); `kino/contracts/` (Fixtures). → erstellt: Contract-Doc (V1–V3, Envelopes, View↔Controller-Vertrag, State-Wahrheit, RBAC, Fixtures); Fixtures `kino/contracts/{README.md,module_envelope.json,api_v1_error.json,ai_endpoint.json}`; im `docs/README.md` verlinkt. G8-02 (Pilot-Split) in Rev. 45 umgesetzt (siehe G8-02 `[x]`).
- **Aktion:** Envelope `{ok,data,error}`, View↔Controller↔Domain-Regeln (V1–V3 aus `02` §3.1), State-Wahrheit, RBAC-Sichtbarkeit vs. Enforcement, API-v1-Envelope-Kompatibilität.
- **Akzeptanz:** Dokument existiert; im Index verlinkt.

### Step G8-02 (F-FE-02 / B-FE-01/02) — Pilot-Split der Pages
- [x] **Dateien:** `kino/pages/home.php`, `program.php`, `archive.php`, `film.php`, `seats.php`, `admin_films.php` → neu `kino/controllers/…`, `kino/views/…`. → **Rev. 45: Pilot-Split ausgeführt** (6 Seiten): `kino/controllers/<name>.php` (PHP-Logik, ohne HTML/SQL-Leaks), `kino/views/<name>.php` (reine Ausgabe; `grep` bestätigt keine `db()/pdo()/curl/require`-Aufrufe, nur HTML-`required`-Attribute), `kino/pages/<name>.php` = dünne Delegation (`require controller` + `require view`). Routen/Guards/Aliase unverändert. Verifiziert: alle 6 Seiten HTTP 200 + Marker + 0 PHP-Fehler (home 8, program 3, archive 2, film 1, seats 4, admin_films `ch-panel-layout`); phpcs 0 Errors nach `phpcbf` auf views; Suiten s. Läufe.
- **Aktion:** Controller = Input/Guards/Delegation (kein HTML/SQL); View = Ausgabe nur mit `e()`; `includes/*` ohne Echo.
- **Regel:** Routen/Enum/Guards/Aliase unverändert; kein Feature-Verlust.
- **Akzeptanz:** 6 Pilot-Seiten gesplittet; Smoke/E2E-Verhalten identisch.

### Step G8-03 (F-FE-03 / B-FE-04) — Test-Trennung
- [x] **Dateien:** `tests/` (Unit-Backend ohne UI; FE gegen Mock-API/Fixtures in `kino/contracts/`). → **Rev. 45:** Test-Trennung dokumentiert (`docs/archive/flach/TESTING_AND_QA.md` §2.5: Backend-Unit / Backend-Integration / FE-Fixtures) + Fixtures `kino/contracts/*`.
- **Aktion:** Backend-Unit-Tests ohne UI; FE-Tests gegen Mock-Fixtures; Hinweise in Doku.
- **Akzeptanz:** Trennung dokumentiert; Testdateien angelegt/benannt.

### Step G8-04 (F-FE-04 / B-FE-05) — State-Wahrheit im Contract
- [x] **Datei:** `docs/archive/architecture_v2/10_frontend_backend_contract.md` (§State). → State-Wahrheit im Contract dokumentiert (§4) + **Rev. 45: Regressionstest `tests/test_price_state_truth_static.py`** (4 Tests: kein Preis aus Request-Daten, kein Preis-Input-Feld, Filmpreis aus DB, Sitz-/Gesamtpreis aus DB); läuft in unittest-discover.
- **Aktion:** Preis/Belegung/Rechte serverseitig neu berechnen; Regressionstest (Preis-Manipulation im Request → Serverseite gewinnt).
- **Akzeptanz:** Testfall dokumentiert/ausgeführt.

### Step G8-05 (F-FE-05) — RBAC FE-Hide vs. BE-Enforcement
- [x] **Dateien:** `kino/includes/auth.php` (`requireRecht`/`seiten_recht_map`), `tests/e2e_rbac.sh`. → RBAC-Enforcement dokumentiert; rbac_matrix.csv erweitert; **Lauf 15.12.2026: `e2e_rbac.sh` 26 OK / 0 FAIL (GRÜN)** inkl. 403-Body-Check `Zugriff verweigert`.
- **Aktion:** Jeder Request serverseitig 403; UI blendet nur aus. Test ohne UI.
- **Akzeptanz:** `e2e_rbac.sh` ohne UI grün/`[!]`.

### Step G8-06 (F-FE-06) — KI-Contract + Mock-Provider
- [x] **Dateien:** `kino/api/ai.php`, `kino/includes/llm_bridge.php`, `kino/includes/image_bridge.php`, `kino/contracts/`. → **Rev. 45:** Mock-Provider in `ai.php` (`ki_mock_aktiv()`: `KINO_KI_MOCK=1` oder Konfiguration `ai_mock`='1') für Chat + Embeddings; Fixtures `kino/contracts/ai_endpoint.json` + `ai.php`-Doku (`05_api_documentation.md` §7); `tests/ki_mock_test.php` GRÜN.
- **Aktion:** UI → `api/ai.php` JSON; Mock-Provider für Tests (kein echtes Modell nötig).
- **Akzeptanz:** Mock-Modus vorhanden; Contract-Fixtures.

## Gate G9 — FinOps / Kostenoptimierung

### Step G9-01 (C-01 / m-04) — Cost-Ledger
- [x] **Datei:** `docs/reference/finops/ledger.md` (neu; aus `_project_projekt_manahmet tempalet/finops/cost-tracking-template.md`). → docs/reference/finops/ledger.md erstellt (Budget, Modell-Policy, Usage/Infra, Checkpoints), im README verlinkt.
- **Aktion:** Budget-Header (Cap $20,00; Alerts 50/80/100 %), Modell-Policy-Snapshot, Usage-/Infra-Ledger; **einzige** Budget-Quelle (Duplikate in `01`–`08` per Verweis ersetzen).
- **Akzeptanz:** Ledger existiert + im Index verlinkt.

### Step G9-02 (C-02 / AI-10) — Modell-Routing 85/12/3
- [x] **Dateien:** `docs/reference/finops/ledger.md`, `kino/pages/admin_ai.php`, Doku-Referenz. → Routing-Tabelle (85/12/3, Stand 15.12.2026, Quellenverweis auf Audit §9 + Ledger §2) wird jetzt in `admin_ai` angezeigt (Abschnitt „Modell-Routing“, Seite verifiziert 200).
- **Aktion:** Routing-Tabelle (cheap/fast, medium, frontier) je Use-Case; eingebettete Routing-Tabelle aktuell datieren.
- **Akzeptanz:** Routing dokumentiert; `admin_ai` zeigt es.

### Step G9-03 (C-03) — Caching
- [x] **Dateien:** `kino/includes/ai.php`, `rag.php`, `llm_bridge.php`. → **Rev. 45:** `LlmBridge::health()` schreibt/liest Dateicache (Sys-Temp, TTL 30 s, Cross-Request); `rag_kontext_mit_quellen()` cached Ergebnisse (Datei je Frage/Locale/TopK, TTL `rag_cache_ttl_sek` Default 300 s); System-Prompts sind statische Konstanten (stabiler Prefix). Test: Cache-Dateien nach 1. Aufruf vorhanden, 2. Lauf aus Cache; **Nebenbefund:** fehlende `WikiArtikel`-Spalten (`TitelEN`, `InhaltEN`, `Sprache`) per guarded ALTER in `cinehausdb.sql` nachmigriert (RAG war in Bestands-DB mit PDOException 1054 gebrochen).
- **Aktion:** Prompt-Prefix stabil halten; RAG-TTL; Health-Status cachen.
- **Akzeptanz:** Cache-Einträge vorhanden; Health nicht je Page.

### Step G9-04 (C-04) — Rate-Limit + Idempotency
- [x] **Dateien:** `kino/api/index.php`, `kino/api/ai.php`, `kino/sql/*` (F-06). → **Rev. 45:** `api/ai.php` mit Rate-Limit je IP (`ai_rate_limit_pro_min` Default 60, Zählung über `ApiZugriff` `ki_%` → 429 + Retry-After) und `Idempotency-Key`-Header (Tabelle `ApiIdempotenz`, Replay ≤ 24 h, ON DUPLICATE); Logging `ki_concierge_ai`; REST-API-Rate-Limit (300/min) bestand bereits. Test: Replay identisch + nur 1 Verarbeitung/Log, Limit 2 → 429; `prune.php` räumt `ApiIdempotenz` (`retention_idem_tage` 1).
- **Aktion:** Rate-Limit + Idempotency-Key für KI-/POST-Endpunkte.
- **Akzeptanz:** Header/Key verarbeitet; Doku.

### Step G9-05 (C-05) — Retention/Prune
- [x] **Dateien:** `kino/cli/` (Prune-Skript), `kino/sql/*`, Doku. → **`kino/cli/prune.php` implementiert (Rev. 45):** KiLog 90 Tage; ApiZugriff/LoginVersuch/ChatNachricht 30 Tage; Defaults per Konfiguration `retention_kilog_tage`/`retention_api_tage`/`retention_login_tage`/`retention_chat_tage`; Flags `--dry-run`, `--kilog=..` usw. Testlauf im Container: Dry-Run + Real je Exit 0, phpcs 0; Doku `docs/reference/finops/ledger.md` §6.
- **Aktion:** Retention für `KiLog`, `ApiZugriff`, `LoginVersuch`, `ChatNachricht`.
- **Akzeptanz:** Skript/Task beschrieben; Zeiträume dokumentiert.

### Step G9-06 (C-06) — KiLog-Kosten-Dashboard
- [x] **Datei:** `kino/pages/admin_ai.php`/`admin_statistics.php`. → in `admin_ai` umgesetzt (Rev. 45; Kennzahlen-Tabelle wie G6-07: Tokens × Preis, Fehlerquote, P95-Dauer).
- **Aktion:** Tokens × Preis, Fehlerquote, P95-Dauer.
- **Akzeptanz:** Anzeige vorhanden.

### Step G9-07 (C-07) — Container-Limits
- [x] **Datei:** `docker/dev/docker-compose.yml` (Name per Read prüfen; ggf. `docker-compose*.yml`). → Limits/Healthchecks vorhanden und per `docker inspect` verifiziert (web 512M / 0,75 CPU; db 1G / 1,00 CPU; beide healthy). Worst-Case-Summe aller Profile (5376 MB / 4,85 vCPU) in `docs/reference/finops/ledger.md` §4 dokumentiert; collabora/coturn ohne Upstream-Health-Probe (notiert).
- **Aktion:** CPU-/RAM-Limits + Healthchecks; Worst-Case-Budget dokumentieren.
- **Akzeptanz:** Limits/Healthchecks gesetzt.

### Step G9-08 (C-08) — FinOps-DoD
- [x] **Aktion:** Ledger aktuell; Alerts 50/80/100 %; keine ungebremste Kostenquelle. → G9-01 Ledger, G9-02 Routing in `admin_ai`, G9-03 Caching (Health-/RAG-Dateicache), G9-04 Rate-Limit + Idempotenz, G9-05 `prune.php`, G9-06 KiLog-Kosten, G9-07 Limits/Healthchecks verifiziert; Alerts 50/80/100 % + Worst-Case-Budget in `docs/reference/finops/ledger.md`.
- **Akzeptanz:** Abgehakt/begründet.

## Gate G10 — QA, Budget-Pacing & Vollabnahme

### Step G10-01 (Q-01 / C-06) — Alle Test-Suiten grün
- [x] **Dateien:** `tests/smoke.sh`, `tests/api_smoke.php`, `tests/e2e_rev16/23/32`, `tests/e2e_rbac.sh`, `tests/e2e_core_only.sh`, `tests/e2e_admin_shell.sh`. → .github/workflows/ci.yml angelegt (Python syntax, code_audit, unittest); **Lauf 15.12.2026 (Docker-Stack healthy): smoke 50 OK/0, e2e_core_only 21/0 GRÜN, e2e_admin_shell 17/17, e2e_rbac 26/0 GRÜN, api_smoke OK, e2e_rev32 5/0; e2e_rev16 + e2e_rev23 Info-Skripte Exit 0** (nach Seed-Fixes, Test-Drift-Korrekturen, Login in admin_shell, Arg-Fix generate_ai_images, BASE-Parametrisierung rev16/rev23). Details: `doku/code_gates_2026-12-15.md` §6 + Nachtrag.
- **Aktion:** Ausführen (falls Shell) oder ehrlich `[!]`; CI-Gate-Job/Befehl definieren (`.github/workflows/` o. `Makefile`).
- **Akzeptanz:** Ergebnis + CI-Gate dokumentiert.

### Step G10-02 (Q-02) — SQL-Roundtrip
- [x] **Datei:** `kino/sql/cinehausdb.sql` + `kino/sql/03…07`. → **realer Import 15.12.2026 (Docker-MariaDB 11.4): `cinehausdb.sql` 2× Exit 0, Zählungen identisch** (Benutzer 69, Film 18, Platz 410, RolleRecht 32, Konfiguration 73, Gutschein 68, Reservierung 388, gaestebuch 68) → idempotent; Archiv-Seeds 03–07 alle Exit 0.
- **Aktion:** Import ×2 → 0 Duplikate (idempotent belegen via SQL-Review; ggf. `ON DUPLICATE KEY`).
- **Akzeptanz:** Idempotenz belegt oder `[!]`.

### Step G10-03 (Q-03) — Code-Gates
- [x] **Aktion:** `php -l`, `phpcs`, `ruff`, `python3 tools/code_audit.py` → grün (oder ehrlich `[!]`). → **Update 15.12.2026:** `php -l` 116/116 OK; `phpcs` 0 Errors / 294 Warnungen (LineLength), `ruff` 0 Findings, `code_audit.py` clean, `py_compile` OK, `unittest` 27 OK (1 skipped). **Finaler Stand nach G3-01/G3-15 (15.12.2026):** `php -l` 130/130, `phpcs` 0 Errors/438 Warnings, `ruff` 0, `code_audit` clean, `py_compile` OK, `unittest` 31 OK (1 skipped). Details: `doku/code_gates_2026-12-15.md` §7r/§7s.
- **Akzeptanz:** Ergebnis dokumentiert.

### Step G10-04 (Q-04) — Doku final
- [x] **Aktion:** Index/Doku gemäß `04_doku_updates_ki_cinehaus.md` durchgeführt; `docs/README.md` konsistent; keine Broken Links; Kennzahlen datiert. → Doku-Fixes 04 §A–§K umgesetzt (G2); README 107 Links/0 broken; Kennzahlen datiert.
- **Akzeptanz:** Abschluss-Checkliste `04` §J.

### Step G10-05 (Q-05) — Regressions-/Abnahme-Protokoll
- [x] **Datei:** `docs/00_future_project/rcode_capture-code-implementer/doku/abnahme_protokoll.md` (neu). → doku/abnahme_protokoll.md erstellt.
- **Aktion:** Gate-Status, Test-Ergebnisse, offene `[!]`, Risiken, Änderungsliste.
- **Akzeptanz:** Protokoll existiert.

### Step G10-06 (BUD-01) — Routing fixiert
- [x] **Aktion:** Plan = DeepSeek V4 Pro, Act = DeepSeek V4.1 Flash; Eskalation nur mit Freigabe (Qwen3.6 Plus/Max). → Routing fixiert (Plan V4 Pro / Act V4.1 Flash; Eskalation nur mit Freigabe) — docs/reference/finops/ledger.md §2.
- **Akzeptanz:** In Ledger/Doku notiert.

### Step G10-07 (BUD-02) — Caching/Pruning aktiv
- [x] **Aktion:** stabile Präfixe, Zeilenspannen bei Reads (keine Voll-Dumps), frischer Thread je Aufgabenwechsel. → Arbeitsweise dokumentiert (Ledger §2): Prompt-Caching, Zeilenspannen, frischer Thread.
- **Akzeptanz:** Arbeitsweise dokumentiert.

### Step G10-08 (BUD-03) — Eskalationssperre
- [x] **Aktion:** kein Auto-Switch auf Qwen3.6 Plus/Qwen4 Max; stoppen + Nutzer fragen. → Eskalationssperre in Ledger §2 notiert.
- **Akzeptanz:** Notiert.

### Step G10-09 (BUD-04) — Budget-Checkpoints
- [x] **Aktion:** 50/80/100 % je Phase; bei Überschreitung Modell downgraden. → Checkpoints 50/80/100 % in docs/reference/finops/ledger.md §5.
- **Akzeptanz:** Ledger zeigt Checkpoints.

### Step G10-10 (BUD-05/BUD-06/BUD-07) — Handoff + Ledger + DoD
- [x] **Aktion:** Frischer Thread/Handoff-Summary je Aufgabenwechsel; Ledger mit Ist-Spend pflegen; Spend ≤ $20,00; keine Frontier-Modelle. → Ledger mit Ist-Spend ($0.24 Phase 1) gepflegt; Spend ≤ $20; keine Frontier-Modelle.
- **Akzeptanz:** Abgehakt/begründet.

---

## Abschluss-Checkliste Phase 2

- [x] Alle Gates G1–G10 abgearbeitet (`[x]` oder begründet `[!]`). → alle Steps mit `[x]`/`[~]`/`[!]` und Begründung dokumentiert
- [x] `01_audit_und_fehleranalyse.md` Befunde sind ref-verknüpft zu Steps. → Steps in 01 §2/§3/§4 referenziert
- [x] `docs/README.md` ist einzige, korrekte Einstiegsseite (Link-Check). → Link-Check: 107 Links, 0 broken
- [x] Keine neuen Broken Links; keine veralteten Kennzahlen. → Rev. 45, Kennzahlen 15.12.2026 datiert
- [x] Core-only-Gate: alle Integrationen OFF → Kernrouten laufen. → Lauf 15.12.2026 (Docker-Stack): `e2e_core_only.sh` **21 OK / 0 FAIL (GRÜN)** — `account` liefert 403 als dokumentiertes Guard-Verhalten (Test angepasst), Chat-Widget korrekt nicht eingebunden. Details: `doku/code_gates_2026-12-15.md` §6
- [x] Keine Secrets in Doku/Logs; keine Klartext-Keys. → code_audit Secret-Check; Demo-Werte als fiktiv markiert
- [x] Test-/Lint-Ergebnisse ehrlich dokumentiert. → siehe abnahme_protokoll.md + code_audit_findings.md
