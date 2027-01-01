#!/usr/bin/env python3
"""Invoice Ninja SSO login — full Authentik flow: login page → SSO → uid/password → back."""
from __future__ import annotations

import sys
import time
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
from cdp import CDP  # noqa: E402

ROOT = HERE.parent
OUT = ROOT / "07_invoice_ninja"
SHOTS = OUT / "screenshots"
MD = OUT / "e2e_logs" / "sso_login.md"
CDP_BASE = "http://127.0.0.1:9334"

rows: list[str] = []
n = 0


def log(action: str, url: str, status, shot: str, notes: str = "") -> None:
    global n
    n += 1
    a = action.replace("|", "/")
    nts = notes.replace("|", "/")
    rows.append(f"| {n} | {a} | `{url[:120]}` | {status} | [{shot}](../screenshots/{shot}) | {nts[:200]} |")
    print(f"step {n}: {action} -> {status}", flush=True)


def snap(page, name: str) -> str:
    page.screenshot(str(SHOTS / name), full_page=False)
    return name


def facts(page) -> dict:
    js = ("(function(){var b=document.body?document.body.innerText:'';"
          "return {url:location.href, title:document.title||'',"
          "h: b.slice(0,200).replace(/\\n/g,' ')};})()")
    try:
        return page.evaluate(js) or {}
    except Exception:
        return {}


def wait_load(page, t: float = 1.0) -> None:
    time.sleep(t)
    for _ in range(40):
        try:
            if page.evaluate("document.readyState") == "complete":
                break
        except Exception:
            pass
        time.sleep(0.2)


def stage_inputs(page) -> str:
    return page.evaluate(
        "(function(){var out=[];document.querySelectorAll('input,button').forEach(function(x){"
        "out.push((x.name||x.type||x.tagName)+':'+((x.innerText||x.placeholder||'').trim().slice(0,26)));});"
        "return JSON.stringify(out).slice(0,600);})()")


def click_continue(page, pattern: str) -> str:
    return page.evaluate(
        "(function(){var b=[...document.querySelectorAll('button')].find(x=>"
        "new RegExp(%s,'i').test(x.innerText||''));"
        "if(b){b.click();return 'clicked:'+(b.innerText||'').trim().slice(0,30);}return 'no_btn';})()" % repr(pattern))


def main() -> int:
    with MD.open("a", encoding="utf-8") as fh:
        fh.write("\n\n## Full SSO login attempt (uid/password)\n\n"
                 "| Step | Action | URL | HTTP | Screenshot | Notes |\n"
                 "|---:|---|---|---:|---|---|\n")
    cdp = CDP(CDP_BASE)
    page = cdp.new_page()
    page.set_viewport(1920, 1080)
    try:
        st = page.navigate("http://localhost:8093/login", settle=1.4)
        log("Open IN login page", "http://localhost:8093/login", st,
            snap(page, "sso_010_login.png"), facts(page).get("title", ""))
        page.evaluate("(function(){var b=[...document.querySelectorAll('button,a')].find(x=>"
                      "((x.innerText||'').toLowerCase().indexOf('authentik')>=0));"
                      "if(b){b.click();return 'clicked';}return 'no_btn';})()")
        time.sleep(2.5)
        wait_load(page)
        f = facts(page)
        log("SSO redirect to Authentik flow", f.get("url", ""), "flow",
            snap(page, "sso_011_authentik_flow.png"), f"title={f.get('title')!r}")
        print("STAGE0 inputs:", stage_inputs(page), flush=True)

        for i in range(6):
            dom = stage_inputs(page)
            print("STAGE", i, dom, flush=True)
            if "uidField" in dom:
                page.evaluate(
                    "(function(){var e=document.querySelector('input[name=\"uidField\"]');"
                    "if(!e) return 'no_uid'; e.value='super_admin';"
                    "e.dispatchEvent(new Event('input',{bubbles:true}));"
                    "return 'uid_filled';})()")
                r = click_continue(page, "continue|weiter")
                time.sleep(2.0)
                wait_load(page)
                f = facts(page)
                log("Authentik: submit username 'super_admin'", f.get("url", ""), r,
                    snap(page, f"sso_012_stage{i}.png"), f"title={f.get('title')!r}")
                continue
            if "password" in dom:
                page.evaluate(
                    "(function(){var e=document.querySelector('input[name=\"password\"]');"
                    "if(!e) return 'no_pw'; e.value='Admin#2026!';"
                    "e.dispatchEvent(new Event('input',{bubbles:true}));"
                    "return 'pw_filled';})()")
                r = click_continue(page, "continue|weiter|log in|sign in")
                time.sleep(2.5)
                wait_load(page)
                f = facts(page)
                log("Authentik: submit password", f.get("url", ""), r,
                    snap(page, f"sso_013_stage{i}.png"), f"title={f.get('title')!r}")
                continue
            r = click_continue(page, "continue|authorize|accept|allow|weiter")
            if r.startswith("clicked"):
                time.sleep(2.0)
                wait_load(page)
                f = facts(page)
                log(f"Authentik: click stage button ({r})", f.get("url", ""), "ok",
                    snap(page, f"sso_014_stage{i}.png"), f"title={f.get('title')!r}")
                if "localhost:8093" in (f.get("url") or ""):
                    break
                continue
            break

        f = facts(page)
        log("After SSO flow — final state", f.get("url", ""), "final",
            snap(page, "sso_020_after_flow.png"), f"title={f.get('title')!r} body={f.get('h','')[:120]}")
        print("FINAL:", f, flush=True)
    except Exception as exc:  # noqa: BLE001
        log("ERROR", "", -1, snap(page, "sso_099_error.png"), str(exc)[:180])
        print("ERR", exc, flush=True)
    finally:
        with MD.open("a", encoding="utf-8") as fh:
            fh.write("\n".join(rows) + "\n")
        try:
            page.close()
        except Exception:
            pass
        try:
            cdp.ws.close()
        except Exception:
            pass
    print("SSO FULL DONE", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
