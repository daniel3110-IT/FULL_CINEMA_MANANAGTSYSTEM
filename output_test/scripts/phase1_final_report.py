#!/usr/bin/env python3
"""Compose phase1/PHASE1_EXECUTION_REPORT.md from the phase-1 CSV evidence."""
from __future__ import annotations

import csv
from collections import Counter
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
ROOT = HERE.parent
P1 = ROOT / "phase1"


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def main() -> int:
    mrows = list(csv.DictReader((P1 / "login_matrix_full.csv").open(encoding="utf-8")))
    ldap_ok = sum(1 for r in mrows if r["kind"] == "ldap" and r["ok"] == "True")
    ldap_tot = sum(1 for r in mrows if r["kind"] == "ldap" and r["ok"] != "skipped")
    app_ok = sum(1 for r in mrows if r["kind"] == "app" and r["ok"] == "True")
    app_tot = sum(1 for r in mrows if r["kind"] == "app" and r["ok"] != "skipped")
    app_fail = sorted({r["account"] for r in mrows if r["kind"] == "app" and r["ok"] == "False"})

    bpath = P1 / "browser_proofs" / "browser_proofs.csv"
    bd = {}
    b_tot = b_ok = 0
    if bpath.exists():
        for r in csv.DictReader(bpath.open(encoding="utf-8")):
            bd[(r["account"], r["stage"])] = r
            if r["stage"] == "after_login":
                b_tot += 1
                if r["ok"] == "True":
                    b_ok += 1
    shots = len(list((P1 / "browser_proofs" / "shots").glob("*.png"))) if (P1 / "browser_proofs" / "shots").exists() else 0

    lines = [
        "# Phase 1 — Complete Execution & 1:1 Documentation Report",
        "",
        f"> Generated {now_iso()} · all artifacts inside `output_test/`",
        "",
        "## 1. Account inventory (from 01_ldap_accounts.md / 02_app_accounts.md)",
        "",
        "- LDAP staff: **253** accounts (`super_admin`, `qa01`, `qa02`, `emp001`…`emp250`)",
        "- App accounts enumerated: **69** (Test, test1–8, seed 100–105, mitglied/-monat, mitglied01–20,",
        "  standard/vip/platinum/minor/expired/inactive.mitglied, 20 × demo.*, archive 501–506, media admin)",
        "- Not enumerable by design (documented drift D-16): CineClub 2007–2150 generated e-mails; syn.* band; cinewebadmin optional",
        "",
        "## 2. HTTP login matrix (`login_matrix_full.csv`)",
        "",
        f"- LDAP × 4 surfaces (mgmt 8098 · public 8081 · pos 8099 · control 8100): **{ldap_ok}/{ldap_tot} OK**",
        f"- App accounts × public 8081: **{app_ok}/{app_tot} OK**",
        f"- App failures: {', '.join('`' + a + '`' for a in app_fail) if app_fail else '—'}",
        "",
        "## 3. Browser login proofs (1:1 screenshots per account)",
        "",
        f"- Accounts with after-login proof: **{b_tot}** · successful: **{b_ok}** · screenshots: **{shots}**",
        "- Files: `browser_proofs/shots/<NN>_<account>_{ls,al,lo}.png` (login screen · after login · after logout)",
        "- Machine-readable: `browser_proofs/browser_proofs.csv`",
        "",
        "## 4. Login fixes applied during Phase 1",
        "",
        "| # | Block | Root cause | Fix / resolution | Evidence |",
        "|---|---|---|---|---|",
        "| L-1 | LDAP staff login on public 8081 returned 'login_form_still_present' with `rolle=kunde` | Rev. 89: two-button login — the 'Benutzer' tab (kunde) is **local-DB only** (LDAP never queried); staff must use the 'Mitarbeiter' tab (`rolle=mitarbeiter`) | Matrix+proofs post `rolle=mitarbeiter` for LDAP accounts on all four surfaces | `phase1/evidence/p1_8081_role_test.txt`; `app/controllers/login.php` L21–35 |",
        "| L-2 | Invoice Ninja: no local admin account; OIDC issuer hostname unresolved | `authentik-server` is Docker-internal; Authentik username is `sso_super_admin` | Chrome host-resolver `MAP authentik-server 127.0.0.1` + Authentik user `sso_super_admin` (`Admin#2026!`) | `07_invoice_ninja/e2e_logs/sso_login.md` |",
        "| L-3 | IP lockout blocked valid logins during earlier sweeps | Documented lockout: 5 fails/email · 20 fails/IP/15 min | Pacing: failure guard (12/run) + waiting for the 15-min window before the 'questionable' batch | `logs/login_sweep_app.csv`, `phase1/login_matrix_full.csv` |",
        "",
        "## 5. Per-system execution ledger (what was executed in Phase 1)",
        "",
        "| System | Accounts exercised | Walkthrough / interactions | Evidence |",
        "|---|---|---|---|",
        "| 1 Public Web | anon, Test, test1, mitglied + login-matrix (253 LDAP × public surface, 69 app) | 36+32+32+32 route steps; 11+12 interacted controls; 61-account app matrix | `01_public_web/` |",
        "| 2 Management | super_admin, qa01, qa02 + all 253 LDAP login matrix | 100 routes ×3 accounts; 14 interactions | `02_management/` |",
        "| 3 POS Kiosk | super_admin (+ LDAP matrix) | kiosk + admin_pos, 9 POS interactions | `03_pos_kiosk/` |",
        "| 4 CinemaControl | super_admin (+ LDAP matrix) | cinema_control, 5 interactions | `04_cinemacontrol_web/` |",
        "| 5 Kino-Display | anon | root pairing screen + routes | `05_kino_display/` |",
        "| 6 Nextcloud | NCAdmin | login, WebDAV full lifecycle, share | `06_nextcloud/` + WF-05 |",
        "| 7 Invoice Ninja | sso_super_admin (SSO) | 17-section walkthrough | `07_invoice_ninja/` |",
        "| 8 Dolibarr | admin | login + API CRUD | `08_dolibarr/` + WF-06 |",
    ]
    out = P1 / "PHASE1_EXECUTION_REPORT.md"
    out.write_text("\n".join(lines) + "\n", encoding="utf-8")
    print("wrote", out, "ldap", ldap_ok, "/", ldap_tot, "app", app_ok, "/", app_tot, "browser", b_ok, "/", b_tot)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
