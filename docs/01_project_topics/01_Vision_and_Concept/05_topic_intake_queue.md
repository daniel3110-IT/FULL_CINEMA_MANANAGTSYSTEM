# _New_Topics.md — Topic Intake Queue

> **Purpose:** the single, parseable intake queue for raw topics in
> `docs/00_future_project/`. The user adds numbered items (`1…n`) here; the AI
> agent turns each item into a standardized `requirement_<name>.md`.
>
> **Security rule:** the AI agent performs **no Git actions** (`git add/commit/
> push/pull/merge/branch/reset/checkout`, `gh`, …). All Git/GitHub operations are
> performed manually by the user. At most a read-only `git status` is allowed.

---

## 1. How the user adds a topic

1. Add one line under **§3 Intake queue**, numbered `1…n`, following the format:
   `- [NEW] <topic> — <context> | target: <project-or-standalone>`
2. Use the **status tags** below. `[NEW]` is the default for a fresh entry.
3. Optionally add a free-form note under **§4 Raw notes**.

Example:

```
- [NEW] Dark mode toggle for the public site — client wants a light/dark switch in the header | target: Redesign_UI_UX
- [NEW] Fix misaligned seat-chart legend on the booking page | target: standalone
```

## 2. Automated parsing rules (for the AI agent)

When the user triggers processing (e.g. "process _New_Topics.md"):

1. Read **`docs/00_future_project/README.md`**, **`AGENT.md`**, this file,
   **`docs/00_future_project/_project-templates/`** and **`docs/00_PROJECT_TEMPLATES/`**
   before generating anything.
2. For every item with status **`[NEW]`**:
   - Generate a standalone `requirement_<name>.md` using
     `_project-templates/template_requirement.md` (snake_case English name).
   - Destination:
     - if `target: <Project>` names an existing folder under
       `docs/00_future_project/`, write inside that folder;
     - otherwise write `docs/00_future_project/requirement_<name>.md`.
   - Fill goal, scope, business rules, functional/non-functional requirements,
     acceptance criteria (no unresolved placeholders).
   - Change the intake line status to **`[PROCESSED]`** and link the new file.
3. Never skip a `[NEW]` item. Never invent a target project folder that does not exist —
   fall back to standalone and note it.
4. Do **not** run any Git command (see security rule).

## 3. Intake queue

| #   | Status | Topic | Target | Requirement file |
| --- | ------ | ----- | ------ | ---------------- |
| 1   | [PROCESSED] | Admin/Management interface refactoring, full-width layout, news split-screen, performance | requirement_admin_management_refactoring | [`requirement_admin_management_refactoring.md`](../09_Testing_QA_and_Operations/archive/requirement_admin_management_refactoring/requirement_admin_management_refactoring.md) |
| 2   | [PROCESSED] | W1 — Navigation layout, UI cleanup & page speed: `<aside>` sidebar + KI-Leiste slot, collapsible admin/AI panels, management header cleanup, unified statistics, receipts multi-page preview + layout controls, asset/query caching | 01_project_topics | [`_project-templates/01_ui_navigation_stats_receipts.md`](../02_Architecture_and_SystemDesign/slice_blueprints/01_ui_navigation_stats_receipts.md) |
| 3   | [PROCESSED] | W2 — Standalone Kassensystem: rename, muted palette, Film→Uhrzeit→Saal→Saalplan booking with `Sitzsperre`, Bar/Karte simulation, atomic checkout, Kasse role | 01_project_topics | [`_project-templates/02_kassensystem_pos_and_seat_booking.md`](../02_Architecture_and_SystemDesign/slice_blueprints/02_kassensystem_pos_and_seat_booking.md) |
| 4   | [PROCESSED] | W3 — External SaaS links: `ExternerLink` registry, admin CRUD + management page, `${ENV}` URL resolution, LDAP group gating | 01_project_topics | [`_project-templates/03_external_saas_links_and_ldap.md`](../02_Architecture_and_SystemDesign/slice_blueprints/03_external_saas_links_and_ldap.md) |
| 5   | [PROCESSED] | W4 — Test credentials separation (`dev_and_test/credentials/`) + control GUI 3-group layout + POS payment simulator + zero-error Dev/Test startup | 01_project_topics | [`_project-templates/04_dev_test_credentials_and_control_gui.md`](../02_Architecture_and_SystemDesign/slice_blueprints/04_dev_test_credentials_and_control_gui.md) |
| 6   | [PROCESSED] | W5 — Dedicated POS payment simulator Docker container `cinehaus-pos-simulator` (Bar & Karte HTTP/JSON API, PHP gateway client, Admin test panel, GUI quick controls) | 01_project_topics | [`_project-templates/02b_pos_payment_simulator_container.md`](../02_Architecture_and_SystemDesign/slice_blueprints/02b_pos_payment_simulator_container.md) |
| 7   | [PROCESSED] | W6 — Rev. 63: Member Area Expansion (Stammdaten + CineClub-Loyalty-Wallet, CinePass/Merkliste/Sitzpräferenzen, Gruppenapp/Split-Pay, Film-Journal/Empfehlungen) + 150+ Mitglieder-Seed + 20+ Filmkatalog (Now Showing/Upcoming) + Filmarchiv/Klassiker/Kollektionen (S6–S13) | 01_project_topics | [`_New_Topics.md`](../_New_Topics.md) · [`06_rev63_schema_and_seeds.md`](../_project-templates/06_rev63_schema_and_seeds.md) |
|     |        |       |        |                  |

## 4. Raw notes

«Free-form notes, links, screenshots references — optional.»

---

## Status tag legend

| Tag | Meaning |
|---|---|
| `[NEW]` | Raw topic — not yet turned into a requirement |
| `[PROCESSED]` | Requirement file generated (`requirement_<name>.md`) |
| `[HANDED OVER]` | Requirement moved to `docs/01_project_requirements/` for execution |
| `[DECLINED]` | Out of scope / not pursued (keep with a one-line reason) |

---

## 5. Technical specification — Rev. 59–60 cycle (20.12.2026, PLAN MODE)

> **Status:** PLAN artefact complete → ready for ACT (`deepseek/deepseek-v4.1-flash-1214`).
> **Atomic task checklist:** [`Open_New_Topics.md`](06_active_tasks_and_checklist.md).
> **Slice blueprints:** [`_project-templates/_INDEX.md`](../02_Architecture_and_SystemDesign/slice_blueprints/_INDEX.md).
> **Audit baseline:** [`IMPLEMENTATION_STATUS.md`](../09_Testing_QA_and_Operations/04_implementation_status_tracker.md) §14.
> **Model routing:** PLAN `qwen/qwen3.6-plus` → ACT `deepseek/deepseek-v4.1-flash-1214`
> (85/12/3 envelope; no frontier escalation).

### 5.0 System architecture of the cycle

```mermaid
flowchart LR
    subgraph Browser["Browser"]
        UI1["Management-Interface\n(panel shell)"]
        UI2["Kassensystem\n?seite=admin_pos (standalone)"]
        UI3["Admin-Interface\n(panel shell)"]
    end
    subgraph KINO["app/ — PHP 8.5 front controller"]
        IDX["index.php\nenum Seite + route_guard() + Cache-Control"]
        SHELL["includes/admin_panel_shell.php\naside sidebar + KI-Leiste slot"]
        MNAV["includes/management_nav.php"]
        ANAV["includes/admin_nav.php"]
        POSC["controllers/admin_pos.php\nVerkauf · Kassenstatus · Tagesabschluss"]
        POSB["includes/pos_booking.php\natomic checkout"]
        POSP["includes/pos_payment.php\nBar / Karte simulation"]
        LOCK["includes/seats_lock.php\nSitzsperre TTL 5 min"]
        XL["includes/external_links.php\n${ENV} resolve + LDAP gate"]
        QC["includes/query_cache.php\nfile JSON TTL + tag invalidation"]
        STAT["includes/statistics_lib.php\nunified statistics"]
    end
    DB[("MariaDB cinemagsys\nSitzsperre · KassenSession · KassenTransaktion\nKassenZahlung · ExternerLink")]
    SIM["dev_and_test/simulations/\npos_terminal_state.json"]
    GUI["cinehaus_control_gui.py\n3 groups + POS simulator"]
    UI1 --> IDX --> SHELL --> MNAV & ANAV
    UI3 --> IDX
    UI2 --> IDX --> POSC
    POSC --> LOCK --> DB
    POSC --> POSB --> DB
    POSC --> POSP --> SIM
    SHELL --> QC --> DB
    SHELL --> XL --> DB
    STAT --> DB
    GUI -. "writes (atomic)" .-> SIM
```

### 5.1 Workstream W1 — Navigation, UI cleanup, statistics, receipts, page speed (Rev. 59)

Full implementation spec: [`_project-templates/01_ui_navigation_stats_receipts.md`](../02_Architecture_and_SystemDesign/slice_blueprints/01_ui_navigation_stats_receipts.md).

- **Sidebar:** `<aside class="ch-panel-aside">` wraps `ch-panel-nav` + a reserved
  `<section id="ki-leiste">` placeholder (KI-Leiste comes later). Token-only CSS grid
  `264px minmax(0, 1fr)`, sticky, `960px` breakpoint → single column.
- **Collapsible:** native `<details>/<summary>` for nav groups, statistics blocks and all
  `admin_ai` panels; active group always `open`; optional `localStorage` state.
- **Management cleanup:** remove `(alle – Management)` (`app/controllers/management.php` L88–91);
  move "Was ist jetzt zu tun?" to the very top of `app/views/management.php`.
- **Unified statistics:** merge KPI + statistics on `management`; `admin_statistics` gains
  deeper SQL metrics, GET search/filter (`q`, `von`, `bis`, `status`) and collapsible charts;
  results cached with `query_cache_holen('stats:*', 60, …)` + `query_cache_invalidieren('stats')`
  on booking/checkout writes.
- **Receipts:** `?seite=admin_receipts&vorschau=<ID>` detail view with multi-page switcher
  (`weitere Seiten`), live page preview and inline layout controls persisted as one JSON setting.
- **Employees/AI:** modernised employee forms + collapsible **Mitarbeiter-Verzeichnis**;
  `admin_ai` typography consolidated to one `__t()` string per sentence + collapsible panels.
- **Speed:** `.htaccess` static `Cache-Control: public, max-age=604800` (Apache ETag default),
  `defer` on `copyright.js`, stats fragment cache, keep `session_write_close()` before probes.

### 5.2 Workstream W2 — Standalone Kassensystem (Rev. 60A, condensed)

Delivered: standalone POS workspace `?seite=admin_pos` (interactive seat map, split pay,
bar/card, receipts `admin_pos_bon`, config `admin_pos_config`, scan `admin_scan`), sessions
(`KassenSession`/`KassenTransaktion`/`KassenZahlung`), provider abstraction with simulation
(`pos_payment.php`, `pos_terminal_state.json`), Rev. 61 pos-simulator (:9090), Rev. 71 control
center integration, Rev. 72 POS fixes. Remaining POS improvements: Deepdrift report 05
(sections 4 and 6). Blueprint: `02_Architecture_and_SystemDesign/slice_blueprints/
02_kassensystem_pos_and_seat_booking.md`; original spec text is in git history.
### 5.3 Workstream W3 — External SaaS links + LDAP gating (Rev. 60B)

Full implementation spec: [`_project-templates/03_external_saas_links_and_ldap.md`](../02_Architecture_and_SystemDesign/slice_blueprints/03_external_saas_links_and_ldap.md).

#### 5.3.1 Resolution flow

```mermaid
flowchart TD
    A["Admin: ExternerLink anlegen\nUrlVorlage = ${NEXTCLOUD_URL}"] --> B[("ExternerLink")]
    C["Mitarbeiter öffnet ?seite=admin_saas_links"] --> D{"LdapGruppe gesetzt?"}
    D -- "nein (NULL/leer)" --> E["Link anzeigen"]
    D -- "ja" --> F{"meine_ldap_gruppen()\nenthält Gruppe?"}
    F -- "ja" --> E
    F -- "nein" --> G["Link ausblenden\n(Route bleibt 403-geschützt)"]
    E --> H["externer_link_url()\nlöst ${VAR} aus getenv()"]
    H --> I{"Variable gesetzt?"}
    I -- "ja" --> J["Karte mit href (target=_blank\nrel=noopener noreferrer)"]
    I -- "nein" --> K["Karte deaktiviert\n'Hinweis: Umgebungsvariable fehlt'"]
    B --> D
```

#### 5.3.2 Schema change

```sql
CREATE TABLE IF NOT EXISTS `ExternerLink` (
  `ID_ExternerLink` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Name`            varchar(100) NOT NULL,
  `Beschreibung`    varchar(255) NULL,
  `UrlVorlage`      varchar(255) NOT NULL,
  `Icon`            varchar(32)  NOT NULL DEFAULT 'info',
  `LdapGruppe`      varchar(80)  NULL,
  `Sortierung`      int(11)      NOT NULL DEFAULT 100,
  `Aktiv`           tinyint(1)   NOT NULL DEFAULT 1,
  `ErstelltAm`      datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_ExternerLink`),
  KEY `IDX_ExternerLink_Aktiv` (`Aktiv`, `Sortierung`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ExternerLink`
  (`ID_ExternerLink`, `Name`, `Beschreibung`, `UrlVorlage`, `Icon`, `LdapGruppe`, `Sortierung`, `Aktiv`)
VALUES
  (1, 'Nextcloud', 'Gruppenware & Dateien', '${NEXTCLOUD_URL}', 'key', NULL, 10, 1),
  (2, 'Externes Buchungssystem', 'Platzhalter – URL in .env setzen', '${EXT_BOOKING_URL}', 'ticket', NULL, 20, 0);
```

Routes: `admin_external_links` (Admin-Interface, `links.manage`) and `admin_saas_links`
(Management-Interface, `links.use`). Env keys documented in `.env.example`:
`NEXTCLOUD_URL`, `EXT_BOOKING_URL`. No hardcoded hosts in SQL — the same rows work in
Dev/Test (localhost ports) and Production (real domains).

### 5.4 Workstream W4 — Dev/Test credentials + Control GUI (Rev. 60C)

Full implementation spec: [`_project-templates/04_dev_test_credentials_and_control_gui.md`](../02_Architecture_and_SystemDesign/slice_blueprints/04_dev_test_credentials_and_control_gui.md).

```text
dev_and_test/credentials/
├── 00_README.md              # index, import contract, append rule, production boundary
├── 01_ldap_accounts.md       # LDAP server, bind DNs, bootstrap users, groups
├── 02_app_accounts.md        # admin + staff + demo RBAC logins
├── 03_rbac_matrix.md         # role→permission expectations incl. pos.use
├── 04_seed_data.md           # seed fixtures + seed commands
├── 05_pos_simulation.md      # POS test scenarios (Bar/Karte outcomes)
├── credentials.json          # machine-readable source (scripts/containers import this)
└── env_test.example          # test env template (documented defaults, no real secrets)
```

- Root `test_credentials.md` → pointer with §-to-file mapping; all references updated (grep).
- Control GUI (`cinehaus_control_gui.py`): **3 container groups** —
  `1 · Core` (web, db), `2 · Identity & Groupware` (ldap, phpLDAPadmin/lam, nextcloud),
  `3 · Tools & Simulation` (phpMyAdmin, payment simulators, mail simulator, Stalwart);
  group field lives in `stack_registry.json` (read via `stack_model.py`).
- POS simulator panel writes `dev_and_test/simulations/pos_terminal_state.json` atomically
  (`{"karte":"ok|reject|timeout"}`); `--set-pos-karte <outcome>` headless flag for e2e tests;
  consumed by `includes/pos_payment.php` in Dev/Test only.
- Zero-error Dev/Test startup: `preflight.sh`, `--self-check`, idempotent schema import,
  `quality_gate.sh` all green.

### 5.5 Vertical slices (execution order)

| Slice | Rev. | Workstream | Depends on | Exit = all tasks + gates |
|---|---|---|---|---|
| **S1** | 59 | W1 — navigation, stats, receipts, speed | – | T1.1–T1.9 ✔, blueprint §5 criteria ✔ |
| **S2** | 60A | W2 — Kassensystem POS | S1 (nav/labels/stat cache tag) | T2.1–T2.8 ✔, blueprint §6 criteria ✔ |
| **S3** | 60B | W3 — external links + LDAP | S1 (nav slots, title map) | T3.1–T3.6 ✔, blueprint §5 criteria ✔ |
| **S4** | 60C | W4 — credentials + control GUI | S2 (POS sim file contract) | T4.1–T4.5 ✔, blueprint §7 criteria ✔ |

**Cross-slice contracts:**
1. `query_cache` tag `stats` — S1 invalidates on booking writes; S2 checkout must invalidate it too.
2. `dev_and_test/simulations/pos_terminal_state.json` — S2 defines the reader (`pos_payment.php`),
   S4 defines the writer (control GUI). Schema: `{"karte":"ok|reject|timeout"}`.
3. Route registration is mandatory in `seiten_recht_map()` for every new `admin_*` route
   (deny-by-default via `route_guard()`).
4. New permissions seeded in `app/sql/cinehausdb.sql` (`INSERT IGNORE`): `pos.use` (role 3),
   `pos.manage`, `links.manage`, `links.use` (roles 1–8).
5. Title map `titel_für_panel()` in `admin_panel_shell.php` must know every new route.

### 5.6 Out-of-scope guard (non-goals)

- No SASS/build tooling, no Composer, no CDN, no new JS/Python libraries.
- No TSE/fiscal cash-register certification; no real card terminal integration in this cycle.
- No changes to the public booking flow (`controllers/seats.php` behaviour) beyond reusing helpers.
- No multi-tenant changes (`Mandant`) and no AI forecasting work in this cycle.
- Production stays AI-free; handover only via checksummed packages (`dev_and_test/` excluded).

---

## 6. Rev. 61 — POS Payment Simulator Docker Container (PLAN → ACT)

> **Blueprint:** [`_project-templates/02b_pos_payment_simulator_container.md`](../02_Architecture_and_SystemDesign/slice_blueprints/02b_pos_payment_simulator_container.md)
> **Tasks:** [`Open_New_Topics.md`](06_active_tasks_and_checklist.md) § S5 · **Status:** [`IMPLEMENTATION_STATUS.md`](../09_Testing_QA_and_Operations/04_implementation_status_tracker.md) §16

- Dedicated container `cinehaus-pos-simulator` (`services/pos_payment_simulator/`, stdlib Python 3.12, non-root, healthcheck) — Dev/Test only, profile `sim`, loopback port `127.0.0.1:9090`.
- JSON API: `/health`, `/api/v1/payments/card/authorize`, `/api/v1/payments/cash/settle`, `/api/v1/simulator/{config,transactions,reset}`; idempotency keys (5 min); presets `auto`, `approved`, `declined`, `timeout`, `insufficient_funds`, `random_realistic`.
- PHP: `PosPaymentClient` + `pos_zahlung_gateway()` routed from `pos_booking.php`; flag `pos_sim` + `POS_SIM_BASE_URL`; falls back to local helpers when offline/OFF (core-first).
- Admin: `admin_pos_config` gains simulator mode, URL, register id, terminal id + health/test-payment/preset actions.
- GUI: registry entry `pos-simulator` (group `tools`), sidebar quick buttons Sim ▶/■.

