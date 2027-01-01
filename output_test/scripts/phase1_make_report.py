#!/usr/bin/env python3
"""Generate Phase 1 gapless account reports from phase1/login_matrix_full.csv."""
from __future__ import annotations

import csv
from collections import defaultdict
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
ROOT = HERE.parent
P1 = ROOT / "phase1"


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def main() -> int:
    rows = list(csv.DictReader((P1 / "login_matrix_full.csv").open(encoding="utf-8")))
    ldap: dict[str, dict[str, str]] = defaultdict(dict)
    app: dict[str, str] = {}
    for r in rows:
        acc = r["account"]
        ok = r["ok"]
        if r["kind"] == "ldap":
            ldap[acc][r["surface"]] = ok
        else:
            app[acc] = ok

    lines = [
        "# Phase 1 — Login Matrix, every documented account (gapless listing)",
        "",
        f"> Generated {now_iso()} · source `login_matrix_full.csv`",
        "> Surfaces: mgmt_8098 · public_8081 · pos_8099 · control_8100 (cinema app)",
        "> LDAP staff login uses the Rev. 89 \"Mitarbeiter\" tab (`rolle=mitarbeiter`).",
        "",
        "## 1. LDAP accounts (01_ldap_accounts.md) — 253 accounts × 4 surfaces",
        "",
        "| # | account | mgmt 8098 | public 8081 | pos 8099 | control 8100 |",
        "|---:|---|---|---|---|---|",
    ]
    for i, (acc, res) in enumerate(sorted(ldap.items()), 1):
        cells = [res.get(s, "-") for s in ("mgmt_8098", "public_8081", "pos_8099", "control_8100")]
        lines.append(f"| {i} | `{acc}` | " + " | ".join(cells) + " |")
    lines += ["", "## 2. App accounts (02_app_accounts.md) — public web 8081", "",
              "| # | account (login) | result |", "|---:|---|---|"]
    for i, (acc, ok) in enumerate(sorted(app.items()), 1):
        lines.append(f"| {i} | `{acc}` | {ok} |")

    lines += ["", "## 3. Totals", ""]
    tots = defaultdict(lambda: [0, 0])
    for acc, res in ldap.items():
        for s, v in res.items():
            tots[s][1] += 1
            if v == "True":
                tots[s][0] += 1
    ok_app = sum(1 for v in app.values() if v == "True")
    lines.append("| group | attempts | OK |")
    lines.append("|---|---:|---:|")
    for s in ("mgmt_8098", "public_8081", "pos_8099", "control_8100"):
        lines.append(f"| LDAP {s} | {tots[s][1]} | {tots[s][0]} |")
    lines.append(f"| app public_8081 | {len(app)} | {ok_app} |")

    out = P1 / "LOGIN_MATRIX_ALL_ACCOUNTS.md"
    out.write_text("\n".join(lines) + "\n", encoding="utf-8")
    print("wrote", out, "ldap accounts:", len(ldap), "app accounts:", len(app))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
