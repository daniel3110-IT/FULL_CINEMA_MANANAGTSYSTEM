# A11y-/Responsive-Audit (G4-07 / G4-08 / G4-09 / m-06)

> **Stand:** 15.12.2026 (finaler Abgleich Phase 2) · **Methode:** statische Quellprüfung von
> `kino/includes/header.php`, `footer.php`, `kino/assets/css/{tokens,base,components,layout,utilities,seating_chart,chat}.css`,
> `kino/views/seats.php`, `kino/pages/accessibility.php`; Kontrastwerte rechnerisch aus den Design-Tokens (WCAG-Formel).
> **Ehrlicher Vorbehalt:** Visuelle/Lighthouse-/axe-Prüfungen, echte Browser-Renderings (Breakpoint-Overflow/Overlap)
> und ein Tastatur-/Screenreader-Durchlauf sind in dieser Umgebung **nicht ausführbar** → `[!]` Nachholung im Browser.

## 1. Befunde (statisch)

| Bereich | Ergebnis | Beleg / Hinweis |
|---|---|---|
| Skip-Link | PASS | `includes/header.php:30` `<a class="ch-skip" href="#inhalt">`; Ziel `<main id="inhalt">` |
| Sprache / i18n | PASS | `includes/header.php:18` `<html lang="<?= i18n_sprache() ?>">`; Sprachlinks `hreflang="de"/"en"` (Z. 171/176); DE/EN-Routen in G3-09 geprüft (200 + 0 PHP-Fehler) |
| Semantische Landmarks | PASS | `<header>`, `<nav aria-label="Hauptnavigation">` (Header), `<main id="inhalt">`, `<footer>` mit zwei benannten `<nav>` (`Footer-Navigation`, `Rechtliches`) |
| Navigation / Zustand | PASS | Aktive Links mit `aria-current="page"`; mobile Schaltfläche mit `aria-expanded`/`aria-controls="ch-nav-liste"` und `ch-visually-hidden`-Label; Dropdowns als natives `<details>` (funktionieren ohne JS) |
| Tastatur-Bedienbarkeit / Fokus | teilweise | Sichtbare Fokus-Stile: `base.css:32,37` (`:focus-visible`), `components.css:217` (`.ch-input`), `seating_chart.css:50` (`.sitz`), `cinehaus.css:92` (Panel-Nav), `chat.css:17,105`; vollständiger Tastatur-Durchlauf im Browser `[!]` |
| Kontrast ≥ 4.5:1 | PASS (rechnerisch) / `[!]` Rendering | Token-Paare erfüllen AA (siehe §2); Messung auf gerenderten Flächen/Gradienten/Opacity im Browser offen |
| Reduced Motion | PASS | `tokens.css:98` und `base.css:44`: `@media (prefers-reduced-motion: reduce)` (Animationen/Transitions auf 0.01 ms, `scroll-behavior: auto`) |
| Breakpoints | PASS (Doku) | `tokens.css:77–80`: `--ch-bp-sm: 600px; --ch-bp-md: 1024px`; Media-Queries in `components.css` (720/860) und `layout.css` |
| Responsive Overflow/Overlap | `[!]` | Browser-Check (≤600 / 600–1024 / ≥1024) ausstehend |
| Live-Regionen | PASS | `views/seats.php:119` (`#auswahl-info`) und `:183` (`#kombi-summe`) mit `aria-live="polite"` |
| Alt-Texte / Icons | teilweise | Logo `alt="CINEHAUS – Filmspule-Logo"`, Standortkarte mit `alt`, dekorative Elemente `aria-hidden="true"`; vollständiger Seiten-Scan (alle Views/Icons) nicht ausgeführt |
| Dark/Light | PASS | Dark = Standard; Light-Theme über `:root[data-theme="light"]` (`tokens.css:83–95`) |
| Barrierefreiheits-Erklärung | PASS | `pages/accessibility.php` listet Maßnahmen und bekannte Einschränkungen (u. a. Sitzplan-Alternative in Planung, YouTube-Trailer extern) |

## 2. Kontrast-Tokens (rechnerisch, WCAG-2.1-Formel)

| Paar | Werte | Ratio |
|---|---|---|
| Dark Text auf BG | `#eef1f8` auf `#0b0e14` | 17.08:1 AA |
| Dark Muted auf BG | `#9aa3b5` auf `#0b0e14` | 7.62:1 AA |
| Dark Text auf Surface | `#eef1f8` auf `#141926` | 15.52:1 AA |
| Dark Muted auf Surface | `#9aa3b5` auf `#141926` | 6.92:1 AA |
| Dark Accent-Soft auf BG | `#ff5a5f` auf `#0b0e14` | 6.33:1 AA |
| Dark Gold auf BG | `#f5c518` auf `#0b0e14` | 11.85:1 AA |
| Weiß auf Accent | `#ffffff` auf `#e50914` | 4.79:1 AA |
| Dark Error / Success auf BG | `#f87171` / `#34d399` auf `#0b0e14` | 6.98:1 / 10.05:1 AA |
| Light Text / Muted auf BG | `#111827` / `#4b5563` auf `#f4f6fb` | 16.41:1 / 6.99:1 AA |
| Light Text / Muted auf Surface | `#111827` / `#4b5563` auf `#ffffff` | 17.74:1 / 7.56:1 AA |

> Reine Token-Rechnung – keine Aussage über gerenderte Transparenzen, Hover-Zustände oder Fotos/Poster-Hintergründe.

## 3. Offene Punkte (benötigen Browser-Runtime)

- Lighthouse-/axe-Lauf und Kontrastmessung auf gerenderten Seiten (inkl. Fokus-/Hover-Zuständen).
- Breakpoint-Renderings (≤600 / 600–1024 / ≥1024) auf den Pilotseiten (`home`, `program`, `archive`, `film`, `seats`, `admin_films`).
- Tastatur-Fokus-Durchlauf Login/Admin-Panel sowie Screenreader-Kurztest (Skip-Link, Navigation, Sitzplan, Formulare).

## 4. Verifikation & Abnahme

- Statische Prüfung abgeschlossen (Quellen §1/§2); Laufzeit-Routen indirekt über `smoke.sh` 50/0,
  `e2e_core_only.sh` 21/0, `e2e_admin_shell.sh` 17/17, `e2e_rbac.sh` 26/0 (Stand 15.12.2026) abgesichert.
- **G4-07:** [x] Statische Checkliste dokumentiert (Pass/Fail je Bereich); [!] visuelle/Lighthouse-Verifikation
  nicht ausgeführt (kein Browser in der Umgebung) — als Caveat in `abnahme_protokoll.md` geführt.
- **G4-08:** [x] Reduced-Motion-Medienabfrage + Light-Theme-Tokens umgesetzt.
- **G4-09:** [x] DoD mit dokumentierter Browser-`[!]`-Notiz (kein offener Code-Punkt in der Checkliste).
