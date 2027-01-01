# High-Level Architecture

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Senior Principal Software Architect

## Executive Summary
CINEHAUS is a **modular monolith** without framework dependencies: PHP 8.5 behind Apache 2.4
(`mod_php`), MariaDB 11.4, and a front controller (`app/index.php`) that routes via a backed
`enum Seite`. Pages follow a strict MVC trio (`pages/` thin delegator → `controllers/` logic →
`views/` output). Optional integrations are flag-gated and fail open to core behaviour.

## 1. Component Diagram

```mermaid
flowchart TB
    subgraph Browser
        PUB[Public site]
        PANEL[Admin/Management panel shell]
        POS[Standalone Kassensystem admin_pos]
    end
    subgraph "app/ (PHP 8.5 monolith)"
        IDX["index.php — enum Seite + route_guard()"]
        AUTH["includes/auth.php (session, RBAC)"]
        SHELL["includes/admin_panel_shell.php (aside + KI slot)"]
        BOOK["includes/pos_booking.php (atomic checkout)"]
        LOCK["includes/seats_lock.php (Sitzsperre 5 min)"]
        GW["includes/pos_payment_client.php (gateway)"]
        CACHE["includes/query_cache.php (file JSON, tag stats/schedule)"]
    end
    DB[("MariaDB cinemagsys")]
    SIM["cinehaus-pos-simulator :9090 (Dev/Test, profile sim)"]

    PUB --> IDX
    PANEL --> IDX
    POS --> IDX
    IDX --> AUTH --> DB
    IDX --> SHELL
    BOOK --> LOCK --> DB
    BOOK --> GW
    GW -->|pos_sim ON + POS_SIM_BASE_URL| SIM
    GW -->|OFF/offline| FILE["includes/pos_payment.php (file sim)"]
    SHELL --> CACHE --> DB
```

## 2. Request Lifecycle
1. `index.php` boots `db.php`, `integrations.php`, `auth.php`, `i18n.php`, `security.php`.
2. `session_start_secure()` (httponly, SameSite=Lax, 4-hour idle timeout, 14400 s — Rev. 97).
3. Route resolved via `Seite::tryFrom($roh)` (unknown → 404) + `route_guard($roh)`:
   admin routes need `mgmt` or the `seiten_recht_map()` permission (fail-closed).
4. Panel routes render inside `admin_panel_shell.php` (`<aside>` sidebar, `<details>` groups,
   `#ki-leiste` slot); `admin_pos`/`admin_pos_bon` use a standalone minimal document shell.
5. Controllers wrap state in one DB transaction where needed; views are pure output (`e()`).

## 3. Key Boundaries
- **Core** (always on): web/db, booking, RBAC, admin panel.
- **Optional integrations** (`integration_enabled()`: JSON → ENV → OFF): `ldap`, `nextcloud`,
  `payment_sim`, `mail_sim`, `llm`, `pos_sim`, `office`, `talk`.
- **Simulators** are Dev/Test only (`dev_and_test/`, `services/pos_payment_simulator/`).

## 4. Edge cases
- Route not in enum → 404 page uses `ch-stack`; unknown `admin_*` → 403 (route_guard).
- Panel responses are `Cache-Control: no-store`; assets use `?v=filemtime` + `.htaccess` TTL.
- Session closed early (`session_write_close()`) before external probes (LLM health, RSS).

## Cross-References
- Single-tenant since Rev. 57 (no tenant layer) · [Tech stack & ADRs](03_tech_stack_and_adr.md) · [Integrations](04_integration_architecture.md)
- [Data models](../03_Database_and_DataModels/01_er_diagram_and_overview.md) · [API](../04_Backend_and_API/01_api_design_guidelines.md)
