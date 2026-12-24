# Anforderung: Verwaltungspanel-Konsolidierung & Docker-Status-Widget

> **Rev. 38** · Behebt drei kritische Regressionen nach Umsetzung von Rev. 37
> (Standalone Control GUI & Socket-Testumgebung).
> Quelle der Ist-Analyse: reale Dateien des Repos (`kino/index.php`,
> `kino/pages/admin_panel.php`, `kino/pages/admin_films.php`,
> `kino/includes/admin_nav.php`, `kino/assets/css/cinehaus.css`).
>
> **Stand:** implemented (Rev. 42, 14.12.2026) · Priorität: **hoch** (nutzer-facing Regressionen).

---

## 1. Audit-Befunde (Root Causes)

### 1.1 Sub-Page Routing Regression (Issue 1)

| Ebene | Befund | Datei |
|---|---|---|
| **Routing** | `index.php` lädt jede `admin_*`-Seite als vollständige eigenständige Seite (inkl. `header.php` + `footer.php` Wrapper). Keine Einbettung ins Verwaltungspanel. | `kino/index.php` Zeilen 206–215 |
| **Navigation** | Links in `admin_panel.php` nutzen `?seite=admin_films` usw. — volle Navigation/Reload, kein dynamischer Content-Austausch. | `kino/pages/admin_panel.php` Zeile 51 |
| **Sub-Pages** | Jede `admin_*.php`-Datei rendert ihr eigenes `<h1 class="ch-title">` und eigenständigen Inhalt — keine Panel-Hülle. | z. B. `kino/pages/admin_films.php` Zeile 241 |
| **Layout-Klassen** | `ch-container--full` wird nur für `admin_panel` und `admin_containers` aktiviert (Header Zeile 184) — andere Admin-Seiten nutzen Standard-Container mit `max-width: 1100px`. | `kino/includes/header.php` Zeile 184, `kino/assets/css/layout.css` Zeile 13–17 |

**Konsequenz:** Nutzer sieht bei jedem Klick auf eine Admin-Funktion eine komplett neue Seite statt einer nahtlos eingebetteten Ansicht im Verwaltungspanel.

### 1.2 Fehlendes Docker Simulations-Status-Widget (Issue 2)

| Ebene | Befund | Datei |
|---|---|---|
| **Widget** | Kein Docker-Status-Widget im Verwaltungspanel-Dashboard vorhanden. | `kino/pages/admin_panel.php` |
| **Telemetrie** | `DockerProxyClient` (`containers()`, `status()`) existiert und funktioniert — wird aber nur von `admin_containers.php` genutzt, nicht vom Panel. | `kino/includes/docker_client.php` |
| **Verknüpfung** | "Container-Status"-Link in Panel-Topbar navigiert zu einer separaten Seite statt ein Widget einzublenden. | `kino/pages/admin_panel.php` Zeile 33 |

**Konsequenz:** Der Zustand der Docker Simulations-Testumgebung ist im Verwaltungspanel nicht sichtbar.

### 1.3 Unvollständige Viewport-Füllung (Issue 3)

| Ebene | Befund | Datei |
|---|---|---|
| **CSS-Layout** | `.ch-panel-layout` verwendet `min-height: calc(100dvh - 12rem)` — die `12rem`-Konstante ist nicht responsiv und lässt je nach Header-Höhe toten Raum. | `kino/assets/css/cinehaus.css` Zeile 49 |
| **Grid-Expansion** | `.ch-panel-layout` fehlt `flex: 1` / `height: 100%` Expansion im Parent-Container. | `kino/assets/css/cinehaus.css` |
| **Container-Kette** | `html`/`body` → `.ch-container--full` → `.ch-panel-layout` — keine durchgängige `height: 100dvh`-Kette. | `kino/assets/css/layout.css` |
---

## 2. Funktionale Anforderungen (FR)

### FR-1: PHP-Include-basierte SPA-ähnliche Einbettung

> **Ziel:** Alle administrativen Unterseiten werden nahtlos **innerhalb** der
> Verwaltungspanel-Hülle gerendert. Die Panel-Navigation (links) bleibt
> persistent sichtbar; nur der rechte Content-Bereich wechselt dynamisch.

| ID | Anforderung | Umsetzung |
|---|---|---|
| **FR-1.1** | `index.php` erkennt Admin-Subpages (`admin_*` außer `admin_panel`, `admin_containers`, `admin_timeline`, `admin_statistics`) und lädt sie mit einem Panel-Wrapper. | Neue `require_once` für `admin_panel_shell.php` in `index.php`. |
| **FR-1.2** | Der Panel-Wrapper rendert die persistente linke Navigation (`admin_nav.php`) und einen rechten Content-Bereich, in den die Sub-Page geladen wird. | Neue Datei `kino/includes/admin_panel_shell.php`. |
| **FR-1.3** | Sub-Pages werden ohne eigenen `<h1>`-Header geladen, wenn sie im Panel-Kontext gerendert werden. | `ch-title` wird nur für den ersten H1 der Sub-Page unterdrückt oder als Panel-Titel genutzt. |
| **FR-1.4** | Direkte URLs (`?seite=admin_films`) laden automatisch im Panel-Kontext (kein "Verloren im Panel"-Effekt). | `admin_panel_shell.php` setzt die korrekte `$aktiv`-Klasse und Panel-Header. |
| **FR-1.5** | `admin_panel` selbst zeigt das Dashboard (KPIs + Suche). `admin_containers` wird als eigene Seite beibehalten (kein Embedding nötig, da Dev-only). | Unveränderte `admin_panel.php` als Default-Content. |
| **FR-1.6** | `ch-container--full` wird für alle eingebetteten Admin-Routen aktiviert. | Header-Kondition erweitern: alle `admin_*`-Seiten außer Chat/JSON-Endpunkte. |

### FR-2: Docker Simulations-Testumgebung Status-Widget

> **Ziel:** Ein Echtzeit-Status-Widget für die Docker Simulations-Testumgebung
> wird prominent im Verwaltungspanel angezeigt (unter KPIs).

| ID | Anforderung | Umsetzung |
|---|---|---|
| **FR-2.1** | `DockerProxyClient->containers()` wird im Verwaltungspanel aufgerufen und liefert die 8 Target-Status. | PHP-Include in `admin_panel.php` und `admin_panel_shell.php`. |
| **FR-2.2** | Widget zeigt: Gesamtstatus-Badge (Aktiv/Gestoppt/Teillast), Anzahl laufender/gestoppter Container, und kompakten Status-Table. | Neues HTML-Snippet mit KPI-Karten + Details-Tabelle. |
| **FR-2.3** | Fallback: Proxy nicht konfiguriert/erreichbar → dezenter Info-Hinweis statt Fehlermeldung. | Graceful Degradation via `!$client->isConfigured()` / `!$report['ok']`. |
| **FR-2.4** | Widget nur sichtbar wenn `KINO_DEBUG=1` (Dev-Modus), analog zu `admin_containers`. | Gleiche Kondition wie bestehender Container-Status-Link. |
| **FR-2.5** | „Vollständige Ansicht öffnen"-Link zum `admin_containers`-Standalone. | Link im Widget. |

### FR-3: Vollständige Viewport-Füllung

> **Ziel:** Das Verwaltungspanel füllt 100 % des verfügbaren Viewports ohne
> toten Raum, abgeschnittene Scrollbars oder gebrochene Grid-Höhen.

| ID | Anforderung | Umsetzung |
|---|---|---|
| **FR-3.1** | `.ch-panel-layout` bekommt reduzierten `min-height: calc(100dvh - 8rem)` statt `12rem`, plus `flex: 1 1 auto`. | CSS-Update in `cinehaus.css`. |
| **FR-3.2** | `.ch-container--full` erhält `display: flex; flex-direction: column; min-height: calc(100dvh - var(--ch-header-h, 4rem))`. | CSS-Update in `cinehaus.css`. |
| **FR-3.3** | `.ch-panel-nav` nutzt explizit `overflow-y: auto` statt `overflow: auto`. | CSS-Update. |
| **FR-3.4** | `.ch-panel-content` erhält `min-width: 0` für korrekte Grid-Expansion. | Neue CSS-Klasse. |

---

## 3. Akzeptanzkriterien & Verifizierungs-Checkliste

### 3.1 Routing & Einbettung
- [ ] Klick auf „Filme" in der Panel-Navigation → rechte Spalte zeigt Filme-Verwaltung, linke Spalte bleibt sichtbar
- [ ] Direkter Aufruf `?seite=admin_films` → Panel-Hülle wird gerendert, kein standalone `<h1>` als Seitenüberschrift
- [ ] Alle Admin-Unter-Seiten laden im Panel (Filme, Kinoplan, Specials, Reservierungen, Gutscheine, Belege, Snacks, Mitarbeiter, Benutzer, Gästebuch, News, KI, Wissen, API, Nextcloud, API-Ansicht, System)
- [ ] `admin_panel` zeigt Dashboard, `admin_containers` bleibt standalone (Dev-only)
- [ ] Kein JavaScript-Framework nötig — reines PHP-Include-Muster
- [ ] Header/Fußzeile werden nur einmal gerendert (kein doppelter Header)

### 3.2 Docker Status-Widget
- [ ] Widget erscheint im Verwaltungspanel bei `KINO_DEBUG=1`
- [ ] Widget zeigt: Badge (Aktiv/Gestoppt/Teillast), Anzahl Container, Status-Tabelle
- [ ] Bei nicht konfiguriertem Proxy → dezenter „Nicht konfiguriert"-Hinweis
- [ ] Bei nicht erreichbarem Proxy → gracefully degraded
- [ ] „Vollständige Ansicht öffnen"-Link funktioniert

### 3.3 Layout & Viewport
- [ ] Verwaltungspanel füllt 100 % des Viewports (kein toter Raum unten)
- [ ] Linke Navigation scrollt unabhängig vom rechten Content
- [ ] Keine horizontalen Scrollbars auf Desktop
- [ ] Mobile Layout funktioniert (Navigation klappt zusammen)
- [ ] `ch-container--full` ist für alle eingebetteten Admin-Routen aktiv

### 3.4 Regressionstests
- [ ] `admin_containers.php` funktioniert weiterhin standalone
- [ ] `requirement_rev37`-Features (read-only Proxy-Vertrag, Socket-Spezifikation) bleiben unverändert
- [ ] Chat-Endpunkte (JSON) funktionieren weiterhin ohne Panel-Wrapper
- [ ] Logout-Flow funktioniert unverändert

---

## 4. Betroffene Dateien

| Datei | Änderung |
|---|---|
| `kino/index.php` | Admin-Subpage-Detection + Shell-Include statt direkter Page-Include |
| `kino/includes/admin_panel_shell.php` | **Neu** — Panel-Hülle mit Navigation + Content-Bereich + Docker-Widget |
| `kino/pages/admin_panel.php` | Docker Status-Widget hinzufügen, `$dockerWidgetData` laden |
| `kino/includes/header.php` | `ch-container--full` für alle `admin_*`-Routen (außer JSON-Endpunkte) |
| `kino/assets/css/cinehaus.css` | Viewport-Füllung CSS-Kette, Grid-Layout-Fixes, `.ch-panel-content` |

---

## 5. Cross-References

- **Rev. 37** (`requirement_rev37_standalone_control_gui_socket.md`): Socket-Protokoll, Proxy-Vertrag, Docker-Client-Architektur bleiben unverändert. Rev. 38 nutzt die bestehende `DockerProxyClient`-Klasse.
- **Rev. 41** (read-only Proxy-Vertrag): Rev. 38 respektiert den read-only Charakter — das Status-Widget zeigt nur Lesedaten, keine Schreib-Aktionen.
- **Rev. 25** (Verwaltungspanel-Einführung): Rev. 38 ist eine evolutionäre Verbesserung, kein Rewrite der Panel-Struktur.
- `docs/02_architecture_and_design/admin_panel_planning.md`: Wird um Rev. 38-Erweiterung ergänzt.
- `docs/02_architecture_and_design/08_control_center_protocol.md`: Docker-Widget nutzt denselben read-only `/containers`-Endpunkt.

---

*Erstellt: Rev. 38 · 14.12.2026 · Basis: Code-Analyse von `kino/index.php`, `admin_panel.php`, `admin_films.php`, `admin_nav.php`, `cinehaus.css`, `docker_client.php`.*