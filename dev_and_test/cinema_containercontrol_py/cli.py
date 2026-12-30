#!/usr/bin/env python3
"""Cinema ContainerControl — headless service CLI (Rev. 106).

Terminal-friendly companion to the GUI: drive ANY registry service (incl. the
Rev. 106 Matrix + Nextcloud Talk entries) from cmd/bash:

    python3 cli.py start matrix-synapse
    python3 cli.py stop talk-turn
    python3 cli.py restart matrix-element
    python3 cli.py status matrix-synapse
    python3 cli.py healthcheck matrix-synapse
    python3 cli.py network-check matrix-synapse   # DNS + shared network check
    python3 cli.py logs matrix-synapse --tail 200

Service ids come from container_registry.json (Registry.load()). Uses plain
`docker compose` in dev_and_test/docker_containers — no docker SDK.
"""
from __future__ import annotations

import argparse
import subprocess
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))

from core import paths  # noqa: E402
from core.registry import Registry, Service  # noqa: E402


def compose(service: Service, *args: str) -> int:
    """Run `docker compose` (adding --profile when the service declares one)."""
    cmd = ["docker", "compose"]
    if service.profile:
        cmd += ["--profile", str(service.profile)]
    cmd += list(args)
    proc = subprocess.run(cmd, cwd=str(paths.compose_dir()))
    return proc.returncode


def find(registry: Registry, service_id: str) -> Service:
    svc = registry.services.get(service_id)
    if svc is None:
        known = ", ".join(sorted(registry.services))
        raise SystemExit(f"ERROR: unknown service id '{service_id}'.\nKnown: {known}")
    return svc


def cmd_start(registry: Registry, args: argparse.Namespace) -> int:
    svc = find(registry, args.service)
    return compose(svc, "up", "-d", svc.compose_service_name())


def cmd_stop(registry: Registry, args: argparse.Namespace) -> int:
    svc = find(registry, args.service)
    return compose(svc, "stop", svc.compose_service_name())


def cmd_restart(registry: Registry, args: argparse.Namespace) -> int:
    svc = find(registry, args.service)
    return compose(svc, "restart", svc.compose_service_name())


def cmd_status(registry: Registry, args: argparse.Namespace) -> int:
    svc = find(registry, args.service)
    return compose(svc, "ps", svc.compose_service_name())


def cmd_healthcheck(registry: Registry, args: argparse.Namespace) -> int:
    svc = find(registry, args.service)
    name = svc.container_name or svc.compose_service_name()
    proc = subprocess.run(
        ["docker", "inspect", "--format",
         "{{.State.Status}} / {{if .State.Health}}{{.State.Health.Status}}"
         "{{else}}no-healthcheck{{end}}", name],
        capture_output=True, text=True)
    print(proc.stdout.strip() or proc.stderr.strip())
    return proc.returncode


def cmd_networkcheck(registry: Registry, args: argparse.Namespace) -> int:
    """Verify the service shares a user-defined bridge with the core stack."""
    svc = find(registry, args.service)
    name = svc.container_name or svc.compose_service_name()
    proc = subprocess.run(
        ["docker", "inspect", "--format",
         "{{range $k, $v := .NetworkSettings.Networks}}{{$k}} {{end}}", name],
        capture_output=True, text=True)
    if proc.returncode != 0:
        print(f"FAIL: container '{name}' not inspectable: {proc.stderr.strip()}")
        return 1
    nets = proc.stdout.split()
    shared = [n for n in nets if n in ("cinemagsys_integration", "cinemagsys-dev_ch_integration")]
    print(f"container : {name}")
    print(f"networks  : {', '.join(nets) or '(none)'}")
    print(f"shared    : {', '.join(shared) or 'NONE'}")
    probe = subprocess.run(
        ["docker", "exec", name, "sh", "-c",
         "getent hosts matrix-synapse ldap nextcloud 2>/dev/null | head -3"],
        capture_output=True, text=True)
    print("dns probe :\n" + (probe.stdout.strip() or "  (no resolution)"))
    ok = bool(shared)
    print("RESULT:", "OK" if ok else "FAIL (no shared integration network)")
    return 0 if ok else 1


def cmd_logs(registry: Registry, args: argparse.Namespace) -> int:
    svc = find(registry, args.service)
    return compose(svc, "logs", "--tail", str(args.tail), svc.compose_service_name())


def main(argv: list[str] | None = None) -> int:
    argv = list(sys.argv[1:] if argv is None else argv)
    registry = Registry.load()

    # Rev. 106: poster + seeding tasks (delegate to the tools_dev scripts).
    tasks = {
        "audit-posters": paths.dev_and_test() / "tools_dev" / "audit_posters.py",
        "backfill-posters": paths.dev_and_test() / "tools_dev" / "backfill_posters.py",
        "seed": paths.dev_and_test() / "tes_seed" / "orchestrator.py",
    }
    if argv and argv[0] in tasks:
        return subprocess.run([sys.executable, str(tasks[argv[0]]), *argv[1:]]).returncode

    parser = argparse.ArgumentParser(
        description="Cinema ContainerControl CLI (Rev. 106). "
                    "Tasks: audit-posters | backfill-posters | seed (--dry-run/--resume/--verify-counts)")
    sub = parser.add_subparsers(dest="command", required=True)
    for name, fn in (("start", cmd_start), ("stop", cmd_stop),
                     ("restart", cmd_restart), ("status", cmd_status),
                     ("healthcheck", cmd_healthcheck),
                     ("network-check", cmd_networkcheck), ("logs", cmd_logs)):
        p = sub.add_parser(name)
        p.add_argument("service", help="registry service id (e.g. matrix-synapse)")
        if name == "logs":
            p.add_argument("--tail", type=int, default=100)
        p.set_defaults(func=fn)
    args = parser.parse_args(argv)
    return int(args.func(registry, args))


if __name__ == "__main__":
    sys.exit(main())
