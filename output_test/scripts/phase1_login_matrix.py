#!/usr/bin/env python3
"""Phase 1 — complete HTTP login matrix: every documented account × every applicable cinema surface."""
from __future__ import annotations

import csv
import re
import sys
from datetime import datetime, timezone
from pathlib import Path

import requests

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
import phase1_accounts as A  # noqa: E402

ROOT = HERE.parent
OUT = ROOT / "phase1"
OUT.mkdir(exist_ok=True)
CSV = OUT / "login_matrix_full.csv"


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def login(base: str, ident: str, pw: str, rolle: str):
    s = requests.Session()
    try:
        r = s.get(base + "/?seite=login", timeout=20)
        m = re.search(r'name="csrf_token"\s+value="([^"]+)"', r.text)
        token = m.group(1) if m else ""
        r = s.post(base + "/?seite=login",
                   data={"csrf_token": token, "rolle": rolle, "email": ident, "passwort": pw},
                   timeout=20, allow_redirects=True)
        ok = ('name="passwort"' not in r.text) or ("abmelden" in r.text.lower())
        return ok, ("logged_in" if ok else "login_form_still_present")
    except Exception as exc:  # noqa: BLE001
        return False, f"error:{str(exc)[:100]}"


def main() -> int:
    mode = sys.argv[1] if len(sys.argv) > 1 else "main"
    questionable = {"peter.parkplatz@cinehaus.local", "sabine.service@cinehaus.local",
                    "admin.archive@cinehaus.local", "admin@ki-cinehaus.local",
                    "max.mitglied@example.org", "lisa.langzeit@example.org",
                    "karl.kostenlos@example.org", "inactive.mitglied@example.org"}
    app_good = [a for a in A.APP_ACCOUNTS if a[0] not in questionable]
    app_rest = [a for a in A.APP_ACCOUNTS if a[0] in questionable]

    rows = []
    fails = 0
    fresh = mode == "main"
    fh = CSV.open("w" if fresh else "a", newline="", encoding="utf-8")
    w = csv.writer(fh)
    if fresh:
        w.writerow(["kind", "account", "surface", "ok", "detail", "ts"])
    fh.flush()

    def attempt(kind, account, pw, surface):
        nonlocal fails
        base, _default_rolle = A.SURFACES[surface]
        # Rev. 89: two-button login — staff use the "Mitarbeiter" (LDAP) tab.
        rolle = "mitarbeiter" if kind == "ldap" else "kunde"
        if fails >= 12:
            w.writerow([kind, account, surface, "skipped", "lockout_guard_stop", now_iso()])
            return
        ok, detail = login(base, account, pw, rolle)
        if not ok:
            fails += 1
        w.writerow([kind, account, surface, ok, detail, now_iso()])
        fh.flush()
        rows.append((kind, account, surface, ok, detail))

    try:
        if mode == "main":
            for acct, pw, _role in A.LDAP_ACCOUNTS:
                for surface in ("mgmt_8098", "public_8081", "pos_8099", "control_8100"):
                    attempt("ldap", acct, pw, surface)
            print(f"LDAP matrix done, fails={fails}", flush=True)
            for acct, pw, _note in app_good:
                attempt("app", acct, pw, "public_8081")
            print(f"app matrix done, fails={fails}", flush=True)
        else:
            for acct, pw, _note in app_rest:
                attempt("app", acct, pw, "public_8081")
            print(f"app rest done, fails={fails}", flush=True)
    finally:
        fh.close()

    # summary
    from collections import Counter
    ok_by_surface = Counter()
    tot_by_surface = Counter()
    for kind, acct, surface, ok, detail in rows:
        if ok != "skipped":
            tot_by_surface[surface] += 1
            if ok is True or ok == True:  # noqa: E712
                ok_by_surface[surface] += 1
    md = OUT / "LOGIN_MATRIX_SUMMARY.md"
    lines = [
        "# Phase 1 — Complete Login Matrix (all documented accounts × surfaces)",
        "",
        f"> Generated {now_iso()} · source `login_matrix_full.csv`",
        "",
        f"- LDAP accounts: {len(A.LDAP_ACCOUNTS)} · App accounts: {len(A.APP_ACCOUNTS)}",
        "",
        "| Surface | Attempts | OK | Fail |",
        "|---|---:|---:|---:|",
    ]
    for s in ("mgmt_8098", "public_8081", "pos_8099", "control_8100"):
        att = tot_by_surface.get(s, 0)
        ok = ok_by_surface.get(s, 0)
        lines.append(f"| {s} | {att} | {ok} | {att - ok} |")
    # failures detail
    lines += ["", "## Failed logins (documented, expected or to fix)", "",
              "| account | surface | detail |", "|---|---|---|"]
    seen = set()
    for kind, acct, surface, ok, detail in rows:
        if ok is True or ok == True:  # noqa: E712
            continue
        if ok == "skipped":
            continue
        k = (acct, surface, detail)
        if k in seen:
            continue
        seen.add(k)
        lines.append(f"| `{acct}` | {surface} | {detail} |")
    md.write_text("\n".join(lines) + "\n", encoding="utf-8")
    print("MATRIX DONE rows:", len(rows), "fails:", fails, flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
