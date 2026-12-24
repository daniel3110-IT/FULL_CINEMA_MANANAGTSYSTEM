# Batch F — Complex Public & Integration Pages (4 files)

## Objective
Split multi-action pages and the JSON endpoint with byte-identical contracts.

## Files
| Page | Lines | strict | html@ | Edge cases |
|---|---|---|---|---|
| `account` | 407 | yes | 172 | 6 CSRF actions, 10 PDO, 5 exits. **Late**: L186 `require_once numbers.php` + L187 `$kundenNummerAnzeige = kunden_nummer_fuer(...)` (side-effectful lazy write) → controller; L265 `$mitgliedStatus = mitglied_status(...)` → controller; L290–295 `$_GET['mitglied_ok'/'mitglied_fehler']` → precompute `$mitgliedOk`/`$mitgliedFehler` (null = absent) |
| `management` | 219 | yes | 120 | staff interface (`requireRolle('mitarbeiter')`), POST (CSRF 2) |
| `admin_nextcloud` | 317 | yes | 108 | shell page; POST + PRG redirects (3), Nextcloud client integration (off by default) |
| `chat_endpoint` | 233 | yes | — | **controller-only JSON**: multi-route `$roh` (chat_status/send/kontakt/vorschlaege), defines `chat_antwort()` + `exit`s, `ob_end_clean`, Content-Type header. Page = delegator requiring controller only. **Byte-identical JSON response check** |

## Paths
`kino/pages|controllers|views/<name>.php` (no view for `chat_endpoint`).

## Verification
- `php -l`; phpcs no new findings; purity grep.
- HTTP: account as admin & guest (200 + 0 warnings; `?mitglied_ok=x` alert renders);
  management as mitarbeiter/mgmt (200) guest (403); admin_nextcloud admin 200 + `ch-panel-layout`;
  `chat_status` GET → `{"aktiv":…,"csrf":"…"}` JSON unchanged, `chat_kontakt` GET → 405 JSON.
- Python tests + code_audit. Commit `refactor(g802): split batch F …`.
