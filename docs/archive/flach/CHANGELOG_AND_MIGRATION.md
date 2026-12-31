# Changelog & Migration (English Standardization + MTZ Sulzbach Redesign)

Status date: December 2026 · Audience: all developers · Language: English (binding).

## 1. Audit Summary (Phase 1)

### 1.1 Findings

| # | Area | Finding | Severity | Action |
|---|------|---------|----------|--------|
| A1 | Naming | `.env.example` comments still German | Low | Rewritten to English (this delivery) |
| A2 | API | Router uses German query key `endpunkt` and German resource names (`filme`, `vorstellungen`, `zahlungen`, `rechnungen`, `mitglieder`) | Medium | v2 API uses English REST paths; v1 aliases kept (table below) |
| A3 | API | Error format `{fehler, code}` (German key) | Medium | v2 uses `{error: {message, code}}` |
| A4 | API | `?token=` accepted as query parameter (leaks into access logs) | **High** | v2: header only; v1 kept for compatibility but documented |
| A5 | DB | German table/column identifiers (`Film`, `Vorstellungen`, `Konfiguration`) | Accepted debt | Deliberately preserved (Rev. 30 decision); v2 mapping table below, migration only with ORM layer |
| A6 | CSS | Legacy classes `.sitzplan` etc. | Low | Kept; new components must use BEM (`seat-map__row`), see §2 |
| A7 | Docs | Mixed German folder names `docs/project/requirements/` etc. | Low | Optional rename table §3; bodies already English |
| A8 | Testing | No automated unit tests; e2e via shell scripts (`dev_and_test/tests/e2e_rev*.sh`) | Medium | See `docs/TESTING_AND_QA.md` (PHPUnit + compose-based e2e) |
| A9 | Security | See `docs/SECURITY_AUDIT.md` (OWASP checklist, secrets handling) | – | – |
| A10 | Env | Risk of developers exporting secrets into `/etc/environment` | **High** | Forbidden; per-vhost `SetEnv` / project-local `.env` / compose `env_file` only |

### 1.2 Binding naming standard

- **PHP:** PSR-12, `declare(strict_types=1);`, class names `UpperCamelCase` (new code English), files match class name.
- **New files/dirs:** English, `snake_case` for PHP includes, `kebab-case` for docs and asset folders.
- **CSS:** BEM (`block__element--modifier`) for new components; utility classes only for spacing.
- **API (v2):** REST, plural English nouns, `/v1/...` path style, JSON `{error:{message,code}}`, header auth `X-API-Token`.
- **DB:** existing German identifiers frozen (v1); v2 logical mapping in §4 for a future schema migration.
- **Docs:** English bodies; file names `UPPER_SNAKE.md` in `docs/`.

## 2. Migration table (old → new)

### 2.1 Files & folders

| Old | New | State |
|-----|-----|-------|
| `.env.example` (German comments) | `.env.example` (English comments) | **Done (this delivery)** |
| `app/sql/00_setup_db_and_users.sql` | kept as generated SQL-only setup (Rev. 31, `app/tools/generate_sql_seeds.py`); `cinehausdb.sql` does not create the DB user | active |
| `Neu_Kunde_Anfforderung.txt` | `docs/requirements/client_orders/` | move on next touch |
| `docs/00_future_project/` | `docs/backlog/` | optional |
| `docs/project/requirements/` | `docs/requirements/` | optional |
| `docs/archive/architecture_v2/` | `docs/architecture/` | optional |
| `docs/guides/03_guides/` | `docs/guides/` | optional |
| `docs/reference/status_history/` | `docs/status/` | optional |
| `dev_and_test/docker_containers/` (new) | – | added (this delivery) |
| `docker/local-apache/` (new) | – | added (this delivery) |

### 2.2 API v1 → v2 endpoint mapping

| v1 (German, query-style) | v2 (English, REST) |
|--------------------------|--------------------|
| `?endpunkt=filme` | `GET /v1/movies` |
| `?endpunkt=film&id=` | `GET /v1/movies/{id}` |
| `?endpunkt=vorstellungen` | `GET /v1/showtimes` |
| `?endpunkt=saalplaene` | `GET /v1/halls` |
| `?endpunkt=benutzer` | `GET /v1/users` (mgmt token) |
| `?endpunkt=zahlungen` | `GET /v1/payments` |
| `?endpunkt=rechnungen` | `GET /v1/invoices` |
| `?endpunkt=mitglieder` | `GET /v1/members` |
| – (new) | `POST /v1/bookings`, `GET /v1/bookings/{id}/seats` |
| – (new) | `POST /v1/auth/login`, `POST /v1/auth/refresh` |
| – (new) | `POST /v1/ai/chat`, `GET /v1/ai/health` |

v1 remains available unchanged; v2 lives under `app/api/v2/` with an OpenAPI spec (`docs/openapi/cinehaus-api-v2.yaml`).

## 2.1 Phase 4 delivery (Rev. 32)

| Component | Path | Purpose |
|-----------|------|---------|
| Tkinter control center | `dev_and_test/tools_dev/cinehaus_control_gui.py` | Container up/start/stop/restart/remove, live log streaming, connection tests (stdlib only) |
| Docker proxy | `dev_and_test/tools_dev/docker_proxy.py` | Read-only HTTP status bridge on 127.0.0.1:9736, token auth (dev_and_test/tools_dev/.docker_proxy_token, gitignored); web app never sees the Docker socket |
| PHP client | `app/includes/docker_client.php` | `DockerProxyClient` (status/containers/logs/connections; **read-only since Rev. 41**) |
| Admin page | `app/pages/admin_docker.php` | mgmt-only container management (Rev. 32); **deleted in Rev. 41**, replaced by the read-only `admin_containers` page |

## 2.2 Rev. 32.1 – Code-analyzer optimization pass

New analyzer `dev_and_test/tools_dev/code_audit.py` (stdlib-only) enforces the Rev. 32 rules
(static scan: strict-types, tabs, long lines >120, mysql_*/eval/SQL
interpolation, shell=True, secret patterns, `:latest` image tags, TODO
markers; legacy files get security rules only). Findings fixed in this pass:

| File | Fix |
|------|-----|
| `app/api/ai.php` | system-prompt strings wrapped (<120 chars) |
| `app/includes/image_bridge.php` | signatures split; SVG placeholder built via line array; **added PNG/JPEG magic-byte integrity guard** + `failResult()` helper |
| `app/tools/generate_ai_images.php` | job prompts wrapped |
| `app/pages/admin_docker.php` | long attributes/onclick split across lines (file removed in Rev. 41) |
| `app/includes/llm_bridge.php` | **health() 30 s cache** (perf: no 5+ URL probes per request) |
| `dev_and_test/tools_dev/docker_proxy.py` | **per-peer rate limit (60 req/min, 429)** – defense in depth |
| `dev_and_test/tools_dev/code_audit.py` | self-scan exclusion for documented patterns; legacy tier |

Analyzer result after fixes: `code_audit: clean – no findings` (exit 0).

## 3. Location migration: flagship MTZ Sulzbach

The venue identity changes to **CINEHAUS Main-Taunus-Zentrum, Main-Taunus-Zentrum 1,
65843 Sulzbach (Taunus) – Frankfurt am Main West**. Affected content: footer
address/parking notice, `location_map` illustration captions, booking-confirmation
PDF parking hint, FAQ knowledge base, membership/deals copy, imprint. See
`docs/RESEARCH_CINEMA_BENCHMARK_MTZ.md` and `docs/REQUIREMENTS.md` (US-LOC-*).

## 4. DB logical mapping (v2 reference only – no schema change yet)

| v1 (current, German) | v2 logical name |
|----------------------|-----------------|
| `Film` | `movie` |
| `Vorstellungen` | `showing` |
| `Saal` | `hall` |
| `Buchung` / `BuchungSitz` | `booking` / `booking_seat` |
| `Benutzer` | `app_user` |
| `Mitarbeiter` | `staff` |
| `Konfiguration` | `config` |
| `Zahlung` / `Rechnung` | `payment` / `invoice` |
| `MitgliedAbo` | `membership_subscription` |
| `ApiZugriff` | `api_access_log` |