# Batch C — Public Forms, Auth & Booking Chain (6 files)

## Objective
Split POST/CSRF/PRG-flow pages; verify with real CSRF-token curl flows + checkout chain test.

## Files
| Page | Lines | strict | html@ | Edge cases |
|---|---|---|---|---|
| `write_review` | 65 | no | 37 | POST insert + `$erfolg`; keep validation in controller |
| `register` | 109 | yes | 61 | POST + `umleitung()` on success (exits) |
| `login` | 139 | yes | 84 | CSRF login (local + LDAP path), redirect-memory `redirect_nach_login_merken`, `umleitung` |
| `vouchers` | 155 | no | 64 | POST + `gutschein_varianten()` helper (read-only, allowed in view) |
| `reservation_ticket` | 180 | no | 121 | **MID-VIEW cursor**: L149 `while ($filmOpt = $filmeRes->fetch(PDO::FETCH_ASSOC))` → controller precomputes `$filmeOptionen = $filmeRes->fetchAll(PDO::FETCH_ASSOC);` (verify no prior fetch on that cursor), view uses `foreach ($filmeOptionen as $filmOpt)` |
| `admin_receipts` | 71 | yes | 25 | admin shell page (`$inAdminShell` h1 condition preserved), read-only query |

## Paths
`kino/pages|controllers|views/<name>.php`.

## Verification
- `php -l`; phpcs no new findings; purity grep.
- HTTP smoke: GET all 6 routes (admin_receipts as admin) → 200 + markers + 0 errors;
  guest → admin_receipts 403; POST login flow (admin) still authenticates;
  `reservation_ticket`screening=<valid> GET renders ticket form; POST write_review with
  CSRF → success alert; POST vouchers with CSRF → success/validation path; 0 warnings.
- Milestone suites: `tests/smoke.sh`, `tests/e2e_rbac.sh`, `tests/checkout_chain_test.php`
  (via host docker), Python tests + code_audit.
- Commit `refactor(g802): split batch C …`.
