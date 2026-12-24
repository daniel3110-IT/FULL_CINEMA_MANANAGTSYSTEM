# Redesign_UI_UX — KI_CINEHAUS UI/UX Redesign Workspace (Rev. 58)

> Status: 🟢 ACTIVE (Rev. 58 pass) · Date: 20.12.2026
> Parent: [`../README.md`](../README_hub_rev61_snapshot.md) · Archive of Part 1: [`../archive/UI_UX_changes_PART1/README.md`](../UI_UX_changes_PART1/README.md)
> Baseline: Rev. 57 codebase (FULL_CINEMA_MANANAGTSYSTEM)

## 1. Scope of the Rev. 58 pass

Role-routed audit & implementation under `00_AI_PROJECT_TEMPLATES` v1.8.0
(`roles/_routing_matrix.md`, `AGENTS.md`, `workflows/05-vertical-slice-protocol.md`).
Five roles active: System Architect & Domain Analyst · Lead/Senior UI/UX Designer ·
Full-Stack & Performance Engineer · Documentation & QA Verification Specialist ·
FinOps & Anti-Drift Controller. PLAN = `qwen/qwen3.6-plus`, ACT = `deepseek/deepseek-v4.1-flash-1214`.

| # | Work item | Result |
|---|---|---|
| 1 | Full-width layout (Management + Admin) | Verified — Rev. 57 rule covers every `admin_*` route + `management`; panel forms uncapped |
| 2 | Container-Status deprecation | Done — no nav entries anymore; route kept as deprecated stub with warning |
| 3 | Management → Admin module migration (system/HR/integration) | Done — `admin_employees`, `admin_system`, `admin_ai`, `admin_knowledge`, `admin_api`, `admin_nextcloud`, `admin_api_view`, `admin_webhooks` now in `admin_nav.php` |
| 4 | API-Ansicht redesign | Done — full-height `.ch-api-frame`, expandable endpoint viewer (parsed read-only from `api/docs/index.php`) |
| 5 | Reservierungen complete list + search/filter bar | Done — flat table default (50/page), GET filters (q, status, von, bis); classic views collapsible |
| 6 | Merged Kinoplan + Vorführungs-Zeitplan | Done — `admin_schedule` hosts both panels (`#kinoplan`, `#zeitplan`); `admin_timeline` redirects |
| 7 | Multi-hall state model + filters + edit mode | Done — `saal[]` / `film` filters, `modus=bearbeiten` inline edit (Uhrzeit/Saal/Special), conflict check, multi-hall badges |
| 8 | Caching | Done — `includes/query_cache.php` (tag `schedule`, TTL 60 s, invalidation on write); no-store headers for panel HTML; localStorage accordion state |

## 2. Folder structure

| Path | Purpose |
|---|---|
| `README.md` | This overview |
| `requirement_rev58_admin_mgmt_separation.md` | Requirement specification (FR-1..FR-10) |
| `analysis/rev58_plan.md` | PLAN-MODE analysis & vertical-slice blueprint |
| `analysis/external_quality_check_rev58/` | External quality-check package (10 files: QA report, chat export, metrics, architecture/security/performance/UI audits, evidence, feature matrix) — see its `README.md` |
| `completion_report_rev58.md` | ACT-MODE completion report + verification |

## 3. Navigation structure after Rev. 58

**Admin-Interface** (`kino/includes/admin_nav.php`):
- Start → `admin_panel`
- Benutzerverwaltung → `admin_users`, `admin_employees`
- System & Einstellungen → `admin_system`, `admin_ai`, `admin_knowledge`, `admin_api`, `admin_nextcloud`, `admin_api_view`, `admin_webhooks`

**Management-Interface** (`kino/includes/management_nav.php`):
- Start → `management`, `admin_pos`
- Auswertung → `admin_statistics`
- Programmierung → `admin_films`, `admin_films_archiv`, `admin_schedule` (merged), `admin_specials`
- Vertrieb & Kasse → `admin_reservations`, `admin_vouchers`, `admin_snacks`, `admin_receipts`, `admin_pricing_rules`, `admin_loyalty`, `admin_scan`
- Inhalte & Community → `admin_guestbook`, `admin_news`, `admin_gallery`

Deprecated: `admin_containers` (no nav entry, route kept); `admin_timeline` (redirects to `admin_schedule#zeitplan`).

## 4. Design principles & constraints

- `ch-*` token system only; no framework/bundler/CDN; no new dependencies.
- RBAC unchanged (`hat_recht()`, `requireRecht()`, `seiten_recht_map()`); CSRF + `e()` + `audit()` mandatory.
- Admin portal stays German; public pages follow locale (`__t()`).
- Cross-reference: archive Part 1 (`../archive/UI_UX_changes_PART1/`) for Rev. 48 shell history.

## 5. Linked documents

- Hub: [`../README.md`](../README_hub_rev61_snapshot.md) · Status: [`../IMPLEMENTATION_STATUS.md`](../../04_implementation_status_tracker.md)
- Templates: [`../_project-templates/README.md`](../../../02_Architecture_and_SystemDesign/slice_blueprints/README.md)

## 6. Security rule (mandatory)

> **No Git Actions by AI** — all Git/GitHub operations are performed manually by the user.
