# 00 — DELTA-MASTER-BERICHT & OFFENE PUNKTE · KI_CINEHAUS

> **Erstellt:** 17.12.2026 · **Rolle:** Senior Software Architect / Lead Developer
> **Methodik:** Ist-Analyse des realen Codes (898 Dateien) abgeglichen gegen alle vorliegenden Review- und Planungsdokumente.
> **Quellen:** `AGENT.md`, `docs/reference/status_history/current_state.md`, `docs/archive/architecture_v2/improvement_architecture_security.md`, `MASTER_PROJECT_PLAN.md`, `PROJEKT_ROADMAP.md`, `docs/reference/status_history/rev43_verification_checklist.md`, `PLAN.md`, `DOCUMENTATION.md`, `docs/00_future_project/*`
> **Regel dieses Berichts:** Keine Beschönigung. Dummy / Mock / halbfertig = **nicht umgesetzt**. Jeder Punkt nennt Dateipfad und (falls bekannt) Zeilennummer.

---

## Inhaltsverzeichnis

1. [Executive Summary — Wie weit ist das Projekt *wirklich*?](#1-executive-summary--wie-weit-ist-das-projekt-wirklich)
2. [Quick-Reference — Alle offenen Punkte auf einen Blick](#2-quick-reference--alle-offenen-punkte-auf-einen-blick)
3. [Abhängigkeiten & Blockaden](#3-abhängigkeiten--blockaden)
4. [Quick Wins](#4-quick-wins)
5. [Statistik der offenen Punkte](#5-statistik-der-offenen-punkte)
6. [Die größten Diskrepanzen zwischen Wunsch/Planung und echtem Code-Stand](#6-die-größten-diskrepanzen-zwischen-wunschplanung-und-echtem-code-stand)
7. [Konkrete Roadmap / Empfohlene Umsetzungsreihenfolge](#7-konkrete-roadmap--empfohlene-umsetzungsreihenfolge)
8. [Kurzfazit](#8-kurzfazit)
9. [Anhang A — OFFEN: KRITISCH (5 Punkte)](#9-anhang-a--offen-kritisch-5-punkte)
10. [Anhang B — OFFEN: HOCH (12 Punkte)](#10-anhang-b--offen-hoch-12-punkte)
11. [Anhang C — OFFEN: MITTEL (11 Punkte)](#11-anhang-c--offen-mittel-11-punkte)
12. [Anhang D — OFFEN: GERING (7 Punkte)](#12-anhang-d--offen-gering-7-punkte)
13. [Anhang E — Definition of Done (Akzeptanzkriterien)](#13-anhang-e--definition-of-done-akzeptanzkriterien)

---

## 1. Executive Summary — Wie weit ist das Projekt *wirklich*?

KI_CINEHAUS ist ein **sehr weit fortgeschrittenes, lauffähiges PHP-Monolith-Kernsystem** (Rev. 45, 898 Dateien, PHP 8.5 + MariaDB 11.4 + Apache `mod_php`, kein Framework/Composer). Der Kern — Kinoprogramm, Saalplan, Reservierung, Snacks/Kombi, Gutscheine, Specials, Admin-CRUD, KI-Chat/RAG, REST-API, Webhooks, Zahlungs-/Beleg-Pipeline, Mitgliedschaft, Archiv — ist implementiert und laut Doku „live verified".

Trotzdem ist das Projekt **nicht „fertig"**. Es gibt drei parallel laufende Programme mit sehr unterschiedlichem Fortschritt, und die Dokumente widersprechen sich teils gegenseitig:

| Dimension | Ehrlicher Fortschritt | Begründung |
|---|---:|---|
| **Lauffähiges Kernprodukt** (Kunde bestellt, bezahlt, schaut Film) | **~85 %** | Alle Kern-Flows laufen; Restrisiken sind Sicherheits-Härtung, Monitoring, Tests. |
| **Sicherheits- & Architektur-Härtung** (`improvement_architecture_security.md`) | **~70 %** | Viele ✓ (C2, N1, N3, C7, V1–V3, Consent …), aber P1/P2-Lücken offen (C3, C4, C5, S1, S3, S4, I2, I4, N2, N4). |
| **360°-Umbauplan** (`MASTER_PROJECT_PLAN.md`, Phasen 3–8) | **~20 %** | Nur Phase 1+2 (Audit/Gap) als „Done" markiert; **Umsetzung Phase 3–8 = Todo**. Zudem fehlen die als „Done" bezeichneten G1-Deliverables im Repo (siehe §6). |
| **Backlog `docs/00_future_project/`** (17 Roadmap-Aufgaben) | **0 %** | Kein einziger der 17 Punkte (H-1…H-5, M-1…M-5, L-1…L-3, R-1…R-4) ist umgesetzt. |
| **Codebase-Standard (English Mandate)** | **~35 %** | `AGENT.md` §9 fordert „exclusively English"; Realität: `index.php`, ENUM-Cases, `pages/`, `includes/` weiterhin überwiegend Deutsch. |

### **Gesamt-Einschätzung der Projekt-Realität: ~55 %**

Obergrenze (funktionierendes MVP) ~85 %, Untergrenze (Zielvision 360°-Umbau + Backlog + Härtung) ~20 %. Der belastbare, ehrliche Mittelwert liegt bei **rund 55 %** des angestrebten Endzustands. Das System ist **vorführbar und im Kern produktiv nutzbar**, aber **nicht release-/sicherheitsreif** und die Planungsdokumente sind in Teilen nicht mehr synchron zum Code.

---

## 2. Quick-Reference — Alle offenen Punkte auf einen Blick

> Kompakte Übersicht aller 35 offenen Punkte mit Priorität, Aufwand, Abhängigkeit und Status.
> **Aufwand:** **S** = ≤1 h · **M** = 1–4 h · **L** = 4–8 h · **XL** = >1 Tag · **Status:** OFFEN / TEILWEISE / ENTSCHEIDUNG

| ID | Priorität | Titel (Kurz) | Aufwand | Abhängigkeit | Status |
|---|---|---|---|---|---|
| **K-1** | 🔴 KRITISCH | Secure-Cookie hinter Reverse-Proxy | S | — | OFFEN |
| **K-2** | 🔴 KRITISCH | API-Brute-Force-Lockout | M | — | OFFEN |
| **K-3** | 🔴 KRITISCH | Zentrale Route→Rolle/Permission-Tabelle | M | — | OFFEN |
| **K-4** | 🔴 KRITISCH | Backup-Restore-Test + Cron | M | H-11 | OFFEN |
| **K-5** | 🔴 KRITISCH | Fehlende G1-/Rev.-42-Deliverables | M | — | OFFEN |
| **H-1** | 🟠 HOCH | MVC-Migration abschließen/zurückrollen | L | — | OFFEN |
| **H-2** | 🟠 HOCH | Bootstrap/Autoloader (S1) | M | — | OFFEN |
| **H-3** | 🟠 HOCH | Ordner-Vertrag `admin/` vs `public/` (S3) | L | H-1 | OFFEN |
| **H-4** | 🟠 HOCH | Quality Gate: `php -l` + PHPStan (S4) | M | — | OFFEN |
| **H-5** | 🟠 HOCH | API-Error-Format vereinheitlichen (I2) | S | — | TEILWEISE |
| **H-6** | 🟠 HOCH | `ki_chat()` Error-Hardening (I4) | S | — | OFFEN |
| **H-7** | 🟠 HOCH | Monitoring/Uptime-Probe (N2) | S | — | TEILWEISE |
| **H-8** | 🟠 HOCH | PHP-Version pinnen (N4) | S | — | OFFEN |
| **H-9** | 🟠 HOCH | Chat-Intents: Kombi + Booking-Handover | L | — | OFFEN |
| **H-10** | 🟠 HOCH | Codebase-English-Mandate durchziehen | XL | — | TEILWEISE |
| **H-11** | 🟠 HOCH | Dev/Test-Konsolidierung + Symlink-Audit | M | — | OFFEN |
| **H-12** | 🟠 HOCH | Mailcow-ADR + LDAP-Identitätsaudit | M | — | OFFEN |
| **M-1** | 🟡 MITTEL | CINEHAUS Lite MVP-Subset (S5) | M | — | OFFEN |
| **M-2** | 🟡 MITTEL | Webhooks: Events + Retry-Queue (I3) | M | — | OFFEN |
| **M-3** | 🟡 MITTEL | Hall-Farbkodierung Saalplan (V4) | S | — | TEILWEISE |
| **M-4** | 🟡 MITTEL | Upload-Whitelist Poster (C6) | M | — | TEILWEISE |
| **M-5** | 🟡 MITTEL | Filmkatalog-Erweiterung | L | H-11 | OFFEN |
| **M-6** | 🟡 MITTEL | Medien-Reorganisation, AI-Poster, Seeds | L | H-11 | OFFEN |
| **M-7** | 🟡 MITTEL | M5 Extended Test-Suite & TMDB-APIs | L | H-4 | OFFEN |
| **M-8** | 🟡 MITTEL | Stalwart Mail Server | L | H-12 | OFFEN |
| **M-9** | 🟡 MITTEL | Webmail / Client-Integration | M | M-8 | OFFEN |
| **M-10** | 🟡 MITTEL | Rev. 37 Control Center — Entscheidung | S | — | ENTSCHEIDUNG |
| **M-11** | 🟡 MITTEL | Dokumentations-Drift nachführen | S | — | OFFEN |
| **G-1** | 🟢 GERING | Demo-/Seed-Daten Filmkatalog | S | M-5 | OFFEN |
| **G-2** | 🟢 GERING | AI-Poster-Ästhetik / Varianten | S | M-6 | OFFEN |
| **G-3** | 🟢 GERING | CI-Job-Erweiterung | S | H-4 | OFFEN |
| **G-4** | 🟢 GERING | Testdaten-Generator-Policy | S | — | TEILWEISE |
| **G-5** | 🟢 GERING | Verbliebene deutsche Kommentare | S | H-10 | OFFEN |
| **G-6** | 🟢 GERING | Aufbewahrungsfrist `KiLog`/`ApiZugriff` | S | — | OFFEN |
| **G-7** | 🟢 GERING | Dokumentations-Kleinkram | S | M-11 | OFFEN |

---

## 3. Abhängigkeiten & Blockaden

```
H-12 (Mailcow-ADR) ──► M-8 (Stalwart) ──► M-9 (Webmail)
H-11 (Dev/Test-Fundament) ──► K-4 (Backup-Restore-Test)
H-11 (Dev/Test-Fundament) ──► M-5 (Filmkatalog)
H-11 (Dev/Test-Fundament) ──► M-6 (Medien/Seed)
H-1  (MVC-Migration) ──► H-3 (Ordner-Vertrag)
H-4  (Quality Gate) ──► M-7 (M5-Tests)
H-4  (Quality Gate) ──► G-3 (CI-Job)
H-10 (English Mandate) ──► G-5 (Code-Kosmetik)
M-5  (Filmkatalog) ──► G-1 (Demo-Seeds)
M-6  (Medien/Seed) ──► G-2 (AI-Poster-Varianten)
M-11 (Doku-Drift) ──► G-7 (Doku-Kleinkram)
```

**Kritische Pfade:**

- **Sicherheits-Kette (sofort):** K-1, K-2 und K-3 sind unabhängig, klein (S/M) und ohne Voraussetzung umsetzbar → höchste Priorität.
- **Mail-Blockade:** H-12 (Mailcow-ADR) blockiert M-8 (Stalwart) und über M-8 auch M-9 (Webmail).
- **Test-Fundament:** H-11 (Dev/Test) + H-4 (Quality Gate) sind Voraussetzungen für K-4, M-5, M-6, M-7 und G-3.
- **Governance-Vertrag:** K-5 (fehlende Blueprints) blockiert die Priorisierung des 360°-Umbaus (Phasen 3–8).

---

## 4. Quick Wins

> Punkte mit Aufwand **S** (≤1 h) und hohem Impact — sofort umsetzbar.

| ID | Priorität | Titel | Warum schnell? |
|---|---|---|---|
| **K-1** | 🔴 KRITISCH | Secure-Cookie hinter Reverse-Proxy | Kleine Änderung in `auth.php` + Env-Switch |
| **H-5** | 🟠 HOCH | API-Error-Format vereinheitlichen | Ein Format in 2 Dateien + Contract-Test |
| **H-6** | 🟠 HOCH | `ki_chat()` Error-Hardening | Analog zu `ki_embedding()` (Pattern vorhanden) |
| **H-7** | 🟠 HOCH | Monitoring/Uptime-Probe | Externer Cron auf `api?endpunkt=health` |
| **H-8** | 🟠 HOCH | PHP-Version pinnen | Image-Tag + Doku + Kommentar-Fix |
| **M-3** | 🟡 MITTEL | Hall-Farbkodierung Saalplan | `saal_farbchip()` existiert bereits |
| **M-10** | 🟡 MITTEL | Rev. 37 Control Center — Entscheidung | Reine Doku-Entscheidung |
| **M-11** | 🟡 MITTEL | Dokumentations-Drift nachführen | Redaktionelle Korrektur |
| **G-5** | 🟢 GERING | Verbliebene deutsche Kommentare | Beim nächsten Touch (kein Extra-Aufwand) |
| **G-6** | 🟢 GERING | Aufbewahrungsfrist `KiLog`/`ApiZugriff` | Retention-Zeit in `prune.php` eintragen |
| **G-7** | 🟢 GERING | Dokumentations-Kleinkram | Redaktionelle Korrektur |

**Ersparnis:** 11 Punkte (davon 1 kritisch, 4 hoch) — insgesamt nur ~11 Stunden Aufwand.

---

## 5. Statistik der offenen Punkte

| Kategorie | Anzahl offener Punkte | Abschnitt in diesem Dokument |
|---|---:|---|
| 🔴 **KRITISCH** | **5** | Anhang A (`K-1` – `K-5`) |
| 🟠 **HOCH** | **12** | Anhang B (`H-1` – `H-12`) |
| 🟡 **MITTEL** | **11** | Anhang C (`M-1` – `M-11`) |
| 🟢 **GERING** | **7** | Anhang D (`G-1` – `G-7`) |
| **Gesamt** | **35** | — |

> Hinweis: Diese Zählung fasst die **noch offenen** Punkte aus allen Review-Dokumenten zusammen (Audit-Tabelle `improvement_architecture_security.md` §11, `MASTER_PROJECT_PLAN.md`, `PROJEKT_ROADMAP.md`, sowie neu entdeckte **Doku-vs-Code-Diskrepanzen** aus der Ist-Analyse). Bereits als ✓ umgesetzte Punkte sind **nicht** enthalten.

---

## 6. Die größten Diskrepanzen zwischen Wunsch/Planung und echtem Code-Stand

### 6.1 Undokumentierter MVC-Split (Architektur-Bruch in der Doku)
Der Code wurde in **Rev. 45** auf ein MVC-Muster umgebaut: es gibt jetzt `kino/controllers/*.php` (Logik) und `kino/views/*.php` (Ausgabe) **parallel** zu den alten `kino/pages/*.php`. `kino/pages/home.php` ist nur noch ein Delegator:
- `kino/pages/home.php:14-17` → `require ../controllers/home.php` + `if ($renderView) require ../views/home.php`
- `kino/index.php:237` lädt aber weiterhin `pages/<route>.php`.

**Diskrepanz:** `AGENT.md:33` beschreibt `kino/pages/` weiter als „48 route files … One file = controller + view" — das ist **nicht mehr wahr**. Kein Dokument beschreibt den Migrationsstand. Es ist ein **inkonsistenter Zwischenzustand**: drei parallele Dateischichten für dieselbe Route.

### 6.2 Fehlende „Done"-Deliverables (Governance-Blindflug)
- `MASTER_PROJECT_PLAN.md:26-39` verweist auf Phase-Dokumente unter `docs/00_future_project/Vorbereitung_Phase/` (`01_CODE_AND_SYSTEM_AUDIT.md` … `08_STEP_BY_STEP_EXECUTION_TASKS.md`). **Dieser Ordner existiert nicht.**
- `current_state.md:676-687` (Rev. 42) listet **10 Blueprints `00_MASTER_SYSTEM_ARCHITECTURE.md` … `09_…`** als „Deliverables in `docs/00_future_project/`". **Keine dieser Dateien ist vorhanden.**

**Folge:** Phase 1+2 sind als „[x] Done" markiert, aber die G1-Grundlagen sind im Repo nicht auffindbar. Der als „aktueller Halt nach G1" deklarierte Umbau (`MASTER_PROJECT_PLAN.md:75`) ist nicht belegbar.

### 6.3 Widersprüchliche Sicherheits-Aussagen (Doku-Drift)
- `improvement_architecture_security.md:188` (C1): „`config.php` fallback remains until rotation".
- `current_state.md:223` (Rev. 19, 3f): „**No password fallback anymore** … `'pass' => getenv('KINO_DB_PASS')`".
- `current_state.md:664-666` (§4 Residual risks): „No automatic backup concept" und „CSP/security headers not set" — obwohl N1 (`cli/backup.php`), N3 und C2 in **Rev. 11.3** als ✓ markiert sind (`improvement_architecture_security.md:189,195,197`).

Die Review-Dokumente wurden nach den Implementierungen **nicht durchgängig nachgeführt** → Widersprüche, die Entscheidungen verfälschen können.

### 6.4 „English Codebase Mandate" vs. Realität
`AGENT.md:128` (Rev. 43) fordert „exclusively English". `rev43_verification_checklist.md` listet „English Codebase (Phase 5) [x]" für ~7 Dateien. **Realität:** `kino/index.php` ist durchgehend deutsch (Zeile 3-10 Kommentare; Enum-Cases `Seite::AdminFilme`, `Seite::Kombi`, `Seite::Barrierefreiheit`; Variablen `$roh`, `$gueltig`, `$titel`, `$altRouten`; Zeile 166-180). Dutzende `pages/`, `controllers/`, `includes/` sind weiter deutsch benannt. Governance nur **punktuell** umgesetzt.

### 6.5 Datei-Mengen-Drift
- `current_state.md:4-6`: „643 files total — 126 PHP, 264 Markdown, 20 Python".
- **Ist-Zählung:** **898 Dateien** gesamt; **~186 PHP** (48 `pages/` + 48 `controllers/` + 46 `views/` + `includes/` + `api/` + `cli/` + `tools/`).

### 6.6 Parallel laufende, unverbundene Programme
Zwei „Wahrheiten": die **kunden-auftragsgetriebene Revisionskette** (Rev. 1–45, sehr weit) und der **360°-Umbauplan** (Phasen 3–8 = Todo). `PROJEKT_ROADMAP.md` (17 offene Aufgaben) ist nicht synchronisiert.

---

## 7. Konkrete Roadmap / Empfohlene Umsetzungsreihenfolge

> Reihenfolge = **Sicherheit zuerst, dann Fundament, dann Features, dann Kosmetik.** Details je Punkt in den Anhängen A–D.

### Phase A — Sofort (Sicherheit & Datenverlust-Absicherung) · 🔴 KRITISCH
- [ ] **K-1** Secure-Cookie hinter Reverse-Proxy absichern (`KINO_SECURE_COOKIES` / `X-Forwarded-Proto`)
- [ ] **K-2** API-Brute-Force-Lockout implementieren
- [ ] **K-3** Zentrale Route→Rolle/Permission-Tabelle im Router (Single Source of Truth)
- [ ] **K-4** Backup-Restore-Test dokumentieren + Cron einrichten
- [ ] **K-5** Fehlende G1-/Rev.-42-Blueprints wiederherstellen oder neu belegen (Governance)

### Phase B — Fundament & Architektur (Hoch) · 🟠 HOCH
- [ ] **H-1** MVC-Migration abschließen **oder** dokumentiert zurückrollen (pages/controllers/views)
- [ ] **H-2** Bootstrap/Autoloader (S1) statt require-Ketten
- [ ] **H-3** Ordner-Vertrag `pages/admin` vs `pages/public` (S3)
- [ ] **H-4** Quality Gate: `php -l`-Sweep + PHPStan-Level in Pflicht-Gate (S4)
- [ ] **H-5** API-Error-Format vereinheitlichen (`{error:{code,message}}`, auch Chat) (I2)
- [ ] **H-6** `ki_chat()` Error-Hardening (I4)
- [ ] **H-7** Monitoring/Uptime-Probe auf `api?endpunkt=health` (N2)
- [ ] **H-8** PHP-Version pinnen (N4)
- [ ] **H-9** Chat-Intents: Kombi-Empfehlung + Booking-Handover (Kapitel 7)
- [ ] **H-10** Codebase-English-Mandate durchziehen (M-1 / Governance)
- [ ] **H-11** Dev/Test-Konsolidierung + Symlink-Audit (Roadmap H-2)
- [ ] **H-12** Mailcow-ADR + LDAP-Identitätsaudit (Roadmap H-1/H-3, blockierend)

### Phase C — Erweiterungen (Mittel) · 🟡 MITTEL
- [ ] **M-1…M-11** siehe Anhang C (CINEHAUS Lite, Webhooks+Retry, Hall-Farbcode, Upload-Whitelist, Filmkatalog, Medien/Seed, M5-Tests, Stalwart, Webmail, Control-Center-Rev.37-Entscheid, Doku-Nachführung)

### Phase D — Kosmetik / Nice-to-Have · 🟢 GERING
- [ ] **G-1…G-7** siehe Anhang D (Demo-Seed, AI-Poster-Ästhetik, CI-Job-Erweiterung, Testdaten-Generator, Code-Kosmetik, Aufbewahrungsfristen, Doku-Kleinkram)

### Gate-Definition
- **Gate A:** Alle 🔴 KRITISCH geschlossen + Security-Probe grün.
- **Gate B:** Smoke-Baseline (47/49 DB bzw. 33/33 curl-only) unverändert + `python3 tools/code_audit.py` exit 0 + PHPStan grün.
- **Erst dann** Feature-/Redesign-Arbeit (Phase C, D, Roadmap R-1…R-4 `Redesign_UI_UX`).

---

## 8. Kurzfazit
- **Stärken:** sauberer Front-Controller mit Enum-Whitelist, serverseitige Preisberechnung, idempotente SQL-Seeds, RBAC-Grundlage, breite Feature-Abdeckung, viele Review-/Status-Dokumente.
- **Schwächen:** Sicherheits-Härtung unvollständig (3 offene Auth/API-Lücken), Architektur-Baustelle (MVC-Split halb fertig, kein Autoloader), Doku driftet vom Code weg, kein CI, Codebase-i18n nur punktuell.
- **Nächster Schritt:** **Phase A (🔴)** — ohne diese 5 Punkte ist ein Produktiv-Deployment fahrlässig.

---

## 9. Anhang A — OFFEN: KRITISCH (5 Punkte)

> **Priorität 🔴 KRITISCH** = Blocker, Sicherheitslücken, Datenverlust-Risiken, Architektur-Fehler, die das System unbrauchbar oder gefährlich machen.
> **Grundlage:** `improvement_architecture_security.md` §3 (C3/C4/C5), §4 (N1), sowie Ist-Analyse (fehlende G1-Deliverables).

### K-1 · Secure-Cookie hinter Reverse-Proxy nicht sicher erkannt

- [ ] **Status:** OFFEN (Audit `improvement_architecture_security.md:38` → ○)

**Beschreibung**
Die Session-Cookie-Sicherheit (`session.cookie_secure`) wird über `$_SERVER['HTTPS']` abgeleitet. Hinter einem Reverse-Proxy/TLS-Terminator ist `$_SERVER['HTTPS']` leer, obwohl der Client über HTTPS verbunden ist — die Cookies laufen dann fälschlich ohne `Secure`-Flag.

**Betroffene Dateien / Module**
- `kino/includes/auth.php` → `session_start_secure()` (Cookie-Parameter `secure`)
- Aufruf in `kino/index.php:22` (`session_start_secure();`)

**Auswirkung auf das Projekt**
🔒 Sicherheitslücke: Session-Cookies können über unverschlüsselte Verbindungen übertragen werden → Session-Hijacking-Risiko. Bei SaaS-/Multi-Tenant-Betrieb (`future_saas_cinema_website.md`) nicht akzeptabel.

**Konkreter Lösungsvorschlag**
1. Env-Switch einführen: `KINO_SECURE_COOKIES=1` (Default in Production-`.env`).
2. Fallback-Auswertung: `$_SERVER['HTTPS']` **oder** `$_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https'`.
3. In `session_start_secure()` zentral zusammenführen (boolesches `$secure`), Cookie-Param `secure` setzen.
4. Test: `tests/`-Skript setzt `X-Forwarded-Proto: https`, prüft `Set-Cookie …; Secure`.
5. `.env.example` + `docs/guides/03_guides/` dokumentieren.

---

### K-2 · REST-API ohne Brute-Force-Lockout

- [ ] **Status:** OFFEN (Audit `improvement_architecture_security.md:40` → ○)

**Beschreibung**
Der API-Zugriff (`X-API-Token`, Rate-Limit 300 req/min/IP) zählt Fehlversuche nicht und blockt fremde IPs nach mehreren ungültigen Tokens nicht. Ein Angreifer kann Tokens beliebig oft durchprobieren, solange das Rate-Limit eingehalten wird.

**Betroffene Dateien / Module**
- `kino/api/index.php` (Router, Token-Prüfung, Rate-Limit)
- Tabelle `ApiZugriff` (`kino/sql/cinehausdb.sql`) — für Fehlversuch-Zählung nutzbar

**Auswirkung auf das Projekt**
🔒 Sicherheitslücke: Token-Enumeration/Brute-Force möglich → unbefugter Datenzugriff (CRUD-Endpunkte `benutzer`, `zahlungen`, `rechnungen`, `mitglieder` …).

**Konkreter Lösungsvorschlag**
1. Fehlversuche pro IP in `ApiZugriff` protokollieren (Zeitstempel, `erfolgreich=0`).
2. Nach N (z. B. 10) Fehlversuchen in M Minuten → temporäre Sperre (z. B. 15 min) mit `429`/`403`.
3. Sperr-Prüfung **vor** Token-Vergleich; Erfolg setzt Zähler zurück.
4. Audit-Eintrag bei Sperre; optional Admin-Alarm.
5. Test: `api_smoke.php` um Brute-Force-Case erweitern.

---

### K-3 · Keine zentrale Route→Rolle/Permission-Tabelle (Auth-Lücke bei neuen Seiten)

- [ ] **Status:** OFFEN (Audit `improvement_architecture_security.md:39` → ○)

**Beschreibung**
Rollen-/Rechte-Prüfung erfolgt dezentral „pro Page-Datei" (`requireRolle()` / `requireRecht()`). Nur die in `adminShellRoutes` (`kino/index.php:218-226`) gelisteten Routen werden im Router pauschal mit `requireRolle('mgmt')` abgesichert (`kino/index.php:230`). Jede **neue** Seite, die nicht in dieser Liste steht und in der Datei selbst keinen Guard setzt, ist **unprotected**.

**Betroffene Dateien / Module**
- `kino/index.php:218-226` (`$adminShellRoutes`), `:230` (`requireRolle('mgmt')`)
- `kino/includes/auth.php` → `seiten_recht_map()`, `requireRecht()`, `requireRolle()`

**Auswirkung auf das Projekt**
🔒 Sicherheits-/Architektur-Fehler: Vergisst man bei einer neuen `admin_*`-Route den Guard, ist der Admin-Endpunkt öffentlich erreichbar → Rechte-Eskalation / Datenleck.

**Konkreter Lösungsvorschlag**
1. Zentrale Map `route → required_permission` (in `auth.php`, neben `seiten_recht_map()`), z. B. `admin_films => 'films.edit'`.
2. Im Router **vor** dem Include jede Route gegen die Map prüfen (`requireRecht($map[$roh])`); unbekannte `admin_*`-Routen → `404`/`403` default-deny.
3. `$adminShellRoutes`-Liste in die Map überführen (Single Source of Truth).
4. Test `e2e_rbac.sh` je Route + Negativ-Test (Route ohne Guard darf nicht 200 liefern).

---

### K-4 · Backup-Restore ungetestet / kein automatisiertes Cron-Scheduling

- [ ] **Status:** OFFEN / WIDERSPRÜCHLICH (N1 in `improvement_architecture_security.md:195` als ✓, aber `current_state.md:665` nennt „No automatic backup concept"; kein Restore-Test dokumentiert)

**Beschreibung**
`kino/cli/backup.php` erzeugt SQL-Dumps mit Rotation (`--behalten=N`) und `.htaccess`-Schutz. **Es fehlt:** (a) ein dokumentierter, nachweisbarer **Restore-Test** (Dump → leere DB → Import → Integritätsprüfung), (b) ein **automatisches Cron-/Timer-Scheduling** (manueller Aufruf ist kein Backup-Konzept).

**Betroffene Dateien / Module**
- `kino/cli/backup.php`
- `docker-compose.yml` (Volume `cinehaus-db`)
- Doku: `docs/guides/03_guides/GUIDE_Production.md`

**Auswirkung auf das Projekt**
💾 Datenverlust-Risiko: Ein nie getesteter Dump kann im Ernstfall unbrauchbar sein (inkomplett/inkompatibel). Ohne Cron gibt es im Ausfall evtl. nur einen veralteten Stand.

**Konkreter Lösungsvorschlag**
1. Restore-Prozedur dokumentieren + einmalig reproduzierbar testen (`dump → mariadb fresh → SOURCE → Row-Count-Vergleich`).
2. Cron-Eintrag/Host-Timer (z. B. `0 3 * * * php /var/www/kino/cli/backup.php --behalten=14`).
3. Restore-Test als Skript in `dev_and_test/tests/` ablegen (Teil des Release-Gates).
4. Residual-Risiko-Eintrag `current_state.md:665` korrigieren (Widerspruch zu N1 auflösen).

---

### K-5 · Fehlende „Done"-Deliverables (Governance-/Architektur-Blindflug)

- [ ] **Status:** OFFEN (neu aus Ist-Analyse; betrifft `MASTER_PROJECT_PLAN.md`, `current_state.md` Rev. 42)

**Beschreibung**
Zwei als „Done" markierte Analyse-Phasen verweisen auf Grundlagen-Dokumente, die im Repository **nicht existieren**:
- `MASTER_PROJECT_PLAN.md:26-39` → `docs/00_future_project/Vorbereitung_Phase/` mit `01_CODE_AND_SYSTEM_AUDIT.md` … `08_STEP_BY_STEP_EXECUTION_TASKS.md` (Ordner **fehlt**).
- `current_state.md:676-687` → 10 Rev.-42-Blueprints `00_MASTER_SYSTEM_ARCHITECTURE.md` … `09_DOCS_AUDIT_REORGANIZATION_ARCHIVING.md` in `docs/00_future_project/` (**keine vorhanden**).

**Betroffene Dateien / Module**
- `MASTER_PROJECT_PLAN.md` (Zeile 26-39, 75)
- `docs/reference/status_history/current_state.md` (Zeile 676-687)
- `docs/00_future_project/` (Zielordner)

**Auswirkung auf das Projekt**
🧭 Governance-/Architektur-Blocker: Der 360°-Umbau (Phasen 3–8) und die 25 Rev.-42-Findings (F-INF/F-COD/F-DES/F-DOC) sind ohne die Dokumente **nicht priorisierbar/nachweisbar**. Der „Freigabe-Gate nach G1" ist ohne die G1-Artefakte nicht belegbar.

**Konkreter Lösungsvorschlag**
1. Prüfen, ob die Dateien in Git-Historie/Backup existieren und wiederherstellen (Single Source of Truth ins Repo).
2. Falls nie committet: Blueprints neu schreiben oder `MASTER_PROJECT_PLAN.md` und `current_state.md` berichtigen (keine „Done"-Markierung ohne auffindbares Artefakt).
3. Gate-Regel im `AGENT.md` verankern: „Done-Status nur mit im Repo nachweisbarem Deliverable".

---

## 10. Anhang B — OFFEN: HOCH (12 Punkte)

> **Priorität 🟠 HOCH** = Wichtige Kernfunktionen/Architektur-Fundament fehlen, massive Performance-Probleme, schlechte Code-Qualität an zentralen Stellen.
> **Grundlage:** `improvement_architecture_security.md` §1/§2/§3/§4/§7 (§11-Audit ○/◐), `MASTER_PROJECT_PLAN.md`, `PROJEKT_ROADMAP.md`, Ist-Analyse.

### H-1 · MVC-Migration unvollständig (drei parallele Dateischichten)

- [ ] **Status:** OFFEN (Ist-Analyse; nur Pilot `home` gesplittet)

**Beschreibung**
Rev. 45 führte `kino/controllers/` + `kino/views/` ein, aber `kino/index.php:237` lädt weiter `pages/<route>.php`. `kino/pages/home.php:14-17` delegiert an Controller+View. Es existieren **48 pages + 48 controllers + 46 views** parallel — ein Dreischichten-Zwischenzustand ohne dokumentierten Migrationsplan.

**Betroffene Dateien / Module**
- `kino/index.php:237` (Routing lädt `pages/`)
- `kino/pages/*.php` (Delegatoren, Pilot `home.php:14-17`)
- `kino/controllers/*.php`, `kino/views/*.php`
- `AGENT.md:33` (Doku weiter „One file = controller + view")

**Auswirkung auf das Projekt**
Doppelte/tote Codepfade, Verwirrung bei Wartung, Doku ≠ Code. Änderungen müssen an bis zu 3 Stellen gepflegt werden → Drift- und Regressionsrisiko.

**Konkreter Lösungsvorschlag**
1. Migrationsstand erfassen (Tabelle: Route → pages/controller/view vorhanden?).
2. Zielbild festlegen: Router direkt auf `controllers/` (pages/ entfallen) **oder** Rückbau.
3. Schrittweise je Route migrieren; `pages/`-Delegator entfernen, Test je Route.
4. `AGENT.md:33` + `docs/` aktualisieren.

---

### H-2 · Kein Bootstrap/Autoloader — wachsende require-Ketten (S1)

- [ ] **Status:** OFFEN (`improvement_architecture_security.md:17` → ○)

**Beschreibung**
Kein Composer/Autoloader; jede Page/Controller `require`-t beliebige `includes/`-Dateien (`kino/includes/` ~30 Dateien). Reihenfolge/Abhängigkeiten sind implizit, Kollisionen/Doppel-Requires möglich.

**Betroffene Dateien / Module**
- `kino/index.php:14-18` (zentrale requires)
- `kino/pages/*.php`, `kino/controllers/*.php` (require-Ketten)
- `kino/includes/*.php` (30 Dateien)

**Auswirkung auf das Projekt**
Wartbarkeit/Fehleranfälligkeit an zentraler Stelle; Wachstum von `includes/` ohne Vertrag erschwert Onboarding und begünstigt Reihenfolge-Bugs.

**Konkreter Lösungsvorschlag**
1. Zentrales `kino/bootstrap.php` (ohne Composer, Projektregel): deterministische `require_once`s + SPL-Autoloader für `includes/`.
2. Pages/Controller nutzen nur noch `bootstrap.php`.
3. `composer.json` mit PSR-4 als Option prüfen (Entscheidung dokumentieren).

---

### H-3 · Kein Ordner-Vertrag: Admin- und Public-Pages gemischt (S3)

- [ ] **Status:** OFFEN (`improvement_architecture_security.md:19` → ○)

**Beschreibung**
`kino/pages/` (und `controllers/`/`views/`) enthalten Admin- (`admin_*`) und Public-Dateien gemischt. Keine Trennung `admin/` vs `public/`.

**Betroffene Dateien / Module**
- `kino/pages/admin_*.php` (22 Dateien) und Public-Pages im selben Ordner
- `kino/index.php` (Routing-Pfad)

**Auswirkung auf das Projekt**
Erhöht Risiko, dass Admin-Code versehentlich öffentlich eingebunden wird; erschwert RBAC-Übersicht (siehe K-3).

**Konkreter Lösungsvorschlag**
1. Zielstruktur `pages/admin/` + `pages/public/` (bzw. `controllers/admin|public`).
2. Routing-Pfad in `index.php` anpassen + Alias-Map erhalten.
3. Schrittweise verschieben, Tests anpassen.

---

### H-4 · Kein Quality Gate (PHPStan / php -l nicht im Pflicht-Gate) (S4)

- [ ] **Status:** OFFEN (`improvement_architecture_security.md:20` → ○)

**Beschreibung**
`smoke.sh` prüft Routen/Assets, aber kein automatisierter `php -l`-Sweep über alle Dateien, kein statisches Analyse-Gate (PHPStan). Kein CI.

**Betroffene Dateien / Module**
- `dev_and_test/tests/smoke.sh`, `kino/tools` / `tools_dev/code_audit.py`
- `.github/workflows/` (nicht vorhanden)

**Auswirkung auf das Projekt**
Syntax-/Typfehler gelangen erst zur Laufzeit auf; Regressionsrisiko bei 186 PHP-Dateien ohne statische Prüfung.

**Konkreter Lösungsvorschlag**
1. Gate-Skript: `find kino -name '*.php' -exec php -l {} \;` (muss exit 0).
2. PHPStan Level 5 (`phpstan.neon`) als eigenes Gate (Dev-Tool, kein Runtime-Dep).
3. CI-Workflow (GitHub Actions) mit diesen Gates + `code_audit.py`.
4. In `AGENT.md` §5 als verpflichtendes Gate aufnehmen.

---

### H-5 · API-Error-Format nicht einheitlich (I2)

- [ ] **Status:** TEILWEISE (`improvement_architecture_security.md:185` → ◐)

**Beschreibung**
Die REST-API nutzt `api_fehler()` (einheitliches `{error:{…}}`), aber der Chat-Endpunkt liefert `{fehler}` im abweichenden Format. Kein globales Error-Envelope für alle Endpunkte.

**Betroffene Dateien / Module**
- `kino/api/index.php` (api_fehler)
- `kino/pages/chat_endpoint.php` (fehler-Format)

**Auswirkung auf das Projekt**
Inkonsistente API für Clients/Integrationen; erschwerte Fehlerbehandlung, Vertragsbrüche zur OpenAPI.

**Konkreter Lösungsvorschlag**
1. Einheitliches Envelope `{error:{code,message}}` für Chat + API.
2. `kino/api/openapi.yaml` entsprechend nachführen.
3. Contract-Test (API-Smoke) prüft Fehlerformat.

---

### H-6 · `ki_chat()` Error-Hardening fehlt (I4)

- [ ] **Status:** OFFEN (`improvement_architecture_security.md:187` → ○)

**Beschreibung**
Nur `ki_embedding()` wurde gehärtet (Runtime-`error.message` an Admin/log). `ki_chat()` wirft weiterhin nur `HTTP <Status>` ohne Runtime-Detail; Fehlerursachen bleiben im Chat unsichtbar.

**Betroffene Dateien / Module**
- `kino/includes/ai.php` → `ki_chat()`
- `kino/pages/chat_endpoint.php`

**Auswirkung auf das Projekt**
Diagnose erschwert (Admin sieht Ursache nicht), inkonsistentes Fehlerverhalten gegenüber `ki_embedding()`.

**Konkreter Lösungsvorschlag**
1. `ki_chat()` analog `ki_embedding()`: Runtime-`error.message` extrahieren, loggen, an Admin anzeigen.
2. Nur `RuntimeException` mit admin-reportbarer Meldung.
3. Testfall mit nicht geladenem Modell.

---

### H-7 · Kein Monitoring / Uptime-Probe (N2)

- [ ] **Status:** TEILWEISE (`improvement_architecture_security.md:196` → ◐)

**Beschreibung**
API-Endpunkt `health` existiert, aber kein äußerer Uptime-Probe/Alarm. Fehlerraten in `KiLog`/`ApiZugriff` werden nicht automatisch ausgewertet.

**Betroffene Dateien / Module**
- `kino/api/index.php` (endpunkt `health`)
- `kino/sql/cinehausdb.sql` (`KiLog`, `ApiZugriff`)

**Auswirkung auf das Projekt**
Ausfälle/Fehler werden erst durch Nutzer bemerkt; keine Frühwarnung.

**Konkreter Lösungsvorschlag**
1. Äußeren Health-Probe (Cron/Extern) auf `api?endpunkt=health` einrichten.
2. Schwellwert-Alarm auf Fehlerrate in `KiLog`/`ApiZugriff`.
3. Optional Dashboard-Kachel.

---

### H-8 · PHP-Version nicht gepinnt (N4)

- [ ] **Status:** OFFEN (`improvement_architecture_security.md:51` → ○)

**Beschreibung**
Entwicklung läuft auf PHP 8.5, Code-Kommentare verweisen teils auf „PHP 8.6" (z. B. `kino/index.php:6` „PHP-8.6-Modernisierung"). Keine verbindliche Versions-Pinnung in `Dockerfile`/README/Testmatrix.

**Betroffene Dateien / Module**
- `Dockerfile`, `docker-compose.yml` (PHP-Image-Tag)
- `README.md`, `AGENT.md:49`
- `kino/index.php:6` (Kommentar 8.6)

**Auswirkung auf das Projekt**
Reproduzierbarkeit gefährdet; unbemerktes Verhalten auf anderer PHP-Version.

**Konkreter Lösungsvorschlag**
1. PHP-Version im Image-Tag + README/AGENT verbindlich pinnen (z. B. 8.5).
2. Kommentare/Target-Aussagen „8.6" korrigieren.
3. Versions-Check in `cli/config_check.php`.

---

### H-9 · Chat-Intents: Kombi-Empfehlung + Booking-Handover fehlen (Kapitel 7)

- [ ] **Status:** OFFEN (`improvement_architecture_security.md:204` → ○ backlog)

**Beschreibung**
Der Kinobot beantwortet RAG-Fragen, kann aber (a) keine **Kombi-Pakete** als strukturierte Empfehlung liefern (`aktion`-Objekt `{typ:'kombi_vorschlag',…}`), (b) keinen **Booking-Handover** (`{typ:'reservierung_start',…}`) an die Reservierungsseite initiieren. Die `chat.js`-Karten/Chips fehlen ebenfalls.

**Betroffene Dateien / Module**
- `kino/pages/chat_endpoint.php` (`aktion`-Feld fehlt)
- `kino/assets/js/chat.js` (Karten-Rendering)
- `kino/includes/snacks.php` (Kombi-Logik vorhanden, nicht angebunden)

**Auswirkung auf das Projekt**
Kern-Kundennutzen (Upselling/Conversion im Chat) nicht realisiert; Client-Auftrag aus Kapitel 7 unerfüllt.

**Konkreter Lösungsvorschlag**
1. `chat_send` liefert optionales `aktion`-Objekt (Whitelist-Typen, serverseitige Preise).
2. `chat.js` rendert Chips → Link auf `reservation&film=…&vorstellung=…`.
3. Kein autonomes Booking – nur Handover. Security-Regeln (Rate-Limit, CSRF, no-payment) einhalten.
4. Test: Intent liefert valides `aktion`-Objekt.

---

### H-10 · Codebase-English-Mandate nur punktuell umgesetzt (M-1 / Governance)

- [ ] **Status:** TEILWEISE (`rev43_verification_checklist.md:49-57` „[x]" für ~7 Dateien; `AGENT.md:128` Mandat)

**Beschreibung**
`AGENT.md` §9 fordert „exclusively English". Realität: `kino/index.php` durchgehend deutsch (Kommentare 3-10; Enum-Cases `Seite::AdminFilme`/`Kombi`/`Barrierefreiheit`; Variablen `$roh`, `$gueltig`, `$titel`, `$altRouten`; Zeile 166-180). Zahlreiche `pages/`, `controllers/`, `includes/` weiter deutsch benannt.

**Betroffene Dateien / Module**
- `kino/index.php` (Zeilen 3-10, 37-161, 166-183)
- `kino/pages/*.php`, `kino/controllers/*.php`, `kino/includes/*.php` (deutsche Bezeichner)
- Governance: `AGENT.md:128,145`

**Auswirkung auf das Projekt**
Governance-Regel wird ad absurdum geführt; Onboarding/Public-Repo-Qualität leidet; Diskrepanz zwischen Anspruch (Checklist [x]) und Realität.

**Konkreter Lösungsvorschlag**
1. `rev43_verification_checklist.md` ehrlich nachführen (nur ~7 Dateien done).
2. Migrationsplan „Deutsch → Englisch" (git mv, Routen-Alias-Map erhalten).
3. `code_audit.py` um Bezeichner-Check erweitern (nur neue Dateien strict).

---

### H-11 · Dev/Test-Konsolidierung + Symlink-Audit offen (Roadmap H-2)

- [ ] **Status:** OFFEN (`PROJEKT_ROADMAP.md:80-84`, H-2)

**Beschreibung**
Die Rev.-46-Konsolidierung nach `dev_and_test/` (tools_dev, docker_containers, tests, simulations, bin) hinterlässt Kompatibilitäts-Symlinks (`tools`, `docker/dev`, `tests`, `simulations`) an alten Pfaden. Vollständigkeit, Symlink-Audit, `preflight.sh`-Erweiterung, `stack_registry.json`-Abgleich und Host-Gates sind laut Roadmap offen.

**Betroffene Dateien / Module**
- `dev_and_test/` (alle 5 Bereiche)
- Symlinks `tools/`, `docker/dev`, `tests/`, `simulations/`
- `dev_and_test/docker_containers/bin/preflight.sh`, `stack_registry.json`

**Auswirkung auf das Projekt**
Unklare Pfad-Wahrheit; Tests/Vorflug („preflight") ggf. unvollständig → unsichere Feature-/Test-Basis für alle Folgearbeiten.

**Konkreter Lösungsvorschlag**
1. Symlink-Audit (Ziele existieren? relative/absolute Pfade konsistent?).
2. `dev_and_test/`-Vollständigkeit gegen AGENT.md:43 abgleichen.
3. `preflight.sh`/`stack_registry.json` synchronisieren, Host-Gates laufen lassen.

---

### H-12 · Mailcow-ADR + LDAP-Identitätsaudit blockieren Mail-Themen (Roadmap H-1/H-3)

- [ ] **Status:** OFFEN (`PROJEKT_ROADMAP.md:74-90`, H-1/H-3)

**Beschreibung**
Die ADR „Mailcow behalten/ersetzen/abschalten" (`requirement_mailcow_evaluation.md`) fehlt; sie blockiert Stalwart-Mail und Webmail. Ebenso fehlt das LDAP-Identitätsaudit (personsunabhängige Admin-Konten, Nextcloud-Admin-Login, Credential-Matrix in `test_credentials.md`). Rev.-41-Fixes (ACL `05_acl.ldif.tpl`, Healthcheck, `departmentNumber`) sind implementiert, aber nicht als Audit belegt.

**Betroffene Dateien / Module**
- `docs/00_future_project/requirement_mailcow_evaluation.md`, `requirement_identity_ldap_audit.md`
- `dev_and_test/docker_containers/ldap/` (LDIF-Templates), `docker_containers/bin/ldap-render.sh`, `nc-provision.sh`
- `kino/includes/auth_ldap.php`, `kino/includes/ldap_client.php`
- `test_credentials.md`

**Auswirkung auf das Projekt**
Mail-Stack-Entscheidung blockiert (RAM 6144 MB im `stack_registry.json`); Auth-Kette (OpenLDAP → phpLDAPadmin → Nextcloud → Webapp) nicht nachweisbar für RBAC-abhängige Features.

**Konkreter Lösungsvorschlag**
1. ADR-Dokument schreiben (Analyse, kein Code) und ablegen.
2. LDAP-Credential-Matrix + Live-Proben; `test_credentials.md` §8 nachführen.
3. Erst danach M-8 (Stalwart) / M-9 (Webmail) starten.

---

## 11. Anhang C — OFFEN: MITTEL (11 Punkte)

> **Priorität 🟡 MITTEL** = Wichtige Verbesserungen, Refactorings, fehlende Edge-Case-Behandlungen, UX-Optimierungen, geplante Erweiterungen.
> **Grundlage:** `improvement_architecture_security.md` (§1/§2/§3/§5), `PROJEKT_ROADMAP.md` (M-1…M-5, R-Umfeld), `current_state.md` (§3v Rev. 37).

### M-1 · Kein „CINEHAUS Lite" MVP-Subset definiert (S5)

- [ ] **Status:** OFFEN (`improvement_architecture_security.md:21,183` → ○)

**Beschreibung**
Der Funktionsumfang ist groß (Rev.-Kette bis 45). Für neue Mandanten/SaaS fehlt ein definierter MVP-Kern („CINEHAUS Lite": welche Module sind Pflicht, welche optional).

**Betroffene Dateien / Module**
- `docs/reference/status_history/future_saas_cinema_website.md` (dokumentiert, Implementierung offen)
- `dev_and_test/tools_dev/stack_registry.json` (Service-Auswahl)

**Auswirkung:** Kein schlankes Onboarding/Provisioning für SaaS; jede Instanz trägt vollen Komplexitätsumfang.

**Konkreter Lösungsvorschlag**
1. MVP-Module festlegen (Tickets, Programm, Reservierung …).
2. Service-/Seiten-Flags pro Tenant-Modus.
3. Im SaaS-Doc + `stack_registry` abbilden.

---

### M-2 · Webhooks nur 1 Event + keine Retry-Queue (I3)

- [ ] **Status:** OFFEN (`improvement_architecture_security.md:29,186` → ○)

**Beschreibung**
Webhooks kennen nur das Event `reservierung_geaendert`. Es fehlen Events `film_geaendert`, `reservierung_storniert` sowie eine **Retry-Queue mit Backoff** für fehlgeschlagene Zustellungen.

**Betroffene Dateien / Module**
- `kino/includes/webhooks.php`
- `kino/dev_and_test/tes_seed/webhook_cron.php`

**Auswirkung:** ERP/CRM-Integrationen verpassen Film-/Storno-Events; verlorene Webhooks ohne Wiederholung.

**Konkreter Lösungsvorschlag**
1. Zusätzliche Events auslösen (an den Änderungs-Hooks).
2. Fehlgeschlagene Zustellung persistent + Retry mit Backoff.
3. Audit/Log + Test.

---

### M-3 · Hall-Farbkodierung auf Saalplan-Seite unvollständig (V4)

- [ ] **Status:** TEILWEISE (`improvement_architecture_security.md:62,202` → ◐ „hall plan page open")

**Beschreibung**
`saal_farbchip()` (in `db.php`) wird in Combo/Sitze genutzt; die Saalplan-Seite (`seating_chart`) nutzt die farbbasierte Saal-Namens-/Farbkodierung noch nicht durchgängig.

**Betroffene Dateien / Module**
- `kino/pages/seating_chart.php` / `kino/views/seating_chart.php`
- `kino/db.php` (`saal_farbchip()`)

**Auswirkung:** Inkonsistente visuelle Sprache (Kapitel-5-Navigation/Design-System).

**Konkreter Lösungsvorschlag**
1. Farbchip (Farbpunkt + Name) auf Saalplan-Seite flächendeckend einsetzen.
2. CSS-Badge analog `ch-badge--*`.
3. Screenshot-Abnahme.

---

### M-4 · Upload-Whitelist für manuelle Poster fehlt (C6)

- [ ] **Status:** TEILWEISE (`improvement_architecture_security.md:41,193` → ◐ „A4 uses external TMDB URLs; whitelist for manual upload open")

**Beschreibung**
Poster kommen derzeit extern (TMDB/Wikipedia) oder lokal generiert (SVG). Ein **manueller Upload** im Admin (MIME-Whitelist, Größenlimit, Imagick-Resize) ist nicht abgesichert/nicht vorhanden.

**Betroffene Dateien / Module**
- `kino/pages/admin_films.php` (Poster-Felder)
- `kino/tools/fetch_posters.php`, `kino/includes/poster.php`

**Auswirkung:** Sobald Uploads erlaubt werden, drohen unsichere Dateien/Path-Traversal ohne Whitelist.

**Konkreter Lösungsvorschlag**
1. Upload-Endpunkt mit MIME-Whitelist (image/jpeg,png,webp), Größenlimit, Rename in `film_slug()`.
2. Imagick/`gd`-Resize, EXIF-Strip.
3. Test mit falscher Datei → Ablehnung.

---

### M-5 · Filmkatalog-Erweiterung (16 Filme, 5 Franchises, 5 Persönlichkeiten) (Roadmap M-3)

- [ ] **Status:** OFFEN (`docs/00_future_project/requirement_film_catalog_expansion.md`, `PROJEKT_ROADMAP.md:120-124`)

**Beschreibung**
Plan: 16 neue Filme (laufend + kommend), 5 Film-Franchises (Star Wars, Pirates …), 5 Cast/Crew-Persönlichkeiten für Special-Launch-Events (DE/EN). Schema-Erweiterung Cast/Crew nötig.

**Betroffene Dateien / Module**
- `kino/sql/cinehausdb.sql` (Cast/Crew-Schema)
- `kino/cli/seed_films.php` / Seed-Skripte
- `kino/pages/admin_films.php`, `kino/pages/archive.php`

**Auswirkung:** Inhaltliche Ausbau-/Showcase-Lücke; abhängig von stabilem Test-/Seed-Fundament (H-11).

**Konkreter Lösungsvorschlag**
1. Schema (Cast/Crew, Franchise-Verknüpfung) idempotent ergänzen.
2. Idempotente Seeds DE/EN.
3. Admin-/Archiv-Anbindung + Doku.

---

### M-6 · Medien-Reorganisation, AI-Poster & Seed-Architektur (Roadmap M-4)

- [ ] **Status:** OFFEN (`docs/00_future_project/REQUIREMENTS_MEDIA_AND_SEED_DATA.md`, `PROJEKT_ROADMAP.md:126-130`)

**Beschreibung**
`kino/assets/img/` aufräumen; 9 AI-generierte Film-Poster (2:3, WebP); 9 Testfilme (IDs 100–108) + Screenings; Master-Admin-Konto im SQL-Seed.

**Betroffene Dateien / Module**
- `kino/assets/img/` (poster/, content/)
- `kino/tools/generate_ai_images.php`, `generate_content_images.php`
- `kino/sql/cinehausdb.sql` / Seed-Skripte

**Auswirkung:** Unaufgeräumte Assets, fehlende konsistente Poster für Test-/Demo-Katalog.

**Konkreter Lösungsvorschlag**
1. Asset-Inventar + Aufräumregeln.
2. AI-Poster-Pipeline (Tier-2/3 gemäß AGENT.md §12, WebP, 2:3).
3. Idempotente Seeds IDs 100–108 + Master-Admin.

---

### M-7 · M5 Extended Test-Suite & externe Kino-APIs (TMDB) (Roadmap M-5)

- [ ] **Status:** OFFEN (`docs/00_future_project/requirement_m5_testing_external_apis.md`, `PROJEKT_ROADMAP.md:132-136`)

**Beschreibung**
E2E-/Integrations-Coverage erweitern (Checkout, Archiv, RBAC, CI); externe Film-Metadaten-API auf `fetch_posters.php`/TMDB aufbauen (Rate-Limit/Cache/Fallback).

**Betroffene Dateien / Module**
- `dev_and_test/tests/` (e2e_*, api_smoke)
- `kino/tools/fetch_posters.php`
- `.github/workflows/` (CI, fehlt)

**Auswirkung:** Geringe Regression-Sicherheit; externe Metadaten nur halb genutzt.

**Konkreter Lösungsvorschlag**
1. Test-Suite um Checkout/Archiv/RBAC erweitern.
2. TMDB-Client mit Cache + Rate-Limit + Fallback.
3. CI-Job (siehe G-3 / H-4).

---

### M-8 · Stalwart Mail Server (JMAP/IMAP/SMTP, LDAP) (Roadmap H-4)

- [ ] **Status:** OFFEN (`docs/00_future_project/requirement_stalwart_mail_server.md`) — *Roadmap-Priorität HOCH, hier als Erweiterung eingeordnet, **blockiert durch H-12***

**Beschreibung**
Neuer Container hinter Compose-Profil, LDAP-Bind, TLS, DKIM/SPF/DMARC, `MailOutbox`-Transport hinter Flag.

**Betroffene Dateien / Module**
- `dev_and_test/docker_containers/docker-compose.yml` (Profil)
- `kino/includes/mail.php`, `kino/includes/integrations.php` (Flag-Vertrag)
- `docker_containers/ldap/` (Bind)

**Auswirkung:** Ohne Mail-Backend-Entscheidung (H-12) kein moderner Mail-Stack; Änderung des Integration-Flag-Contracts nötig.

**Konkreter Lösungsvorschlag**
1. Erst H-12 (Mailcow-ADR + LDAP).
2. Container + Profil + LDAP-Bind, Flag `mail`.
3. DNS/TLS/DKIM dokumentieren.

---

### M-9 · Webmail / Client-Integration (Browser-Mail) (Roadmap M-2)

- [ ] **Status:** OFFEN (`docs/00_future_project/requirement_webmail_client_integration.md`) — *blockiert durch H-12 + M-8*

**Beschreibung**
Browser-basierter Webmail-Client für Mitarbeiterpostfächer, LDAP-Login, Container hinter Profil, `ch-*`-Theming; kein lokaler Mail-State.

**Betroffene Dateien / Module**
- Neuer Container (Profil), `dev_and_test/docker_containers/`
- `kino/includes/header.php`/Design-System (`ch-*`)

**Auswirkung:** Mitarbeiter haben keinen Browser-Mail-Zugang; hängt an Mail-Backend.

**Konkreter Lösungsvorschlag**
1. Nach M-8: Webmail-Container + LDAP-SSO.
2. Theming an `ch-*`; Doku.

---

### M-10 · Rev. 37 Standalone Control Center — nie umgesetzt / Entscheidung offen

- [ ] **Status:** OFFEN / ENTSCHEIDUNG (`current_state.md:645-661` §3v)

**Beschreibung**
Rev. 37 forderte ein **eigenständiges** Control-Center-Repo (`cinehaus-control-center`, `--mock`-Backend, `PROTOCOL.md`, Protokoll-Tests). Laut Audit **nicht im Repo implementiert**; Rev. 41 hat den Web-Contract bewusst auf read-only geändert und `admin_docker.php` entfernt. Offene Entscheidung: umsetzen **oder** Rev. 37 als überholt markieren.

**Betroffene Dateien / Module**
- `docs/project/requirements/requirement_rev37_standalone_control_gui_socket.md`
- `docs/archive/architecture_v2/08_control_center_protocol.md`
- `dev_and_test/tools_dev/cinehaus_control_gui.py`, `stack_model.py`, `stack_executor.py`

**Auswirkung:** Ungeklärter Architektur-Zustand; Doppelspur (Legacy-GUI vs. Forderung Standalone).

**Konkreter Lösungsvorschlag**
1. Entscheidung dokumentieren (Umsetzen vs. „superseded by Rev. 41").
2. Bei „Umsetzen": Extraktion + `--mock` + Protokoll-Tests.
3. `08_control_center_protocol.md` als gültigen Vertrag festhalten.

---

### M-11 · Dokumentations-Drift nachführen (Governance-Cleanup)

- [ ] **Status:** OFFEN (Ist-Analyse)

**Beschreibung**
Mehrere Doku-Aussagen widersprechen dem Code: `current_state.md:664-666` (§4 Residual risks nennt „No backup"/„CSP not set", obwohl N1/C2/C3 umgesetzt bzw. teils umgesetzt); `improvement_architecture_security.md:188` (C1 „fallback remains") vs. `current_state.md:223` („no fallback anymore"); Datei-Zahl „643" vs. real **898**; `AGENT.md:33` („One file = controller + view") vs. MVC-Split.

**Betroffene Dateien / Module**
- `docs/reference/status_history/current_state.md`
- `docs/archive/architecture_v2/improvement_architecture_security.md`
- `AGENT.md`

**Auswirkung:** Fehlentscheidungen durch veraltete Angaben; Vertrauensverlust in die Doku.

**Konkreter Lösungsvorschlag**
1. §4 Residual risks auf tatsächlichen Stand zurückschreiben.
2. C1-Aussage vereinheitlichen; Datei-/Mengen-Statistik neu messen.
3. `AGENT.md` Repository-Map an MVC-Struktur anpassen.

---

## 12. Anhang D — OFFEN: GERING (7 Punkte)

> **Priorität 🟢 GERING** = Nice-to-haves, Code-Kosmetik, kleinere Dokumentationslücken, Minor-Optimierungen.
> **Grundlage:** `PROJEKT_ROADMAP.md` (L-1…L-3), `improvement_architecture_security.md` (§9, C7-Folge), Ist-Analyse.

### G-1 · Zusätzliche Demo-/Seed-Daten für Filmkatalog (Roadmap L-1)

- [ ] **Status:** OFFEN (`PROJEKT_ROADMAP.md:142-146`)

**Beschreibung**
Zusätzliche Demo-Filme/Franchises als idempotente Seed-Daten für Showcase/Demo-Zwecke (kleiner Aufwand).

**Betroffene Dateien / Module**
- `kino/cli/seed_films.php`, `seed_demo_data.php`
- `kino/sql/cinehausdb.sql`

**Auswirkung:** Komfort/Showcase; kein Funktionsblocker.

**Konkreter Lösungsvorschlag:** Idempotente Seed-Band-Erweiterung nach M-5/M-6.

---

### G-2 · AI-Poster-Ästhetik / weitere Varianten (Roadmap L-2)

- [ ] **Status:** OFFEN (`PROJEKT_ROADMAP.md:148-152`)

**Beschreibung**
Alternative/weitere Poster-Varianten oder Stil-Feinschliff (Komfort).

**Betroffene Dateien / Module**
- `kino/tools/generate_ai_images.php`, `kino/assets/img/poster/`

**Auswirkung:** Optischer Feinschliff; kein Funktionsblocker.

**Konkreter Lösungsvorschlag:** Nach M-6 zusätzliche Varianten generieren, dokumentieren.

---

### G-3 · CI-Job-Erweiterung (unittest / py_compile / code_audit) (Roadmap L-3)

- [ ] **Status:** OFFEN (`PROJEKT_ROADMAP.md:154-158`)

**Beschreibung**
CI-Pipeline um Unit-Tests, `py_compile` und `code_audit.py` als Pflicht-Gates erweitern (aufbauend auf H-4 CI-Einführung).

**Betroffene Dateien / Module**
- `.github/workflows/` (fehlt)
- `dev_and_test/tests/` (unittest discover)

**Auswirkung:** Automatisierungs-Komfort; ergänzt H-4.

**Konkreter Lösungsvorschlag:** CI-Workflow um `python3 -m unittest`, `py_compile`, `code_audit.py`.

---

### G-4 · Testdaten-Generator-Policy umsetzen (Kapitel 9 ◐)

- [ ] **Status:** TEILWEISE (`improvement_architecture_security.md:158,206` → ◐)

**Beschreibung**
Kapitel-9-Policy ist dokumentiert und wird eingehalten; **generatorbasierte** Testdaten-Seeds (fakenamegenerator/impressum-generator) sind noch offen.

**Betroffene Dateien / Module**
- `kino/cli/seed_test_data.php`, `seed_synthetic.php`

**Auswirkung:** Test-Daten-Realismus; kein Blocker.

**Konkreter Lösungsvorschlag:** Generator-Seed in Test-/Dev-Band, klar als Testdaten markiert/entfernbar.

---

### G-5 · Verbliebene deutsche Kommentare / Code-Kosmetik

- [ ] **Status:** OFFEN (Ist-Analyse)

**Beschreibung**
Kleinere Inkonsistenzen: deutsche Kommentare in an sich „English"-migrierten Bereichen; `kino/index.php:6` Kommentar „PHP-8.6" vs. real 8.5.

**Betroffene Dateien / Module**
- `kino/index.php:6` u. a.

**Auswirkung:** Kosmetik; im Rahmen von H-10 mit erledigen.

**Konkreter Lösungsvorschlag:** Bei nächstem Touch mitübersetzen; `phpcs.xml.dist` als Helper nutzen.

---

### G-6 · Aufbewahrungsfrist für `KiLog` / `ApiZugriff` definieren (C7-Folge)

- [ ] **Status:** OFFEN (Folge zu C7; `gdpr_delete.php` existiert)

**Beschreibung**
C7 (DSGVO-Löschung) ist via `cli/gdpr_delete.php` umgesetzt. Offen: explizite **Retention/Prune-Strategie** für `KiLog`/`ApiZugriff` (Datenschutz-Doku).

**Betroffene Dateien / Module**
- `kino/cli/prune.php`, `gdpr_delete.php`
- `docs/archive/architecture_v2/` (Datenschutz-Doku)

**Auswirkung:** Datenschutz-Doku-Schärfung; gering.

**Konkreter Lösungsvorschlag:** Retention-Zeit in `prune.php` + Privacy-Text dokumentieren.

---

### G-7 · Dokumentations-Kleinkram (README-/AGENT-Abgleich)

- [ ] **Status:** OFFEN (Ist-Analyse)

**Beschreibung**
`AGENT.md:33` („48 route files") und Datei-/Mengen-Angaben (`current_state.md:4-6` „643") vs. reale Struktur (MVC 3-Schicht, 898 Dateien). Kleinere Doku-Lücken in `docs/README.md`.

**Betroffene Dateien / Module**
- `AGENT.md`, `docs/README.md`, `docs/reference/status_history/current_state.md`

**Auswirkung:** Doku-Kosmetik; Kern in M-11.

**Konkreter Lösungsvorschlag:** Bei nächster Doku-Runde mitkorrigieren (Statistik per Skript zählen).

---

## 13. Anhang E — Definition of Done (Akzeptanzkriterien)

> Je Punkt ein **prüfbares** Abnahmekriterium. „DONE" erst, wenn das Kriterium nachweisbar erfüllt ist
> (`php -l` / Test / Doku-Diff). Die Nummerierung entspricht den Anhängen A–D.

| ID | Definition of Done (Akzeptanzkriterium) |
|---|---|
| **K-1** | `X-Forwarded-Proto: https` liefert `Set-Cookie …; Secure` (Test); `KINO_SECURE_COOKIES` in `.env.example` + Guide dokumentiert. |
| **K-2** | Nach 10 Fehlversuchen in 15 min → 429/403; Erfolg setzt Zähler zurück; Audit-Eintrag; `api_smoke.php`-Case grün. |
| **K-3** | Jede Route in zentraler `route → permission`-Map; unbekannte `admin_*`-Route → 404/403 (default-deny); `e2e_rbac.sh` grün. |
| **K-4** | Restore-Test-Skript in `dev_and_test/tests/`; `dump → fresh DB → import → Row-Count` grün; Cron-Beispiel dokumentiert. |
| **K-5** | Deliverables im Repo vorhanden **oder** `MASTER_PROJECT_PLAN.md`/`current_state.md` korrigiert (keine „Done"-Markierung ohne Artefakt). |
| **H-1** | Migrationsstand-Tabelle; `pages/`-Delegatoren entfernt **oder** Router auf `controllers/`; `AGENT.md:33` angepasst. |
| **H-2** | Ein `bootstrap.php`; Pages/Controllers nutzen nur dieses; SPL-Autoloader für `includes/`; `php -l` grün. |
| **H-3** | `pages/admin/` vs `pages/public/`; Routing-Pfad angepasst; Alias-Map erhalten; Tests grün. |
| **H-4** | `php -l`-Sweep + PHPStan (Level 5) als Pflicht-Gate; `AGENT.md` §5 verankert; CI-Workflow vorhanden. |
| **H-5** | Chat liefert `{error:{code,message}}`; `openapi.yaml` angepasst; API-Smoke prüft Fehlerformat. |
| **H-6** | `ki_chat()` extrahiert/loggt Runtime-`error.message` (admin-sichtbar); Testfall „Modell nicht geladen" grün. |
| **H-7** | Uptime-Probe auf `api?endpunkt=health` (Cron/Extern); Alarm-Schwellwert definiert; Doku. |
| **H-8** | PHP-Version in Image-Tag + README/AGENT gepinnt; „8.6"-Kommentar korrigiert; `config_check.php` prüft Version. |
| **H-9** | `chat_send` liefert optionales `aktion`-Objekt (Whitelist); `chat.js` rendert Karten/Chips; Intent-Test grün. |
| **H-10** | Deutsch→Englisch-Migrationsplan; `rev43_verification_checklist.md` ehrlich nachgeführt; `code_audit.py` prüft Bezeichner. |
| **H-11** | Symlink-Audit; `dev_and_test/` vollständig gegen `AGENT.md:43`; `preflight.sh`/`stack_registry.json` synchron; Host-Gates grün. |
| **H-12** | ADR-Dokument abgelegt; LDAP-Credential-Matrix + Live-Proben; `test_credentials.md` §8 nachgeführt. |
| **M-1** | MVP-Modul-Liste; Service-/Seiten-Flags pro Tenant-Modus; in SaaS-Doc + `stack_registry.json` abgebildet. |
| **M-2** | Events `film_geaendert`/`reservierung_storniert`; Retry-Queue mit Backoff; Audit/Log; Test grün. |
| **M-3** | Farbchip auf Saalplan-Seite durchgängig; CSS-Badge analog `ch-badge--*`; Screenshot-Abnahme. |
| **M-4** | Upload-Endpunkt mit MIME-Whitelist, Größenlimit, Rename; Imagick/`gd`-Resize; Test mit falscher Datei → Ablehnung. |
| **M-5** | Cast/Crew-/Franchise-Schema idempotent; Seeds DE/EN; Admin-/Archiv-Anbindung + Doku. |
| **M-6** | Asset-Inventar; AI-Poster-Pipeline (WebP, 2:3); idempotente Seeds IDs 100–108 + Master-Admin. |
| **M-7** | Test-Suite um Checkout/Archiv/RBAC erweitert; TMDB-Client mit Cache/Rate-Limit/Fallback; CI-Job. |
| **M-8** | Container + Compose-Profil + LDAP-Bind; Flag `mail`; DNS/TLS/DKIM dokumentiert. |
| **M-9** | Webmail-Container + LDAP-SSO; `ch-*`-Theming; Doku. |
| **M-10** | Entscheidung dokumentiert (Umsetzen **oder** „superseded by Rev. 41"); `08_control_center_protocol.md` als gültiger Vertrag festgehalten. |
| **M-11** | `current_state.md` §4 auf Ist-Stand; C1-Aussage vereinheitlicht; Datei-Statistik neu gemessen; `AGENT.md`-Repository-Map angepasst. |
| **G-1** | Idempotente Seed-Band-Erweiterung nach M-5/M-6. |
| **G-2** | Nach M-6 zusätzliche AI-Poster-Varianten generiert + dokumentiert. |
| **G-3** | CI-Workflow um `python3 -m unittest`, `py_compile`, `code_audit.py` erweitert. |
| **G-4** | Generator-Seed in Test-/Dev-Band; klar als Testdaten markiert/entfernbar. |
| **G-5** | Deutsche Kommentare beim nächsten Touch übersetzt; `phpcs.xml.dist` als Helper genutzt. |
| **G-6** | Retention-Zeit in `prune.php` + Privacy-Text dokumentiert. |
| **G-7** | `AGENT.md`, `docs/README.md`, `current_state.md` aktualisiert (Statistik per Skript). |

---

*Ende des Berichts. Alle Angaben basieren auf der Ist-Analyse vom 17.12.2026 (898 Dateien, Rev. 45).*
