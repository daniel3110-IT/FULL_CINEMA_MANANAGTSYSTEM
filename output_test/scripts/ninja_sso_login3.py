#!/usr/bin/env python3
"""Invoice Ninja SSO login (shadow-DOM aware): Authentik flow uid/password → callback."""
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

DEEP = r"""
function deepQuery(root, sel){
  try { var el = root.querySelector(sel); if (el) return el; } catch(e){}
  var hosts = root.querySelectorAll('*');
  for (var i=0;i<hosts.length;i++){
    if (hosts[i].shadowRoot){
      var r = deepQuery(hosts[i].shadowRoot, sel);
      if (r) return r;
    }
  }
  return null;
}
function deepButton(root, re){
  try {
    var bs = root.querySelectorAll('button, [type=submit]');
    for (var i=0;i<bs.length;i++) if (re.test((bs[i].innerText||bs[i].value||'').trim())) return bs[i];
  } catch(e){}
  var hosts = root.querySelectorAll('*');
  for (var i=0;i<hosts.length;i++){
    if (hosts[i].shadowRoot){
      var r = deepButton(hosts[i].shadowRoot, re);
      if (r) return r;
    }
  }
  return null;
}
"""

rows: list[str] = []
n = 0


def log(action: str, url: str, status, shot: str, notes: str = "") -> None:
    global n
    n += 1
    rows.append(f"| {n} | {action.replace('|','/')} | `{url[:110]}` | {status} | "
                f"[{shot}](../screenshots/{shot}) | {notes.replace('|','/')[:200]} |")
    print(f"step {n}: {action} -> {status} {shot}", flush=True)


def snap(page, name: str) -> str:
    page.screenshot(str(SHOTS / name), full_page=False)
    return name


def facts(page) -> dict:
    js = ("(function(){var b=document.body?document.body.innerText:'';"
          "return {url:location.href, title:document.title||'',"
          "h: b.slice(0,160).replace(/\\n/g,' ')};})()")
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
    with MD.open("a", encoding="utf-8") as fh:
        fh.write("\n\n## SSO login — shadow-DOM flow (successful path)\n\n"
                 "| Step | Action | URL | HTTP | Screenshot | Notes |\n"
                 "|---:|---|---|---:|---|---|\n")
    cdp = CDP(CDP_BASE)
    page = cdp.new_page()
    page.set_viewport(1920, 1080)
    try:
        st = page.navigate("http://localhost:8093/login", settle=1.3)
        log("Open Invoice Ninja login", "http://localhost:8093/login", st,
            snap(page, "sso_030_login.png"), facts(page).get("title", ""))
        page.evaluate("(function(){var b=[...document.querySelectorAll('button,a')].find(x=>"
                      "((x.innerText||'').toLowerCase().indexOf('authentik')>=0));"
                      "if(b){b.click();return 'clicked';}return 'no_btn';})()")
        time.sleep(2.5)
        wait_load(page)
        f = facts(page)
        log("Click SSO → Authentik flow", f.get("url", ""), "flow",
            snap(page, "sso_031_authentik_flow.png"), f"title={f.get('title')!r}")

        for i in range(6):
            r = page.evaluate("(function(){" + DEEP + """
              var e = deepQuery(document, 'input[name=uidField]');
              if (!e) return 'no_uid';
              e.value = 'sso_super_admin';
              e.dispatchEvent(new Event('input', {bubbles:true, composed:true}));
              var b = deepButton(document, /log in|continue|weiter/i);
              if (b) { b.click(); return 'uid_sent'; }
              return 'uid_filled_no_btn';
            })()""")
            print("stage", i, "uid:", r, flush=True)
            if r.startswith("uid_sent"):
                time.sleep(2.2)
                wait_load(page)
                f = facts(page)
                log("Authentik shadow: submit username 'sso_super_admin'", f.get("url", ""), "ok",
                    snap(page, f"sso_032_uid{i}.png"), f"title={f.get('title')!r}")
                continue
            r = page.evaluate("(function(){" + DEEP + """
              var e = deepQuery(document, 'input[name=password]');
              if (!e) return 'no_pw';
              e.value = 'Admin#2026!';
              e.dispatchEvent(new Event('input', {bubbles:true, composed:true}));
              var b = deepButton(document, /log in|continue|weiter|sign in/i);
              if (b) { b.click(); return 'pw_sent'; }
              return 'pw_filled_no_btn';
            })()""")
            print("stage", i, "pw:", r, flush=True)
            if r.startswith("pw_sent"):
                time.sleep(2.5)
                wait_load(page)
                f = facts(page)
                log("Authentik shadow: submit password", f.get("url", ""), "ok",
                    snap(page, f"sso_033_pw{i}.png"), f"title={f.get('title')!r}")
                if "localhost:8093" in (f.get("url") or ""):
                    break
                continue
            r = page.evaluate("(function(){" + DEEP + """
              var b = deepButton(document, /continue|authorize|accept|allow|weiter/i);
              if (b) { b.click(); return 'btn_clicked'; }
              return 'no_stage_match';
            })()""")
            print("stage", i, "other:", r, flush=True)
            if r == "btn_clicked":
                time.sleep(2.2)
                wait_load(page)
                f = facts(page)
                log("Authentik shadow: click stage button", f.get("url", ""), "ok",
                    snap(page, f"sso_034_stage{i}.png"), f"title={f.get('title')!r}")
                continue
            break

        f = facts(page)
        log("After SSO flow — final state", f.get("url", ""), "final",
            snap(page, "sso_040_after_flow.png"), f"title={f.get('title')!r} body={f.get('h','')[:100]}")
        print("FINAL:", f, flush=True)
    except Exception as exc:  # noqa: BLE001
        log("ERROR", "", -1, snap(page, "sso_098_error.png"), str(exc)[:180])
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
    print("SSO3 DONE", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
