"""Simulation container bundles (Rev. 112).

Reads the 10-bundle plan from ``dev_and_test/simulations/sim_state.json``
(``container_bundles``). One bundle = one container that can run several to
all of its functions in parallel (max 10 bundles · 39 functions).
"""
from __future__ import annotations

import json
from dataclasses import dataclass, field
from pathlib import Path

from core import paths


@dataclass
class Bundle:
    """One simulation container bundle (group of functions)."""

    id: str
    group: str
    functions: list[str] = field(default_factory=list)

    def count(self) -> int:
        return len(self.functions)


def _state_file() -> Path:
    return paths.dev_and_test() / "simulations" / "sim_state.json"


def load_bundles() -> list[Bundle]:
    """Return the bundle plan; empty list when the state file is missing."""
    try:
        raw = json.loads(_state_file().read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return []
    section = raw.get("container_bundles", {}) if isinstance(raw, dict) else {}
    out: list[Bundle] = []
    for entry in section.get("bundles", []):
        if not isinstance(entry, dict):
            continue
        funcs = entry.get("functions", [])
        out.append(
            Bundle(
                id=str(entry.get("id", "")),
                group=str(entry.get("group", "")),
                functions=[str(f) for f in funcs] if isinstance(funcs, list) else [],
            )
        )
    return out


def find_bundle(bundle_id: str) -> Bundle | None:
    """Resolve one bundle by id (exact match)."""
    for bundle in load_bundles():
        if bundle.id == bundle_id:
            return bundle
    return None


def max_containers() -> int:
    """Configured maximum number of simulation containers (default 10)."""
    try:
        raw = json.loads(_state_file().read_text(encoding="utf-8"))
        return int(raw.get("container_bundles", {}).get("max_containers", 10))
    except (OSError, ValueError, TypeError):
        return 10
