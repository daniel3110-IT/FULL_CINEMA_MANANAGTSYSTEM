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