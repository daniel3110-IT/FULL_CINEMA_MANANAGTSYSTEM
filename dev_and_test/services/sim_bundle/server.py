#!/usr/bin/env python3
"""CINEHAUS simulation bundle server (Rev. 112) — one container, many functions.

A single container serves several simulator functions in parallel. Each
function gets its own ThreadingHTTPServer with its own state and follows the
same HTTP contract as sim_base:

  GET  /health  -> {status, simulator, group, version, last_event, events, extra}
  GET  /state   -> alias
  POST /event   -> {event: str, status?: str, extra?: {...}}
  POST /reset   -> clears injected state

Configuration via environment:
  SIM_BUNDLE           bundle id (e.g. sim-bundle-hardware)
  SIM_BUNDLE_FUNCTIONS comma separated function names
  SIM_BUNDLE_PORTS     comma separated ports (same order as functions)
  SIM_GROUP            group name (e.g. hardware)
"""

from __future__ import annotations

import json
import os
import threading
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

BUNDLE = os.environ.get("SIM_BUNDLE", "sim-bundle")
GROUP = os.environ.get("SIM_GROUP", "generic")
FUNCTIONS = [f.strip() for f in os.environ.get("SIM_BUNDLE_FUNCTIONS", "").split(",") if f.strip()]
PORTS = [int(p) for p in os.environ.get("SIM_BUNDLE_PORTS", "").split(",") if p.strip()]
VERSION = "1.0.0"


class BundleServer(ThreadingHTTPServer):
    """One ThreadingHTTPServer with per-function state."""

    allow_reuse_address = True

    def __init__(self, port: int, fn_name: str):
        super().__init__(("0.0.0.0", port), Handler)
        self.fn_name = fn_name
        self.lock = threading.Lock()
        self.state: dict = {"status": "idle", "last_event": None, "events": 0, "extra": {}}


class Handler(BaseHTTPRequestHandler):
    """Minimal JSON HTTP handler — stdlib http.server only."""

    def log_message(self, fmt: str, *args: object) -> None:
        return

    def _send(self, code: int, payload: dict) -> None:
        body = json.dumps(payload).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def _snapshot(self) -> dict:
        srv = self.server  # type: ignore[assignment]
        with srv.lock:
            return {
                "status": "ok",
                "simulator": srv.fn_name,
                "bundle": BUNDLE,
                "group": GROUP,
                "version": VERSION,
                "last_event": srv.state["last_event"],
                "events": srv.state["events"],
                "extra": dict(srv.state["extra"]),
            }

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
            self._send(200, self._snapshot())
            return
        self._send(404, {"error": {"code": "not_found", "message": self.path}})

    def do_POST(self) -> None:  # noqa: N802 — http.server API
        data = self._read_json()
        if data is None:
            self._send(400, {"error": {"code": "bad_json", "message": "invalid JSON"}})
            return
        srv = self.server  # type: ignore[assignment]
        if self.path.startswith("/event"):
            with srv.lock:
                srv.state["last_event"] = str(data.get("event", "manual"))
                srv.state["events"] += 1
                if isinstance(data.get("extra"), dict):
                    srv.state["extra"].update(data["extra"])
            self._send(200, self._snapshot())
            return
        if self.path.startswith("/reset"):
            with srv.lock:
                srv.state.update({"status": "idle", "last_event": None, "events": 0, "extra": {}})
            self._send(200, self._snapshot())
            return
        self._send(404, {"error": {"code": "not_found", "message": self.path}})


def main() -> None:
    """Start one HTTP server per (function, port) pair and serve forever."""
    if not FUNCTIONS or len(FUNCTIONS) != len(PORTS):
        print(f"[{BUNDLE}] ERROR: SIM_BUNDLE_FUNCTIONS/PORTS mismatch", flush=True)
        raise SystemExit(2)
    servers: list[BundleServer] = []
    for fn, port in zip(FUNCTIONS, PORTS):
        srv = BundleServer(port, fn)
        servers.append(srv)
        threading.Thread(target=srv.serve_forever, name=fn, daemon=True).start()
        print(f"[{BUNDLE}] {fn} listening on :{port} group={GROUP}", flush=True)
    threading.Event().wait()


if __name__ == "__main__":
    main()
