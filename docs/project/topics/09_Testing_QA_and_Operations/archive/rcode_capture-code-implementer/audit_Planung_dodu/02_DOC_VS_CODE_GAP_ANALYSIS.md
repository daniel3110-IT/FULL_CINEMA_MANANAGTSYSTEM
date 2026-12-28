# 02 — DOC VS. CODE GAP ANALYSIS (Phase 2)

**Ziel:** Abgleich der bestehenden Dokumentation (`docs/`) gegen den realen Code (Ist‑Soll).
**Methode:** Index-/Router-Dokumente + Stichproben (README, API-Doku, current_state, rev44) gegen
`kino/index.php`, `kino/api/index.php`, `kino/sql/*`, Datei-Scan.
**Status:** [~] In Progress — Kernlücken identifiziert; vollständiger Link-/Zeilenabgleich folgt.

> **Template-Alignment:** Template `_project_projekt_manahmet tempalet` — Doku-Standard = eine Quelle je
> Thema + zentraler Index (`TEMPLATE_INDEX.md`), DoD aus `AGENTS.md`.
> **Projekt-Tier: Tier 3 (Multi-Service).** Zusätzliche Gap-Kategorien: **Frontend/Backend-Contract** und **FinOps/Kosten**.

---

## 1. Ist = Soll (dokumentiert und im Code vorhanden)

| Bereich | Dokumentiert | Code-Beleg | Bewertung |
|---|---|---|---|
| Stack PHP 8.5 / MariaDB 11.4 / Apache | `AGENT.md`, `docs/README.md` | `Dockerfile`, `docker-compose*.yml` | ✅ |
| Front-Controller + Enum-Routing | `AGENT.md §3` | `kino/index.php` | ✅ |
| 33-Tabellen-Schema (Basis) | `docs/README.md`, `02_data_model.md` | `kino/sql/cinehausdb.sql` | ✅ (Basis) |
| REST-API v1 mit Token + Rate-Limit | `05_api_documentation.md` | `kino/api/index.php` | ✅ (Basis) |
| RBAC (8 Rollen + globaler Admin, 31 Rechte) | `06_integration_decoupling_rev39.md` | `auth.php`, `PersonalRolle`/`RolleRecht` | ✅ |
| Integrations-Flags (JSON→ENV→OFF) | `06_integration…`, `AGENT.md` | `integration_enabled()` | ✅ |
| Secrets nur via `.env` | `AGENT.md`, `GUIDELINES` | `config.php`, `secrets.php` | ✅ |
| LDAP-Login + JIT-Provisionierung | `06_integration…` | `auth_ldap.php`, `ldap_client.php` | ✅ |
| KI/RAG/ComfyUI + Admin-Panel `admin_ai` | `flach/AI_INTEGRATION_GUIDE.md`, `ki_chat_*` | `ai.php`,`llm_bridge.php`,`rag.php`,`image_bridge.php` | ✅ (Basis) |
| Simulatoren (PayPal/Stripe/CC/Mail) | `README`, `simulations/README.md` | `simulations/*/server.py` | ✅ |

---

## 2. Dokumentiert, aber **veraltet/abweichend** (Code ist maßgeblich)

| ID | Doku-Ort | Doku sagt | Realität (Code) | Schwere |
|---|---|---|---|---|
| G-01 | `docs/archive/architecture_v2/05_api_documentation.md` | „REST API v1 — **11 Endpoints**“ (Rev. 15) | **21 Endpoints** (`archiv`,`archive`,`umsatz`,`lager`,`zahlungen`,`rechnungen`,`mitglieder`,`security`,`icons`,`benutzer`,`ldap_*`,`nc_*`) | hoch |
| G-02 | ebd. §1 Base URL | `…/RecodeKI_WebsieteKino/kino/api/index.php` | Container-Root `/`, Dev `http://localhost:8081`, Prod `:8090` → Pfad veraltet | mittel |
| G-03 | `docs/README.md` §Status | „Stand **Rev. 39**“, „381 Dateien / ~48 900 Zeilen“, „117 PHP“ | Rev. **44/45**; deutlich mehr Dateien (u. a. Archiv, LDAP-Fix, Master-Plan) | mittel |
| G-04 | `docs/README.md` §Verzeichnis | „33 Tabellen“ | `cinehausdb.sql` hat **33**; **+ `FilmReihe`** (Rev. 44) = **34** nach Migration | mittel |
| G-05 | `docs/README.md` §00_future_project | „13 Dateien“ | **+ `Vorbereitung_Phase/` (8 neue Dokumente)** + `MASTER_PROJECT_PLAN.md` | niedrig |
| G-06 | `docs/reference/status_history/current_state.md` | „31 Seiten“, „78 PHP/CSS/JS/SQL-Dateien“ | **49 Routen / 48 pages**, 30 includes, 23 CLI → stark veraltet | hoch |
| G-07 | `docs/reference/openapi/cinehaus-api-v2.yaml` | OpenAPI **v2** (`2.0.0-dev`, Zielstruktur) | Implementiert ist **v1** (`kino/api/openapi.yaml` v1.2.0) | mittel |
| G-08 | `docs/README.md`, `AGENT.md` | Links auf `docs/GUIDELINES.md`, `docs/CODING_GUIDELINES.md`, `docs/ARCHITECTURE.md`, `docs/PROMPT_TEMPLATES.md`, `docs/DESIGN_SYSTEM.md`, `docs/SYSTEM_INFRASTRUCTURE.md`, `docs/CODE_GUIDELINES.md` | Diese Dateien liegen real unter **`docs/architecture/guidelines/…`** → **Broken Links** | hoch |

---

## 3. Code existiert, ist aber **undokumentiert** (Doku-Lücke)

| ID | Feature / Artefakt | Code | Fehlt in |
|---|---|---|---|
| U-01 | **Filmarchiv & Filter** (Rev. 44): `?seite=archive`, Filter `suche/genre/typ/reihe/jahr` | `pages/archive.php`, `includes/archive_filters.php`, `api` `archiv` | Index, API-Doku, Datenmodell, Tests |
| U-02 | **Film-Reihen/Franchises** + `is_classic`, `series_*`, `Erscheinungsjahr`, `Regisseur` | `sql/03_archive_migration.sql`, `FilmReihe` | `02_data_model.md`, `ARCHITECTURE.md` |
| U-03 | **`gaestebuch`-Erweiterung** (ID_Film, ID_Benutzer, Bewertung, Erstellt) | `03_archive_migration.sql`, `06_archive_seed_reviews.sql` | Datenmodell, Reviews-Doku |
| U-04 | **Archiv-Seeds** `04–07_archive_seed_*.sql` (73 Filme, 6 Test-User, 15 Reviews, 275 Transaktionen) | `kino/sql/04…07` | Seed-/Test-Doku |
| U-05 | **LDAP-Auth-Fix** (Login per uid, ACLs, phpLDAPadmin-Config) | `LDAP_AUTH_FIX.md`, `docker/dev/phpldapadmin/*`, `apply-ldap-acl.sh` | Docs-Index, Guide |
| U-06 | **`MASTER_PROJECT_PLAN.md`** + `Vorbereitung_Phase/*` | Root/docs neu | `docs/README.md` |
| U-07 | **`docker/dev/bin/*`** (preflight, db-ensure-schema, db-sync-credentials, nc-provision, apply-ldap-acl) | bash-Skripte | Guide/Infra-Doku |
| U-08 | **KI-Endpunkt** `kino/api/ai.php` (separater Router) | `api/ai.php` | API-Doku (nur `api/index.php` beschrieben) |
| U-09 | **`admin_api_view`, `admin_containers`, `admin_timeline`** (Rev. 38/41) | `pages/*` | Index/Admin-Panel-Doku (teils) |
| U-10 | **Control Center** (`tools/cinehaus_control_gui.py`, `stack_executor.py`) | `tools/` | teils in `08_control_center_protocol.md`, nicht im Index |

---

## 4. Kritischer Befund: **Revisions-Kollision „Rev. 44“**

Es existieren **zwei unterschiedliche „Rev. 44“-Scopes**:

| Quelle | Inhalt „Rev. 44“ |
|---|---|
| `docs/reference/status_history/rev44_bugfix_summary.md` | Membership-Notice, KB-`.md`-Upload, AI-Config-Labels |
| Aktueller Code/`PLAN.md`/`DOCUMENTATION.md` | **Archiv-Migration** (FilmReihe, is_classic, Seeds 04–07), **LDAP/phpLDAPadmin-Fix** |

→ **Maßnahme (Phase 3):** Archiv-/LDAP-Arbeit auf **Rev. 45** umnummerieren (oder Summary umbenennen),
damit Historie eindeutig bleibt. Bis zur Entscheidung: Master-Plan läuft als **Rev. 45**.

---

## 5. Vorschlag Doc-Struktur-Reorganisation

**Prinzip:** `docs/README.md` = einzige Einstiegs-/Indexseite; keine verwaisten Doc-Bäume.

1. **Broken Links fixen** (G-08): In `docs/README.md` und `AGENT.md` alle `docs/<Datei>.md`
   auf `docs/architecture/guidelines/<Datei>.md` korrigieren **oder** schlanke Redirect-Stubs
   (`docs/GUIDELINES.md` → verweist auf `guidelines/GUIDELINES.md`) anlegen.
2. **Index vervollständigen** (G-05/U-06): `00_future_project/Vorbereitung_Phase/` (8 Dateien) +
   `MASTER_PROJECT_PLAN.md` im `docs/README.md` verlinken.
3. **API-Doku aktualisieren** (G-01/G-02/G-07): `05_api_documentation.md` auf **21 Endpunkte**,
   Container-Root-URL, und klare Trennung „implementiert v1“ vs. „Ziel v2 (OpenAPI)“.
4. **Datenmodell aktualisieren** (G-04/U-02/U-03): **34 Tabellen** (inkl. `FilmReihe`), neue
   `Film`-/`gaestebuch`-Spalten, FK/Indexe aus `03_archive_migration.sql`.
5. **Status/Historie aktualisieren** (G-03/G-06): `current_state.md` + `docs/README.md` auf
   Rev. 45, echte Kennzahlen (49 Routen, 48 pages, 30 includes, 23 CLI, 34 Tabellen).
6. **Neue Fachdoku**: (a) `02_architecture/09_archive_feature.md` (Archiv + Reihen + Filter + API),
   (b) `03_guides/LDAP_AUTH.md` (Login per uid, ACLs, phpLDAPadmin, Nextcloud-Filter) — basierend auf
   `LDAP_AUTH_FIX.md`.
7. **Legacy/Archive**: `docs/archive/legacy/` bleibt read-only; `00_future_project/archive/` bleibt historisch.
8. **Revisions-Historie**: `rev44_bugfix_summary.md` klar als „Rev. 44a (Bugfixes)“ markieren;
   Archiv/LDAP als „Rev. 45“ dokumentieren.

**Zielstruktur (Auszug):**
```
docs/
├── README.md                         (Single Index, Rev. 45)
├── 00_future_project/
│   ├── README.md
│   ├── Vorbereitung_Phase/           (Phase 1–8, NEU)
│   └── archive/                      (historisch)
├── project/requirements/
├── archive/architecture_v2/
│   ├── 02_data_model.md              (34 Tabellen)
│   ├── 05_api_documentation.md       (21 Endpunkte)
│   └── 09_archive_feature.md         (NEU)
├── 03_guides/
│   └── LDAP_AUTH.md                  (NEU)
├── reference/status_history/            (Rev. 45 Zahlen)
├── 05_openapi/                       (v1 implementiert vs. v2 Ziel)
└── guidelines/                       (kanonische Guidelines; Root-Stubs optional)
```

---

## 6. Konkrete Action-Items (→ atomar in `08_STEP_BY_STEP_EXECUTION_TASKS.md`)

- [ ] **D-01** Broken-Link-Fix in `docs/README.md` + `AGENT.md` (guidelines-Pfade).
- [ ] **D-02** `docs/README.md`: neue Ordner/Dateien + Rev. 45 indexieren.
- [ ] **D-03** `05_api_documentation.md`: 21 Endpunkte + Container-URL + v1/v2-Trennung.
- [ ] **D-04** `02_data_model.md`: 34 Tabellen + Archiv-Spalten/FKs.
- [ ] **D-05** `current_state.md` + README-Kennzahlen aktualisieren.
- [ ] **D-06** Neue Doku `09_archive_feature.md`.
- [ ] **D-07** Neue Doku `03_guides/LDAP_AUTH.md`.
- [ ] **D-08** Rev.-44/45-Historie entwirren (`rev44_bugfix_summary` vs. Archiv).
- [ ] **D-09** `LDAP_AUTH_FIX.md` + `MASTER_PROJECT_PLAN.md` im Index verlinken.
- [ ] **D-10** Test-Matrix für Archiv/LDAP ergänzen (`tests/` + Doku).

---

## 7. Ergebnis Phase 2 (Kurzfazit)
- **Substanz vorhanden**, aber **Kennzahlen/Pfade veraltet** und **Broken Links** im zentralen Index.
- **Rev. 44 doppelt belegt** → muss aufgelöst werden.
- **Archiv-/LDAP-Neuerungen (Rev. 44/45)** sind im Code fertig, aber **nicht in der Doku verankert**.
- Phase 1+2 liefern damit eine belastbare Basis für Phase 3 (Bugs/Removals) — **Gate G1 erreicht**.

---

## 8. Gap-Kategorie: Frontend/Backend-Contract (neu)

| ID | Lücke | Code-Beleg | Maßnahme |
|---|---|---|---|
| G-FE-01 | Kein Contract-Dokument für die View↔Logik-Grenze | `pages/*` + `includes/*` | JSON-Contract (`{ok,data,error}`) dokumentieren |
| G-FE-02 | UI-/Logik-Tests nicht getrennt | monolithische `pages/*` | Backend-Unit ohne UI; FE gegen Mock-API (`blueprints/testing/test-pyramid.md`) |
| G-FE-03 | RBAC-Sichtbarkeit (FE-Hide) vs. Enforcement (BE) undokumentiert | `seiten_recht_map`, RBAC-Matrix | Boundary in `05` festhalten |
| G-FE-04 | State-Wahrheit (Preis/Belegung) nicht als Contract fixiert | `seats.php`, `reservation_ticket.php` | serverseitige Neuberechnung im Contract festhalten |

## 9. Gap-Kategorie: FinOps / Kosten (neu)

| ID | Lücke | Maßnahme |
|---|---|---|
| G-COST-01 | Kein Kosten-Ledger/Template | `finops/cost-tracking-template.md` einführen |
| G-COST-02 | Kein Modell-Routing/Budget-Ceiling für KI | `finops/model-routing-table.md` + Ceiling |
| G-COST-03 | Keine Retention/Prune-Strategie für Log-/Historientabellen | `finops/infrastructure-cost-control.md` |
| G-COST-04 | Keine Caching-Strategie (Prompt/RAG/Health) | `finops/llm-token-optimization.md` §2.2/2.6 |

**Doku-Standard (Template):** `docs/README.md` = einziger Index; ein Thema = eine Datei; Kennzahlen
datieren (`measured YYYY-MM-DD`); keine verwaisten Doc-Bäume (vgl. `TEMPLATE_INDEX.md` §1–3).

## 10. Budget- & Modell-Routing (FinOps, Cap $20,00)

> Gap: Budget-Obergrenze und Modell-Routing sind bisher **nicht** dokumentiert (siehe §9 G-COST). Verbindliche Vorgabe (Telemetrie 15.11.–15.12.2026, 99,6 % Prompt-Tokens):

| Modell | Rolle | ~$/1M eff. | Einsatz |
|---|---|---|---|
| DeepSeek V4.1 Flash 1017 | Act/Code | 0,0063 | Codegen, Boilerplate, iterative Edits |
| DeepSeek V4 Pro 0423 | Plan/Audit | 0,2187 | Planung, Architektur, Reverse Engineering |
| Qwen4 35B A3B | Bulk-Fallback | 0,0071 | Massenedits |
| Qwen3.6 Plus | Eskalation* | 0,2620 | nur nach Freigabe |
| Qwen4 Max | Eskalation* | 1,4162 | nur nach Freigabe |
| Frontier (z. B. Claude Opus 5.5) | meiden | >0,45 | war 41,99 % Alt-Spend |

**Regeln:** Cap **$20,00** · Prompt-Caching an (Input −50…−90 %, Präfixe stabil) · Kontext prunen + frischer Thread je Aufgabenwechsel · **kein Auto-Switch** auf Qwen3.6 Plus/Qwen4 Max (stoppen + Nutzer fragen) · Budget-Check bei 50/80/100 %.
*Eskalation nur nach ausdrücklicher Freigabe. Ref: `finops/llm-token-optimization.md`, `finops/model-routing-table.md`.*

---
*Template-Alignment: `TEMPLATE_INDEX.md`, `workflows/01-discovery-specification.md`, `finops/*`.*

