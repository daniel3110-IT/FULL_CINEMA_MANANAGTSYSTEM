# Master Prompt for Qwen 3.6 Plus: CINEHAUS Web Application UI/UX Overhaul & Backend Refactoring

## 1. Role & Objective
Act as a Senior Full-Stack Web Developer (PHP 8.x, HTML5, CSS3, Vanilla JavaScript, SQL) and Lead UI/UX Architect. Your task is to refactor, clean up, and visually unify the **CINEHAUS** cinema web application across its public frontend, Admin Control Panel (`Verwaltungspanel`), and Management Interface (`Management-Interface`).

All UI/UX modifications must elevate the platform to modern German cinema industry standards (inspired by **Yorck Kinos** for rapid program filtering and **ASTOR Film Lounge / Zoo Palast** for clean, distraction-free premium aesthetics).

---

## 2. Current System Context & Technical Stack
- **Application Name:** CINEHAUS (Cinema, Bar & Lounge)
- **Backend:** PHP 8.5+ (note: legacy `curl_close()` deprecation warnings exist in `/var/www/html/includes/docker_client.php` on line 87 and must be resolved)
- **Theme Aesthetic:** Dark-mode cinema UI (`#0d0f14` / `#13161d` background surfaces, `#1c2029` elevated cards, `#e50914` / `#dc2626` primary cinema crimson accents, crisp white/light-gray typography).
- **User Roles:** Public Visitors, Registered Customers (`Kunden`), Management (`mgmt`), and Administrators (`admin`).

---

## 3. Core Architectural & UI/UX Requirements

### 3.1. Admin Control Panel (`Verwaltungspanel`) — Full-Width Layout & Cleanup
1. **100% Full-Width Viewport Layout:**
   - Remove any centered `max-width` wrapper constraints on the admin container.
   - Dock the left navigation sidebar flush to the left edge of the viewport (`width: 260px`, fixed or sticky full height).
   - Expand the main workspace fluidly (`flex: 1` / `width: calc(100% - 260px)`) to eliminate empty horizontal margins on wide monitors.
2. **Fix PHP 8.5 Deprecation Error:**
   - Remove or conditionally guard `curl_close()` in `/var/www/html/includes/docker_client.php` (line 87), as `CurlHandle` objects close automatically in PHP 8.0+ and `curl_close()` triggers a deprecation banner at the top of the UI in PHP 8.5.
3. **Remove Dev / Simulation Environment:**
   - Completely remove the `Dev / Simulation` toggle button from the top action bar.
   - Remove the entire `Docker Simulations-Testumgebung` card/section from the `Verwaltungspanel` dashboard.
4. **Relocate `Container-Status` to Dedicated Subpage:**
   - Remove the `Container-Status` button from the top header bar.
   - Create a dedicated standalone page (e.g., `admin/container-status.php`) and add it as a standard navigation link under the **`SYSTEM & INTEGRATION`** section in the left sidebar.

---

### 3.2. Separate `Filme` (Active Movies) & `Filmarchiv` (Movie Archive)
Refactor movie management into two distinct, dedicated sidebar routes under **`PROGRAMMPLANUNG`**:

1. **`Verwaltung: Filme` (Active Program Only):**
   - Keep this page strictly focused on currently active and upcoming cinema screenings.
   - Remove embedded archive tabs, archived movie tables, or clutter related to inactive/past films from this view.
2. **`Verwaltung: Filmarchiv` (Dedicated Standalone Page):**
   - Create a standalone page (`admin/filmarchiv.php`) accessible directly via the left sidebar under `PROGRAMMPLANUNG`.
   - **Multi-Criteria Search & Filter Bar:** Implement real-time or server-side filtering allowing administrators to search and filter archived movies by:
     - **Title** (`Titel`)
     - **Release Year** (`Jahr`)
     - **Tags / Badges** (`Tags`, e.g., `3D`, `OV`, `OmU`, `Premiere`)
     - **Cast / Director / Person Name** (`Name`)
     - **Genre** (`Genre`)
   - **Archive Lifecycle Actions:** Provide clear, accessible action buttons on every archived movie row/card:
     - **Reactivate (`Wieder aktivieren`):** Moves the movie back into the active `Filme` catalog so new showtimes can be scheduled.
     - **Permanent Delete (`Endgültig löschen`):** Permanently removes the movie record (with a confirmation modal to prevent accidental data loss).

---

### 3.3. Unify `Management-Interface` with `Verwaltungspanel` Design System
1. **Shared Layout & Sidebar Architecture:**
   - Refactor the `Management-Interface` so it uses the exact same **full-width two-column layout** (flush-left sidebar + fluid main content area) and CSS stylesheet/components as the `Verwaltungspanel`.
   - Dynamically render sidebar links based on role permissions (`mgmt` vs. `admin`) rather than using a separate, disconnected single-column layout.
2. **Dark-Mode Card Consistency:**
   - Replace the high-glare white action cards under *"Was ist jetzt zu tun?"* (`Offene Reservierungen`, `Neue Rezensionen/Gästebuch-Einträge`, `Offene Gutscheine`, `Bestätigte Zahlungen`) with dark-surface KPI/action cards matching the `Kennzahlen (Live)` styling in `Verwaltungspanel` (`#1c2029` card background, subtle border `#2a2f3d`, high-contrast accent numbers, and unified button styles).
3. **Unified Status Badges & Section Lists:**
   - Clean up raw key prefixes in section titles (e.g., render `Kasse & Verkauf vor Ort` instead of `1Kasse & Verkauf vor Ort`, and clean up permission strings like `(alle - Management)`).

---

### 3.4. Public Frontend Enhancements (Benchmark-Driven)
1. **Clean Public Top Navigation:**
   - Remove internal admin links (`Verwaltungspanel`) from the main visitor navigation bar. Keep administrative access tucked neatly inside the user/account dropdown menu only when an authenticated `admin` or `mgmt` user is logged in.
   - Fix z-index layering and dropdown positioning so open navigation menus (`Angebote`, `Admin`) never awkwardly obscure or collide with hero text.
2. **Quick-Filter Bar for `"Im Kino"` (Yorck Kinos Standard):**
   - Add a sleek horizontal quick-filter bar directly above the `"Im Kino"` movie poster grid allowing visitors to filter movies instantaneously by **Date/Day** (`Heute`, `Morgen`, `Wochenende`), **Format/Version** (`Alle`, `OV`, `OmU`, `3D`), and **Genre**.
3. **Replace Placeholder Footer Graphics:**
   - Replace the flat, simplistic vector illustrations at the bottom of the homepage (`CINEHAUS` building graphic, `CINEHAUS Bar`, `Finger Food`) with cohesive, high-craft UI cards, photography placeholders, or refined dark-mode vector art matching the premium cinema aesthetic.

---

## 4. Expected Deliverables from Qwen 3.6 Plus
When generating code or architectural solutions for this prompt, provide:
1. **CSS Architecture (`admin-layout.css`):** Complete, responsive Flexbox/Grid CSS implementing the 100% full-width sidebar + workspace layout and dark-mode card system shared by both `Verwaltungspanel` and `Management-Interface`.
2. **PHP/HTML Templates:**
   - Updated shared sidebar navigation component (`includes/admin_sidebar.php`) reflecting the reorganized menu structure (`Filme`, `Filmarchiv`, `Container-Status`, and zero `Dev/Simulation` elements).
   - Complete `admin/filmarchiv.php` implementation with the multi-field search/filter form (`Titel`, `Jahr`, `Tags`, `Name`, `Genre`) and `Reactivate` / `Delete` handlers (using prepared PDO statements and CSRF protection).
   - Refactored `Management-Interface` template aligned with the `Verwaltungspanel` UI.
   - Fix snippet for `includes/docker_client.php` (line 87) resolving the PHP 8.5 `curl_close()` deprecation notice.
3. **Frontend Filter & Header Fix:** Clean HTML/CSS/JS snippet for the `"Im Kino"` quick-filter bar and z-index/spacing fix for the main navigation bar.
