#!/usr/bin/env python3
"""Quick Launch tab (Rev. 71) — open CINEHAUS, ERP, tools and simulator UIs.

Pure data + helpers (headless-safe). `open_window(app)` builds the Tk window
lazily and uses the app's status bar for feedback. Buttons open the host
browser via `webbrowser.open` (never inside a worker thread).
"""

from __future__ import annotations

import webbrowser
from typing import Any

# Fixed UI targets (SPEC_control_gui_upgrade.md §6).
UI_TARGETS: list[tuple[str, str]] = [
    ("Cinema Control Center", "http://localhost:8081/?seite=cinema_control"),
    ("POS / Kassensystem", "http://localhost:8081/?seite=admin_pos"),
    ("CINEHAUS Website", "http://localhost:8081/"),
    ("Nextcloud", "http://localhost:8080"),
    ("phpLDAPadmin", "http://localhost:8085"),
    ("phpMyAdmin", "http://localhost:8082"),
    ("Dolibarr ERP", "http://localhost:8092"),
    ("Invoice Ninja", "http://localhost:8093"),
    ("Dozzle Logs", "http://localhost:8095"),
]

# Simulator web UIs (port map matches stack_registry.json / docker-compose.sim.yml).
SIM_UI_PORTS: dict[str, int] = {
    # Rev. 85: sim-cinema-control moved to 9033 (:9000 = authentik-server)
    "sim-cinema-control": 9033, "sim-screen-masking": 9001, "sim-3d-cinema-rig": 9002,
    "sim-vip-seating": 9003, "sim-projector-thermals": 9004, "sim-saal-cctv": 9005,
    "sim-tse-printer": 9006, "sim-pos-hardware": 9007, "sim-customer-display": 9008,
    "sim-tip-jar": 9009, "sim-cash-recycler": 9010, "sim-nfc-tap": 9011,
    "sim-gate-turnstile": 9016, "sim-wallet-pass": 9021, "sim-webhook-race": 9012,
    "sim-overflow-trigger": 9026, "sim-chaos-engine": 9025, "sim-split-brain": 9028,
    "sim-foyer-signage": 9017, "sim-trailer-stream": 9018, "sim-pa-intercom": 9019,
    "sim-wifi-captive": 9020, "sim-concessions-iot": 9030, "sim-dispenser": 9031,
    "sim-greta-accessibility": 9022, "sim-screenreader": 9023, "sim-contrast-stress": 9024,
    "sim-sepa-bank": 9013, "sim-datev-validator": 9014, "sim-dsfinvk-validator": 9015,
    "sim-ticket-bot": 9027, "sim-floor-staff": 9029, "sim-year-timelapse": 9032,
    "sim-map-transit": 9034,   # Rev. 111: map bus/shuttle state machine
}


def sim_url(name: str) -> str:
    """http://127.0.0.1:<port>/state for one simulator ('' when unknown)."""
    port = SIM_UI_PORTS.get(name)
    return f"http://127.0.0.1:{port}/state" if port else ""


def all_targets() -> list[tuple[str, str]]:
    """UI targets + every simulator /state URL."""
    targets = list(UI_TARGETS)
    for name, port in SIM_UI_PORTS.items():
        targets.append((name, f"http://127.0.0.1:{port}/state"))
    return targets


def open_url(url: str, status_cb: Any = None) -> bool:
    """Open the URL in the host browser; never raises."""
    try:
        webbrowser.open(url)
        if status_cb:
            status_cb(f"Opened {url}")
        return True
    except Exception:  # noqa: BLE001 – UI actions must not crash
        if status_cb:
            status_cb(f"Could not open {url}")
        return False


def open_window(app: Any) -> None:
    """Build the Quick Launch window on the main thread (lazy toolkit import)."""
    import customtkinter as ctk

    win = ctk.CTkToplevel(app)
    win.title("Quick Launch")
    win.geometry("560x760")
    win.configure(fg_color="#141419")

    for label, url in all_targets():
        ctk.CTkButton(
            win, text=label, anchor="w", height=28,
            fg_color="#2e2e38", hover_color="#3c3c48",
            font=ctk.CTkFont(size=11),
            command=lambda u=url: open_url(u, app.set_status),
        ).pack(fill="x", padx=12, pady=1)

    ctk.CTkButton(win, text="Close", height=26, fg_color="#1f1f27",
                  command=win.destroy).pack(fill="x", padx=12, pady=(8, 10))
