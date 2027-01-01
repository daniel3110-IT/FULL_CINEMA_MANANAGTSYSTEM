#!/usr/bin/env python3
"""E2E walkthrough runner: login -> route sweep -> logout, 1:1 screenshots + step log."""
from __future__ import annotations

import argparse
import csv
import json
import os
import sys
import time
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
import audit_lib as L  # noqa: E402
from cdp import CDP  # noqa: E402

ROOT = HERE.parent  # output_test/
CDP_BASE = "http://127.0.0.1:9333"


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


class Walkthrough:
    """One system x account walkthrough with 1:1 screenshot/step logging."""

    def __init__(self, system_key: str, account_key: str, route_list: list[str],
                 login_fields: dict, base_url: str | None = None):
        self.sys_key = system_key
        self.acct_key = account_key
        self.routes = route_list
        self.login_fields = login_fields
        self.base = base_url or f"http://localhost:{L.SYSTEMS[system_key]['port']}"
        self.sys_dir = ROOT / system_key
        self.shots_dir = self.sys_dir / "screenshots" / account_key
        self.logs_dir = self.sys_dir / "e2e_logs"
        self.shots_dir.mkdir(parents=True, exist_ok=True)
        self.logs_dir.mkdir(parents=True, exist_ok=True)
        self.md_path = self.logs_dir / f"walkthrough_{account_key}.md"
        self.csv_path = self.sys_dir / "reports" / f"walkthrough_{account_key}.csv"
        self.csv_path.parent.mkdir(parents=True, exist_ok=True)
        self.step = 0
        self.rows: list[dict] = []
        self.page = None
        self.cdp = None

    def _md_header(self) -> None:
        t = L.SYSTEMS[self.sys_key]["name"]
        lines = [
            f"# E2E Walkthrough — {t} — Account `{self.acct_key}`",
            "",
            f"> Generated: {now_iso()} · Base URL: `{self.base}` · "
            f"Browser: Chrome 159 headless (CDP) · Viewport 1920x1080",
            "> Every step below has exactly one paired screenshot (1:1 protocol).",
            "",
            "| Step | Action | URL | HTTP | Screenshot | Notes |",
            "|---:|---|---|---:|---|---|",
        ]
        self.md_path.write_text("\n".join(lines) + "\n", encoding="utf-8")

    def _md_row(self, action: str, url: str, status, shot: str, notes: str) -> None:
        self.step += 1
        row = {"step": self.step, "account": self.acct_key, "action": action,
               "url": url, "status": status, "screenshot": shot, "notes": notes,
               "ts": now_iso()}
        self.rows.append(row)
        shot_cell = f"[{shot}](../screenshots/{self.acct_key}/{shot})" if shot else "(none)"
        line = f"| {self.step} | {action} | `{url}` | {status} | {shot_cell} | {notes} |"
        with self.md_path.open("a", encoding="utf-8") as fh:
            fh.write(line + "\n")
        print(f"[{self.sys_key}/{self.acct_key}] step {self.step}: {action} -> {status}", flush=True)

    def _flush_csv(self) -> None:
        with self.csv_path.open("w", newline="", encoding="utf-8") as fh:
            w = csv.DictWriter(fh, fieldnames=["step", "account", "action", "url", "status",
                                                "screenshot", "notes", "ts"])
            w.writeheader()
            w.writerows(self.rows)

    def _shot(self, name: str) -> str:
        ok = self.page.screenshot(str(self.shots_dir / name), full_page=False)
        return name if ok else ""

    def _dom_facts(self) -> dict:
        js = """(function(){
          var b = document.body ? document.body.innerText.toLowerCase() : '';
          var d = document.documentElement;
          return {
            title: document.title || '', url: location.href,
            has_pw: !!document.querySelector('input[name="passwort"]'),
            has_logout: b.indexOf('abmelden') >= 0 || b.indexOf('logout') >= 0,
            sw: d.scrollWidth, iw: window.innerWidth,
            details: document.querySelectorAll('details').length,
            forms: document.querySelectorAll('form').length,
            links: document.links.length
          };
        })()"""
        try:
            return self.page.evaluate(js) or {}
        except Exception:
            return {}

    def _console_errors(self) -> int:
        n = 0
        for ev in self.page.events:
            m = ev.get("method", "")
            if m == "Runtime.exceptionThrown":
                n += 1
            elif m == "Log.entryAdded":
                entry = ev.get("params", {}).get("entry", {})
                if entry.get("level") == "error":
                    n += 1
        return n

    def _pad(self, n: int) -> str:
        return f"{n:04d}"

    def run(self) -> None:
        """Full sequence: login page -> fill -> submit -> routes -> logout."""
        self._md_header()
        self.cdp = CDP(CDP_BASE)
        self.page = self.cdp.new_page()
        self.page.set_viewport(1920, 1080)
        try:
            self._login_sequence()
            self._route_sweep()
            self._logout_sequence()
        except Exception as exc:  # noqa: BLE001
            self._md_row("WALKTHROUGH ERROR", self.base, -1, "", str(exc)[:200])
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
            self._flush_csv()

    def _login_sequence(self) -> None:
        base = self.base
        st = self.page.navigate(base + "/?seite=login")
        shot = self._shot(f"{self._pad(self.step + 1)}_login_screen.png")
        facts = self._dom_facts()
        self._md_row("Open login screen", base + "/?seite=login", st, shot,
                     f"title={facts.get('title', '')!r} pw_field={facts.get('has_pw')}")
        if self.acct_key == "anon":
            return

        lf = self.login_fields
        js = fill_login_js(lf["email"], lf["password"])
        try:
            res = self.page.evaluate(js)
        except Exception as exc:  # noqa: BLE001
            res = {"ok": False, "reason": str(exc)[:120]}
        shot = self._shot(f"{self._pad(self.step + 1)}_login_filled.png")
        self._md_row(
            f"Fill credentials (username={lf['email']}, password=***)", base + "/?seite=login",
            res.get("ok"), shot, f"fill_result={res}")

        try:
            clicked = self.page.evaluate(SUBMIT_JS)
        except Exception as exc:  # noqa: BLE001
            clicked = f"err:{str(exc)[:100]}"
        time.sleep(1.2)
        for _ in range(60):
            try:
                if self.page.evaluate("document.readyState") == "complete":
                    break
            except Exception:
                pass
            time.sleep(0.25)
        time.sleep(0.5)
        self.page.drain()
        facts = self._dom_facts()
        st2 = self.page.last_status()
        shot = self._shot(f"{self._pad(self.step + 1)}_after_login.png")
        logged_in = (not facts.get("has_pw", True)) or facts.get("has_logout", False)
        self._md_row("Submit login form", facts.get("url", base), st2, shot,
                     f"clicked={clicked} logged_in={logged_in} title={facts.get('title', '')!r}")

        # Email fallback: documented Rev. 94 claim says username OR email works.
        if not logged_in and lf.get("email_alt"):
            st = self.page.navigate(base + "/?seite=login")
            js2 = fill_login_js(lf["email_alt"], lf["password"])
            try:
                res2 = self.page.evaluate(js2)
            except Exception as exc:  # noqa: BLE001
                res2 = {"ok": False, "reason": str(exc)[:120]}
            self._md_row(f"Retry: fill credentials with email={lf['email_alt']}",
                         base + "/?seite=login", res2.get("ok"),
                         self._shot(f"{self._pad(self.step + 1)}_login_filled_email.png"),
                         f"fill_result={res2}")
            try:
                self.page.evaluate(SUBMIT_JS)
            except Exception:
                pass
            time.sleep(1.2)
            for _ in range(40):
                try:
                    if self.page.evaluate("document.readyState") == "complete":
                        break
                except Exception:
                    pass
                time.sleep(0.25)
            time.sleep(0.5)
            self.page.drain()
            facts = self._dom_facts()
            st2 = self.page.last_status()
            logged_in = (not facts.get("has_pw", True)) or facts.get("has_logout", False)
            self._md_row("Submit login form (email retry)", facts.get("url", base), st2,
                         self._shot(f"{self._pad(self.step + 1)}_after_login_email.png"),
                         f"logged_in={logged_in} title={facts.get('title', '')!r}")

    def _route_sweep(self) -> None:
        base = self.base
        for route in self.routes:
            url = f"{base}/?seite={route}"
            st = self.page.navigate(url, settle=0.5)
            facts = self._dom_facts()
            ce = self._console_errors()
            overflow = max(0, int(facts.get("sw", 0)) - int(facts.get("iw", 0)))
            shot = self._shot(f"{self._pad(self.step + 1)}_{route}.png")
            notes = (f"title={facts.get('title', '')!r} links={facts.get('links')} "
                     f"forms={facts.get('forms')} details={facts.get('details')} "
                     f"overflow={overflow}px console_errors={ce}")
            self._md_row(f"Navigate route: {route}", url, st, shot, notes)

    def _logout_sequence(self) -> None:
        if self.acct_key == "anon":
            return
        base = self.base
        st = self.page.navigate(base + "/?seite=logout", settle=0.6)
        shot = self._shot(f"{self._pad(self.step + 1)}_logout.png")
        facts = self._dom_facts()
        self._md_row("Logout (GET ?seite=logout)", base + "/?seite=logout", st, shot,
                     f"url_after={facts.get('url', '')} has_pw={facts.get('has_pw')}")
        try:
            self.page.cmd("Network.clearBrowserCookies")
        except Exception:
            pass


def fill_login_js(login: str, password: str) -> str:
    l = json.dumps(login)
    p = json.dumps(password)
    return f"""(function(){{
      var e = document.querySelector('input[name="email"], input[name="benutzername"], input[type="email"]');
      var pw = document.querySelector('input[name="passwort"], input[type="password"]');
      if (!e || !pw) return {{ok:false, reason:'fields_not_found'}};
      e.value = {l}; e.dispatchEvent(new Event('input', {{bubbles:true}}));
      pw.value = {p}; pw.dispatchEvent(new Event('input', {{bubbles:true}}));
      return {{ok:true}};
    }})()"""


SUBMIT_JS = """(function(){
  var b = document.querySelector('form button[type="submit"], button[type="submit"], form input[type="submit"]');
  if (b) { b.click(); return 'clicked'; }
  var f = document.querySelector('form');
  if (f) { f.submit(); return 'form_submit'; }
  return 'no_form';
})()"""


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--system", required=True)
    ap.add_argument("--account", required=True)
    ap.add_argument("--routes", default="", help="comma-separated route subset (optional)")
    args = ap.parse_args()

    syskey, acct = args.system, args.account
    if acct in L.LDAP_ACCOUNTS:
        cred = L.LDAP_ACCOUNTS[acct]
        lf = {"email": cred["login"], "password": cred["password"]}
    elif acct in L.APP_ACCOUNTS:
        cred = L.APP_ACCOUNTS[acct]
        lf = {"email": cred["login"], "password": cred["password"],
              "email_alt": cred.get("email", "")}
    elif acct == "anon":
        lf = {"email": "", "password": ""}
    else:
        entry = L.THIRD_PARTY_ACCOUNTS.get(syskey, [])
        if entry:
            lf = {"email": entry[0]["login"], "password": entry[0]["password"]}
        else:
            print("unknown account", acct)
            return 2

    if args.routes:
        routes = [r.strip() for r in args.routes.split(",") if r.strip()]
    elif syskey == "01_public_web":
        routes = L.PUBLIC_ROUTES if acct == "anon" else L.CUSTOMER_ROUTES
    elif syskey == "02_management":
        routes = L.ADMIN_ROUTES
    elif syskey == "03_pos_kiosk":
        routes = L.POS_ROUTES
    elif syskey == "04_cinemacontrol_web":
        routes = L.CONTROL_ROUTES
    elif syskey == "05_kino_display":
        routes = L.DISPLAY_ROUTES
    else:
        routes = []

    w = Walkthrough(syskey, acct, routes, lf)
    w.run()
    print("WALKTHROUGH DONE", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
