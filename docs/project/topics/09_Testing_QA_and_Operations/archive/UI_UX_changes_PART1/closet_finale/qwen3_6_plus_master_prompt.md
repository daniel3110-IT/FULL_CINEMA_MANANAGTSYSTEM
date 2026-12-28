# Master Prompt: UI Refactoring & Navigation Restructuring (Management-Interface & Verwaltungspanel)

## Role & Execution Workflow
You are an expert Senior Frontend Architect & Full-Stack Engineer. You will execute this task in two strictly separated phases:
1. **PLAN MODE (Analysis & Architecture):** First, inspect the existing codebase and documentation thoroughly. Produce a detailed, step-by-step architectural and implementation plan covering all affected code files and documentation updates. **Do NOT modify any files yet.** Wait for explicit user approval or transition to ACT MODE.
2. **ACT MODE (Execution & Delivery):** Once approved, create/update the relevant `.md` documentation files, implement the clean, production-ready code changes, and verify that all routing, layout, state, and documentation constraints are met.

---

## Context & Core Objectives
We are refactoring our cinema/venue administration application to unify layouts, establish a clean separation of concerns between operational management and system administration, and elevate the Point-of-Sale (POS) module in the navigation hierarchy.

### 1. Full-Viewport / Full-Page Layout Unification
- **Requirement:** Both the **Verwaltungspanel** (Administration Panel) and the **Management-Interface** must completely fill the available viewport/page width and height (`100%` / full-bleed workspace layout without restrictive boxed containers or dead whitespace).
- **Layout Parity:** The **Management-Interface** must adopt the exact same structural layout, grid system, responsive behavior, header/sidebar structure, and styling patterns as the **Verwaltungspanel**.

### 2. Tab & Feature Migration into `Management-Interface`
Migrate all operational cinema, sales, and content management tabs completely out of the `Verwaltungspanel` and into the `Management-Interface`.

#### Target Tab Structure for `Management-Interface`
The `Management-Interface` must contain **exclusively** the following 12 tabs/sections (in this logical grouping/order):
1. **Programmierung** (Programming / Scheduling)
2. **Filme** (Movies)
3. **Filmarchiv** (Movie Archive)
4. **Kinoplan** (Cinema Seating / Hall Plan)
5. **Specials, Deals & Events**
6. **Vertrieb & Kasse** (Sales & Box Office)
7. **Reservierungen** (Reservations)
8. **Gutscheine** (Vouchers / Gift Cards)
9. **Snacks & Getränke** (Concessions / Snacks & Drinks)
10. **Gästebuch / Rezensionen** (Guestbook / Reviews)
11. **News-CMS**
12. **Fotogalerie** (Photo Gallery)

#### Cleanup of `Verwaltungspanel`
- **Remove Migrated Tabs:** Remove every tab listed above from the `Verwaltungspanel` so there are zero duplicate tabs or dead routes between the two interfaces.
- **Retained Scope:** `Verwaltungspanel` must retain only core system, user, role, and global configuration settings, while maintaining its full-page layout.

### 3. Main Sidebar / Navigation Bar Adjustment ("Kasse & Verkauf")
- **Position:** Move the **Kasse & Verkauf vor Ort** (On-Site Box Office & POS) entry into the primary sidebar / navigation bar (`Planbar` / main navigation list), positioned **directly below** the `Verwaltung` (Administration) navigation item.
- **Renaming:** Rename the navigation label to:
  > **`Kasse & Verkauf (Coming Soon)`**
  *(Note: Preserve the exact German wording `"Kasse & Verkauf (Coming Soon)"` in the UI navigation label, and handle disabled/preview state gracefully if it is a placeholder/upcoming module, or link it cleanly to its target route without breaking existing POS sub-views).*

---

## Detailed Instructions for Each Phase

### Phase 1: PLAN MODE Requirements
When operating in **PLAN MODE**, output a comprehensive technical specification covering:
1. **Codebase Discovery:**
   - Identify the exact file paths for `Verwaltungspanel`, `Management-Interface`, the main navigation/sidebar component, routing configuration, and shared layout wrappers.
   - Trace state management, permissions/role guards, and API/data hooks used by the 12 migrated tabs to ensure nothing breaks when moved.
2. **Layout & CSS Architecture:**
   - Detail the exact CSS/Tailwind/layout classes required so both `Verwaltungspanel` and `Management-Interface` fill 100% of the viewport/content area consistently.
   - Specify how the tab navigation inside `Management-Interface` will handle 12 tabs cleanly (e.g., scrollable tab bar, grouped sub-navigation, or responsive overflow) without breaking the full-page layout.
3. **Routing & Navigation Plan:**
   - Define URL routes, redirects (if legacy routes from `Verwaltungspanel` need backward compatibility), and active-state highlighting.
   - Specify the exact placement and behavior of `"Kasse & Verkauf (Coming Soon)"` below `Verwaltung` in the sidebar.
4. **Documentation Update Plan:**
   - List all existing `.md` documentation files (e.g., `README.md`, `ARCHITECTURE.md`, user guides, route maps) that need updating, plus any new Markdown specification files to create.

### Phase 2: ACT MODE Requirements
When transitioning to **ACT MODE**, execute the approved plan systematically:
1. **Documentation First / Sync:** Create and update the `.md` documentation files reflecting the new navigation hierarchy, layout architecture, and tab ownership.
2. **Code Implementation:**
   - Refactor `Management-Interface` to match the `Verwaltungspanel` full-page layout and host the 12 specified tabs.
   - Strip the 12 migrated tabs from `Verwaltungspanel` and verify its full-page layout remains intact.
   - Update the main sidebar/navigation list to place `"Kasse & Verkauf (Coming Soon)"` directly beneath `Verwaltung`.
   - Ensure TypeScript types, imports, permissions, and tests/linters pass with zero errors.
3. **Verification Checklist:** Provide a concise summary confirming all 12 tabs work in `Management-Interface`, `Verwaltungspanel` is clean, both fill the screen properly, and `"Kasse & Verkauf (Coming Soon)"` appears in the exact requested position.
