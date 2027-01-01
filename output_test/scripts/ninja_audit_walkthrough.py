#!/usr/bin/env python3
"""Invoice Ninja post-SSO walkthrough: discover nav links, visit each section, screenshot."""
from __future__ import annotations

import csv
import re
import sys
import time
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
from cdp import CDP  # noqa: E402

ROOT = HERE.parent
OUT = ROOT / "07_invoice_ninja"
SHOTS = OUT / "screenshots" / "sso_super_admin"
SHOTS.mkdir(parents=True, exist_ok=True)
MD = OUT / "e2e_logs" / "walkthrough_sso_super_admin.md"
CSV = OUT / "reports" / "walkthrough_sso_super_admin.csv"
CSV.parent.mkdir(parents=True, exist_ok=True)
CDP_BASE = "http://127.0.0.1:9334"


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def main() -> int:
    MD.write_text("\n".join([
        "# E2E Walkthrough — Invoice Ninja — Account `sso_super_admin` (Authentik SSO)",
        "",
        f"> Generated {now_iso()} · Base: http://localhost:8093 · Chrome CDP 9334 (host-resolver for authentik-server)",
        "> Session established via Authentik OIDC SSO (see sso_login.md)",
        "",
        "| Step | Action | URL | HTTP | Screenshot | Notes |",
        "|---:|---|---|---:|---|---|",
    ]) + "\n", encoding="utf-8")
    rows = []
    step = 0
    cdp = CDP(CDP_BASE)
    page = cdp.new_page()
    page.set_viewport(1920, 1080)

    def add(action, url, status, shot, notes):
        nonlocal step
        step += 1
        rows.append({"step": step, "action": action, "url": url, "status": status,
                     "screenshot": shot, "notes": notes[:300], "ts": now_iso()})
        with MD.open("a", encoding="utf-8") as fh:
            fh.write(f"| {step} | {action} | `{url[:100]}` | {status} | "
                     f"[{shot}](../screenshots/sso_super_admin/{shot}) | {notes[:200]} |\n")
        print(f"step {step}: {action} -> {status}", flush=True)

    try:
        st = page.navigate("http://localhost:8093/dashboard", settle=2.0)
        title = page.evaluate("document.title") or ""
        body = (page.evaluate("document.body ? document.body.innerText : ''") or "")[:200].replace("\n", " ")
        page.screenshot(str(SHOTS / "0001_dashboard.png"), full_page=False)
        add("Open dashboard (SSO session)", "http://localhost:8093/dashboard", st,
            "0001_dashboard.png", f"title={title!r} body={body[:120]}")

        # collect internal nav links
        links = page.evaluate(
            "(function(){var seen={},out=[];document.querySelectorAll('a[href]').forEach(function(a){"
            "var h=a.getAttribute('href')||'';if(h.indexOf('http')===0){return;}"
            "if(h.length<2||h.charAt(0)!=='/'){return;}"
            "if(seen[h])return;seen[h]=1;out.push(h);});return out.slice(0,120);})()") or []
        print("NAV LINKS:", len(links), flush=True)
        print(links[:60], flush=True)

        # main sections (first level paths)
        seen = set()
        main_paths = []
        for h in links:
            p = h.split("?")[0].rstrip("/") or "/"
            if p.count("/") <= 1 and p not in seen and p != "/" and "logout" not in p:
                seen.add(p)
                main_paths.append(p)
        for i, path in enumerate(main_paths[:40]):
            url = "http://localhost:8093" + path
            st = page.navigate(url, settle=1.6)
            title = page.evaluate("document.title") or ""
            body = (page.evaluate("document.body ? document.body.innerText : ''") or "")[:300].replace("\n", " ")
            name = f"{i + 2:04d}_{path.strip('/').replace('/', '_').replace('?', '')[:40] or 'root'}.png"
            page.screenshot(str(SHOTS / name), full_page=False)
            add(f"Navigate section {path}", url, st, name,
                f"title={title!r} body={body[:180]}")
    except Exception as exc:  # noqa: BLE001
        add("ERROR", "", -1, "0000_err.png", str(exc)[:180])
        print("ERR", exc, flush=True)
    finally:
        with CSV.open("w", newline="", encoding="utf-8") as fh:
            w = csv.DictWriter(fh, fieldnames=["step", "action", "url", "status",
                                                "screenshot", "notes", "ts"])
            w.writeheader()
            w.writerows(rows)
        try:
            page.close()
        except Exception:
            pass
        try:
            cdp.ws.close()
        except Exception:
            pass
    print("NINJA WALKTHROUGH DONE", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
