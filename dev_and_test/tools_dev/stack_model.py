#!/usr/bin/env python3
"""
CINEHAUS stack model – pure logic for the Control Center (Rev. 39).

No tkinter, no subprocess, no network: this module only answers
"which service is switched on, what would that cost in RAM, and which
docker compose/simctl calls does that imply?". That makes it unit-testable
without a display or a Docker daemon (dev_and_test/tests/test_stack_model.py).

Single source of truth: dev_and_test/tools_dev/stack_registry.json (committed).
Persisted user state:   ~/.config/cinehaus/control_center.json (never in repo).

Paths can be overridden for tests via:
  CINEHAUS_STACK_REGISTRY   (registry file)
  CINEHAUS_STATE            (state file)
  CINEHAUS_COMPOSE_DIR      (dev compose project directory)

See docs/00_future_project/AUDIT_FIX_PLAN.md §4 for the design contract:
UI-1 … UI-8 (per-container switch, core preset, dependency greying,
presets, budget guard, footer flag preview).
"""

from __future__ import annotations

import json
import os
from collections.abc import Sequence
from dataclasses import dataclass, field
from pathlib import Path

MODULE_DIR = Path(__file__).resolve().parent
REPO_ROOT = MODULE_DIR.parent
DEFAULT_REGISTRY = MODULE_DIR / "stack_registry.json"
DEFAULT_STATE = Path.home() / ".config" / "cinehaus" / "control_center.json"


# ---------------------------------------------------------------------------
# Rev. 47: the dev/test assets moved to dev_and_test/ (Rev. 46 consolidation),
# so the canonical dev compose project is dev_and_test/docker_containers/. Rev. 46
# removed the compat symlinks (tools/, tests/, simulations/, docker/dev) — the
# legacy candidates below stay only as fallbacks for old checkouts. Layouts:
#   <dev_and_test>/docker_containers     – canonical layout (this module in tools_dev/)
#   <repo root>/docker/dev        – legacy layout (old tools/ + docker/dev)
#   <checkout>/docker/dev         – legacy checkout (tools/ next to docker/dev)
# ---------------------------------------------------------------------------
def compose_dir_candidates(module_dir: Path) -> tuple[Path, ...]:
    """Search order for the dev compose project, derived from a tools dir."""
    base = Path(module_dir).resolve().parent
    return (base / "docker_containers",
            base.parent / "docker" / "dev",
            base / "docker" / "dev")


def resolve_compose_dir(candidates: Sequence[Path] | None = None) -> Path:
    """CINEHAUS_COMPOSE_DIR override, else the first candidate that exists."""
    override = os.environ.get("CINEHAUS_COMPOSE_DIR", "").strip()
    if override:
        return Path(override)
    options = tuple(candidates) if candidates else compose_dir_candidates(MODULE_DIR)
    for option in options:
        if option.is_dir():
            return option
    return options[0]      # nothing found – keep the primary for error messages


COMPOSE_DIR_CANDIDATES = compose_dir_candidates(MODULE_DIR)
COMPOSE_DIR = resolve_compose_dir(COMPOSE_DIR_CANDIDATES)


def _registry_path() -> Path:
    override = os.environ.get("CINEHAUS_STACK_REGISTRY", "").strip()
    return Path(override) if override else DEFAULT_REGISTRY


def _state_path() -> Path:
    override = os.environ.get("CINEHAUS_STATE", "").strip()
    return Path(override) if override else DEFAULT_STATE


@dataclass
class Service:
    """One row of the registry (§4.2)."""

    id: str
    label: str
    stack: str
    tier: str
    default_on: bool = True
    locked: bool = False
    # Rev. 41: row belongs to the "Core only" preset even when it is unlocked
    # (web/db are freely switchable but still define the minimal stack).
    core_preset: bool = False
    profile: str | None = None
    ram_mb: int = 0
    depends_on: list[str] = field(default_factory=list)
    probe: str | None = None
    compose_dir_env: str | None = None
    endpoint: str = ""
    # Rev. 60C (T4.3): GUI container group — core | identity | tools (default tools).
    group: str = "tools"

    @property
    def is_core(self) -> bool:
        return self.tier == "core"

    @property
    def ram_label(self) -> str:
        return f"{self.ram_mb} MB" if self.ram_mb else "—"


class StackModel:
    """Switch state + derived plan for the whole stack."""

    def __init__(self, registry_path: Path | None = None,
                 state_path: Path | None = None) -> None:
        self.registry_path = Path(registry_path) if registry_path else _registry_path()
        self.state_path = Path(state_path) if state_path else _state_path()
        raw = json.loads(self.registry_path.read_text(encoding="utf-8"))
        self.budget_mb: int = int(raw.get("budget_mb", 5200))
        self.services: dict[str, Service] = {}
        for entry in raw.get("services", []):
            service = Service(**entry)
            self.services[service.id] = service
        saved = self._load_state()
        # Default ON unless the user explicitly saved OFF; locked = always ON.
        self.switch: dict[str, bool] = {
            sid: True if svc.locked else bool(saved.get(sid, svc.default_on))
            for sid, svc in self.services.items()
        }

    # ------------------------------------------------------------ state ----
    def _load_state(self) -> dict[str, bool]:
        if not self.state_path.is_file():
            return {}
        try:
            raw = json.loads(self.state_path.read_text(encoding="utf-8"))
        except (OSError, json.JSONDecodeError):
            return {}
        switches = raw.get("switches", {})
        return switches if isinstance(switches, dict) else {}

    def save(self) -> None:
        self.state_path.parent.mkdir(parents=True, exist_ok=True)
        payload = {"version": 1, "switches": self.switch}
        tmp = self.state_path.with_suffix(".tmp")
        tmp.write_text(json.dumps(payload, indent=2), encoding="utf-8")
        tmp.replace(self.state_path)   # atomic

    # ----------------------------------------------------------- model ----
    def ordered_ids(self) -> list[str]:
        return list(self.services.keys())

    def service(self, sid: str) -> Service:
        if sid not in self.services:
            raise KeyError(f"unknown service id: {sid}")
        return self.services[sid]

    def effective(self, sid: str) -> bool:
        """ON only if own switch is ON and ALL parents are effective."""
        return self._effective(sid, set())

    def _effective(self, sid: str, seen: set[str]) -> bool:
        if sid in seen:                      # cycle guard (registry bug)
            return False
        seen = seen | {sid}
        svc = self.service(sid)
        if not self.switch.get(sid, False):
            return False
        return all(self._effective(parent, seen) for parent in svc.depends_on)

    def disabled_by_dependency(self, sid: str) -> bool:
        """True when a parent is switched OFF (row shown greyed, UI-4)."""
        svc = self.service(sid)
        return any(not self.effective(parent) for parent in svc.depends_on)

    def toggle(self, sid: str) -> bool:
        if self.service(sid).locked:
            return self.switch[sid]
        self.switch[sid] = not self.switch.get(sid, False)
        self.save()
        return self.switch[sid]

    def set_switch(self, sid: str, value: bool) -> bool:
        if self.service(sid).locked:
            self.switch[sid] = True
            return True
        self.switch[sid] = bool(value)
        self.save()
        return self.switch[sid]

    def preset(self, name: str) -> None:
        """'full' (all ON) | 'core' (core rows only) | 'custom' (no change).

        Rev. 41: 'core' = locked rows OR rows flagged core_preset (web/db), so
        the preset keeps planning the minimal stack although web/db are
        switchable now.
        """
        if name == "custom":
            return
        keep = self._core_ids() if name == "core" else set(self.services)
        for sid in self.services:
            self.switch[sid] = sid in keep
        self.save()

    def _core_ids(self) -> set[str]:
        """Rows that stay ON in the 'Core only' preset (Rev. 41)."""
        return {sid for sid, svc in self.services.items()
                if svc.locked or svc.core_preset}

    def current_preset(self) -> str:
        on = {sid for sid, value in self.switch.items() if value}
        if on == set(self.services):
            return "full"
        if on == self._core_ids():
            return "core"
        return "custom"

    # ---------------------------------------------------------- budget ----
    def planned_ram_mb(self) -> int:
        return sum(svc.ram_mb for sid, svc in self.services.items()
                   if self.effective(sid))

    def budget_percent(self) -> float:
        if self.budget_mb <= 0:
            return 0.0
        return 100.0 * self.planned_ram_mb() / self.budget_mb

    def budget_level(self) -> str:
        """'ok' (<=85 %), 'warn' (>85 %), 'over' (>100 %) – UI-6."""
        pct = self.budget_percent()
        if pct > 100.0:
            return "over"
        if pct > 85.0:
            return "warn"
        return "ok"

    # ------------------------------------------------------------ plan ----
    def plan(self) -> dict[str, list[str]]:
        """Group effective services by stack → executor input.

        Rev. 49: Mailcow wurde komplett entfernt — es gibt keinen `mailcow`-Stack
        mehr (nur noch `dev`, `sim` und `host`).
        """
        out: dict[str, list[str]] = {"dev": [], "sim": [], "host": []}
        for sid, svc in self.services.items():
            if self.effective(sid):
                out.setdefault(svc.stack, []).append(sid)
        return out

    def integrations_flags(self) -> dict[str, bool]:
        """Flags written to dev_and_test/docker_containers/integrations.json for the PHP webapp (§5.2)."""

        def eff(sid: str) -> bool:
            return sid in self.services and self.effective(sid)

        return {
            "ldap": eff("ldap"),
            "nextcloud": eff("nextcloud"),
            "payment_sim": eff("sim-payment"),
            "mail_sim": eff("sim-mail"),
            # Rev. 41: LLM is no container/probe in the Control Center any
            # more. AI endpoints are configured dynamically in the admin
            # panel (Management-Interface → KI); the webapp still gates the chat on
            # ki_aktiv + provider health (app/includes/footer.php).
            "llm": True,
            "office": eff("collabora"),
            "talk": eff("coturn"),
        }

    def write_integrations_json(self, target: Path | None = None) -> Path:
        """Atomic write of <compose dir>/integrations.json (BEFORE compose up)."""
        target = (Path(target) if target
                  else COMPOSE_DIR / "integrations.json")
        target.parent.mkdir(parents=True, exist_ok=True)
        payload = {"version": 1, "flags": self.integrations_flags()}
        tmp = target.with_suffix(".tmp")
        tmp.write_text(json.dumps(payload, indent=2), encoding="utf-8")
        tmp.replace(target)
        return target

    def row_summary(self, sid: str) -> dict[str, str | bool]:
        """Everything a UI row needs, without touching tkinter."""
        svc = self.service(sid)
        return {
            "id": sid,
            "label": svc.label,
            "tier": svc.tier,
            "switch": self.switch.get(sid, False),
            "locked": svc.locked,
            "effective": self.effective(sid),
            "disabled": self.disabled_by_dependency(sid),
            "ram": svc.ram_label,
            "endpoint": svc.endpoint,
        }
