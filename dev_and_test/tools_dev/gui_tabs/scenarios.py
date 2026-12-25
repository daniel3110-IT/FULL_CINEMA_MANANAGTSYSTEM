#!/usr/bin/env python3
"""Scenarios tab (Rev. 71) — one-click chaos / simulator triggers.

Headless-safe data + HTTP helpers; `open_window(app)` builds the Tk window.
Every trigger POSTs a JSON event to a simulator from the fleet
(dev_and_test/docker_containers/docker-compose.sim.yml, ports 9000–9032).
"""

from __future__ import annotations

import json
import urllib.request
from typing import Any

CHAOS = "http://127.0.0.1:9025"
TSE = "http://127.0.0.1:9006"
RACE = "http://127.0.0.1:9012"
SEPA = "http://127.0.0.1:9013"
SPLIT = "http://127.0.0.1:9028"
BOT = "http://127.0.0.1:9027"
TURNSTILE = "http://127.0.0.1:9016"
DISPENSER = "http://127.0.0.1:9031"

# (group label, [(button label, base url, POST path, payload)…])
SCENARIO_GROUPS: list[tuple[str, list[tuple[str, str, str, dict[str, Any]]]]] = [
    ("Hardware Failure", [
        ("Projector crash (hall 1–4)", CHAOS, "/event",
         {"event": "projector_crash", "extra": {"halls": [1, 2, 3, 4]}}),
        ("AC failure 30 °C", CHAOS, "/event",
         {"event": "ac_failure", "extra": {"target_temp": 30}}),
        ("Seat contamination row 4", CHAOS, "/event",
         {"event": "seat_contamination", "extra": {"row": 4}}),
        ("KDM expiry", CHAOS, "/event", {"event": "kdm_expiry"}),
        ("POS printer paper-out", TSE, "/event", {"event": "paper_out"}),
    ]),
    ("Environmental", [
        ("Temperature override 30 °C", CHAOS, "/event",
         {"event": "override", "extra": {"temperature": 30}}),
        ("CO₂ override 1600 ppm", CHAOS, "/event",
         {"event": "override", "extra": {"co2": 1600}}),
        ("Dispenser drain", DISPENSER, "/event", {"event": "drain"}),
    ]),
    ("Payment", [
        ("Payment webhook race", RACE, "/event", {"event": "webhook_race"}),
        ("SEPA payout", SEPA, "/event", {"event": "payout"}),
        ("Split-brain conflict", SPLIT, "/event", {"event": "split_brain"}),
    ]),
    ("Crowd", [
        ("Ticket rush (1,000 users)", BOT, "/event",
         {"event": "ticket_rush", "extra": {"users": 1000}}),
        ("Turnstile burst", TURNSTILE, "/event", {"event": "turnstile_burst"}),
    ]),
    ("Network", [
        ("MQTT bus offline hint", CHAOS, "/event", {"event": "mqtt_offline_hint"}),
        ("Offline POS toggle", SPLIT, "/event", {"event": "offline_pos"}),
    ]),
]


def post_event(base: str, path: str, payload: dict[str, Any], timeout: float = 3.0) -> tuple[bool, str]:
    """POST JSON to a simulator; returns (ok, detail). Never raises."""
    data = json.dumps(payload).encode("utf-8")
    req = urllib.request.Request(
        base + path, data=data, method="POST",
        headers={"Content-Type": "application/json"})
    try:
        with urllib.request.urlopen(req, timeout=timeout) as resp:
            return True, f"HTTP {resp.status}"
    except Exception as exc:  # noqa: BLE001 – simulator may be stopped
        return False, str(exc)


def chaos_reset(timeout: float = 3.0) -> tuple[bool, str]:
    """Clear all injected state (POST /reset on the chaos engine)."""
    return post_event(CHAOS, "/reset", {}, timeout=timeout)


def open_window(app: Any) -> None:
    """Build the Scenarios window on the main thread (lazy toolkit import)."""
    import customtkinter as ctk

    win = ctk.CTkToplevel(app)
    win.title("Scenarios — chaos & simulator triggers")
    win.geometry("460x780")
    win.configure(fg_color="#141419")

    def fire(label: str, base: str, path: str, payload: dict[str, Any],
             button: Any) -> None:
        button.configure(state="disabled")

        def task() -> None:
            ok, detail = post_event(base, path, payload)
            def done() -> None:
                button.configure(state="normal")
                app.set_status(f"Scenario '{label}': {'OK' if ok else 'FAIL'} — {detail}")
            app.runner.post(done)

        app.runner.submit(task)

    for group, entries in SCENARIO_GROUPS:
        ctk.CTkLabel(win, text=group, anchor="w",
                     font=ctk.CTkFont(size=12, weight="bold"),
                     text_color="#3B8ED0").pack(fill="x", padx=12, pady=(8, 2))
        for label, base, path, payload in entries:
            btn = ctk.CTkButton(win, text=label, anchor="w", height=28,
                                fg_color="#2e2e38", hover_color="#3c3c48",
                                font=ctk.CTkFont(size=11))
            btn.configure(command=lambda b=btn, l=label, ba=base, p=path, pl=payload:
                          fire(l, ba, p, pl, b))
            btn.pack(fill="x", padx=12, pady=1)

    ctk.CTkLabel(win, text="Reset", anchor="w",
                 font=ctk.CTkFont(size=12, weight="bold"),
                 text_color="#3B8ED0").pack(fill="x", padx=12, pady=(8, 2))
    reset_btn = ctk.CTkButton(win, text="Chaos Reset — clear all injected state",
                              height=28, fg_color="#a8433e", hover_color="#8f3733",
                              font=ctk.CTkFont(size=11))
    reset_btn.configure(command=lambda: fire("Chaos Reset", CHAOS, "/reset", {}, reset_btn))
    reset_btn.pack(fill="x", padx=12, pady=1)
