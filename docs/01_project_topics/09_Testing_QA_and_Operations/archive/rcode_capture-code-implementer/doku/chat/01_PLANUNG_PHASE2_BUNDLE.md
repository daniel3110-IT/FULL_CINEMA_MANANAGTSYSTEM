# 01 — PLANUNGS-BUNDLE (Phase 2 / externe Übergabe)

> **Inhalt:** die 4 Planungsdokumente aus `analyse_implementierung/` (verbatim).
> **Reihenfolge:** Teil 1 → 2 → 3 → 4. **Quelle:** `rcode_capture-code-implementer/analyse_implementierung/` (ROOT-relativ: `docs/00_future_project/…`).
> **Erstellt:** 15.12.2026

**Inhaltsverzeichnis**
- **Teil 1** — `01_audit_und_fehleranalyse.md`
- **Teil 2** — `02_architektur_und_design_plan.md`
- **Teil 3** — `03_step_by_step_implementierung.md`
- **Teil 4** — `04_doku_updates_ki_cinehaus.md`

---

# TEIL 1 — `analyse_implementierung/01_audit_und_fehleranalyse.md`

# 01 — Audit & Fehleranalyse (4-Säulen-Audit)

> **Zweck:** Konsolidierte Befundliste aus dem 4-Säulen-Audit (Logik/Lücken, Code-Struktur, Design/UX, Abgleich mit `KI_CINEHAUS/docs`).
> **Quellen (gelesen am 15.12.2026):** `audit_Planung_dodu/01_CODE_AND_SYSTEM_AUDIT.md` … `08_STEP_BY_STEP_EXECUTION_TASKS.md`; `docs/README.md`; `docs/00_future_project/README.md`; `docs/02_architecture_and_design/{01,02,04,05,06,07}*` + `design_analysis.md`; `docs/04_status_and_history/{current_state.md, rev44_bugfix_summary.md}`; `docs/guidelines/GUIDELINES.md`; `_project_projekt_manahmet tempalet/{AGENTS.md, TEMPLATE_INDEX.md, README.md, tiers/tier3-multi-service.md, workflows/02-architecture-incremental.md, blueprints/architecture/*, blueprints/testing/*, finops/*}`.
> **Erstellt:** 15.12.2026 · **Status:** [~] bestätigt auf Doku-Ebene; Code-Verifikation je Befund als Step G1-xx in `03_step_by_step_implementierung.md`.
> **Limitation:** In Phase 1A wurde **kein** Terminal/Shell ausgeführt. Jeder Befund enthält eine **Verifikationszeile**; vor dem Fix ist zu verifizieren.

## 0. Pfad-Konventionen

- **ROOT** = `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/`
- Code-Pfade relativ zu ROOT (z. B. `kino/pages/login.php`), Doku-Pfade relativ zu ROOT (`docs/...`).
- Planungsordner: `docs/00_future_project/rcode_capture-code-implementer/analyse_implementierung/`
- Quell-Audit: `docs/00_future_project/rcode_capture-code-implementer/audit_Planung_dodu/`
- Template: `docs/00_future_project/rcode_capture-code-implementer/_project_projekt_manahmet tempalet/`

## 1. Schweregrade & Legende

| Kürzel | Bedeutung | Reaktion |
|---|---|---|
| **C-xx** | Critical | Blocker für Gate G1/G2; zuerst behandeln |
| **M-xx** | Major | im jeweiligen Gate (G2–G9) verpflichtend |
| **m-xx** | Minor | mit-dokumentieren / optional im gleichen Zug |

Status: `- [ ]` offen · `- [~]` bestätigt (Doku) · `- [x]` erledigt · `- [!]` blockiert

## 2. CRITICAL (C)

| ID | Befund | Quelle | Betroffene Dateien | Step |
|---|---|---|---|---|
| C-01 | Broken Links in `docs/README.md` + `AGENT.md` (Guidelines liegen real unter `docs/guidelines/`) | G-08 | `docs/README.md` Z.14–17, Z.49–53; `AGENT.md` | G2-01 |
| C-02 | Revisions-Kollision „Rev. 44" (Member-/KB-/AI-Fixes vs. Archiv/LDAP) | G-09 | `docs/04_status_and_history/rev44_bugfix_summary.md`, `docs/README.md` | G2-08 |
| C-03 | 4 offene Audit-Tiefenprüfungen A-09…A-12 → Gate G1 nicht abgeschlossen | `01` §12; `08` G1 | `kino/pages/*.php` (48), `kino/includes/auth.php`, `kino/sql/*` | G1-01…G1-04 |
| C-04 | RBAC-Lücke: 6 Rechte fehlen ggf. in `RolleRecht`/`seiten_recht_map` | `05` §2; F-05 | `kino/includes/auth.php`, `kino/sql/cinehausdb.sql` | G5-02 |
| C-05 | 10 undokumentierte Code-Features (U-01…U-10) | `02` §3 | siehe Tabelle §2.5 | G2-03, G2-06, G2-07, G2-09 |
| C-06 | Kein CI; Tests manuell/Docker-abhängig | R-07; `08` G7 | `tests/`, CI-Config (neu) | G10-01 |

### 2.1 Detail C-01 — Broken Links

- **Beobachtung:** `docs/README.md` verlinkt `(GUIDELINES.md)`, `(CODING_GUIDELINES.md)`, `(ARCHITECTURE.md)`, `(PROMPT_TEMPLATES.md)`, `(DESIGN_SYSTEM.md)`, `(SYSTEM_INFRASTRUCTURE.md)`, `(CODE_GUIDELINES.md)` relativ zu `docs/` → z. B. `docs/GUIDELINES.md`. **Verifiziert:** `docs/guidelines/GUIDELINES.md` existiert; die anderen Ziel-Pfade vor dem Fix per `ls docs/guidelines/` (oder `find docs -name '<Datei>'`) prüfen.
- **Wirkung:** Index-/Agent-Kette endet im Dead-End; Regelwerke nicht auffindbar.
- **Fix:** Link-Ziele auf reale Pfade korrigieren (SSOT-konform). Keine Redirect-Stubs, außer Rückwärtskompatibilität wird ausdrücklich verlangt.
- **Verifikation:** Jedes Link-Ziel existiert (Datei lesbar).
- **Step:** G2-01

### 2.2 Detail C-02 — Rev.-44-Kollision

- **Beobachtung (verifiziert):** `rev44_bugfix_summary.md` Z.3: `Scope: membership notices, KB init, AI config`. Archiv-/LDAP-Arbeit (FilmReihe, is_classic, Seeds 04–07, LDAP/phpLDAPadmin-Fix) trägt ebenfalls „Rev. 44".
- **Fix:** `rev44_bugfix_summary.md` als **„Rev. 44a — Bugfixes (Membership · KB · AI)"** kennzeichnen; Archiv/LDAP als **Rev. 45**; Verweise in `README.md` und `current_state.md` angleichen.
- **Verifikation:** Keine zwei Scopes unter derselben Revisionsnummer.
- **Step:** G2-08

### 2.3 Detail C-03 — Offene Tiefenprüfungen (A-09…A-12)

- A-09: jede der 48 `pages/*.php` ↔ Route/Enum/Guard/RBAC mappen.
- A-10: alle `Konfiguration`-Keys inventarisieren.
- A-11: PHPCS/Ruff/`tools/code_audit.py`-Findings einsammeln.
- A-12: FK-/Index-Integrität der 34 Tabellen (inkl. `FilmReihe`) bestätigen.
- **Verifikation:** 48-Zeilen-Matrix, Key-Liste, Findings-Tabelle, FK/Index-Report liegen vor.
- **Steps:** G1-01, G1-02, G1-03, G1-04

### 2.4 Detail C-04 — RBAC-Lücke

- **Fehlende/zu prüfende Rechte:** `guestbook.moderate`, `ai.manage`, `knowledge.manage`, `api.manage`, `nextcloud.manage`, `containers.view`.
- **Laut `05` §1 fehlen in `seiten_recht_map` außerdem:** `admin_system`, `admin_ai`, `admin_knowledge`, `admin_api`, `admin_api_view`, `admin_nextcloud`, `admin_containers`.
- **Fix:** verifizieren (grep `seiten_recht_map`, SQL `RolleRecht`); additive Migration der Rechte; Matrix/`e2e_rbac.sh` erweitern.
- **Verifikation:** jede Admin-Route hat eine explizite Route→Recht-Zuordnung; 0 unbekannte Schlüssel.
- **Step:** G5-02

### 2.5 Detail C-05 — Undokumentierte Features (U-01…U-10)

| ID | Feature | Code-Ort | Doku-Lücke | Schwere |
|---|---|---|---|---|
| U-01 | Filmarchiv + Filter (`?seite=archive`; suche/genre/typ/reihe/jahr) | `kino/pages/archive.php`, `kino/includes/archive_filters.php`, API `archiv`/`archive` | Index, API-Doku, Datenmodell, Tests | hoch |
| U-02 | FilmReihen + `is_classic`,`series_id`,`series_order`,`Erscheinungsjahr`,`Regisseur` | `kino/sql/03_archive_migration.sql`, Tabelle `FilmReihe` | `02_data_model.md` | hoch |
| U-03 | `gaestebuch`-Erweiterung (`ID_Film`,`ID_Benutzer`,`Bewertung`,`Erstellt`) | `03_archive_migration.sql`, `06_archive_seed_reviews.sql` | Datenmodell, Reviews-Doku | mittel |
| U-04 | Archiv-Seeds `04–07_archive_seed_*.sql` | `kino/sql/04…07` | Seed-/Test-Doku | mittel |
| U-05 | LDAP/phpLDAPadmin-Fix | `LDAP_AUTH_FIX.md`, `docker/dev/phpldapadmin/*`, `apply-ldap-acl.sh` | Index, Guide | hoch |
| U-06 | `MASTER_PROJECT_PLAN.md` + `Vorbereitung_Phase/*` | im Audit referenziert; **in Workspace-Suche nicht gefunden → Existenz klären** | Index | niedrig |
| U-07 | `docker/dev/bin/*` (preflight, db-ensure-schema, db-sync-credentials, nc-provision, apply-ldap-acl) | `docker/dev/bin/*` | Guide/Infra-Doku | mittel |
| U-08 | KI-Endpunkt `kino/api/ai.php` | `kino/api/ai.php` | API-Doku | hoch |
| U-09 | `admin_api_view`, `admin_containers`, `admin_timeline` | `kino/pages/*` | Index/Admin-Doku | mittel |
| U-10 | Control Center (`tools/cinehaus_control_gui.py`, `stack_executor.py`) | `tools/` | Index | niedrig |

### 2.6 Detail C-06 — Kein CI

- **Bestand:** `tests/smoke.sh`, `tests/api_smoke.php`, `tests/e2e_rev16/23/32`, `tests/e2e_rbac.sh`, `tests/e2e_core_only.sh`, `tests/e2e_admin_shell.sh`; kein CI sichtbar.
- **Fix:** Gate-Befehl + CI-Job (Template: `blueprints/cicd/pipeline-and-gates.md`).
- **Verifikation:** reproduzierbarer „alle Gates"-Befehl dokumentiert und ausführbar (oder ehrlich `[!]`).
- **Step:** G10-01

## 3. MAJOR (M)

| ID | Befund | Quelle | Datei(en) | Step |
|---|---|---|---|---|
| M-01 | API-Doku: „11 Endpoints" statt 21 | G-01 | `docs/02_architecture_and_design/05_api_documentation.md` | G2-03 |
| M-02 | API-Base-URL veraltet (`/RecodeKI_WebsieteKino/...`) | G-02 | ebd. §1 | G2-03 |
| M-03 | README-Kennzahlen veraltet (Rev. 39, „381 Dateien") | G-03 | `docs/README.md` Z.3, Z.29 | G2-02 |
| M-04 | Tabellenzahl 33 → 34 (`FilmReihe`) | G-04 | `docs/README.md` Z.24; `02_data_model.md` | G2-04 |
| M-05 | Fehlende Index-Einträge (neue Ordner/Dateien) | G-05 | `docs/README.md` Verzeichnistabelle | G2-02 |
| M-06 | `current_state.md` veraltet („31 Seiten", „78 Dateien") | G-06 | `docs/04_status_and_history/current_state.md` | G2-05 |
| M-07 | OpenAPI v1 ↔ v2 Mismatch | G-07 | `docs/05_openapi/cinehaus-api-v2.yaml` vs. `kino/api/openapi.yaml` | G2-11 |
| M-08 | `mysqli`-Shim + `pdo()` gemischt | B-01/B-24, R-02 | `kino/db.php` (Audit nennt auch `kino/includes/db.php` → verifizieren) | G3-01 |
| M-09 | kein FE↔BE-Contract; `pages/*` = Controller + View | F-FE-01…04, G-FE-01…04, B-FE-01…05 | `kino/pages/*`, `kino/includes/*` | G8-01/02 |
| M-10 | KI über 5 Module verteilt | R-04 | `ai.php`, `llm_bridge.php`, `image_bridge.php`, `rag.php`, `api/ai.php` | G6-01/04 |
| M-11 | i18n: Admin-Seiten DE-only | R-09, B-13 | `kino/pages/admin_*.php` | G3-09 |
| M-12 | Login-/Auth-Erlebnis inkonsistent | R-10 | `kino/pages/login.php`, `kino/includes/header.php` | G4-03 |
| M-13 | Feature-Brücken unvollständig (Checkout→Zahlung→Rechnung→Mail→Webhook) | `07` §1 | `pages/reservation*`, `includes/payments.php`, `receipt.php`, `mail.php`, `webhooks.php` | G7-01 |
| M-14 | FinOps: kein Ledger/Ceiling/Caching/Retention | F-COST-01, G-COST-01…04 | `ai.php`, `KiLog`, `ApiZugriff`, `LoginVersuch`, `ChatNachricht` | G9-01…08 |
| M-15 | Dead Code/Artefakte (`kino/backups/*.sql`, `logs/*.log`, `__pycache__/`, `nfs-orphan`, `Film.Trailer*`) | B-02…B-06 | diverse | G3-02…04 |
| M-16 | Archiv-Filter LIKE-Wildcards nicht escaped | B-12 | `kino/includes/archive_filters.php` | G3-08 |
| M-17 | Fehlende Fachdoku (Archiv, LDAP) | D-06/D-07 | `docs/02_architecture_and_design/09_archive_feature.md` (neu), `docs/03_guides/LDAP_AUTH.md` (neu) | G2-06/07 |
| M-18 | Demo-Passwort in `LDAP_AUTH_FIX.md` nicht als fiktiv markiert | B-16 | `LDAP_AUTH_FIX.md` | G2-07, G3-12 |
| M-19 | CSRF/Secret-Policy nicht systematisch geprüft | B-15…B-19 | alle POST-Formulare, `test_credentials.md` | G3-11/12 |

## 4. MINOR (m)

| ID | Befund | Quelle | Step |
|---|---|---|---|
| m-01 | G8/G9/G10 nachgelagert statt querschnittlich | `08` Gates | Umgang: je Gate mitprüfen |
| m-02 | Roadmap „Woche 1–5" unrealistisch | `07` §4 | – |
| m-03 | Branding/Logo nur konzeptionell (keine SVG-Assets) | `04` §4 | G4-04 |
| m-04 | Budget-Tabelle ($20,00) 8× dupliziert → SSOT verletzt | `01`–`08` | G9-01 |
| m-05 | `MASTER_PROJECT_PLAN.md` / `Vorbereitung_Phase` im Workspace nicht auffindbar → klären | `02` U-06 | G2-09 |
| m-06 | A11y-/Responsive-Verifikation offen (D-FE-04) | `04` §6; `design_analysis.md` D7–D10 | G4-07 |
| m-07 | Ordner-Typos `analye_impleterung` (leer), `audit_Planung_dodu`; `doku/` leer | `ls`-Befund | optional (siehe §6) |
| m-08 | Test-Matrix für Archiv/LDAP fehlt | D-10 | G2-10 |

## 5. Zählung & Traceability

- **Critical:** 6 (C-01…C-06) · **Major:** 19 (M-01…M-19) · **Minor:** 8 (m-01…m-08)
- **Gate-Zuordnung:** G1: C-03 · G2: C-01, C-02, C-05, M-01…M-07, M-17, M-18, m-05, m-08 · G3: M-08, M-11, M-15, M-16, M-19 · G4: M-12, m-03, m-06 · G5: C-04 · G6: M-10 · G7: M-13 · G8: M-09 · G9: M-14, m-04 · G10: C-06
- **Abhängigkeit:** Code-Verifikation (G1) vor Doku-Fix (G2); Doku-Fix vor Doku-Endabnahme (G10-04).

## 6. Hinweise zur Ablage

- Der bestehende Ordner `analye_impleterung` (leer, Schreibfehler) sowie `audit_Planung_dodu` wurden **nicht** verändert. Diese Planungsdokumente liegen in `analyse_implementierung/` (neuer Ordner).
- Umbenennen/Entfernen bestehender Ordner nur auf ausdrückliche Freigabe (keine destruktiven Schritte).

## 7. Grenzen der Phase 1A

- Keine Shell-Ausführung → Befunde stammen aus Doku-/Quelldateien.
- Jeder Befund ist vor dem Fix mit der angegebenen Verifikation zu bestätigen (Step-Ref).
- Als „zu verifizieren" markiert: Pfad `kino/db.php` vs. `kino/includes/db.php`; Existenz `MASTER_PROJECT_PLAN.md`; reale Zielpfade der Guidelines-Dateien.

---

# TEIL 2 — `analyse_implementierung/02_architektur_und_design_plan.md`

# 02 — Architektur- & Design-Plan (Zielbild)

> **Zweck:** Ziel-Architektur, Ordner-Layout, Modul-/Contract-Spezifikation, RBAC-Matrix, KI-Architektur, Datenbank-Migrationen und UI/UX-Design-Spezifikation für die Umsetzung (Phase 2, ACT).
> **Quellen:** `01_audit_und_fehleranalyse.md`, `audit_Planung_dodu/01…08`, `docs/02_architecture_and_design/{01,02,04,05,06,07}*`, `docs/02_architecture_and_design/design_analysis.md`, `docs/guidelines/GUIDELINES.md`, `_project_projekt_manahmet tempalet/{AGENTS.md, workflows/02-architecture-incremental.md, blueprints/*, finops/*}`.
> **Erstellt:** 15.12.2026 · **Status:** Plan (Zielbild) — Änderungen am Ist erst in `03_step_by_step_implementierung.md`.
> **ROOT** = `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/`

## 1. Leitprinzipien (verbindlich)

1. **Contract-first:** Contract vor Implementierung; Aufrufer kann gegen Contract bauen (`blueprints/architecture/contract-first-design.md`).
2. **Core first, Integrations optional:** Apache+PHP 8.5+MariaDB laufen allein (S0); LDAP/Nextcloud/Mailcow/Simulatoren/LLM hinter `integration_enabled()` (Auflösung JSON → ENV → Default OFF, `06_integration_decoupling_rev39.md` §2).
3. **Vertical Slice:** `ANALYZE → SPECIFY → PLAN → IMPLEMENT → UNIT-TEST → INTEGRATION-TEST → LAYOUT/UI-VERIFY → REGRESSION-CHECK` (AGENTS.md §2); kein neuer Step bei rotem Vorgänger.
4. **Server-side truth:** Preise, Belegung, Rabatte, Rechte werden serverseitig berechnet; UI zeigt nur an.
5. **Additive Migrationen:** expand → migrate → contract; kein Big-Bang-Drop (`workflows/02-architecture-incremental.md` §4).
6. **Stack-Invarianten:** kein Framework, kein Composer, kein Build-Step, kein CDN; PHP 8.5, MariaDB 11.4, Apache mod_php.
7. **Sprache/Konventionen** (`07_code_style_guide.md`): DB-Spalten Deutsch (eingefroren); neue PHP/Python-Funktionen deutsch wie Nachbarn; **neue UI-Labels Englisch** (UI-8); 4 Spaces, ≤120 Zeichen, UTF-8/LF; `declare(strict_types=1)`; Output immer `e()`; Forms mit `csrf_token()`/`csrf_verify()`; Auth `requireRolle()`/`requireRecht()`; State-Change `audit()`; Clients liefern `['ok','data','error']` und werfen nie.
8. **Secrets:** nur via `.env`/ENV; nie in Code, SQL, LDIF oder Doku (Ausnahme fiktive Demo-Werte in `test_credentials.md`).
9. **Kosten = NFR:** Modell-Routing + Budget-Ledger sind Teil des Designs (`finops/*`).

## 2. Ist-Architektur (Kurz)

| Schicht | Pfad | Rolle | Schwäche |
|---|---|---|---|
| Front-Controller | `kino/index.php` | Enum-Routing (`enum Seite`, 49 Routen), Layout, Guards, Admin-Shell; Legacy-Aliase (`$altRouten`) | – |
| Seiten | `kino/pages/` (48 Dateien) | je Route Controller **und** View in einer Datei | M-09 / F-FE-01 |
| Logik | `kino/includes/` (~30 Dateien, ~150 Funktionen) | Auth/RBAC, DB-Helper, KI, LDAP, Payments, PDF, Mail, RSS … | teils HTML-Ausgabe (F-FE-02) |
| DB-Zugriff | `kino/db.php` | `pdo()` (nativ), `db()` (mysqli-Shim, Legacy), `konfiguration()`, `e()`, csrf, `seite()`, `icon()`, `saal_farbe*()` | M-08 / B-01 |
| Konfiguration | `kino/config.php` | `.env`-Loader + Config-Array | – |
| REST-API | `kino/api/index.php` | eigener Router, `X-API-Token`, Rate-Limit 300/min/IP, GET-only | 21 Endpunkte, Doku 11 (M-01) |
| KI-API | `kino/api/ai.php` | separater KI-Endpunkt | undokumentiert (U-08) |
| CLI | `kino/cli/` (23) | Seed/Backup/Export/IAM/Mail-Queue/Webhook | – |
| Schema | `kino/sql/` (11) | `cinehausdb.sql` (33 Tabellen) + `03_archive_migration.sql` + Seeds 04–07 | 34 Tabellen nach Migration |
| Assets | `kino/assets/` | CSS (`ch-*`), JS, Fonts, Poster, Icons, Hall-Pläne | D4/D5/D7–D10 offen |
| Tools | `tools/` | Control Center, Docker-Proxy, Stack-Model/Executor, `code_audit.py` | U-10 |
| Docker Dev | `docker/dev/` | 8 Services + Profile, `bin/*.sh` | U-07 |
| Tests | `tests/` | smoke, api_smoke, e2e_* | C-06 kein CI |
| Simulatoren | `simulations/` | PayPal/Stripe/CC/Mail (Python HTTP, Ports 8181–8184) | – |

**Stack:** PHP 8.5 · MariaDB 11.4 · Apache `mod_php` (Docker-Root `/`, Dev `:8081`, Prod `:8090`).

## 3. Ziel-Architektur

### 3.1 Schichten & Verantwortung

```
Browser
  │  index.php?seite=… (Enum, 49 Routen, Legacy-Aliase)
  ▼
Front-Controller  kino/index.php        (Routing, Layout-Wahl, Guard-Dispatch)
  │
  ▼
Controller (dünn)  kino/controllers/    (Input-Validierung, Guards, Delegation – kein HTML, keine SQL)
  │
  ├──► Domain/Service  kino/includes/   (reine Logik, KEIN HTML/Echo, Rückgabe array{ok,data,error})
  │        │
  │        └──► Data  kino/db.php       (nur pdo(), Prepared Statements)
  │
  ▼
View  kino/views/                       (nur Ausgabe mit e(), keine DB-Queries)
```

- **Regel V1:** Jeder Guard (`requireRolle`/`requireRecht`) wird im Controller **vor** jedem Datenzugriff ausgeführt.
- **Regel V2:** `includes/*` gibt nie HTML aus; Views erhalten fertige Daten.
- **Regel V3:** Kein `echo` roher Request-Daten — immer `e()`.

### 3.2 Ziel-Verzeichnislayout (incremental)

```
kino/
├── index.php                  (bleibt: Routing; delegiert an controllers/)
├── config.php                 (bleibt)
├── db.php                     (nur pdo(); db()-Shim nach G3-01 entfernt)
├── controllers/               (NEU; aus pages/ extrahiert)
│   ├── public/                home.php, program.php, archive.php, film.php, seats.php, …
│   └── admin/                 admin_films.php, admin_schedule.php, admin_reservations.php, …
├── views/                     (NEU; HTML-Templates, keine Logik)
│   ├── public/
│   ├── admin/
│   └── partials/
├── pages/                     (Übergang: bleibt dünner Einstieg/Wrapper bis pilotiert)
├── includes/                  (Domain; kein HTML)
├── contracts/                 (NEU; Contract-Beschreibungen/JSON-Fixtures)
├── api/{index.php, ai.php, openapi.yaml}
├── cli/
├── sql/
└── assets/{css,js,img,fonts}
```

**Pilotumfang Splitting (G8-02):** `home`, `program`, `archive`, `film`, `seats` + `admin_films`.
- Controller-Namensschema: snake_case wie Bestand (`home.php`), View analog (`views/public/home.php`).
- Route/Enum/Guards/Aliase bleiben **identisch** (keine URL-Änderung).

### 3.3 FE↔BE-Contracts

| Ebene | Contract | Regel |
|---|---|---|
| Modul/Interface | `array{ok: bool, data: mixed, error: string}` | Clients/Helper werfen nie (Code-Style §2) |
| HTTP API v1 (Bestand) | bestehende Envelope `{"fehler": string, "code": int}` | **kompatibel halten** (Kunden hängen daran) |
| Neue v1.x-Endpunkte | gleicher v1-Envelope + Doku | Error-Shape im Contract dokumentieren |
| Optional v2 (Ziel) | RFC 9457 `problem+json` | nur mit ausdrücklicher Entscheidung (ADR-03) |
| DB-Boundary | Tabellen/Spalten + Schreibrechte | App-User `cinehaus_app` DML-only |
| State-Wahrheit | Preis/Belegung/Rabatt/Rechte | serverseitig neu berechnet; UI zeigt an |

- Contract-Dokument: `docs/02_architecture_and_design/10_frontend_backend_contract.md` (neu, G8-01) + `kino/contracts/` Fixtures.
- Contract-Test: je Boundary Status + Pflichtfelder + Typen + Error-Envelope.

### 3.4 RBAC-Zielmatrix (Route → Recht → Mindestrolle)

Basis: `05_ROLES_PERMISSIONS_AND_ADMIN.md` §2; Hierarchie `kunde` ⊂ `mitarbeiter` ⊂ `mgmt`; 8 Rollen (`theater_management`, `program_planning`, `box_office`, `admission`, `concessions_bar`, `projectionists`, `marketing_events`, `accounting`).

| Route | Recht (Soll) | Mindestrolle | in `seiten_recht_map` laut Audit |
|---|---|---|---|
| `admin_panel` | `dashboard.view` | personal | ja |
| `management` | `management.view` | personal | ja |
| `admin_films` | `films.manage` | program_planning | ja |
| `admin_schedule` | `screenings.manage` | program_planning | ja |
| `admin_timeline` | `planner.gantt` | program_planning | ja |
| `admin_reservations` | `bookings.view` | box_office/admission | ja |
| `admin_vouchers` | `vouchers.redeem` | box_office | ja |
| `admin_receipts` | `receipts.preview` | accounting | ja |
| `admin_snacks` | `snacks.manage` | concessions_bar | ja |
| `admin_news` | `news.manage` | marketing_events | ja |
| `admin_specials` | `specials.manage` | marketing_events | ja |
| `admin_statistics` | `stats.view` | theater_management | ja |
| `admin_users` | `employees.view` | theater_management | ja |
| `admin_employees` | `employees.manage` | **mgmt only** | ja |
| `admin_guestbook` | `guestbook.moderate` (neu) | marketing_events | ja (Route) / Recht neu |
| `admin_system` | `system.manage` | **mgmt only** | **nein (zu ergänzen)** |
| `admin_ai` | `ai.manage` (neu) | **mgmt only** | **nein** |
| `admin_knowledge` | `knowledge.manage` (neu) | **mgmt only** | **nein** |
| `admin_api` / `admin_api_view` | `api.manage` (neu) | **mgmt only** | **nein** |
| `admin_nextcloud` | `nextcloud.manage` (neu) | **mgmt only** | **nein** |
| `admin_containers` | `containers.view` (neu) | **mgmt only** | **nein** |

- **Governance:** Neue Rolle ⇒ `PersonalRolle` + `RolleRecht` + `seiten_recht_map` + LDAP-Gruppe + Nextcloud-Gruppe.
- **FE vs BE:** UI blendet aus (Sichtbarkeit, kein Sicherheitsanspruch); BE erzwingt 403 via `requireRecht()` bei jedem Request.
- **Verifikation:** `tests/rbac_matrix.csv` + `tests/e2e_rbac.sh` (ohne UI) erweitern und grün.

### 3.5 KI-Architektur (Ziel)

```
Admin/Employee UI (admin_ai, Employee-Panel)
      │  JSON/Contract (api/ai.php, chat_*)
      ▼
Provider-Registry  ·  Konfiguration-Key `ai_provider` (JSON, F-04)
  ├─ Chat/LLM      (LM Studio/Ollama lokal → extern → cloud)
  ├─ Embeddings    (eigenes Embedding-Modell zwingend)
  └─ ImageGen      (ComfyUI/A1111/OpenAI-Images/Pollinations/SVG-Fallback)
      │
      ▼
llm_bridge · image_bridge · rag   →  KiLog (Zweck, Modell, Tokens, Dauer, Fehler)
```

- UI-Felder: Provider-Typ, Base-URL, Modell, API-Key (maskiert, AES-256 via `secrets.php`), Timeout, Temperatur, Max-Tokens, Embedding-Modell, Bild-Provider, Bildgröße, Fallback-Kette, Test-Button.
- Fallback: cloud → extern → lokal → keine; offline SVG-Bilder.
- Kein Klartext-Key in DB/Doku/Logs; Keys nur verschlüsselt in `Konfiguration` (`ki_api_key`, `comfyui_api_key`).
- RAG: `.md`-Import (Rev. 44) + Chunking + Embedding-Index; Embedding-Modell zwingend (sonst HTTP 400).
- KI-Contract: UI ruft **nur** `api/ai.php`/`chat_*` (JSON), niemals Provider direkt; Mock-Provider für Tests (G8-06).

### 3.6 Datenbank-Migrationen (F-01…F-06)

| ID | Migration | Zweck | Typ |
|---|---|---|---|
| F-01 | `Reservierung`-Statusmaschine konsolidieren (Enum/Übergänge) | Stornos/Erstattungen sauber | additiv + Doku |
| F-02 | `gaestebuch.ID_Film`-Index + UI-Query | Rezensionen je Film | Index (prüfen, ggf. vorhanden) |
| F-03 | `FilmReihe` + Archiv-Spalten (Rev. 45) | Classics/Reihen | **bereits vorhanden** (`03_archive_migration.sql`) |
| F-04 | `ai_provider`-Konfig (JSON) in `Konfiguration` | KI-Registry | Konfig-Seed (idempotent) |
| F-05 | Rechte `ai.manage`, `knowledge.manage`, `api.manage`, `nextcloud.manage`, `containers.view`, `guestbook.moderate` (+ `seiten_recht_map`) | RBAC vollständig | additive Migration |
| F-06 | Idempotency-Key/Unique für API-POST | sichere Wiederholung | additive Tabelle/Spalte |

**Regeln:**
- Ein konsolidiertes, idempotentes Schema `kino/sql/cinehausdb.sql`; nummerierte Migrationen wie `03_archive_migration.sql` → neue Dateien `NN_*.sql`.
- App-User `cinehaus_app` DML-only; Schema nur als root.
- Keine destruktive Änderung ohne Datencheck und Freigabe (expand → migrate → contract).
- Vor jeder Migration per Read verifizieren, ob Schema-Objekt bereits existiert.

### 3.7 UI/UX & Design-System (Ziel)

**Tokens (Single Source `kino/assets/css/tokens.css`):**
`--ch-color-accent` `#e50914` · `--ch-color-accent-soft` `#ff5a5f` · `--ch-color-bg/-surface/-surface-2` `#0b0e14 / #141926 / #1d2434` · `--ch-color-text/-muted` `#eef1f8 / #9aa3b5` · `--ch-color-line` · `--ch-color-success/-error/-info` `#34d399 / #f87171 / #60a5fa` · `--ch-color-accent-gold` `#f5c518` · Gradients · `--ch-space-1..6` (4-px-Raster) · `--ch-radius-sm/md/lg/pill` (10/16/22/999 px) · `--ch-shadow-1/-2/-glow` · `--ch-font` (Open Sans lokal) · `--ch-z-nav/-modal/-toast` (50/100/110).

**Komponenten:** Buttons (`.ch-btn*`), Inputs, Selects, Cards (`.ch-card`, `--film`), Badges (`.ch-badge*`), Tables, Modals, Toasts, Alerts (`.ch-alert*`), Nav (`.ch-nav`), Konto-Chip (`.ch-konto-chip`), Panel-Nav (`.ch-panel-nav`), Hero/Gallery/Filmdetail (`ch-hero*`/`ch-gallery*`/`ch-filmdetail*`), Combo (`.ch-kombi-*`), Consent (`.ch-consent*`), Chat (`.ch-chat-*`). Zustände: Focus-Visible, Hover, Disabled, Error, Loading.

**Informationsarchitektur:**
- **Public:** Home · Programm · **Archiv** (neu in Nav) · News · Angebote (Specials/Deals/Gutscheine/Snacks) · Info (Saalplan/Rezensionen/Impressum) + Konto-Chip.
- **Admin (gruppiert):** Programm · Vertrieb · Katalog · Haus · System · Personal · KI.
- **Employee-Panel:** task-orientiert („Was ist jetzt zu tun?": offene Stornos, heutige Vorstellungen, Kasse) — kein Admin-Klon; nur zugewiesene Rechte sichtbar; Self-Service (Passwort, Sitzungen, Rollen read-only).

**Login-/Auth-Experience (Redesign):**
- EIN konsistenter Login-Screen (Kunde/Personal) mit Tabs/Choice: „Kunde", „Mitarbeiter/Admin" (LDAP-first), optional „Mitarbeiter-Admin via SSO".
- Klare Fehlermeldungen ohne User-Enumeration; Rate-Limit-Feedback; Break-glass-Hinweis (Admin 130 lokal); Session-/Geräte-Sitzungen sichtbar in Account.
- **Neu:** phpLDAPadmin/Nextcloud-Anbindung im Admin erklärt (Link auf `docs/03_guides/LDAP_AUTH.md`).

**Branding `KI_CINEHAUS`:**
- Wortmarke „KI_CINEHAUS" (modern, kinematisch); Bildmarke Filmspule/Frame + KI-Knoten (abstrakt).
- Farben: Primär Kino-Rot/Bordeaux, Akzent Gold/Amber, Neutrals.
- Dateien: `logo.svg`, `favicon.svg/ico`, `apple-touch-icon`, Social-Preview; Varianten hell/dunkel, mono, horizontal/quadratisch.
- Ablage: `kino/assets/img/...` (realen Asset-Pfad vor Anlage per Read prüfen).

**Responsive & A11y:**
- Mobile-first; Breakpoints: mobile < 600, tablet 600–1024, desktop ≥ 1024 (in Tokens definiert).
- Touch-Targets ≥ 44 px; Kontrast WCAG AA (Text ≥ 4.5:1); Fokusführung; `prefers-reduced-motion`; Bilder mit Alt-Text; Farbe nie alleiniges Signal.
- Layout-Regression-Checkliste (`blueprints/testing/layout-regression.md`): Overflow, Overlap, Responsive, Density, Keyboard, Contrast, Motion, Content-States, Tokens (keine Hex außerhalb `tokens.css`).

### 3.8 FinOps-Architektur

- **Routing 85 / 12 / 3:** ~85 % cheap/fast (lokal zuerst), ~12 % medium/reasoning, ~3 % frontier nur auf Nachweis/Freigabe.
- **Budget-Ceiling:** Cap **$20,00**; Alerts bei 50/80/100 %; Ledger `docs/finops/ledger.md` (neu, aus `finops/cost-tracking-template.md`).
- **Caching:** Prompt-Prefix stabil (Caching an); RAG-TTL; Health-Status cachen (nicht je Page-Render).
- **Rate-Limit + Idempotency-Key** für KI- und POST-Endpunkte; Ceiling je Feature.
- **Retention/Prune:** `KiLog`, `ApiZugriff`, `LoginVersuch`, `ChatNachricht`.
- **Infra:** Container-CPU/RAM-Limits + Healthchecks; Worst-Case-Budget; Logs nicht in bezahltes Backend.
- **KiLog-Kosten-Dashboard:** Tokens × Preis, Fehlerquote, P95-Dauer (Admin).

### 3.9 Modul-/Ownership-Übersicht

| Modul | Boundary / Ort | Schnittstelle |
|---|---|---|
| Buchung/Checkout | `pages/reservation*`, `pages/seats`, `includes/voucher.php`, `snacks.php` | `{ok,data,error}`; serverseitige Preisberechnung |
| Zahlung | `includes/payments.php`, `simulations/{paypal,stripe,credit_card}` (8181–8183) | `zahlung_modus` simulation/live/offline; Statusmaschine (F-01) |
| Beleg/Rechnung | `includes/receipt.php`, `includes/pdf.php` | PDF nach bestätigter Zahlung |
| Mail | `includes/mail.php`, `MailOutbox`, `cli/mail_queue.php` | `mail_modus` php/smtp/simulation/queue |
| Webhooks | `includes/webhooks.php`, `cli/webhook_cron.php` | HMAC, `KINO_WEBHOOK_SECRET` |
| Gutscheine | `includes/voucher.php` | Codes nie im API (GDPR) |
| Mitgliedschaft | `includes/members.php`, `MitgliedAbo` | Rabatt/Vorteile in Checkout + Deals + Account |
| Snacks/Bar | `includes/snacks.php`, `Snack`, `Res_position` | Kombifähigkeit serverseitig |
| Archiv/Reihen | `pages/archive.php`, `includes/archive_filters.php`, `FilmReihe` | Filter + API `archiv`/`archive` |
| News/RSS/Saison | `pages/news.php`, `includes/rss.php`, `season.php` | Konfig `rss_quellen` |
| IAM (LDAP/NC) | `includes/ldap_client.php`, `auth_ldap.php`, `nextcloud_client.php`, `cli/iam_sync.php` | Flag `integration_enabled('ldap'/'nextcloud')`; JIT-Provisionierung |
| KI/RAG/Bilder | `includes/ai.php`, `llm_bridge.php`, `image_bridge.php`, `rag.php`, `api/ai.php` | Registry F-04; `KiLog`; Rate-Limit |
| Docker-Status | `includes/docker_client.php`, `pages/admin_containers.php` | read-only Proxy (`DOCKER_PROXY_URL/TOKEN`) |
| Tools/Control | `tools/cinehaus_control_gui.py`, `docker_proxy.py`, `stack_model.py`, `stack_executor.py` | GUI-only, keine Web-Route |
| Tests | `tests/*` | `smoke.sh`, `api_smoke.php`, `e2e_*`, `rbac_matrix.csv` |

### 3.10 ADRs (kurz, anzulegen)

Ablage: `docs/02_architecture_and_design/adr/` (neu) — je 1 Seite (Kontext · Entscheidung · Konsequenzen).

| ADR | Entscheidung |
|---|---|
| ADR-01 | Controller/View-Split ohne Framework (Konvention Controllers/Views; `pages/` dünner Wrapper) |
| ADR-02 | Contract-Envelope `{ok,data,error}` intern; v1-API-Envelope `{fehler,code}` kompatibel halten |
| ADR-03 | v2/problem+json nur nach Entscheidung — kein Bruch des v1-Vertrags |
| ADR-04 | KI-Provider-Registry als `Konfiguration`-JSON `ai_provider` |
| ADR-05 | RBAC-Erweiterung additiv (Recht-Migration + `seiten_recht_map`) |
| ADR-06 | FinOps-Ledger unter `docs/finops/ledger.md`; monatliche Prüfung |

## 4. Architektur-Akzeptanz (DoD)

- [ ] Jede geänderte Route hat Route→Recht→Rolle-Mapping (`seiten_recht_map`; Matrix).
- [ ] Neue/geänderte Module liefern `{ok,data,error}`; keine HTML-Ausgabe in `includes/*`.
- [ ] Contract-Dokument + Fixtures existieren; Contract-Tests gegen Status/Felder/Envelope.
- [ ] Migrationen additiv, idempotent (`kino/sql/`), App-User DML-only.
- [ ] KI-Provider-Registry implementiert (F-04); keine Klartext-Keys.
- [ ] Design-Tokens/`--ch-*` nur in `tokens.css`; A11y-/Layout-Checkliste bestanden.
- [ ] FinOps: Ledger, Ceiling, Alerts (50/80/100 %), Caching/Retention beschrieben/umgesetzt.
- [ ] Core-only-Gate: alle Integrationen OFF → Kernrouten 200 (`tests/e2e_core_only.sh`).
- [ ] ADRs 01–06 angelegt.

---

# TEIL 3 — `analyse_implementierung/03_step_by_step_implementierung.md`

# 03 — Step-by-Step Implementierung (Granular-Checkliste)

> **Zweck:** Ausführbare, atomare Checkliste für Phase 2 (ACT). Jeder Step: exakte Dateipfade, Aktion/Regel, Verifikation.
> **Legende:** `- [ ]` offen · `- [~]` in Arbeit · `- [x]` erledigt · `- [!]` blockiert (Grund notieren)
> **ROOT** = `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/`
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
- [ ] **Ziel:** 48 `kino/pages/*.php` vollständig gegen `kino/index.php` (Enum/Routen) und `kino/includes/auth.php` (`seiten_recht_map`) mappen.
- **Dateien:** `kino/index.php`, `kino/includes/auth.php`, `kino/pages/*.php` (48), `kino/sql/cinehausdb.sql`.
- **Aktion:** Tabelle `Route (?seite=) | Enum | Datei | Guard (requireRolle/requireRecht) | Recht | Login-Pflicht` → Ablage `docs/00_future_project/rcode_capture-code-implementer/doku/pages_route_guard_matrix.md`.
- **Regel:** Kein Recht erfinden — nur gelesene Werte. Lücken (Admin-Route ohne Guard/Recht) als Zeile „OFFEN" markieren und Step G5-02 vorziehen.
- **Akzeptanz/Verifikation:** Datei enthält alle 48 Pages; jede Admin-Route hat Guard + Recht (oder „OFFEN" + Fundstelle).

### Step G1-02 (A-10) — `Konfiguration`-Keys
- [ ] **Ziel:** Alle Konfigurations-Keys + Setter/Reader inventarisieren.
- **Dateien:** `kino/sql/cinehausdb.sql` (+ `kino/sql/0*.sql`), `kino/includes/*`, `kino/pages/*`, `kino/api/*`, `kino/cli/*`.
- **Aktion:** `konfiguration('key')`-Aufrufe und SQL-Seeds `Konfiguration (Schlüssel, Wert)` sammeln → `doku/konfiguration_keys.md` (`Key | gesetzt in | gelesen in | Default | UI-Seite`).
- **Akzeptanz:** Jeder Key hat ≥ 1 Beleg; „gelesen, nie gesetzt" markiert; Anzahl dokumentiert.

### Step G1-03 (A-11) — Code-Audit-Findings
- [ ] **Ziel:** Lint-/Audit-Findings einsammeln (PHP, Python, Shell).
- **Dateien:** `tools/code_audit.py`, `phpcs.xml.dist`, `ruff.toml`, Ziel: alle `kino/**/*.php`, `tools/*.py`, `tests/*.py`.
- **Aktion:** Falls Shell: `python3 tools/code_audit.py`, `php -l <file>`, `ruff check`, `phpcs` (Config). Ohne Shell: statische Stichliste (`declare(strict_types=1)`, `e()`-Nutzung, `bind_param`, `echo $_GET/$_POST`).
- **Ablage:** `doku/code_audit_findings.md` (Datei:Zeile | Kategorie | Schwere | Fix-Step).
- **Akzeptanz:** Findings dokumentiert oder ehrlich `[!]` „Shell nicht verfügbar".

### Step G1-04 (A-12) — FK-/Index-Integrität (34 Tabellen)
- [ ] **Ziel:** Schema-Vollständigkeit (33 Basis + `FilmReihe`).
- **Dateien:** `kino/sql/cinehausdb.sql`, `kino/sql/03_archive_migration.sql`.
- **Aktion:** Tabellenliste, FKs, Indizes (u. a. `IDX_Film_classic/_serie/_jahr`), neue Spalten (`Film.is_classic`,`series_id`,`series_order`,`Erscheinungsjahr`,`Regisseur`; `gaestebuch.ID_Film`,`ID_Benutzer`,`Bewertung`,`Erstellt`) prüfen → `doku/db_fk_index_report.md`.
- **Akzeptanz:** Tabelle 34 gezählt; FKs auf existierende Tabellen; Indizes vorhanden/nachgewiesen.

## Gate G2 — Doku-Fixes in `KI_CINEHAUS/docs` (Details: `04_doku_updates_ki_cinehaus.md`)

> Vor jedem Step: Ziel-Datei lesen; exakte Ersetzungen aus `04_doku_updates_ki_cinehaus.md` §A–§G verwenden.

### Step G2-01 (D-01 / C-01) — Broken Links
- [ ] **Dateien:** `docs/README.md` (Z.14–17, Z.49–53), `AGENT.md` (alle `docs/…`-Links).
- **Aktion:** Link-Ziele auf reale Pfade korrigieren (z. B. `guidelines/GUIDELINES.md`). Zuerst `docs/guidelines/`-Inhalt per `read` verifizieren; bei abweichendem Ort realen Pfad nutzen.
- **Akzeptanz:** Alle Links lösen auf existierende Dateien auf; Details `04` §A.1/§H.

### Step G2-02 (D-02 / M-03 / M-05) — Index-Aktualisierung
- [ ] **Datei:** `docs/README.md` (Stand/Revision Z.3; Status-Tabelle Z.29; Verzeichnistabelle; Analyse-Suite).
- **Aktion:** Revision/Datum aktualisieren; gemessene Kennzahlen einsetzen (nur aus G1-03/Read; keine erfundenen Zahlen); neue Ordner/Dateien eintragen (`rcode_capture-code-implementer/`, `analyse_implementierung/`, `09_archive_feature.md`, `LDAP_AUTH.md`).
- **Akzeptanz:** Details `04` §A.2–A.6; keine veralteten Kennzahlen (Rev. 39, 381 Dateien, 13 Dateien) mehr.

### Step G2-03 (D-03 / M-01 / M-02) — API-Doku
- [ ] **Datei:** `docs/02_architecture_and_design/05_api_documentation.md`.
- **Aktion:** „Endpoints (11)" → tatsächliche Anzahl (laut `01` §3: 21; Endpunktliste per `grep case '…'` in `kino/api/index.php` bestätigen); fehlende Endpunkte beschreiben (`archiv`,`archive`,`umsatz`,`lager`,`zahlungen`,`rechnungen`,`mitglieder`,`security`,`icons`,`benutzer`,`ldap_gruppen`,`ldap_benutzer`,`nc_dateien`,`nc_kalender`); Base-URL korrigieren; KI-Endpunkt `kino/api/ai.php` ergänzen; v1-implementiert/v2-Ziel-Trennung notieren.
- **Akzeptanz:** Details `04` §B; Endpunktzahl = Code-Inventur.

### Step G2-04 (D-04 / M-04) — Datenmodell
- [ ] **Datei:** `docs/02_architecture_and_design/02_data_model.md`.
- **Aktion:** 34 Tabellen (`FilmReihe` ergänzen), `Film`-Spalten, `gaestebuch`-Spalten, Indizes, ER-Diagramm-Ergänzung; Link auf `09_archive_feature.md`.
- **Akzeptanz:** Details `04` §C.

### Step G2-05 (D-05 / M-06) — `current_state.md`
- [ ] **Datei:** `docs/04_status_and_history/current_state.md`.
- **Aktion:** „31 pages"/„78 Dateien" auf gemessene Ist-Zahlen (49 Routen / 48 pages / 30 includes / 23 CLI, soweit aus Audit bestätigt) setzen; Rev.-45-Kapitel ergänzen.
- **Akzeptanz:** Details `04` §D; keine veralteten Kennzahlen.

### Step G2-06 (D-06 / M-17) — `09_archive_feature.md` (neu)
- [ ] **Datei:** `docs/02_architecture_and_design/09_archive_feature.md` (anlegen).
- **Aktion:** Gliederung laut `04` §F1 (Zweck, Datenmodell, Route+Filter, API, Seeds, Tests, Verweise).
- **Akzeptanz:** Datei existiert; im Index verlinkt (`docs/README.md`).

### Step G2-07 (D-07 / M-17 / M-18) — `LDAP_AUTH.md` (neu)
- [ ] **Datei:** `docs/03_guides/LDAP_AUTH.md` (anlegen; Quelle `LDAP_AUTH_FIX.md` — Pfad per Read prüfen).
- **Aktion:** Gliederung laut `04` §F2; Demo-Passwort eindeutig als „dev/fiktiv" kennzeichnen.
- **Akzeptanz:** Datei existiert; im Index verlinkt; kein echtes Secret.

### Step G2-08 (D-08 / C-02) — Rev.-44/45 entwirren
- [ ] **Datei:** `docs/04_status_and_history/rev44_bugfix_summary.md`.
- **Aktion:** Titel/Header auf „Rev. 44a — Bugfixes (Membership · KB · AI)" ändern; Hinweis „Rev. 45 = Archiv-Migration & LDAP/phpLDAPadmin-Fix" ergänzen; Verweise in `README.md`/`current_state.md` angleichen.
- **Akzeptanz:** Details `04` §E; keine Doppelbelegung „Rev. 44".

### Step G2-09 (D-09 / U-05, U-06, U-10) — Index-Verweise
- [ ] **Datei:** `docs/README.md` (+ ggf. `docs/00_future_project/README.md`).
- **Aktion:** Verweise auf `LDAP_AUTH_FIX.md`, Control-Center-Doku, ggf. `MASTER_PROJECT_PLAN.md` (nur wenn Datei existiert — per Read prüfen; wenn nicht: NICHT verlinken, offene Lücke in `04` §K notieren).
- **Akzeptanz:** Alle neu verlinkten Ziele existieren; Fehlbestand dokumentiert.

### Step G2-10 (D-10 / m-08) — Test-Matrix Archiv/LDAP
- [ ] **Dateien:** `docs/03_guides/GUIDE_Test_Environment.md` und/oder `docs/flach/TESTING_AND_QA.md` (Zielort per Read; laut D-10).
- **Aktion:** Archiv-/LDAP-Testfälle als Matrixeinträge ergänzen (vorhandene Tests + Ergänzungen G3-07/G3-08).
- **Akzeptanz:** Matrix enthält Archiv-/LDAP-Kategorien.

### Step G2-11 (D-11 / M-07) — OpenAPI-Trennung
- [ ] **Datei:** `docs/05_openapi/cinehaus-api-v2.yaml`.
- **Aktion:** Kopfkommentar/Description: „TARGET v2 (not implemented); implemented v1 = `kino/api/openapi.yaml` v1.2.0" + 21-Endpunkt-Hinweis.
- **Akzeptanz:** Details `04` §G; kein irreführendes „implementiert v2".

## Gate G3 — Bugs, Removals & Refactorings

### Step G3-01 (B-01/B-24 / M-08) — mysqli-Shim → PDO
- [ ] **Dateien:** `kino/db.php` (Pfad zuerst verifizieren: Audit nennt auch `kino/includes/db.php`), alle `kino/includes/*.php`, `kino/pages/*.php`.
- **Aktion:** `db()`-Aufrufe inventarisieren; je Datei auf `pdo()->prepare(...)->execute([...])` migrieren (Muster `07_code_style_guide.md` §2); `db()` als deprecated markieren; erst bei 0 Aufrufen entfernen (expand→migrate→contract).
- **Akzeptanz:** 0 `db(`-Aufrufe außer Deprecated-Definition; alle Zugriffe Prepared Statements.

### Step G3-02 (B-02) — `Film.Trailer` / `TrailerEnUrl`
- [ ] **Dateien:** `kino/sql/cinehausdb.sql`, `kino/pages/film.php` (Reader-Suche).
- **Aktion:** Verifizieren ob gelesen; wenn nein: Deprecated-Kommentar + Doku-Notiz (kein Drop ohne Datencheck/Migration).
- **Akzeptanz:** Reader-Suche belegt 0 Leser → `[x]`; sonst `[!]` mit Begründung.

### Step G3-03 (B-03) — `kino/backups/*.sql`
- [ ] **Datei/Verzeichnis:** `kino/backups/*.sql`, `.gitignore` (ROOT, prüfen ob vorhanden).
- **Aktion:** `.gitignore`-Einträge ergänzen (nur `.htaccess` behalten-Notiz). Löschen ohne Delete-Tool: `[!]` markieren (nur Markierung/Doku).
- **Akzeptanz:** `.gitignore`-Regel vorhanden; Lösch-Status ehrlich dokumentiert.

### Step G3-04 (B-04/B-05/B-06) — Laufzeit-/Bytecode-Artefakte
- [ ] **Dateien/Verzeichnisse:** `docker/dev/ldap/generated.nfs-orphan-*`, `*/__pycache__/`, `logs/*.log`, `.gitignore`.
- **Aktion:** `.gitignore`-Einträge (`__pycache__/`, `*.pyc`, `logs/`, `*.log`) ergänzen; Löschung ohne Tool → `[!]`.
- **Akzeptanz:** `.gitignore` erweitert; `[!]`-Notiz für Löschung.

### Step G3-05 (B-05/B-08 / M-07) — OpenAPI v1/v2 sauber
- [ ] **Dateien:** `kino/api/openapi.yaml`, `docs/05_openapi/cinehaus-api-v2.yaml`.
- **Aktion:** v1 bleibt kanonisch (v1.2.0). Querverweis in beiden Dateien (+ Verweis auf G2-11).
- **Akzeptanz:** Beide Dateien nennen klar „v1 implementiert / v2 Ziel".

### Step G3-06 (B-06/B-09 / M-12-Teil) — Login/Break-glass
- [ ] **Dateien:** `kino/pages/login.php`, `kino/includes/auth_ldap.php`, `docs/03_guides/LDAP_AUTH.md`.
- **Aktion:** Verhalten dokumentieren (LDAP-first; bei aktivem LDAP kein lokaler Fallback by design; mgmt-Break-glass getrennt erlauben/prüfen); Testfall in `tests/e2e_rbac.sh` ergänzen.
- **Akzeptanz:** Dokumentiert + Testfall vorhanden (oder `[!]`).

### Step G3-07 (B-07/B-10) — LDAP-Provisionierung Adopt/Neu
- [ ] **Dateien:** `kino/includes/auth_ldap.php`, `kino/includes/ldap_client.php`, `tests/`.
- **Aktion:** Tests für Adopt bestehender Seed-Konten vs. Neu-Provisionierung; Duplikat-Schutz belegen.
- **Akzeptanz:** beide Fälle als Test beschrieben/ausgeführt (oder `[!]` Shell).

### Step G3-08 (B-08/B-12 / M-16) — Archiv-Filter LIKE-ESCAPE
- [ ] **Datei:** `kino/includes/archive_filters.php`.
- **Aktion:** `%`/`_` in Suchinput escapen + `ESCAPE`-Klausel; Testfall ergänzen.
- **Akzeptanz:** Query nutzt ESCAPE; Test „`%` in suche" liefert nicht alles.

### Step G3-09 (B-09/B-13 / M-11) — i18n Admin-Seiten
- [ ] **Dateien:** `kino/pages/admin_*.php`, `kino/includes/i18n.php`.
- **Aktion:** Hartkodierte deutsche Labels durch `__t()` ersetzen (wo i18n-Key-Muster existiert; sonst Konvention übernehmen + Key ergänzen).
- **Akzeptanz:** Neue/geänderte Labels laufen über `__t()`; keine doppelten Rohstrings.

### Step G3-10 (B-10/B-14) — Lounge-/Sitz-Guards
- [ ] **Dateien:** `kino/pages/seats.php` (+ `includes/snacks.php` ggf.).
- **Aktion:** Lounge-Sperre nur bei `ID_Special` → Grenzfälle testen/dokumentieren.
- **Akzeptanz:** Guard-Test beschrieben/bestanden.

### Step G3-11 (B-11/B-15) — CSRF-Audit
- [ ] **Dateien:** alle `kino/pages/*.php` mit `$_POST`, `kino/includes/header.php` (Form-Helper).
- **Aktion:** Jedes POST-Formular: `csrf_token()`-Hidden + `csrf_verify($_POST['csrf_token'])` prüfen/ergänzen.
- **Akzeptanz:** Liste aller POST-Handler mit CSRF-Status existiert.

### Step G3-12 (B-12/B-16…B-19) — Secret/Policy-Check
- [ ] **Dateien:** `tools/code_audit.py` (Check ergänzen), `LDAP_AUTH_FIX.md`.
- **Aktion:** Automatischer Check auf Secrets/Fallback-Passwörter; Demo-Passwort als „dev/fiktiv" markieren.
- **Akzeptanz:** Check läuft (oder `[!]`); Doku markiert.

### Step G3-13 (B-13/B-20/B-21) — Performance
- [ ] **Dateien:** `kino/sql/*` (Indizes), betroffene `includes/*`-Queries.
- **Aktion:** Indizes prüfen (`IDX_Film_classic/_serie/_jahr`), N+1-Query-Fallen identifizieren und Joins einsetzen.
- **Akzeptanz:** Befundliste + umgesetzte Änderungen.

### Step G3-14 (B-14/B-22) — Code-Gates grün
- [ ] **Aktion:** `php -l` je geänderter Datei, `phpcs` (Config), `ruff`, `python3 tools/code_audit.py` — sofern Shell.
- **Akzeptanz:** Ergebnis dokumentiert (0 neue Findings) oder `[!]` ehrlich.

### Step G3-15 (B-15) — DoD Phase 3
- [ ] **Aktion:** Keine eingecheckten Dumps/Logs/Bytecode; bekannte Bugs mit Test abgesichert; Security-Checkliste (CSRF, Secrets, Rate-Limit) verifiziert.
- **Akzeptanz:** Alles `[x]` oder begründet `[!]`.

## Gate G4 — UI/UX & Branding

### Step G4-01 (U-01) — Design-Tokens
- [ ] **Datei:** `kino/assets/css/tokens.css`.
- **Aktion:** Token-Set laut `02` §3.7 komplettieren (`--ch-*`; Farben/Typo/Spacing/Radius/Elevation); Light/Dark-Varianten; Breakpoints definieren.
- **Akzeptanz:** Tokens vollständig; keine Hex außerhalb `tokens.css` (Check).

### Step G4-02 (U-02) — Komponentenbibliothek
- [ ] **Dateien:** `kino/assets/css/components.css`, `chat.css`, `consent.css`, `utilities.css`.
- **Aktion:** Gemeinsame Komponenten konsolidieren (Buttons, Inputs, Selects, Cards, Badges, Tables, Modals, Toasts, Alerts, States Focus/Hover/Disabled/Error/Loading).
- **Akzeptanz:** Komponentenliste vorhanden/abgehakt; doppelte Tokens entfernt.

### Step G4-03 (U-03 / M-12) — Login-Experience
- [ ] **Dateien:** `kino/pages/login.php`, `kino/assets/css/components.css`, ggf. `includes/header.php`.
- **Aktion:** Ein konsistenter Login-Screen mit Tabs „Kunde"/„Mitarbeiter/Admin" (LDAP-first); Fehlermeldungen ohne User-Enumeration; Rate-Limit-Feedback; Break-glass-Hinweis.
- **Akzeptanz:** Ein Screen/Pattern vorhanden; alle Fehlermeldungen generisch.

### Step G4-04 (U-04 / m-03) — Branding `KI_CINEHAUS`
- [ ] **Dateien:** `kino/assets/img/logo.svg`, `favicon.svg`/`favicon.ico`, `apple-touch-icon`, Social-Preview; `includes/header.php` Referenzen.
- **Aktion:** Wortmarke/Bildmarke laut `02` §3.7; Varianten hell/dunkel/mono/horizontal/quadratisch.
- **Akzeptanz:** Asset-Dateien vorhanden; Header bindet Logo/Favicon ein.

### Step G4-05 (U-05) — Header/Nav/IA
- [ ] **Datei:** `kino/includes/header.php`, ggf. `footer.php`, `assets/css/components.css`.
- **Aktion:** Public-IA laut `02` §3.7 (Home · Programm · Archiv · News · Angebote · Info + Konto-Chip); aktiver Cluster sichtbar; mobile Burger.
- **Akzeptanz:** Navigation enthält Archiv; keine Login-Leisten-Duplikate.

### Step G4-06 (U-06) — Admin-/Employee-Navigation
- [ ] **Dateien:** `kino/includes/admin_nav.php`, `admin_panel_shell.php`, `pages/management.php` (Pfad prüfen).
- **Aktion:** Admin-Gruppen laut `02` §3.7 (Programm · Vertrieb · Katalog · Haus · System · Personal · KI); Employee-Panel task-orientiert.
- **Akzeptanz:** Gruppen vorhanden; Employee sieht nur zugewiesene Rechte.

### Step G4-07 (U-07 / m-06) — Responsive & A11y-Audit
- [ ] **Aktion:** Check laut `blueprints/testing/layout-regression.md` (Overflow, Overlap, Breakpoints <600/600–1024/≥1024, Keyboard, Contrast ≥4.5:1, Motion, Content-States, Tokens); Ergebnis → `doku/a11y_audit.md`.
- **Akzeptanz:** Checkliste dokumentiert (Pass/Fail je Bereich).

### Step G4-08 (U-08) — Dark/Light + `prefers-reduced-motion`
- [ ] **Dateien:** `kino/assets/css/tokens.css`, `components.css`.
- **Aktion:** Dark/Light-Varianten + Motion-Query.
- **Akzeptanz:** Beide Themes definiert; reduced-motion respektiert.

### Step G4-09 (U-09) — DoD Phase 4
- [ ] **Aktion:** Token-basiertes System für 100 % der Seiten; einheitlicher Login; Nav konsistent; Lighthouse/A11y-Check dokumentiert (bzw. ehrlich `[!]`).
- **Akzeptanz:** Abgehakt/begründet.

## Gate G5 — Rollen, Rechte, Admin/Employee-Portal

### Step G5-01 (R-01) — Route→Recht→Rolle-Matrix vollständig
- [ ] **Datei:** `docs/00_future_project/rcode_capture-code-implementer/doku/pages_route_guard_matrix.md` (aus G1-01).
- **Aktion:** Matrix gemäß `02` §3.4 gegen `05_ROLES_PERMISSIONS_AND_ADMIN.md` §2 abgleichen; Lücken markieren.
- **Akzeptanz:** Jede Admin-Route hat Recht + Mindestrolle.

### Step G5-02 (R-02 / C-04) — Fehlende Rechte migrieren (F-05)
- [ ] **Dateien:** `kino/sql/cinehausdb.sql` (+ neue additive `NN_*.sql`), `kino/includes/auth.php`, `tests/rbac_matrix.csv`.
- **Aktion:** 6 Rechte (`guestbook.moderate`, `ai.manage`, `knowledge.manage`, `api.manage`, `nextcloud.manage`, `containers.view`) idempotent einfügen; `seiten_recht_map` um die fehlenden Routen erweitern; `rbac_matrix.csv` ergänzen.
- **Akzeptanz:** Jede Admin-Route in `seiten_recht_map`; 0 unbekannte Rechte; CSV erweitert.

### Step G5-03 (R-03) — Employee-Panel
- [ ] **Dateien:** `kino/pages/management.php`, `kino/includes/admin_panel_shell.php`.
- **Aktion:** task-orientierte Startseite („Was ist jetzt zu tun?"); Module nach Rolle; Self-Service (Passwort, Sitzungen, Rollen read-only).
- **Akzeptanz:** Employee-Panel task-orientiert; keine Admin-Klon-Oberfläche.

### Step G5-04 (R-04) — Admin-Panel
- [ ] **Dateien:** `kino/pages/admin_panel.php`, `kino/includes/admin_nav.php`.
- **Aktion:** gruppierte IA (7 Gruppen); globale Suche/Command-Palette (sofern ohne Build umsetzbar); konsistente Breadcrumbs.
- **Akzeptanz:** Gruppen sichtbar; Breadcrumbs konsistent.

### Step G5-05 (R-05) — Audit-/Health-Widgets
- [ ] **Dateien:** `kino/pages/admin_panel.php` (+ `includes/docker_status_widget.php`).
- **Aktion:** Container-Status, letzte Fehler, KI-Status als Widgets.
- **Akzeptanz:** Widgets vorhanden (read-only).

### Step G5-06 (R-06) — RBAC-Matrix grün
- [ ] **Dateien:** `tests/rbac_matrix.csv`, `tests/e2e_rbac.sh`.
- **Aktion:** Zeilen für neue Rechte/Rollen ergänzen; Testlauf dokumentieren (oder `[!]` Shell).
- **Akzeptanz:** Matrix umfasst alle Routen; Test grün/`[!]`.

### Step G5-07 (R-07) — DoD Phase 5
- [ ] **Aktion:** Matrix vollständig; Rechte migriert; Employee-Panel RBAC-konform; `e2e_rbac.sh` grün.
- **Akzeptanz:** Abgehakt/begründet.

## Gate G6 — KI/Modell-Integration

### Step G6-01 (AI-01 / F-04) — Provider-Registry
- [ ] **Dateien:** `kino/sql/cinehausdb.sql` (Konfig-Seed `ai_provider` JSON, idempotent), `kino/includes/ai.php`.
- **Aktion:** Registry-Objekt mit Providern (chat/embeddings/image) + Defaults; Rückwärtskompatibilität zu `ki_*`-Keys (`ki_api_key`, `ki_endpoint`, `ki_embedding_modell`, `comfyui_*`).
- **Akzeptanz:** Schlüssel `ai_provider` vorhanden; Defaults + Fallback-Kette beschrieben.

### Step G6-02 (AI-02) — admin_ai UI
- [ ] **Datei:** `kino/pages/admin_ai.php`.
- **Aktion:** Modellliste, Test-Button, Presets, Fallback-Kette, Parameter (Temperatur, Max-Tokens), maskierte Keys.
- **Akzeptanz:** Alle Felder bedienbar; keine Klartext-Keys.

### Step G6-03 (AI-03) — Employee-KI-Tools
- [ ] **Dateien:** `kino/pages/management.php` (+ Recht `ai.use` in G5-02 ergänzen).
- **Aktion:** KI-Tools je Recht (`ai.use`); nur erlaubte Modelle/Features.
- **Akzeptanz:** Rechteprüfung vor Nutzung; UI zeigt nur erlaubte Tools.

### Step G6-04 (AI-04) — `ki_*` ↔ `llm_bridge` konsolidieren
- [ ] **Dateien:** `kino/includes/ai.php`, `llm_bridge.php`, `rag.php`, `image_bridge.php`, `api/ai.php`.
- **Aktion:** Ein Codepfad (Registry); alte Pfade als Wrapper; keine doppelten HTTP-Clients.
- **Akzeptanz:** Einstieg nur über Registry/Bridge; `KiLog` erfasst alle Calls.

### Step G6-05 (AI-05) — RAG-Workflow
- [ ] **Dateien:** `kino/includes/rag.php`, `kino/pages/admin_knowledge.php`.
- **Aktion:** Indexierung/Fortschritt/Fehler sichtbar; Embedding-Modell zwingend (klarer Fehler); Chunks erst nach erfolgreichem Embedding ersetzen (Rev.-11-Fix erhalten).
- **Akzeptanz:** Re-Index-Fortschritt sichtbar; Fehlerursache angezeigt.

### Step G6-06 (AI-06) — Bildgenerierung + Offline-Fallback
- [ ] **Dateien:** `kino/includes/image_bridge.php`, `pages/admin_ai.php`.
- **Aktion:** ComfyUI/A1111 im UI + SVG-Fallback.
- **Akzeptanz:** Offline-Fallback funktioniert.

### Step G6-07 (AI-07) — `KiLog`-Dashboard
- [ ] **Dateien:** `kino/pages/admin_ai.php` (oder `admin_statistics.php`), `kino/includes/ai.php` (`ki_log`).
- **Aktion:** Tokens × Preis, Fehlerquote, P95-Dauer.
- **Akzeptanz:** Kennzahlen sichtbar.

### Step G6-08 (AI-08) — `api/ai.php` dokumentieren
- [ ] **Dateien:** `docs/02_architecture_and_design/05_api_documentation.md`, `kino/api/ai.php`.
- **Aktion:** Auth/Limits/Rate-Limit/Envelope dokumentieren.
- **Akzeptanz:** Abschnitt vorhanden.

### Step G6-09 (AI-09) — KI-Tests
- [ ] **Aktion:** Provider-Mock, Embedding-Test, Bild-Fallback-Test (ohne echtes Modell).
- **Akzeptanz:** Tests existieren/ausgeführt (`[!]` falls Shell fehlt).

### Step G6-10 (AI-10 / FinOps-DoD) — Phase-6-DoD
- [ ] **Aktion:** Admin verwaltet alles im UI; Employee erlaubte Funktionen; Fallbacks offline; keine Klartext-Keys.
- **Akzeptanz:** Abgehakt/begründet.

## Gate G7 — Feature-Brücken

### Step G7-01 (F-01) — Checkout-Kette
- [ ] **Dateien:** `kino/pages/reservation_ticket.php` (Datei laut G1-01 verifizieren), `includes/payments.php`, `receipt.php`, `mail.php`, `webhooks.php`.
- **Aktion:** Reservierung → Zahlung → Rechnung → MailOutbox → Webhook verketten; Zustandsmaschine (F-01) beachten.
- **Akzeptanz:** Chain-End-to-End beschrieben/getestet.

### Step G7-02 (F-02) — Mitglied-Rabatt/Vorteile
- [ ] **Dateien:** `kino/includes/members.php`, `pages/account.php`, `pages/seats.php`/`combo.php`, `pages/deals.php`.
- **Aktion:** Rabatt/Vorteile in Checkout + Deals + Account durchgängig.
- **Akzeptanz:** Rabatt konsistent an allen drei Stellen.

### Step G7-03 (F-03) — Archiv ↔ Filmdetail ↔ Programm
- [ ] **Dateien:** `kino/pages/archive.php`, `film.php`, `program.php`, `includes/archive_filters.php`.
- **Aktion:** Cross-Links (Film im Archiv → Detail; Programm → Archiv-Reihe).
- **Akzeptanz:** Links beidseitig vorhanden.

### Step G7-04 (F-04) — Film-Rezensionen auf Filmdetail
- [ ] **Dateien:** `kino/pages/film.php`, gaestebuch-Query (Ort laut G1-01 / `includes/…`).
- **Aktion:** Rezensionen per `gaestebuch.ID_Film` auf Filmdetail anzeigen.
- **Akzeptanz:** Rezensionen sichtbar (mit Bewertung).

### Step G7-05 (F-05) — IAM-Sync im Admin
- [ ] **Dateien:** `kino/cli/iam_sync.php`, `pages/admin_system.php` (oder `admin_nextcloud.php`).
- **Aktion:** Task-Button/Progress (POST oder CLI-Aufruf) mit Rechten (`system.manage`/`nextcloud.manage`).
- **Akzeptanz:** Button/Task vorhanden; RBAC-geschützt.

### Step G7-06 (F-06) — API v1.x + OpenAPI
- [ ] **Dateien:** `kino/api/index.php`, `kino/api/openapi.yaml`, `docs/02_architecture_and_design/05_api_documentation.md`.
- **Aktion:** v1.x-Endpunkte (`GET /archiv/{reihe}`, `GET /reservierung/{id}`, `GET /ki/status`) + OpenAPI nachziehen; POST mit Idempotency-Key (F-06) falls freigegeben.
- **Akzeptanz:** Doku + Spec + Code konsistent.

### Step G7-07 (F-07) — DoD Phase 7
- [ ] **Aktion:** Alle Brücken verkettet; API v1.x dokumentiert; OpenAPI aktuell.
- **Akzeptanz:** Abgehakt/begründet.

## Gate G8 — Frontend/Backend-Entkopplung

### Step G8-01 (F-FE-01) — Contract-Dokument
- [ ] **Datei:** `docs/02_architecture_and_design/10_frontend_backend_contract.md` (neu); `kino/contracts/` (Fixtures).
- **Aktion:** Envelope `{ok,data,error}`, View↔Controller↔Domain-Regeln (V1–V3 aus `02` §3.1), State-Wahrheit, RBAC-Sichtbarkeit vs. Enforcement, API-v1-Envelope-Kompatibilität.
- **Akzeptanz:** Dokument existiert; im Index verlinkt.

### Step G8-02 (F-FE-02 / B-FE-01/02) — Pilot-Split der Pages
- [ ] **Dateien:** `kino/pages/home.php`, `program.php`, `archive.php`, `film.php`, `seats.php`, `admin_films.php` → neu `kino/controllers/…`, `kino/views/…`.
- **Aktion:** Controller = Input/Guards/Delegation (kein HTML/SQL); View = Ausgabe nur mit `e()`; `includes/*` ohne Echo.
- **Regel:** Routen/Enum/Guards/Aliase unverändert; kein Feature-Verlust.
- **Akzeptanz:** 6 Pilot-Seiten gesplittet; Smoke/E2E-Verhalten identisch.

### Step G8-03 (F-FE-03 / B-FE-04) — Test-Trennung
- [ ] **Dateien:** `tests/` (Unit-Backend ohne UI; FE gegen Mock-API/Fixtures in `kino/contracts/`).
- **Aktion:** Backend-Unit-Tests ohne UI; FE-Tests gegen Mock-Fixtures; Hinweise in Doku.
- **Akzeptanz:** Trennung dokumentiert; Testdateien angelegt/benannt.

### Step G8-04 (F-FE-04 / B-FE-05) — State-Wahrheit im Contract
- [ ] **Datei:** `docs/02_architecture_and_design/10_frontend_backend_contract.md` (§State).
- **Aktion:** Preis/Belegung/Rechte serverseitig neu berechnen; Regressionstest (Preis-Manipulation im Request → Serverseite gewinnt).
- **Akzeptanz:** Testfall dokumentiert/ausgeführt.

### Step G8-05 (F-FE-05) — RBAC FE-Hide vs. BE-Enforcement
- [ ] **Dateien:** `kino/includes/auth.php` (`requireRecht`/`seiten_recht_map`), `tests/e2e_rbac.sh`.
- **Aktion:** Jeder Request serverseitig 403; UI blendet nur aus. Test ohne UI.
- **Akzeptanz:** `e2e_rbac.sh` ohne UI grün/`[!]`.

### Step G8-06 (F-FE-06) — KI-Contract + Mock-Provider
- [ ] **Dateien:** `kino/api/ai.php`, `kino/includes/llm_bridge.php`, `kino/includes/image_bridge.php`, `kino/contracts/`.
- **Aktion:** UI → `api/ai.php` JSON; Mock-Provider für Tests (kein echtes Modell nötig).
- **Akzeptanz:** Mock-Modus vorhanden; Contract-Fixtures.

## Gate G9 — FinOps / Kostenoptimierung

### Step G9-01 (C-01 / m-04) — Cost-Ledger
- [ ] **Datei:** `docs/finops/ledger.md` (neu; aus `_project_projekt_manahmet tempalet/finops/cost-tracking-template.md`).
- **Aktion:** Budget-Header (Cap $20,00; Alerts 50/80/100 %), Modell-Policy-Snapshot, Usage-/Infra-Ledger; **einzige** Budget-Quelle (Duplikate in `01`–`08` per Verweis ersetzen).
- **Akzeptanz:** Ledger existiert + im Index verlinkt.

### Step G9-02 (C-02 / AI-10) — Modell-Routing 85/12/3
- [ ] **Dateien:** `docs/finops/ledger.md`, `kino/pages/admin_ai.php`, Doku-Referenz.
- **Aktion:** Routing-Tabelle (cheap/fast, medium, frontier) je Use-Case; eingebettete Routing-Tabelle aktuell datieren.
- **Akzeptanz:** Routing dokumentiert; `admin_ai` zeigt es.

### Step G9-03 (C-03) — Caching
- [ ] **Dateien:** `kino/includes/ai.php`, `rag.php`, `llm_bridge.php`.
- **Aktion:** Prompt-Prefix stabil halten; RAG-TTL; Health-Status cachen.
- **Akzeptanz:** Cache-Einträge vorhanden; Health nicht je Page.

### Step G9-04 (C-04) — Rate-Limit + Idempotency
- [ ] **Dateien:** `kino/api/index.php`, `kino/api/ai.php`, `kino/sql/*` (F-06).
- **Aktion:** Rate-Limit + Idempotency-Key für KI-/POST-Endpunkte.
- **Akzeptanz:** Header/Key verarbeitet; Doku.

### Step G9-05 (C-05) — Retention/Prune
- [ ] **Dateien:** `kino/cli/` (Prune-Skript), `kino/sql/*`, Doku.
- **Aktion:** Retention für `KiLog`, `ApiZugriff`, `LoginVersuch`, `ChatNachricht`.
- **Akzeptanz:** Skript/Task beschrieben; Zeiträume dokumentiert.

### Step G9-06 (C-06) — KiLog-Kosten-Dashboard
- [ ] **Datei:** `kino/pages/admin_ai.php`/`admin_statistics.php`.
- **Aktion:** Tokens × Preis, Fehlerquote, P95-Dauer.
- **Akzeptanz:** Anzeige vorhanden.

### Step G9-07 (C-07) — Container-Limits
- [ ] **Datei:** `docker/dev/docker-compose.yml` (Name per Read prüfen; ggf. `docker-compose*.yml`).
- **Aktion:** CPU-/RAM-Limits + Healthchecks; Worst-Case-Budget dokumentieren.
- **Akzeptanz:** Limits/Healthchecks gesetzt.

### Step G9-08 (C-08) — FinOps-DoD
- [ ] **Aktion:** Ledger aktuell; Alerts 50/80/100 %; keine ungebremste Kostenquelle.
- **Akzeptanz:** Abgehakt/begründet.

## Gate G10 — QA, Budget-Pacing & Vollabnahme

### Step G10-01 (Q-01 / C-06) — Alle Test-Suiten grün
- [ ] **Dateien:** `tests/smoke.sh`, `tests/api_smoke.php`, `tests/e2e_rev16/23/32`, `tests/e2e_rbac.sh`, `tests/e2e_core_only.sh`, `tests/e2e_admin_shell.sh`.
- **Aktion:** Ausführen (falls Shell) oder ehrlich `[!]`; CI-Gate-Job/Befehl definieren (`.github/workflows/` o. `Makefile`).
- **Akzeptanz:** Ergebnis + CI-Gate dokumentiert.

### Step G10-02 (Q-02) — SQL-Roundtrip
- [ ] **Datei:** `kino/sql/cinehausdb.sql` + `kino/sql/03…07`.
- **Aktion:** Import ×2 → 0 Duplikate (idempotent belegen via SQL-Review; ggf. `ON DUPLICATE KEY`).
- **Akzeptanz:** Idempotenz belegt oder `[!]`.

### Step G10-03 (Q-03) — Code-Gates
- [ ] **Aktion:** `php -l`, `phpcs`, `ruff`, `python3 tools/code_audit.py` → grün (oder ehrlich `[!]`).
- **Akzeptanz:** Ergebnis dokumentiert.

### Step G10-04 (Q-04) — Doku final
- [ ] **Aktion:** Index/Doku gemäß `04_doku_updates_ki_cinehaus.md` durchgeführt; `docs/README.md` konsistent; keine Broken Links; Kennzahlen datiert.
- **Akzeptanz:** Abschluss-Checkliste `04` §J.

### Step G10-05 (Q-05) — Regressions-/Abnahme-Protokoll
- [ ] **Datei:** `docs/00_future_project/rcode_capture-code-implementer/doku/abnahme_protokoll.md` (neu).
- **Aktion:** Gate-Status, Test-Ergebnisse, offene `[!]`, Risiken, Änderungsliste.
- **Akzeptanz:** Protokoll existiert.

### Step G10-06 (BUD-01) — Routing fixiert
- [ ] **Aktion:** Plan = DeepSeek V4 Pro, Act = DeepSeek V4.1 Flash; Eskalation nur mit Freigabe (Qwen3.6 Plus/Max).
- **Akzeptanz:** In Ledger/Doku notiert.

### Step G10-07 (BUD-02) — Caching/Pruning aktiv
- [ ] **Aktion:** stabile Präfixe, Zeilenspannen bei Reads (keine Voll-Dumps), frischer Thread je Aufgabenwechsel.
- **Akzeptanz:** Arbeitsweise dokumentiert.

### Step G10-08 (BUD-03) — Eskalationssperre
- [ ] **Aktion:** kein Auto-Switch auf Qwen3.6 Plus/Qwen4 Max; stoppen + Nutzer fragen.
- **Akzeptanz:** Notiert.

### Step G10-09 (BUD-04) — Budget-Checkpoints
- [ ] **Aktion:** 50/80/100 % je Phase; bei Überschreitung Modell downgraden.
- **Akzeptanz:** Ledger zeigt Checkpoints.

### Step G10-10 (BUD-05/BUD-06/BUD-07) — Handoff + Ledger + DoD
- [ ] **Aktion:** Frischer Thread/Handoff-Summary je Aufgabenwechsel; Ledger mit Ist-Spend pflegen; Spend ≤ $20,00; keine Frontier-Modelle.
- **Akzeptanz:** Abgehakt/begründet.

---

## Abschluss-Checkliste Phase 2

- [ ] Alle Gates G1–G10 abgearbeitet (`[x]` oder begründet `[!]`).
- [ ] `01_audit_und_fehleranalyse.md` Befunde sind ref-verknüpft zu Steps.
- [ ] `docs/README.md` ist einzige, korrekte Einstiegsseite (Link-Check).
- [ ] Keine neuen Broken Links; keine veralteten Kennzahlen.
- [ ] Core-only-Gate: alle Integrationen OFF → Kernrouten laufen.
- [ ] Keine Secrets in Doku/Logs; keine Klartext-Keys.
- [ ] Test-/Lint-Ergebnisse ehrlich dokumentiert.

---

# TEIL 4 — `analyse_implementierung/04_doku_updates_ki_cinehaus.md`

# 04 — Doku-Updates in `KI_CINEHAUS/docs` (exakte Änderungen & Querverweise)

> **Zweck:** Konkrete, ausführbare Doku-Änderungen im globalen Doku-Baum `KI_CINEHAUS/docs/`, verknüpft mit den Findings aus `01_audit_und_fehleranalyse.md` und den Steps aus `03_step_by_step_implementierung.md`.
> **Prinzip (gilt):** `docs/README.md` = einzige Einstiegs-/Indexseite; **eine Quelle je Thema**; Kennzahlen datiert; keine erfundenen Zahlen; jede Änderung erst nach Verifikation (G1).
> **ROOT** = `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/`
> **Erstellt:** 15.12.2026 · **Status:** Plan.
> **Vorsicht:** Zeilennummern beziehen sich auf den gelesenen Stand 15.12.2026 — vor Ersetzvorgang die aktuelle Zielzeile lesen (exakter `old_text`-Treffer).

## A. `docs/README.md`

### A.1 Broken Links (C-01 / G-08 / D-01 / Step G2-01)

Alte Link-Ziele (relativ zu `docs/`) → Ziel (realen Ort vorher prüfen!):

| alt | neu |
|---|---|
| `(GUIDELINES.md)` | `(guidelines/GUIDELINES.md)` |
| `(CODING_GUIDELINES.md)` | `(guidelines/CODING_GUIDELINES.md)` |
| `(ARCHITECTURE.md)` | `(guidelines/ARCHITECTURE.md)` (falls real woanders: dort) |
| `(PROMPT_TEMPLATES.md)` | `(guidelines/PROMPT_TEMPLATES.md)` |
| `(DESIGN_SYSTEM.md)` | `(guidelines/DESIGN_SYSTEM.md)` (oder realer Pfad) |
| `(SYSTEM_INFRASTRUCTURE.md)` | `(guidelines/SYSTEM_INFRASTRUCTURE.md)` (oder realer Pfad) |
| `(CODE_GUIDELINES.md)` | `(guidelines/CODE_GUIDELINES.md)` |

Vorkommen: `docs/README.md` Z.14–17 (Agent-Guides-Tabelle) und Z.49–53 (Analyse-Suite).
Verifikation vorher: `ls docs/guidelines/` bzw. `find docs -name '<Datei>'`.
Akzeptanz: jedes Ziel existiert.

### A.2 Stand/Revision (M-03 / Step G2-02)
- Alt (Z.3): `Zentraler Einstieg in die Projektdokumentation. Stand: Dezember 2026 (Rev. 39),`
- Neu: `Stand: Dezember 2026 (Rev. 45),` (nach Entwirrung C-02) — Datum `aktualisiert am **15.12.2026**` anpassen.
- „Rev. 39" in der Status-Tabelle (Z.19 `## Status auf einen Blick (Rev. 39)`) auf „Rev. 45" ändern.

### A.3 Schema-Zeile (M-04 / Step G2-04)
- Alt (Z.24): `| Schema | **33 Tabellen** in einer Datei (\`kino/sql/cinehausdb.sql\`), idempotent | ... |`
- Neu: `| Schema | **34 Tabellen** (33 Basis in \`kino/sql/cinehausdb.sql\` + \`FilmReihe\` aus \`03_archive_migration.sql\`, Rev. 45) | ... |`

### A.4 Umfang-Metriken (M-03 / Step G2-02)
- Alt (Z.29): `| Umfang (14.12.2026) | 381 Dateien / ~48 900 Zeilen – davon 117 PHP (20 902 Z.), 70 Markdown (12 990 Z.), 17 Python (3 751 Z.) | ... |`
- Neu: **neu gemessene Werte** mit Datum (aus Step G1-03/Read). Keine Zahl erfinden; wenn nicht messbar: ehrlich markieren (`(neu zu messen)`).

### A.5 Verzeichnisstruktur 00_future_project (M-05 / Step G2-02/G2-09)
- Alt (Z.35): `| [\`00_future_project/\`](00_future_project/) | **Audit-Fix-Programm + Rev. 42 Blueprints** | 13 Dateien: ... |`
- Neu: zusätzlich eintragen: `rcode_capture-code-implementer/` → `audit_Planung_dodu/` (01–08), `analyse_implementierung/` (01–04), `_project_projekt_manahmet tempalet/` (Template). Vorher prüfen, welche der genannten Alt-Dateien noch existieren.

### A.6 Neue Einträge in den Tabellen
- `02_architecture_and_design`-Zeile (Z.37): `+ 09_archive_feature.md` (nach G2-06) + `+ 10_frontend_backend_contract.md` (nach G8-01).
- `03_guides`-Zeile (Z.38): `+ LDAP_AUTH.md` (nach G2-07).
- `04_status_and_history`-Zeile (Z.39): Hinweis „rev44a" (nach G2-08).
- `05_openapi`-Zeile (Z.40): Zusatz „v1.2.0 implementiert / v2 als Ziel" (nach G2-11).
- `00_future_project`-Zeile (A.5): `+ rcode_capture-code-implementer/analyse_implementierung/` Planungsdokumente.

### A.7 Analyse-Suite-Tabelle (Z.49–53)
- Links wie A.1 korrigieren; ggf. neue Dokumente ergänzen (z. B. `09_archive_feature.md` in den Architektur-Tabellen).

## B. `docs/02_architecture_and_design/05_api_documentation.md`

### B.1 Kopf/Revision (M-01 / Step G2-03)
- Alt Z.1: `# REST API v1 — Complete Documentation (Rev. 15)` → `(Rev. 45)`; Kopfblock Z.3–8 um `v1 implementiert / v2 Ziel`-Satz ergänzen.

### B.2 Base-URL (M-02)
- Alt (Z.14): `| Base URL | \`http://<host>/RecodeKI_WebsieteKino/kino/api/index.php\` |`
- Neu: `| Base URL | Container-Root: \`http://<host>/api/index.php\` (Dev \`http://localhost:8081/api/index.php\`, Prod Port 8090) |` (Pfad vorher am Code verifizieren).

### B.3 Endpunkt-Kapitel (M-01)
- Alt (Z.35): `## 2. Endpoints (11)` → `## 2. Endpoints (21 — Stand Rev. 45)`.
- Fehlende Endpunkte gemäß `01` §3 ergänzen (vorher im Code `kino/api/index.php` per grep `case '…'` zählen; Anzahl korrigieren, falls ≠ 21):
  - `archiv` / `archive` — Archivfilme + Filter (suche/genre/typ/reihe/jahr); Rev. 44/45
  - `umsatz` — Tagesumsatz/Stornos
  - `lager` — Snack-/Bar-Lager
  - `zahlungen` — Zahlungen (Zeitraum)
  - `rechnungen` — Rechnungen (Zeitraum)
  - `mitglieder` — Mitgliedschaften (Statusfilter)
  - `security` — Security-Settings
  - `icons` — Icon-Liste
  - `benutzer` — Personen-Daten (DSGVO-relevant)
  - `ldap_gruppen`, `ldap_benutzer` — LDAP
  - `nc_dateien`, `nc_kalender` — Nextcloud
- Jeweils: Parameter, Antwortform, Datenquelle (s. `01` §3 Tabelle).

### B.4 KI-Endpunkt (U-08)
- Neuer Abschnitt: `kino/api/ai.php` (separater Router) — Auth, Limits, Envelope, Zweck (Step G6-08).

### B.5 v1/v2-Hinweis
- Im Kopf vermerken: Implementiert `v1` (`kino/api/openapi.yaml` v1.2.0); `docs/05_openapi/cinehaus-api-v2.yaml` ist **Ziel v2, nicht implementiert**.

## C. `docs/02_architecture_and_design/02_data_model.md`

### C.1 Tabellen-Zahl + FilmReihe (M-04 / U-02 / Step G2-04)
- „33 Tabellen" → **34**; ER-Diagramm um `FilmReihe ||--o{ Film : "series_id"` ergänzen; `FilmReihe`-Block (Felder aus `03_archive_migration.sql` übernehmen — nicht erfinden).

### C.2 `Film`-Spalten (Rev. 45)
- Ergänzen: `is_classic`, `series_id` (FK), `series_order`, `Erscheinungsjahr`, `Regisseur` (Quelle `01` §4; in SQL per Read bestätigen).

### C.3 `gaestebuch`-Spalten (U-03)
- Ergänzen: `ID_Film`, `ID_Benutzer`, `Bewertung`, `Erstellt`.

### C.4 Indizes (B-20)
- `IDX_Film_classic`, `IDX_Film_serie`, `IDX_Film_jahr` (exakte Namen aus SQL prüfen) + Index `gaestebuch.ID_Film` dokumentieren.

### C.5 Verweis
- Auf `09_archive_feature.md` verlinken.

## D. `docs/04_status_and_history/current_state.md`

### D.1 Ist-Zahlen (M-06 / Step G2-05)
- Alt: „31 Seiten" → „49 Routen / 48 pages"; „78 PHP/CSS/JS/SQL-Dateien" → gemessen (Read/Audit: 30 includes, 23 CLI, …).
- „Admin area (11 modules)" → tatsächliche Anzahl Admin-Routen (22) gemäß `01` §2.2.

### D.2 Rev.-45-Kapitel
- Kurzes Kapitel „Rev. 45 — Archiv & LDAP" (Verweis auf `09_archive_feature.md`, `03_guides/LDAP_AUTH.md`, `rev44a`).

## E. `docs/04_status_and_history/rev44_bugfix_summary.md`

### E.1 Umbenennung/Klarstellung (C-02 / Step G2-08)
- Z.1 Alt: `# Rev. 44 Implementation — Bugfixes & UI/UX Updates`
- Neu: `# Rev. 44a — Bugfixes & UI/UX-Updates (Membership · KB-Upload · AI-Config)`
- Kopfzeile ergänzen: `> **Hinweis:** „Rev. 45" = Archiv-Migration (FilmReihe, Seeds 04–07) & LDAP/phpLDAPadmin-Fix — nicht Teil dieses Dokuments.`
- Referenzen in `docs/README.md`/`current_state.md` entsprechend benennen.

## F. Neue Dateien

### F.1 `docs/02_architecture_and_design/09_archive_feature.md` (neu; Step G2-06)
Pflichtgliederung (Kurzform):
1. Zweck/Scope (Rev. 44/45)
2. Datenmodell: `FilmReihe`, `Film`-Spalten, `gaestebuch`-Spalten, Indizes (FKs aus SQL)
3. Route `?seite=archive` + Filter (`suche`, `genre`, `typ`, `reihe`, `jahr`) + Guards
4. API `archiv`/`archive` (Parameter/Antwort)
5. Seeds `04–07_archive_seed_*.sql` (Überblick)
6. Tests + Verweise (`tests/…`)
7. Verweise: `02_data_model.md`, `05_api_documentation.md`

### F.2 `docs/03_guides/LDAP_AUTH.md` (neu; Step G2-07)
Pflichtgliederung:
1. Scope/Flag (`integration_enabled('ldap')`)
2. Login per uid (LDAP-first), Fallback lokal, Break-glass (`AuthQuelle='ldap'` → lokaler Hash nur wenn gesetzt, `PassHash <> '!ldap'`)
3. ACLs + phpLDAPadmin-Konfig; `docker/dev/bin/apply-ldap-acl.sh` (realen Pfad prüfen)
4. Nextcloud-Gruppenfilter
5. **Dev-Demo-Passwort = fiktiv** (Secret-Hinweis, B-16)
6. Troubleshooting
Quelle: `LDAP_AUTH_FIX.md` (Existenz/Ort per Read prüfen; Inhalte übernehmen, nicht erfinden).

## G. `docs/05_openapi/cinehaus-api-v2.yaml`

- Kopf `description`/`info`: „**TARGET v2 — not implemented.** Implemented: v1 (`kino/api/openapi.yaml` v1.2.0, 21 Endpoints)." (M-07 / Step G2-11)
- Keine Endpunkte erfinden; v2 bleibt als Ziel-Spec erhalten.

## H. `AGENT.md` (ROOT = `KI_CINEHAUS/AGENT.md`)

- Alle `docs/…`-Links gegen reale Pfade prüfen und analog A.1 korrigieren (Step G2-01).
- Keine inhaltlichen Änderungen an Verhaltensregeln in dieser Phase (getrennte Freigabe).

## I. Querverweis auf Planungsdokumente

- In `docs/README.md` (Verzeichnistabelle / Analyse-Suite) einen Satz aufnehmen:
  `Planung/Audit 12/2026: docs/00_future_project/rcode_capture-code-implementer/{audit_Planung_dodu, analyse_implementierung}/`
- Optional in `docs/00_future_project/README.md`: Hinweis auf den Planungsordner (ein Satz).

## J. Akzeptanz-Matrix

| Ziel-Datei | Update-ID | Finding | Step | Akzeptanz |
|---|---|---|---|---|
| `docs/README.md` | A.1 | C-01 | G2-01 | alle Links existieren |
| `docs/README.md` | A.2–A.7 | M-03/M-04/M-05 | G2-02 | Stand/Rev./Zahlen aktuell, datiert |
| `docs/02_architecture_and_design/05_api_documentation.md` | B.1–B.5 | M-01/M-02/M-07 | G2-03 | 21 Endpunkte + Base-URL + v1/v2-Trennung |
| `docs/02_architecture_and_design/02_data_model.md` | C.1–C.5 | M-04/U-02/U-03 | G2-04 | 34 Tabellen + Spalten/FKs |
| `docs/04_status_and_history/current_state.md` | D.1–D.2 | M-06 | G2-05 | Zahlen aktuell |
| `docs/02_architecture_and_design/09_archive_feature.md` | F.1 | U-01/U-02 | G2-06 | Datei existiert + verlinkt |
| `docs/03_guides/LDAP_AUTH.md` | F.2 | U-05/M-18 | G2-07 | Datei existiert + Demowert markiert |
| `docs/04_status_and_history/rev44_bugfix_summary.md` | E.1 | C-02 | G2-08 | Rev. 44a/45 eindeutig |
| `docs/README.md` (weitere Verweise) | A.5–A.7 | U-05/U-06/U-10 | G2-09 | nur existierende Ziele verlinkt |
| Test-Guides | (D-10) | m-08 | G2-10 | Archiv-/LDAP-Matrix |
| `docs/05_openapi/cinehaus-api-v2.yaml` | G | M-07 | G2-11 | v2 als Ziel markiert |
| `AGENT.md` | H | C-01 | G2-01 | Linkziele existieren |
| Planungsverweis | I | – | G2-02 | Satz im Index |

## K. Offene Punkte / Vorsicht

1. **`MASTER_PROJECT_PLAN.md` / `Vorbereitung_Phase/*`**: in der Workspace-Suche nicht gefunden (U-06). Existenz vor Verlinkung per Read prüfen; wenn fehlend → **nicht** linken, sondern als offene Lücke notieren.
2. **`LDAP_AUTH_FIX.md`**: Ort (ROOT vs. docs/) vor Übernahme prüfen.
3. **Reale Zielpfade** der Guidelines-Dateien (`docs/guidelines/…`) vor Link-Fix verifizieren — `GUIDELINES.md` verifiziert vorhanden.
4. **Zahlen nicht erfinden**: Metriken nur aus verifizierten Reads/Inventuren (G1-03/G1-04) einsetzen; Datum stets angeben.
5. **Reihenfolge**: Doku-Updates erst nach G1-Verifikation; Code-Änderungen durch G2 nicht auslösen.
6. **Keine destruktiven Schritte** (Umbenennen/Löschen bestehender Docs außer den in E.1 genannten Textanpassungen) ohne Freigabe.