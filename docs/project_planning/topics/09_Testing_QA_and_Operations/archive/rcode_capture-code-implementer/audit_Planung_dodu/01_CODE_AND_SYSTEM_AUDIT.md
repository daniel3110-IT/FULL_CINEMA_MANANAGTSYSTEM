# 01 — CODE & SYSTEM AUDIT (Phase 1)

**Ziel:** Vollständige, belegbare Inventur des Ist-Systems (Frontend, Backend, DB, API, Auth, CLI, Tests).
**Methode:** Repo-Scan (541 Pfade), `enum`/`grep`-Inventur, gezielte Datei-Reads.
**Status:** [~] In Progress — Grundinventur abgeschlossen, Tiefenprüfung je Datei folgt.

> **Template-Alignment:** Orientiert am Projektmanagement-Template `_project_projekt_manahmet tempalet`
> (`AGENTS.md` / `TEMPLATE_INDEX.md` / `tiers/scaling_matrix.md` / `workflows/` / `finops/` / `blueprints/architecture/`).
> **Projekt-Tier: Tier 3 (Multi-Service)** — RBAC-Matrix, 34 Tabellen, ≥5 Integrationen, LLM/RAG, mehrere Services.
> **Schwerpunkt:** Ist-Inventur **getrennt nach Frontend (UI) vs. Backend (Logik)** + Cost-Baseline (FinOps).

---

## 1. Architektur-Überblick

| Schicht | Pfad | Rolle |
|---|---|---|
| Front-Controller | `kino/index.php` | Enum-Routing (`Seite`), Layout, Auth-Guards, Admin-Shell |
| Seiten (C+V) | `kino/pages/` (48 Dateien) | Controller + View, je eine Route |
| Logik | `kino/includes/` (30 Dateien) | Auth/RBAC, DB-Helper, KI, LDAP, Payments, PDF, Mail, RSS … |
| DB-Access | `kino/db.php` | `pdo()` (nativ), `db()` (mysqli-Shim, Legacy), `konfiguration()` |
| Konfiguration | `kino/config.php` | `.env`-Loader + Config-Array (keine Secrets im Code) |
| REST-API | `kino/api/index.php` | eigener Router, `X-API-Token`, Rate-Limit 300/min |
| KI-API | `kino/api/ai.php` | separater KI-Endpunkt |
| CLI | `kino/cli/` (23) | Seed/Backup/Export/IAM/Mail-Queue/Webhook |
| Schema/Seeds | `kino/sql/` (11) | `cinehausdb.sql` (33 Tabellen) + Archiv-Migration/Seeds |
| Assets | `kino/assets/` | CSS (`ch-*` Designsystem), JS, Fonts, Poster, Icons, Hall-Pläne |
| Tools | `tools/` | Control Center GUI, Docker-Proxy, Stack-Model/Executor, `code_audit.py` |
| Docker Dev | `docker/dev/` | 8 Services + Profile, `.env`, `bin/*.sh` (preflight, ldap-*, nc-*, db-*) |
| Tests | `tests/` | smoke, api_smoke, e2e_rev16/23/32, e2e_rbac, e2e_core_only, e2e_admin_shell |
| Simulatoren | `simulations/` | PayPal, Stripe, Credit-Card, Mail (Python-HTTP) |

**Stack:** PHP 8.5, MariaDB 11.4, Apache `mod_php`; **kein Framework, kein Composer, kein Build-Step, kein CDN.**

---

## 2. Routen-Inventur (`kino/index.php`, `enum Seite`, 49 Routen)

### 2.1 Öffentlich / Kunde (24)

| Route (`?seite=`) | Enum | Zweck | Guard |
|---|---|---|---|
| `home` | Home | Startseite | – |
| `program` | Kinoprogramm | Filmprogramm + Slots | – |
| `archive` | Archiv | Filmarchiv + Filter (Rev. 44) | – |
| `seating_chart` | Saalplan | Saal-/Sitzplanübersicht | – |
| `reservation` | Reservierung | Reservierungs-Einstieg | – |
| `screening` | Auffuehrung | Vorstellungen eines Films | – |
| `seats` | Sitze | Sitzwahl/Buchung | – |
| `reservation_ticket` | ReservTicket | Ticket/Checkout | – |
| `write_review` | RezensionSchreiben | Rezension schreiben | – |
| `reviews` | RezensionLesen | Rezensionen (Gästebuch) | – |
| `imprint` | Impressum | Impressum | – |
| `privacy` | Datenschutz | Datenschutz/Consent | – |
| `register` | Registrieren | Registrierung | – |
| `login` | Login | Login (LDAP-first + lokal) | – |
| `logout` | Logout | Logout (POST/CSRF) | Session |
| `account` | Konto | Mein Konto | Login |
| `specials` | Specials | Specials | – |
| `deals` | Deals | Deals | – |
| `vouchers` | Gutscheine | Gutscheine | – |
| `snacks` | Snacks | Snacks & Getränke | – |
| `combo` | Kombi | Kombi-Builder | – |
| `film` | Film | Filmdetails | – |
| `accessibility` | Barrierefreiheit | Barrierefreiheit | – |
| `news` | News | News (RSS + CMS) | – |

### 2.2 Admin / Verwaltung (22)

| Route | Enum | Zweck | Guard |
|---|---|---|---|
| `admin_panel` | AdminPanel | Verwaltungs-Dashboard | `mgmt` (Shell) |
| `management` | Management | Mitarbeiter-Interface | `mitarbeiter`+`mgmt` |
| `admin_films` | AdminFilme | Filme-CRUD + Archiv | `mgmt` / `films.manage` |
| `admin_schedule` | AdminKinoplan | Kinoplan/Vorstellungen | `mgmt` / `screenings.manage` |
| `admin_reservations` | AdminReservierungen | Reservierungen | `mgmt` / `bookings.view` |
| `admin_users` | AdminBenutzer | Benutzerverwaltung | `mgmt` / `employees.view` |
| `admin_employees` | AdminMitarbeiter | Mitarbeiter/Rollen | `mgmt` |
| `admin_guestbook` | AdminGaestebuch | Gästebuch-Moderation | `mgmt` / `employees.view` |
| `admin_snacks` | AdminSnacks | Snacks-CRUD | `mgmt` / `snacks.manage` |
| `admin_specials` | AdminSpecials | Specials/Deals | `mgmt` / `specials.manage` |
| `admin_vouchers` | AdminGutscheine | Gutscheine | `mgmt` / `vouchers.redeem` |
| `admin_receipts` | AdminBelege | Belege/PDF-Vorschau | `mgmt` / `receipts.preview` |
| `admin_news` | AdminNews | News-CMS | `mgmt` / `news.manage` |
| `admin_statistics` | AdminStatistiken | Statistik-Dashboard | `mgmt` / `stats.view` |
| `admin_timeline` | AdminZeitplan | Vorführungs-Zeitplan | `mgmt` / `planner.gantt` |
| `admin_system` | AdminSystem | System-Einstellungen | `mgmt` |
| `admin_ai` | AdminKi | KI-Einstellungen | `mgmt` |
| `admin_knowledge` | AdminWissen | Wissensbasis/RAG | `mgmt` |
| `admin_api` | AdminApi | API/Webhooks | `mgmt` |
| `admin_api_view` | AdminApiView | Live-API-Ansicht | `mgmt` |
| `admin_nextcloud` | AdminNextcloud | Nextcloud-Konfig | `mgmt` |
| `admin_containers` | AdminContainers | Container-Status (read-only) | `mgmt` |

### 2.3 Technische Endpunkte (3, kein Layout)

| Route | Zweck |
|---|---|
| `chat_status` | KI-Chat-Status (JSON) |
| `chat_send` | KI-Chat-Nachricht (JSON) |
| `chat_kontakt` | Mensch-Übergabe/Kontaktanfrage (JSON) |

**Legacy-Aliase** (`$altRouten`): deutsche Alt-Routen (`kinoprogramm`, `saalplan`, `reservierung`, `archiv`, `gutscheine`, `admin_filme`, …) bleiben funktionsfähig.

---

## 3. REST-API v1 (`kino/api/index.php`, 21 Endpunkte)

Auth: Header `X-API-Token` / `?token=`; Rate-Limit 300/min/IP (`ApiZugriff`). GET-only.

| Endpunkt | Liefert | Datenquelle |
|---|---|---|
| `health` | Status/Version/Zeit | – |
| `filme` | aktive Filme | `Film` |
| `film&id=` | Filmdetail + Poster | `Film`, `poster_pfad()` |
| `archiv` / `archive` | Archivfilme + Filter (Rev. 44) | `Film`, `FilmReihe` |
| `saele` | Säle + Kapazität/Pärchensitze | `Saal`, `Platz` |
| `specials` | aktive Specials/Deals | `Special` |
| `vouchers` | Gutschein-Status (ohne Codes) | `Gutschein` |
| `vorstellungen` | Vorstellungen (von/bis) | `Auffuehrung`, `Film`, `Saal` |
| `reservierungen` | Buchungen (Zeitraum) | `Reservierung`, `Auffuehrung`, `Film` |
| `umsatz` | Tagesumsatz/Stornos | `Reservierung` |
| `lager` | Snacks/Lager | `Snack` |
| `zahlungen` | Zahlungen (Zeitraum) | `Zahlung`, `Reservierung` |
| `rechnungen` | Rechnungen (Zeitraum) | `Rechnung`, `Reservierung` |
| `mitglieder` | Mitgliedschaften (Statusfilter) | `MitgliedAbo`, `Benutzer` |
| `security` | Security-Settings | `Konfiguration` |
| `icons` | Icon-Liste | Assets |
| `benutzer` | Personen-Daten (DSGVO-relevant) | `Benutzer` |
| `ldap_gruppen` | LDAP-Gruppen | `LdapClient` |
| `ldap_benutzer` | LDAP-Personen | `LdapClient` |
| `nc_dateien` | Nextcloud-Dateien | `NextcloudClient` |
| `nc_kalender` | Nextcloud-Kalender | `NextcloudClient` |

Separat: `kino/api/ai.php` (KI-Endpunkt). OpenAPI: `kino/api/openapi.yaml`, `docs/reference/openapi/cinehaus-api-v2.yaml`.

---

## 4. Datenbank-Inventur (`kino/sql/cinehausdb.sql`, 33 Tabellen)

| Tabelle | Zweck | Schlüsselbeziehungen |
|---|---|---|
| `Film` | Filmkatalog (+Rev.44: `is_classic`,`series_id`,`series_order`,`Erscheinungsjahr`,`Regisseur`) | → `FilmReihe` (FK) |
| `Saal` | 9 Säle (Typ/Formate) | – |
| `Sitzklasse` | Sitzkategorien/Preise | – |
| `Special` | Specials/Deals/Events | → `Film` (optional) |
| `Benutzer` | Konten (kunde/mitarbeiter/mgmt) + Mitgliedschaft/LDAP-Felder | – |
| `LoginVersuch` | Rate-Limit-Historie | – |
| `AenderungsLog` | Audit-Log | → `Benutzer` |
| `Konfiguration` | zentrale Settings (Key/Value) | – |
| `KiLog` | KI-Token/Fehler-Log | – |
| `ChatNachricht` | Chat-Verlauf | → `Benutzer` (opt.) |
| `gaestebuch` | Rezensionen (+Rev.44: `ID_Film`,`ID_Benutzer`,`Bewertung`,`Erstellt`) | → `Film`,`Benutzer` |
| `Auffuehrung` | Vorstellungen | → `Saal`,`Film`,`Special` |
| `Platz` | Sitzplatzlayout | → `Saal`,`Sitzklasse` |
| `Reservierung` | Buchungen | → `Auffuehrung`,`Gutschein` |
| `Gutschein` | Gutscheine | → `Benutzer`/`Reservierung` |
| `Snack` | Snack-/Bar-Katalog | – |
| `Res_position` | Snack-Positionen je Buchung | → `Reservierung`,`Snack` |
| `Res_beinh_Platz` | Sitzbelegung | → `Reservierung`,`Auffuehrung` |
| `WikiArtikel` | Wissensbasis (RAG) | – |
| `KiChunk` | Embeddings/Chunks | → `WikiArtikel` |
| `Webhook` / `WebhookLog` | ausgehende Webhooks | → `Reservierung` |
| `ApiZugriff` | API-Log/Rate-Limit | – |
| `KontaktAnfrage` | Chat-Handover | – |
| `News` | News/CMS (DE/EN, Gültigkeit) | – |
| `Zahlung` | Zahlungen (`bestätigt`/`erstattet`/…) | → `Reservierung` |
| `MailOutbox` | Mail-Queue | – |
| `Rechnung` | Rechnungen/Belege | → `Reservierung` |
| `MitgliedAbo` | Mitgliedschafts-Historie | → `Benutzer` |
| `Mitarbeiter` | Personalverzeichnis | → `Benutzer` |
| `PersonalRolle` | Rollenkatalog (= LDAP-cn = NC-Gruppe) | – |
| `RolleRecht` | Rechte je Rolle | → `PersonalRolle` |
| `MitarbeiterRolle` | n:m Benutzer↔Rolle | → `Benutzer`,`PersonalRolle` |
| `FilmReihe` | Filmreihen/Franchises (Rev.44) | ← `Film.series_id` |

**Import-Reihenfolge:** `00_setup…` → `cinehausdb.sql` → `03_archive_migration` → `04–07_archive_seed_*` (Rev. 44). App-User `cinehaus_app` ist **DML-only** (Schema nur als root).

---

## 5. Logik-Inventur (`kino/includes/`, ~150 Funktionen in 30 Dateien)

| Datei | ~# | Öffentliche Kernfunktionen (Auszug) |
|---|---|---|
| `auth.php` | 19 | `session_start_secure`, `passwort_hashen`, `benutzer`, `hat_rolle`, `ist_personal`, `seiten_recht_map`, `rechte_laden`, `hat_recht`, `benutzer_rollen`, `requireRecht`, `requireRolle`, `login_versuch_registrieren`, `login_gesperrt`, `audit`, `umleitung`, `benutzer_eingeloggt` |
| `auth_ldap.php` | 4 | `ldap_authentifizieren`, `ldap_rollen_ids`, `ldap_benutzer_provisionieren`, `ldap_anmeldung` |
| `ldap_client.php` (Klasse) | 20 | `isConfigured`, `verbindung`, `benutzer`, `gruppen`, `findePerson`, `loginVarianten`, `pruefeBenutzerBind`, `gruppenVon`, `kontoAnlegen`, `kontoAktualisieren`, `passwortSetzen`, `zuGruppe`, `gruppenMitglieder`, `ausGruppe`, `ssha_hash` |
| `nextcloud_client.php` (Klasse) | 10 | `ocs`, `davListe`, `davPutDatei`, `caldavPut`, `kalenderListe`, `health` |
| `members.php` | 10 | `mitglied_status`, `mitglied_rabatt`, `mitglied_beitreten`, `mitglied_kuendigen`, `mitglied_angebote_liste`, `mitglied_vorteile_liste` |
| `voucher.php` | 7 | `gutschein_finden`, `gutschein_ist_einloesbar`, `gutschein_rabatt`, `gutschein_kaufen`, `gutschein_einloesen` |
| `snacks.php` | 4 | `snacks_aktive_gruppieren`, `snack_bestellung_pruefen`, `snack_groessen_text` |
| `specials.php` | 1 | `specials_aktive_mit_anzahl` |
| `payments.php` | 8 | `zahlung_zeile_anlegen`, `zahlung_live_paypal`, `zahlung_live_stripe`, `zahlung_ausfuehren` |
| `numbers.php` | 5 | `kunden_nummer_fuer`, `buchungs_nummer_erzeugen`, `rechnungs_nummer_erzeugen`, `umsatzsteuer_aufteilen` |
| `poster.php` | 7 | `film_slug`, `poster_pfad`, `poster_archivieren`, `poster_wiederherstellen`, `poster_loeschen`, `platzhalter_svg` |
| `receipt.php` / `pdf.php` | 7+8 | `pdf_buchungsbestaetigung`, `pdf_rechnung`, `beleg_nach_buchung`; `PdfWriter` (text/linie/rechteck/bauen) |
| `mail.php` | 11 | `mail_versenden`, `mail_in_outbox`, `mail_outbox_leeren`, `mail_via_smtp`, `mail_via_simulation` |
| `webhooks.php` | 4 | `webhook_signieren`, `webhook_senden`, `webhook_log` |
| `rss.php` | 4 | `rss_quellen_liste`, `rss_news_holen`, `rss_feed_meldungen` |
| `i18n.php` | 6 | `i18n_sprache`, `__t`, `i18n_relativ`, `i18n_sprachlink`, `i18n_flagge` |
| `integrations.php` | 4 | `integration_flags`, `integration_enabled`, `integration_guard`, `integration_source` |
| `secrets.php` | 4 | `secret_verschluesseln`, `secret_entschluesseln`, `secret_maskieren` |
| `security.php` | 2 | `sec_heads_anwenden`, `sec_status` |
| `docker_client.php` | 6 | `status`, `containers`, `logs`, `connections` (read-only Proxy) |
| `season.php` | 2 | `saison_svg`, `saison_badge` |
| `archive_filters.php` | 4 | `archiv_filter`, `archiv_filme`, `archiv_reihen`, `archiv_genre_liste` |
| `ai.php` | 11 | `ki_aktiv`, `ki_headers`, `ki_post`, `ki_log`, `ki_chat`, `ki_embedding`, `ki_verbindung_testen`, `ki_config` |
| `llm_bridge.php` (Klasse) | 8 | Provider-Kette `buildChain`, `resolve`, `health`, `chat`, `post` |
| `image_bridge.php` (Klasse) | 9 | `generate` (A1111, OpenAI-Images, Pollinations, SVG) |
| `rag.php` | 7 | `rag_chunken`, `rag_artikel_indexieren`, `rag_suche`, `rag_kontext_mit_quellen` |
| `admin_panel_shell.php` / `admin_nav.php` | 1+ | Admin-Shell + Navigation |
| `header.php` / `footer.php` / `docker_status_widget.php` | – | Layout/Views |

**DB-Helper (`kino/db.php`):** `pdo()`, `db()` (Legacy-Shim), `e()`, `csrf_token()`, `csrf_verify()`, `seite()`, `konfiguration()`, `saal_farbe()`, `saal_farbchip()`, `icon()`.

---

## 6. CLI (`kino/cli/`, 23 Skripte)

| Kategorie | Skripte |
|---|---|
| **Seed** | `seed_all`, `seed_test_data`, `seed_personal`, `seed_bulk`, `seed_demo_data`, `seed_news`, `seed_films`, `seed_knowledge`, `seed_synthetic`, `seed_sim_test_data`, `seed_mgmt` |
| **Ops/Export** | `backup`, `csv_export`, `gdpr_delete`, `passwort_zuruecksetzen`, `config_check`, `optimize_images` |
| **Integration** | `iam_sync`, `ldap_probe`, `mail_queue`, `webhook_cron`, `import_knowledge`, `knowledge_pages_sync` |

## 7. Tests (`tests/`, 15)

`smoke.sh` (Asset-Routen) · `api_smoke.php` · `e2e_rev16.sh` · `e2e_rev23.sh` · `e2e_rev32.sh` · `e2e_rbac.sh` (`rbac_matrix.csv`) · `e2e_core_only.sh` · `e2e_admin_shell.sh` · `db_probe.py` · `db_diag.py` · `seed_testaccounts.py` · `seed_simulatedata.py` · `test_sql_seeds.py` · `test_stack_model.py` · `test_stack_executor.py`.

## 8. Tools & Simulations
- **Tools:** `cinehaus_control_gui.py` (Control Center), `docker_proxy.py` (read-only), `stack_model.py`/`stack_executor.py` (+`stack_registry.json`), `code_audit.py`, `seed_infra.sh`, `install_lamp_ubuntu.sh`, `cinehaus_dashboard.html`.
- **Simulatoren:** `simulations/{paypal,stripe,credit_card,mail}/server.py` + `simctl.sh` (Ports 8181–8184).

---

## 9. Nutzer-Journeys (4 Perspektiven)

### 9.1 Gast (nicht eingeloggt)
`home` → `program`/`archive` → `film` → `screening` → `seats` → `reservation_ticket` (Checkout optional als Gast) → Zahlung (Simulation/Live/Offline) → Mail/Beleg. Zusätzlich: `specials`, `deals`, `vouchers`, `snacks`, `combo`, `reviews`, `news`, `seating_chart`, `accessibility`, `imprint`, `privacy`, `register`, `login`.

### 9.2 Kunde (`kunde`)
`login` (LDAP-first → lokaler Fallback) → `account` (Profil, Buchungen, Mitgliedschaft, Gutscheine, Geräte/Sitzungen) → Mitglieder-Vorteile/Rabatt im Checkout → Storno/Rechnung. Rezensionen via `write_review`.

### 9.3 Mitarbeiter (`mitarbeiter`)
`management` (Mitarbeiter-Interface) + RBAC-berechtigte Admin-Seiten: `admin_reservations` (`bookings.view`), `admin_snacks` (`snacks.manage`), `admin_vouchers` (`vouchers.redeem`), `admin_receipts` (`receipts.preview`), `admin_news` (`news.manage`), `admin_statistics` (`stats.view`), `admin_timeline` (`planner.gantt`), `admin_films` (`films.manage`), `admin_schedule` (`screenings.manage`). POS/Kasse über `management`.

### 9.4 Admin (`mgmt`)
`admin_panel` (Dashboard) → alle 22 Admin-Module (Filme, Kinoplan, Reservierungen, Benutzer, Mitarbeiter/Rollen, Gästebuch, Snacks, Specials, Gutscheine, Belege, News, Statistik, Zeitplan, System, KI, Wissen, API/Webhooks, API-View, Nextcloud, Container-Status). KI-Chat (chat_endpoint) + RAG-Wissen.

---

## 10. Integrationspunkte

| Integration | Einstieg | Schalter | Fallback |
|---|---|---|---|
| **LDAP** | `ldap_client.php`, `auth_ldap.php`, `pages/login.php` | `integration_enabled('ldap')` | lokaler Passwort-Pfad |
| **Nextcloud** | `nextcloud_client.php`, `pages/admin_nextcloud.php`, API `nc_*` | `integration_enabled('nextcloud')` | deaktiviert |
| **Mailcow/SMTP/Mail-Sim** | `mail.php`, `pages/admin_system.php`, `cli/mail_queue.php` | `mail_modus` (php/smtp/simulation/queue) | MailOutbox |
| **Zahlungen** | `payments.php`, Simulatoren | `zahlung_modus` (simulation/live/offline) | offline |
| **LLM / Embeddings** | `ai.php`, `llm_bridge.php`, `rag.php`, `api/ai.php`, `pages/admin_ai.php` | `ki_aktiv`, Provider-Kette | – |
| **Bildgenerierung** | `image_bridge.php`, `tools/generate_ai_images.php` | `comfyui_provider` | SVG/Pollinations |
| **Docker-Proxy** | `docker_client.php`, `pages/admin_containers.php` | `DOCKER_PROXY_URL/TOKEN` | read-only |
| **Webhooks** | `webhooks.php`, `dev_and_test/tes_seed/webhook_cron.php` | `KINO_WEBHOOK_SECRET` | – |
| **RSS** | `rss.php`, `pages/news.php` | `rss_quellen` (Konfiguration) | – |

---

## 11. Erstes Risiko-Register (Detail in Phase 3)

| ID | Risiko | Schwere | Phase |
|---|---|---|---|
| R-01 | 22 Admin-Routen, aber dünne Mitarbeiter-IA; RBAC je Seite teils unvollständig | hoch | 3/5 |
| R-02 | `db.php` mysqli-Shim + natives PDO gemischt (Tech-Debt) | mittel | 3 |
| R-03 | Doku-Streuung (`flach/`, `guidelines/`, `02_architecture/`, `legacy/`) mit Überlappungen | hoch | 2 |
| R-04 | KI verteilt über 5 Module; Provider-/Modell-Konfig nicht einheitlich in UI | hoch | 6 |
| R-05 | `test_credentials.md` (fiktiv) vs. echte `.env` — Leck-Risiko bei Doku-Export | mittel | 2/3 |
| R-06 | Rev.-44-Migration (Archiv) + LDAP-ACL müssen nach `ldap-reset`/DB-Reset erneut laufen | mittel | 3/7 |
| R-07 | Tests manuell/Docker-abhängig, keine CI | hoch | 7/8 |
| R-08 | Archiv-Feature (Rev. 44) noch nicht in Doku-/Test-Matrix verankert | mittel | 2/7 |
| R-09 | i18n teils DE-only (Admin-Seiten) | mittel | 4 |
| R-10 | Login-/Auth-Erlebnis inkonsistent (LDAP-Aliase, Break-glass, phpLDAPadmin) | hoch | 4/5 |

---

## 12. Offene Tiefenprüfungen (Phase-1-Rest)
- [ ] Jede der 48 `pages/*.php` gegen Route/Guard/RBAC mappen (Datei-Ebene).
- [ ] Alle `Konfiguration`-Keys inventarisieren (Settings-Oberfläche vs. Code).
- [ ] Alle `api/openapi.yaml`- vs. `docs/reference/openapi/`-Abweichungen prüfen.
- [ ] PHPCS/Ruff/`code_audit.py` laufen lassen und Findings einsammeln.
- [ ] DB-FK-/Index-Vollständigkeit (34 Tabellen inkl. `FilmReihe`) bestätigen.

---

## 13. Frontend-/Backend-Schichtung (Ist → Soll)

> Ziel: UI/Design (Frontend) strikt von Business-Logik (Backend) trennen — **ohne** Funktionsverlust.
> Referenz: `blueprints/architecture/contract-first-design.md`, `workflows/02-architecture-incremental.md`.

| Schicht | Ist (heute) | Soll (Ziel) | Coupling-Risiko |
|---|---|---|---|
| View/Template | `pages/*.php` (Controller **und** View in einer Datei) | `pages/*` = **View + dünner Controller**, delegiert an `includes/*` | hoch |
| Business-Logik | `includes/*` (mischt teils HTML-Ausgabe in Helpern) | `includes/*` = **reine Logik, kein HTML/Echo** | mittel |
| Schnittstelle | direkte PHP-Funktionsaufrufe aus der View | **JSON/HTTP-Contract** (`api/index.php`, `api/ai.php`) + `{ok,data,error}` | Ziel |
| State/Wahrheit | serverseitig berechnet (Preise/Rechte/Belegung) | unverändert serverseitig (Contract hält es fest) | – |

**Findings (Ist):**
- **F-FE-01:** `pages/*` enthält Controller-Logik **und** HTML → UI- und Logik-Tests nicht trennbar.
- **F-FE-02:** einzelne `includes/*`-Helfer geben HTML aus (Badges/Widgets) → Logik an View gekoppelt.
- **F-FE-03:** keine zentrale Contract-Definition der View↔Logik-Grenze (nur die REST-API existiert).
- **F-FE-04:** FE-Sichtbarkeit (Rollen/CTA) ist teils im Backend verzweigt statt *Server-Enforcement* + *FE-Hide*.

**Ziel-Contract (Auszug):** Die View konsumiert ausschließlich JSON/`{ok,data,error}`; jeder Wert
(Preis, Recht, Belegung) wird serverseitig neu berechnet. UI-Tests laufen gegen **gemockte**
API-Fixtures, Backend-Tests **ohne** UI. → Aufgaben in `08` (`F-FE-*`).

## 14. Cost-Baseline (FinOps)

> Referenz: `finops/llm-token-optimization.md`, `finops/infrastructure-cost-control.md`, `finops/cost-tracking-template.md`.

| Kostenhebel | Ist-Stand | Sofortmaßnahme |
|---|---|---|
| LLM/API (Chat/RAG) | `KiLog` protokolliert Tokens/Dauer/Fehler; kein Rate-Limit, kein Budget-Ceiling | Cost-Ledger (`finops/cost-tracking-template.md`) + Ceiling je Feature |
| Modell-Routing | ein Provider/Modell, kein Routing | 85/12/3-Routing (`finops/model-routing-table.md`) |
| Context/Caching | Embedding/RAG ggf. ohne TTL-Cache; Health-Probe je Page | Prompt-Prefix-Cache + RAG-TTL; Health-Status cachen |
| Infra | teils Container ohne Limits; Log-/Historientabellen wachsen | CPU/RAM-Limits + Retention/Prune (`finops/infrastructure-cost-control.md`) |

**Finding F-COST-01:** Kein dokumentiertes Kosten-Ledger und keine Obergrenzen → als `C-*`-Aufgaben in `08` verankert.

## 15. Budget- & Modell-Routing (FinOps, Cap $20,00)

> Grundlage: OpenRouter-Telemetrie 15.11.–15.12.2026 (5.571 Requests, 1,51 Mrd. Tokens, $66,90; **99,6 % davon Prompt-Kontext**). → **Kontextgröße** ist der Hauptkostenhebel, nicht Modellwahl allein.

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
*Template-Alignment: `AGENTS.md` (Vertical-Slice/DoD), `TEMPLATE_INDEX.md`, `tiers/scaling_matrix.md` (T3), `workflows/02-architecture-incremental.md`, `finops/`.*



