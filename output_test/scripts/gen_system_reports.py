#!/usr/bin/env python3
"""Generate per-system SYSTEM_REPORT.md from walkthrough CSVs."""
from __future__ import annotations

import csv
import re
import sys
from collections import Counter
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent

SYS_META = {
    "01_public_web": ("Public Web — Cinema Main Page, Memberclub, Customer Account, Visitor Interactive Map",
                      "http://localhost:8081"),
    "02_management": ("Management Center — all menus/submenus, Employee Interactive Map",
                      "http://localhost:8098"),
    "03_pos_kiosk": ("POS Kiosk", "http://localhost:8099"),
    "04_cinemacontrol_web": ("CinemaControl WEB", "http://localhost:8100"),
    "05_kino_display": ("Kino-Display", "http://localhost:8101"),
    "06_nextcloud": ("Nextcloud", "http://localhost:8080"),
    "07_invoice_ninja": ("Invoice Ninja", "http://localhost:8093"),
    "08_dolibarr": ("Dolibarr", "http://localhost:8092"),
}


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def main() -> int:
    for sysk, (title, base) in SYS_META.items():
        sysdir = ROOT / sysk
        if not sysdir.exists():
            continue
        rows_by_acct: dict[str, list[dict]] = {}
        repd = sysdir / "reports"
        if repd.exists():
            for f in sorted(repd.glob("walkthrough_*.csv")):
                acct = f.stem.replace("walkthrough_", "")
                with f.open(encoding="utf-8") as fh:
                    rows_by_acct[acct] = list(csv.DictReader(fh))
        shots = len(list((sysdir / "screenshots").rglob("*.png"))) if (sysdir / "screenshots").exists() else 0
        logs = sorted((sysdir / "e2e_logs").glob("walkthrough_*.md")) if (sysdir / "e2e_logs").exists() else []

        lines = [
            f"# System Report — {title}",
            "",
            f"> Generated: {now_iso()} · Base URL: `{base}`",
            f"> Screenshots: {shots} PNG · walkthrough logs: {len(logs)}",
            "",
        ]
        if not rows_by_acct:
            print("skip (no csv, keep existing):", sysdir / "SYSTEM_REPORT.md", flush=True)
            continue
        else:
            lines += ["## Accounts exercised (browser walkthrough, 1:1 screenshots)", "",
                      "| Account | Steps | Route actions | Status counts | Walkthrough log |",
                      "|---|---:|---:|---|---|"]
            for acct, rows in rows_by_acct.items():
                nav = [r for r in rows if r.get("action", "").startswith("Navigate route")]
                st = Counter(r.get("status") for r in nav)
                sts = " ".join(f"{k}×{v}" for k, v in sorted(st.items()))
                lines.append(
                    f"| `{acct}` | {len(rows)} | {len(nav)} | {sts} | "
                    f"[walkthrough_{acct}.md](e2e_logs/walkthrough_{acct}.md) |")
            lines.append("")
            # anomalies
            lines += ["## Non-200 route actions", "", "| account | route | status |", "|---|---|---:|"]
            for acct, rows in rows_by_acct.items():
                for r in rows:
                    if r.get("action", "").startswith("Navigate route") and r.get("status") != "200":
                        route = r["action"].replace("Navigate route: ", "")
                        lines.append(f"| {acct} | {route} | {r.get('status')} |")
            lines.append("")
            # anomalies: console errors
            ce = []
            for acct, rows in rows_by_acct.items():
                for r in rows:
                    m = re.search(r"console_errors=(\d+)", r.get("notes", ""))
                    if m and int(m.group(1)) > 0:
                        ce.append((acct, r["action"].replace("Navigate route: ", ""), m.group(1)))
            if ce:
                lines += ["## Console errors (>0)", "", "| account | route | count |", "|---|---|---:|"]
                for a, r, c in ce:
                    lines.append(f"| {a} | {r} | {c} |")
                lines.append("")
        (sysdir / "SYSTEM_REPORT.md").write_text("\n".join(lines) + "\n", encoding="utf-8")
        print("wrote", sysdir / "SYSTEM_REPORT.md", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
