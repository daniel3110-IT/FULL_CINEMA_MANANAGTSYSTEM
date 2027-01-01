#!/usr/bin/env python3
"""Build browser_proofs.md (1:1 screenshot table per account) from browser_proofs.csv."""
from __future__ import annotations

import csv
from collections import OrderedDict
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
ROOT = HERE.parent
P1 = ROOT / "phase1" / "browser_proofs"


def main() -> int:
    rows = list(csv.DictReader((P1 / "browser_proofs.csv").open(encoding="utf-8")))
    per: "OrderedDict[str, dict]" = OrderedDict()
    for r in rows:
        a = per.setdefault(r["account"], {"kind": r["kind"], "surface": r["surface"]})
        if r["stage"] == "after_login":
            a["ok"] = r["ok"]
            a["al"] = r["screenshot"]
        elif r["stage"] == "done":
            a["lo"] = r["screenshot"]
            a["ok"] = a.get("ok", r["ok"])
        elif r["stage"] == "error":
            a["ok"] = "error"
            a["err"] = r.get("notes", "")[:80]

    lines = [
        "# Phase 1 — Browser login proofs (every account, 1:1 screenshots)",
        "",
        f"> Generated {datetime.now(timezone.utc).strftime('%Y-%m-%dT%H:%M:%SZ')} · source `browser_proofs.csv`",
        "> Columns: `ls` = login screen · `al` = after login (logged-in state) · `lo` = after logout",
        "",
        "| # | account | kind | surface | login OK | login screen | after login | after logout |",
        "|---:|---|---|---|---|---|---|---|",
    ]
    for i, (acct, d) in enumerate(per.items(), 1):
        def link(name: str) -> str:
            if not name:
                return "—"
            base = name.replace("_al.png", "").replace("_lo.png", "").replace("_ls.png", "")
            return f"[{name}](shots/{name})"
        ls = d.get("al", "").replace("_al.png", "_ls.png") if d.get("al") else ""
        lines.append(
            f"| {i} | `{acct}` | {d['kind']} | {d['surface']} | {d.get('ok', '?')} | "
            f"{link(ls)} | {link(d.get('al', ''))} | {link(d.get('lo', ''))} |")
    ok = sum(1 for d in per.values() if d.get("ok") == "True")
    lines += ["", f"**Total accounts: {len(per)} · login OK: {ok} · not OK: {len(per) - ok}**"]
    (P1 / "browser_proofs.md").write_text("\n".join(lines) + "\n", encoding="utf-8")
    print("wrote browser_proofs.md:", len(per), "accounts, ok", ok)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
