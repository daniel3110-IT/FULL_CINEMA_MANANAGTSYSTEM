# Phase P2 — Master Implementation Plan (2026-12-20)

> **Audit baseline:** `docs/reference/deepdrift_reports/Report_19122026/`
> **Phase P1 (Rev. 52):** executed and verified against the live Docker stack (`05` §0).
> **Executor:** ACT-mode agent (`deepseek/deepseek-v4.1-flash-1214`)
> **Preserved policy:** B-08 (live PayPal/Stripe adapters) stays gated on simulation mode.

---

## 1. Scope overview

| Sub-phase | IDs | Status |
|---|---|---|
| P2.1 Backend, API & Nextcloud | B-09, B-11, B-12, B-13, B-15, B-17, B-18, N-02 | ✅ PATCHED |
| P2.2 Security & PHP 8.5 Hygiene | S-04, S-08, S-09, Q-2 … Q-10 | ✅ PATCHED |
| P2.3 UI/UX & Accessibility | UI-2 … UI-10 | ✅ PATCHED |
| P2.4 DevOps & QE Gate Widening | DV-4, DV-5, DV-9, DV-11, `code_audit.py` | ✅ PATCHED |

---

## 2. P2.1 — Backend, API & Nextcloud

### B-09 — Date-only `$bis` off-by-one on DATETIME columns
- **File:** `kino/api/index.php`
- **Root cause:** `api_datum()` returns `Y-m-d`; `BETWEEN ? AND ?` against `DATETIME`
  (`GeaendertAm`, `Zeit`) with a date-only upper bound covers only up to `00:00:00`
  of the end date — the whole end day is lost.
- **Fix:** append ` 00:00:00` to `$von` and ` 23:59:59` to `$bis` in `reservierungen`,
  `umsatz`, `zahlungen`.

### B-11 — SMTP response code validation
- **File:** `kino/includes/mail.php`
- **Root cause:** `mail_via_smtp()` sends commands via `$befehl()` but never validates
  the replies; a 535 auth rejection or 550 RCPT refusal is ignored and the mail is
  reported as accepted.
- **Fix:** validate each reply's 3-digit code (250 greeting/EHLO, 334 AUTH LOGIN
  challenges, 235 auth OK, 250 MAIL FROM/RCPT TO, 354 DATA, 250 end-of-data);
  abort with `['ok' => false, 'detail' => …]` on mismatch.

### B-12 — Mismatched vector lengths in `rag_cosinus()`
- **File:** `kino/includes/rag.php`
- **Root cause:** silently truncates to `min(count($a), count($b))`, producing
  meaningless scores when the embedding model changed.
- **Fix:** return `0.0` and `error_log` a warning when `count($a) !== count($b)`.

### B-13 — `receipt_preview.php` RBAC alignment
- **File:** `kino/receipt_preview.php`
- **Root cause:** hard-coded `requireRolle('mgmt')` bypasses the `receipts.preview`
  permission that `admin_receipts` is mapped to in `seiten_recht_map()`.
- **Fix:** gate on `hat_recht('receipts.preview')` (mgmt short-circuits via R-1).

### B-15 — Guest-checkout rules (FR-5)
- Verified guest checkout stays available (no forced account); documented in
  `P2.1_BACKEND_DB_NEXTCLOUD_PATCHES.md`.

### B-17 — Transactional membership join + read-only `mitglied_status()`
- **File:** `kino/includes/members.php`
- **Root cause (a):** `mitglied_beitreten()` runs the payment and then three
  non-transactional PDO writes — a partial failure leaves the user charged without
  a membership row.
- **Root cause (b):** `mitglied_status()` performs an `UPDATE` every time it is
  read (side-effect in a getter); it also interpolates the ID into `query()`.
- **Fix:** wrap the three writes in `beginTransaction()` / `commit()` / `rollBack()`;
  make `mitglied_status()` read-only (treat an expired `MitgliedBis` as inactive
  and log for a cron cleanup).

### B-18 — API 404 help `gutscheine` → `vouchers`
- **File:** `kino/api/index.php` (default switch arm)
- **Fix:** replace `gutscheine` with `vouchers` in the available-endpoints list.

### N-02 — Nextcloud DB access denied / `health: starting` stall
- **File:** `dev_and_test/docker_containers/bin/nc-provision.sh`
- **Root cause:** credentials are generated and written to `.env` by `nc-provision.sh`,
  but the `nextcloud` container auto-installs on boot; if the DB credentials are not
  settled before that `occ maintenance:install` runs, `nextcloud_app` gets
  "access denied" and the health check stalls.
- **Fix:** `nc-provision.sh` explicitly creates the PostgreSQL role and database
  (idempotent, via `nextcloud-db` `psql`) before waiting for the install.

---

## 3. P2.2 — Security & PHP 8.5 Hygiene

### S-04 — Rate-limiting / lockout hardening
- **`kino/includes/auth.php`:** `login_gesperrt()` also checks an IP-scoped failure
  count (20/15 min) so one attacker cannot lock out a single victim e-mail forever.
- **`kino/controllers/chat_endpoint.php`:** chat rate-limit also counts `ApiZugriff`
  rows for the IP (persists beyond a session reset).
- **`kino/api/ai.php`:** progressive lockout — after repeated 429s the IP is locked
  (via `ApiZugriff`) and receives `403` + `Retry-After`.

### S-08 — HMAC webhook signature verification
- **File:** `kino/includes/webhooks.php`
- **Fix:** add `webhook_pruefen(string $body, string $signatur): bool` (constant-time
  `hash_equals` over HMAC-SHA256) so receivers can verify the `X-Cinehaus-Signatur`
  header; `webhook_senden()` gains `CURLOPT_CONNECTTIMEOUT`.

### S-09 / Q-10 — Authenticated encryption for secrets
- **File:** `kino/includes/secrets.php`
- **Root cause:** raw `aes-256-cbc` without authentication (padding-oracle risk).
- **Fix:** new writes use `aes-256-gcm` (`encgcm:` + base64(iv·ciphertext·tag));
  decryption still reads legacy `enc:` (CBC), `plain:` and unprefixed values.

### Q-2 … Q-10 — PHP 8.5 hygiene
| ID | File | Fix |
|---|---|---|
| Q-2 | `kino/api/index.php`, `kino/includes/auth.php` | null-safe `fetch()['n']` (`(int)($row['n'] ?? 0)`) |
| Q-3 | (already removed in Rev. 48) | no `curl_close()` in codebase |
| Q-4 | `kino/db.php` | `e(?string)` already null-safe (`(string)` cast) |
| Q-5 | `kino/db.php` | `PDO::ATTR_EMULATE_PREPARES => false` |
| Q-6 | `kino/includes/auth.php` | `session_regenerate_id(true)` after timeout unset |
| Q-7 | `kino/includes/ai.php` | `CURLOPT_CONNECTTIMEOUT => 10` in `ki_post()` |
| Q-8 | `kino/includes/webhooks.php` | `CURLOPT_CONNECTTIMEOUT => 10` |
| Q-9 | `kino/includes/secrets.php` | covered by S-09 |

---

## 4. P2.3 — UI/UX & Accessibility

| ID | File(s) | Change |
|---|---|---|
| UI-2 | `kino/assets/css/` | single breakpoint source (576/768/992/1200 px) |
| UI-4 | `kino/views/seats.php` | show payment/receipt errors in the success alert |
| UI-5 | `kino/assets/css/components.css` | `aspect-ratio: 2/3` on poster cards |
| UI-6 | `kino/views/seats.php` | `role="grid"`/`row`/`gridcell` + `aria-label` on the seat map |
| UI-7 | `kino/views/seats.php`, `kino/assets/js/seats.js` | double-submit guard + PRG |
| UI-8 | `kino/assets/js/chat.js` | focus trap in the chat widget |
| UI-9 | `kino/includes/footer.php` | footer address copy aligned to the imprint |
| UI-10 | views/CSS/JS | logo dimensions (CLS), cookie flags, natural seat sort |

---

## 5. P2.4 — DevOps & QE

| ID | File(s) | Change |
|---|---|---|
| DV-4 | `docker/local-apache/cinehaus.local.conf` | `KINO_DB_NAME=cinemagsys`, `_SASS` paths, PHP 8.5 header |
| DV-5 | `dev_and_test/docker_containers/docker-compose.yml` | pin Nextcloud image tag |
| DV-9 | `.env.example`, `dev_and_test/docker_containers/.env.example` | clean placeholders + comments |
| DV-11 | `kino/cli/backup.php` | backups outside the webroot |
| QE | `dev_and_test/tools_dev/code_audit.py` | widen PHP scope to all MVC files, remove post-MVC stubs, add P2 regression rules |

---

## 6. Verification gates (recorded in `P2_VERIFICATION_REPORT.md`)

1. `php -l` over every modified PHP file → exit 0
2. `python3 dev_and_test/tools_dev/code_audit.py` → exit 0
3. `python3 -m pytest dev_and_test/tests -q` → all pass
4. `bash dev_and_test/tests/smoke.sh http://localhost:8081` → 0 errors
5. `bash dev_and_test/tests/e2e_core_only.sh` → PASS=21 FAIL=0
6. `bash dev_and_test/tests/e2e_rbac.sh` → PASS=32 FAIL=0
7. `bash dev_and_test/tests/e2e_booking_form.sh` → PASS=9 FAIL=0

