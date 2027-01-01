#!/usr/bin/env python3
"""axe-core accessibility audit runner (Rev. 123 — F-177).

Runs an axe-core pass per surface and diffs the violation count against
dev_and_test/tests/a11y_results/baseline.json. Needs Playwright; the axe-core
script is loaded from dev_and_test/tests/a11y/axe.min.js (no CDN egress).

Graceful when dependencies are missing: exits 0 with a skip message.
Usage:  python3 a11y_axe_audit.py [--json] [--update-baseline]
"""
from __future__ import annotations

import argparse
import json
import os
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
AXE_JS = HERE / "a11y" / "axe.min.js"
RESULTS_DIR = HERE / "a11y_results"
BASELINE = RESULTS_DIR / "baseline.json"

SURFACES = {
    "public": (os.environ.get("CINEHAUS_URL_PUBLIC", "http://127.0.0.1:8081"), "/"),
    "mgmt": (os.environ.get("CINEHAUS_URL_MGMT", "http://127.0.0.1:8098"), "/"),
    "pos": (os.environ.get("CINEHAUS_URL_POS", "http://127.0.0.1:8099"), "/"),
    "control": (os.environ.get("CINEHAUS_URL_CONTROL", "http://127.0.0.1:8100"), "/"),
    "display": (os.environ.get("CINEHAUS_URL_DISPLAY", "http://127.0.0.1:8101"), "/display"),
}

AXE_RUN_JS = """
async () => {
  return await axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa'] } });
}
"""


def load_baseline() -> dict:
    try:
        raw = json.loads(BASELINE.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return {}
    return raw if isinstance(raw, dict) else {}


def run_audit() -> dict:
    if not AXE_JS.is_file():
        print(f"axe script missing ({AXE_JS}) — audit skipped")
        return {"skipped": True}
    try:
        from playwright.sync_api import sync_playwright
    except ImportError:
        print("playwright not installed — a11y audit skipped (pip install playwright)")
        return {"skipped": True}
    results: dict[str, int] = {}
    with sync_playwright() as pw:
        browser = pw.chromium.launch()
        page = browser.new_page()
        for name, (base, path) in SURFACES.items():
            try:
                page.goto(base.rstrip("/") + path, timeout=15000)
                page.add_script_tag(path=str(AXE_JS))
                outcome = page.evaluate(AXE_RUN_JS)
                results[name] = len(outcome.get("violations", []))
            except Exception:
                results[name] = -1  # surface unreachable
        browser.close()
    return {"skipped": False, "violations": results}


def diff(baseline: dict, current: dict) -> dict:
    out: dict[str, dict] = {}
    for name, count in current.items():
        base = baseline.get(name)
        out[name] = {
            "baseline": base,
            "current": count,
            "new_violations": None if base is None or count < 0 else max(0, count - base),
        }
    return out


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="axe-core accessibility audit (F-177)")
    parser.add_argument("--json", action="store_true")
    parser.add_argument("--update-baseline", action="store_true")
    ns = parser.parse_args(argv)
    result = run_audit()
    if result.get("skipped"):
        return 0
    baseline = load_baseline()
    result["diff"] = diff(baseline, result["violations"])
    RESULTS_DIR.mkdir(parents=True, exist_ok=True)
    (RESULTS_DIR / "current.json").write_text(json.dumps(result, indent=2) + "\n",
                                             encoding="utf-8")
    if ns.update_baseline:
        BASELINE.write_text(json.dumps(result["violations"], indent=2) + "\n",
                            encoding="utf-8")
    if ns.json:
        print(json.dumps(result, indent=2))
    else:
        for name, row in result["diff"].items():
            print(f"  {name:<8} violations={row['current']} baseline={row['baseline']}"
                  f" new={row['new_violations']}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
