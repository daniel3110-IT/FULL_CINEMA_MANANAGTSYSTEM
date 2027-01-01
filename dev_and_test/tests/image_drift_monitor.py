#!/usr/bin/env python3
"""Container image version drift monitor (Rev. 123 — F-192).

Parses every ``image:`` line from the dev compose files, reports tag drift
(unpinned ``:latest`` / missing tag) with an update PR checklist hint.
Advisory by default; ``--strict`` exits 1 when unpinned images exist.

Usage:  python3 image_drift_monitor.py [--json] [--strict]
"""
from __future__ import annotations

import argparse
import json
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent.parent
COMPOSE_FILES = (
    ROOT / "dev_and_test" / "docker_containers" / "docker-compose.yml",
    ROOT / "dev_and_test" / "docker_containers" / "docker-compose.sim-bundles.yml",
)
IMAGE_RE = re.compile(r"^\s+image:\s*['\"]?([^\s'\"]+)['\"]?\s*$")


def scan_images() -> list[dict]:
    out: list[dict] = []
    for path in COMPOSE_FILES:
        if not path.is_file():
            continue
        for lineno, line in enumerate(path.read_text(encoding="utf-8").splitlines(), 1):
            match = IMAGE_RE.match(line)
            if not match:
                continue
            image = match.group(1)
            if image.startswith("build") or "$" in image or image.startswith("."):
                continue
            tag = ""
            if ":" in image.rsplit("/", 1)[-1]:
                tag = image.rsplit(":", 1)[1]
            out.append(
                {
                    "file": path.name,
                    "line": lineno,
                    "image": image,
                    "tag": tag or "(none)",
                    "pinned": bool(tag) and tag != "latest",
                }
            )
    return out


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="Image version drift monitor (F-192)")
    parser.add_argument("--json", action="store_true")
    parser.add_argument("--strict", action="store_true",
                        help="exit 1 when unpinned (:latest / no tag) images exist")
    ns = parser.parse_args(argv)
    images = scan_images()
    unpinned = [item for item in images if not item["pinned"]]
    if ns.json:
        print(json.dumps({"images": images, "unpinned": unpinned}, indent=2))
    else:
        print(f"image drift monitor — {len(images)} image(s), {len(unpinned)} unpinned")
        for item in images:
            flag = "ok" if item["pinned"] else "DRIFT"
            print(f"  {item['file']}:{item['line']}  {item['image']}  [{flag}]")
        if unpinned:
            print("update PR checklist: bump the tag in the compose file, rebuild, re-run smoke tests")
    return 1 if ns.strict and unpinned else 0


if __name__ == "__main__":
    sys.exit(main())
