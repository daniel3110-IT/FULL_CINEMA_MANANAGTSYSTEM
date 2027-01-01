#!/usr/bin/env python3
"""Extra probes: display root, pos route across surfaces, API device public."""
from __future__ import annotations

import json
import sys
import time
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
from cdp import CDP  # noqa: E402

ROOT = HERE.parent
CDP_BASE = "http://127.0.0.1:9333"


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def main() -> int:
    out = ROOT / "logs" / "surface_probes.md"
    shots = ROOT / "05_kino_display" / "screenshots" / "root"
    shots.mkdir(parents=True, exist_ok=True)
    lines = [
        "# Surface probes — display root, pos route, API",
        "",
        f"> Generated {now_iso()}",
        "",
        "| probe | url | http | title | screenshot |",
        "|---|---|---:|---|---|",
    ]
    cdp = CDP(CDP_BASE)
    page = cdp.new_page()
    page.set_viewport(1920, 1080)
    try:
        probes = [
            ("display_root", "http://localhost:8101/", True),
            ("display_key", "http://localhost:8101/index.php?key=RNNTKC7Q", False),
            ("pos_root", "http://localhost:8099/", False),
            ("public_pos", "http://localhost:8081/?seite=pos", False),
            ("public_api_device", "http://localhost:8081/?seite=api_device_public", False),
        ]
        for name, url, shot in probes:
            st = page.navigate(url, settle=1.2)
            try:
                title = page.evaluate("document.title") or ""
            except Exception:
                title = ""
            shotname = ""
            if shot:
                ok = page.screenshot(str(shots / f"{name}.png"), full_page=True)
                shotname = f"05_kino_display/screenshots/root/{name}.png" if ok else ""
            lines.append(f"| {name} | {url} | {st} | {title!r} | {shotname} |")
            print(name, st, title, flush=True)
    finally:
        try:
            page.close()
        except Exception:
            pass
        try:
            cdp.ws.close()
        except Exception:
            pass
    out.write_text("\n".join(lines) + "\n", encoding="utf-8")
    print("PROBES DONE", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
