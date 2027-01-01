#!/usr/bin/env python3
"""Phase 1 — browser login proofs: for every account: login screen → after-login → logout screenshots."""
from __future__ import annotations

import csv
import json
import sys
import time
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
import phase1_accounts as A  # noqa: E402
from cdp import CDP  # noqa: E402
from run_walkthrough import fill_login_js, SUBMIT_JS  # noqa: E402

ROOT = HERE.parent
OUT = ROOT / "phase1" / "browser_proofs"
SHOTS = OUT / "shots"
SHOTS.mkdir(parents=True, exist_ok=True)
CSV = OUT / "browser_proofs.csv"
MD = OUT / "browser_proofs.md"
CDP_BASE = "http://127.0.0.1:9333"


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def wait_complete(page, n: int = 40) -> None:
    for _ in range(n):
        try:
            if page.evaluate("document.readyState") == "complete":
                return
        except Exception:
            pass
        time.sleep(0.2)


def main() -> int:
    done: set[str] = set()
    exists = CSV.exists()
    if exists:
        with CSV.open(encoding="utf-8") as fh:
            for r in csv.DictReader(fh):
                if r.get("ok") in ("True", "true") or r.get("stage") == "done":
                    done.add(r["account"])
    cdp = CDP(CDP_BASE)
    page = cdp.new_page()
    page.set_viewport(1440, 900)

    fh = CSV.open("a" if exists else "w", newline="", encoding="utf-8")
    w = csv.writer(fh)
    if not exists:
        w.writerow(["account", "kind", "surface", "stage", "ok", "screenshot", "notes", "ts"])
        fh.flush()
        MD.write_text("\n".join([
            "# Phase 1 — Browser login proofs (every account)",
            "",
            f"> Generated {now_iso()} · 1440x900 · CDP 9333",
            "> Per account: `NN_ls.png` = login screen, `NN_al.png` = after login, `NN_lo.png` = after logout",
            "",
            "| # | account | kind | surface | after-login | after-logout | notes |",
            "|---:|---|---|---|---|---|---|",
        ]) + "\n", encoding="utf-8")

    idx = 0

    def shot(name: str) -> str:
        page.screenshot(str(SHOTS / name), full_page=False)
        return name

    def process(account: str, pw: str, kind: str, surface: str):
        nonlocal idx
        if account in done:
            return
        idx += 1
        base, rolle = A.SURFACES[surface]
        slug = account.replace("@", "_at_").replace(".", "_")
        try:
            page.cmd("Network.clearBrowserCookies")
            page.navigate(base + "/?seite=login", settle=0.5)
            ls = shot(f"{idx:04d}_{slug}_ls.png")
            page.evaluate(fill_login_js(account, pw))
            page.evaluate(SUBMIT_JS)
            time.sleep(1.0)
            wait_complete(page)
            page.drain()
            facts = page.evaluate(
                "(function(){var b=document.body?document.body.innerText.toLowerCase():'';"
                "return {pw:!!document.querySelector('input[name=\"passwort\"]'),"
                "out:b.indexOf('abmelden')>=0||b.indexOf('logout')>=0};})()")
            ok = bool(facts.get("out") or not facts.get("pw"))
            al = shot(f"{idx:04d}_{slug}_al.png")
            w.writerow([account, kind, surface, "after_login", ok, al, "", now_iso()])
            page.navigate(base + "/?seite=logout", settle=0.5)
            wait_complete(page)
            lo = shot(f"{idx:04d}_{slug}_lo.png")
            w.writerow([account, kind, surface, "done", ok, lo, "", now_iso()])
            fh.flush()
            print(f"[{idx}] {kind} {account} @{surface}: ok={ok}", flush=True)
        except Exception as exc:  # noqa: BLE001
            w.writerow([account, kind, surface, "error", False, "", str(exc)[:160], now_iso()])
            fh.flush()
            print("ERR", account, exc, flush=True)

    try:
        for acct, pw, _role in A.LDAP_ACCOUNTS:
            process(acct, pw, "ldap", "mgmt_8098")
        print("LDAP browser proofs done", flush=True)
        for acct, pw, _note in A.APP_ACCOUNTS:
            process(acct, pw, "app", "public_8081")
        print("APP browser proofs done", flush=True)
    finally:
        fh.close()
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
    print("BROWSER PROOFS DONE", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
