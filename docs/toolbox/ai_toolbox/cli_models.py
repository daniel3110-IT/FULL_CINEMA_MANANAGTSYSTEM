"""CLI handler for the `models` subcommand (Rev. 116c).

Split out of ``cli.py`` to keep that file under the 350-line cap
(AGENTS.md §2d). Lists/searches the model catalog with capabilities and
manages custom models (``--add`` / ``--remove``).
"""

from __future__ import annotations

import json
from typing import Any


def _split_csv(value: str) -> list[str]:
    """Split a comma-separated CLI value into clean non-empty entries."""
    return [v.strip() for v in str(value or "").split(",") if v.strip()]


def cmd_models(ns: Any) -> int:
    """CLI: model catalog with capabilities (search/filter/add/remove)."""
    from .custom_models_store import add_custom_model, remove_custom_model
    from .model_catalog import (ALL_CAPS, cap_label, counts_by_cap,
                                search_models)
    if ns.add_id:
        caps = _split_csv(ns.caps)
        bad = [c for c in caps if c not in ALL_CAPS]
        if bad:
            print(json.dumps({"ok": False,
                              "error": f"Unknown capabilities: {bad}"}))
            return 1
        add_custom_model(ns.add_id, ns.label or ns.add_id,
                         ns.provider or "auto", caps)
        print(f"Custom model saved: {ns.add_id}")
        return 0
    if ns.remove_id:
        removed = remove_custom_model(ns.remove_id)
        print("Custom model removed." if removed else "No such custom model.")
        return 0 if removed else 1
    if ns.stats:
        payload = counts_by_cap()
        if ns.json:
            print(json.dumps(payload, indent=2))
        else:
            for cap in ALL_CAPS:
                print(f"{cap:<18} {cap_label(cap):<14} {payload[cap]} model(s)")
        return 0
    hits = search_models(query=ns.search, cap=ns.cap, provider=ns.provider,
                         media_type=ns.media_type)
    if ns.json:
        print(json.dumps(hits, indent=2, ensure_ascii=False))
        return 0
    if not hits:
        print("No models match.")
        return 1
    print(f"{'Model ID':<44} {'Provider':<12} Capabilities")
    for m in hits:
        caps = ", ".join(m["capabilities"])
        print(f"{m['id']:<44} {m['provider']:<12} {caps}")
    return 0
