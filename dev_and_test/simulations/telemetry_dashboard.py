#!/usr/bin/env python3
"""Hardware telemetry dashboard aggregator (Rev. 123 — F-179).

Reads the hardware telemetry fixture (thermals, lamp hours, cctv states) and
optionally probes the sim bundle /health endpoints. Stdlib only.

Usage:  python3 telemetry_dashboard.py [--json] [--probe]
"""
from __future__ import annotations

import argparse
import json
import sys
import urllib.request
from pathlib import Path

FIXTURE = Path(__file__).resolve().parent / "fixtures" / "hardware_telemetry.json"

# Bundle health ports (SIM_HEALTH_PORT per docker-compose.sim-bundles.yml).
BUNDLE_HEALTH = {
    "sim-bundle-hardware": 9033,
    "sim-bundle-pos": 9006,
    "sim-bundle-gate": 9011,
    "sim-bundle-chaos": 9012,
    "sim-bundle-foyer": 9017,
    "sim-bundle-a11y": 9022,
    "sim-bundle-data": 9013,
    "sim-bundle-transit": 9034,
    "sim-bundle-payment": 9090,
    "sim-bundle-mail": 8184,
    "sim-bundle-gastro": 9035,
}


def load_fixture() -> dict:
    try:
        raw = json.loads(FIXTURE.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return {"devices": [], "thresholds": {}}
    return raw if isinstance(raw, dict) else {"devices": [], "thresholds": {}}


def summarize(devices: list[dict], thresholds: dict) -> dict:
    """Aggregate device states into dashboard counters + alerts."""
    counts = {"ok": 0, "warn": 0, "critical": 0}
    alerts: list[str] = []
    temp_warn = float(thresholds.get("temp_warn_c", 65))
    temp_crit = float(thresholds.get("temp_critical_c", 70))
    for dev in devices:
        state = str(dev.get("state", "ok"))
        counts[state if state in counts else "ok"] += 1
        temp = dev.get("temp_c")
        if isinstance(temp, (int, float)) and temp >= temp_crit:
            alerts.append(f"{dev.get('id')}: temperature {temp} C critical")
        elif isinstance(temp, (int, float)) and temp >= temp_warn:
            alerts.append(f"{dev.get('id')}: temperature {temp} C warning")
        lamp = dev.get("lamp_hours")
        limit = dev.get("lamp_limit_hours")
        if isinstance(lamp, (int, float)) and isinstance(limit, (int, float)) and limit:
            if lamp >= limit:
                alerts.append(f"{dev.get('id')}: lamp hours {lamp}/{limit} - replacement due")
    return {"devices": len(devices), "states": counts, "alerts": alerts}


def probe_bundles(timeout: float = 1.5) -> dict[str, str]:
    """Probe GET /health on every bundle health port (loopback only)."""
    out: dict[str, str] = {}
    for name, port in BUNDLE_HEALTH.items():
        url = f"http://127.0.0.1:{port}/health"
        try:
            with urllib.request.urlopen(url, timeout=timeout) as resp:  # noqa: S310
                out[name] = "up" if resp.status == 200 else f"http-{resp.status}"
        except OSError:
            out[name] = "down"
    return out


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="Hardware telemetry dashboard (F-179)")
    parser.add_argument("--json", action="store_true", help="raw JSON output")
    parser.add_argument("--probe", action="store_true", help="probe bundle /health endpoints")
    ns = parser.parse_args(argv)
    fixture = load_fixture()
    dashboard = summarize(fixture.get("devices", []), fixture.get("thresholds", {}))
    if ns.probe:
        dashboard["bundle_health"] = probe_bundles()
    if ns.json:
        print(json.dumps(dashboard, indent=2))
    else:
        print(f"devices: {dashboard['devices']}  states: {dashboard['states']}")
        for alert in dashboard["alerts"]:
            print(f"  ALERT {alert}")
        for name, state in dashboard.get("bundle_health", {}).items():
            print(f"  {name:<22} {state}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
