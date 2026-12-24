#!/usr/bin/env python3
"""CINEHAUS POS Payment Simulator (Rev. 61) — Dev/Test-only HTTP microservice.

Simulates a card terminal (Karte) and a cash drawer / change calculator (Bar)
for the standalone Kassensystem. Standard library only (no pip dependencies).

Endpoints
    GET  /health
    GET  /api/v1/simulator/config
    POST /api/v1/simulator/config          {"preset": "..."}
    GET  /api/v1/simulator/transactions
    POST /api/v1/simulator/reset
    POST /api/v1/payments/card/authorize   Karte
    POST /api/v1/payments/cash/settle      Bar

Env
    SIM_PRESET        auto | approved | declined | timeout | insufficient_funds | random_realistic
    SIM_DELAY_MIN_MS  minimum simulated latency (default 200)
    SIM_DELAY_MAX_MS  maximum simulated latency (default 1500)
    SIM_PORT          listen port (default 9090)
"""

from __future__ import annotations

import datetime as _dt
import json
import os
import random
import threading
import time
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

PRESET_DEFAULT = os.getenv("SIM_PRESET", "auto").strip() or "auto"
DELAY_MIN_MS = int(os.getenv("SIM_DELAY_MIN_MS", "200"))
DELAY_MAX_MS = int(os.getenv("SIM_DELAY_MAX_MS", "1500"))
PORT = int(os.getenv("SIM_PORT", "9090"))

AVAILABLE_PRESETS = [
    "auto", "approved", "declined", "timeout", "insufficient_funds", "random_realistic",
]

DENOMINATIONS = [50000, 20000, 10000, 5000, 2000, 1000, 500, 200, 100, 50, 20, 10, 5, 2, 1]
DENOM_LABELS = ["500 EUR", "200 EUR", "100 EUR", "50 EUR", "20 EUR", "10 EUR", "5 EUR",
                "2 EUR", "1 EUR", "50 ct", "20 ct", "10 ct", "5 ct", "2 ct", "1 ct"]
SCHEMES = ["GIROCARD", "VISA", "MASTERCARD", "DEBIT"]
MASKED_CARDS = ["**** **** **** 4242", "**** **** **** 5555", "**** **** **** 1234"]

_lock = threading.Lock()
_config = {"preset": PRESET_DEFAULT, "delay_min_ms": DELAY_MIN_MS, "delay_max_ms": DELAY_MAX_MS}
_transactions: list[dict] = []
_idempotency: dict[str, tuple[dict, float]] = {}


def _now_iso() -> str:
    return _dt.datetime.now(_dt.timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def _delay() -> None:
    lo = int(_config["delay_min_ms"])
    hi = int(_config["delay_max_ms"])
    if hi > 0 and hi >= lo:
        time.sleep(random.uniform(lo, hi) / 1000.0)


def _change_breakdown(cents: int) -> list[dict]:
    result = []
    rest = max(0, int(cents))
    for index, value in enumerate(DENOMINATIONS):
        count, rest = divmod(rest, value)
        if count > 0:
            result.append({"denomination": DENOM_LABELS[index], "count": int(count)})
    return result


def _resolve_card_outcome(requested: str) -> str:
    preset = _config["preset"]
    if preset == "approved":
        return "approved"
    if preset == "declined":
        return "declined"
    if preset == "timeout":
        return "timeout"
    if preset == "insufficient_funds":
        return "insufficient_funds"
    if preset == "random_realistic":
        return random.choices(["approved", "declined", "timeout"], weights=[85, 10, 5])[0]
    # "auto": honour the request's simulated_outcome (default approved)
    outcome = (requested or "approved").strip()
    if outcome in {"approved", "declined", "insufficient_funds", "timeout"}:
        return outcome
    return "approved"


def _handle_card(body: dict) -> dict:
    _delay()
    outcome = _resolve_card_outcome(str(body.get("simulated_outcome", "auto")))
    if outcome == "timeout":
        return {"status": "timeout", "error_message": "No response from terminal within the timeout period"}
    if outcome in {"declined", "insufficient_funds"}:
        return {
            "status": "declined",
            "auth_code": "",
            "error_code": "INSUFFICIENT_FUNDS" if outcome == "insufficient_funds" else "DECLINED",
            "error_message": "Transaction declined",
        }
    stamp = _dt.datetime.now().strftime("%Y%m%d-%H%M%S")
    return {
        "status": "approved",
        "auth_code": "AUTH-" + stamp + "-" + str(random.randint(100, 999)),
        "masked_pan": random.choice(MASKED_CARDS),
        "scheme": random.choice(SCHEMES),
        "terminal_receipt_text": "Karte genehmigt\nTerminal: " + str(body.get("terminal_id", "TERM-01")),
        "timestamp": _now_iso(),
    }


def _handle_cash(body: dict) -> dict:
    _delay()
    due = int(body.get("amount_due_cents", 0))
    tendered = int(body.get("amount_tendered_cents", 0))
    if _config["preset"] == "declined":
        return {"status": "rejected", "error_code": "DRAWER_ERROR",
                "error_message": "Cash drawer malfunction (simulated)"}
    if tendered < due:
        return {"status": "rejected", "error_code": "INSUFFICIENT_TENDER",
                "error_message": "Amount tendered is less than amount due"}
    change = tendered - due
    return {
        "status": "settled",
        "change_cents": change,
        "change_breakdown": _change_breakdown(change),
        "drawer_opened": not bool(body.get("simulate_drawer_jam", False)),
        "receipt_text": "Barzahlung\nKasse: " + str(body.get("register_id", "KASSE-01"))
                        + "\nGegeben: " + f"{tendered / 100:.2f} EUR"
                        + "\nRueckgeld: " + f"{change / 100:.2f} EUR",
        "timestamp": _now_iso(),
    }

class PosSimulatorHandler(BaseHTTPRequestHandler):
    server_version = "CinehausPosSim/1.0"

    # -- helpers ---------------------------------------------------------
    def _json(self, code: int, data: dict) -> None:
        body = json.dumps(data, ensure_ascii=False).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def _body(self) -> dict:
        try:
            length = int(self.headers.get("Content-Length", "0"))
        except ValueError:
            length = 0
        if length <= 0:
            return {}
        try:
            data = json.loads(self.rfile.read(length).decode("utf-8"))
            return data if isinstance(data, dict) else {}
        except (ValueError, UnicodeDecodeError):
            return {}

    def log_message(self, fmt, *args):  # noqa: A003 – quieter access log
        print("[pos-sim] " + (fmt % args))

    # -- GET -------------------------------------------------------------
    def do_GET(self) -> None:  # noqa: N802 – stdlib naming
        if self.path == "/health":
            with _lock:
                self._json(200, {"status": "healthy", "preset": _config["preset"],
                                 "transactions": len(_transactions)})
        elif self.path == "/api/v1/simulator/config":
            with _lock:
                self._json(200, {
                    "preset": _config["preset"],
                    "available_presets": AVAILABLE_PRESETS,
                    "delay_min_ms": _config["delay_min_ms"],
                    "delay_max_ms": _config["delay_max_ms"],
                })
        elif self.path == "/api/v1/simulator/transactions":
            with _lock:
                self._json(200, {"count": len(_transactions),
                                 "transactions": _transactions[-50:]})
        else:
            self._json(404, {"error": "not found"})

    # -- POST ------------------------------------------------------------
    def do_POST(self) -> None:  # noqa: N802 – stdlib naming
        body = self._body()
        idem = str(body.get("idempotency_key", "") or "")
        with _lock:
            if idem and idem in _idempotency:
                cached, expiry = _idempotency[idem]
                if time.time() < expiry:
                    self._json(200, cached)
                    return

        if self.path == "/api/v1/payments/card/authorize":
            response = _handle_card(body)
        elif self.path == "/api/v1/payments/cash/settle":
            response = _handle_cash(body)
        elif self.path == "/api/v1/simulator/config":
            preset = str(body.get("preset", "")).strip()
            if preset not in AVAILABLE_PRESETS:
                self._json(400, {"error": "unknown preset",
                                 "available_presets": AVAILABLE_PRESETS})
                return
            with _lock:
                _config["preset"] = preset
            response = {"status": "ok", "preset": preset}
        elif self.path == "/api/v1/simulator/reset":
            with _lock:
                cleared = len(_transactions)
                _transactions.clear()
                _idempotency.clear()
            response = {"status": "reset", "cleared_transactions": cleared}
        else:
            self._json(404, {"error": "not found"})
            return

        with _lock:
            if idem:
                _idempotency[idem] = (response, time.time() + 300)
            kind = "admin"
            if "card" in self.path:
                kind = "card"
            elif "cash" in self.path:
                kind = "cash"
            _transactions.append({
                "id": str(body.get("transaction_id", "")),
                "type": kind,
                "status": response.get("status", "unknown"),
                "amount_cents": body.get("amount_cents", body.get("amount_due_cents", 0)),
                "timestamp": response.get("timestamp", _now_iso()),
            })
        self._json(200, response)


def main() -> None:
    print(f"[pos-sim] listening on :{PORT} (preset={_config['preset']})")
    ThreadingHTTPServer(("0.0.0.0", PORT), PosSimulatorHandler).serve_forever()


if __name__ == "__main__":
    main()
