"""Switch state, presets, dependency graph, integration flags.

Persists switches to ``<config_dir>/switches.json`` — separate from the legacy
~/.config/cinehaus/control_center.json so the old and new tool can coexist.
"""
from __future__ import annotations

import json
import os
from pathlib import Path

from core import paths
from core.registry import Registry

PRESET_LABELS = [("full", "Full"), ("core", "Core Only"), ("custom", "Custom")]


class StateModel:
    def __init__(self, registry: Registry, state_path: Path | None = None,
                 switch: dict[str, bool] | None = None):
        self.state_path = state_path if state_path is not None else paths.switches_file()
        if switch is not None:
            self.switch = dict(switch)
            return
        saved = self._load_switches(self.state_path)
        self.switch: dict[str, bool] = {}
        for sid, svc in registry.services.items():
            if svc.locked:
                self.switch[sid] = True
            else:
                self.switch[sid] = saved.get(sid, svc.default_on)

    @staticmethod
    def _load_switches(path: Path) -> dict[str, bool]:
        try:
            raw = json.loads(path.read_text(encoding="utf-8"))
        except (OSError, json.JSONDecodeError):
            return {}
        switches = raw.get("switches") if isinstance(raw, dict) else None
        if not isinstance(switches, dict):
            return {}
        return {str(k): v for k, v in switches.items() if isinstance(v, bool)}

    def save(self) -> bool:
        try:
            self.state_path.parent.mkdir(parents=True, exist_ok=True)
        except OSError:
            return False
        payload = {"version": 2, "switches": self.switch}
        tmp = self.state_path.with_suffix(".tmp")
        try:
            tmp.write_text(json.dumps(payload, indent=2) + "\n", encoding="utf-8")
            os.replace(tmp, self.state_path)
        except OSError:
            return False
        return True

    # -------------------------------------------------- dependency graph ---

    def effective(self, registry: Registry, sid: str) -> bool:
        return self._effective_rec(registry, sid, set())

    def _effective_rec(self, registry: Registry, sid: str, seen: set[str]) -> bool:
        if sid in seen or sid not in registry.services:
            return False
        svc = registry.services[sid]
        own_on = self.switch.get(sid, False)
        # Dependencies are auto-implied: if a switched-ON service needs this
        # one (transitively), it is effective too.
        if not own_on and not self._required_by_on_service(registry, sid):
            return False
        seen.add(sid)
        ok = all(self._effective_rec(registry, parent, seen) for parent in svc.depends_on)
        seen.discard(sid)
        return ok

    def _required_by_on_service(self, registry: Registry, sid: str) -> bool:
        """Is ``sid`` a (transitive) dependency of any switched-ON service?"""

        def reach(frm: str, target: str, depth: int) -> bool:
            if depth > 8:
                return False
            svc = registry.services.get(frm)
            if svc is None:
                return False
            return any(
                dep == target or reach(dep, target, depth + 1) for dep in svc.depends_on
            )

        return any(
            svc.id != sid
            and self.switch.get(svc.id, False)
            and reach(svc.id, sid, 0)
            for svc in registry.all()
        )

    def disabled_by_dependency(self, registry: Registry, sid: str) -> bool:
        svc = registry.services.get(sid)
        if svc is None:
            return False
        return any(not self.effective(registry, parent) for parent in svc.depends_on)

    # ------------------------------------------------- switches and presets ---

    def set_switch(self, registry: Registry, sid: str, value: bool) -> bool:
        svc = registry.services.get(sid)
        locked = bool(svc and svc.locked)
        nxt = True if locked else value
        self.switch[sid] = nxt
        self.save()
        return nxt

    def core_ids(self, registry: Registry) -> set[str]:
        return {s.id for s in registry.all() if s.locked or s.core_preset}

    def preset(self, registry: Registry, name: str) -> None:
        if name == "custom":
            return
        keep = self.core_ids(registry) if name == "core" else set(registry.services.keys())
        for sid in registry.services:
            self.switch[sid] = sid in keep
        self.save()

    def current_preset(self, registry: Registry) -> str:
        on = {sid for sid, value in self.switch.items() if value}
        all_ids = set(registry.services.keys())
        if on == all_ids:
            return "full"
        if on == self.core_ids(registry):
            return "core"
        return "custom"

    def preset_label(self, registry: Registry) -> str:
        key = self.current_preset(registry)
        return next((label for k, label in PRESET_LABELS if k == key), "Custom")

    def plan(self, registry: Registry) -> list[tuple[str, list[str]]]:
        """Effective (switched-ON) services grouped by stack (insertion order)."""
        out: list[tuple[str, list[str]]] = []
        for svc in registry.all():
            if not self.effective(registry, svc.id):
                continue
            for stack, ids in out:
                if stack == svc.stack:
                    ids.append(svc.id)
                    break
            else:
                out.append((svc.stack, [svc.id]))
        return out

    def effective_in_group(self, registry: Registry, gid: str) -> list[str]:
        return [
            svc.id
            for svc in registry.all()
            if svc.group == gid and self.effective(registry, svc.id)
        ]

    # ------------------------------------------------- integration flags ---

    def integrations_flags(self, registry: Registry) -> dict:
        """Flags for ``<compose dir>/integrations.json`` — preserves unknown keys."""
        flags = _existing_flags_map()
        eff = lambda sid: sid in registry.services and self.effective(registry, sid)  # noqa: E731
        llm = flags.get("llm") if isinstance(flags.get("llm"), bool) else True
        flags["ldap"] = bool(eff("ldap"))
        flags["nextcloud"] = bool(eff("nextcloud"))
        flags["payment_sim"] = bool(eff("sim-payment"))
        flags["mail_sim"] = bool(eff("sim-mail"))
        flags["llm"] = bool(llm)
        flags["office"] = bool(eff("collabora"))
        flags["talk"] = False
        return flags

    def write_integrations_json(self, registry: Registry) -> Path:
        target = paths.integrations_file()
        target.parent.mkdir(parents=True, exist_ok=True)
        payload = {"version": 1, "flags": self.integrations_flags(registry)}
        tmp = target.with_suffix(".json.tmp")
        tmp.write_text(json.dumps(payload, indent=2) + "\n", encoding="utf-8")
        os.replace(tmp, target)
        return target


def _existing_flags_map() -> dict:
    try:
        raw = json.loads(paths.integrations_file().read_text(encoding="utf-8"))
    except (OSError, json.JSONDecodeError):
        return {}
    flags = raw.get("flags") if isinstance(raw, dict) else None
    return dict(flags) if isinstance(flags, dict) else {}


def read_integration_flag(flag: str) -> bool:
    """Read one flag from ``<compose dir>/integrations.json`` (false when missing)."""
    value = _existing_flags_map().get(flag)
    return bool(value) if isinstance(value, bool) else False


def set_integration_flag(flag: str, enabled: bool) -> bool:
    """Merge one flag into integrations.json (atomic temp-file replace)."""
    target = paths.integrations_file()
    try:
        raw = json.loads(target.read_text(encoding="utf-8"))
        if not isinstance(raw, dict):
            raise ValueError("not an object")
    except (OSError, ValueError, json.JSONDecodeError):
        raw = {"version": 1, "flags": {}}
    flags = raw.get("flags")
    if not isinstance(flags, dict):
        flags = {}
        raw["flags"] = flags
    flags[flag] = bool(enabled)
    try:
        target.parent.mkdir(parents=True, exist_ok=True)
        tmp = target.with_suffix(".json.tmp")
        tmp.write_text(json.dumps(raw, indent=2) + "\n", encoding="utf-8")
        os.replace(tmp, target)
    except OSError:
        return False
    return True
