"""Headless diagnostics and CLI actions.

Handles: --self-check, --set-pos-bar <v>, --set-pos-karte <v>,
--sync-registry [--write], --list-profiles.
``run_cli`` returns an exit code for CLI flags, or None when the GUI starts.
"""
from __future__ import annotations

import os

from core import paths, tools
from core.compose_sync import adopt, audit
from core.profiles import ConnectionProfile, ProfileStore
from core.registry import Registry
from core.state_model import StateModel
from core.transport import Transport


def self_check() -> int:
    problems: list[str] = []
    print(f"{paths.APP_NAME} {paths.APP_VERSION} — self-check (Python/CustomTkinter)")
    euid = os.geteuid() if hasattr(os, "geteuid") else -1
    print(f"  euid          : {euid} ({os.environ.get('USER', '?')})")
    print("  gui toolkit   : customtkinter")
    print(f"  compose dir   : {paths.compose_dir()}")
    print(f"  registry      : {paths.registry_file()}")
    print(f"  config dir    : {paths.config_dir()}")
    if euid == 0:
        problems.append("running as root — start the GUI without sudo")
    if not paths.compose_dir().is_dir():
        problems.append(f"dev compose dir missing: {paths.compose_dir()}")
    try:
        registry = Registry.load()
        model = StateModel(registry)
        print(f"  services      : {len(registry.services)} · preset {model.current_preset(registry)}")
        groups = ", ".join(
            f"{g.id}={len(registry.services_in_group(g.id))}" for g in registry.groups
        )
        print(f"  groups        : {groups}")
    except ValueError as exc:
        problems.append(f"registry/model error: {exc}")
    transport = Transport(ConnectionProfile())
    ver = transport.docker_version()
    comp = transport.compose_version()
    print(f"  docker        : {ver.out if ver.rc == 0 else f'unavailable ({ver.out})'}")
    if ver.rc != 0:
        problems.append(f"docker CLI unusable: {ver.out}")
    print(f"  compose       : {comp.out if comp.rc == 0 else 'MISSING'}")
    if comp.rc != 0:
        problems.append("docker compose plugin unavailable")
    karte = tools.pos_read("karte")
    bar = tools.pos_read("bar")
    pos_ok = tools.pos_write(karte, "karte") and tools.pos_write(bar, "bar")
    suffix = "" if pos_ok else " — WRITE FAILED"
    print(
        f"  pos-simulation: {paths.pos_state_file()} (bar={bar} · karte={karte}{suffix})"
    )
    if not pos_ok:
        problems.append(
            f"POS simulation state file not writable: {paths.pos_state_file()}"
        )
    print(f"  sso           : {tools.sso_verify_text()}")
    if not problems:
        print("\nself-check: OK")
        return 0
    print("\nPROBLEMS")
    for problem in problems:
        print(f"  - {problem}")
    return 1


def sync_registry(write: bool) -> int:
    try:
        registry = Registry.load()
    except ValueError as exc:
        print(f"ERROR: {exc}")
        return 1
    transport = Transport(ConnectionProfile())
    reports = audit(registry, transport)
    drift = False
    for report in reports:
        print(f"[{report.stack}]")
        if report.clean():
            print("  clean — registry and compose are in sync")
            continue
        drift = True
        for name in report.missing_in_registry:
            print(f"  missing in registry: {name}")
        for name in report.missing_in_compose:
            print(f"  missing in compose : {name}")
    if not drift:
        return 0
    if not write:
        print("\ndry run — re-run with --sync-registry --write to adopt missing services")
        return 0
    added = adopt(registry, reports)
    print(f"adopted {len(added)} service(s): {', '.join(added) or '—'}")
    return 0


def list_profiles() -> int:
    store = ProfileStore.load()
    for profile in store.profiles:
        marker = "*" if profile.name == store.active else " "
        print(f"{marker} {profile.name}  ({profile.kind})")
    return 0


def run_cli(args: list[str]) -> int | None:
    """Return an exit code for CLI flags, or None when the GUI should start."""
    if "--self-check" in args:
        return self_check()
    if "--set-pos-bar" in args:
        idx = args.index("--set-pos-bar")
        value = args[idx + 1] if idx + 1 < len(args) else ""
        ok = tools.pos_write(value, "bar")
        print("ok" if ok else f"invalid bar outcome: {value!r} (ok|reject)")
        return 0 if ok else 2
    if "--set-pos-karte" in args:
        idx = args.index("--set-pos-karte")
        value = args[idx + 1] if idx + 1 < len(args) else ""
        ok = tools.pos_write(value, "karte")
        print("ok" if ok else f"invalid karte outcome: {value!r} (ok|reject|timeout)")
        return 0 if ok else 2
    if "--sync-registry" in args:
        return sync_registry("--write" in args)
    if "--list-profiles" in args:
        return list_profiles()
    return None
