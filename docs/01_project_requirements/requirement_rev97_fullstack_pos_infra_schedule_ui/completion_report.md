# Rev. 97 — Completion Report

Date: 2026-12-25

## Changed files

### Infrastructure / SSO
- `dev_and_test/docker_containers/authentik/blueprints/01_oidc_cinehaus.yaml` — 4 h access token
- `dev_and_test/docker_containers/authentik/blueprints/02_oidc_nextcloud.yaml` — 4 h access token
- `dev_and_test/docker_containers/bin/nc-oidc-provision.sh` — session_lifetime 14400
- `dev_and_test/docker_containers/bin/erp-provision.sh` — INVOICE_NINJA_APP_KEY generator
- `dev_and_test/docker_containers/docker-compose.yml` — DOLI_INSTALL_AUTO
- `app/includes/auth.php` — session cookie 14400 s, timeout 14400 s, silent token refresh hook
- `app/includes/sso_client.php` — `refreshToken()`
- `app/controllers/sso_callback.php` — refresh token + expiry in session

### POS payment
- `app/includes/pos_booking.php` — cash default (given = total), strict dot-decimal DECIMAL writes
- `app/controllers/admin_pos_api.php` — `api=checkout` JSON endpoint, auto register session
- `app/assets/js/pos_workspace.js` — split; shared `window.CHPos`
- `app/assets/js/pos_checkout.js` — new (fetch checkout, toasts, modals)
- `app/assets/js/pos_numpad.js` — new (numpad, live search, category chips, table selector)

### Schedule generator
- `app/includes/schedule_generator.php` — new
- `app/cli/seed_schedule_1year.php` — new
- `app/controllers/admin_schedule.php` — POST `generate_1year`
- `app/views/admin_schedule.php` — "1-Jahres-Spielplan erzeugen" button

### POS redesign
- `app/assets/css/pos_redesign.css` — new
- `app/views/_pos_numpad.php` — new
- `app/views/admin_pos.php` — catalog head, numpad, kiosk tab removed
- `app/views/_pos_snacks.php` — unified Gastronomie catalog
- `app/views/_pos_restaurant.php` — table selector + catalog reuse
- `app/pages/kiosk.php`, `app/controllers/kiosk.php`, `app/views/kiosk.php` — new
- `app/index.php` — enum `Seite::Kiosk` + title + standalone shell flag
- `app/includes/auth.php` — `'kiosk' => 'pos.use'`
- `app/includes/app_mode.php` — kiosk in POS allowlist + kiosk_routen()
- `app/includes/header.php` — new JS/CSS assets + kiosk in POS shell
- `app/includes/footer.php` — kiosk shell footer

### Management / CinemaControl
- `app/includes/admin_panel_shell.php` — nav filter extracted (file stays ≤ 350 lines)
- `app/assets/js/mc_nav_filter.js` — new (auto-expands matching groups on filter)
- `app/views/cinema_control.php` — collapsible grouped module switcher
- `app/assets/css/cinema_control_ui.css` — module switcher styles

Line counts (verified via wc -l on 2026-12-25):
`pos_workspace.js 285 · pos_checkout.js 183 · pos_numpad.js 133 · admin_pos.php 309 ·
_pos_snacks.php 83 · _pos_restaurant.php 83 · _pos_numpad.php 33 · kiosk view 83 ·
schedule_generator.php 140 · seed_schedule_1year.php 50 · admin_pos_api.php 222` — all < 350.

## Verification status

- PHP lint: NOT RUN on host (php CLI not installed in the agent shell) — UNVERIFIED
- `bash dev_and_test/tests/quality_gate.sh`: NOT RUN (no php on host) — UNVERIFIED
- Docker endpoint checks (8092/8093): NOT RUN (no docker CLI on host) — UNVERIFIED
- Schedule dry-run: NOT RUN on host — UNVERIFIED
- `wc -l` cap check: PASSED (see above)

Local human verification steps (dev host with PHP + stack):
```bash
php -l app/includes/schedule_generator.php
php -l app/cli/seed_schedule_1year.php
php -l app/controllers/admin_pos_api.php
bash dev_and_test/tests/quality_gate.sh
php app/cli/seed_schedule_1year.php --dry-run
bash dev_and_test/docker_containers/bin/erp-provision.sh   # Invoice Ninja APP_KEY
bash dev_and_test/docker_containers/bin/nc-oidc-provision.sh  # NC session lifetime
docker compose --profile sso --profile erp up -d --build
```
