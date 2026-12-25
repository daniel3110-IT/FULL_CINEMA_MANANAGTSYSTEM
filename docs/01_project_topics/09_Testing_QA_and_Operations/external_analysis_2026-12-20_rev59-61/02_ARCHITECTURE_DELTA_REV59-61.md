# Architecture Delta — Rev. 59–61

## 1. New routes (`app/index.php` enum `Seite` + `seiten_recht_map()`)

| Route | Enum case | Permission | Shell |
|---|---|---|---|
| `admin_pos` (rewritten) | `AdminPos` | `pos.use` | standalone (no site header/footer; `$navigation=false`, not in `$adminShellRoutes`) |
| `admin_pos_bon` | `AdminPosBon` | `pos.use` | standalone print view |
| `admin_pos_config` | `AdminPosConfig` | `pos.manage` | Admin-Interface panel shell |
| `admin_external_links` | `AdminExternalLinks` | `links.manage` | Admin-Interface panel shell |
| `admin_saas_links` | `AdminSaasLinks` | `links.use` | Management-Interface panel shell |

`titel_für_panel()` map extended for all five; `$adminShellRoutes` got `admin_pos_config`, `admin_external_links`, `admin_saas_links`.

## 2. New DB objects (`app/sql/cinehausdb.sql`, idempotent)

| Table | Columns (core) | Indexes |
|---|---|---|
| `KassenSession` | ID_Benutzer, EroeffnetAm, GeschlossenAm, Startbestand DECIMAL(10,2), Status enum(offen,geschlossen), Notiz | IDX status, IDX benutzer |
| `KassenTransaktion` | ID_KassenSession, ID_Reservierung NULL, ID_Benutzer, Typ enum(ticket,snack,combo,storno), BetragBrutto DECIMAL(10,2), Waehrung, ErstelltAm | IDX session, IDX reservierung |
| `KassenZahlung` | ID_KassenTransaktion, Zahlungsart enum(bar,karte), Betrag, Gegeben, Rueckgeld, TerminalRef, Status enum(simuliert,bestaetigt,fehlgeschlagen), Zeit | IDX transaktion, IDX zeit |
| `ExternerLink` | Name, Beschreibung, UrlVorlage, Icon, LdapGruppe NULL, Sortierung, Aktiv, ErstelltAm (+ 2 seeds) | IDX aktiv+sortierung |

Guarded permission seeds (`INSERT … WHERE NOT EXISTS`): `pos.use` → PersonalRolle 3 (`box_office`); `links.use` → all PersonalRolle rows. `pos.manage` / `links.manage` reachable via the `mgmt` short-circuit in `route_guard()`.

**Unchanged by design:** `Sitzsperre` (reused verbatim through `includes/seats_lock.php`).

## 3. New files (Rev. 59–61)

**POS / Kassensystem (S2):** `app/includes/pos_payment.php`, `pos_session.php`, `pos_booking.php`, `app/assets/css/pos.css`, MVC trios `pages|controllers|views/admin_pos_bon.php`, `admin_pos_config.php`.

**External links (S3):** `app/includes/external_links.php`, MVC trios `admin_external_links`, `admin_saas_links`.

**POS simulator container (S5):** `services/pos_payment_simulator/{server.py,Dockerfile,requirements.txt}`, `app/includes/pos_payment_client.php`, `dev_and_test/tests/test_pos_payment_simulator.py`, `dev_and_test/tests/verify_rev59_61.sh`.

**Credentials (S4):** `dev_and_test/credentials/{00_README.md,01_ldap_accounts.md,02_app_accounts.md,03_rbac_matrix.md,04_seed_data.md,05_pos_simulation.md,credentials.json,env_test.example}`.

**Tests/docs:** `dev_and_test/simulations/pos_terminal_state.json` (earlier rev), blueprint `_project-templates/02b_pos_payment_simulator_container.md`, this package.

## 4. Modified files (high-level)

| Area | Files |
|---|---|
| Router/RBAC | `app/index.php`, `app/includes/auth.php` |
| Panel shell/navi | `includes/admin_panel_shell.php`, `includes/management_nav.php`, `includes/admin_nav.php` |
| Management view/controller | `controllers/management.php`, `views/management.php` |
| Statistics | `controllers/admin_statistics.php`, `views/admin_statistics.php` |
| Receipts | `controllers/admin_receipts.php`, `views/admin_receipts.php`, `receipt_preview.php` (link only) |
| Employees / AI pages | `views/admin_employees.php`, `views/admin_ai.php` |
| Booking/speed | `controllers/seats.php` (stats invalidation), `includes/footer.php` (defer), `app/.htaccess` (new) |
| Layout/shell | `includes/header.php`, `includes/footer.php` (POS standalone branch), `assets/css/cinehaus.css`, `assets/css/tokens.css` |
| POS payment integration | `includes/pos_booking.php` (gateway call), `controllers/admin_pos_config.php`, `views/admin_pos_config.php` |
| GUI/registry | `dev_and_test/tools_dev/cinehaus_control_gui.py`, `stack_registry.json`, `stack_model.py` (`Service.group`) |
| Env/creds | `.env.example`, `dev_and_test/docker_containers/.env.example`, `integrations.example.json`, `test_credentials.md` (pointer), `docs/README.md` |
| Docs/guides | `dev_and_test/README.md`, `simulations/README.md`, `GUIDE_Test_Environment.md`, `LDAP_AUTH.md`, `GUIDE_Production.md`, `PROJEKT_ROADMAP.md`, root `README.md` |
| Hub | `docs/01_project_topics/{README.md,_New_Topics.md,Open_New_Topics.md,IMPLEMENTATION_STATUS.md,_project-templates/*}` |

## 5. Component shape (runtime)

```mermaid
flowchart LR
    POS["admin_pos (standalone Kassensystem)"] --> LOCK["seats_lock.php (Sitzsperre 5 min)"]
    POS --> BOOK["pos_booking.php (atomic checkout)"]
    BOOK --> GW["pos_payment_client.php pos_zahlung_gateway()"]
    GW -->|"pos_sim ON + POS_SIM_BASE_URL"| SIM["cinehaus-pos-simulator :9090"]
    GW -->|"OFF / offline"| FILE["pos_payment.php (file simulator)"]
    SIM --> DB2["(in-memory transactions)"]
    BOOK --> DB[("cinemagsys: Reservierung · Res_beinh_Platz · Kassen*")]
    ADMIN["admin_pos_config"] --> GW
    LINKH["external_links.php"] --> DB
```
