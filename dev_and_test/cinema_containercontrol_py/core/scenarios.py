"""Chaos scenario triggers + Quick Launch targets.

Headless-safe: data + HTTP helpers work without the GUI. Every trigger
POSTs a JSON event to a simulator from the fleet (ports 9000-9033).
"""
from __future__ import annotations

import json
import subprocess
import sys
from dataclasses import dataclass

from core import paths
from core.http_client import post_json
from core.registry import Registry

CHAOS = "http://127.0.0.1:9025"
_TSE = "http://127.0.0.1:9006"
_RACE = "http://127.0.0.1:9012"
_SEPA = "http://127.0.0.1:9013"
_SPLIT = "http://127.0.0.1:9028"
_BOT = "http://127.0.0.1:9027"
_TURNSTILE = "http://127.0.0.1:9016"
_DISPENSER = "http://127.0.0.1:9031"


@dataclass
class Scenario:
    name: str
    base: str
    payload: dict
    path: str = "/event"


def _sc(name: str, base: str, payload: dict) -> Scenario:
    return Scenario(name=name, base=base, payload=payload)


def scenario_groups() -> list[tuple[str, list[Scenario]]]:
    """Scenario groups (name, triggers) — same catalogue as the Rust app."""
    return [
        (
            "Hardware Failure",
            [
                _sc("Projector crash (hall 1-4)", CHAOS,
                    {"event": "projector_crash", "extra": {"halls": [1, 2, 3, 4]}}),
                _sc("AC failure 30 C", CHAOS,
                    {"event": "ac_failure", "extra": {"target_temp": 30}}),
                _sc("Seat contamination row 4", CHAOS,
                    {"event": "seat_contamination", "extra": {"row": 4}}),
                _sc("KDM expiry", CHAOS, {"event": "kdm_expiry"}),
                _sc("POS printer paper-out", _TSE, {"event": "paper_out"}),
            ],
        ),
        (
            "Environmental",
            [
                _sc("Temperature override 30 C", CHAOS,
                    {"event": "override", "extra": {"temperature": 30}}),
                _sc("CO2 override 1600 ppm", CHAOS,
                    {"event": "override", "extra": {"co2": 1600}}),
                _sc("Dispenser drain", _DISPENSER, {"event": "drain"}),
            ],
        ),
        (
            "Payment",
            [
                _sc("Payment webhook race", _RACE, {"event": "webhook_race"}),
                _sc("SEPA payout", _SEPA, {"event": "payout"}),
                _sc("Split-brain conflict", _SPLIT, {"event": "split_brain"}),
            ],
        ),
        (
            "Crowd",
            [
                _sc("Ticket rush (1,000 users)", _BOT,
                    {"event": "ticket_rush", "extra": {"users": 1000}}),
                _sc("Turnstile burst", _TURNSTILE, {"event": "turnstile_burst"}),
            ],
        ),
        (
            "Network",
            [
                _sc("MQTT bus offline hint", CHAOS, {"event": "mqtt_offline_hint"}),
                _sc("Offline POS toggle", _SPLIT, {"event": "offline_pos"}),
            ],
        ),
    ]


def fire(scenario: Scenario) -> tuple[bool, str]:
    """POST one trigger; returns (ok, detail). Never raises."""
    return post_json(scenario.base, scenario.path, scenario.payload, 3.0)


def chaos_reset() -> tuple[bool, str]:
    """Clear all injected state (POST /reset on the chaos engine)."""
    return post_json(CHAOS, "/reset", {}, 3.0)


UI_TARGETS = [
    ("CINEHAUS Website", "http://localhost:8081/"),
    ("Admin Suite", "http://localhost:8098/"),
    ("POS / Kassensystem", "http://localhost:8099/"),
    ("Cinema Control Center", "http://localhost:8100/"),
    ("Nextcloud", "http://localhost:8080"),
    ("phpLDAPadmin", "http://localhost:8085"),
    ("phpMyAdmin", "http://localhost:8082"),
    ("Dolibarr ERP", "http://localhost:8092"),
    ("Invoice Ninja", "http://localhost:8093"),
    ("Dozzle Logs", "http://localhost:8095"),
    ("Authentik SSO", "http://localhost:9000"),
    ("POS Payment Simulator", "http://localhost:9090/health"),
]


def sim_targets(registry: Registry) -> list[tuple[str, str]]:
    """(label, /state URL) for every simulator with a loopback endpoint."""
    out: list[tuple[str, str]] = []
    for svc in registry.services.values():
        if svc.stack != "sim":
            continue
        endpoint = svc.endpoint.split()[0] if svc.endpoint else ""
        if endpoint.startswith("http"):
            out.append((svc.label, f"{endpoint.rstrip('/')}/state"))
        elif endpoint.startswith("localhost:"):
            out.append((svc.label, f"http://{endpoint}/state"))
    return out


def all_targets(registry: Registry) -> list[tuple[str, str]]:
    return list(UI_TARGETS) + sim_targets(registry)


def open_url(url: str) -> bool:
    """Open the URL in the host browser; never raises."""
    try:
        if sys.platform == "darwin":
            subprocess.Popen(["open", url])
        elif sys.platform == "win32":
            subprocess.Popen(["cmd", "/C", "start", "", url])
        else:
            subprocess.Popen(["xdg-open", url])
        return True
    except OSError:
        return False


# Rev. 123 (F-169/F-170): scenario library + chaos catalog JSON fixtures.
def _fixture_file(name: str):
    return paths.dev_and_test() / "simulations" / name


def scenario_library() -> list[dict]:
    """Recorded group events (F-169) — each entry <= 10 functions."""
    try:
        raw = json.loads(_fixture_file("scenario_library.json").read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return []
    if not isinstance(raw, dict):
        return []
    try:
        limit = int(raw.get("max_functions_per_scenario", 10))
    except (TypeError, ValueError):
        limit = 10
    items = raw.get("scenarios", [])
    out: list[dict] = []
    for entry in items if isinstance(items, list) else []:
        if not isinstance(entry, dict) or not entry.get("id"):
            continue
        funcs = entry.get("functions", [])
        if not isinstance(funcs, list) or len(funcs) > limit:
            continue
        out.append(entry)
    return out


def chaos_catalog() -> list[dict]:
    """Named chaos scenarios with auto-stop timers + blast-radius notes (F-170)."""
    try:
        raw = json.loads(_fixture_file("chaos_catalog.json").read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return []
    items = raw.get("scenarios", []) if isinstance(raw, dict) else []
    return [
        entry for entry in (items if isinstance(items, list) else [])
        if isinstance(entry, dict) and entry.get("id")
    ]
