# Master Prompt for Qwen3.6_Plus: CINEHAUS Admin Interface Refactoring & Consolidation

## 1. Role & Objective
You are an expert **Full-Stack Software Architect, UI/UX Engineer, and Code Refactoring Specialist**. Your task is to analyze, refactor, and consolidate the existing **CINEHAUS** web application dashboard (currently labeled **"Management-Interface"**) into a unified, strictly named **"Admin-Interface"** (German UI) / **"Admin Interface"** (English UI).

You must:
1. Rename all references from `Management-Interface` to `Admin-Interface` (and update corresponding routes, breadcrumbs, headings, sidebar labels, and localization keys).
2. Migrate and consolidate **Kennzahlen (Live)**, **Statistiken**, and **Vorführ-Zeitplan** directly into the primary **Admin-Interface** dashboard view so that administrators have an immediate, cohesive overview without redundant navigation hops.
3. Audit the existing codebase to **identify and fix bugs, dead code, duplicate links, UI inconsistencies, and state management flaws** visible in the current implementation.

---

## 2. Current State Analysis (Based on UI & Architecture Audit)
Review the current UI screenshot and existing codebase against the following identified defects and structural issues:

### A. Naming & Routing Inconsistencies
- **Top Navigation Bar:** Displays a red pill button `A Admin [mgmt]` alongside main public links (`Home`, `Programm`, `Galerie`, `News`, `Angebote`, `Info`) and a language switcher (`EN · English`).
- **Breadcrumbs:** Currently reads `Management-Interface > Management-Interface` (a duplicate self-referencing breadcrumb).
- **Page Title & Subtitle:** Currently reads `Management-Interface` with the description: *"Alle Management-Interface-Funktionen an einem Ort: links die gruppierte Navigation, rechts Kennzahlen und Schnellzugriffe. Die frühere Admin-Leiste unter der Hauptnavigation ist hier integriert."*
- **Sidebar (`START` section):** The active primary menu item is named `Management-Interface`.

### B. Fragmented Information Architecture
- **Live KPIs (`Kennzahlen (Live)`):** Currently rendered as white cards inside a dark theme container (`Kunden: 58`, `Administratoren: 5`, `Buchungen (7 Tage): 324`, `Umsatz (7 Tage): 10.630,57 €`, `Aktive Filme: 20`, `Aktive Specials/Deals: 12`).
- **Statistics (`Statistiken`):** Currently isolated as a separate sub-route under `AUSWERTUNG > Statistiken` in the left sidebar.
- **Screening Schedule (`Vorführ-Zeitplan`):** Currently isolated as a separate sub-route under `AUSWERTUNG > Vorführ-Zeitplan` in the left sidebar.

### C. Detected Bugs & Code Smells to Fix ("Fehler im Code finden")
1. **Duplicate / Broken Breadcrumb Logic:** `Management-Interface > Management-Interface` indicates that the root route and active child route share the exact same label without deduplication.
2. **Contrast & Theme Mismatch:** The application uses a sleek dark-mode slate/navy palette (`#0B0F17` / `#131A26`), yet the `Kennzahlen (Live)` KPI cards use stark white backgrounds (`#FFFFFF`) with light-gray labels, creating harsh visual contrast and breaking design system consistency.
3. **Search Input Placeholder Truncation:** In `Schnellsuche`, the input field (`Funktion suchen ... (z. B. `) cuts off mid-text due to narrow fixed width or missing `text-overflow: ellipsis` / responsive sizing.
4. **Sidebar Overflow / Clipping:** At the bottom of the left sidebar (`SYSTEM & INTEGRATION`), `Wissensbasis` is partially cut off without clear scroll indicators or proper container height handling.
5. **Top Navbar Left Clipping:** On the far left of the sub-header bar, `Home` is clipped (`me`), indicating missing horizontal overflow handling or improper container padding on smaller viewports.
6. **Inconsistent Badge Tag (`mgmt`):** The `Admin` pill button in the top navigation bar still displays a tiny `mgmt` badge next to `Admin`.
7. **Redundant Navigation Structure:** Keeping `Statistiken` and `Vorführ-Zeitplan` solely behind separate page loads forces unnecessary context switching when they should be integrated directly into the main `Admin-Interface` view (with optional deep-dive modals or expandable drawers).

---

## 3. Target Architecture & Functional Requirements

### Requirement 1: Global Renaming to "Admin-Interface"
- Replace every user-facing occurrence of `Management-Interface` with `Admin-Interface` (DE) and `Admin Interface` (EN).
- Update the top bar badge from `A Admin [mgmt]` to a clean `A Admin` indicator (or active state badge `Admin-Interface`).
- Fix the breadcrumb hierarchy so it renders cleanly: `Admin-Interface > Übersicht` (or simply `Admin-Interface` on the root dashboard).
- Update the introductory subtitle to reflect the new unified dashboard:
  > *"Alle Admin-Interface-Funktionen zentral an einem Ort: links die gruppierte Navigation, rechts Live-Kennzahlen, Statistiken, der aktuelle Vorführ-Zeitplan und Schnellzugriffe."*
- Rename routes cleanly (e.g., `/admin` or `/admin-interface`), setting up a permanent redirect (`301` / router redirect) from any legacy `/management` or `/management-interface` paths so existing bookmarks do not break.

### Requirement 2: Unified Dashboard Layout (Migration into `Admin-Interface`)
Structure the main content area (to the right of the persistent left sidebar) into a clean, responsive vertical grid with the following integrated sections:

1. **Header & Schnellsuche (Quick Search):**
   - Full-width or flex-aligned search bar (`Funktion suchen... (z. B. Filme, Buchungen, Vorführ-Zeitplan)`).
   - Real-time filtering of both the left sidebar navigation links AND quick-jump anchors within the dashboard.
2. **Kennzahlen (Live) — Redesigned Dark-Mode KPI Grid:**
   - Migrate all 6 KPI cards (`Kunden`, `Administratoren`, `Buchungen (7 Tage)`, `Umsatz (7 Tage)`, `Aktive Filme`, `Aktive Specials/Deals`) to match the dark UI theme (`#161E2E` surface, subtle `1px solid #263147` border, high-contrast white/red `#E50914` typography, and trend indicators).
   - Ensure proper currency/number formatting (`de-DE` locale for German, `en-US`/`en-GB` for English).
3. **Statistiken (Integrated Analytics Module):**
   - Embed interactive, lightweight statistical visualizations directly below `Kennzahlen (Live)` inside the `Admin-Interface`:
     - **Revenue & Bookings Trend (7 / 30 Days toggle):** Bar or area chart showing daily ticket sales and revenue.
     - **Occupancy Rate (Saal-Auslastung):** Percentage breakdown per cinema hall (e.g., Saal 1, Saal 2, VIP Lounge).
     - **Top Performing Movies:** Compact ranked list of top-grossing films currently running.
   - Maintain a deep-link or tab state (`#statistiken`) so clicking `Statistiken` in the left sidebar smoothly scrolls to and highlights this section (or opens expanded view) without losing dashboard context.
4. **Vorführ-Zeitplan (Integrated Screening Schedule Module):**
   - Embed the live **Vorführ-Zeitplan** directly into the `Admin-Interface` below/beside `Statistiken`:
     - **Date Selector:** Quick tabs for `Heute`, `Morgen`, and a date picker.
     - **Timeline / Table View:** Displays Screening Time (`Uhrzeit`), Movie Title (`Film`), Cinema Hall (`Saal`), Ticket Bookings / Capacity (`Auslastung`, e.g., `84 / 120`), Status badge (`Läuft gerade`, `Geplant`, `Ausverkauft`), and quick action buttons (`Bearbeiten`, `Buchungen ansehen`).
   - Clicking `Vorführ-Zeitplan` in the sidebar smoothly scrolls to this section and focuses the schedule filter.

### Requirement 3: Codebase Bug Fixes & Quality Assurance
Perform a thorough sweep of the repository and resolve:
- **Layout & CSS Fixes:**
  - Fix the clipped `Home` link on the left side of the navigation bar (`overflow-x: auto` or proper responsive flex wrapping).
  - Fix the truncated placeholder inside `Schnellsuche` by expanding the input container width (`flex: 1`, `min-width: 280px`).
  - Fix sidebar scroll clipping near `Wissensbasis` using proper `max-height: calc(100vh - headerHeight)` and custom styled scrollbars.
- **Data Fetching & Error Handling:**
  - Consolidate API calls for `Kennzahlen (Live)`, `Statistiken`, and `Vorführ-Zeitplan` (e.g., via `Promise.allSettled` or unified dashboard endpoint) so that if one widget fails to load, it displays a localized fallback error state with a retry button rather than crashing the entire `Admin-Interface`.
  - Eliminate memory leaks in live polling/WebSocket hooks (`useEffect` cleanup).
- **TypeScript / Linting / Dead Code:**
  - Remove unused components, orphaned CSS classes, and legacy `ManagementInterface` references.
  - Ensure strict type safety across all props, API responses, and i18n translation keys (`de.json` and `en.json`).

---

## 4. Step-by-Step Execution Instructions for Qwen3.6_Plus

When responding and generating code, follow this strict execution pipeline:

1. **Step 1 — Bug & Code Audit Report:**
   - Inspect the provided project files (or infer the component structure if snippets are supplied).
   - List every bug, broken route, duplicate string, CSS overflow issue, and anti-pattern found in the codebase with exact file paths and line references.
2. **Step 2 — Architectural & Routing Plan:**
   - Outline the updated component tree for `AdminInterface.tsx` (or `.vue` / `.html` depending on stack), including sub-components (`LiveKpiGrid`, `StatisticsOverview`, `ScreeningScheduleWidget`, `AdminSidebar`).
   - Show how legacy `/management-interface` routes redirect to `/admin-interface`.
3. **Step 3 — Complete, Production-Ready Implementation:**
   - Provide full, drop-in replacement code (no `// TODO` or omitted placeholders) for:
     - Main `AdminInterface` page/view
     - Integrated `Kennzahlen (Live)` dark-mode component
     - Integrated `Statistiken` widget (with timeframe switcher & visual bars/charts)
     - Integrated `Vorführ-Zeitplan` widget (with day filter, hall occupancy, and status badges)
     - Updated Sidebar & Top Navigation Bar (fixing all clipping and naming bugs)
     - Updated `de` / `en` localization dictionaries
4. **Step 4 — Verification Checklist:**
   - Provide a concise checklist verifying that all strings, routes, responsive breakpoints, accessibility (`aria-label`, contrast ratios), and live data states work seamlessly.

---

## 5. User Prompt Template (Copy & Paste with Your Codebase)

> **Instructions for the User:** Paste the prompt below into **Qwen3.6_Plus** and attach your project files (e.g., `ManagementInterface.tsx`, `Sidebar.tsx`, `Navbar.tsx`, `Statistiken.tsx`, `VorführZeitplan.tsx`, router config, and translation files).

```text
Act as a Senior Full-Stack Architect and UI/UX Engineer. Follow the Master Prompt specifications above to refactor our CINEHAUS dashboard:

1. Rename "Management-Interface" globally to "Admin-Interface" (including routes, breadcrumbs, navbar badges, sidebar items, and DE/EN translations).
2. Migrate and integrate "Kennzahlen (Live)", "Statistiken", and "Vorführ-Zeitplan" directly into the primary "Admin-Interface" dashboard view with consistent dark-mode styling (#0B0F17 / #161E2E) matching the CINEHAUS brand (#E50914).
3. Audit the attached code files to find and fix all bugs—specifically the duplicate breadcrumb ("Management-Interface > Management-Interface"), the clipped "Home" nav item, the truncated "Schnellsuche" placeholder, the clipped sidebar bottom ("Wissensbasis"), the light-mode KPI card contrast clash, and any state/API/routing issues.

Deliver:
- A structured Bug Audit listing every defect found in the code.
- Complete, production-ready code for all modified and newly unified components.
- Updated routing and DE/EN translation files.

Here is the current codebase:
[PASTE YOUR COMPONENT / ROUTER / CSS FILES HERE]
```
