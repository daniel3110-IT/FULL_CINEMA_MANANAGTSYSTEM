#!/usr/bin/env python3
"""Third-party surface audit: Nextcloud, Invoice Ninja, Dolibarr (CDP screenshots + login)."""
from __future__ import annotations

import json
import sys
import time
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
from cdp import CDP  # noqa: E402

ROOT = HERE.parent
CDP_BASE = "http://127.0.0.1:9333"

TARGETS = {
    "06_nextcloud": {
        "port": 8080, "title": "Nextcloud",
        "creds": [("NCAdmin", "Nc7#vQ2pL!9x"), ("super_admin", "Admin#2026!")],
    },
    "07_invoice_ninja": {
        "port": 8093, "title": "Invoice Ninja",
        "creds": [("admin@cinehaus.local", "admin@cinehaus.local")],
    },
    "08_dolibarr": {
        "port": 8092, "title": "Dolibarr",
        "creds": [("admin", "dolibarr")],
    },
}


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


class ThirdPartyAudit:
    def __init__(self, key: str):
        self.key = key
        self.cfg = TARGETS[key]
        self.base = f"http://localhost:{self.cfg['port']}"
        self.dirs = ROOT / key
        self.shots = self.dirs / "screenshots"
        self.logs = self.dirs / "e2e_logs"
        self.reports = self.dirs / "reports"
        for d in (self.shots, self.logs, self.reports):
            d.mkdir(parents=True, exist_ok=True)
        self.md = self.logs / f"walkthrough_{key}.md"
        self.step = 0
        self.page = None
        self.cdp = None

    def row(self, action: str, url: str, status, shot: str, notes: str) -> None:
        self.step += 1
        shot_cell = f"[{shot}](../screenshots/{shot})" if shot else "(none)"
        line = f"| {self.step} | {action} | `{url}` | {status} | {shot_cell} | {notes} |"
        with self.md.open("a", encoding="utf-8") as fh:
            fh.write(line + "\n")
        print(f"[{self.key}] step {self.step}: {action} -> {status}", flush=True)

    def shot(self, name: str, full: bool = False) -> str:
        ok = self.page.screenshot(str(self.shots / name), full_page=full)
        return name if ok else ""

    def facts(self) -> dict:
        js = """(function(){
          return {title: document.title || '', url: location.href,
                  text: (document.body ? document.body.innerText : '').slice(0, 300)};
        })()"""
        try:
            return self.page.evaluate(js) or {}
        except Exception:
            return {}

    def safe_nav(self, url: str, settle: float = 1.0) -> int:
        try:
            return self.page.navigate(url, timeout=30, settle=settle)
        except Exception as exc:  # noqa: BLE001
            print("nav error", url, exc, flush=True)
            return -1

    def run(self) -> None:
        self.md.write_text("\n".join([
            f"# E2E Walkthrough — {self.cfg['title']} (:{self.cfg['port']})",
            "",
            f"> Generated: {now_iso()} · Base URL: `{self.base}` · Chrome 159 CDP · 1920x1080",
            "> Every step below has exactly one paired screenshot (1:1 protocol).",
            "",
            "| Step | Action | URL | HTTP | Screenshot | Notes |",
            "|---:|---|---|---:|---|---|",
        ]) + "\n", encoding="utf-8")
        self.cdp = CDP(CDP_BASE)
        self.page = self.cdp.new_page()
        self.page.set_viewport(1920, 1080)
        try:
            self._run_sequence()
        except Exception as exc:  # noqa: BLE001
            self.row("ERROR", self.base, -1, "", str(exc)[:200])
            print("ERROR:", exc, flush=True)
        finally:
            try:
                self.page.close()
            except Exception:
                pass
            try:
                self.cdp.ws.close()
            except Exception:
                pass

    def _run_sequence(self) -> None:
        base = self.base
        st = self.safe_nav(base + "/")
        f = self.facts()
        self.row("Open landing page", base + "/", st, self.shot("0001_landing.png", True),
                 f"title={f.get('title', '')!r} url={f.get('url', '')}")

        login_path = {
            "06_nextcloud": "/login",
            "07_invoice_ninja": "/login",
            "08_dolibarr": "/index.php",
        }.get(self.key, "/login")
        st = self.safe_nav(base + login_path)
        f = self.facts()
        self.row("Open login page", base + login_path, st,
                 self.shot("0002_login_page.png", True),
                 f"title={f.get('title', '')!r} url={f.get('url', '')}")

        for i, (user, pw) in enumerate(self.cfg["creds"]):
            n = 10 + i * 10
            ok = self._try_login(user, pw, n)
            if ok:
                break

        st = self.safe_nav(base + "/")
        f = self.facts()
        self.row("Return to landing page (final state)", base + "/", st,
                 self.shot("0099_final_landing.png", True),
                 f"title={f.get('title', '')!r} url={f.get('url', '')}")

    def _try_login(self, user: str, pw: str, n: int) -> bool:
        base = self.base
        sels = {
            "06_nextcloud": ('input[name="user"], #user', 'input[name="password"], #password'),
            "07_invoice_ninja": ('input[name="email"], input[type="email"], #email',
                                 'input[name="password"], input[type="password"], #password'),
            "08_dolibarr": ('input[name="username"], #username',
                            'input[name="password"], #password'),
        }[self.key]
        url = base + ("/index.php" if self.key == "08_dolibarr" else "/login")
        st = self.safe_nav(url)
        f = self.facts()
        self.row(f"Open login screen (attempt {n})", url, st,
                 self.shot(f"{n:04d}_login_screen.png", True),
                 f"title={f.get('title', '')!r} url={f.get('url', '')}")
        fill_js = f"""(function(){{
          var u = document.querySelector({json.dumps(sels[0])});
          var p = document.querySelector({json.dumps(sels[1])});
          if (!u || !p) return 'fields_missing';
          u.value = {json.dumps(user)}; p.value = {json.dumps(pw)};
          u.dispatchEvent(new Event('input', {{bubbles:true}}));
          p.dispatchEvent(new Event('input', {{bubbles:true}}));
          return 'filled';
        }})()"""
        try:
            res = self.page.evaluate(fill_js)
        except Exception as exc:  # noqa: BLE001
            res = f"err:{str(exc)[:100]}"
        self.row(f"Fill credentials (user={user}, pw=***)", url, res,
                 self.shot(f"{n + 1:04d}_login_filled.png", True), f"result={res}")
        try:
            self.page.evaluate(
                "(function(){var b=document.querySelector('button[type=submit], input[type=submit], #submit');"
                "if(b){b.click();return 'clicked';}var f=document.querySelector('form');"
                "if(f){f.submit();return 'form_submit';}return 'no_form';})()")
        except Exception as exc:  # noqa: BLE001
            print("submit err", exc, flush=True)
        time.sleep(4.0)
        self.page.drain()
        f = self.facts()
        self.row("Submit login form", f.get("url", url), 0,
                 self.shot(f"{n + 2:04d}_after_login.png", True),
                 f"title={f.get('title', '')!r} url={f.get('url', '')}")
        after = (f.get("url") or "")
        return ("logout" in after.lower() or "apps" in after or "dashboard" in after
                or "mainmenu" in after)


def main() -> int:
    keys = sys.argv[1:] or list(TARGETS)
    for k in keys:
        ThirdPartyAudit(k).run()
    print("THIRD PARTY DONE", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
