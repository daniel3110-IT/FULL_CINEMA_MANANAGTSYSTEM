#!/usr/bin/env python3
"""Safe interaction executor: click tabs/details/chips with 1:1 screenshots + MD log.

Reads interaction_audit/interaction_plan.json:
[{"system": "...", "account": "...", "route": "...",
  "steps": [{"desc": "...", "js": "...", "wait": 0.6}, ...]}]
Writes: interaction_audit/interactions_<sys>_<acct>.md + shots/.
"""
from __future__ import annotations

import json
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
SHOTS = OUT / "shots"
SHOTS.mkdir(parents=True, exist_ok=True)
CDP_BASE = "http://127.0.0.1:9333"


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def wait_done(page) -> None:
    for _ in range(40):
        try:
            if page.evaluate("document.readyState") == "complete":
                break
        except Exception:
            pass
        time.sleep(0.2)


def browser_login(page, base: str, account: str) -> bool:
    from run_walkthrough import fill_login_js, SUBMIT_JS
    cred = L.LDAP_ACCOUNTS.get(account) or L.APP_ACCOUNTS.get(account) or {}
    page.navigate(base + "/?seite=login")
    r = page.evaluate(fill_login_js(cred.get("login", account), cred.get("password", "")))
    if not (isinstance(r, dict) and r.get("ok")):
        return False
    page.evaluate(SUBMIT_JS)
    time.sleep(1.0)
    wait_done(page)
    facts = page.evaluate(
        "(function(){var b=document.body?document.body.innerText.toLowerCase():'';"
        "return {pw:!!document.querySelector('input[name=\"passwort\"]'),"
        "out:b.indexOf('abmelden')>=0||b.indexOf('logout')>=0};})()")
    ok = bool(facts.get("out") or not facts.get("pw"))
    if not ok and cred.get("email"):
        page.navigate(base + "/?seite=login")
        page.evaluate(fill_login_js(cred["email"], cred.get("password", "")))
        page.evaluate(SUBMIT_JS)
        time.sleep(1.0)
        wait_done(page)
        facts = page.evaluate(
            "(function(){var b=document.body?document.body.innerText.toLowerCase():'';"
            "return {pw:!!document.querySelector('input[name=\"passwort\"]'),"
            "out:b.indexOf('abmelden')>=0||b.indexOf('logout')>=0};})()")
        ok = bool(facts.get("out") or not facts.get("pw"))
    return ok


def run_plan() -> int:
    plan_file = OUT / "interaction_plan.json"
    if not plan_file.exists():
        print("no interaction_plan.json")
        return 2
    plan = json.loads(plan_file.read_text(encoding="utf-8"))
    md_by_key: dict[str, Path] = {}

    # group by system+account
    groups: dict[tuple[str, str], list[dict]] = {}
    for item in plan:
        groups.setdefault((item["system"], item["account"]), []).append(item)

    for (syskey, acct), items in groups.items():
        md = OUT / f"interactions_{syskey}_{acct}.md"
        md_by_key[f"{syskey}/{acct}"] = md
        md.write_text("\n".join([
            f"# Interaction audit — {syskey} — account `{acct}`",
            "",
            f"> Generated {now_iso()} · 1:1 screenshot per action · "
            f"start URL base :{L.SYSTEMS[syskey]['port']}",
            "",
            "| # | Route | Action | Result | Screenshot |",
            "|---:|---|---|---|---|",
        ]) + "\n", encoding="utf-8")
        base = f"http://localhost:{L.SYSTEMS[syskey]['port']}"
        cdp = CDP(CDP_BASE)
        page = cdp.new_page()
        page.set_viewport(1920, 1080)
        n = 0
        try:
            if acct != "anon":
                browser_login(page, base, acct)
            for item in items:
                route = item["route"]
                st = page.navigate(f"{base}/?seite={route}", settle=0.8)
                for j, step in enumerate(item.get("steps", [])):
                    n += 1
                    try:
                        res = page.evaluate(step["js"])
                    except Exception as exc:  # noqa: BLE001
                        res = f"js_error:{str(exc)[:100]}"
                    time.sleep(float(step.get("wait", 0.6)))
                    page.drain()
                    shot = SHOTS / f"{syskey}_{acct}_{route}_{n:03d}.png"
                    page.screenshot(str(shot), full_page=False)
                    rel = f"shots/{shot.name}"
                    with md.open("a", encoding="utf-8") as fh:
                        fh.write(f"| {n} | {route} | {step['desc']} | `{res}` | [{shot.name}]({rel}) |\n")
                    print(f"[{syskey}/{acct}] #{n} {route}: {step['desc']} -> {res}", flush=True)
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
    print("INTERACTION PASS DONE", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(run_plan())
