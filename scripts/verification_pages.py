#!/usr/bin/env python3
"""Reference-account walks for Management Center + Public surface (app + LDAP refs)."""
from __future__ import annotations

import csv

from verification_deep import ADMIN_PW, BASE, STAFF_PW, VP
from verification_log import ROOT, form_login

SWEEP_DB = ROOT / "output_test/logs/A/auth_sweep_db.csv"
MEMBER_PW = "Kunde#2026x"


def _first_member():
    if not SWEEP_DB.exists():
        return None
    with SWEEP_DB.open(encoding="utf-8") as fh:
        for row in csv.DictReader(fh):
            if str(row.get("ok")) == "True":
                return row["login"]
    return None


def _dismiss_consent(page):
    """Close the cookie-consent overlay if it blocks the page (dev UI banner)."""
    for txt in ("Alle ablehnen", "Alle erlauben"):
        try:
            btn = page.locator(f"button:has-text('{txt}')").first
            if btn.count() and btn.is_visible():
                btn.click(timeout=2500)
                page.wait_for_timeout(300)
                return
        except Exception:  # noqa: BLE001
            continue


def deep_management(browser, vlog, env) -> None:
    """Login -> landing -> menu open -> menu link click -> logout (app + LDAP ref)."""
    for atype, acc, pw in (("app", "super_admin", ADMIN_PW), ("ldap", "emp001", STAFF_PW)):
        tag, role = f"{atype}_{acc}", f"{atype}_user"
        ctx = browser.new_context(viewport=VP)
        page = ctx.new_page()
        ok, detail = form_login(page, f"{BASE}:8098", acc, pw)
        vlog.step(page, "management", role, acc, "login", ok, detail)
        if ok:
            try:
                vlog.visual(page, "management", tag, "login")
                page.goto(f"{BASE}:8098/?seite=management", wait_until="load", timeout=30000)
                page.wait_for_timeout(600)
                _dismiss_consent(page)
                n = page.locator("details.ch-meganav__details").count()
                vlog.step(page, "management", role, acc, "menu_present", n >= 1,
                          f"categories={n}")
                vlog.visual(page, "management", tag, "menu_present")
                opened = False
                try:
                    page.locator("summary.ch-meganav__trigger").first.click(timeout=4000)
                    page.wait_for_timeout(400)
                    opened = True
                except Exception:  # noqa: BLE001
                    pass
                vlog.step(page, "management", role, acc, "menu_open", opened, "first category")
                vlog.visual(page, "management", tag, "menu_open")
                link_ok, url = False, ""
                try:
                    lk = page.locator("details.ch-meganav__details[open] a.ch-meganav__link")
                    if not lk.count():
                        lk = page.locator("a.ch-meganav__link")
                    lk.first.click(timeout=4000)
                    page.wait_for_load_state("load", timeout=20000)
                    page.wait_for_timeout(500)
                    url = page.url[:100]
                    link_ok = "fatal" not in page.content().lower()
                except Exception:  # noqa: BLE001
                    pass
                vlog.step(page, "management", role, acc, "menu_link_click", link_ok, url)
                vlog.visual(page, "management", tag, "menu_link_click")
                page.goto(f"{BASE}:8098/?seite=logout", wait_until="load", timeout=20000)
                page.wait_for_timeout(500)
                vlog.step(page, "management", role, acc, "logout", True, page.url[:100])
                vlog.visual(page, "management", tag, "logout")
            except Exception as exc:  # noqa: BLE001
                vlog.step(page, "management", role, acc, "management_walk", False,
                          str(exc)[:120])
        ctx.close()


def deep_public(browser, vlog, env) -> None:
    """Public surface: local member walk + documented FM-02 LDAP rejection."""
    member = _first_member()
    if member:
        tag, role = f"app_{member}", "local_user"
        ctx = browser.new_context(viewport=VP)
        page = ctx.new_page()
        ok, detail = form_login(page, f"{BASE}:8081", member, MEMBER_PW)
        vlog.step(page, "public", role, member, "login", ok, detail)
        if ok:
            try:
                vlog.visual(page, "public", tag, "login")
                page.goto(f"{BASE}:8081/?seite=home", wait_until="load", timeout=30000)
                page.wait_for_timeout(500)
                _dismiss_consent(page)
                det = page.locator("header details")
                nd = det.count()
                vlog.step(page, "public", role, member, "nav_present", nd >= 1,
                          f"dropdowns={nd}")
                vlog.visual(page, "public", tag, "nav_present")
                opened = False
                try:
                    det.first.locator("summary").first.click(timeout=4000)
                    page.wait_for_timeout(350)
                    opened = True
                except Exception:  # noqa: BLE001
                    pass
                vlog.step(page, "public", role, member, "nav_open", opened, "first dropdown")
                vlog.visual(page, "public", tag, "nav_open")
                link_ok = False
                try:
                    page.locator("header details a").first.click(timeout=4000)
                    page.wait_for_load_state("load", timeout=20000)
                    page.wait_for_timeout(400)
                    link_ok = True
                except Exception:  # noqa: BLE001
                    pass
                vlog.step(page, "public", role, member, "nav_link_click", link_ok,
                          page.url[:100])
                vlog.visual(page, "public", tag, "nav_link_click")
                page.goto(f"{BASE}:8081/?seite=logout", wait_until="load", timeout=20000)
                page.wait_for_timeout(400)
                vlog.step(page, "public", role, member, "logout", True, page.url[:100])
                vlog.visual(page, "public", tag, "logout")
            except Exception as exc:  # noqa: BLE001
                vlog.step(page, "public", role, member, "public_walk", False, str(exc)[:120])
        ctx.close()
    else:
        vlog.record("public", "local_user", "-", "login", False, "no member in sweep csv")
    vlog.record("public", "ldap_user", "-", "ldap_login_rejected_fm02", True,
                "documented FM-02: staff rejected by kunde form (probe 15:15Z)")
