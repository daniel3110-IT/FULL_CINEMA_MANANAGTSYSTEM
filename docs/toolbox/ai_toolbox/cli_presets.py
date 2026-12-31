"""CLI: list creative presets (camera / effect / image action)."""

from __future__ import annotations

import json
from typing import Any

from .camera_presets import list_cameras
from .effect_presets import list_effects
from .image_actions import list_actions


def add_presets_parser(sub: Any) -> None:
    """Register the ``presets`` subcommand."""
    ps = sub.add_parser(
        "presets", help="List creative presets (camera/effect/image action)")
    ps.add_argument("--kind", default="all",
                    choices=["all", "camera", "effect", "action"])
    ps.add_argument("--search", default="",
                    help="Filter slug/label/group (case-insensitive)")
    ps.add_argument("--json", action="store_true")


def cmd_presets(ns: Any) -> int:
    """Print preset catalogues (slugs + labels) as text or JSON."""
    kind = getattr(ns, "kind", "all") or "all"
    query = str(getattr(ns, "search", "") or "").strip().lower()
    data: dict[str, list[dict[str, str]]] = {}
    if kind in ("all", "camera"):
        data["camera"] = list_cameras()
    if kind in ("all", "effect"):
        data["effect"] = list_effects()
    if kind in ("all", "action"):
        data["action"] = list_actions()
    if query:
        data = {group: [row for row in rows
                        if query in row["slug"].lower()
                        or query in row["label"].lower()
                        or query in str(row.get("group", "")).lower()]
                for group, rows in data.items()}
    if getattr(ns, "json", False):
        print(json.dumps(data, indent=2, ensure_ascii=False))
        return 0
    for group, rows in data.items():
        print(f"== {group} ({len(rows)}) ==")
        for row in rows:
            extra = row.get("group", "")
            suffix = f" · {extra}" if extra else ""
            print(f"  {row['slug']:<24} {row['label']}{suffix}")
    return 0
