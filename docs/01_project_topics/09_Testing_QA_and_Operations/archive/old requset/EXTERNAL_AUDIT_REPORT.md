# EXTERNAL AUDIT REPORT — KI_CINEHAUS

> **Erstellt:** 17.12.2026 · **Stand:** Rev. 49
> **Zweck:** Neutraler Gesamtbericht für eine **externe Analyse / externes Audit** des
> Projekts KI_CINEHAUS. Der Bericht fasst Architektur, Anforderungen, Entscheidungen,
> Testlage und offene Punkte zusammen, ohne eine Umsetzung vorzunehmen.
> **Quellen:** `docs/01_project_topics/*` (13 Dokumente), `IMPLEMENTATION_STATUS.md`,
> `FINAL_VERIFICATION_REPORT_REV46.md`, `00_DELTA_MASTER_BERICHT_KOMPLETT.md`,
> `docs/04_status_and_history/current_state.md`, `ADR-001-mail-stack.md`,
> `docs/02_architecture_and_design/*`, `README.md`, `AGENT.md`.
> **Hinweis:** Reine Dokumentation/Analyse – in diesem Report werden **keine
> Code-Fixes** beschrieben; er spiegelt den Stand nach den Revisionen 46–49 wider.

---

## Inhaltsverzeichnis

1. [Auftrag & Scope](#1-auftrag--scope)
2. [Executive Summary](#2-executive-summary)
3. [Tech-Stack & Systemarchitektur](#3-tech-stack--systemarchitektur)
4. [Revisions-Historie (Auszug)](#4-revisions-historie-auszug)
5. [Requirement-Landschaft & Zuordnung (13 Dokumente)](#5-requirement-landschaft--zuordnung-13-dokumente)
6. [Beschlüsse & ADRs (Mailcow/Stalwart)](#6-beschlüsse--adrs-mailcow--stalwart)
7. [Künstliche Intelligenz & Konfiguration (Rev. 48)](#7-künstliche-intelligenz--konfiguration-rev-48)
8. [Sicherheit, Datenschutz & Secrets](#8-sicherheit-datenschutz--secrets)
9. [Tests & Quality Gates](#9-tests--quality-gates)
10. [Offene Punkte / Backlog](#10-offene-punkte--backlog)
11. [Risiken & Abhängigkeiten](#11-risiken--abhängigkeiten)
12. [Chat-Brief für externe Analyse](#12-chat-brief-für-externe-analyse)
13. [Anhang A — Revisions-Marker](#13-anhang-a--revisions-marker)
14. [Anhang B — Dateiverzeichnis (Auszug)](#14-anhang-b--dateiverzeichnis-auszug)
15. [Anhang C — Glossar](#15-anhang-c--glossar)

---

## 1. Auftrag & Scope

Dieser Bericht dient als **externes Audit-Briefing**: Er soll einem Dritten
(Reviewer, Auditor, externer Dienstleister oder einem Analytechat) ermöglichen,
den Stand des Projekts KI_CINEHAUS ohne Quellcode-Kenntnis zu bewerten.

**In Scope**

- Ist-Zustand der Anwendung (Core: Apache + PHP 8.5 + MariaDB 11.4)
- Zuordnung aller offenen Requirement-Dokumente aus
  `docs/01_project_topics/` (Status, Dateien, Abhängigkeiten)
- Getroffene Architektur-Entscheidungen (insbesondere **Mailcow-Abschaffung, Rev. 49**)
- Sicherheits-, Datenschutz- und Testlage
- Offene Risiken und empfohlene Reihenfolge

**Out of Scope**

- Code-Änderungen oder Implementierungen (reine Dokumentation)
- Betriebsgeheimnisse / echte Zugangsdaten (siehe `test_credentials.md`, nur fiktive Daten)
- Git-Aktionen (laut `AGENT.md` ausschließlich manuell durch den Nutzer)

---

## 2. Executive Summary

KI_CINEHAUS ist ein **fortgeschrittenes, lauffähiges PHP-Monolith-Kernsystem**
(PHP 8.5, MariaDB 11.4, Apache `mod_php`, kein Framework/Composer, kein Build-Step,
kein CDN). Der Kern — Kinoprogramm, Saalplan, Reservierung, Snacks/Kombi,
Gutscheine, Specials, Admin-CRUD, KI-Chat/RAG, REST-API, Webhooks,
Zahlungs-/Beleg-Pipeline, Mitgliedschaft, Archiv — ist implementiert.

| Dimension | Bewertung | Kurzbegründung |
|---|---:|---|
| Lauffähiges Kernprodukt | ~85 % | Kern-Flows laufen |
| Sicherheits-/Architektur-Härtung | ~70 % | Viele Maßnahmen umgesetzt, Restlücken in P1/P2 |
| 360°-Umbauplan (Phasen 3–8) | ~20 % | Phase 1+2 umgesetzt/dokumentiert |
| Offener Backlog (35 Punkte im Delta-Bericht) | teilweise umgesetzt (Rev. 46) | siehe §5/§10 |
| English-Mandate (`AGENT.md` §9) | ~35 % | Überwiegend deutsche Bezeichner/Kommentare |

### Gesamtbild

- **Rev. 46:** Große Umsetzungswelle (Security K-1…K-3, Dev/Test-Konsolidierung H-11,
  Filmkatalog M-5, Ratings M-4, Webhooks M-2, Chat-Intents H-9, CINEHAUS Lite M-1,
  Upload-Hardening M-4, Hall-Chip M-3, TMDB-Client M-7) — Statisch verifiziert
  (120 Python-Tests, `code_audit.py` clean); Host-Gates offen.
- **Rev. 47:** Resource-Limits entfernt (Hardware-Budget aufgehoben).
- **Rev. 48:** KI-Konfiguration — **keine Voreinstellungen** für Provider/Modell,
  Embedding-Modell zwingend für RAG (kein Fallback aufs Chat-Modell).
- **Rev. 49:** **Mailcow komplett entfernt** (ADR-001 ACCEPTED, Option C);
  Stalwart/Webmail bleiben als spätere Themen offen.

> **Für das externe Audit gilt:** Der Code ist in weiten Teilen lieferbar und
> vorführbar; die **Restlücken** liegen bei Sicherheit (Lockout, Route-Tabelle,
> Backup-Restore), Test-Host-Gates (php -l/PHPStan in CI erforderlich), English-
> Mandate und beim noch offenen `mail`-Flag-Contract für die geplante Stalwart-
> Integration.

---

## 3. Tech-Stack & Systemarchitektur

### 3.1 Stack

| Schicht | Technologie | Hinweis |
|---|---|---|
| Backend | PHP 8.5 (Apache `mod_php`) | kein Framework, kein Composer |
| DB | MariaDB 11.4 (`cinodamenDB`) | App-User DML-only; Schema-Import nur root |
| Frontend | Server-rendered PHP + Vanilla JS/CSS | `ch-*` Design-System, keine CDN |
| KI | OpenAI-kompatible HTTP-Endpunkte | Admin-konfiguriert (DB-first, Env-Fallback) |
| Tooling | Python 3.11+ stdlib + customtkinter | Control Center, Docker-Proxy, Stack-Modell |
| Container | Docker Compose (dev + prod) | Profile: `tools`, `identity`, `nextcloud`, `office`, `talk` |

### 3.2 Core vs. Integrationen (Flag-Prinzip)

CINEHAUS läuft **immer** als Apache + PHP + MariaDB. Alles andere ist optional und
über `integration_enabled()` schaltbar (`integrations.json` → Env → Default AUS):

**Flags (nach Rev. 49):** `ldap`, `nextcloud`, `payment_sim`, `mail_sim`, `llm`,
`office`, `talk`. **`mailcow` wurde entfernt.**

```mermaid
flowchart TB
    subgraph CORE["CORE (immer an)"]
        W["web · Apache + PHP 8.5"]
        D["db · MariaDB 11.4"]
        W -->|PDO| D
    end
    subgraph INT["INTEGRATIONEN (optional, Flag-gesteuert)"]
        L["OpenLDAP + phpLDAPadmin"]
        N["Nextcloud (+ Collabora, coturn)"]
        S["Zahlungs-/Mail-Simulatoren"]
        A["LLM (host probe)"]
    end
    F["integration_enabled(name)"] --> INT
    W -->|nur bei Flag ON| INT
```

### 3.3 Dev-Stack (11 Registry-Dienste, nach Rev. 49)

`web` (8081), `db`, `phpmyadmin` (8082), `ldap` (intern :389), `lam` (8085),
`nextcloud` (8080), `nextcloud-db`, `collabora`, `coturn` (3478/5349),
`sim-payment` (8181–8183), `sim-mail` (8184).
**Kein Mailcow mehr** (die frühere externe `mailcow`-Zeile mit 6144 MB wurde
gestrichen — der RAM-Budget-Guard umfasst nun keine Mailcow-Reserve mehr).

### 3.4 Weitere Eckpunkte (extern relevant)

- **Control Center** (`dev_and_test/tools_dev/cinehaus_control_gui.py`): Schalter
  je Container, Presets Full/Core/Custom, Abhängigkeits-Greying, Budget-Guard,
  Logs/Streams, Connection-Tests, IAM-Sync-Button.
- **Docker-Proxy** (`docker_proxy.py`): **read-only** Status-Bridge (Token-Auth),
  keine Start/Stop-Aktionen.
- **Security-Härtung**: Session-Cookies, CSRF, Rate-Limit, Audit-Log
  (`AenderungsLog`), verschlüsselte API-Keys (AES-256, `KINO_SECRET_KEY`),
  RBAC (8 Rollen + globaler Admin).
- **Backup**: `kino/cli/backup.php` + Restore-Test (`dev_and_test/tests/restore_test.sh`).

---

## 4. Revisions-Historie (Auszug)

| Rev. | Thema | Kern |
|---|---|---|
| 9/10 | KI-Integration, Chat „Kinobot", RAG | `includes/ai.php`, `rag.php`, Chat-Widget |
| 11 | Embedding-Fehler „HTTP 400" gehärtet | Runtime-Fehlerdetails, Index-Neubau erst nach Erfolg |
| 33 | On-Prem IAM & Groupware | OpenLDAP, phpLDAPadmin, Nextcloud `user_ldap` |
| 35 | Dynamische AI-Anbindung | Admin-Panel statt AI-Container |
| 39 | Enterprise-Audit-Fix-Programm (F-01…F-22) | Decoupling, RBAC, Control Center, LDAP-Templates |
| 40 | Runtime-Fixes Dev-Stack | DB-Init, LDIF im Image, Stop-all-Profile |
| 41 | Admin-UI Cleanup + read-only Container-Status | `admin_containers`, Proxy read-only |
| 43 | Control Center Sidebar/Control-Panel | Threading-Stabilität |
| 44/45 | Archiv-Feature, LDAP-Fix, MVC-Split | `pages/` → `controllers/` + `views/` |
| 46 | Open-Topics-Umsetzungswelle | 120 Tests, Seed-Daten, Ratings, Webhooks, i18n vorbereitet |
| 47 | Container-Limits entfernt | keine `deploy.resources.limits` mehr |
| 48 | KI-Konfiguration ohne Voreinstellungen | Provider/Modell vom Betreiber, Embedding-Modell zwingend für RAG |
| 49 | **Mailcow komplett entfernt** | ADR-001 Option C, alle Code-/Config-/GUI-/Test-/Doku-Referenzen |

---

## 5. Requirement-Landschaft & Zuordnung (13 Dokumente)

Alle Dokumente in `docs/01_project_topics/` (Stand 17.12.2026, Rev. 49):

| # | Dokument | Typ | Status (Rev. 49) | Einordnung / Fazit |
|---|---|---|---|---|
| 1 | `00_DELTA_MASTER_BERICHT_KOMPLETT.md` | Analyse | Gesamtbericht (35 offene Punkte) | Ehrliche Ist-Analyse; Teile durch Rev. 46/48/49 überholt |
| 2 | `FINAL_VERIFICATION_REPORT_REV46.md` | Verifikation | PARTIAL WITH BLOCKERS | Statisch grün (120 Tests); Host-Gates offen |
| 3 | `IMPLEMENTATION_STATUS.md` | Tracker | Live-Tracker Rev. 46+ | Enthält WP-3.2 (Mailcow DONE Rev. 49); WP-5.x BLOCKED |
| 4 | `requirement_codebase_internationalization.md` | Backlog | PENDING (git-rule) | Rename-Serie benötigt `git mv` (AI darf kein Git) |
| 5 | `requirement_dev_test_consolidation.md` | Backlog | DONE (host-gated) | Symlinks entfernt, `dev_and_test/` kanonisch, Registry synced |
| 6 | `requirement_film_catalog_expansion.md` | Backlog | DONE (host-gated) | 16 Filme, 5 Franchises, CastCrew, Seeds 09/10, API |
| 7 | `requirement_identity_ldap_audit.md` | Backlog | BLOCKED (host) | Live-LDAP/Nextcloud-Probes brauchen Docker-Identity-Profil |
| 8 | `requirement_m4_ratings_reviews.md` | Backlog | DONE (host-gated) | Rating/Review + Moderation + Aggregates + API + GDPR |
| 9 | `requirement_m5_testing_external_apis.md` | Backlog | PARTIAL | TMDB-Client DONE; E2E/CI vorhanden; Live-Call host-gated |
| 10 | `requirement_mailcow_evaluation.md` | Backlog | **DONE (Rev. 49)** | Mailcow retired & komplett entfernt (ADR-001 Option C) |
| 11 | `REQUIREMENTS_MEDIA_AND_SEED_DATA.md` | Spec | DONE (host-gated) | 9 Poster, 9 Testfilme 100–108, Screenings, Master-Admin |
| 12 | `requirement_stalwart_mail_server.md` | Backlog | BLOCKED | Stalwart geplant; Flag-Contract-Entscheidung offen |
| 13 | `requirement_webmail_client_integration.md` | Backlog | BLOCKED | hängt von Stalwart (WP-5.0) ab; Client-Wahl JMAP/IMAP offen |

### Zuordnung-Kurzmatrix (Area → Dokumente → Umsetzungs-Ort)

| Bereich | Dokumente | Umsetzungs-Ort im Code |
|---|---|---|
| Sicherheit & Decoupling | Delta-Bericht, IMPLEMENTATION_STATUS | `kino/includes/integrations.php`, `auth.php`, `api/index.php` |
| Dev/Test & Tooling | dev_test_consolidation, IMPLEMENTATION_STATUS | `dev_and_test/**`, `tools_dev/*.py`, `stack_registry.json` |
| IAM / LDAP | identity_ldap_audit, Mail-ADR | `kino/includes/ldap_client.php`, `ldap/templates/*.tpl` |
| Mail-Backend | mailcow_evaluation (DONE), stalwart, webmail | **Mailcow entfernt (Rev. 49)**; Stalwart/Webmail nicht gebaut |
| Inhalte / Daten | film_catalog, MEDIA_AND_SEED_DATA | `kino/sql/08–10_*.sql`, `includes/personalities.php` |
| Reviews | m4_ratings_reviews | `write_review`, `admin_guestbook`, API `film_ratings` |
| Externe APIs/Tests | m5_testing_external_apis | `includes/tmdb_client.php`, CI, E2E-Suiten |
| i18n | codebase_internationalization | offen (git-gated) |

---

## 6. Beschlüsse & ADRs (Mailcow / Stalwart)

### 6.1 ADR-001 (Mail-Stack) — Status ACCEPTED

`docs/02_architecture_and_design/ADR-001-mail-stack.md`

- **Optionen:** A (Mailcow behalten) · B (durch Stalwart ersetzen) · C (Mailcow
  abschalten, Nextcloud owns Groupware; Webapp nutzt `MailOutbox`/SMTP).
- **Entscheidung (17.12.2026, Rev. 49):** **Option C** — Mailcow wird vollständig
  entfernt. Die Evaluation (`requirement_mailcow_evaluation.md`) ist **DONE**.
- **Offen bleiben:** Stalwart (M-8/WP-5.0) und Webmail (M-9/WP-5.1) als spätere
  Themen; eine notwendige Flag-Contract-Änderung (`integration_enabled('mail')`)
  ist noch nicht beschlossen (AGENT.md §10).

### 6.2 Rev. 49 — Was konkret entfernt wurde (Audit-Nachweis)

| Kategorie | Dateien / Aktion |
|---|---|
| Registry/Model | `stack_registry.json` (Zeile weg), `stack_model.py` (`mailcow`-Plan/Flag weg) |
| Executor/GUI | `stack_executor.py` (MAILCOW_DIR-Logik weg), `cinehaus_control_gui.py` (Zeile/Probe/Dialoge/Logs) |
| Proxy | `docker_proxy.py` (mailcow_ui-Check + Containergruppe weg) |
| Tests | MailcowPlanTest gelöscht; Test-Registry/Assertions bereinigt → **115 Tests grün** |
| Webapp | `iam_sync.php --mailcow` + `iam_mailcow*()`, `gruppenMitglieder()` entfernt; Views/SQL/OpenAPI bereinigt |
| LDAP | `svc_mailcow` + `LDAP_MAILCOW_BIND_PASS` aus Templates; LDIF neu gerendert |
| Dev-Config | `.env/.env.example` (`MAILCOW_*` weg), `integrations*.json`, `seed_infra.sh`, Kommentare |
| Doku | ADR-001 ACCEPTED; Requirements/README/ROADMAP/flach/guidelines/finops/current_state nachgeführt |
| Gelöscht | `dev_and_test/docker_dev/mailcow/` (README, LDAP.md, Override-Template) |
| Unverändert | `MailOutbox`/`mail.php`/SMTP-Simulation; zentrale Produktlogik |

### 6.3 Konsistenzprüfung (Ergebnis)

- Keine funktionalen Mailcow-Referenzen mehr im Code (nur historische Notizen).
- `python3 -m unittest`: **115 OK** · `code_audit.py`: clean · `bash -n`/`py_compile`: ok.
- `php -l` der geänderten PHP-Dateien: fehlerfrei (auf dem Docker-Host verifiziert).
- Rest-Mentions in Doku sind **bewusst** historisch (Rev. 32–41-Chroniken, Reports)
  bzw. explizite „entfernt (Rev. 49)"-Hinweise.

---

## 7. Künstliche Intelligenz & Konfiguration (Rev. 48)

### 7.1 Admin-Panel „Verwaltung → KI"

- **Keine Voreinstellungen (Rev. 48):** Endpoint und Modell sind leer, wenn der
  Betreiber sie nicht konfiguriert hat; das Formular erzwingt keine Werte.
- **Provider-Preset:** optionale Auswahlhilfe (füllt nur das Endpoint-Feld);
  Default ist `benutzerdefiniert` (`ki_provider_preset`).
- **Embedding-Modell (RAG):** zwingend, **kein Fallback aufs Chat-Modell** mehr;
  ohne Embedding-Modell wird nur die Wissensbasis-Indexierung abgelehnt (klare
  Meldung) — Chat/Verbindungstest funktionieren ohne.
- **Verbindungstest:** `GET /models` am Endpoint (nur erreichbares Modell-Hosting).
- **Keys:** verschlüsselt in der DB (AES-256, `KINO_SECRET_KEY`), nur maskiert
  angezeigt; Env-Var-Namen als Fallback (`ki_api_key_env`).

### 7.2 Betriebs-/Runtime-Kontext (Ist)

- Lokale Runtime: **LM Studio** auf `:1234` (Chat + Embeddings); Ollama `:11434`
  ist in der aktuellen Umgebung nicht erreichbar.
- Typische Embedding-Modelle: `text-embedding-nomic-embed-text-v1.5` (LM Studio),
  `nomic-embed-text` (Ollama).
- Wissensbasis: 11 aktive Artikel → **11 Chunks** nach Reindex; `KiLog` ohne Fehler;
  Verbindungstest „10 Modell(e) am Endpoint verfügbar" (im Rahmen der Rev.-48-
  Verifikation auf dem Host).

### 7.3 Wichtige Betriebsinvariante

LM Studio bindet standardmäßig `127.0.0.1:1234` (nur lokale Host-Sicht). Container
erreichen es über `host.docker.internal`; dafür muss LM Studio auf `0.0.0.0` lauschen
(`lms server start --bind 0.0.0.0`, „serve on local network") oder ein Forwarder
(`socat 172.17.0.1:1234 → 127.0.0.1:1234`) laufen. Dies ist eine bekannte
Infrastruktur-Randbedingung, keine Sicherheitslücke des Projekts.

---

## 8. Sicherheit, Datenschutz & Secrets

| Thema | Stand / Regel |
|---|---|
| Secrets | nur in `.env` (gitignored) bzw. Env; DB speichert nur Variablen-**Namen**; Admin-API-Keys AES-256 verschlüsselt |
| Auth | Session-Hardening, argon2id, Rollen `kunde` ⊂ `mitarbeiter` ⊂ `mgmt`, RBAC 8 Rollen |
| CSRF | zentrales `csrf_verify()` in Admin-/API-Formularen |
| Rate Limit | Login/API gesperrt (K-2 Lockout 10 Fehlversuche/15 min), Chat 20/10 min |
| Audit | `AenderungsLog` für sicherheits-/inhaltsrelevante Aktionen |
| XSS | alle Ausgaben über `e()` |
| SQL | Prepared Statements; App-User DML-only (Schema-Import nur root) |
| Abhängigkeits-/Integrations-Schutz | `integration_enabled()`; Integrationen ohne Flag = kein Netzwerkzugriff |
| DSGVO | `gdpr_delete.php` (Anonymisierung), Consent-Banner, Retention-Defaults |
| Offene Sicherheits-Findings | P1/P2-Lücken (C3/C4/C5/S1/S3/S4/I2/I4/N2/N4) aus dem Audit-Bericht |

---

## 9. Tests & Quality Gates

### 9.1 Statische Gates (Reproduzierbar, grün)

| Gate | Ergebnis (Rev. 49) |
|---|---|
| `python3 -m py_compile dev_and_test/tools_dev/*.py dev_and_test/tests/*.py` | OK |
| `python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py'` | **115 Tests OK** (nach Mailcow-Austrag) |
| `python3 dev_and_test/tools_dev/code_audit.py` | **clean – no findings** (exit 0) |
| `bash -n` über alle `dev_and_test/**/*.sh` | 0 Fehler |
| `php -l` der geänderten PHP-Dateien (Docker-Host) | fehlerfrei (6 + 7 Dateien) |

### 9.2 Host-/Runtime-Gates (teilweise offen)

| Gate | Status |
|---|---|
| `docker compose up` (dev Stack) | ausgeführt (db + web healthy) |
| DB-Import, Wissensbasis-Reindex (Rev. 48) | ausgeführt (11 Chunks, KiLog leer-Fehler) |
| `smoke.sh`, `e2e_core_only.sh`, `e2e_rbac.sh`, `restore_test.sh` | **offene Host-Gates** |
| PHPStan Level 5 / quality_gate.sh | **offene Host-Gates** |
| Live-LDAP-Audit (WP-3.0) | **BLOCKED** (Docker-Identity-Profil nötig) |

### 9.3 CI

`.github/workflows/ci.yml` enthält statische Jobs (`bash -n`, py_compile, unittest,
code_audit) sowie einen PHP-Gates-Job (PHP 8.5, php -l, PHPStan). Der erste CI-Lauf
steht noch aus.

---

## 10. Offene Punkte / Backlog

Quelle: `00_DELTA_MASTER_BERICHT_KOMPLETT.md` (35 Punkte) + `IMPLEMENTATION_STATUS.md`
(Rev. 46+). Viele der Punkte sind in Rev. 46 umgesetzt (siehe §5). Der folgende
Überblick zeigt den **verbleibenden** Handlungsbedarf:

### 10.1 Kritische Pfade (noch offen / zu verifizieren)

| ID | Thema | Status | Bemerkung |
|---|---|---|---|
| K-1 | Secure-Cookie hinter Reverse-Proxy | DONE (host-gated) | Env-Switch + `X-Forwarded-Proto` implementiert |
| K-2 | API-Brute-Force-Lockout | DONE (host-gated) | Lockout + Tests vorhanden; Live-Check offen |
| K-3 | Zentrale Route→Rolle-Tabelle | DONE (host-gated) | `route_guard()` im Router, Default-Deny |
| K-4 | Backup-Restore-Test + Cron | DONE (host-gated) | `restore_test.sh` + Doku; Cron-Einrichtung host-seitig |
| K-5 | Fehlende G1-/Rev.-42-Blueprints | DONE | im Archiv gefunden/verlinkt |

### 10.2 Weitere offene Punkte (Auszug)

| ID | Thema | Status | Blockade/Hinweis |
|---|---|---|---|
| H-1 / H-3 | MVC-Migration abschließen; Ordner-Vertrag | teilweise | MVC-Split Rev. 45 vorhanden (pages → controllers/views) |
| H-4 | Quality Gate (php -l + PHPStan) | DONE (host-gated) | Skripte/CI vorhanden; erster Lauf offen |
| H-10 | English-Mandate | PENDING | benötigt `git mv` (AI darf kein Git) |
| M-8 | Stalwart Mail Server | BLOCKED | ADR-001 entschieden (Option C) — Stalwart noch zu implementieren; Flag-Contract offen |
| M-9 | Webmail | BLOCKED | hängt von M-8 ab |
| WP-3.0 | LDAP-Live-Audit | BLOCKED | Docker-Identity-Profil + Host-Probes |
| M-7 | TMDB Live + E2E-Läufe | PARTIAL | Client/Cache/CI vorhanden; Live-Aufrufe host-gated |
| M-10 | Control Center Entscheidung | ENTSCHEIDUNG | — |
| — | Host-Gates | OFFEN | smoke, e2e, restore, PHPStan, DB-Importe auf Zielhost |
| — | CI erster Lauf | OFFEN | Workflow vorhanden |

### 10.3 Abhängigkeitsgraph (aktualisiert nach Rev. 49)

```text
H-11 (Dev/Test-Fundament) ──► K-4 (Backup-Restore-Test)
H-11 (Dev/Test-Fundament) ──► M-5 (Filmkatalog)  [umgesetzt]
H-11 (Dev/Test-Fundament) ──► M-6 (Medien/Seed) [umgesetzt]
H-1  (MVC-Migration) ──► H-3 (Ordner-Vertrag)
H-4  (Quality Gate) ──► M-7 (M5-Tests) / G-3 (CI)
H-10 (English Mandate) ──► G-5 (Code-Kosmetik)
M-5 (Filmkatalog) ──► G-1 (Demo-Seeds)
M-6 (Medien/Seed) ──► G-2 (AI-Poster-Varianten)
M-11 (Doku-Drift) ──► G-7 (Doku-Kleinkram)
```
*(Die frühere Mail-Blockade H-12 → M-8 → M-9 ist mit Rev. 49 aufgelöst: ADR-001
ACCEPTED, Mailcow entfernt. Stalwart/Webmail bleiben ohne Mailcow-Abhängigkeit offen.)*

---

## 11. Risiken & Abhängigkeiten

| Risiko | Auswirkung | Gegenmaßnahme / Stand |
|---|---|---|
| Die Doku/Planung hinkt dem Code hinterher (Doku-Drift) | Fehlentscheidungen möglich | Delta-Bericht §6 dokumentiert; `current_state.md` Rev. 46–49 nachgeführt |
| English-Mandate nicht vollständig (XL) | Offener Aufwand / Auditkosten | Regel bleibt; Rename-Serie manuell via `git mv` |
| Host-Gates nicht in CI ausgeführt | Regressionen bei PHP/DB unentdeckt | CI + quality_gate.sh bereit; erster Lauf ausstehend |
| Sicherheits-Restlücken (P1/P2, z. B. C3/C4/C5) | Angriffsflächen | `improvement_architecture_security.md` §11 listet Maßnahmen |
| KI-Runtime-Bindung (Lokal/LM Studio) | Chat/RAG hängt an lokaler Erreichbarkeit | Verbindungstest/Playground, klare Fehlermeldungen, Chat ohne RAG möglich |
| Mail-Stack fehlt (Rev. 49) | Keine echten Postfächer/Gateway | `MailOutbox` + SMTP-Simulator; Stalwart (WP-5.0) optional geplant |
| LDAP-Volumes enthalten Altkonto `svc_mailcow` | Verwirrung/Audit-Befund | Template bereinigt; `ldap-reset.sh --yes` für frischen Bootstrap |
| Einzelentwickler-/AI-Betrieb (Git-Regel) | Manuelle Schritte bremsen | Dokumentierte Git-Regeln, klare Runbooks |

---

## 12. Chat-Brief für externe Analyse

> Kopierbarer Brief für einen Analytechat (z. B. externer Reviewer/Auditor oder
> ein KI-Assistent mit Zugriff auf dieses Repository). Er enthält keine Secrets.

```text
Rolle: Du bist externer Software-Architekt/Auditor und prüfst das Projekt
KI_CINEHAUS (PHP 8.5, MariaDB 11.4, Apache mod_php, kein Framework, Docker-Compose
Dev-Stack). Ziel ist eine unabhängige Bewertung – KEINE Änderungen am Code.

Kontext:
- Anforderungen & Status: docs/01_project_topics/ (13 Dokumente,
  insb. 00_DELTA_MASTER_BERICHT_KOMPLETT.md, IMPLEMENTATION_STATUS.md,
  FINAL_VERIFICATION_REPORT_REV46.md, requirement_*.md).
- Architektur: docs/02_architecture_and_design/*, docs/flach/*, docs/guidelines/*.
- Aktueller Stand: Rev. 49 (17.12.2026).
  * Rev. 46: große Umsetzungswelle (Security/Dev-Test/Film/Reviews/Webhooks etc.),
    statisch verifiziert (115 Python-Tests, code_audit clean); Host-Gates offen.
  * Rev. 48: KI-Konfiguration ohne Voreinstellungen; Embedding-Modell zwingend
    für RAG (kein Fallback aufs Chat-Modell).
  * Rev. 49: Mailcow komplett entfernt (ADR-001 Option C); Stalwart/Webmail
    (WP-5.0/5.1) bleiben als spätere Themen offen.
- Mailcow ist NICHT mehr Teil des Systems: keine mailcow-Zeile im Control Center,
  keine MAILCOW_*-Env-Keys, kein svc_mailcow-LDAP-Konto, kein
  dev_and_test/docker_dev/mailcow/. MailOutbox/SMTP bleibt unverändert.
- Offene Lokale: 35 Punkte Delta-Bericht (viele in Rev. 46 adressiert), offene
  Host-Gates (smoke, e2e, restore, PHPStan), offener LDAP-Live-Audit,
  English-Mandate (git-gated), CI-Erstlauf.

Aufgaben:
1. Bewerte Architektur/Flag-Decoupling, Sicherheit (RBAC, CSRF, Rate-Limit,
   Secrets, Dependency-Hygiene) und Backup/Restore-Konzept.
2. Prüfe Konsistenz: Meldungen/Docs vs. tatsächlicher Code-Stand (Rev. 49).
3. Bewerte die Mailcow-Entscheidung (ADR-001 Option C) auf Nachvollziehbarkeit
   und Restrisiken (u. a. MailOutbox, geplanter Stalwart-Flag-Contract).
4. Nenne konkrete, priorisierte Maßnahmen (kein Code) für die nächsten 3 Schritte.
```

**Zugriff auf den Repo-Pfad:** `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem`

---

## 13. Anhang A — Revisions-Marker

| Marker | Inhalt (Kurz) |
|---|---|
| Rev. 46 | Open-Topics-Umsetzung: Security / Dev-Test / Filmkatalog / Reviews / Webhooks / Chat-Intents / Lite u. a. |
| Rev. 47 | `deploy.resources.limits` (CPU/RAM) aus den Compose-Dateien entfernt |
| Rev. 48 | KI-Formular ohne Voreinstellungen; klare Fehler für fehlendes Chat-/Embedding-Modell; curl_close-Deprecation (PHP 8.5) bereinigt |
| Rev. 49 | **Mailcow komplett entfernt** (ADR-001 Option C); Test-/Config-/LDAP-/Doku-Bereinigung |

Verweise: `docs/04_status_and_history/current_state.md` (Abschnitte 3z / 3z.1 / 3z.2).

---

## 14. Anhang B — Dateiverzeichnis (Auszug für Auditoren)

| Pfad | Zweck |
|---|---|
| `kino/` | Anwendung (pages/ controllers/ views/ includes/ api/ cli/ sql/ assets/) |
| `dev_and_test/` | alle Dev-/Test-Assets (docker_dev/, tests/, simulations/, tools_dev/, bin/) |
| `docs/01_project_topics/` | Anforderungen, Backlog, dieser Report |
| `docs/02_architecture_and_design/` | Architektur, ADRs, Integration-Decoupling, Control-Center-Protokoll |
| `docs/04_status_and_history/` | current_state, Historie, Aufwandsschätzung |
| `docs/guidelines/` + `docs/flach/` | Leitlinien und die englische Flach-Doku-Suite |
| `dev_and_test/tools_dev/stack_registry.json` | Dienst-Registry (11 Dienste nach Rev. 49) + Budget |
| `dev_and_test/tools_dev/cinehaus_control_gui.py` | Control Center (Host-GUI) |
| `dev_and_test/tools_dev/stack_executor.py` / `stack_model.py` | Plan-/Start-Logik (ohne Mailcow) |
| `dev_and_test/tools_dev/docker_proxy.py` | read-only Status-Proxy |
| `docs/02_architecture_and_design/ADR-001-mail-stack.md` | Mail-Stack-ADR (ACCEPTED, Option C) |

---

## 15. Anhang C — Glossar

| Begriff | Bedeutung |
|---|---|
| Core | Immer laufendes Grundsystem (Apache + PHP + MariaDB) |
| Integration / Flag | Optionale externe Komponente, per `integration_enabled()` schaltbar |
| `MailOutbox` | Warteschlange für ausgehende Mails (Queue/Simulation; blockiert Buchungen nie) |
| `KiLog` | Protokoll aller KI-Aufrufe (Tokens, Dauer, Fehler) |
| RAG | Retrieval-Augmented Generation: Wissensbasis-Artikel (Embeddings) im Chat-Kontext |
| ADR | Architecture Decision Record (z. B. ADR-001 Mail-Stack) |
| Control Center | Host-GUI (`cinehaus_control_gui.py`) für Container-Schalter/Start/Logs |
| Host-Gate | Test, der auf dem Ziel-/Docker-Host ausgeführt werden muss (nicht in der Sandbox) |
| `dev_and_test/` | Kanonischer Ort aller Dev-/Test-Werkzeuge (Rev. 46) |

---

*Ende des Reports — Stand Rev. 49 (17.12.2026). Reine Dokumentation für externes
Audit; keine Code-Änderungen in diesem Dokument enthalten.*