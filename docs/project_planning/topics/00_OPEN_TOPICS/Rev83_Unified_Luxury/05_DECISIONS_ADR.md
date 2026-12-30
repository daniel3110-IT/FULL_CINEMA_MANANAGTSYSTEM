# Rev. 83 — Architecture Decision Records (wave ADRs)

> Format: `adr/000-template.md` (Context · Decision · Consequences · Status). All ADRs are
> stakeholder decisions taken during PLAN (2026-12-24); they override conflicting baseline docs
> where explicitly stated (precedence: AGENTS.md → project AGENT.md → ADRs of this wave).

## ADR-Rev83-01 — 5-container split strategy (Option B)

**Context:** The monolith serves public site, admin/management, POS and Cinema Control from one
`cinehaus-web` container; the task requires 5 isolated containers communicating via internal
REST/GraphQL only. Physical code split (Option A) conflicts with the "no new top-level folder"
rule and duplicates logic; logical separation only (Option C) fails isolation.

**Decision (human choice, §2c):** **Option B** — one shared PHP codebase, 5 container app-modes
(`core-api` + MariaDB, `public-web`, `admin-suite`, `pos-kiosk`, `cinema-control`) with
per-container route allowlists (`CINEHAUS_APP_MODE`), separate session cookies and internal
REST-only communication. Details: `03_TARGET_ARCHITECTURE.md`.

**Consequences:** DB encapsulation requires a strangler-pattern data gateway (S11–S16); during
migration the app containers temporarily keep internal DB access (documented deviation) until
the final lockdown slice (S16). UI waves (S2–S7) are independent and land first.

**Status:** Accepted (human, PLAN).

## ADR-Rev83-02 — `cinewebadmin` exclusive to the Website-Admin section *(revised by Rev. 92)*

**Context:** Task clarification: the website keeps its separate customer login; the website's
admin area must be reachable ONLY through a dedicated `cinewebadmin` account — LDAP/SSO admins
and employees must NOT access the website admin.

**Decision (implemented S8):** Dedicated local account `cinewebadmin` (`AuthQuelle='lokal'`,
argon2id, `Rolle='mgmt'`). The Website-Admin route group is defined in code
(`auth.php: webadmin_seiten()` — former Admin-Interface scope) and is admitted **only** when
`ist_webadmin()` is true: local `AuthQuelle` + login identifier == `KINO_WEBADMIN_LOGIN`
(default `cinewebadmin`). The `mgmt` short-circuit does **not** apply to this group in
`route_guard()`; LDAP/SSO identities always fail `ist_webadmin()`. The `?webadmin=1` login
entry never triggers the SSO auto-redirect. Provisioning/rotation:
`dev_and_test/tes_seed/ensure_webadmin.php`.

**Consequences:** No schema change needed (identity-based guard instead of role/permission
seeds — simplification vs. the PLAN draft). Credentials: real password only in `.env`
(`KINO_WEBADMIN_LOGIN/PASSWORD`); the fictional DEV/TEST pair is documented in
`test_credentials.md` §0.4 and `dev_and_test/credentials/`.

**Rev. 92 revision (2026-12-25) — supersedes the exclusivity above:** the Admin-Interface
route group (`webadmin_seiten()`) now follows RBAC — `ist_webadmin()` **or** the global `mgmt`
role **or** the mapped permission (`seiten_recht_map()`) are admitted; LDAP/SSO staff are no
longer denied there. The dedicated `cinewebadmin` account is no longer required (optional
local break-glass). See
`docs/project/requirements/requirement_mgmt_center_redesign/analysis.md` §3.2 and
`app/includes/auth.php` (`route_guard()`).

**Status:** Superseded by Rev. 92 (2026-12-25) — originally Accepted (human clarification).

## ADR-Rev83-03 — Website Admin/Management section migrates into the internal suite

**Context:** Task clarification: the website's Admin/Management section will be migrated into the
main internal Admin/Management system.

**Decision:** All `admin_*`/`management` routes leave the public container's allowlist (404 there)
and are served by the `admin-suite` container in two permission-scoped areas:
(a) "Website Administration" — Rev. 92: RBAC (`mgmt` or the mapped permission; `cinewebadmin` optional, no longer required);
(b) "Internal Management" — LDAP-SSO staff/admin RBAC as today.
Transitional dual-serving is documented and ends at S16.

**Consequences:** Nav regroup (S5), login views (S8), container allowlists (S10), regression
matrix updates (S8/S10/S16).

**Status:** Accepted (human clarification).

## ADR-Rev83-04 — Governance overrides (client decisions)

| # | Override | Baseline conflict | Basis |
|---|---|---|---|
| a | POS renders in **dark** luxury theme | Rev. 69 Slice 2 (light POS) | Human task: touch-optimised dark POS |
| b | **Shift Scheduling re-added** (guarded schema block + admin page + permission) | Rev. 57 removed `Schicht`/`admin_shifts` | Human task lists Shift Scheduling |
| c | **Bilingual admin** (DE primary + EN via `__t`) | AGENT.md §9.3 "admin stays German" | Human task: bilingual across all UIs |

**Consequences:** LANGUAGE_AND_RBAC_GOVERNANCE.md + AGENT.md §9 wording updated in S23; all new
admin UI is bilingual from the start.

**Status:** Accepted (human task revision, 2026-12-24).

## ADR-Rev83-05 — MariaDB standardization & engine decision

**Context:** Task: audit MariaDB vs PostgreSQL; standardize on MariaDB unless a blocker exists.

**Decision:** **MariaDB 11.4 stays** the primary engine (schema, queries, Dolibarr compatibility
preserved). PostgreSQL remains only in vendor-mandated sidecars (Nextcloud PG16, Authentik PG16).
No connection pooler (per-request PDO is adequate; core-api becomes the sole DB client).

**Status:** Accepted (task directive + audit confirms no blocker).

## ADR-Rev83-06 — Defaults for open items (D2–D4)

| ID | Default | Revisit trigger |
|---|---|---|
| D2 | Open-Air weather simulator-first (no external API) | Separate human approval for live Open-Meteo |
| D3 | System editorial serif stack (no bundled font file) | Optional OFL-font follow-up with approval |
| D4 | Python remote control: Docker-context over SSH, **Dev host only**, flag OFF by default | Explicit operator enable |

**Status:** Accepted as conservative defaults (PLAN); flagged for confirmation.
