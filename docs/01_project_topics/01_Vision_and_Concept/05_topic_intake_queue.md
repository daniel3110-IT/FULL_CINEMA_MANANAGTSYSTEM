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
    DB[("MariaDB cinodamenDB\nSitzsperre · KassenSession · KassenTransaktion\nKassenZahlung · ExternerLink")]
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

### 5.2 Workstream W2 — Standalone Kassensystem (Rev. 60A)

Full implementation spec: [`_project-templates/02_kassensystem_pos_and_seat_booking.md`](../02_Architecture_and_SystemDesign/slice_blueprints/02_kassensystem_pos_and_seat_booking.md)
(incl. state machine, invariants, 5 register modules, admin config, edge-case matrix).

#### 5.2.1 Checkout sequence

```mermaid
sequenceDiagram
    actor Cashier as Kassierer (box_office)
    participant POS as admin_pos (standalone)
    participant LOCK as seats_lock.php
    participant PAY as pos_payment.php
    participant DB as MariaDB

    Cashier->>POS: Film → Uhrzeit → Saal wählen
    POS->>DB: Auffuehrung + belegte Sitze + Sitzsperre lesen
    POS-->>Cashier: Saalplan (frei / belegt / gesperrt)
    Cashier->>POS: Sitze auswählen
    POS->>LOCK: sitz_sperren(Auffuehrung, Sitze, benutzer_id())
    LOCK->>DB: INSERT IGNORE Sitzsperre (TTL 5 min)
    alt Sitz bereits gesperrt/belegt
        LOCK-->>POS: already_locked
        POS-->>Cashier: Hinweis, Sitz bleibt deaktiviert
    else Sperre erfolgreich
        Cashier->>POS: Zahlungsart Bar oder Karte
        alt Bar
            POS->>PAY: pos_zahlung_bar(summe, gegeben)
            PAY-->>POS: rueckgeld oder Fehler (gegeben < summe)
        else Karte
            POS->>PAY: pos_zahlung_karte(summe, modus)
            PAY->>PAY: pos_terminal_state.json (Dev/Test only)
            PAY-->>POS: ok | reject | timeout
        end
        POS->>DB: BEGIN → Reservierung + KassenTransaktion + KassenZahlung → COMMIT
        POS->>LOCK: sitz_entsperren(Auffuehrung, Sitze)
        POS-->>Cashier: Bon (admin_pos_bon) + Rückgeld
    end
```

#### 5.2.2 Routes & RBAC

| Route | Enum case | Guard | Shell |
|---|---|---|---|
| `admin_pos` | `AdminPos` (exists) | `pos.use` (NEW; replaces `dashboard.view`) | standalone (`$navigation=false`, not in `$adminShellRoutes`) |
| `admin_pos_bon` | `AdminPosBon` (NEW) | `pos.use` | standalone print view |
| `admin_pos_config` | `AdminPosConfig` (NEW) | `pos.manage` | Admin-Interface shell (nav: System & Einstellungen) |

RBAC: permission `pos.use` seeded to `PersonalRolle` ID 3 (`box_office` = the **Kasse** role);
`mgmt` passes via the R-1 short-circuit in `route_guard()`; `kunde`/anonymous → 403.

#### 5.2.3 Schema changes (append to `app/sql/cinehausdb.sql`, idempotent)

```sql
CREATE TABLE IF NOT EXISTS `KassenSession` (
  `ID_KassenSession` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`      bigint(20) UNSIGNED NOT NULL,
  `EroeffnetAm`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `GeschlossenAm`    datetime NULL,
  `Startbestand`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `Status`           enum('offen','geschlossen') NOT NULL DEFAULT 'offen',
  `Notiz`            varchar(255) NULL,
  PRIMARY KEY (`ID_KassenSession`),
  KEY `IDX_KassenSession_Status` (`Status`),
  KEY `IDX_KassenSession_Benutzer` (`ID_Benutzer`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `KassenTransaktion` (
  `ID_KassenTransaktion` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_KassenSession`     bigint(20) UNSIGNED NOT NULL,
  `ID_Reservierung`      bigint(20) UNSIGNED NULL,
  `ID_Benutzer`          bigint(20) UNSIGNED NOT NULL,
  `Typ`                  enum('ticket','snack','combo','storno') NOT NULL DEFAULT 'ticket',
  `BetragBrutto`         DECIMAL(10,2) NOT NULL,
  `Waehrung`             char(3) NOT NULL DEFAULT 'EUR',
  `ErstelltAm`           datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_KassenTransaktion`),
  KEY `IDX_KassenTransaktion_Session` (`ID_KassenSession`),
  KEY `IDX_KassenTransaktion_Reservierung` (`ID_Reservierung`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `KassenZahlung` (
  `ID_KassenZahlung`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_KassenTransaktion` bigint(20) UNSIGNED NOT NULL,
  `Zahlungsart`          enum('bar','karte') NOT NULL,
  `Betrag`               DECIMAL(10,2) NOT NULL,
  `Gegeben`              DECIMAL(10,2) NULL,
  `Rueckgeld`            DECIMAL(10,2) NULL,
  `TerminalRef`          varchar(64) NULL,
  `Status`               enum('simuliert','bestaetigt','fehlgeschlagen') NOT NULL DEFAULT 'simuliert',
  `Zeit`                 datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_KassenZahlung`),
  KEY `IDX_KassenZahlung_Transaktion` (`ID_KassenTransaktion`),
  KEY `IDX_KassenZahlung_Zeit` (`Zeit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `RolleRecht` (`ID_Rolle`, `Recht`) VALUES (3, 'pos.use');
```

> **ACT guard rails:** verify the exact columns of `RolleRecht` (`ID_Rolle`, `Recht`) and the
> `Reservierung` insert shape in `app/controllers/seats.php` by grep **before** writing; the
> `Sitzsperre` table is **not** modified (reused unchanged via `includes/seats_lock.php`).

#### 5.2.4 Visual design (muted palette)

`app/assets/css/pos.css` (linked only on `admin_pos`), tokens added to `tokens.css`:
`--ch-pos-bg #12151b`, `--ch-pos-surface #181c26`, `--ch-pos-surface-2 #1f2531`,
`--ch-pos-line rgba(148,163,204,0.12)`, `--ch-pos-text #cfd6e4`, `--ch-pos-muted #8a93a6`,
`--ch-pos-accent #8f2f33`, `--ch-pos-accent-soft #b04a4f` — derived from the main site palette
but desaturated (eye-friendly for cashier shifts). Top-right: `← Zurück zum Management-Interface`.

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

