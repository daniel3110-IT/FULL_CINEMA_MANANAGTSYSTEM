#!/usr/bin/env python3
"""Phase I/II automated browser audit + screenshot runner (Playwright/Chromium).

Run on the HOST with the audit venv (never an app dependency):
  dev_and_test/.venv_audit/bin/python scripts/audit_e2e_screenshots.py --pass A --out output_test

Pass A = sim bundles OFF, Pass B = sim bundles RUNNING. Reused in Phase II.
"""
from __future__ import annotations

import argparse
import csv
import http.cookiejar
import json
import re
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
import audit_e2e_routes as R  # noqa: E402

CHROME = "/opt/google/chrome/chrome"
BASE = "http://127.0.0.1"

def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")

def http_login(base: str, login: str, password: str, rolle: str = "kunde"):
    """Stdlib form login -> (ok, detail, opener); never raises."""
    jar = http.cookiejar.CookieJar()
    op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
    try:
        html = op.open(base + "/?seite=login", timeout=20).read().decode("utf-8", "ignore")
    except Exception as exc:  # noqa: BLE001
        return False, f"GET login failed: {exc}", op
    m = re.search(r'name="csrf_token"\s+value="([^"]+)"', html)
    token = m.group(1) if m else ""
    data = urllib.parse.urlencode({"csrf_token": token, "rolle": rolle,
                                   "email": login, "passwort": password}).encode()
    req = urllib.request.Request(base + "/?seite=login", data=data)
    try:
        out = op.open(req, timeout=20).read().decode("utf-8", "ignore")
    except Exception as exc:  # noqa: BLE001
        return False, f"POST login failed: {exc}", op
    blocked = ('name="passwort"' in out) and ("abmelden" not in out.lower())
    return (not blocked), ("logged_in" if not blocked else "login_form_still_present"), op

def http_status(op, url: str) -> int:
    try:
        with op.open(url, timeout=20) as resp:
            return int(getattr(resp, "status", 200))
    except urllib.error.HTTPError as err:
        return int(err.code)
    except Exception:  # noqa: BLE001
        return -1

def load_accounts(inv_dir: Path):
    """Return [(channel, login, password)] from inventory CSVs + DB dump if present."""
    rows = []
    acc_csv = inv_dir / "accounts.csv"
    if acc_csv.exists():
        with acc_csv.open(encoding="utf-8") as fh:
            for row in csv.DictReader(fh):
                rows.append((row["channel"], row["login"], row["password"]))
    db_csv = inv_dir / "db_users.csv"
    if db_csv.exists():
        with db_csv.open(encoding="utf-8") as fh:
            for row in csv.DictReader(fh):
                login = (row.get("login") or "").strip()
                if login:
                    rows.append(("db", login, "Kunde#2026x"))
    seen, out = set(), []
    for ch, lg, pw in rows:
        key = (ch, lg.lower())
        if key in seen or "<" in lg:
            continue
        seen.add(key)
        out.append((ch, lg, pw))
    return out

def run_auth_sweep(base: str, rolle: str, bucket: str, items, logs_dir: Path) -> None:
    """Positive login sweep per bucket; stops after 12 fails (IP lockout budget 20/15min)."""
    target = logs_dir / f"auth_sweep_{bucket}.csv"
    fails = 0
    with target.open("w", newline="", encoding="utf-8") as fh:
        w = csv.writer(fh)
        w.writerow(["login", "ok", "detail", "ts"])
        for lg, pw in items:
            if fails > 12:
                w.writerow([lg, "skipped", "lockout_guard_stop", now_iso()])
                continue
            ok, detail, _ = http_login(base, lg, pw, rolle)
            if not ok:
                fails += 1
            w.writerow([lg, ok, detail, now_iso()])

def sweep_buckets(inv_dir: Path):
    buckets = {"ldap": [], "app": [], "db": [], "synthetic": []}
    for ch, lg, pw in load_accounts(inv_dir):
        if ch in buckets:
            buckets[ch].append((lg, pw))
    return buckets

def run_rbac_probes(logs_dir: Path) -> None:
    """Authenticated forbidden-route probes: verdict 'denied' for 3xx/401/403/404."""
    target = logs_dir / "rbac_negative.csv"
    with target.open("w", newline="", encoding="utf-8") as fh:
        w = csv.writer(fh)
        w.writerow(["persona", "surface", "route", "status", "verdict", "ts"])
        for persona, surface, routes in R.RBAC_PROBES:
            base = f"{BASE}:{R.SURFACES[surface]['port']}"
            p = R.PERSONAS[persona]
            ok, _detail, op = http_login(base, p["login"], p["password"], "mitarbeiter")
            for route in routes:
                code = http_status(op, f"{base}/?seite={route}") if ok else -2
                if code == -2:
                    verdict = "login_rejected_no_access"
                else:
                    verdict = "denied" if code in (301, 302, 303, 401, 403, 404) else "ALLOWED"
                w.writerow([persona, surface, route, code, verdict, now_iso()])

def run_negative_logins(base: str, logs_dir: Path) -> None:
    """Wrong-password + anonymous probes — run LAST (IP lockout budget is 20/15min)."""
    target = logs_dir / "auth_negative.csv"
    with target.open("w", newline="", encoding="utf-8") as fh:
        w = csv.writer(fh)
        w.writerow(["case", "ok", "detail", "ts"])
        for login in ("test@example.org", "qa01", "super_admin"):
            ok, detail, _ = http_login(base, login, "DEFINITELY-WRONG-PW")
            w.writerow([f"wrong_password:{login}", ok, detail, now_iso()])
        code = http_status(urllib.request.build_opener(), base + "/?seite=admin_system")
        w.writerow(["anonymous:admin_system", code, "anonymous status", now_iso()])

def probe_sims(logs_dir: Path) -> None:
    target = logs_dir / "sim_probe.csv"
    op = urllib.request.build_opener()
    with target.open("w", newline="", encoding="utf-8") as fh:
        w = csv.writer(fh)
        w.writerow(["port", "kind", "status", "ts"])
        for port in R.SIM_HEALTH_PORTS:
            w.writerow([port, "health", http_status(op, f"{BASE}:{port}/"), now_iso()])
        for port in R.SIM_FUNCTION_PORTS:
            w.writerow([port, "function", http_status(op, f"{BASE}:{port}/"), now_iso()])

def browser_login(page, base: str, persona) -> bool:
    """DOM login (username first, then email fallback); True when the login form is gone."""
    for ident in [persona["login"], persona.get("email", "")]:
        if not ident:
            continue
        page.goto(base + "/?seite=login", wait_until="load", timeout=30000)
        page.fill('input[name="email"]', ident)
        page.fill('input[name="passwort"]', persona["password"])
        page.click('button[type="submit"]')
        try: page.wait_for_load_state("load", timeout=20000)
        except Exception:  # noqa: BLE001
            pass
        body = page.content()
        if ('name="passwort"' not in body) or ("abmelden" in body.lower()):
            return True
    return False

PERF_JS = """() => {
  const n = performance.getEntriesByType('navigation')[0] || {};
  return {ttfb: Math.round(n.responseStart || 0), dcl: Math.round(n.domContentLoadedEventEnd || 0),
          load: Math.round(n.loadEventEnd || 0), sw: document.documentElement.scrollWidth,
          iw: window.innerWidth, details: document.querySelectorAll('details').length,
          tabs: document.querySelectorAll('[role=tab]').length};
}"""

def capture_pass(browser, args, out_root: Path, logs_dir: Path) -> None:
    """Screenshots + DOM dumps + perf/overflow/console/network capture per plan."""
    shots_root = out_root / "pruefungmanagmnetseite" / args.pass_id
    dom_dir = logs_dir / "dom"
    dom_dir.mkdir(parents=True, exist_ok=True)
    caps = (logs_dir / "captures.csv").open("w", newline="", encoding="utf-8")
    capw = csv.writer(caps)
    capw.writerow(["ts", "surface", "persona", "route", "viewport", "url", "status", "wall_ms",
                   "ttfb", "dcl", "load", "details", "tabs", "overflow", "shot"])
    errf = (logs_dir / "console_errors.log").open("w", encoding="utf-8")
    failf = (logs_dir / "failed_requests.csv").open("w", newline="", encoding="utf-8")
    failw = csv.writer(failf)
    failw.writerow(["ts", "surface", "persona", "route", "vp", "status", "url"])
    ctx_cache = {}
    for surface, persona, routes, vps, tag in R.CAPTURE_PLAN:
        if args.surface and surface != args.surface:
            continue
        base = f"{BASE}:{R.SURFACES[surface]['port']}"
        for vp in vps:
            key = (surface, persona, vp)
            if key not in ctx_cache:
                v = R.VIEWPORTS[vp]
                ctx = browser.new_context(viewport={"width": v["w"], "height": v["h"]},
                                          device_scale_factor=v["dpr"], has_touch=v["touch"])
                pg = ctx.new_page()
                cur = {"route": "-"}
                pg.on("console", lambda m, c=cur: errf.write(
                    f"{now_iso()}|console|{m.type}|{c['route']}|{m.text[:200]}\n") if m.type == "error" else None)
                pg.on("pageerror", lambda e, c=cur: errf.write(
                    f"{now_iso()}|pageerror|{c['route']}|{str(e)[:200]}\n"))
                pg.on("requestfailed", lambda r, c=cur: failw.writerow(
                    [now_iso(), surface, persona or "anon", c["route"], vp, "FAILED", r.url]))
                pg.on("response", lambda r, c=cur: failw.writerow(
                    [now_iso(), surface, persona or "anon", c["route"], vp, r.status, r.url]) if r.status >= 400 else None)
                if persona:
                    ok = browser_login(pg, base, R.PERSONAS[persona])
                    errf.write(f"{now_iso()}|auth|{persona}|browser_login|ok={ok}\n")
                ctx_cache[key] = (ctx, pg, cur)
            ctx, pg, cur = ctx_cache[key]
            pdir = shots_root / surface / (persona or "anon")
            pdir.mkdir(parents=True, exist_ok=True)
            for route in routes:
                cur["route"] = route
                url = f"{base}/?seite={route}"
                t0 = time.time()
                try:
                    resp = pg.goto(url, wait_until="load", timeout=30000)
                    status = resp.status if resp else -1
                except Exception as exc:  # noqa: BLE001
                    status = -1
                    errf.write(f"{now_iso()}|goto_failed|{route}|{str(exc)[:160]}\n")
                pg.wait_for_timeout(450)
                wall = int((time.time() - t0) * 1000)
                try:
                    perf = pg.evaluate(PERF_JS)
                except Exception:  # noqa: BLE001
                    perf = {"ttfb": -1, "dcl": -1, "load": -1, "sw": 0, "iw": 0, "details": -1, "tabs": -1}
                shot = pdir / f"{route}__{R.VIEWPORTS[vp]['label']}.png"
                if not args.skip_screens:
                    try:
                        pg.screenshot(path=str(shot), full_page=True)
                    except Exception as exc:  # noqa: BLE001
                        errf.write(f"{now_iso()}|screenshot_failed|{route}|{str(exc)[:160]}\n")
                if vp == "V1":
                    try:
                        (dom_dir / f"{surface}__{persona or 'anon'}__{route}__V1.html").write_text(
                            pg.content(), encoding="utf-8")
                    except Exception:  # noqa: BLE001
                        pass
                overflow = max(0, int(perf.get("sw", 0)) - int(perf.get("iw", 0)))
                capw.writerow([now_iso(), surface, persona or "anon", route, vp, url, status, wall,
                               perf.get("ttfb"), perf.get("dcl"), perf.get("load"),
                               perf.get("details"), perf.get("tabs"), overflow,
                               shot.name if not args.skip_screens else ""])
                caps.flush()
    caps.close()
    errf.close()
    failf.close()

def capture_third_party(browser, args, out_root: Path, logs_dir: Path) -> None:
    """Landing-page captures for the third-party web UIs (best effort)."""
    shots = out_root / "pruefungmanagmnetseite" / args.pass_id / "thirdparty"
    shots.mkdir(parents=True, exist_ok=True)
    out = (logs_dir / "third_party.csv").open("w", newline="", encoding="utf-8")
    w = csv.writer(out)
    w.writerow(["name", "port", "url", "status", "title", "shot", "ts"])
    ctx = browser.new_context(viewport={"width": 1920, "height": 1080})
    pg = ctx.new_page()
    for item in R.THIRD_PARTY:
        if args.surface and args.surface not in ("thirdparty", item["name"]):
            continue
        url = f"{BASE}:{item['port']}/"
        try:
            resp = pg.goto(url, wait_until="load", timeout=30000)
            status = resp.status if resp else -1
        except Exception:  # noqa: BLE001
            status = -1
        pg.wait_for_timeout(800)
        shot = shots / f"{item['name']}__landing__V1.png"
        try:
            pg.screenshot(path=str(shot), full_page=True)
        except Exception:  # noqa: BLE001
            pass
        try:
            title = pg.title()[:80]
        except Exception:  # noqa: BLE001
            title = ""
        w.writerow([item["name"], item["port"], url, status, title, shot.name, now_iso()])
        if item["name"] == "nextcloud":
            try:
                pg.fill("#user", item.get("user", ""))
                pg.fill("#password", item.get("password", ""))
                pg.keyboard.press("Enter")
                pg.wait_for_timeout(2500)
                pg.screenshot(path=str(shots / "nextcloud__after_login__V1.png"), full_page=True)
            except Exception:  # noqa: BLE001
                pass
    out.close()
    ctx.close()

def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--pass", dest="pass_id", default="A", choices=["A", "B"])
    ap.add_argument("--out", default="output_test")
    ap.add_argument("--surface", default="")
    ap.add_argument("--skip-screens", action="store_true")
    ap.add_argument("--skip-browser", action="store_true")
    ap.add_argument("--skip-auth-sweep", action="store_true")
    ap.add_argument("--sweep-bucket", default="", choices=["", "ldap", "app", "db", "synthetic"])
    args = ap.parse_args()

    out_root = Path(args.out)
    logs_dir = out_root / "logs" / args.pass_id
    logs_dir.mkdir(parents=True, exist_ok=True)
    inv_dir = out_root / "logs" / "inventory"

    if args.sweep_bucket:
        b = sweep_buckets(inv_dir)
        if args.sweep_bucket == "ldap":
            run_auth_sweep(f"{BASE}:8098", "mitarbeiter", "ldap", b["ldap"], logs_dir)
        else:
            run_auth_sweep(f"{BASE}:8081", "kunde", args.sweep_bucket, b[args.sweep_bucket], logs_dir)
        print("DONE bucket", args.sweep_bucket, flush=True)
        return 0

    print("sim probe ...", flush=True)
    probe_sims(logs_dir)

    if not args.skip_auth_sweep:
        b = sweep_buckets(inv_dir)
        print("auth sweep ldap (8098/mitarbeiter) ...", flush=True)
        run_auth_sweep(f"{BASE}:8098", "mitarbeiter", "ldap", b["ldap"], logs_dir)
        print("auth sweep app/db/synthetic (8081/kunde) ...", flush=True)
        run_auth_sweep(f"{BASE}:8081", "kunde", "app", b["app"], logs_dir)
        run_auth_sweep(f"{BASE}:8081", "kunde", "db", b["db"], logs_dir)
        run_auth_sweep(f"{BASE}:8081", "kunde", "synthetic", b["synthetic"][:3], logs_dir)

    if not args.skip_browser:
        from playwright.sync_api import sync_playwright
        with sync_playwright() as pw:
            browser = pw.chromium.launch(executable_path=CHROME, headless=True)
            print("capture pass", args.pass_id, flush=True)
            capture_pass(browser, args, out_root, logs_dir)
            capture_third_party(browser, args, out_root, logs_dir)
            browser.close()

    print("rbac probes ...", flush=True)
    run_rbac_probes(logs_dir)
    run_negative_logins(f"{BASE}:8081", logs_dir)
    print("DONE pass", args.pass_id, flush=True)
    return 0
if __name__ == "__main__":
    raise SystemExit(main())

