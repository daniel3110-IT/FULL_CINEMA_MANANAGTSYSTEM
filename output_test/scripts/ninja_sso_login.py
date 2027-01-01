#!/usr/bin/env python3
"""Invoice Ninja login via Authentik OIDC SSO (Chrome with host-resolver for authentik-server).

Chrome must be started with:
  --remote-debugging-port=9334 --host-resolver-rules='MAP authentik-server 127.0.0.1'
"""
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
SHOTS.mkdir(parents=True, exist_ok=True)
MD = OUT / "e2e_logs" / "sso_login.md"
MD.parent.mkdir(parents=True, exist_ok=True)
CDP_BASE = "http://127.0.0.1:9334"

rows: list[str] = []
step = 0


def log(action: str, url: str, status, shot: str, notes: str = "") -> None:
    global step
    step += 1
    rows.append(f"| {step} | {action} | `{url}` | {status} | [{shot}](../screenshots/{shot}) | {notes} |")
    print(f"step {step}: {action} -> {status} {shot}", flush=True)


def snap(page, name: str) -> str:
    page.screenshot(str(SHOTS / name), full_page=False)
    return name


def facts(page) -> dict:
    js = ("(function(){var b=document.body?document.body.innerText:'';"
          "return {url:location.href, title:document.title||'',"
          "h: b.slice(0,260).replace(/\\n/g,' ')};})()")
    try:
        return page.evaluate(js) or {}
    except Exception:
        return {}


def wait_load(page, t: float = 1.2) -> None:
    time.sleep(t)
    for _ in range(40):
        try:
            if page.evaluate("document.readyState") == "complete":
                break
        except Exception:
            pass
        time.sleep(0.2)


def main() -> int:
    MD.write_text("\n".join([
        "# Invoice Ninja — Login via Authentik OIDC SSO",
        "",
        f"> Generated {datetime.now(timezone.utc).strftime('%Y-%m-%dT%H:%M:%SZ')} · "
        "Chrome CDP 9334 with `--host-resolver-rules='MAP authentik-server 127.0.0.1'`",
        "",
        "| Step | Action | URL | HTTP | Screenshot | Notes |",
        "|---:|---|---|---:|---|---|",
    ]) + "\n", encoding="utf-8")

    cdp = CDP(CDP_BASE)
    page = cdp.new_page()
    page.set_viewport(1920, 1080)
    try:
        st = page.navigate("http://localhost:8093/login", settle=1.5)
        f = facts(page)
        log("Open Invoice Ninja login", "http://localhost:8093/login", st,
            snap(page, "sso_001_login.png"), f"title={f.get('title')!r}")

        # click the SSO button
        res = page.evaluate(
            "(function(){var b=[...document.querySelectorAll('button,a')].find(x=>"
            "((x.innerText||'').toLowerCase().indexOf('authentik')>=0)||"
            "((x.innerText||'').toLowerCase().indexOf('sso')>=0));"
            "if(b){b.click();return 'clicked:'+((b.innerText||'').trim().slice(0,40));}"
            "return 'no_sso_button';})()")
        time.sleep(2.5)
        wait_load(page)
        f = facts(page)
        log("Click 'Sign in with Authentik SSO'", f.get("url", ""), "clicked",
            snap(page, "sso_002_authentik.png"), f"result={res} title={f.get('title')!r} body={f.get('h','')[:120]}")
        print("PAGE AFTER SSO CLICK:", f, flush=True)
    except Exception as exc:  # noqa: BLE001
        log("ERROR", "", -1, snap(page, "sso_error.png"), str(exc)[:180])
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
    print("SSO DRIVER DONE", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
