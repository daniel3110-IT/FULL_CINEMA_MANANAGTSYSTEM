#!/usr/bin/env python3
"""CINEHAUS - Kino-Display (kiosk-display) container control (Rev. 107).

Terminal CLI companion to the Rust ContainerControl GUI. Manages the dedicated
Digital Signage container `cinemagsys-kiosk-display` (compose service
`kiosk-display`, public zero-auth display on http://localhost:8101).

Usage:
    python3 kiosk_control.py start     [--build]
    python3 kiosk_control.py stop
    python3 kiosk_control.py restart
    python3 kiosk_control.py status    [--json]
    python3 kiosk_control.py logs      [--lines 100] [--follow]

The script only wraps the canonical compose lifecycle
(dev_and_test/docker_containers/docker-compose.yml) - it never calls
`docker rm`/`docker stop` directly, matching the project's strict stack
lifecycle (AGENTS.md section 5 / DOCKER_STACK_LIFECYCLE.md).
"""

from __future__ import annotations

import argparse
import json
import shutil
import subprocess
import sys
import urllib.error
import urllib.request
from pathlib import Path

SERVICE = "kiosk-display"
CONTAINER = "cinemagsys-kiosk-display"
HEALTH_URL = "http://localhost:8101/healthz.php"


def docker_bin() -> str:
    """Resolve the docker executable cross-platform (bare name is a last resort)."""
    return shutil.which("docker") or "docker"


def compose_dir() -> Path:
    """Absolute path to the canonical dev stack compose directory."""
    return Path(__file__).resolve().parent.parent / "docker_containers"


def run(args: list[str], timeout: int | None = None) -> int:
    """Run a command with an argument list (no shell) and return its exit code."""
    print("$ " + " ".join(args))
    try:
        proc = subprocess.run(args, timeout=timeout, check=False)
        return int(proc.returncode)
    except FileNotFoundError:
        print(f"ERROR: command not found: {args[0]}", file=sys.stderr)
        return 127
    except subprocess.TimeoutExpired:
        print("ERROR: command timed out", file=sys.stderr)
        return 124


def compose_cmd() -> list[str]:
    """Base `docker compose` invocation for the dev stack directory."""
    return [docker_bin(), "compose"]


def action_start(build: bool) -> int:
    args = compose_cmd() + ["up", "-d"]
    if build:
        args.append("--build")
    args.append(SERVICE)
    return run(args, timeout=600)


def action_stop() -> int:
    return run(compose_cmd() + ["stop", SERVICE], timeout=120)


def action_restart() -> int:
    return run(compose_cmd() + ["restart", SERVICE], timeout=120)


def container_state() -> str:
    """Return the container state string from `docker ps -a` (or 'unknown')."""
    args = [
        docker_bin(), "ps", "-a",
        "--filter", f"name=^/{CONTAINER}$",
        "--format", "{{.State}}",
    ]
    try:
        out = subprocess.run(
            args, capture_output=True, text=True, timeout=15, check=False
        ).stdout.strip()
        return out or "not_found"
    except (FileNotFoundError, subprocess.TimeoutExpired):
        return "unknown"


def http_healthy() -> bool:
    """Best-effort HTTP health probe (200 = healthy)."""
    try:
        with urllib.request.urlopen(HEALTH_URL, timeout=4) as resp:
            return 200 <= resp.status < 400
    except (urllib.error.URLError, TimeoutError, ValueError):
        return False


def action_status(as_json: bool) -> int:
    state = container_state()
    healthy = http_healthy()
    info = {
        "service": SERVICE,
        "container": CONTAINER,
        "state": state,
        "health_url": HEALTH_URL,
        "healthy": healthy,
        "display_url": "http://localhost:8101/?seite=display",
    }
    if as_json:
        print(json.dumps(info, indent=2))
    else:
        print(f"Kino-Display container : {CONTAINER}")
        print(f"  state                : {state}")
        print(f"  HTTP health ({HEALTH_URL}) : {'OK' if healthy else 'unreachable'}")
        print(f"  display URL          : {info['display_url']}")
    return 0 if state == "running" else 1


def action_logs(lines: int, follow: bool) -> int:
    args = [docker_bin(), "logs", "--no-color", "--tail", str(max(1, lines))]
    if follow:
        args.append("--follow")
    args.append(CONTAINER)
    return run(args)


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(
        prog="kiosk_control.py",
        description="Control the CINEHAUS Kino-Display (signage) container.",
    )
    sub = parser.add_subparsers(dest="command", required=True)

    p_start = sub.add_parser("start", help="start the kiosk-display container")
    p_start.add_argument("--build", action="store_true", help="rebuild before start")

    sub.add_parser("stop", help="stop the kiosk-display container")
    sub.add_parser("restart", help="restart the kiosk-display container")

    p_status = sub.add_parser("status", help="show container + HTTP health status")
    p_status.add_argument("--json", action="store_true", help="machine-readable output")

    p_logs = sub.add_parser("logs", help="show container logs")
    p_logs.add_argument("--lines", type=int, default=100, help="tail N lines (default 100)")
    p_logs.add_argument("--follow", action="store_true", help="follow log output")

    args = parser.parse_args(argv)

    if args.command == "start":
        return action_start(args.build)
    if args.command == "stop":
        return action_stop()
    if args.command == "restart":
        return action_restart()
    if args.command == "status":
        return action_status(args.json)
    if args.command == "logs":
        return action_logs(args.lines, args.follow)
    parser.print_help()
    return 2


if __name__ == "__main__":
    raise SystemExit(main())
