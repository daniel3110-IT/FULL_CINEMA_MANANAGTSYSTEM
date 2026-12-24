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