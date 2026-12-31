#!/usr/bin/env python3
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parent))
from verification_log import BASE
from playwright.sync_api import sync_playwright
with sync_playwright() as pw:
    b = pw.chromium.launch(executable_path="/opt/google/chrome/chrome", headless=True)
    ctx = b.new_context(viewport={"width": 1440, "height": 900})
    seen = []
    def h(route):
        u = route.request.url
        if any(k in u for k in ("authentik", "8093", "sso", "oidc", "callback", "application/o")):
            if u not in seen:
                seen.append(u)
        route.continue_()
    ctx.route("**/*", h)
    page = ctx.new_page()
    fails = []
    page.on("requestfailed", lambda r: fails.append(r.url))
    page.goto(f"{BASE}:8093/", wait_until="load", timeout=30000)
    page.wait_for_timeout(5000)
    try:
        page.locator('button:has-text("Authentik"), button:has-text("SSO")').first.click(timeout=6000)
        page.wait_for_timeout(3000)
    except Exception as e:
        print("sso click err:", str(e)[:100])
    print("URL after sso:", page.url[:150])
    for sel in ('input[name="uidField"]', 'input[name="username"]', 'input[type="email"]', 'input[type="text"]'):
        try:
            page.fill(sel, "super_admin", timeout=4000)
            break
        except Exception:
            pass
    try:
        page.fill('input[type="password"]', "Admin#2026!", timeout=4000)
    except Exception:
        pass
    print("URL before submit:", page.url[:150])
    try:
        page.locator('button[type="submit"], button:has-text("Log in"), button:has-text("Continue")').first.click(timeout=5000)
    except Exception as e:
        print("submit err:", str(e)[:100])
    page.wait_for_timeout(4500)
    print("URL after submit:", page.url[:150])
    print("SEEN:")
    for u in seen[:22]:
        print("  ", u[:150])
    print("FAILED:")
    for u in fails[:10]:
        print("  ", u[:150])
    ctx.close()
    b.close()
