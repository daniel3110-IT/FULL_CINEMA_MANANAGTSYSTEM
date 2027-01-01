# Account Coverage Matrix — all documented accounts (01_ldap_accounts.md + 02_app_accounts.md)

> Audit date: 2027-01-01 · evidence: `logs/login_sweep_*.csv`, walkthrough logs

## 1. LDAP accounts (`01_ldap_accounts.md`, Rev. 92)

| Account group | Count | Test method | Result | Evidence |
|---|---:|---|---|---|
| `super_admin` (`Admin#2026!`) | 1 | HTTP + 3 browser walkthroughs (8098 mgmt, 8099 POS, 8100 control) + login sweep | OK | `logs/login_sweep_ldap.csv`; walkthroughs 02/03/04 |
| `qa01`, `qa02` (`Staff#2026x`) | 2 | HTTP + browser walkthrough (8098) | OK (both) | `logs/login_sweep_ldap.csv`; `02_management/e2e_logs/` |
| `emp001` … `emp250` (`Staff#2026x`) | 250 | HTTP login sweep on :8098 (rolle=mitarbeiter) | 250/250 OK | `logs/login_sweep_ldap.csv` |
| **Total LDAP** | **253** | | **253 / 253 OK** | `logs/login_sweep_ldap_summary.md` |

## 2. App accounts (`02_app_accounts.md`)

### 2.1 Browser walkthroughs (1:1 screenshots)
| Account | Role | Result | Evidence |
|---|---|---|---|
| `Test` / test@example.org | kunde + Platinum member | login OK via username; 32 routes | `01_public_web/e2e_logs/walkthrough_Test.md` |
| `mitglied` / mitglied@example.org | kunde + membership | username FAILED → e-mail OK (retry logged) | `.../walkthrough_mitglied.md` steps 3+5 |
| `test1` / test1@example.org | kunde non-member | username FAILED → e-mail retry | `.../walkthrough_test1.md` |
| `anon` | not logged in | public routes 200 / login wall 403 | `.../walkthrough_anon.md` |
| `super_admin`, `qa01`, `qa02` | mgmt/mitarbeiter | 100 admin routes each | `02_management/e2e_logs/` |

### 2.2 Username login sweep (`logs/login_sweep_app.csv`)
- `Test` → OK (username works)
- `test1..test8`, `anna.beispiel`, `bernd.mueller`, `carla.schmidt`,
  `david.hoffmann` → all `login_form_still_present` (12 fails → lockout guard stop)
- → **F-01**: username logins for seeded customer accounts are rejected.

### 2.3 E-mail login sweep part 1 (`logs/login_sweep_app_email.csv`)
- OK (13): `test@…`, `test1@…` … `test8@…`, `anna.beispiel@…`, `bernd.mueller@…`,
  `carla.schmidt@…`, `david.hoffmann@…`
- Then the IP lockout (20 failures/15 min incl. earlier negative probes) blocked
  further attempts: `eva.testadmin@…`, `mitglied@…`, `mitglied.monat@…`,
  `mitglied01@…` appear as `login_form_still_present` **artifacts**.
  Verified manually before lockout: `mitglied@example.org`, `mitglied.monat@example.org`,
  `mitglied01@example.org`, `standard.mitglied@…`, `expired.mitglied@…` → **OK**.

### 2.4 E-mail login sweep part 2 (after lockout window; `logs/login_sweep_app_email_part2.csv`)
Result: **total=32 ok=27 fail=5** (then guard stop, 3 skipped).
- **OK (27):** `mitglied@…`, `mitglied.monat@…`, `mitglied01@…` … `mitglied20@…`,
  `standard.mitglied@…`, `vip.mitglied@…`, `platinum.mitglied@…`, `minor.mitglied@…`,
  `expired.mitglied@…`.
- **FAIL (5):** `eva.testadmin@example.org`, `inactive.mitglied@example.org`,
  `mitglied2007@example.org`, `mitglied2100@example.org`, `mitglied2150@example.org`.
  - `inactive.mitglied` failing is plausibly by design (inactive account);
  - `eva.testadmin` is a documented seed user (100-105) — login rejected (gap candidate);
  - the 3 CineClub-expanded names are doc-notation guesses (IDs 2001–2150) — not conclusive.
- **SKIPPED (3, lockout guard stop):** `max.mitglied@…`, `lisa.langzeit@…`,
  `karl.kostenlos@…` — not tested in part 2.

### 2.5 Documented accounts that FAILED with their documented credentials
| Login | Documented password | Result | Note |
|---|---|---|---|
| `peter.parkplatz@cinehaus.local` | `Personal#26` | login_form_still_present | F-02 (Rev. 44 archive account; Rev. 87 removed local staff seeds) |
| `admin@ki-cinehaus.local` | `Admin!Test2026` | login_form_still_present | F-02 (Rev. 46 media seed master admin) |

### 2.6 Documentation-only / not exercised (out of scope or derived)
- `demo.laura.1 … demo.max.20` (20 demo customers, IDs 201–220): usernames not unambiguous
  in the doc notation; not probed individually (would need seed-list verification).
- CineClub expanded bulk `mitglied2007 … mitglied2150`: sampled (see part 2).
- `syn.<name>` synthetic band (50000–79999, `Synthetic#2026!`): not seeded/not probed.
- `cinewebadmin` (optional legacy break-glass): not provisioned in `.env` values available.
- Archive accounts 501–506 non-staff customers: `max.mitglied@…`, `lisa.langzeit@…`,
  `karl.kostenlos@…` in part 2 sweep.

## 3. Third-party admin accounts

| System | Account | Result | Evidence |
|---|---|---|---|
| Nextcloud | `NCAdmin` / stack password | login OK → Dashboard | `06_nextcloud/e2e_logs/walkthrough_06_nextcloud.md` |
| Dolibarr | `admin` / `dolibarr` | login OK → Start page | `08_dolibarr/e2e_logs/walkthrough_08_dolibarr.md` |
| Invoice Ninja | `admin@cinehaus.local` (local form) | **FAILS** — "Email is invalid" / API 400 (no local admin exists) | `07_invoice_ninja/e2e_logs/walkthrough_07_invoice_ninja.md`, F-07 |
| Invoice Ninja | **SSO via Authentik: `sso_super_admin` / `Admin#2026!`** | **login OK** → `/dashboard` (Chrome host-resolver `MAP authentik-server 127.0.0.1`) — 17-section walkthrough | `07_invoice_ninja/e2e_logs/sso_login.md`, `walkthrough_sso_super_admin.md` |

## 4. Lockout note (documented behaviour, observed)

`02_app_accounts.md`: "5 failures per email or 20 per IP in 15 minutes block further
attempts." Observed live at 16:11:49Z: after the 20th failure, previously-valid
credentials were rejected until the window passed (~16:27Z). All sweeps after that
were re-run (part 2). No account remained locked ambiguously after the window.
