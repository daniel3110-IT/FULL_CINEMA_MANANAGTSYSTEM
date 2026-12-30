# Anforderung: „CINEHAUS Control GUI & Socket-Testumgebung" als eigenständiges Teilprojekt (Standalone)

> **Rev. 37** · Dokumentationsunterlage für die Ausgliederung von
> `tools/cinehaus_control_gui.py` und der gesamten Socket-/Simulations-Testumgebung
> aus dem Hauptprojekt `KI_CINEHAUS` in ein eigenständiges Teilprojekt
> (Arbeitsname: **cinehaus-control-center**).
> Quelle der Iz-Stand-Analyse: reale Dateien des Repos (siehe Kap. 2–3);
> Kalkulation: `docs/reference/status_history/effort_estimate_ai_vs_developers.md`, Kap. 9.
>
> **Status Rev. 41 (audited 2026-12-14):** Die Ausgliederung ist **nicht** in
> diesem Repository umgesetzt (Ziel: separates Repo). `admin_docker.php` wurde
> entfernt; die Web-UI hat nur noch die read-only Seite `admin_containers.php`
> (Proxy ohne Schreibendpunkte). Vollständiger Abgleich: §8.

---

## 1. Projektziel & Abgrenzung

### 1.1 Warum Ausgliederung?

| Ziel | Begründung (realer Befund) |
|---|---|
| **Unabhängige Testbarkeit** | GUI und Socket-Testumgebung dürfen ohne laufendes Hauptsystem (keine `kino/`-App, keine DB-Seeds, kein Web-Stack) testbar sein. Heute verweisen beide auf `docker/dev/docker-compose.yml` und `kino/sql/` im Haupt-Repo. |
| **Hardware-/Backend-Simulation** | Die Testumgebung (docker_proxy + Simulatoren + db_probe) soll ohne echte Container/Docker-Daemon lauffähig sein (Mock-Profil), damit CI/Smoke-Tests auf beliebigen Hosts laufen. |
| **Versionierung & Release** | Das Control-Tooling entwickelt sich schneller (Rev. 33–37) als der Haupt-Stack; eigene Versionszyklen vermeiden Kopplung. |
| **Wiederverwendbarkeit** | Das Modul ist generisch: „Docker-Stack per Desktop-GUI + HTTP-Proxy steuern" – auch für andere Projekte nutzbar. |

### 1.2 Abgrenzung (was NICHT ausgegliedert wird)

- `kino/` (Web-App), `docker/dev/` (Compose-Stack), `kino/sql/` (Schema) bleiben im Hauptprojekt.
- `kino/includes/docker_client.php` + `kino/pages/admin_docker.php` (PHP-Clients, 291 Z. ges.)
  bleiben im Hauptprojekt – sie sprechen künftig nur noch generisch über die
  **Proxy-HTTP-Schnittstelle** (Env `DOCKER_PROXY_URL`/`DOCKER_PROXY_TOKEN`) mit dem
  ausgegliederten Modul. Der Proxy-Vertrag (Kap. 3.1) bleibt dabei **byte-kompatibel**.
- `docs/guides/03_guides/GUIDE_Test_Environment.md` bleibt im Hauptprojekt (verweist auf das neue Modul).

---

## 2. Code-Inventar (Ist-Zustand, gemessen am Repo)

| Datei | LOC | Rolle | Abhängigkeiten |
|---|---:|---|---|
| `tools/cinehaus_control_gui.py` | **1.142** | Steuerungs-GUI (CustomTkinter), Rev. 36 | Stdlib (`json, os, queue, shutil, subprocess, threading, tkinter, urllib.request, webbrowser, pathlib`) + `customtkinter` (mit freundlichem Startfehler bei Fehlen) |
| `tools/docker_proxy.py` | **249** | Socket-/HTTP-Brücke (127.0.0.1:9736) | Nur Stdlib (`http.server`, `hmac`, `subprocess`, `urllib.request`, `secrets`) |
| `simulations/_common/http_base.py` | 130 | Gemeinsamer Mock-Handler (Zahlungs-API) | Stdlib |
| `simulations/_common/fake_data.py` | 122 | Fiktive Testdaten (Luhn-Karten, Konten, Txn-IDs) | Stdlib |
| `simulations/paypal/server.py` | 34 | PayPal-Mock (Port 8081) | `http_base` |
| `simulations/stripe/server.py` | 35 | Stripe-Mock (Port 8082) | `http_base` |
| `simulations/credit_card/server.py` | 41 | Kreditkarten-Mock (Port 8083) | `http_base` |
| `simulations/mail/server.py` | 205 | Mail-Mock: HTTP 8084 + **SMTP :2525** | Stdlib (`socketserver`, `threading`) |
| `simulations/simctl.sh` | 84 | Lifecycle-CLI (start/stop/status/logs/clean) | bash, docker |
| `simulations/*/Dockerfile` (4×) | ~8/Datei | Ephemere Mock-Container (`--rm`) | python:slim |
| `tests/db_probe.py` | 80 | **Roher TCP-Socket-Test** MariaDB :3306 (Handshake-Parse) | `socket` |
| `kino/includes/docker_client.php` | 104 | PHP-Client der Proxy-API (bleibt im Hauptprojekt) | curl/ext-http |
| `kino/pages/admin_docker.php` | 187 | Admin-UI für den Proxy (bleibt im Hauptprojekt) | – |
| **Gesamt (auszugliedernder Kern)** | **≈ 2.022** | GUI + Proxy + Simulationen + Probe | |

**GUI-Struktur (gemessen):** 2 Klassen (`Gauge` Z. 286, `ControlCenter` Z. 338),
8 Modul-Funktionen (`state_color`, `run_compose`, `compose_up`, `_publisher_port`,
`parse_ps`, `read_cpu_times`, `read_meminfo`, `read_disk`), ~30 Methoden der
`ControlCenter`-Klasse. Konstanten: `SERVICES` (8 Services inkl. Profile),
`HTTP_SERVICES = {web, phpmyadmin, nextcloud, lam}`,
`FALLBACK_PORTS = {web: 8081, phpmyadmin: 8082, nextcloud: 8080, lam: 8085}`,
`STATIC_ENDPOINTS = {db: intern :3306, ldap: intern :389, …}`.
Metriken ohne psutil: CPU/RAM aus `/proc`, Disk via `shutil.disk_usage`.

---

## 3. Socket-Content-Inventar (Ist-Zustand, detailliert aus dem Code)

> **Wichtige Klarstellung (Ehrlichkeit vor Marketing):** Die GUI selbst
> verwendet **keine Rohe-Sockets** – sie steuert Docker über `subprocess`
> (docker-CLI) und prüft HTTP-Endpunkte über `urllib.request`. Die echten
> Socket-/Netzwerk-Inhalte des Systems sitzen an **drei Stellen**:
> (1) dem HTTP-over-TCP-Proxy `docker_proxy.py`, (2) den Simulations-Mocks
> (HTTP + echter SMTP-Socket-Server), (3) `db_probe.py` (roher TCP-Check mit
> MySQL-Handshake-Parse). Alle folgenden Spezifikationen sind **1:1 aus dem
> Code** übernommen – keine erfundenen Befehle.

### 3.1 `docker_proxy.py` – HTTP-over-TCP-Brücke (Port 9736)

**Verbindungsaufbau:** TCP, `ThreadingHTTPServer` auf `127.0.0.1:9736`
(Env `DOCKER_PROXY_PORT`); Erreichbarkeit: Host-LAMP via `127.0.0.1:9736`,
Container via `host.docker.internal:9736`.

**Authentifizierung:** Header `X-Proxy-Token: <token>`, Vergleich in
**constant time** (`hmac.compare_digest`). Token-Quelle (in dieser Reihenfolge):
Env `DOCKER_PROXY_TOKEN` → Datei `tools/.docker_proxy_token` (beim ersten Lauf
generiert: `secrets.token_hex(24)`, `chmod 600`, einmalig auf Konsole ausgegeben).

**Rate-Limit:** 60 Requests/Minute pro Peer (Gleitendes Fenster, `time.monotonic`),
Überschreitung → HTTP 429 `{"error":"rate limit exceeded"}`.

**Endpunkte & Payloads (vollständig, aus `ProxyHandler`):**

| Methode | Pfad | Request-Payload | Antwort (JSON) | Fehlerfälle |
|---|---|---|---|---|
| GET | `/status` | – | `{"rc": <int>, "output": "<compose ps --format json>"}` | 401 (Token), 429, 500 (rc≠0) |
| GET | `/logs?service=<s>&tail=<n>` | Query-Parameter | `{"rc": <int>, "logs": "<Zeilen>"}` | 400 (Service nicht in Whitelist), tail-Clamp 1–2000 (Default 200) |
| GET | `/connections` | – | `{"checks": [ … 7 Reachability-Tests … ]}` | – |
| POST | `/action` | `{"service": "<s>", "action": "start\|stop\|restart\|remove"}` | `{"rc": <int>, "output": "<text>"}` | 400 (Whitelist), 400 (ungültiges JSON), 500 |
| POST | `/up` | `{"profiles": ["tools", …]}` (Filterung auf Whitelist) | `{"rc": <int>, "output": "<text>"}` | Timeout **300 s** |
| POST | `/down` | – | `{"rc": <int>, "output": "<text>"}` | Timeout **120 s** |
| – | sonst | – | – | 404 `{"error":"unknown endpoint"}` |

**Whitelists (Kern der Sicherheits-Architektur):**
- Services: `web, db, phpmyadmin, nextcloud, ldap, lam`
- Aktionen: `start, stop, restart, remove` (Mapping: `remove` → `docker compose rm -sf <s>`)
- Profile: `tools, nextcloud, identity, talk`

**Timeouts:** Standard-Subprocess-Timeout 30 s (`run()`), `/up` 300 s, `/down` 120 s;
HTTP-Probes 3 s, `docker exec`-Probes 8 s. Exit-Codes: 124 = Timeout, 127 = „docker/compose not installed".

**`/connections` – die 7 realen Reachability-Checks:**

| # | Name | Ziel | Mechanik |
|---|---|---|---|
| 1 | `lmstudio_host` | `http://127.0.0.1:1234/v1/models` | HTTP-Probe (ok = 200–399) |
| 2 | `ollama_host` | `http://127.0.0.1:11434/v1/models` | HTTP-Probe |
| 3 | `web_to_host_lmstudio` | Container `cinehaus-web` → `host.docker.internal:1234` | `docker exec` + `curl -sf` |
| 4 | `web_to_db` | Container → `db:3306` | `docker exec` + `bash /dev/tcp/db/3306` |
| 5 | `web_to_ldap` | Container → `ldap:389` | `docker exec` + `bash /dev/tcp/ldap/389` |
| 6 | `nextcloud_ui` | `http://127.0.0.1:8080/` | HTTP-Probe |
| 7 | `mailcow_ui` | `http://127.0.0.1:8083/` | HTTP-Probe |

Antwortstruktur je Check: `{"name", "label", "result": {"ok": bool, "status": int, "url": str[, "error": str ≤120 Z.]}}`
bzw. bei exec-Probes `{"ok": bool, "detail": "<≤200 Z.>"}`.

### 3.2 GUI-Kommunikation (`cinehaus_control_gui.py`) – „Soft-Socket"-Schicht

| Kanal | Mechanik | Details (aus Code) |
|---|---|---|
| Docker-Steuerung | `subprocess.run(["docker","compose",…])` | Timeout 120 s (`run_compose`); CWD = `docker/dev` (aus GUI-Pfad abgeleitet) |
| Status-Polling | `docker compose ps --format json` → `parse_ps()` | Auto-Refresh alle 5 s; Zustände: running/exited/created/restarting/paused/dead |
| Log-Stream | `subprocess.Popen(["docker","compose","logs","-f",…], PIPE)` | Thread + `queue.Queue`, UI-Update via `after()` (Thread-Safety-Muster) |
| Log-Pfad | `docker compose ps -q <s>` + `docker inspect --format '{{.LogPath}}'` | Anzeige `/var/lib/docker/containers/<id>/<id>-json.log` |
| Host-Metriken | `/proc/stat`, `/proc/meminfo`, `shutil.disk_usage` | Kein psutil; CPU/RAM/Disk-Gauges |
| Connection-Tests | `urllib.request.urlopen(url, timeout=3)` | LM Studio :1234, Ollama :11434, Nextcloud :8080, Mailcow :8083 + `docker exec`-Probes (analog Proxy) |

### 3.3 Simulations-Testumgebung (`simulations/`) – echte Sockets

**Gemeinsames Zahlungs-API** (`http_base.py`, identisch für paypal:8081, stripe:8082, credit_card:8083):

| Methode | Pfad | Payload | Antwort |
|---|---|---|---|
| GET | `/api/health` | – | `{"status":"ok","dienst":"<name>"}` |
| GET | `/api/fake_data` | – | generierte Fake-Datensätze (`fake_data.py`) |
| POST | `/api/zahlung` | `{"betrag": float, "waehrung": "EUR"[, "anbieter": str, "karte": str]}` | `{"transaktion_id", "status": "bestätigt"\|"fehlgeschlagen", "betrag", "waehrung", "anbieter"[, "grund"]}` |
| OPTIONS | * | CORS-Preflight | 204 + `Access-Control-Allow-*` |

**Validierungs-/Szenario-Logik (real, aus `zahlung_verarbeiten`):**
- `betrag` ≤ 0 oder > 10000 → `fehlgeschlagen`, Grund „Betrag außerhalb 0–10000"
- nicht-numerische Kartennummer → „Kartennummer ungültig"
- Szenario-Karte `4000000000000002` (oder endet auf `0002`) → „Guthaben nicht ausreichend"
- ohne Karte: Zufallsentscheidung mit 90 % Erfolgsquote (Grund „Zufälliges Fehlszenario (Simulation)")
- Fehler-Formate: 400 `{"fehler":"Ungültiges JSON","code":400}`, 404 `{"fehler":"Unbekannter Pfad","code":404}`

**Mail-Simulator (ein Container, zwei echte Sockets):**
- **SMTP :2525** (`socketserver.StreamRequestHandler`): EHLO/AUTH LOGIN werden
  akzeptiert (nicht geprüft), DATA wird erfasst – echter SMTP-Intake für Tests.
- **HTTP :8084:** `POST /api/send` `{"an","von","betreff","text"[,"anlage_b64","anlage_name"]}`,
  `GET /api/mails` (Metadaten), `GET /api/mails/<id>` (komplett inkl. Anhang),
  `DELETE /api/mails` (leeren), `GET /` (HTML-Ansicht).
- Mail-ID: `secrets.token_hex(8)`; Postfach thread-sicher via `threading.Lock`;
  ephemerer Betrieb (`--rm`, Container-Name immer `cinehaus-sim-<dienst>`).

### 3.4 `tests/db_probe.py` – roher TCP/Handshake-Test

TCP-Verbindung `socket.create_connection(("127.0.0.1", 3306), timeout=5)`;
liest den MySQL-Handshake (`recv(65536)`, Prüfbyte `data[4] == 10`,
Server-Version bis `\x00`), danach Anmeldungs-Tests mit bekannten Zugängen.
Reines Diagnose-Skript (ändert nichts an der DB).

### 3.5 Schnittstellen zum Hauptprojekt (für Standalone zu entkoppeln/mocken)

| # | Schnittstelle (real) | Ort | Entkopplung im Standalone |
|---|---|---|---|
| S1 | `COMPOSE_DIR = <repo>/docker/dev` | `docker_proxy.py` Z. 36, GUI-Pfadlogik | Config-Variable `CINEHAUS_COMPOSE_DIR`; Mock-Profil ohne Compose |
| S2 | `docker compose ps/logs/up/down/rm` | GUI + Proxy | Backend-Abstraktion: `DockerBackend` (echt) / `MockBackend` (deterministische simulierte Antworten) |
| S3 | Container-Namen `cinehaus-web`, `cinehaus-db`… | Proxy-Checks, Logs | Aus Config (Compose-Projektname) ableiten |
| S4 | `kino/sql/cinehausdb.sql` + `initdb/` | DB-Erststart | Nur für E2E-Test relevant → entfällt; Mock-DB-Port reicht |
| S5 | LM Studio/Ollama/Mailcow-Probes (:1234/:11434/:8083) | `/connections`, GUI-Tests | Probes sind bereits fehlertolerant (`ok:false` statt Exception) → als Mock-Checks konfigurierbar |
| S6 | `DOCKER_PROXY_TOKEN` / `.docker_proxy_token` | Proxy + PHP-Client | Token-Vertrag **unverändert** übernehmen (Kompatibilität mit `docker_client.php`) |
| S7 | `test_credentials.md` / `.env` | Simulationen | Fiktive Daten sind repo-tauglich; `.env` nur als `.env.example` mitgeben |

---

## 4. Funktionale Anforderungen (FR)

### 4.1 Steuerungs-GUI (`cinehaus_control_gui.py` → `control_gui.py`)

| ID | Anforderung | Quelle (real) |
|---|---|---|
| FR-G1 | Dark-Theme-Layout im LAMP+-Stil: Sidebar (Service-Liste mit Status-Punkten, „n/8 aktiv"-Zähler, Profil-Toggles, Connection Tests, Help, Footer mit Connection + RAM%), Hauptbereich (Start All/Stop All, CPU/RAM/Disk-Donut-Gauges, Service-Tabelle, Log-Panel) | Rev. 36, bestehend |
| FR-G2 | Statusfarben: GRÜN = läuft (running), ROT = gestoppt (exited/dead), GELB = wartet (created/restarting/paused), HELLGRAU = unbekannt | Rev. 36 |
| FR-G3 | Pro Zeile: Start/Stop/Restart/Logs/Admin-Buttons; Einzelstart jedes Containers (auch innerhalb von Profile-Services) | Rev. 36 |
| FR-G4 | Globale Aktionen: **Start All** (`docker compose --profile … up -d --build`, Profile nur aus aktiven Checkboxen) und **Stop All** (`docker compose down`) mit Statusmeldung im Log-Panel | Rev. 36/37 |
| FR-G5 | Status-Polling alle 5 s; Auto-Refresh ohne UI-Einfrieren (Worker-Threads + `after()`) | bestehend |
| FR-G6 | Log-Panel: Service-Dropdown, Tail (Default 200), Load, **Stream (live)** via `logs -f`, **Copy** (Zwischenablage für externe Prüfung), Clear, Log-Datei-Pfad-Anzeige (`docker inspect .LogPath`) | Rev. 36b |
| FR-G7 | URL-Verhalten: Klick auf Port/URL kopiert in Zwischenablage **und** öffnet Standardbrowser; TCP-Endpoints nur kopieren | Rev. 36 |
| FR-G8 | Connection Tests: LM Studio :1234, Ollama :11434, Nextcloud :8080, Mailcow :8083 + Container-zu-Host-Bridge (host.docker.internal) und DB :3306 | bestehend |
| FR-G9 | Host-Metriken ohne psutil: CPU/RAM aus `/proc`, Disk via `shutil.disk_usage` | bestehend |
| FR-G10 | **Neu (Standalone):** Start ohne vorhandene `docker/dev`-Struktur über `CINEHAUS_COMPOSE_DIR` oder `--mock`-Modus (MockBackend, FR-S6) | neu |
| FR-G11 | **Neu:** Konfigurierbare Service-Liste (YAML/TOML statt hartcodierter `SERVICES`-Konstanten), damit das Modul stack-agnostisch ist | neu |

### 4.2 Socket-Testumgebung & Protokoll-Spezifikation

| ID | Anforderung | Quelle (real) |
|---|---|---|
| FR-S1 | Proxy-Vertrag **byte-kompatibel** übernehmen: alle 6 Endpunkte (`/status`, `/logs`, `/connections`, `/action`, `/up`, `/down`) mit identischen Payloads/Antwortformen (Kap. 3.1) – Pflicht, damit `docker_client.php` im Hauptprojekt unverändert funktioniert | bestehend |
| FR-S2 | Auth `X-Proxy-Token` (constant-time), Token-Generierung (48 Hex-Zeichen, chmod 600), Rate-Limit 60/min (429) unverändert | bestehend |
| FR-S3 | Whitelist-Mechik (Services/Aktionen/Profile) bleibt; Konfigurierbarkeit über Config (FR-G11) | bestehend |
| FR-S4 | Zahlungs-Mock-API unverändert: `/api/health`, `/api/fake_data`, `/api/zahlung` inkl. Szenario-Karte `…0002`, Betragsvalidierung 0–10000, 90 %-Zufallserfolg, CORS-OPTIONS | bestehend |
| FR-S5 | Mail-Mock unverändert: SMTP :2525 (EHLO/AUTH LOGIN/DATA-Capture) + HTTP :8084 (`/api/send`, `/api/mails[/<id>]`, DELETE, HTML-View) | bestehend |
| FR-S6 | **Neu – MockBackend/Latenz-/Fehlersimulation:** deterministischer Modus ohne Docker (Status-Wechsel simulierbar, Latenz-Injektion, Fehlerinjektion 401/429/500/Timeout) für CI und GUI-Demos | neu |
| FR-S7 | **Neu – Protokoll-Doku:** separate `PROTOCOL.md` im neuen Repo mit Kap. 3.1–3.4 als verbindlicher Spezifikation (Endpunkte, Payloads, Statuscodes, Timeouts, Exit-Codes 124/127) | neu |
| FR-S8 | `db_probe.py` als Diagnose-Werkzeug übernehmen (roher TCP-Check + Handshake-Parse), Host/Port konfigurierbar | bestehend |
| FR-S9 | `simctl.sh`-Lifecycle (start/stop/status/logs/clean) übernehmen; im Mock-Modus ohne Docker lauffähig | bestehend |

---

## 5. Nicht-funktionale Anforderungen (NFR)

| ID | Anforderung | Begründung (real) |
|---|---|---|
| NFR-1 | **Entkopplung:** Keine Dateisystem-Abhängigkeit vom Haupt-Repo; COMPOSE_DIR, Container-Prefix und Service-Liste ausschließlich über Config/Env | heute hardcoded (S1/S3) |
| NFR-2 | **Thread-Safety:** Alle Docker-/Socket-Aufrufe in Worker-Threads, UI-Updates ausschließlich via `after()`/Queue – kein Tk-Call aus FremdsThreads | bestehendes Muster, beizubehalten |
| NFR-3 | **Reconnect-/Fehlertoleranz:** Proxy nicht erreichbar → strukturierte Fehlerantwort (`{"ok":false,…}`), kein Crash; GUI degradieren auf „unbekannt" statt Exception (Vorbild: `docker_client.php` „returns structured array instead of throwing") | bestehend |
| NFR-4 | **Portabilität:** Nur Python-Stdlib + optional customtkinter; läuft auf Ubuntu/Debian (Ziel), keine pip-Pflicht-Pakete; Tkinter als Systempaket dokumentieren | bestehend (TOOLS_GUIDE) |
| NFR-5 | **Sicherheit:** Proxy bleibt an `127.0.0.1` gebunden (nie `0.0.0.0` ohne Auth-Bedingung); Whitelist denies-by-default; Token-Datei chmod 600; keine Secrets im Repo (nur `.env.example`) | bestehend |
| NFR-6 | **Wartbarkeit:** Klare Schichttrennung (bereits im GUI-Header dokumentiert: „Docker layer lives in plain module functions; GUI class only orchestrates"); im neuen Repo zusätzlich: `backends/` (docker|mock), `protocol/` (Payload-Validierung), `tests/` | bestehend, auszubauen |
| NFR-7 | **Observability:** Strukturierte Logs (Proxy: ruhig, keine Access-Logs außer Debug-Modus; GUI: Terminal-Panel mit Zeitstempeln); Exit-Codes dokumentiert (124/127) | bestehend |
| NFR-8 | **Kompatibilitätsschutz:** `PROTOCOL.md` ist versioniert; Änderungen an Endpunkten/Payloads nur mit Major-Version + Migrationshinweis (Kunden: `docker_client.php`, `admin_docker.php`) | neu |

---

## 6. Migrations- & Refactoring-Bedarf (To-Dos)

Zielstruktur des neuen Repos `cinehaus-control-center`:

```
cinehaus-control-center/
├── README.md                    # Setup, Start, Mock-Modus, Troubleshooting (aus TOOLS_GUIDE.md)
├── PROTOCOL.md                  # Socket-Protokoll-Spezifikation (FR-S7, = Kap. 3.1–3.4 dieser Doku)
├── requirements.txt             # customtkinter (optional), sonst stdlib-only
├── .env.example                 # DOCKER_PROXY_TOKEN/-PORT, CINEHAUS_COMPOSE_DIR, SIM_*-Ports
├── src/
│   ├── control_gui.py           # aus tools/cinehaus_control_gui.py (Refactoring: FR-G10/G11)
│   ├── docker_proxy.py          # aus tools/docker_proxy.py (COMPOSE_DIR → Config)
│   ├── backends/                # docker_backend.py | mock_backend.py (FR-S6)
│   ├── config.py                # Service-/Profil-Liste, Ports, Pfade (FR-G11)
│   └── diagnostics/db_probe.py  # aus tests/db_probe.py (Host/Port konfigurierbar)
├── simulations/                 # 1:1 aus Hauptprojekt (paypal/stripe/credit_card/mail/_common/simctl.sh)
├── tests/                       # pytest: Payload-Validierung, MockBackend, Proxy-Endpunkte, Rate-Limit
└── scripts/start.sh             # GUI + Proxy + (optional) Simulationen
```

**Konkrete To-Dos:**
1. **Kopieren:** GUI, Proxy, `simulations/` (komplett inkl. Dockerfiles + `_common/`), `db_probe.py`, `simctl.sh`, `TOOLS_GUIDE.md` (Inhalt → README), `test_credentials.md` (fiktive Daten).
2. **Entkoppeln:** `COMPOSE_DIR`/Service-Konstanten → `config.py` + `.env` (S1/S3); Container-Prefix konfigurierbar.
3. **MockBackend** bauen (S2/S5): deterministische `ps`-JSON-Strings, simulierte Log-Zeilen, Latenz-/Fehlerinjektion.
4. **Tests:** Proxy-Endpunkte (inkl. 401/429/400/404/500-Pfade), Simulations-API (Szenario-Karte, Betragslimits), `parse_ps()` mit echten `compose ps --format json`-Fixtures.
5. **Doku:** README (Setup ohne sudo-Hinweis, python3-tk, docker-Gruppe), PROTOCOL.md, Migrationshinweis im Hauptprojekt (TOOLS_GUIDE.md → Verweis auf neues Repo).
6. **Rückbau im Hauptprojekt:** `tools/cinehaus_control_gui.py` + `docker_proxy.py` + `simulations/` entfernen bzw. auf Verweise umstellen; `docker_client.php`/`admin_docker.php` bleiben (nur Env-Adjustierung `DOCKER_PROXY_URL`).
7. **Versionierung:** Initial-Release `v1.0.0` = Proxy-Vertrag „as-is" (Kompatibilitätsbasis für Phase 2).

---

## 7. Abnahmekriterien

1. GUI und Proxy laufen aus dem neuen Repo **ohne** Hauptprojekt-Checkout (Echtbetrieb gegen ein beliebiges Compose-Verzeichnis via `CINEHAUS_COMPOSE_DIR`).
2. `--mock`-Modus: GUI + Proxy vollständig bedienbar **ohne** Docker-Daemon (CI-fähig, deterministisch).
3. `docker_client.php` des Hauptprojekts funktioniert unverändert gegen den neuen Proxy (Vertragstest in `tests/`).
4. Alle 4 Simulatoren antworten spezifikationskonform (`/api/health`-Check + Szenario-Karte `…0002` → „fehlgeschlagen").
5. `db_probe.py` meldet korrektes TCP/Handshake-Ergebnis gegen eine laufende MariaDB.
6. Sprach- und Stilkonsistenz pro Datei (Bestandskonvention: Doku DE/EN gemischt wie im Hauptprojekt, Code-Kommentare englisch – keine Migration nötig, aber je Datei konsistent).

---

*Erstellt: Rev. 37 · Basis: reale Datei-Analyse vom 14.12.2026 (GUI 1.142 Z., Proxy 249 Z., Simulationen 651 Z., db_probe 80 Z.). Kalkulation: siehe `effort_estimate_ai_vs_developers.md`, Kap. 9.*

---

## 8. Compliance-Audit gegen den Rev.-41-Stand (2026-12-14)

**Gesamtergebnis:** Die Rev.-37-**Ausgliederung** (separates Repo
`cinehaus-control-center`) ist in diesem Repository **nicht umgesetzt**. Die
Alt-Komponenten (GUI, Proxy, Simulationen, `db_probe`) existieren, aber Rev. 41
hat den Web-Vertrag bewusst auf read-only geändert und `admin_docker.php`
entfernt. FR-S1/NFR-8 sind deshalb nicht erfüllbar, ohne Rev. 41 rückgängig zu
machen – **Entscheidung erforderlich** (separates Repo vs. Supersession).

Legende: `[I]` implemented · `[P]` partial/deviating · `[M]` missing.

| ID | Status | Befund / Datei |
|---|---|---|
| FR-G1 | [P] | Sidebar, Gauges, Tabelle, Log-Panel vorhanden; Zähler `n/11` statt `n/8`, Profil-Checkboxen durch Presets ersetzt (`tools/cinehaus_control_gui.py`) |
| FR-G2 | [I] | Statusfarben `STATE_COLORS` (running/exited/created/…), GUI Z. ~92 |
| FR-G3 | [I] | Start/Stop/Restart/Logs/Admin je Zeile (`_make_row`, `service_action`) |
| FR-G4 | [I] | Start/Stop all über `stack_executor`; Presets Full/Core/Custom |
| FR-G5 | [I] | 5-s-Polling via Worker-Threads + `after()` |
| FR-G6 | [I] | Log-Dropdown, Tail, Load, Stream, Copy, Save, LogPath |
| FR-G7 | [I] | URL kopieren+öffnen; TCP nur kopieren (`open_endpoint`) |
| FR-G8 | [P] | Nextcloud/Mailcow/web→DB bleiben; LM Studio/Ollama-Probes in Rev. 41 entfernt |
| FR-G9 | [I] | `/proc/stat`, `/proc/meminfo`, `shutil.disk_usage` |
| FR-G10 | [M] | kein `CINEHAUS_COMPOSE_DIR`, kein `--mock` (GUI/Proxy) |
| FR-G11 | [P] | konfigurierbare Liste als `tools/stack_registry.json` (statt YAML/TOML), repo-spezifisch |
| FR-S1 | [P]/dev | **Vertrag geändert:** nur `GET /status`, `/logs`, `/containers`, `/connections`; `POST → 405`; keine `/action`,`/up`,`/down` (`tools/docker_proxy.py`) |
| FR-S2 | [P] | Token 48 Hex/chmod 600/constant-time + 60/min für GET; POST-Rate-Limit entfällt mit den Schreibpfaden |
| FR-S3 | [P] | Service-Whitelist nur noch für `/logs`; Actions/Profile entfernt |
| FR-S4 | [I] | Zahlungs-Mocks unverändert (`simulations/_common/http_base.py`), Host-Ports 8181–8183 |
| FR-S5 | [I] | Mail-Mock HTTP 8184 + SMTP 2525 (`simulations/mail/server.py`) |
| FR-S6 | [M] | kein MockBackend, keine Latenz-/Fehlerinjektion |
| FR-S7 | [P] | kein separates `PROTOCOL.md`; aktueller Vertrag in `docs/archive/architecture_v2/08_control_center_protocol.md` |
| FR-S8 | [I] | `tests/db_probe.py` (80 Z.); Host/Port per `CINEHAUS_DB_PROBE_HOST/PORT` oder argv; `pymysql` optional |
| FR-S9 | [P] | `simulations/simctl.sh` vorhanden, aber Docker-only (kein Mock-Modus) |
| NFR-1 | [M] | `COMPOSE_DIR`/Container-Prefix/Service-Liste nicht vollständig über Env/Config entkoppelt |
| NFR-2 | [I] | Thread-Safety-Muster (Worker + Queue + `after()`) eingehalten |
| NFR-3 | [I] | Proxy-Client liefert strukturierte Fehler; GUI degradiert auf „unknown“ |
| NFR-4 | [I] | Python-Stdlib + optional customtkinter |
| NFR-5 | [P] | Default `127.0.0.1`; Docker-Modus `172.17.0.1` (Token); Token-Datei seit Rev. 41 korrekt ignoriert |
| NFR-6 | [P] | `stack_model`/`stack_executor` getrennt; keine `backends/mock`-Schicht |
| NFR-7 | [P] | ruhiger Proxy + GUI-Log; Exit-Codes 124/127 nicht zentral dokumentiert |
| NFR-8 | [P]/dev | Vertragsänderung Rev. 41 ohne Major-Version; jetzt in `08_control_center_protocol.md` dokumentiert |
| §6 Zielstruktur | [M] | kein `cinehaus-control-center/`-Repo/Package (`src/`, `backends/`, `tests/`, `PROTOCOL.md`, `scripts/start.sh`) |
| Abnahme 1 | [M] | Betrieb ohne Hauptprojekt-Checkout nicht möglich (Pfade fixiert) |
| Abnahme 2 | [M] | kein `--mock`-Modus |
| Abnahme 3 | [P] | `docker_client.php` funktioniert gegen den **read-only** Proxy, nicht gegen den Rev.-37-Schreibvertrag |
| Abnahme 4 | [I] | 4 Simulatoren spezifikationskonform (Szenario-Karte `…0002` → fehlgeschlagen) |
| Abnahme 5 | [P] | `db_probe.py` prüft Handshake, Host/Port nicht konfigurierbar |
| Abnahme 6 | [I] | Sprach-/Stilkonsistenz eingehalten |

**Empfehlung:** Rev. 37 als Anforderung für ein **separates Repository**
weiterführen (dort `backends/`, `--mock`, `PROTOCOL.md`, Schreib-Proxy). Im
Hauptprojekt bleibt der read-only Rev.-41-Vertrag; `admin_docker.php` wird
nicht wiederhergestellt.
