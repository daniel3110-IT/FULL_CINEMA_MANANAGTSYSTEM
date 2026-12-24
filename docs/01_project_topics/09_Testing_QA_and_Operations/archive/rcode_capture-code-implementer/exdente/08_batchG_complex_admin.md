# Batch G — Complex Admin Pages (4 files, highest coupling, last)

## Objective
Split the 4 largest admin pages verbatim where possible; one commit each; full suites at end.

## Files
| Page | Lines | strict | html@ | Edge cases |
|---|---|---|---|---|
| `admin_employees` | 488 | yes | 254 | 5 helper funcs (L26–72) move with controller head; **mid-view DB reads**: L310 `foreach (rollen_katalog() …)` → `$rollenKatalog`; L361–362 inside per-employee loop `$meineRollen = rollen_ids((int)$m['ID_Benutzer']); $katalog = rollen_katalog();` → controller precomputes `$rollenIdsJeNutzer` map `[ID_Benutzer => rollen_ids(id)]` + `$rollenKatalog` |
| `admin_knowledge` | 567 | yes | 296 | shell page; 4 redirects; **late `$_GET` flags** (L329 gespeichert, L334/337 indexiert, L343 geloescht) → precompute `$gespeichertFlag`, `$indexiertAnzahl` (null=int cast), `$geloeschtFlag` |
| `admin_ai` | 939 | yes | 227 | shell page; LLM playground; **late** L280 `$_GET['gespeichert']` → `$gespeichertFlag`; L780 `$_POST['playground_prompt']` echo → `$playgroundPrompt`; `ki_config()`/`secret_*` config helpers stay in view (allowed) |
| `admin_system` | 1051 | yes | 324 | shell page; 13 CSRF actions, 11 redirects, file writes. **Late**: L345 `$_GET['gespeichert']` → `$gespeichertFlag`; L908–909 `require_once security.php; $secStatus = sec_status();` → controller head; `konfiguration()` helper allowed in view |

## Paths
`kino/pages|controllers|views/<name>.php`.

## Verification
- `php -l`; phpcs no new findings; purity grep.
- HTTP smoke: admin 200 + `ch-panel-layout` + 0 errors/warnings for all 4; guest 403;
  `admin_system?gespeichert=1` alert renders; `admin_knowledge?gespeichert=1&indexiert=3`
  composed alert renders identically.
- Full final suites: `tests/smoke.sh`, `tests/e2e_rbac.sh`, `tests/checkout_chain_test.php`,
  `tests/api_smoke.php`, `tests/ki_mock_test.php`, Python tests + code_audit.
- Commits: one per file (`refactor(g802): split batch G — <name>`).
