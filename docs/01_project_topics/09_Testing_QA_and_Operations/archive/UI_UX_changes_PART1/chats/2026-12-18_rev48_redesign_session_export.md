# Chat-Export & Analyse — Rev. 48 / 48.1 UI/UX-Redesign

> **Exportiert:** 18.12.2026 · **Quelle:** AI-Arbeitssitzung (Cline, Plan/Act-Mode)
> **Projekt:** [`Redesign_UI_UX`](../README.md)
> **Bezug:** `requirement_admin_management_redesign.md`, `requirement_m1_photo_gallery.md`,
> `requirement_m2_ui_ux_redesign.md`, `requirement_m3_design_system_branding.md`
> **Status:** implementiert + verifiziert gegen Docker-Dev-Stack (18.12.2026)

## 1. Auftrag & Ziel

Vollstaendige, praesentations-only Umsetzung des UI/UX-Redesigns (Admin Page -> Management Page -> Public)
inkl. M1 Fotogalerie, M3 Token-Audit, M2 Public-Foundation sowie der Rev.-48.1-Nachtraege:

- **Filmarchiv** als eigener Navigationseintrag im Admin-Panel (statt nur Toggle auf `admin_films`)
- **Sprache wechseln** als statischer Hinweistext (nur DE/EN-Flaggen reagieren auf die Sprache)
- **Neues Medien-Verzeichnis `kino/media/`** (Poster + Galerie) inkl. Code-Migration

Leitplanken (unveraendert eingehalten): kein Framework/Bundler/CDN, keine neue Abhaengigkeit,
keine neue SQL-Datei, RBAC/CSRF/`e()`/`audit()` unveraendert, Admin-Portal deutsch.

## 2. Vorgehen (Phasen)

1. PLAN: Master- & Spec-Dateien gelesen, Codebasis kartiert.
2. ACT Rev. 48: Token-Audit (M3) -> Admin-Shell/Subpages -> Management -> M1 Galerie -> M2 Public -> Docs.
3. REVIEW: FR/NFR-Checkup -> Luecken geschlossen (FR-4 Prioritaets-Spalten, FR-3 Actionbars).
4. ACT Rev. 48.1: Filmarchiv-Nav, Sprachhinweis statisch, Medien-Migration `kino/media/`.
5. VERIFIKATION extern ueber Host-Shell/Docker-Dev-Stack.

## 3. Umgesetzte Pakete

### 3.1 M3 — Design-Tokens / Token-Audit
- `tokens.css`: 12 neue Tokens (`--ch-color-on-accent`, `--ch-nav-bg`, `--ch-footer-bg`, `--ch-overlay-bg`,
  `--ch-btn-bg-hover`, `--ch-btn-primary-bg-hover`, `--ch-table-row-alt/-hover`, `--ch-hero-tint`,
  `--ch-logo-glow`, `--ch-body-glow`), Light-Theme-Overrides, Breakpoint-Kontrakt-Kommentar.
- Alle Farb-Literale aus `components.css`, `cinehaus.css`, `base.css` entfernt.
- Neue Komponenten: `.ch-breadcrumb`, `.ch-actionbar` (`__spacer`), `.ch-empty*`, `.ch-kpi__kopf/--link/__aktion`,
  `.ch-chip-list/.ch-chip`, `.ch-area-list/__nummer/__fuss`, `.ch-cmd*`, `.ch-frame`, `.ch-hide-sm`, `.ch-photo*`,
  Touch-Targets (`@media (pointer: coarse)` >= 44 px).

### 3.2 Phase 1 — Admin Page
- Shell: `.ch-panel-header`, CSS-Breadcrumb, `aria-current`, Command-Palette nach CSS + Focus-Restore.
- Landing: klickbare KPI-Karten (-> Unterseite), Schnellzugriff, Header.
- Unterseiten: Breadcrumb/Backlink `admin_statistics`/`admin_timeline`; `.ch-empty` in 8 Views; `.ch-frame`;
  `#b00020` -> `.ch-text-danger`.
- `.ch-hide-sm` Prioritaets-Spalten: `admin_users`, `admin_employees`, `admin_reservations` (2 Tabellen),
  `admin_receipts`, `admin_films`. `.ch-actionbar`: `admin_films`-Tabs, `admin_api_view`-Buttons.

### 3.3 Phase 2 — Management Page
- Gemeinsame Visual Language: Topbar (Website<->Admin), Rollen-Badge, Rechte-Chips, Aufgaben-KPI-Karten,
  Bereichs-Grid (`ch-area-list`) mit Status-Badges, KI-Bereich, Empty-States; `management` -> `ch-container--full`.

### 3.4 M1 — Fotogalerie
- Route `?seite=gallery` (+ Alias `galerie`), Detail `?bild=<id>` -> **404** bei unbekannt/inaktiv.
- `<picture>` + WebP-Sidecar, `loading="lazy"`, 16:9 (`aspect-ratio`), Alt-Pflicht; Inhalte via `__t()`.
- Admin-CRUD `admin_gallery` (mgmt): Upload -> `<slug>_<nnn>.<ext>`, DE/EN-Titel/Text, Sortierung,
  Aktiv-Toggle, Loeschen (inkl. Datei); CSRF + `audit()`, MIME-/Size-Validierung (5 MB).
- Speicher: Dateien `kino/media/gallery/`; Metadaten JSON in Konfiguration `galerie_eintraege`
  (keine Schema-Aenderung), Auto-Discovery-Fallback; 3 code-generierte SVG-Demos.

### 3.5 M2 — Public UI/UX (Foundation)
- Touch-Ziele >= 44 px, Breakpoint-Kontrakt dokumentiert, `prefers-reduced-motion` vorhanden, keine Literale.

### 3.6 Rev. 48.1 — Nachtraege
- **Filmarchiv:** `admin_nav.php` (Gruppe Programmierung), `index.php` (Enum `AdminFilmeArchiv`, Titel,
  Alias `admin_filme_archiv`, Shell-Route), `auth.php` (`seiten_recht_map` -> `films.manage`), `header.php`
  (Full-Width-Liste), `admin_panel_shell.php` (Titel), neu `pages/admin_films_archiv.php` (`ansicht=archiv`).
- **Sprachhinweis:** `header.php` -> statisch `Sprache wechseln` (kein `__t()`).
- **Medien-Migration:** `poster.php` (`POSTER_ROOT`, Resolver-Pfade -> `media/poster/`, Legacy-Prefixe bleiben),
  `controllers/admin_films.php`, `views/specials.php`, `views/admin_films.php`, `tools/fetch_posters.php`,
  `tools/generate_poster.php`, `controllers/film.php|home.php`, `includes|controllers|views/gallery*.php`,
  `cli/optimize_images.php` (scannt assets **+** media), `smoke.sh`, `fetch_archive_posters.py`, M1-Docs;
  Galerie-SVGs nach `kino/media/gallery/` verschoben.

## 4. Datei-Inventar (Auszug)

**Neu:** `kino/includes/gallery.php`, `kino/pages/gallery.php`, `kino/controllers/gallery.php`,
`kino/views/gallery.php`, `kino/pages/admin_gallery.php`, `kino/controllers/admin_gallery.php`,
`kino/views/admin_gallery.php`, `kino/pages/admin_films_archiv.php`, `kino/media/gallery/Cinehaus_*.svg`

**Geaendert:** `kino/index.php`, `kino/includes/{auth,header,footer,admin_nav,admin_panel_shell,gallery,poster}.php`,
`kino/controllers/{admin_panel,admin_gallery,gallery,admin_films,film,home}.php`,
`kino/views/{admin_panel,management,admin_statistics,admin_timeline,admin_api_view,admin_films,admin_schedule,
admin_vouchers,admin_receipts,admin_guestbook,admin_employees,admin_users,admin_gallery,gallery,specials}.php`,
`kino/assets/css/{tokens,components,cinehaus,base}.css`, `kino/cli/optimize_images.php`, `kino/tools/*`,
`dev_and_test/tests/{smoke.sh,e2e_admin_shell.sh,rbac_matrix.csv}`, `docs/guidelines/DESIGN_SYSTEM.md`,
`docs/01_project_topics/Redesign_UI_UX/{README.md,requirement_*.md}`

## 5. Verifikation (extern: Host-Shell via `flatpak-spawn --host`)

Umgebung: Sandbox-Terminal ohne PHP/Docker -> Zugriff auf Host: **Docker 29.1.3**, **PHP 8.5.13** im Container
`cinehaus-web` (healthy, 127.0.0.1:8081). Dev-Stack war bereits gestartet.

| Gate | Ergebnis |
|---|---|
| `dev_and_test/tests/quality_gate.sh` | **GRUEN** — php -l 220 Dateien ok, bash -n ok, py_compile ok, `code_audit: clean` (PHPStan fehlt, uebersprungen) |
| `dev_and_test/tests/smoke.sh http://localhost:8081` | **53 OK, 0 Fehler** (Fotogalerie 200, Alias 200, Admin-Galerie 403, Poster aus media/poster 200) |
| `dev_and_test/tests/e2e_admin_shell.sh` | **18 passed, 0 failed** (inkl. admin_gallery) |
| `dev_and_test/tests/e2e_rbac.sh` | **PASS=28, FAIL=0 — GRUEN** (inkl. admin_gallery 200/403) |
| `python3 -m unittest discover -s dev_and_test/tests` | **113 OK** (2 skipped) |
| `php -l` geaenderter Dateien (Container) | **19/19** „No syntax errors" |
| `test_phase4_media_static.py` | **9 OK** |

### 5.1 Live-Checks
- `?seite=admin_films_archiv` -> **HTTP 200**, „Filmarchiv" vorhanden, `ch-panel-layout` vorhanden
- `?seite=admin_panel` -> Nav enthaelt `admin_films_archiv` + Label „Filmarchiv"
- `?seite=gallery` -> Bild-URLs `media/gallery/Cinehaus_*.svg`, Abruf **200**
- Sprache EN -> „Switch language" 0x, „Sprache wechseln" 1x (statisch); EN-Uebersetzung weiter aktiv

### 5.2 Security-Checkup
- `code_audit.py` clean: keine Secrets, keine TODO/FIXME, keine SQL-Interpolation, `strict_types` ueberall.
- RBAC-Matrix gruen; neue Routen (`admin_gallery`, `admin_films_archiv`) fail-closed in `seiten_recht_map()`.
- CSRF auf allen Formularen, `e()`-Escaping, `audit()` bei Schreibvorgaengen; Upload nur Bild-MIME <= 5 MB,
  Slug-Dateinamen, Ziel ausschliesslich im Galerieordner.

## 6. Offene Punkte

- PHPStan Level 5 nicht installiert -> bei Gelegenheit nachholen (`phpstan.phar`).
- Vision-/Screenshot-Diff-Gate (M2) + Keyboard-Walkthrough manuell am Live-Stack.
- Optional: `php kino/cli/optimize_images.php --apply` (WebP-Sidecars; scannt jetzt assets + media).
- Optional: Handover-Konvention (`docs/01_project_requirements/.../completion_report.md`).

## 7. Reproduktion

```bash
cd "/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem"
bash dev_and_test/tests/quality_gate.sh
bash dev_and_test/tests/smoke.sh http://localhost:8081
bash dev_and_test/tests/e2e_admin_shell.sh
bash dev_and_test/tests/e2e_rbac.sh
python3 -m unittest discover -s dev_and_test/tests
# im Container:
docker exec cinehaus-web php -l index.php
```

## 8. Traceability (Kurz)

| Req | Status |
|---|---|
| FR-1..FR-3 Shell/Nav/Chrome | erledigt |
| FR-4 Responsive Tabellen | erledigt (`.ch-table-scroll` + `.ch-hide-sm` in 5 Tabellen) |
| FR-5 Formulare/CSRF | erledigt (unveraendert + Galerie-Formulare konform) |
| FR-6 KPI-Landing + Quicklinks | erledigt |
| FR-7 Keyboard/ARIA | erledigt (Fokus global, `aria-current`, keine Icon-only-Buttons) |
| FR-8 Responsive 360..1920 | CSS umgesetzt; Browser-Diff offen |
| FR-9 Management-Redesign | erledigt |
| FR-10 Website<->Staff-Schalter | erledigt |
| FR-11 Deep-Links 200 | erledigt (verifiziert) |
| FR-12 Empty-States | erledigt |
| NFR-1..NFR-5 | erledigt (Gates gruen, PHPStan offen) |
| M1 Galerie | erledigt + verifiziert |
| M2 Public-Foundation | erledigt (Touch/Breakpoints) |
| M3 Tokens | erledigt (literal-frei) |

## Rev. 48.2 addendum (18.12.2026)

- Language switcher: single toggle button (`ch-lang-toggle`) replaces the dual DE/EN flags and the static hint text.
- "Archiv" removed from the public nav; Filmarchiv reachable via Admin → Programmierung → Filmarchiv (`admin_films_archiv`).
- Hero poster (Avengers: Doomsday) resolves via slug fallback to `media/poster/Avengers_Doomsday_original.png`.
- Gates: quality_gate GRUEN, smoke 57 OK / 0 Fehler, e2e_admin_shell 19/19, e2e_rbac 30/30, unittest 113 OK.
