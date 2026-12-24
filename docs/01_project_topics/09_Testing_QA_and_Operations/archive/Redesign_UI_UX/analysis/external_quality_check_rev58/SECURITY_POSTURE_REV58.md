# Security Posture — Rev. 57 / Rev. 58 (Static Review)

> Method: source review of changed files + grep checks. No penetration test.
> Runtime checks: `UNVERIFIED (host gate: php CLI, browser)`.

## 1. Controls verified in changed code (Rev. 57 + 58)

| Control | Evidence |
|---|---|
| CSRF on every POST | `csrf_token()` in every form (schedule create/edit/delete, users delete, KPI filters use GET only); handlers call `csrf_verify()` |
| Server-side authz | `route_guard()` (auth.php) before layout; `requireRolle('mgmt')` in `admin_schedule`, `admin_users`; `requireRolle('mitarbeiter')` in `admin_reservations`, `management` |
| Role check on destructive actions | `admin_users` delete: target must be `Rolle = 'kunde'`, self-protected (`$zielId !== $meineId`), inside transaction |
| Audit trail | `audit('vorstellung_geaendert'…)` on edit; `vorstellung_angelegt`/`geloescht` (existing); `benutzer_geloescht` (Rev. 57) |
| Output escaping | all echoes through `e()`; new views escaped; endpoint names escaped in API viewer |
| CSRF-safe confirm dialogs | static `$loeschFrage` variable instead of DB text in JS strings (Rev. 58) |
| SQL injection | all filters use PDO prepared statements; `LIMIT/OFFSET` from int casts only |
| Data minimization | reservations flat list shows only existing columns (Name, Mail, count, total, status); no new PII exposure |
| No new attack surface | no new endpoints/routes; no external fetch introduced; cache is local file JSON |
| Cache safety | keys md5-hashed; tag sanitized `[a-z0-9_-]`; no user strings in file paths |

## 2. RBAC integrity

- `seiten_recht_map()` — 29 entries, unchanged except a deprecation comment on
  `admin_containers` (guard retained → fail-closed behaviour preserved).
- Sidebar migration is presentation only: every moved route still passes
  `route_guard()` with `mgmt` OR its existing permission.
- No permission was weakened or removed.

## 3. Data handling on delete (Rev. 57)

- Customer delete runs a transaction:
  1. `DELETE FROM LoginVersuch WHERE Email = ?` (no FK),
  2. `DELETE FROM ChatNachricht WHERE ID_Benutzer = ?` (no FK),
  3. `DELETE FROM Benutzer WHERE ID_Benutzer = ? AND Rolle = 'kunde'`.
- FK cascades/SET NULLs handle the rest (`Gutschein`, `MitgliedAbo`, `Mitarbeiter`,
  `MitarbeiterRolle`, `TreuePunkte` cascade; `Reservierung`, `gaestebuch`,
  `AenderungsLog` set null → bookings preserved anonymised).
- Self-protection + role check + audit entry in place.

## 4. Residual risks

| Risk | Severity | Note |
|---|---|---|
| Q-01 `admin_timeline` → `admin_schedule` permission mismatch (`planner.gantt` vs mgmt/`screenings.manage`) | Medium | See `QUALITY_CHECK_REPORT.md` |
| `Cache-Control: no-store` only on panel HTML; public pages rely on default | Info | Unchanged public behaviour |
| Deprecated `admin_containers` route still reachable (mgmt / `containers.view`) | Low | Guarded; remove in later pass |
| Fallback lint is structural, not a full PHP parser | Info | Run real `php -l` on runtime host |

## 5. Verdict

No security regression detected in static review. All state-changing endpoints in
touched code remain CSRF-protected, permission-gated, audited and escaped.
