#!/usr/bin/env python3
"""System verification smoke suite (Playwright, host) — orchestrator.

Run: dev_and_test/.venv_audit/bin/python scripts/system_smoke_suite.py
Structured log : output_test/logs/verification/structured_log.csv (single source of truth)
Fail shots     : output_test/logs/verification/failures/{ts}_{system}_{account}_{step}_FAIL.png
Visual audit   : artifacts/visual-audit/{system}/{auth_type}_{account}/{NN}_{step}.png
                 (screenshot-per-click ONLY for the 1 app + 1 LDAP reference account per system)
"""
from __future__ import annotations

import csv
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
from verification_log import (  # noqa: E402
    VLog, ROOT, form_login, load_env, now_iso, write_report,
    write_system_reports)
from verification_deep import (  # noqa: E402
    ADMIN_PW, BASE, STAFF_PW, deep_control, deep_dolibarr, deep_invoiceninja,
    deep_nextcloud, deep_pos)
from verification_pages import deep_management, deep_public  # noqa: E402

SWEEP_DB = ROOT / "output_test/logs/A/auth_sweep_db.csv"
MEMBER_PW = "Kunde#2026x"


def auth_sweep(browser, vlog: VLog, env: dict) -> None:
    """Representative roles only: admin, ldap_user, local public member."""
    roles = [("admin", "super_admin", ADMIN_PW), ("ldap_user", "emp001", STAFF_PW)]
    for system, port in (("management", 8098), ("pos", 8099), ("control", 8100)):
        for role, acc, pw in roles:
            ctx = browser.new_context(viewport={"width": 1440, "height": 900})
            page = ctx.new_page()
            ok, detail = form_login(page, f"{BASE}:{port}", acc, pw)
            vlog.step(page, system, role, acc, "auth_login", ok, detail)
            vlog.visual(page, system, f"sweep_{role}_{acc}", "auth_login")
            ctx.close()
    member = None
    if SWEEP_DB.exists():
        with SWEEP_DB.open(encoding="utf-8") as fh:
            member = next((r["login"] for r in csv.DictReader(fh)
                           if str(r.get("ok")) == "True"), None)
    ctx = browser.new_context(viewport={"width": 1440, "height": 900})
    page = ctx.new_page()
    if member:
        ok, detail = form_login(page, f"{BASE}:8081", member, MEMBER_PW)
        vlog.step(page, "public", "local_user", member, "auth_login", ok, detail)
        vlog.visual(page, "public", f"sweep_local_{member}", "auth_login")
    else:
        vlog.record("public", "local_user", "-", "auth_login", False, "no member in sweep csv")
    ctx.close()


def main() -> int:
    env = load_env()
    vlog = VLog()
    run_start = now_iso()
    from playwright.sync_api import sync_playwright
    with sync_playwright() as pw:
        browser = pw.chromium.launch(
            executable_path="/opt/google/chrome/chrome", headless=True,
            args=["--host-resolver-rules=MAP authentik-server 127.0.0.1"])
        for fn in (auth_sweep, deep_pos, deep_control, deep_management, deep_public,
                   deep_nextcloud, deep_dolibarr, deep_invoiceninja):
            try:
                fn(browser, vlog, env)
            except Exception as exc:  # noqa: BLE001
                vlog.record(fn.__name__, "-", "-", "section", False, str(exc)[:150])
        browser.close()
    vlog.close()
    rep = write_report(run_start)
    sys_reps = write_system_reports(run_start)
    print(f"SYSTEM MD: {len(sys_reps)} files", flush=True)
    print(f"SMOKE SUITE DONE steps={vlog.steps} fails={vlog.fails}", flush=True)
    print(f"REPORT: {rep}", flush=True)
    return 0 if vlog.fails == 0 else 1


if __name__ == "__main__":
    raise SystemExit(main())
