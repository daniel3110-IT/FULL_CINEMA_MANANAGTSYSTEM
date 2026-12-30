# Master Prompt: UI & Navigation Refactoring ("Verwaltung" -> "Management-Interface" + Standalone POS Tab)

**Target Model:** Qwen3.6-Plus  
**Role:** Senior Full-Stack Software Engineer & UI/UX Architect  
**Task:** Refactor application navigation labels, unify subpage branding under "Management-Interface", and decouple the "Kasse & Verkauf" module into a standalone view opening in a new browser tab.

---

## 1. Context & Objective

You are tasked with refactoring an existing web application's navigation structure, page headers, and routing architecture. Currently, several subpages listed in the sidebar/navigation menu still display legacy **"Verwaltung"** (Administration) labels, headers, and breadcrumbs. Additionally, the **"Kasse & Verkauf (Coming Soon)"** item needs to be upgraded from a placeholder/inline route into an independent, standalone page that opens in a new browser tab (`target="_blank"`) featuring its own dedicated overview and authentication flow.

---

## 2. Detailed Functional & Technical Requirements

### Requirement A: Global Rebranding from "Verwaltung" to "Management-Interface"
1. **Codebase-Wide Search & Replace (Context-Aware):**
   - Scan all navigation menus, sidebar lists, subpages, page titles (`<title>`), header components (`<h1>`, `<h2>`), breadcrumbs, route metadata, and i18n/translation files.
   - Replace all user-facing occurrences of **"Verwaltung"** that refer to the administrative subpages with **"Management-Interface"** (or contextual equivalents such as `Management-Interface – [Subpage Name]`).
   - *Constraint:* Do **not** blindly replace internal backend variable names, database table names, or API endpoints unless explicitly part of UI routing/display labels, to avoid breaking existing API contracts.
2. **Subpage Consistency:**
   - Ensure every subpage accessible via the sidebar/navigation list consistently displays **"Management-Interface"** in its page header, browser tab title, and breadcrumb trail.

### Requirement B: Standalone "Kasse & Verkauf" Module (New Tab & Dedicated Overview)
1. **Navigation Link Behavior:**
   - Locate the **"Kasse & Verkauf"** (currently labeled *"Kasse & Verkauf (Coming Soon)"*) entry in the main navigation/sidebar list.
   - Remove the `(Coming Soon)` badge/suffix (or update its status badge to reflect an active/standalone module).
   - Configure the navigation item to open as a **standalone page in a new browser tab** (`target="_blank"` with `rel="noopener noreferrer"`).
   - Ensure this route renders **without** the standard Management-Interface sidebar shell (or uses a dedicated full-screen POS layout wrapper) so it functions as an independent web app/window.
2. **Standalone Page Overview & Authentication Features:**
   - Implement/verify the dedicated overview screen for **Kasse & Verkauf** containing the defined POS & sales hub functions:
     - **Staff Login / Authentication Gate (`Anmeldung`):** Dedicated cashier/operator login screen (e.g., PIN pad, badge/user selection, or credentials login) with session state handling before granting access to register operations.
     - **POS Overview Dashboard (`Übersicht`):** Once authenticated (or as the core landing structure), display the defined overview modules:
       - Active register/till status (`Kassenstatus` & shift open/close controls).
       - Quick-access tiles for Sales/Checkout (`Verkauf`), Daily Closing (`Tagesabschluss`), Transaction History (`Belege & Transaktionen`), and Cash Drawer Management (`Kassenbuch`).
       - Current logged-in operator indicator with quick switch/logout (`Abmelden / Benutzerwechsel`).

### Requirement C: Codebase Audit & Cleanup ("Check the Code")
1. **Dead Code & Broken Links Check:**
   - Verify that no orphaned routes, broken internal links, or leftover `"Verwaltung"` UI strings remain in the subpages.
   - Check routing guards/middleware so that opening `/kasse-verkauf` (or the designated POS route) in a new tab handles authentication cleanly without redirect loops back to the Management-Interface layout.
2. **UI/UX & Accessibility Verification:**
   - Ensure responsive layout behavior on the standalone POS page (optimized for both desktop and tablet/touch POS screens).
   - Verify semantic HTML, proper ARIA attributes on navigation links (`aria-label` indicating opens in new tab), and consistent styling with the existing design system.

---

## 3. Execution Instructions for Qwen3.6-Plus

When executing this refactoring, follow this exact step-by-step workflow:

1. **Analyze & Map:** Inspect the provided codebase structure (router config, sidebar/navigation components, subpage views, layout wrappers, and auth components). List every file containing `"Verwaltung"` or `"Kasse & Verkauf"`.
2. **Refactor Navigation & Subpages:** Update all subpage headers, titles, breadcrumbs, and sidebar labels from `"Verwaltung"` to `"Management-Interface"`.
3. **Implement Standalone POS Route & Layout:**
   - Create/update the standalone route and dedicated layout for **Kasse & Verkauf**.
   - Update the sidebar link to open in a new tab (`target="_blank" rel="noopener noreferrer"`).
   - Build/connect the **Anmeldung** (cashier login) and **Übersicht** (POS overview dashboard) components with clean state management.
4. **Verify & Output:**
   - Perform a final grep/audit across the modified files to confirm zero residual `"Verwaltung"` labels in UI components and zero TypeScript/linting/routing errors.
   - Present the complete, production-ready code changes organized clearly by file path, followed by a brief verification checklist.
