#!/usr/bin/env python3
"""Autonomous interaction discovery: enumerate every interactive element per page.

Writes: output_test/interaction_audit/inventory_<system>_<account>.csv.
Read-only: navigates pages and evaluates DOM facts (no clicks, no writes).
"""
from __future__ import annotations

import csv
import sys
import time
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
import audit_lib as L  # noqa: E402
from cdp import CDP  # noqa: E402

ROOT = HERE.parent
OUT = ROOT / "interaction_audit"
OUT.mkdir(exist_ok=True)
CDP_BASE = "http://127.0.0.1:9333"

DISCOVER_JS = r"""(function(){
  function txt(el){ return ((el.innerText||el.value||el.getAttribute('aria-label')||el.title||'')+'').trim().replace(/\s+/g,' ').slice(0,90); }
  var out = {url: location.href, title: (document.title||'').slice(0,120), buttons: [], links: [], inputs: [], selects: [], textareas: [], details: [], tabs: []};
  var seen = {};
  document.querySelectorAll('button, input[type=submit], input[type=button], [role=button]').forEach(function(b){
    var t = txt(b); if (!t) return;
    var k = 'b:'+t; if (seen[k]) return; seen[k]=1;
    out.buttons.push({t: t, type: (b.type||'button'), name: (b.name||''), cls: ((b.className||'')+'').slice(0,50)});
  });
  var ln = 0;
  document.querySelectorAll('a[href]').forEach(function(a){
    if (ln >= 60) return;
    var h = a.getAttribute('href')||'';
    if (h.indexOf('seite=') < 0 && h.indexOf('/index.php') < 0) return;
    out.links.push({t: txt(a), h: h.slice(0,140)}); ln++;
  });
  document.querySelectorAll('input, select, textarea').forEach(function(i){
    var rec = {n: i.name||'', id: i.id||'', ty: (i.type||i.tagName.toLowerCase()), ph: (i.placeholder||'').slice(0,50)};
    if (i.tagName === 'SELECT') { rec.opts = (i.options ? i.options.length : 0); out.selects.push(rec); }
    else if (i.tagName === 'TEXTAREA') out.textareas.push(rec);
    else out.inputs.push(rec);
  });
  document.querySelectorAll('details').forEach(function(d, i){
    var s = d.querySelector('summary');
    out.details.push({i: i, s: s ? txt(s) : ''});
  });
  document.querySelectorAll('[role=tab], .ch-tab, .tab').forEach(function(t){
    var x = txt(t); if (x && out.tabs.indexOf(x) < 0) out.tabs.push(x);
  });
  out.c = {buttons: out.buttons.length, links: out.links.length, inputs: out.inputs.length,
           selects: out.selects.length, textareas: out.textareas.length,
           details: out.details.length, tabs: out.tabs.length,
           forms: document.querySelectorAll('form').length,
           dialogues: document.querySelectorAll('dialog,[role=dialog],.ch-modal').length};
  out.buttons = out.buttons.slice(0, 80);
  out.inputs = out.inputs.slice(0, 60);
  out.selects = out.selects.slice(0, 40);
  out.textareas = out.textareas.slice(0, 20);
  out.details = out.details.slice(0, 60);
  out.tabs = out.tabs.slice(0, 30);
  return out;
})()"""


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def _wait_done(page) -> None:
    for _ in range(40):
        try:
            if page.evaluate("document.readyState") == "complete":
                break
        except Exception:
            pass
        time.sleep(0.2)


def browser_login(page, base: str, account: str) -> None:
    """DOM login via the walkthrough helpers (username, then e-mail fallback)."""
    from run_walkthrough import fill_login_js, SUBMIT_JS
    cred = L.LDAP_ACCOUNTS.get(account) or L.APP_ACCOUNTS.get(account) or {}
    page.navigate(base + "/?seite=login")
    r = page.evaluate(fill_login_js(cred.get("login", account), cred.get("password", "")))
    if isinstance(r, dict) and r.get("ok"):
        page.evaluate(SUBMIT_JS)
        time.sleep(1.0)
        _wait_done(page)
        facts = page.evaluate(
            "(function(){var b=document.body?document.body.innerText.toLowerCase():'';"
            "return {pw:!!document.querySelector('input[name=\"passwort\"]'),"
            "out:b.indexOf('abmelden')>=0||b.indexOf('logout')>=0};})()")
        if not (facts.get("out") or not facts.get("pw")):
            alt = cred.get("email")
            if alt:
                page.navigate(base + "/?seite=login")
                page.evaluate(fill_login_js(alt, cred.get("password", "")))
                page.evaluate(SUBMIT_JS)
                time.sleep(1.0)
                _wait_done(page)


def discover(system: str, account: str, routes: list[str]) -> None:
    csv_path = OUT / f"inventory_{system}_{account}.csv"
    base = f"http://localhost:{L.SYSTEMS[system]['port']}"
    cdp = CDP(CDP_BASE)
    page = cdp.new_page()
    page.set_viewport(1920, 1080)
    rows = []
    try:
        if account != "anon":
            browser_login(page, base, account)
        for route in routes:
            url = f"{base}/?seite={route}"
            try:
                st = page.navigate(url, settle=0.7)
                facts = page.evaluate(DISCOVER_JS) or {}
            except Exception as exc:  # noqa: BLE001
                print("ERR", system, account, route, exc, flush=True)
                continue
            c = facts.get("c", {})
            rows.append({
                "system": system, "account": account, "route": route, "http": st,
                "title": facts.get("title", ""),
                "buttons": c.get("buttons", 0), "links": c.get("links", 0),
                "inputs": c.get("inputs", 0), "selects": c.get("selects", 0),
                "textareas": c.get("textareas", 0), "details": c.get("details", 0),
                "tabs": c.get("tabs", 0), "forms": c.get("forms", 0),
                "dialogs": c.get("dialogues", 0),
                "btn_labels": " | ".join(b.get("t", "") for b in facts.get("buttons", [])[:25]),
                "tab_labels": " | ".join(facts.get("tabs", [])[:15]),
                "detail_labels": " | ".join(d.get("s", "") for d in facts.get("details", [])[:20]),
            })
            print(f"[{system}/{account}] {route}: btn={c.get('buttons',0)} in={c.get('inputs',0)} "
                  f"sel={c.get('selects',0)} det={c.get('details',0)} tab={c.get('tabs',0)}", flush=True)
    finally:
        try:
            page.cmd("Network.clearBrowserCookies")
        except Exception:
            pass
        try:
            page.close()
        except Exception:
            pass
        try:
            cdp.ws.close()
        except Exception:
            pass
    with csv_path.open("w", newline="", encoding="utf-8") as fh:
        w = csv.DictWriter(fh, fieldnames=[
            "system", "account", "route", "http", "title", "buttons", "links", "inputs",
            "selects", "textareas", "details", "tabs", "forms", "dialogs",
            "btn_labels", "tab_labels", "detail_labels"])
        w.writeheader()
        w.writerows(rows)
    print("WROTE", csv_path, len(rows), flush=True)


def main() -> int:
    which = sys.argv[1] if len(sys.argv) > 1 else "all"
    plans = {
        "01_public_web": [("anon", L.PUBLIC_ROUTES), ("Test", L.CUSTOMER_ROUTES)],
        "02_management": [("super_admin", L.ADMIN_ROUTES)],
        "03_pos_kiosk": [("super_admin", ["kiosk", "admin_pos"])],
        "04_cinemacontrol_web": [("super_admin", ["cinema_control"])],
    }
    for sysk, accts in plans.items():
        if which not in ("all", sysk):
            continue
        for acct, routes in accts:
            discover(sysk, acct, routes)
    print("DISCOVERY DONE", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
