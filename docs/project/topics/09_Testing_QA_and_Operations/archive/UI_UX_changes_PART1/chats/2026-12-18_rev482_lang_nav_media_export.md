# Chat-Export — Rev. 48.2: Language Toggle, Public-Nav, Poster, Quality

> **Exportiert:** 18.12.2026 · **Quelle:** AI-Arbeitssitzung (Cline, Plan/Act-Mode)
> **Projekt:** [`Redesign_UI_UX`](../README.md)
> **Bezug:** `requirement_admin_management_redesign.md`, `requirement_m1_photo_gallery.md`
> **Status:** implementiert + verifiziert (Docker-Dev-Stack, 18.12.2026)

## 1. Auftrag (Rev. 48.2)

1. **Einzelner Sprach-Toggle** im öffentlichen Header (DE <-> EN) — statt Dual-Flaggen-Paar + Hinweistext.
2. **"Archiv" aus der öffentlichen Navigation** entfernen; Filmarchiv nur im Admin-Panel.
3. **Hero-Poster "Avengers: Doomsday"** reparieren (zeigte roten "A"-Fallback).
4. **Tests + komplette Verifikation** gegen den laufenden Docker-Dev-Stack.

Guardrails: keine externen Abhängigkeiten, keine Schema-Änderung, RBAC/CSRF/`e()`/`audit()`
unverändert, CSS nur über Tokens, Touch-Ziele >= 44 px.

## 2. Umsetzung

### Task 1 — Single Language Toggle
- `kino/includes/header.php`: `<li class="ch-nav__sprache">` mit **einem** `<a class="ch-nav__link ch-lang-toggle">`.
  - Zielsprache: `$zielSprache = i18n_sprache() === 'de' ? 'en' : 'de'`
  - Label: `EN · English` (wenn DE aktiv) / `DE · Deutsch` (wenn EN aktiv)
  - `hreflang`, lokalisierter `title`, `href` via `i18n_sprachlink($zielSprache, $aktiv)` (Route + Query erhalten)
- `kino/assets/css/cinehaus.css`: Rev.-48.2-Block — `.ch-flagge`, `.ch-nav__sprache { display:inline-flex; align-items:center }`,
  **`.ch-lang-toggle { min-height: 44px }` (Touch-Target)**; alte `.ch-nav__sprach-hinweis` + `@media`-Regel entfernt.

### Task 2 — Archiv aus Public-Nav
- `kino/includes/header.php` `$nav` = `home, program, gallery, news` (archiv entfernt).
- `Seite::Archiv` + Alias `archiv` bleiben fuer Bookmark-Backward-Compat (nicht verlinkt).
- Admin-Filmarchiv: `admin_films_archiv` (Enum, Titel, Alias `admin_filme_archiv`, Shell-Route, `seiten_recht_map` -> `films.manage`,
  Nav-Eintrag Programmierung -> Filmarchiv, Panel-Titel, `kino/pages/admin_films_archiv.php`, Full-Width-Liste).

### Task 3 — Hero-Poster Avengers
- Ursache: DB `PosterUrl` leer -> Slug-Fallback. `poster_pfad()` loest auf:
  `media/poster/Avengers_Doomsday_original.png` (existiert, lesbar).
- Live: Homepage rendert `<img src="media/poster/Avengers_Doomsday_original.png">`;
  `ch-poster-ersatz`-Fallback = **0**.
- `poster.php` (`POSTER_ROOT = .../media/poster`, alle Resolver-Pfade), Tools/Views auf `media/poster/`
  (Legacy-Guards `assets/img/poster/` + `assets/img/posters/` bleiben fuer Kompatibilitaet/Tests).

### Task 4 — Tests aktualisiert
- `dev_and_test/tests/smoke.sh`:
  - + `Sprachumschalter (DE/EN vorhanden)` (Marker `ch-lang-toggle`)
  - + `Admin Filmarchiv ohne Login (403)`
  - + Negativ-Checks: `Header: kein alter Sprachhinweis`, `Header: kein oeffentlicher Archiv-Link`
  - - alter `Archiv`-Routen-Test entfernt
- `dev_and_test/tests/e2e_admin_shell.sh`: `admin_films_archiv` in ROUTES (**19 Routen**)
- `dev_and_test/tests/rbac_matrix.csv`: `admin_films_archiv` Zeilen (admin 200 / kasse 403)
- `docs/architecture/guidelines/DESIGN_SYSTEM.md`: Mermaid `Sprach-Toggle (EN · English / DE · Deutsch)`,
  Pattern-Note (Rev. 48.2), Katalog-Zeile `.ch-lang-toggle`
- `docs/.../requirement_admin_management_redesign.md`: "Rev. 48.2 updates"-Abschnitt
- `docs/.../chats/2026-12-18_rev48_redesign_session_export.md`: Rev. 48.2 Addendum

## 3. Verifikation (Docker-Dev-Stack, http://localhost:8081)

> Hinweis: Container waren zwischenzeitlich weg (Port 8081 refused).
> Neu gestartet via `dev_and_test/docker_containers/bin/preflight.sh` + `docker compose up -d`
> (`cinehaus-web` healthy, `cinehaus-db` healthy). Danach alle Gates erneut gruen.

| Gate | Ergebnis |
|---|---|
| `dev_and_test/tests/quality_gate.sh` | **GRUEN** — php -l 220 Dateien ok, bash -n ok, py_compile ok, `code_audit: clean` (PHPStan nicht installiert -> uebersprungen) |
| `dev_and_test/tests/smoke.sh http://localhost:8081` | **57 OK, 0 Fehler** |
| `dev_and_test/tests/e2e_admin_shell.sh` | **19 passed, 0 failed** |
| `dev_and_test/tests/e2e_rbac.sh` | **PASS=30, FAIL=0 — GRUEN** |
| `python3 -m unittest discover -s dev_and_test/tests` | **113 OK** (2 skipped) |

### Live-Checks
- Homepage: `src="media/poster/Avengers_Doomsday_original.png"`; `ch-poster-ersatz` = 0
- `ch-lang-toggle` = 1; Label `EN · English`; Link enthaelt `sprache=en`
- EN-Modus: Label `DE · Deutsch`; Link enthaelt `sprache=de`
- `Sprache wechseln`: nur im lokalisierten Tooltip `Zur englischen Sprache wechseln` (kein alter Hinweistext)
- `seite=archive` im HTML = 0 (nicht in der oeffentlichen Nav)
- `viewport`-Meta = 1; `.ch-lang-toggle` min-height 44px

### Responsive (statisch geprueft)
- `.ch-nav` hat `flex-wrap: wrap` -> Navigation bricht sauber um, kein "Archiv"-Eintrag
- `.ch-lang-toggle { min-height: 44px }` (Touch-Target >= 44 px)
- `.ch-hide-sm`-Prioritaetsspalten in 5 breiten Admin-Tabellen (users 4, employees 6, reservations 6, receipts 2, films 2)
- Headless-Browser-Diff (360/768/1280/1920) in dieser Umgebung nicht verfuegbar -> statisch verifiziert

## 4. Geaenderte Dateien (Rev. 48.2)

| Datei | Aenderung |
|---|---|
| `kino/includes/header.php` | Sprach-Toggle (1 Button), Archiv aus `$nav`, `admin_films_archiv` in Full-Width-Liste |
| `kino/assets/css/cinehaus.css` | Rev.-48.2-Sprach-Toggle-CSS, `.ch-nav__sprach-hinweis` entfernt |
| `kino/index.php` | `AdminFilmeArchiv` Enum/Titel/Alias/Shell-Route |
| `kino/includes/auth.php` | `admin_films_archiv => films.manage` |
| `kino/includes/admin_nav.php` | Nav-Eintrag Filmarchiv (Programmierung) |
| `kino/includes/admin_panel_shell.php` | Panel-Titel Filmarchiv |
| `kino/pages/admin_films_archiv.php` | Seite (setzt `ansicht=archiv`, delegiert) |
| `kino/includes/poster.php` | `POSTER_ROOT` / Resolver -> `media/poster/` (Legacy-Guards bleiben) |
| `kino/tools/fetch_posters.php`, `tools/generate_poster.php` | Pfade -> `media/poster/` |
| `kino/controllers/admin_films.php`, `views/specials.php`, `views/admin_films.php` | Pfade -> `media/poster/` |
| `dev_and_test/tests/smoke.sh` | Toggle-Test, Filmarchiv-403, Negativ-Checks, Archiv-Test raus |
| `dev_and_test/tests/e2e_admin_shell.sh` | `admin_films_archiv` in ROUTES (19) |
| `dev_and_test/tests/rbac_matrix.csv` | `admin_films_archiv` Zeilen (mgmt 200 / kasse 403) |
| `docs/architecture/guidelines/DESIGN_SYSTEM.md` | Mermaid + Note + Katalog-Zeile |
| `docs/.../requirement_admin_management_redesign.md` | Rev.-48.2-Abschnitt |
| `docs/.../chats/2026-12-18_rev48_redesign_session_export.md` | Rev.-48.2-Addendum |

## 5. Offene Punkte
- Headless-Browser-Screenshot-Diff (360/768/1280/1920 px) manuell nachholen.
- PHPStan Level 5 (phpstan.phar nicht installiert).
- Optional: `php kino/cli/optimize_images.php --apply` fuer WebP-Sidecars (scannt assets + media).
