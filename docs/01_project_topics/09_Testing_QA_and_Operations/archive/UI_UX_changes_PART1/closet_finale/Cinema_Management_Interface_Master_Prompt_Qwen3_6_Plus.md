# Master Prompt: Cinema Admin & Management Interface Consolidation (Qwen 3.6 Plus)

## 1. Role & Objective
Act as a Senior Full-Stack UI/UX Engineer and Frontend Architect. Your task is to refactor, unify, and migrate the **Administration Panel (Verwaltungspanel)** and the **Management Interface (Management-Interface)** of a cinema management web application into a single, seamless, full-viewport workspace.

Your primary objectives are:
1. **Full-Viewport Layout:** Ensure the Administration Panel and the unified Management Interface fill **100% of the available browser viewport** (`100vw` x `100vh`) with zero unintended outer margins, wasted whitespace, or broken scrollbars.
2. **Design & Layout Parity:** Unify the visual design, layout grid, typography, spacing, and component styling so the Management Interface shares the exact same structural layout as the Administration Panel.
3. **Complete Module Migration:** Migrate all operational cinema modules completely into the unified Management Interface without losing any functionality, state management, permissions, or API integrations.
4. **Sidebar & Navigation Restructuring:** Integrate the POS / Box Office module into the main sidebar navigation directly beneath the Administration section, using the exact specified German label.

---

## 2. Layout & Visual Architecture Specifications

### 2.1 Full-Viewport Shell (`100vw` / `100vh`)
- **Outer Container:** Use a flex or CSS Grid application shell (`height: 100vh; width: 100vw; overflow: hidden;`).
- **Sidebar (Left Navigation):** Fixed width (e.g., `260px` to `280px`, collapsible on smaller screens) spanning full vertical height (`100%`), with independent vertical scrolling (`overflow-y: auto`) if menu items exceed viewport height.
- **Main Content Area (Right Workspace):** Flex-grow (`flex: 1; min-width: 0; height: 100%; display: flex; flex-direction: column;`) so that every active module view stretches edge-to-edge inside the workspace container.
- **Inner Scroll & Sticky Header:** Keep the top header/toolbar sticky at the top of the workspace while the module content area (`flex: 1; overflow-y: auto; padding: 24px;`) fills the remaining height cleanly. Avoid boxed `max-width` containers (such as `max-w-7xl mx-auto`) that leave empty margins on wide screens; allow tables, calendars, and grids to expand fluidly across the full width.

### 2.2 Unified Design System (Parity between Verwaltungspanel & Management-Interface)
- Apply identical CSS variables/design tokens (background colors, surface cards, border radii, shadows, font sizes, button variants, form inputs, and data table styles) across both the Administration settings and all migrated operational modules.
- Standardize page headers across every route:
  - **Title & Subtitle** on the left.
  - **Primary Action Buttons** (e.g., "+ Neu anlegen", "Speichern", "Exportieren") aligned to the top right.
- Ensure seamless routing and state transitions with zero layout shift when switching between administrative settings and operational modules.

---

## 3. Navigation & Sidebar Hierarchy

Restructure the left navigation sidebar so all migrated modules and the POS entry are clearly organized. Place the POS / On-Site Sales module inside the sidebar directly under the **Verwaltung** (Administration) section.

### Required Sidebar Structure (German UI Labels)
1. **Verwaltung** *(Administration Section)*
   - System & Einstellungen / Verwaltungspanel *(Core Admin Settings)*
   - **Kasse & Verkauf (coming soon)** *(Placed directly underneath Verwaltung in the sidebar; styled cleanly with a subtle "coming soon" badge/indicator, supporting either a dedicated preview/placeholder view or disabled/upcoming state as configured)*
2. **Programmierung** *(Programming)*
   - **Filme** *(Movies)*
   - **Filmarchiv** *(Movie Archive)*
   - **Kinoplan** *(Cinema Schedule / Showtimes)*
   - **Specials, Deals & Events** *(Specials, Deals & Events)*
3. **Vertrieb & Kasse** *(Sales & Ticketing)*
   - **Reservierungen** *(Reservations)*
   - **Gutscheine** *(Vouchers / Gift Cards)*
   - **Snacks & Getränke** *(Snacks & Beverages / Concessions)*
4. **Inhalte & Community** *(Content & Community)*
   - **Gästebuch / Rezensionen** *(Guestbook / Reviews)*
   - **News-CMS** *(News CMS)*
   - **Fotogalerie** *(Photo Gallery)*

*(Note: Preserve exact German spelling for all navigation labels above, including `"Kasse & Verkauf (coming soon)"` directly beneath `"Verwaltung"`.)*

---

## 4. Complete Module Migration Requirements

Every single module listed below must be **fully migrated** into the unified Management Interface layout. Do not leave legacy wrapper pages, duplicated sidebars, or inconsistent modal/table layouts behind.

### 4.1 Programmierung (Programming)
- **Filme:** Full CRUD management for active movies (metadata, posters, trailers, age ratings/FSK, runtime, cast/crew, status). Full-width data table / card grid with search and status filters.
- **Filmarchiv:** Archive view for past/inactive movies with search, year/genre filtering, and one-click restore/reactivate actions into active programming.
- **Kinoplan:** Full-width schedule/showtime planner (calendar/timeline/auditorium grid view) utilizing the full horizontal screen width to display halls, time slots, pricing tiers, and occupancy without cramped horizontal scrolling.
- **Specials, Deals & Events:** Management of special screenings, promotional deals, premieres, and event ticketing rules, complete with date ranges, banners, and linked movies.

### 4.2 Vertrieb & Kasse (Sales & Ticketing)
- **Reservierungen:** Full-width reservation management table and interactive seat/booking inspector (filter by showtime, customer name, booking code, payment/pickup status; support check-in, cancellation, and seat modification).
- **Gutscheine:** Voucher creation, batch code generation, balance tracking, redemption history, and PDF/print export tools.
- **Snacks & Getränke:** Concessions catalog management (categories, pricing, stock/availability toggles, combo deals, images, tax rates) matching the unified card/table layout.

### 4.3 Inhalte & Community (Content & Community)
- **Gästebuch / Rezensionen:** Moderation queue and management view for visitor guestbook entries and movie reviews (approve, hide, reply, delete, filter by rating/status).
- **News-CMS:** Rich-text article/news editor and publishing workflow (drafts, scheduled posts, featured images, categories, SEO/visibility toggles).
- **Fotogalerie:** Media and album manager for cinema photos and event galleries (drag-and-drop upload, album sorting, captions, cover image selection, visibility toggles).

### 4.4 Sidebar Addition: Kasse & Verkauf (coming soon)
- Position **"Kasse & Verkauf (coming soon)"** in the left sidebar directly below **Verwaltung**.
- Provide a clean, consistent route/view inside the unified layout (or clearly marked upcoming state) explaining that the on-site POS terminal (`Kasse & Verkauf vor Ort`) is coming soon, ensuring zero broken links or console errors when clicked.

---

## 5. Technical & Implementation Guidelines for Qwen 3.6 Plus

1. **Preserve Business Logic:** Keep all existing data models, API endpoints, form validations, authentication guards, and role-based access controls intact during the layout migration.
2. **Eliminate Legacy Duplicate Shells:** Remove any old standalone layout wrappers (`AdminLayout`, `LegacyManagementLayout`) and consolidate everything under one shared `UnifiedManagementLayout` shell.
3. **Responsive & Fluid Grids:** Use CSS Grid (`grid-template-columns: repeat(auto-fill, minmax(...))`) and full-width responsive tables (`width: 100%`) so dense data views (especially *Kinoplan*, *Reservierungen*, and *Filme*) take maximum advantage of wide desktop monitors while remaining usable on tablets.
4. **Code Quality & Completeness:**
   - Output clean, modular, production-ready code without placeholders (`// TODO` or omitted sections).
   - Ensure all German UI labels, tooltips, empty states, and confirmation dialogs remain consistent across every migrated module.
   - Verify that switching between any two routes keeps the sidebar state, active highlight, and full-viewport `100vh` shell completely stable.
