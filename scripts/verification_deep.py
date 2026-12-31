#!/usr/bin/env python3
"""Deep smoke + visual audit (reference accounts only; FAIL shots always, click shots reference-only)."""
from __future__ import annotations

import re
from verification_log import VLog, form_login, nc_login

BASE = "http://127.0.0.1"
INBASE = "http://localhost:8093"
ADMIN_PW, STAFF_PW = "Admin#2026!", "Staff#2026x"
VP = {"width": 1440, "height": 900}

def deep_pos(browser, vlog: VLog, env: dict) -> None:
    for atype, acc, pw in (("app", "super_admin", ADMIN_PW), ("ldap", "emp001", STAFF_PW)):
        tag, role = f"{atype}_{acc}", f"{atype}_user"
        ctx = browser.new_context(viewport=VP)
        page = ctx.new_page()
        ok, detail = form_login(page, f"{BASE}:8099", acc, pw)
        vlog.step(page, "pos", role, acc, "login", ok, detail)
        if ok:
            try:
                vlog.visual(page, "pos", tag, "login")
                page.goto(f"{BASE}:8099/?seite=admin_pos", wait_until="load", timeout=30000)
                page.wait_for_timeout(700)
                tabs = page.locator("[data-pos-station]")
                n = tabs.count()
                vlog.step(page, "pos", role, acc, "pos_overview", n >= 1, f"stations={n}")
                vlog.visual(page, "pos", tag, "pos_overview")
                added, cart = False, 0
                for i in range(n):
                    try:
                        tabs.nth(i).click(timeout=3000)
                        page.wait_for_timeout(350)
                    except Exception:  # noqa: BLE001
                        continue
                    key = tabs.nth(i).get_attribute("data-pos-station") or f"s{i}"
                    vlog.visual(page, "pos", tag, f"station_{i:02d}_{key}")
                    if not added:
                        for sel in (".ch-pos-snack__add", ".ch-pos-bartile",
                                    ".ch-pos-merchcard", ".ch-pos-eventtile"):
                            loc = page.locator(sel)
                            try:
                                if loc.count() and loc.first.is_visible():
                                    loc.first.click(timeout=2500)
                                    page.wait_for_timeout(400)
                                    added = True
                                    break
                            except Exception:  # noqa: BLE001
                                continue
                    cart = page.locator(".ch-pos-cart__item").count()
                vlog.step(page, "pos", role, acc, "add_item", added, f"cart_items={cart}")
                if cart > 0:
                    vlog.visual(page, "pos", tag, "add_item")
                    vlog.visual(page, "pos", tag, "cart_filled")
                vlog.step(page, "pos", role, acc, "cart_state", cart > 0, f"cart_items={cart}")
                vlog.visual(page, "pos", tag, "cart_state")
                try:
                    page.locator("[data-pos-clear]").first.click(timeout=3000)
                    page.wait_for_timeout(400)
                    left = page.locator(".ch-pos-cart__item").count()
                    vlog.step(page, "pos", role, acc, "cart_reset", left == 0,
                              f"cart_items={left}")
                    vlog.visual(page, "pos", tag, "cart_reset")
                except Exception as exc:  # noqa: BLE001
                    vlog.step(page, "pos", role, acc, "cart_reset", False, str(exc)[:120])
                page.goto(f"{BASE}:8099/?seite=logout", wait_until="load", timeout=20000)
                page.wait_for_timeout(400)
                vlog.visual(page, "pos", tag, "logout")
            except Exception as exc:  # noqa: BLE001
                vlog.step(page, "pos", role, acc, "pos_walk", False, str(exc)[:120])
        ctx.close()

def ctrl_ldap_ref(browser):
    """Pick the first LDAP account that actually has CinemaControl access (RBAC probe)."""
    for cand in ("qa01", "qa02", "emp001"):
        ctx = browser.new_context(viewport=VP)
        page = ctx.new_page()
        try:
            ok, _ = form_login(page, f"{BASE}:8100", cand, STAFF_PW)
            if ok:
                page.goto(f"{BASE}:8100/?seite=cinema_control", wait_until="load",
                          timeout=30000)
                page.wait_for_timeout(600)
                if page.locator(".ch-cc-tile[data-hall]").count() >= 10:
                    ctx.close()
                    return cand
        except Exception:  # noqa: BLE001
            pass
        ctx.close()
    return None

def deep_control(browser, vlog: VLog, env: dict) -> None:
    refs = [("app", "super_admin", ADMIN_PW)]
    lref = ctrl_ldap_ref(browser)
    if lref:
        refs.append(("ldap", lref, STAFF_PW))
    else:
        vlog.record("control", "ldap_user", "-", "ldap_ref_access", False,
                    "no LDAP account with control access (qa01/qa02/emp001 probed = 403)")
    for atype, acc, pw in refs:
        tag, role = f"{atype}_{acc}", f"{atype}_user"
        ctx = browser.new_context(viewport=VP)
        page = ctx.new_page()
        ok, detail = form_login(page, f"{BASE}:8100", acc, pw)
        vlog.step(page, "control", role, acc, "login", ok, detail)
        if ok:
            try:
                vlog.visual(page, "control", tag, "login")
                page.goto(f"{BASE}:8100/?seite=cinema_control", wait_until="load",
                          timeout=30000)
                page.wait_for_timeout(800)
                tiles = page.locator(".ch-cc-tile[data-hall]").count()
                vlog.step(page, "control", role, acc, "showtime_overview", tiles >= 10,
                          f"hall_tiles={tiles}")
                vlog.visual(page, "control", tag, "showtime_overview")
                quick = page.locator("[data-cc-quick-hall]")
                qn = quick.count()
                clicked = False
                try:
                    quick.nth(1).click(timeout=3000)
                    page.wait_for_timeout(400)
                    clicked = True
                except Exception:  # noqa: BLE001
                    pass
                vlog.step(page, "control", role, acc, "hall_filter_click", clicked,
                          f"quick_filters={qn}")
                vlog.visual(page, "control", tag, "hall_filter_click")
                body = page.content().lower()
                errs = any(t in body for t in ("fatal error", "parse error", "uncaught"))
                vlog.step(page, "control", role, acc, "status_indicators",
                          qn >= 10 and not errs, f"quick_filters={qn} php_errors={errs}")
                vlog.visual(page, "control", tag, "status_indicators")
                page.goto(f"{BASE}:8100/?seite=logout", wait_until="load", timeout=20000)
                page.wait_for_timeout(400)
                vlog.visual(page, "control", tag, "logout")
            except Exception as exc:  # noqa: BLE001
                vlog.step(page, "control", role, acc, "control_walk", False, str(exc)[:120])
        ctx.close()

def nc_probe(browser, vlog: VLog, atype: str, uid: str, pw: str) -> None:
    """Nextcloud reference walk: login -> Files -> Calendar + Contacts -> logout."""
    tag, role = f"{atype}_{uid}", f"{atype}_user"
    ctx = browser.new_context(viewport=VP)
    page = ctx.new_page()
    ok, detail = nc_login(page, uid, pw)
    vlog.step(page, "nextcloud", role, uid, "auth_login", ok, detail)
    if ok:
        vlog.visual(page, "nextcloud", tag, "auth_login")
        for step, path in (("files_app", "/apps/files/"), ("calendar_app", "/apps/calendar/"),
                           ("contacts_app", "/apps/contacts/")):
            try:
                resp = page.goto(f"{BASE}:8080{path}", wait_until="load", timeout=30000)
                page.wait_for_timeout(900)
                body = page.content().lower()
                errs = any(t in body for t in ("internal server error", "fatal error"))
                rows = 0
                if step == "files_app":
                    rows = page.locator("#app-content tbody tr, [data-cy-files-list] tr, "
                                        ".files-list tbody tr").count()
                vlog.step(page, "nextcloud", role, uid, step,
                          resp.status < 400 and not errs,
                          f"status={resp.status} rows={rows}")
                vlog.visual(page, "nextcloud", tag, step)
            except Exception as exc:  # noqa: BLE001
                vlog.step(page, "nextcloud", role, uid, step, False, str(exc)[:120])
        try:
            page.goto(f"{BASE}:8080/logout", wait_until="load", timeout=20000)
            page.wait_for_timeout(600)
            btn = page.locator("button:has-text('Log'), a:has-text('Log')").first
            if btn.count():
                btn.click(timeout=2500)
                page.wait_for_timeout(800)
            vlog.visual(page, "nextcloud", tag, "logout")
        except Exception:  # noqa: BLE001
            pass
    ctx.close()

def deep_nextcloud(browser, vlog: VLog, env: dict) -> None:
    nc_probe(browser, vlog, "ldap", "super_admin", ADMIN_PW)
    local_uid = env.get("NEXTCLOUD_ADMIN_USER", "")
    local_pw = env.get("NEXTCLOUD_ADMIN_PASS", "")
    if local_uid and local_pw:
        nc_probe(browser, vlog, "app", local_uid, local_pw)
    else:
        vlog.record("nextcloud", "app_user", "-", "auth_login", False, "no local creds in env")

def deep_dolibarr(browser, vlog: VLog, env: dict) -> None:
    """Login -> CRM(third-parties)/Invoices/Products -> data table rows render."""
    user = env.get("DOLIBARR_ADMIN_LOGIN", "admin") or "admin"
    pw = env.get("DOLIBARR_ADMIN_PASSWORD", "dolibarr") or "dolibarr"
    tag = f"app_{user}"
    ctx = browser.new_context(viewport=VP)
    page = ctx.new_page()
    okd, detail = False, ""
    try:
        page.goto(f"{BASE}:8092/index.php", wait_until="load", timeout=30000)
        page.fill('input[name="username"]', user)
        page.fill('input[name="password"]', pw)
        page.click('input[type="submit"], button[type="submit"]')
        page.wait_for_load_state("load", timeout=20000)
        page.wait_for_timeout(1200)
        body = page.content()
        okd = ('name="password"' not in body) or ("logout" in body.lower())
        detail = page.url[:120]
    except Exception as exc:  # noqa: BLE001
        detail = str(exc)[:120]
    vlog.step(page, "dolibarr", "app_user", user, "login", okd, detail)
    if okd:
        vlog.visual(page, "dolibarr", tag, "login")
        for step, path in (("thirdparties", "/societe/list.php"),
                           ("invoices", "/compta/facture/list.php"),
                           ("products", "/product/list.php")):
            try:
                resp = page.goto(f"{BASE}:8092{path}", wait_until="load", timeout=30000)
                page.wait_for_timeout(600)
                rows = page.locator("table.liste tr.oddeven, table.liste tbody tr").count()
                vlog.step(page, "dolibarr", "app_user", user, step,
                          resp.status < 400 and rows > 0, f"status={resp.status} rows={rows}")
                vlog.visual(page, "dolibarr", tag, step)
            except Exception as exc:  # noqa: BLE001
                vlog.step(page, "dolibarr", "app_user", user, step, False, str(exc)[:120])
        try:
            page.goto(f"{BASE}:8092/index.php?logout=1", wait_until="load", timeout=20000)
            page.wait_for_timeout(500)
            vlog.visual(page, "dolibarr", tag, "logout")
        except Exception:  # noqa: BLE001
            pass
    ctx.close()

def deep_invoiceninja(browser, vlog: VLog, env: dict) -> None:
    """OIDC login -> client list -> open invoice -> PDF preview HTTP 200 (reference acct)."""
    acc, role = "sso_super_admin", "admin"
    tag = f"idp_{acc}"
    ctx = browser.new_context(viewport=VP)
    page = ctx.new_page()
    try:
        page.goto(f"{INBASE}/", wait_until="load", timeout=30000)
        page.wait_for_timeout(5000)
        vlog.visual(page, "invoiceninja", tag, "login_screen")
        try:
            page.locator('button:has-text("Authentik"), button:has-text("SSO")').first.click(
                timeout=6000)
            page.wait_for_timeout(3000)
        except Exception:  # noqa: BLE001
            pass
        vlog.visual(page, "invoiceninja", tag, "oidc_authentik_form")
        filled_once = False
        for _ in range(6):
            for sel, val in (('input[name="uidField"]', acc), ('input[name="username"]', acc),
                             ('input[name="email"]', acc),
                             ('input[name="password"]', ADMIN_PW)):
                loc = page.locator(sel)
                try:
                    if loc.count() and loc.first.is_visible():
                        loc.first.fill(val, timeout=3000)
                        filled_once = True
                except Exception:  # noqa: BLE001
                    continue
            try:
                btn = page.locator('button[type="submit"]:visible, '
                                   'button:has-text("Continue"):visible, '
                                   'button:has-text("Log in"):visible').first
                if btn.count():
                    btn.click(timeout=3000)
            except Exception:  # noqa: BLE001
                pass
            page.wait_for_timeout(2200)
            if "authentik" not in page.url and "localhost:8093" in page.url:
                break
        if filled_once:
            vlog.visual(page, "invoiceninja", tag, "oidc_login_filled")
        body_txt = ""
        try:
            body_txt = page.content().lower()
        except Exception:  # noqa: BLE001
            pass
        bad = ("invalid password" in body_txt) or ("verweigert" in body_txt)
        landed = (not bad) and all(t not in page.url for t in ("authentik", "/login",
                                                              "chrome-error", "/if/flow"))
        det = ("authentik: invalid password / unknown user (no LDAP source provisioned)"
               if bad else page.url[:120])
        vlog.step(page, "invoiceninja", role, acc, "login_oidc", landed, det)
        if landed:
            vlog.visual(page, "invoiceninja", tag, "login_oidc")
            resp = page.goto(f"{INBASE}/clients", wait_until="load", timeout=30000)
            page.wait_for_timeout(700)
            vlog.step(page, "invoiceninja", role, acc, "client_list", resp.status < 400,
                      f"status={resp.status}")
            vlog.visual(page, "invoiceninja", tag, "client_list")
            resp = page.goto(f"{INBASE}/invoices", wait_until="load", timeout=30000)
            try:
                page.wait_for_load_state("networkidle", timeout=15000)
            except Exception:  # noqa: BLE001
                pass
            page.wait_for_timeout(1200)
            links = page.eval_on_selector_all(
                'a[href*="/invoices/"][href*="/edit"]',
                "els => els.map(e => e.getAttribute('href'))") or []
            if not links:
                links = [h for h in page.eval_on_selector_all(
                    'a[href*="/invoices/"]',
                    "els => els.map(e => e.getAttribute('href'))") or []
                    if h and h.rstrip("/") != "/invoices" and "/new" not in h]
            vlog.step(page, "invoiceninja", role, acc, "invoice_list",
                      resp.status < 400 and bool(links),
                      f"status={resp.status} links={len(links)}")
            vlog.visual(page, "invoiceninja", tag, "invoice_list")
            if links:
                href = links[0]
                page.goto(href if href.startswith("http") else f"{INBASE}{href}",
                          wait_until="load", timeout=30000)
                page.wait_for_timeout(700)
                vlog.visual(page, "invoiceninja", tag, "open_invoice")
                m = re.search(r"/invoices/([A-Za-z0-9]+)", page.url)
                vlog.step(page, "invoiceninja", role, acc, "open_invoice", bool(m),
                          page.url[:120])
                if m:
                    iid = m.group(1)
                    cands = []
                    try:
                        l2 = page.locator('a[href*="pdf"], a:has-text("PDF")').first
                        href2 = l2.get_attribute("href")
                        if href2:
                            cands.append(href2 if href2.startswith("http")
                                         else f"{INBASE}{href2}")
                    except Exception:  # noqa: BLE001
                        pass
                    cands += [f"{INBASE}/invoices/{iid}/download",
                              f"{INBASE}/invoices/{iid}/download?inline=1"]
                    status_pdf = 0
                    for u in cands:
                        try:
                            r = page.request.get(u, max_redirects=5, timeout=15000)
                            status_pdf = r.status
                            if r.status == 200:
                                break
                        except Exception:  # noqa: BLE001
                            continue
                    vlog.step(page, "invoiceninja", role, acc, "pdf_preview",
                              status_pdf == 200, f"status={status_pdf}")
                    vlog.visual(page, "invoiceninja", tag, "pdf_preview")
            try:
                page.goto(f"{INBASE}/logout", wait_until="load", timeout=20000)
                page.wait_for_timeout(800)
                vlog.visual(page, "invoiceninja", tag, "logout")
            except Exception:  # noqa: BLE001
                pass
    except Exception as exc:  # noqa: BLE001
        vlog.step(page, "invoiceninja", role, acc, "oidc_flow", False, str(exc)[:120])
    ctx.close()
