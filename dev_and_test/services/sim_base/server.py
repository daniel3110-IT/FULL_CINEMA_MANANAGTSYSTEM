#!/usr/bin/env python3
"""CINEHAUS simulator base server (Rev. 71) — Python stdlib only, no pip.

Shared HTTP contract for all `sim-*` containers (SPEC_dev_containers_and_simulators.md):

  GET  /health  → {status, simulator, group, version, last_event, events, extra}
  GET  /state   → same snapshot (alias for polling UIs)
  POST /event   → {event: str, status?: str, extra?: {...}} — increments events
  POST /reset   → clears injected state (used by the Sim Deck "Chaos Reset")

Configuration via environment: SIM_NAME, SIM_PORT, SIM_GROUP, SIM_VERSION.
Never throws: every handler answers JSON; unknown paths → 404 envelope.
"""

from __future__ import annotations

import json
import os
import threading
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

SIM_NAME = os.environ.get("SIM_NAME", "sim")
SIM_PORT = int(os.environ.get("SIM_PORT", "9000"))
SIM_GROUP = os.environ.get("SIM_GROUP", "generic")
SIM_VERSION = "1.0.0"

_lock = threading.Lock()
_state: dict = {"status": "idle", "last_event": None, "events": 0, "extra": {}}


def _snapshot() -> dict:
    """Thread-safe JSON snapshot of the simulator state."""
    with _lock:
        return {
            "status": "ok",
            "simulator": SIM_NAME,
            "group": SIM_GROUP,
            "version": SIM_VERSION,
            "last_event": _state["last_event"],
            "events": _state["events"],
            "extra": dict(_state["extra"]),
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
        if self.path.startswith("/event"):
            with _lock:
                _state["last_event"] = str(data.get("event", "manual"))
                _state["events"] += 1
                if "status" in data:
                    _state["status"] = str(data["status"])
                if isinstance(data.get("extra"), dict):
                    _state["extra"].update(data["extra"])
            self._send(200, _snapshot())
            return
        if self.path.startswith("/reset"):
            with _lock:
                _state.update({"status": "idle", "last_event": None,
                               "events": 0, "extra": {}})
            self._send(200, _snapshot())
            return
        self._send(404, {"error": {"code": "not_found", "message": self.path}})


def main() -> None:
    """Start the threaded HTTP server on SIM_PORT."""
    server = ThreadingHTTPServer(("0.0.0.0", SIM_PORT), Handler)
    print(f"[{SIM_NAME}] listening on :{SIM_PORT} group={SIM_GROUP}", flush=True)
    server.serve_forever()


if __name__ == "__main__":
    main()
