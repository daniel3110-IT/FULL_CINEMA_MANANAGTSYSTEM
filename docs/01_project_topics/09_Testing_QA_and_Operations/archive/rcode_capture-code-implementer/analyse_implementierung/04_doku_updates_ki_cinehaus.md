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