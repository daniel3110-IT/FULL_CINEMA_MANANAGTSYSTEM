# 04 — UI/UX & BRANDING REDESIGN (Phase 4)

**Ziel:** Einheitliches, modernes Designsystem über ALLE Sichten; neues Login-Erlebnis; Logo/Branding `KI_CINEHAUS`.
**Status:** [ ] Todo — Konzeptrahmen; Freigabe Gate G3.

> **Template-Alignment:** Template `_project_projekt_manahmet tempalet` (`blueprints/testing/layout-regression.md`, `workflows/03-testing-verification.md`, `finops/`).
> **Projekt-Tier: Tier 3 (Multi-Service).** Ergänzt: **Frontend↔Backend-Vertrag** (UI unabhängig testbar) + Kostenhinweis.

## 1. Ist-Stand (Design)
- Designsystem `ch-*` in `kino/assets/css/cinehaus.css` (+ `consent.css`), Icons `assets/img/icons/sprite.svg`.
- Header/Nav (`includes/header.php`): flache Links + „Angebote/Info“-Dropdowns (`<details>`), Konto-Chip.
- Admin: `admin_panel_shell.php` + `admin_nav.php` (Gruppen).
- **Inkonsistenzen:** teils DE-only, gemischte Layouts, Alt-CSS, kein einheitliches Login-Layout.

## 2. Ziel-Designsystem (Vorschlag)
| Element | Vorgabe |
|---|---|
| Tokens | Farben/Typo/Spacing/Radius/Elevation als CSS-Variablen (`--ch-*`), Light/Dark |
| Komponenten | Buttons, Inputs, Selects, Cards, Badges (classic/series), Tables, Modals, Toasts, Alerts |
| Layout | 12-Spalten-Grid, Container-Breiten, Responsive Breakpoints (Mobile-first) |
| Typografie | 1 Display-/2 Text-Level, klare Hierarchie |
| Icons | einheitliches Sprite, keine Emojis als Icons |
| Zustände | Focus-Visible, Hover, Disabled, Error, Loading |

## 3. Login-/Auth-Experience (Redesign)
- **Ein** konsistenter Login-Screen für Website (Kunde/Personal) mit Tabs/Choice:
  „Kunde“, „Mitarbeiter/Admin“ (LDAP-first), optional „Mitarbeiter-Admin via SSO“.
- Klare Fehlermeldungen (ohne User-Enumeration), Rate-Limit-Feedback, Break-glass-Hinweis.
- Branding: `KI_CINEHAUS`-Logo, Claim, Hintergrundmotiv; phpLDAPadmin/Nextcloud-Anbindung im Admin erklärt.
- Session/Geräte-Sitzungen sichtbar (Account-Seite).

## 4. Branding / Logo `KI_CINEHAUS`
| Asset | Vorgabe |
|---|---|
| Wortmarke | „KI_CINEHAUS“ (modern, kinematisch) |
| Bildmarke | Filmspule/Frame + KI-Knoten (abstrakt) |
| Farben | Primär (Kino-Rot/Bordeaux), Akzent (Gold/Amber), Neutrals |
| Dateien | `logo.svg`, `favicon.svg/ico`, `apple-touch-icon`, Social-Preview |
| Varianten | hell/dunkel, mono, horizontal/quadratisch |

> Deliverables: Logo-Konzept (SVG), Token-Set, Komponentenbibliothek, Screens (Login, Home, Programm, Konto, Admin-Dashboard, Employee-Panel).

## 5. Navigation/IA-Vorschlag
- **Public:** Home · Programm · Archiv · News · Angebote (Specials/Deals/Gutscheine/Snacks) · Info (Saalplan/Rezensionen/Impressum).
- **Konto (Chip):** Mein Konto · Verwaltung/Management · Abmelden.
- **Admin-Panel:** gruppiert (Programm, Vertrieb, Katalog, Haus, System, Personal, KI).
- **Employee-Panel:** task-orientiert (Kasse/Reservierungen/Einlass/Service/Buchhaltung) statt Admin-Klon.

## 6. Responsive & A11y
- Mobile-first; Touch-Targets ≥ 44px; Kontraste WCAG AA; Fokusführung; `prefers-reduced-motion`.
- Barrierefreiheit-Seite mit Audit verlinken.

## 7. DoD (Phase 4)
- [ ] Token-basiertes Designsystem für 100 % der Seiten.
- [ ] Einheitlicher Login-Screen + Branding (Logo/Favicon).
- [ ] Admin-/Employee-Navigation konsistent.
- [ ] Lighthouse/A11y-Check dokumentiert.

---

## 8. Frontend ↔ Backend Vertrags-Schnittstelle (Entkopplung)

> Ziel: Das UI-Redesign ist **unabhängig** entwickel- und testbar — gegen einen definierten Contract, nicht gegen Backend-Interna.

- **Contract (JSON/HTTP):** Das Frontend konsumiert ausschließlich `api/index.php`/`api/ai.php`
  mit `{ok,data,error}` bzw. `problem+json`-Fehlern (`blueprints/architecture/contract-first-design.md`).
- **Mock-API für UI-Tests:** Screens/Fixtures + gemockte API-Antworten → Layout-/A11y-Tests ohne laufendes Backend.
- **State-Grenze:** Preise/Belegung/Rechte werden serverseitig berechnet; das UI *zeigt nur an*, erzwingt nicht.
- **Design-Tokens = stabiler Contract:** `ch-*`/`--ch-*` bleiben stabil; das Backend rendert keine Styles.

**Test-Trennung (DoD-Ergänzung):** UI-Redesign gilt als „done“, wenn (a) gegen Mock-API grün, (b) Layout-Regression
(`blueprints/testing/layout-regression.md`) bestanden, (c) **kein** Backend-Change nötig war (reiner Contract-Consumer).

## 9. Kostenhinweis (FinOps)
- Token-basierte Assets + `mod_deflate`/Expires-Cache senken Transferkosten (`finops/infrastructure-cost-control.md` §3).
- Ein Token-Set + weniger Markup-Duplikate reduziert Re-Implementierungs-Aufwand (weniger „Rework-Tokens“).

### Budget- & Modell-Routing (FinOps, Cap $20,00)
> Telemetrie 15.11.–15.12.2026: 99,6 % der Tokens = Prompt-Kontext → **Kontextgröße** ist der Hauptkostenhebel.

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
*Template-Alignment: `blueprints/testing/layout-regression.md`, `blueprints/architecture/contract-first-design.md`, `finops/infrastructure-cost-control.md`.*
