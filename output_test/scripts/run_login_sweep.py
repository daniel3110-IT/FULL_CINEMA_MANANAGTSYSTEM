#!/usr/bin/env python3
"""HTTP login validation sweep for all documented account categories.

Writes: output_test/logs/login_sweep_<bucket>.csv + summary MD.
Uses requests only; respects the lockout budget (only documented valid credentials).
"""
from __future__ import annotations

import csv
import re
import sys
from datetime import datetime, timezone
from pathlib import Path

try:
    import requests
except ImportError:
    requests = None

HERE = Path(__file__).resolve().parent
ROOT = HERE.parent
LOGS = ROOT / "logs"
LOGS.mkdir(parents=True, exist_ok=True)

ADMIN_BASE = "http://localhost:8098"
PUBLIC_BASE = "http://localhost:8081"


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def login(base: str, login_name: str, password: str, rolle: str = "kunde"):
    """Returns (ok, detail). Single session per attempt."""
    s = requests.Session()
    try:
        r = s.get(base + "/?seite=login", timeout=20)
        m = re.search(r'name="csrf_token"\s+value="([^"]+)"', r.text)
        token = m.group(1) if m else ""
        r = s.post(base + "/?seite=login",
                   data={"csrf_token": token, "rolle": rolle,
                         "email": login_name, "passwort": password},
                   timeout=20, allow_redirects=True)
        ok = ('name="passwort"' not in r.text) or ("abmelden" in r.text.lower())
        detail = "logged_in" if ok else "login_form_still_present"
        return ok, detail, s
    except Exception as exc:  # noqa: BLE001
        return False, f"error:{str(exc)[:120]}", s


def build_ldap_accounts():
    acc = [("super_admin", "Admin#2026!"), ("qa01", "Staff#2026x"), ("qa02", "Staff#2026x")]
    acc += [(f"emp{i:03d}", "Staff#2026x") for i in range(1, 251)]
    return acc


def build_app_accounts():
    acc = [("Test", "Kunde#2026x")]
    acc += [("test1", "Kunde#2026x"), ("test2", "Kunde#2026x"), ("test3", "Kunde#2026x"),
            ("test4", "Kunde#2026x"), ("test5", "Kunde#2026x"), ("test6", "Kunde#2026x"),
            ("test7", "Kunde#2026x"), ("test8", "Kunde#2026x")]
    acc += [("anna.beispiel", "Kunde#2026x"), ("bernd.mueller", "Kunde#2026x"),
            ("carla.schmidt", "Kunde#2026x"), ("david.hoffmann", "Kunde#2026x"),
            ("eva.testadmin", "Kunde#2026x")]
    acc += [("mitglied", "Kunde#2026x"), ("mitglied.monat", "Kunde#2026x")]
    acc += [(f"mitglied{i:02d}", "Kunde#2026x") for i in range(1, 21)]
    acc += [("standard.mitglied", "Kunde#2026x"), ("vip.mitglied", "Kunde#2026x"),
            ("platinum.mitglied", "Kunde#2026x"), ("minor.mitglied", "Kunde#2026x"),
            ("expired.mitglied", "Kunde#2026x"), ("inactive.mitglied", "Kunde#2026x")]
    acc += [("peter.parkplatz@cinehaus.local", "Personal#26"),
            ("sabine.service@cinehaus.local", "Personal#26"),
            ("max.mitglied@example.org", "Kunde#2026x"),
            ("lisa.langzeit@example.org", "Kunde#2026x"),
            ("karl.kostenlos@example.org", "Kunde#2026x"),
            ("admin.archive@cinehaus.local", "Admin#2026!"),
            ("admin@ki-cinehaus.local", "Admin!Test2026")]
    return acc


def sweep(bucket: str, base: str, rolle: str, accounts, stop_after_fails: int = 12):
    out = LOGS / f"login_sweep_{bucket}.csv"
    fails = 0
    rows = []
    with out.open("w", newline="", encoding="utf-8") as fh:
        w = csv.writer(fh)
        w.writerow(["login", "ok", "detail", "ts"])
        for lg, pw in accounts:
            if fails >= stop_after_fails:
                w.writerow([lg, "skipped", "lockout_guard_stop", now_iso()])
                continue
            ok, detail, _ = login(base, lg, pw, rolle)
            if not ok:
                fails += 1
            rows.append((lg, ok, detail))
            w.writerow([lg, ok, detail, now_iso()])
            fh.flush()
    return rows


def summarize(bucket: str, rows) -> None:
    ok_count = sum(1 for _, ok, _ in rows if ok)
    fail = [(l, d) for l, ok, d in rows if not ok]
    md = LOGS / f"login_sweep_{bucket}_summary.md"
    lines = [
        f"# Login sweep — {bucket}",
        "",
        f"> Generated: {now_iso()} · total={len(rows)} ok={ok_count} fail={len(fail)}",
        "",
    ]
    if fail:
        lines += ["## Failures", "", "| login | detail |", "|---|---|"]
        lines += [f"| `{l}` | {d} |" for l, d in fail[:100]]
    else:
        lines += ["All documented accounts logged in successfully."]
    md.write_text("\n".join(lines) + "\n", encoding="utf-8")


def main() -> int:
    if requests is None:
        print("requests missing", flush=True)
        return 2
    which = sys.argv[1] if len(sys.argv) > 1 else "all"
    if which in ("all", "ldap"):
        print("sweep ldap ...", flush=True)
        rows = sweep("ldap", ADMIN_BASE, "mitarbeiter", build_ldap_accounts())
        summarize("ldap", rows)
        print("ldap done", flush=True)
    if which in ("all", "app"):
        print("sweep app ...", flush=True)
        rows = sweep("app", PUBLIC_BASE, "kunde", build_app_accounts())
        summarize("app", rows)
        print("app done", flush=True)
    print("SWEEP DONE", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
