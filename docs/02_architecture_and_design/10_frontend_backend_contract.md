# 10 — Frontend ↔ Backend contract (Rev. 45, G8-01)

> **Status:** G8-01 created (15.12.2026). Rules from
> `analyse_implementierung/02_architektur_und_design_plan.md` §3.1/§3.3.
> **Scope:** internal module envelope, layers/rules V1–V3, view↔controller contract,
> state truth, RBAC visibility vs. enforcement, HTTP/JSON envelopes.
> **Fixtures:** `app/contracts/` (see §6).

## 1. Layers (as-is → target)

```
Browser
  │  index.php?seite=… (enum Seite, 49 routes, legacy aliases)
  ▼
Front controller   app/index.php        Routing, layout, guard dispatch
  ▼
Controller (thin)  app/controllers/      Input validation, guards, delegation (no HTML, no SQL)  ← G8-02 (planned)
  │
  ├──► Domain/Service  app/includes/     pure logic, NO HTML/echo, returns array{ok,data,error}
  │        └──► Data  app/db.php         pdo() + prepared statements
  ▼
View  app/views/                          output only via e(), no DB queries                          ← G8-02 (planned)
```

**As-is state (15.12.2026, G8-02 Phase 3):** `app/controllers/` and `app/views/` are
active; all 42 remaining pages were split after the pilot split (6 pages).
`app/pages/*.php` are thin delegators with a `$renderView` guard. `includes/*` contain
some view-adjacent helpers (legacy, unchanged).

### Rules (binding)

- **V1:** every guard (`requireRolle()` / `requireRecht()`) runs **before** any data access.
- **V2:** `includes/*` **never** emits HTML; views receive ready-made data.
- **V3:** no `echo` of raw request data — output always via `e()`.

## 2. Envelopes

| Level | Contract | Rule |
|---|---|---|
| Module/interface (internal) | `array{ok: bool, data: mixed, error: string}` | Clients/helpers never throw; errors in `error` |
| HTTP API v1 (existing) | `{"fehler": string, "code": int}` | keep compatible (clients depend on it) |
| New v1.x endpoints | same v1 envelope | document error shape (`05_api_documentation.md`) |
| Optional v2 (target) | RFC 9457 `application/problem+json` | only with explicit decision (ADR-03); **not implemented** |
| DB boundary | tables/columns + rights | app user `cinehaus_app` DML-only; schema only via root import |
| State truth | price / occupancy / discount / rights | computed server-side; UI only displays |

### JSON endpoints (`api/ai.php`, `chat_*`)

- `POST api/ai.php`: 200 `{"reply": "...", "provider": "...", "model": "..."}`;
  error `{"error": {"message": "...", "code": <http>}}` (400/401/405/503).
- `chat_status` (GET): `{"aktiv": bool, "csrf": "..."}`.
- `chat_send` (POST): 200 `{"antwort": "...", "quellen": [...]}`; error `{"fehler": "..."}`
  (400 CSRF, 405, 422, 429, 502, 503).
- `chat_kontakt` (POST): 200 `{"hinweis": "..."}`; error `{"fehler": "..."}`
  (400 CSRF, 405, 422, 429).
- AI UI calls **only** these JSON endpoints (never a provider directly) — mock provider in G8-06.

## 3. View ↔ controller contract (target, G8-02)

| Role | Folder | May | Must NOT |
|---|---|---|---|
| Front controller | `app/index.php` | routing (`enum Seite`), layout choice, guard dispatch | business logic, SQL |
| Controller (thin) | `app/controllers/<name>.php` | input validation, guards (V1), delegation to `includes/`, `$renderView = true;` on the success path | emit HTML (exception: 400/404 error blocks as in the pilot), SQL output |
| Domain/Service | `app/includes/` | logic, DB access, returns `{ok,data,error}` | HTML/echo (V2), raw request output |
| View | `app/views/<name>.php` (+ partials `views/_*.php`) | output ready-made data, always `e()` (V3); read helpers allowed (see below) | DB queries (`pdo/->query/->prepare/->fetch`), guards, CSRF check, `require`/`include` of `includes/`, request access (`$_GET/$_POST/…`) |
| Delegator | `app/pages/<name>.php` | thin wrapper (route/enum/alias unchanged) + `$renderView` guard | new code as a C+V mix |

- **Layout (Phase 3, binding):** flat — `controllers/<name>.php` + `views/<name>.php`
  (snake_case as existing; the former `{public,admin}` split was not implemented).
- **Guard convention (Phase 3):** the controller sets `$renderView = true;` as the last
  statement on the success path. Early exits (`return;` after 400/404) leave the
  variable unset → the delegator skips the view.
  `logout` and `chat_endpoint` are controller-only (no view; JSON/redirect with `exit`).
- **`strict_types` preservation:** `declare(strict_types=1)` is preserved exactly per file
  (non-strict pages keep their coercive calls; controller and view without declare).
- **View-helper exception (Phase 3):** views may call read helpers — `e()`, `__t()`,
  `icon()`, `seite()`, `csrf_token()`, visibility checks (`hat_rolle()`, `benutzer()`,
  `ist_personal()`), config access (`konfiguration()`, `ki_config()`,
  `gutschein_varianten()` …) and formatters (`poster_pfad()`, `saison_badge()`,
  `snack_groessen_text()`, `secret_maskieren()`). Side-effectful helpers
  (e.g. `kunden_nummer_fuer()`) run in the controller. View partials: `include __DIR__ . '/_*.php'`.
- **Pilot (G8-02):** `home`, `program`, `archive`, `film`, `seats`, `admin_films`;
  **Phase 3:** all remaining 42 files (batches A–G).
- **Route/enum/guards/legacy aliases stay unchanged** (no URL change).

## 4. State truth (server-side)

- **Prices** (seats, snacks, voucher, member discount), **occupancy** (UNIQUE `UQ_Sitz_belegt`),
  **discounts** and **rights** are recomputed exclusively server-side.
- The client sends only IDs/quantities; manipulated price/rights fields in the request are not
  trusted (regression test G8-04).
- Existing evidence: `pages/seats.php` (server total), `includes/voucher.php`, `includes/members.php`,
  `includes/auth.php` (`hat_recht`/`requireRecht`).

## 5. RBAC — visibility vs. enforcement

- **Enforcement:** every request server-side `requireRolle()`/`requireRecht()` → `403` when missing
  (V1; details: `doku/pages_route_guard_matrix.md`).
- **UI visibility:** hiding menus/buttons is convenience only, **not** protection.
- Tests: `dev_and_test/tests/e2e_rbac.sh` (without UI) against `dev_and_test/tests/rbac_matrix.csv`; open gaps (7 admin routes
  without a `seiten_recht_map` entry) see G5-02.

## 6. Fixtures (`app/contracts/`)

| File | Purpose |
|---|---|
| `README.md` | purpose/notes of the contract fixtures |
| `module_envelope.json` | example envelope `{ok,data,error}` (success + error) |
| `api_v1_error.json` | v1 error envelope `{"fehler","code"}` |
| `ai_endpoint.json` | shapes `api/ai.php` (200/error) + `chat_*` |

## 7. Contract tests (planned, G8-03/G8-04)

- Per boundary: check HTTP status + mandatory fields + types + error envelope.
- Backend unit tests without UI; frontend tests against fixtures/mock API.
- No real AI model needed (mock provider, G8-06).

## 8. Open points

- **G8-02** pilot split (6 pages) `[x]`; **Phase 3: full split** of all 42 remaining
  files `[x]` (batches 0, A–G, 15.12.2026 — see
  `analyse_implementierung/finel_prozese_plaung/PROGRESS_STATE.md`).
  Known legacy exception: `includes/docker_status_widget.php` emits HTML (V2) and is
  included by `admin_panel`/`admin_panel_shell` via output buffering.
- **G8-03…G8-06** open (test separation, state regression test, RBAC without UI, AI mock).

## 9. References

- `analyse_implementierung/02_architektur_und_design_plan.md` §3.1/§3.3
- [`05_api_documentation.md`](05_api_documentation.md), [`09_archive_feature.md`](09_archive_feature.md)
- `07_code_style_guide.md`, `AGENT.md`, `app/includes/auth.php`
- Fixtures: `app/contracts/`
