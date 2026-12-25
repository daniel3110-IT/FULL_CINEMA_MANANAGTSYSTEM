# SSO Audit Report — OpenLDAP (IAM) + Authentik IdP (Rev. 92)

## 1. Audited components

| Component | File(s) |
|---|---|
| LDAP login / JIT provisioning | `app/includes/auth_ldap.php`, `app/includes/ldap_client.php` |
| Authentik OIDC callback | `app/controllers/sso_callback.php` (+ `sso_config.php`, `sso_client.php`) |
| Cross-container hand-off bridge | `app/includes/sso_bridge.php`, `app/controllers/sso.php` |
| Session cookies | `app/includes/auth.php` → `session_start_secure()` |
| Launcher hand-off URLs | `app/includes/service_launcher.php`, `app/includes/service_urls.php` |
| Stack / ports / env | `dev_and_test/docker_containers/docker-compose.yml`, `.env.example` |

## 2. Verified SSO flow (split stack)

```
Browser ──login──▶ Management Center :8098 (admin-suite, CINEHAUS_APP_MODE=admin)
  │  1. POST ?seite=login&rolle=mitarbeiter (LDAP bind via OpenLDAP)
  │  2. JIT provisioning: members.ldap_uid, auth_source='ldap'
  │     group cinema_management → role 'mgmt'; other role CNs → member_roles
  │  3. Session: CINEHAUSSESS_ADMIN cookie (httponly, SameSite=Lax, path=/)
  │
  ├─ click launcher entry (POS Kiosk :8099 / Control :8100 / Website :8081)
  │     service_launcher_sichtbar(): LDAP accounts get
  │     sso_container_url(http://localhost:8099/ , uid, email)
  │     = http://localhost:8099/index.php?seite=sso&aktion=einloesen&token=<signed>
  │
  ▼ target container
  sso_token_pruefen(): HMAC-SHA256 (CINEHAUS_SSO_SECRET >= 16 chars) + exp (TTL)
  → SELECT member WHERE member_id=? AND auth_source='ldap' AND is_active=1
  → benutzer_eingeloggt() (own session cookie of the target container)
  → [Rev. 92] POS mode: $_SESSION['kiosk'] = 1
  → redirect modus_start_route(): pos→admin_pos · control→cinema_control · admin→management
```

**Requirements for the hand-off:**
- Integration flag `sso` enabled (`integrations.json` → `"sso": true` or
  `CINEHAUS_INTEGRATION_SSO=1`) **and** `CINEHAUS_SSO_SECRET` ≥ 16 chars —
  otherwise `sso_aktiv()` is false and launcher URLs are plain URLs.
- Identical `CINEHAUS_SSO_SECRET` on all five containers
  (docker-compose.yml `x-app-env` passes it to all apps-split containers).
- Target route `sso` must be in the container allowlist — it is:
  `public`, `pos`, `control`, `admin` and kiosk allowlists all include
  `sso`, `sso_callback` (`app/includes/app_mode.php`).

## 3. Cookie / session model

- Per-container session cookie names (Rev. 83):
  `CINEHAUSSESS_PUBLIC` · `CINEHAUSSESS_ADMIN` · `CINEHAUSSESS_POS` ·
  `CINEHAUSSESS_CONTROL` (monolith `all` keeps `CINEHAUSSESS`).
- Cookie params: `httponly on`, `samesite Lax`, `path /`,
  `secure` proxy-aware (`KINO_SECURE_COOKIES` switch in `auth.php`).
- **No shared cookie domain on purpose** — the split stack isolates sessions
  per container; seamless SSO is provided by the signed hand-off token
  (HMAC, audience `container`, TTL `CINEHAUS_SSO_TTL`, default 120 s).
- `redirect_nach_login` / kiosk flag: kiosk sessions never leave POS routes.

## 4. Findings & fixes (Rev. 92)

| # | Finding | Status |
|---|---|---|
| 1 | Guest on :8098 hit 403 instead of login | Fixed: `route_guard()` redirects admin-mode guests to `?seite=login&rolle=mitarbeiter&redirect=<route>` |
| 2 | POS container SSO redeem did not set kiosk flag | Fixed: `controllers/sso.php` + `sso_callback.php` set `$_SESSION['kiosk']` in `app_modus() === 'pos'` |
| 3 | LDAP mgmt admins were blocked from Admin Interface routes (webadmin-only gate) | Fixed: RBAC gate (webadmin OR mgmt OR mapped permission) — see analysis.md decision 2 |
| 4 | Launcher had no Internal/External grouping | Fixed: `gruppe` per registry entry, two card sections |
| 5 | **Root cause of login walls:** `integrations.json` had no `sso` flag and the dev `.env` had no `CINEHAUS_SSO_SECRET` → `sso_aktiv()` false, launcher links carried no token | Fixed: `"sso": true` in `dev_and_test/docker_containers/integrations.json`; `CINEHAUS_SSO_SECRET` (48-char hex) appended to `dev_and_test/docker_containers/.env`; split-stack containers recreated via `docker compose --profile sso up -d` |

### Verified live (2026-12-25)

- `?seite=sso&aktion=status` on :8098 → `{"aktiv":true,"flag":true,"flag_quelle":"integrations.json","secret":true,"ttl":120}`.
- Launcher POS link contains `?seite=sso&aktion=einloesen&token=…`; redeem on
  `:8099` → `302 admin_pos` + `CINEHAUSSESS_POS` cookie → `admin_pos=200`.
- Launcher Control link redeem on `:8100` → `302 cinema_control` → `200`.

## 5. Troubleshooting

| Symptom | Cause | Fix |
|---|---|---|
| Launcher URLs have no `token=` param | `sso_aktiv()` false (flag `sso` off or `CINEHAUS_SSO_SECRET` < 16 chars) or account `auth_source` != `ldap` | Enable `sso` in `integrations.json`, set a shared ≥16-char secret in `.env` on all containers |
| "Das SSO-Token ist ungültig oder abgelaufen" | Clock skew or `CINEHAUS_SSO_TTL` (30..600 s) exceeded between click and redeem | Retry; raise TTL if the network is slow |
| "Kein aktives LDAP-Konto zum SSO-Token gefunden" | Target DB has no active member with that id and `auth_source='ldap'` | Verify the target container uses the same `cinemagsys` DB and LDAP provisioning ran |
| SSO lands on login instead | Container route allowlist lacks `sso` / cookie blocked | Check `modus_routen()` and `KINO_SECURE_COOKIES` |
| Authentik OIDC callback fails | `authentik_ist_aktiv()` off, state mismatch, wrong redirect URI | Check `CINEHAUS_SSO_CLIENT_*` / `CINEHAUS_SSO_REDIRECT_URI=http://localhost:8081/?seite=sso_callback` and Authentik blueprint |
| LDAP groups not mapped to roles | Group CNs must match `roles.key_name` (`cinema_management` → mgmt) | See `dev_and_test/credentials/01_ldap_accounts.md` (16-role DIT) |

## 6. Verification commands

```bash
curl -s "http://localhost:8098/index.php?seite=sso&aktion=status"
# → {"ok":true,"aktiv":true,...}  (needs sso flag + secret)
curl -si "http://localhost:8099/index.php?seite=sso&aktion=einloesen&token=bad" | head -1
# → 403 SSO sign-in failed page (invalid token)
```
