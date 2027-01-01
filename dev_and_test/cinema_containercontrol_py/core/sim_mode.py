"""Dual-mode simulation orchestration (Rev. 123 — F-201, F-168, F-180).

Two explicit operating modes, stored in ``sim_state.json`` → ``controller.mode``
(single source of truth per SIMULATION_CONTROLLER_PROTOCOL.md §7):

* ``test``       — Test/Chaos (F-169, F-170, F-180): short-lived, deterministic
                   QA/stress testing, strictly bound by the <=10 events/cycle
                   guard (``controller.max_events_per_cycle``) + auto-stop timers.
* ``continuous`` — Continuous Guest & Event Sim (F-201): long-running
                   ("Always-On") background simulation for live demos and
                   realistic cinema operations — NOT bound by the short-cycle
                   10-event test lock.

Headless-safe: stdlib only, works without the GUI (CLI + tests).
"""
from __future__ import annotations

import json
from dataclasses import dataclass, field
from pathlib import Path

from core import paths

MODE_TEST = "test"
MODE_CONTINUOUS = "continuous"
VALID_MODES = (MODE_TEST, MODE_CONTINUOUS)
DEFAULT_MAX_EVENTS = 10

# F-201 guest journey scenarios (ticket purchase, concessions/POS, gate QR/NFC
# scan, hall occupancy, foyer signage playlists F-175, transit/seat maps F-178).
DEFAULT_GUEST_SCENARIOS = (
    "ticket_purchase",
    "concession_pos",
    "gate_scan_qr_nfc",
    "hall_occupancy",
    "foyer_signage_playlist",
    "transit_seat_map",
)


def state_file() -> Path:
    """Canonical simulation state file (dev_and_test/simulations/sim_state.json)."""
    return paths.dev_and_test() / "simulations" / "sim_state.json"


def _load_raw() -> dict:
    try:
        raw = json.loads(state_file().read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return {}
    return raw if isinstance(raw, dict) else {}


def _save_raw(raw: dict) -> bool:
    try:
        text = json.dumps(raw, indent=2, ensure_ascii=False) + "\n"
        state_file().write_text(text, encoding="utf-8")
        return True
    except OSError:
        return False


@dataclass
class SimControllerState:
    """Controller view of the persisted dual-mode state."""

    mode: str = MODE_TEST
    max_events_per_cycle: int = DEFAULT_MAX_EVENTS
    continuous_enabled: bool = False
    guest_scenarios: list[str] = field(
        default_factory=lambda: list(DEFAULT_GUEST_SCENARIOS)
    )
    interval_seconds: int = 30


def load_state() -> SimControllerState:
    """Read controller mode + continuous-sim config from sim_state.json."""
    raw = _load_raw()
    controller = raw.get("controller")
    controller = controller if isinstance(controller, dict) else {}
    continuous = raw.get("continuous_sim")
    continuous = continuous if isinstance(continuous, dict) else {}
    mode = str(controller.get("mode", MODE_TEST))
    if mode not in VALID_MODES:
        mode = MODE_TEST
    try:
        max_events = int(controller.get("max_events_per_cycle", DEFAULT_MAX_EVENTS))
    except (TypeError, ValueError):
        max_events = DEFAULT_MAX_EVENTS
    scenarios = continuous.get("scenarios")
    if not isinstance(scenarios, list) or not scenarios:
        scenarios = list(DEFAULT_GUEST_SCENARIOS)
    try:
        interval = int(continuous.get("interval_seconds", 30) or 30)
    except (TypeError, ValueError):
        interval = 30
    return SimControllerState(
        mode=mode,
        max_events_per_cycle=max(1, max_events),
        continuous_enabled=bool(continuous.get("enabled", mode == MODE_CONTINUOUS)),
        guest_scenarios=[str(s) for s in scenarios],
        interval_seconds=max(1, interval),
    )


def set_mode(mode: str) -> tuple[bool, str]:
    """Persist ``controller.mode`` (+ ``continuous_sim.enabled`` mirror)."""
    if mode not in VALID_MODES:
        return False, f"invalid mode: {mode!r} (allowed: {'|'.join(VALID_MODES)})"
    raw = _load_raw()
    controller = raw.setdefault("controller", {})
    if not isinstance(controller, dict):
        controller = {}
        raw["controller"] = controller
    controller["mode"] = mode
    continuous = raw.setdefault("continuous_sim", {})
    if not isinstance(continuous, dict):
        continuous = {}
        raw["continuous_sim"] = continuous
    continuous["enabled"] = mode == MODE_CONTINUOUS
    if not isinstance(continuous.get("scenarios"), list):
        continuous["scenarios"] = list(DEFAULT_GUEST_SCENARIOS)
    continuous.setdefault("interval_seconds", 30)
    if not _save_raw(raw):
        return False, f"cannot write {state_file()}"
    return True, f"simulation mode → {mode}"


def event_guard(event_count: int, mode: str | None = None) -> tuple[bool, str]:
    """<=10 events/cycle guard — enforced in Test/Chaos mode only (F-180/F-201)."""
    state = load_state()
    active = state.mode if mode is None else mode
    if active == MODE_CONTINUOUS:
        return True, "continuous mode — event guard not applied (F-201)"
    if event_count > state.max_events_per_cycle:
        return False, (
            f"event guard: {event_count} > max_events_per_cycle "
            f"({state.max_events_per_cycle}) — Test/Chaos mode"
        )
    return True, f"event guard ok ({event_count}/{state.max_events_per_cycle})"


def guard_scope() -> str:
    """Human-readable statement of which mode the 10-event lock applies to."""
    state = load_state()
    if state.mode == MODE_CONTINUOUS:
        return "event guard inactive (continuous guest & event mode, F-201)"
    return f"event guard active ({state.max_events_per_cycle} events/cycle, Test/Chaos)"


def status() -> dict:
    """Non-secret overview for CLI / GUI status lines."""
    state = load_state()
    return {
        "mode": state.mode,
        "max_events_per_cycle": state.max_events_per_cycle,
        "continuous_enabled": state.continuous_enabled,
        "guest_scenarios": state.guest_scenarios,
        "interval_seconds": state.interval_seconds,
        "guard_scope": guard_scope(),
        "state_file": str(state_file()),
    }
