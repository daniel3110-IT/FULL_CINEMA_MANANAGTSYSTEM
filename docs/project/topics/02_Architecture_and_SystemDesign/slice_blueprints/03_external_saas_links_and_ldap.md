# Slice 03 — External SaaS Links & LDAP Group Gating (Rev. 60B)

> **Workstream W3** · PLAN: `qwen/qwen3.6-plus` → ACT: `deepseek/deepseek-v4.1-flash-1214`
> Spec: [`../../01_Vision_and_Concept/05_topic_intake_queue.md`](../../01_Vision_and_Concept/05_topic_intake_queue.md) §5.3 · Tasks: [`../../01_Vision_and_Concept/06_active_tasks_and_checklist.md`](../../01_Vision_and_Concept/06_active_tasks_and_checklist.md) **T3.1–T3.6**
> Active roles: System Architect (boundaries), Backend Developer (env resolution, LDAP check),
> Security Auditor (least privilege, no URL leaks), Technical Writer (env docs).

## 1. Scope & non-goals

**In scope**
- New table `ExternerLink` (central link registry: Nextcloud, external booking systems, etc.).
- **Admin-Interface:** CRUD page `admin_external_links` (create/edit/delete/sort/toggle).
- **Management-Interface:** new subpage `admin_saas_links` rendering the configured links as a card
  grid, filtered per viewer.
- Environment-agnostic URLs: templates with `${VAR}` placeholders resolved at render time from
  environment variables — **no hardcoded `localhost` / container addresses** in the database.
- LDAP-group gating: a link is visible only when the viewer's LDAP groups match the link's
  `LdapGruppe` (`NULL`/empty = visible to all staff). Direct URL access is guarded server-side.

**Out of scope:** SSO/deep-link token exchange, embedding remote pages (iframes of third-party
apps), editing existing `admin_nextcloud` integration — that page stays untouched.

## 2. Current-state inventory (verified)

| Area | File | Verified state |
|---|---|---|
| Admin nav | `app/includes/admin_nav.php` | System & Einstellungen group: `admin_system`, `admin_ai`, `admin_knowledge`, `admin_api`, `admin_nextcloud`, `admin_api_view`, `admin_webhooks` — no generic external-links page |
| Management nav | `app/includes/management_nav.php` | Groups Start / Auswertung / Programmierung / Vertrieb & Kasse / Inhalte & Community — no external-systems subpage |
| Route guard | `app/includes/auth.php` | `seiten_recht_map()` maps every admin route; unmapped `admin_*` routes are denied (fail-closed) |
| RBAC data | `app/includes/auth.php` | `rechte_laden()` joins `MitarbeiterRolle → RolleRecht`; `benutzer_rollen()` reads `PersonalRolle.Schluessel` |
| LDAP groups | `test_credentials.md` §7.3 | `admins` + 8 roles (`theater_management`, `program_planning`, `box_office`, `admission`, `concessions_bar`, `projectionists`, `marketing_events`, `accounting`); login resolves users via `LdapClient` (Rev. 43) |
| Ports/URLs today | `test_credentials.md` §7.4 | app 8081, Nextcloud 8080, phpMyAdmin 8082, phpLDAPadmin 8085, simulators 8181–8183, mail sim 8184, prod 8090 — documented only, not stored in DB |
| Integration flags | `app/includes/integrations.php` | `integration_enabled()` JSON → ENV → default OFF |
| Env template | `.env.example` (repo root) | local secrets template; `.env` is gitignored |

## 3. Target design

### 3.1 Data model — `ExternerLink` (T3.1)

Full DDL in [`../../01_Vision_and_Concept/05_topic_intake_queue.md`](../../01_Vision_and_Concept/05_topic_intake_queue.md) §5.3. Key columns: `ID_ExternerLink`,
`Name`, `Beschreibung`, `UrlVorlage` (`${NEXTCLOUD_URL}` or literal `https://…`), `Icon`
(icon name understood by `icon()`), `LdapGruppe` (nullable; group name), `Sortierung`, `Aktiv`,
`ErstelltAm`. Seeds via `INSERT IGNORE` (default Nextcloud row + one placeholder booking-system row
with `Aktiv = 0`).

### 3.2 Helpers — `app/includes/external_links.php` (T3.2)

```php
const EXTERNER_LINK_LDAP_GRUPPE_NONE = '';

/**
 * Resolve ${VAR} placeholders from getenv()/$_ENV.
 * Returns null when a referenced variable is missing/empty (caller renders the link disabled).
 */
function externer_link_url(string $vorlage): ?string;

/** Visible for the current viewer? NULL/'' group = all staff. */
function externer_link_sichtbar(array $link, array $meineGruppen): bool;

/** Groups of the current user: LDAP groups when the LDAP integration is ON (reuse the existing
 *  LdapClient group lookup — grep `LdapClient`), otherwise RBAC keys via benutzer_rollen();
 *  `mgmt` always sees everything. @return list<string> */
function meine_ldap_gruppen(): array;

/** All active links (sorted), enriched + filtered for the current viewer. @return list<array> */
function externe_links_fuer_mich(): array;
```

Rules:
- Never emit an unresolved `${…}` string to HTML — show the card disabled with the hint
  "Umgebungsvariable fehlt: NAME" (only for admins/managers; staff sees a neutral note).
- All URLs pass through `e()` on output; `target="_blank" rel="noopener noreferrer"`.
- No network calls from PHP (link cards only — no health probes).

### 3.3 Admin-Interface CRUD — `admin_external_links` (T3.3)

- MVC trio `pages/` + `controllers/` + `views/admin_external_links.php`; enum case
  `AdminExternalLinks = 'admin_external_links'` in `app/index.php` (+ title),
  route in `$adminShellRoutes`, `seiten_recht_map()` entry `'admin_external_links' => 'links.manage'`,
  nav entry in `admin_nav.php` (group **System & Einstellungen**), title-map entry in
  `admin_panel_shell.php`.
- Form fields: Name*, Beschreibung, UrlVorlage* (hint: `${NEXTCLOUD_URL}` syntax), Icon (select of
  existing `icon()` names), LdapGruppe (select: "Alle Mitarbeitenden" + known group names from a
  constant list / distinct `PersonalRolle.Schluessel`), Sortierung, Aktiv.
- POST with CSRF; `audit('externer_link_gespeichert', …)` / `audit('externer_link_geloescht', …)`;
  validation: URL template must be `https?://…` or contain at least one `${…}` placeholder.
- Seed permission `links.manage` for mgmt-only use (short-circuit covers mgmt; seed guarded anyway).

### 3.4 Management page — `admin_saas_links` (T3.4)

- MVC trio; enum `AdminSaasLinks = 'admin_saas_links'`; in `$adminShellRoutes`;
  `seiten_recht_map()` entry `'admin_saas_links' => 'links.use'`; nav entry in
  `management_nav.php` (new group **Externe Systeme** or existing group — pick Start if only one
  entry); title-map entry.
- Renders only links returned by `externe_links_fuer_mich()`; card grid `.ch-grid` with icon,
  name, description, "Öffnen ↗" button.
- Empty state: "Keine externen Systeme für Ihre Rolle hinterlegt." (link to admin CRUD for mgmt).
- Permission seed: `links.use` for all staff roles (`INSERT IGNORE` rows for role IDs 1–8, guarded).

### 3.5 Environment variables (T3.5)

Extend `.env.example` (documented, no secrets):
`NEXTCLOUD_URL=http://localhost:8080`, `EXT_BOOKING_URL=` (empty = link disabled).
Production sets its own values — the same DB row works in every environment.
Document the placeholder syntax in the Admin page help text and in
`docs/guides/03_guides/GUIDE_Test_Environment.md`.

### 3.6 LDAP gating matrix (T3.6)

| Viewer | `LdapGruppe` = NULL | `LdapGruppe` = `admins` | `LdapGruppe` = `box_office` |
|---|---|---|---|
| `admin@cinehaus.local` (mgmt) | visible | visible | visible |
| `dkrause` (admins, theater_management, program_planning) | visible | visible | hidden |
| `lbergmann` (box_office) | visible | hidden | visible |
| `kunde` (customer) | 403 (route guard) | 403 | 403 |
| anonymous | 403 | 403 | 403 |

## 4. File change map

| Task | Files |
|---|---|
| T3.1 | `app/sql/cinehausdb.sql` (table `ExternerLink` + seeds) |
| T3.2 | new `app/includes/external_links.php` |
| T3.3 | new `pages/`/`controllers/`/`views/admin_external_links.php`, `index.php`, `auth.php`, `admin_nav.php`, `admin_panel_shell.php` (title map) |
| T3.4 | new `pages/`/`controllers/`/`views/admin_saas_links.php`, `index.php`, `auth.php`, `management_nav.php`, `admin_panel_shell.php` (title map) |
| T3.5 | `.env.example`, `docs/guides/03_guides/GUIDE_Test_Environment.md` |
| T3.6 | `includes/external_links.php` (gating), `test_credentials.md` → `dev_and_test/credentials/03_rbac_matrix.md` (slice 04) |

## 5. Acceptance criteria (slice exit)

- [ ] `admin_external_links` (mgmt) lists, creates, edits, deletes and sorts links; CSRF + audit entries written.
- [ ] `admin_saas_links` renders visible cards for staff; hidden per `LdapGruppe` matrix; `kunde`/anon → 403.
- [ ] `${NEXTCLOUD_URL}` resolves from the environment; missing variable → disabled card, never an unresolved placeholder in HTML.
- [ ] The same DB row renders differently per environment via env values only (no `localhost` hardcoded in SQL).
- [ ] `python3 dev_and_test/tools_dev/code_audit.py` exit 0; `php_lint_fallback.py kino` 0 findings.

## 6. Verification commands

```bash
python3 dev_and_test/tools_dev/code_audit.py
python3 dev_and_test/tools_dev/php_lint_fallback.py kino
grep -rn "localhost" app/sql/cinehausdb.sql || echo "no hardcoded hosts in schema"
sudo mariadb -u root < app/sql/cinehausdb.sql
sudo mariadb -u root cinemagsys -e "SELECT Name, UrlVorlage, LdapGruppe, Aktiv FROM ExternerLink;"
bash dev_and_test/tests/quality_gate.sh
```

## 7. Risks & notes

- **No secrets in `ExternerLink`** — URLs only; no tokens in the DB.
- **LDAP off (core-only S0):** fall back to `benutzer_rollen()` keys so the page still works.
- **Open redirect safety:** the target URL is rendered as a link, never used in a PHP `Location` header.
