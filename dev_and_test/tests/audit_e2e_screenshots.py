#!/usr/bin/env python3
"""Playwright CI screenshot harness (Rev. 123 — F-187).

Visits each surface, stores screenshots under
dev_and_test/tests/screenshots/current/ and (with --compare) reports the
delta against dev_and_test/tests/screenshots/baselines/.

Graceful when Playwright is not installed: exits 0 with a skip message.
Usage:  python3 audit_e2e_screenshots.py [--compare] [--json]
"""
from __future__ import annotations

import argparse
import hashlib
import json
import os
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
CURRENT_DIR = HERE / "screenshots" / "current"
BASELINE_DIR = HERE / "screenshots" / "baselines"

SURFACES = {
    "public": (os.environ.get("CINEHAUS_URL_PUBLIC", "http://127.0.0.1:8081"), "/"),
    "mgmt": (os.environ.get("CINEHAUS_URL_MGMT", "http://127.0.0.1:8098"), "/"),
    "pos": (os.environ.get("CINEHAUS_URL_POS", "http://127.0.0.1:8099"), "/"),
    "control": (os.environ.get("CINEHAUS_URL_CONTROL", "http://127.0.0.1:8100"), "/"),
    "display": (os.environ.get("CINEHAUS_URL_DISPLAY", "http://127.0.0.1:8101"), "/display"),
}


def sha256(path: Path) -> str:
    return hashlib.sha256(path.read_bytes()).hexdigest()


def capture() -> dict:
    try:
        from playwright.sync_api import sync_playwright
    except ImportError:
        print("playwright not installed — screenshot harness skipped (pip install playwright)")
        return {"skipped": True, "captured": []}
    CURRENT_DIR.mkdir(parents=True, exist_ok=True)
    captured: list[dict] = []
    with sync_playwright() as pw:
        browser = pw.chromium.launch()
        page = browser.new_page(viewport={"width": 1440, "height": 900})
        for name, (base, path) in SURFACES.items():
            try:
                page.goto(base.rstrip("/") + path, timeout=15000)
                target = CURRENT_DIR / f"{name}.png"
                page.screenshot(path=str(target), full_page=True)
                captured.append(
                    {"surface": name, "file": target.name, "bytes": target.stat().st_size,
                     "sha256": sha256(target)}
                )
            except Exception as exc:  # keep the harness alive on one dead surface
                captured.append({"surface": name, "error": str(exc)[:200]})
        browser.close()
    return {"skipped": False, "captured": captured}


def compare(captured: list[dict]) -> list[dict]:
    """Hash-based baseline compare (pixel diffs are documented in baselines/README)."""
    diffs: list[dict] = []
    for item in captured:
        if "file" not in item:
            continue
        baseline = BASELINE_DIR / item["file"]
        if not baseline.is_file():
            diffs.append({"surface": item["surface"], "status": "no_baseline"})
            continue
        same = sha256(baseline) == item["sha256"]
        diffs.append(
            {"surface": item["surface"], "status": "identical" if same else "changed"}
        )
    return diffs


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="Playwright screenshot harness (F-187)")
    parser.add_argument("--compare", action="store_true", help="compare with baselines")
    parser.add_argument("--json", action="store_true")
    ns = parser.parse_args(argv)
    result = capture()
    if ns.compare and not result.get("skipped"):
        result["diffs"] = compare(result["captured"])
    if ns.json:
        print(json.dumps(result, indent=2))
    elif not result.get("skipped"):
        print(f"captured {len(result['captured'])} surface screenshot(s) -> {CURRENT_DIR}")
        for diff in result.get("diffs", []):
            print(f"  {diff['surface']}: {diff['status']}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
