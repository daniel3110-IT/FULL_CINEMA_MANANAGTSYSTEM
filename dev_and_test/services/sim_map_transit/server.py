#!/usr/bin/env python3
"""CINEHAUS public transport simulator (Rev. 112) — sim-map-transit.

Public transport state machine for the interactive site map (galerie → Lageplan):
Bus · Shuttle · Taxi · S-Bahn · U-Bahn. Runs INSIDE the sim-* container fleet
(profile: sim, Dev/Test only); the map never simulates on its own — it only
reads/posts through app/api/map_bus.php.

HTTP contract (same envelope as dev_and_test/services/sim_base/server.py):
  GET  /health  → snapshot
  GET  /state   → snapshot
  POST /event   → {"event": "dispatch"|"doors"|"depart"|"reset", "line": "bus"|…}
  POST /reset   → resets all lines

Per-line state machine (server authoritative, lazily advanced by wall clock):
  off → entering (t 0→1) → boarding (doors toggle; passengers spawn while
  doors open, max_pax, walk pax_s) → departing (t 1→0) → off

Every line ships its own geometry (route + pax_path) and timings in the
snapshot — the map client draws exclusively what the container provides.
Environment: SIM_NAME, SIM_PORT, SIM_GROUP.
"""

from __future__ import annotations

import json
import os
import threading
import time
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

SIM_NAME = os.environ.get("SIM_NAME", "sim-map-transit")
SIM_PORT = int(os.environ.get("SIM_PORT", "9034"))
SIM_GROUP = os.environ.get("SIM_GROUP", "transit")
SIM_VERSION = "2.0.0"

EVENTS = ("dispatch", "doors", "depart", "reset")

# Public transport lines on the 250 m × 180 m site grid (1 unit = 1 metre).
LINES = {
    "bus": {
        "de": "Bus (ZOB)", "en": "Bus (ZOB)", "kind": "bus", "color": "#d4af37",
        "enter_s": 9.0, "leave_s": 7.2, "pax_s": 3.2, "spawn_s": 0.62, "max_pax": 16,
        "route": [[258, 171], [160, 171], [152, 166], [150, 158], [141, 154]],
        "pax_path": [[141, 152], [136, 146], [120, 142], [120, 136]],
    },
    "shuttle": {
        "de": "Shuttle (ZOB West)", "en": "Shuttle (ZOB west)", "kind": "bus", "color": "#fcc419",
        "enter_s": 7.5, "leave_s": 6.0, "pax_s": 2.8, "spawn_s": 0.70, "max_pax": 10,
        "route": [[-10, 171], [100, 171], [98, 164], [97, 157], [97, 151]],
        "pax_path": [[96, 149], [99, 145], [106, 142], [118, 136]],
    },
    "taxi": {
        "de": "Taxi (Kiss & Ride)", "en": "Taxi (Kiss & Ride)", "kind": "taxi", "color": "#f8f9fa",
        "enter_s": 6.5, "leave_s": 5.5, "pax_s": 2.4, "spawn_s": 1.10, "max_pax": 4,
        "route": [[-10, 174], [66, 174], [71, 166], [74, 157], [74, 152]],
        "pax_path": [[74, 150], [78, 146], [92, 143], [108, 139], [120, 136]],
    },
    "sbahn": {
        "de": "S-Bahn (RMV)", "en": "S-Bahn (RMV)", "kind": "rail", "color": "#51cf66",
        "enter_s": 11.0, "leave_s": 9.0, "pax_s": 4.0, "spawn_s": 0.55, "max_pax": 16,
        "route": [[238, 196], [238, 150], [238, 112], [238, 74], [238, 20]],
        "pax_path": [[236, 110], [230, 122], [212, 134], [180, 141], [140, 141], [120, 136]],
    },
    "ubahn": {
        "de": "U-Bahn (RMV)", "en": "U-Bahn (RMV)", "kind": "rail", "color": "#4dabf7",
        "enter_s": 8.5, "leave_s": 7.0, "pax_s": 3.4, "spawn_s": 0.60, "max_pax": 14,
        "route": [[238, -16], [238, 28], [238, 66], [238, 108], [238, 180]],
        "pax_path": [[236, 86], [230, 96], [212, 112], [190, 128], [160, 139], [136, 141], [120, 136]],
    },
}

_lock = threading.Lock()
_state = {
    "lines": {
        lid: {"phase": "off", "t": 0.0, "doors": False, "pax": [], "spawn_acc": 0.0, "applied": False}
        for lid in LINES
    },
    "last_event": None,
    "events": 0,
    "last_line": None,
    "seen": time.monotonic(),
}


def _advance(now: float) -> None:
    """Advance every line to monotonic time `now` (lazy, wall clock)."""
    dt = max(0.0, now - _state["seen"])
    _state["seen"] = now
    for lid, cfg in LINES.items():
        st = _state["lines"][lid]
        phase = st["phase"]
        if phase == "entering":
            st["t"] = min(1.0, st["t"] + dt / cfg["enter_s"])
            if st["t"] >= 1.0:
                st["phase"] = "boarding"
        elif phase == "departing":
            st["t"] = max(0.0, st["t"] - dt / cfg["leave_s"])
            if st["t"] <= 0.0:
                st.update(phase="off", t=0.0, doors=False, pax=[], spawn_acc=0.0)
        elif phase == "boarding" and st["doors"]:
            st["spawn_acc"] = min(st["spawn_acc"] + dt, cfg["spawn_s"] * 2.0)
            while st["spawn_acc"] >= cfg["spawn_s"] and len(st["pax"]) < cfg["max_pax"]:
                st["spawn_acc"] -= cfg["spawn_s"]
                st["pax"].append(0.0)
            pax = [p + dt / cfg["pax_s"] for p in st["pax"]]
            st["pax"] = [p for p in pax if p < 1.0]


def _apply(event: str, lid: str) -> bool:
    """Apply one allowlisted event to one line; False when rejected."""
    st = _state["lines"][lid]
    phase = st["phase"]
    if event == "reset":
        st.update(phase="off", t=0.0, doors=False, pax=[], spawn_acc=0.0)
        return True
    if event == "dispatch" and phase == "off":
        st.update(phase="entering", t=0.0, doors=False, pax=[], spawn_acc=0.0)
        return True
    if event == "doors" and phase == "boarding":
        st["doors"] = not st["doors"]
        st["spawn_acc"] = 0.0
        return True
    if event == "depart" and phase == "boarding":
        st.update(doors=False, phase="departing")
        return True
    return False


def _snapshot() -> dict:
    """Thread-safe JSON snapshot (advances all lines before reading)."""
    with _lock:
        _advance(time.monotonic())
        lines = {}
        for lid, cfg in LINES.items():
            st = _state["lines"][lid]
            lines[lid] = {
                "phase": st["phase"],
                "t": round(st["t"], 3),
                "doors": st["doors"],
                "pax": [round(p, 3) for p in st["pax"]],
                "pax_count": len(st["pax"]),
                "applied": st["applied"],
                "de": cfg["de"],
                "en": cfg["en"],
                "kind": cfg["kind"],
                "color": cfg["color"],
                "route": cfg["route"],
                "pax_path": cfg["pax_path"],
                "params": {
                    "enter_ms": int(cfg["enter_s"] * 1000),
                    "leave_ms": int(cfg["leave_s"] * 1000),
                    "pax_ms": int(cfg["pax_s"] * 1000),
                    "spawn_ms": int(cfg["spawn_s"] * 1000),
                    "max_pax": cfg["max_pax"],
                },
            }
        return {
            "status": "ok",
            "simulator": SIM_NAME,
            "group": SIM_GROUP,
            "version": SIM_VERSION,
            "last_event": _state["last_event"],
            "last_line": _state["last_line"],
            "events": _state["events"],
            "extra": {
                "lines": lines,
                "updated_ms": int(time.time() * 1000),
            },
        }


class Handler(BaseHTTPRequestHandler):
    """Minimal JSON HTTP handler — stdlib http.server only."""

    def log_message(self, fmt: str, *args: object) -> None:  # quiet-ish logs
        return

    def _send(self, code: int, payload: dict) -> None:
        body = json.dumps(payload).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def _read_json(self) -> dict | None:
        length = int(self.headers.get("Content-Length", "0") or 0)
        raw = self.rfile.read(length) if length else b"{}"
        try:
            data = json.loads(raw.decode("utf-8") or "{}")
        except ValueError:
            return None
        return data if isinstance(data, dict) else None

    def do_GET(self) -> None:  # noqa: N802 — http.server API
        if self.path.startswith("/health") or self.path.startswith("/state"):
            self._send(200, _snapshot())
            return
        self._send(404, {"error": {"code": "not_found", "message": self.path}})

    def do_POST(self) -> None:  # noqa: N802 — http.server API
        data = self._read_json()
        if data is None:
            self._send(400, {"error": {"code": "bad_json", "message": "invalid JSON"}})
            return
        if self.path.startswith("/reset"):
            with _lock:
                _state["last_event"] = "reset"
                _state["last_line"] = None
                _state["events"] += 1
                for lid in LINES:
                    _state["lines"][lid]["applied"] = _apply("reset", lid)
                _advance(time.monotonic())
            self._send(200, _snapshot())
            return
        if self.path.startswith("/event"):
            event = str(data.get("event", "")).strip()
            if event not in EVENTS:
                self._send(400, {
                    "error": {"code": "unknown_event", "message": event or "(empty)",
                              "allowed": list(EVENTS)},
                })
                return
            line = str(data.get("line", "") or "bus").strip().lower()
            if line not in LINES:
                self._send(400, {
                    "error": {"code": "unknown_line", "message": line,
                              "allowed": list(LINES)},
                })
                return
            with _lock:
                _advance(time.monotonic())
                applied = _apply(event, line)
                _state["lines"][line]["applied"] = applied
                _state["last_event"] = event
                _state["last_line"] = line
                _state["events"] += 1
            self._send(200, _snapshot())
            return
        self._send(404, {"error": {"code": "not_found", "message": self.path}})


def main() -> None:
    """Start the threaded HTTP server on SIM_PORT."""
    server = ThreadingHTTPServer(("0.0.0.0", SIM_PORT), Handler)
    print(f"[{SIM_NAME}] listening on :{SIM_PORT} group={SIM_GROUP} lines={','.join(LINES)}", flush=True)
    server.serve_forever()


if __name__ == "__main__":
    main()

