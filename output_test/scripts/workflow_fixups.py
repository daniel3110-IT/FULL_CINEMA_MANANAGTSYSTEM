#!/usr/bin/env python3
"""WF fixups: proper login (audit account), maintenance save, header-logout probe."""
from __future__ import annotations

import sys
import time
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
from cdp import CDP  # noqa: E402

ROOT = HERE.parent
OUT = ROOT / "interaction_audit"
SHOTS = OUT / "shots"
MD = OUT / "workflow_fixups.md"
CDP_BASE = "http://127.0.0.1:9333"

rows: list[str] = []


def log(s: str) -> None:
    rows.append(s)
    print(s[:200], flush=True)


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def shot(page, name: str) -> str:
    ok = page.screenshot(str(SHOTS / name), full_page=False)
    return f"shots/{name}" if ok else ""


def wait_done(page) -> None:
    for _ in range(50):
        try:
            if page.evaluate("document.readyState") == "complete":
                break
        except Exception:
            pass
        time.sleep(0.2)


def body_snip(page, n: int = 220) -> str:
    try:
        t = page.evaluate("document.body ? document.body.innerText : ''") or ""
        return t.replace("\n", " ")[:n].replace("|", "/")
    except Exception:
        return ""


def fresh_login(page, base: str, ident: str, pw: str, shot_prefix: str) -> dict:
    """Fill the LOGIN form specifically (form containing input[name=passwort])."""
    page.cmd("Network.clearBrowserCookies")
    page.navigate(base + "/?seite=login", settle=0.8)
    js = ("(function(){var f=document.querySelector('form:has(input[name=passwort])') || "
          "document.querySelector('form input[name=passwort]');"
          "if(f && f.tagName !== 'FORM') f = f.closest('form');"
          "if(!f) return 'no_login_form';"
          "var e=f.querySelector('input[name=email], input[name=benutzername]');"
          "var p=f.querySelector('input[name=passwort]');"
          "{e.value=%s;} {p.value=%s;}"
          "return 'filled';})()" )
    js = js % (repr(ident).replace("'", '"'), repr(pw).replace("'", '"'))
    r = page.evaluate(js)
    if 'input[name=passwort]' in r:
        pass
    log(f"  fill login form: {r}")
    sub = ("(function(){var pw=document.querySelector('input[name=passwort]');"
           "if(!pw) return 'no_pw';var f=pw.closest('form');"
           "var b=f.querySelector('button[type=submit], input[type=submit]');"
           "if(b){b.click();return 'clicked';}f.submit();return 'form_submit';})()")
    res = page.evaluate(sub)
    time.sleep(1.3)
    wait_done(page)
    page.drain()
    facts = page.evaluate(
        "(function(){var b=document.body?document.body.innerText.toLowerCase():'';"
        "return {pw:!!document.querySelector('input[name=\"passwort\"]'),"
        "out:b.indexOf('abmelden')>=0, url:location.href, t:document.title};})()")
    return {"submit": res, "facts": facts, "status": page.last_status()}


def main() -> int:
    MD.write_text("\n".join([
        "# Workflow fixups — corrected selectors",
        "",
        f"> Generated: {now_iso()} · replaces wrong-button submits from workflows.md (WF-02/WF-04)",
        "",
        "| WF | Step | Action | HTTP | Screenshot | Notes |",
        "|---|---:|---|---:|---|---|",
    ]) + "\n", encoding="utf-8")
    rows.clear()

    cdp = CDP(CDP_BASE)
    page = cdp.new_page()
    page.set_viewport(1920, 1080)
    try:
        # ---- WF-02b: clean login with auditkunde2027 ----
        res = fresh_login(page, "http://localhost:8081", "auditkunde2027", "Audit#Kunde2027!", "wf02b")
        f = res["facts"]
        log("| WF-02b | 1 | Clean-session login as auditkunde2027 | " + str(res["status"]) +
            " | " + shot(page, "wf02b_01_after_login.png") + " | url=" + str(f.get("url")) +
            " title=" + str(f.get("t")) + " out=" + str(f.get("out")) + " |")
        page.navigate("http://localhost:8081/?seite=account", settle=0.8)
        log("| WF-02b | 2 | Account page as auditkunde2027 | 200 | " + shot(page, "wf02b_02_account.png") +
            " | " + body_snip(page, 160) + " |")

        # ---- WF-04b: maintenance task with the correct form ----
        page.cmd("Network.clearBrowserCookies")
        from discover_interactions import browser_login as b_login
        b_login(page, "http://localhost:8098", "super_admin")
        page.navigate("http://localhost:8098/?seite=admin_maintenance", settle=0.9)
        js = ("(function(){var f=document.querySelector('form:has(input[name=title])');"
              "if(!f) return 'no_form';"
              "var t=f.querySelector('input[name=title]'); t.value='E2E-Audit Wartungsaufgabe';"
              "t.dispatchEvent(new Event('input',{bubbles:true}));"
              "var c=f.querySelector('select[name=category]'); if(c && c.options.length>1) c.selectedIndex=1;"
              "var p=f.querySelector('select[name=priority]'); if(p && p.options.length>1) p.selectedIndex=1;"
              "var d=f.querySelector('input[name=scheduled_date]'); if(d) d.value='2027-01-05';"
              "return 'filled';})()")
        r = page.evaluate(js)
        log("| WF-04b | 1 | Fill maintenance form (title=E2E-Audit Wartungsaufgabe, date=2027-01-05) | ok | " +
            shot(page, "wf04b_01_form_filled.png") + " | " + str(r) + " |")
        page.evaluate("(function(){var f=document.querySelector('form:has(input[name=title])');"
                      "if(!f) return 'no_form';var b=f.querySelector('button[type=submit], input[type=submit], button');"
                      "if(b){b.click();return 'clicked';} return 'no_btn';})()")
        time.sleep(1.4)
        wait_done(page)
        page.drain()
        log("| WF-04b | 2 | Submit maintenance form (Speichern) | " + str(page.last_status()) + " | " +
            shot(page, "wf04b_02_result.png") + " | " + body_snip(page, 220) + " |")

        # ---- W-07: header logout (POST) probe ----
        page.navigate("http://localhost:8098/?seite=management", settle=0.8)
        page.evaluate("(function(){var f=document.querySelector('form[action*=\"logout\"]');"
                      "if(!f) return 'no_logout_form';var b=f.querySelector('button[type=submit], button, input[type=submit]');"
                      "if(b){b.click();return 'clicked';} f.submit(); return 'form_submit';})()")
        time.sleep(1.6)
        wait_done(page)
        page.drain()
        f = page.evaluate("(function(){return {url:location.href, t:document.title, b:(document.body?document.body.innerText:'').slice(0,120)};})()")
        log("| W-07 | 1 | Submit header logout form (POST ?seite=logout) | " + str(page.last_status()) + " | " +
            shot(page, "w07_01_after_logout_post.png") + " | url=" + str(f.get("url")) + " title=" + str(f.get("t")) + " |")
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
    with MD.open("a", encoding="utf-8") as fh:
        fh.write("\n".join(rows) + "\n")
    print("FIXUPS DONE", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
