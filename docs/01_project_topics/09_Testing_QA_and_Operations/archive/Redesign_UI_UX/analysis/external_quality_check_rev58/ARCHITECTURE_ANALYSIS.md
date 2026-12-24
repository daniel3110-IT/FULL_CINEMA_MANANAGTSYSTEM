# Architecture Analysis — Routing & Interface Separation (after Rev. 58)

> Scope: `kino/` front controller, panel shell, navigation ownership, RBAC interplay.
> Files inspected: `index.php`, `includes/admin_panel_shell.php`,
> `includes/admin_nav.php`, `includes/management_nav.php`, `includes/auth.php`.

## 1. Front controller (`kino/index.php`)

- Backed enum `Seite` with 58 cases (includes 4 chat JSON endpoints).
- Legacy alias map (`$altRouten`) remaps German/old routes → canonical route names.
- `route_guard($roh)` (auth.php) runs BEFORE any layout: mapped routes pass with
  `mgmt` OR the mapped permission; unmapped `admin_*` routes are default-deny.
- `$adminShellRoutes` (26 items, Rev. 57/58) determines panel shell inclusion:
  every panel page except `admin_panel`, `admin_containers`, `admin_pos`.
- Rev. 58: panel routes send `Cache-Control: no-store, no-cache, must-revalidate`
  + `Pragma: no-cache`.

## 2. Shared panel shell (`includes/admin_panel_shell.php`)

```
$mgmtTabSeiten  = all keys of $managementGruppen        (management_nav.php)
$istMgmtBereich = in_array($panelAktiv, $mgmtTabSeiten)
if ($istMgmtBereich) { $adminGruppen = $managementGruppen; }
$panelName      = 'Management-Interface' | 'Admin-Interface'
```

- **Single source of truth:** route ownership = keys in `management_nav.php`.
  Adding a key there moves the route to the management sidebar (both lists must
  never contain the same key — enforced by convention, verified by grep).
- Interface-aware chrome: breadcrumb root (`management` vs `admin_panel`),
  H1 via `titel_für_panel($key, $istMgmt)` prefix, command-palette placeholder,
  reciprocal topbar link (Rev. 58: Management link shown to staff on Admin pages;
  Admin link shown to mgmt on Management pages).
- Sub-pages suppress their own chrome via `$inAdminShell` guard.

## 3. Navigation ownership after Rev. 58

| Interface | Groups | Routes |
|---|---|---|
| Admin (`admin_nav.php`) | Start; Benutzerverwaltung; System & Einstellungen | `admin_panel` · `admin_users`, `admin_employees` · `admin_system`, `admin_ai`, `admin_knowledge`, `admin_api`, `admin_nextcloud`, `admin_api_view`, `admin_webhooks` |
| Management (`management_nav.php`) | Start; Auswertung; Programmierung; Vertrieb & Kasse; Inhalte & Community | `management`, `admin_pos` · `admin_statistics` · `admin_films`, `admin_films_archiv`, `admin_schedule`, `admin_specials` · `admin_reservations`, `admin_vouchers`, `admin_snacks`, `admin_receipts`, `admin_pricing_rules`, `admin_loyalty`, `admin_scan` · `admin_guestbook`, `admin_news`, `admin_gallery` |

Deprecated / redirected:
- `admin_containers` — no nav entry; route kept; deprecation alert in view.
- `admin_timeline` — controller redirects to `admin_schedule&ansicht=zeitplan#zeitplan`;
  view reduced to fallback stub; RBAC map entry kept (see finding Q-01).

## 4. Merged schedule state model (Rev. 58)

| Concern | Contract |
|---|---|
| Filters (GET) | `saal[]=<id>` (int list), `film=<id>` — applied to BOTH list + Gantt queries |
| Week (GET) | `woche=YYYY-MM-DD` snapped to Monday; range `von..bis` |
| Edit mode (GET/POST) | `modus=bearbeiten` + POST `aktion=bearbeiten` (`id_auffuehrung`, `uhrzeit`, `id_saal`, `id_special`) |
| Conflict rule | same `ID_Saal` + same `Datum` + same `Uhrzeit`; UPDATE excludes `ID_Auffuehrung <> ?` |
| Multi-hall | badge per film with >1 hall, computed from plan rows (`Film → [Säle]`) |
| Anchors | `#kinoplan` (open), `#zeitplan` |
| Persistence | `localStorage` `ch_sched_kinoplan` / `ch_sched_zeitplan` (accordion state) |

## 5. RBAC interplay

- `seiten_recht_map()` (29 entries) unchanged in Rev. 57/58 except comment.
- Route guard policy: `mgmt` OR mapped permission. Controllers still enforce
  `requireRolle('mgmt')` / `requireRolle('mitarbeiter')` server-side.
- Permissions relevant to moved modules: `employees.manage`, `system.manage`,
  `ai.manage`, `knowledge.manage`, `api.manage`, `nextcloud.manage`,
  `webhooks.manage`, `containers.view` (deprecated) — all unchanged, so moving
  sidebar ownership did not alter who may open a page.
- Residual edge (Q-01): `admin_timeline` (`planner.gantt`) now redirects to
  `admin_schedule` (`screenings.manage` / mgmt) — permission alignment recommended.

## 6. Assessment

| Aspect | Verdict |
|---|---|
| Separation of concerns (FE/BE) | OK — controllers compute, views emit; no DB access in views |
| Route ownership ambiguity | None — data-driven map + grep-verified no duplicates |
| Legacy route stability | Preserved — alias map + redirect for merged route |
| Structural risk | Low; Q-01 permission alignment is the only actionable design flaw |
