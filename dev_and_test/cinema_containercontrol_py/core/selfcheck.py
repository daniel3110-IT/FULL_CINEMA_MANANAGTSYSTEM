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


def _bundle_compose(action: str, bundle_id: str) -> int:
    """Start/stop one simulation bundle container (Rev. 112 bundle compose)."""
    from core import bundles as bundle_mod
    from core.profiles import ConnectionProfile

    bundle = bundle_mod.find_bundle(bundle_id)
    if bundle is None:
        print(f"ERROR: unknown bundle: {bundle_id}")
        return 1
    argv = [
        "docker", "compose", "-f", "docker-compose.sim-bundles.yml",
        "--profile", "*", action, "-d", bundle.id,
    ]
    result = Transport(ConnectionProfile()).run(argv, 120, paths.compose_dir())
    print(result.out)
    return 0 if result.rc == 0 else 1


def _all_bundles(action: str) -> int:
    """Start/stop ALL 10 bundle containers via the bundle compose file."""
    from core import bundles as bundle_mod
    from core.profiles import ConnectionProfile

    items = bundle_mod.load_bundles()
    functions = [fn for b in items for fn in b.functions]
    if not functions:
        print("ERROR: no simulation bundles found")
        return 1
    print(f"{action} all bundles: {len(items)} bundles / {len(functions)} functions")
    argv = [
        "docker", "compose", "-f", "docker-compose.sim-bundles.yml",
        "--profile", "*", action, "-d",
    ]
    result = Transport(ConnectionProfile()).run(argv, 180, paths.compose_dir())
    print(result.out)
    return 0 if result.rc == 0 else 1


def run_cli(args: list[str]) -> int | None:
    """Return an exit code for CLI flags, or None when the GUI should start."""
    if "--self-check" in args:
        return self_check()
    # Rev. 112: start/stop all 10 bundles (max 10 events per cycle).
    if "--start-all-bundles" in args:
        return _all_bundles("up")
    if "--stop-all-bundles" in args:
        return _all_bundles("stop")
    # Rev. 112: start/stop one of the 10 simulation bundles (docker compose).
    if "--start-bundle" in args:
        idx = args.index("--start-bundle")
        value = args[idx + 1] if idx + 1 < len(args) else ""
        return _bundle_compose("up", value)
    if "--stop-bundle" in args:
        idx = args.index("--stop-bundle")
        value = args[idx + 1] if idx + 1 < len(args) else ""
        return _bundle_compose("stop", value)
    # Rev. 123 (F-201/F-168): dual-mode simulation orchestration.
    if "--sim-mode" in args:
        idx = args.index("--sim-mode")
        value = args[idx + 1] if idx + 1 < len(args) else ""
        from core import sim_mode as sim_mode_mod

        ok, detail = sim_mode_mod.set_mode(value)
        print(detail)
        return 0 if ok else 2
    if "--sim-status" in args:
        from core import sim_mode as sim_mode_mod

        import json as _json

        print(_json.dumps(sim_mode_mod.status(), indent=2, ensure_ascii=False))
        return 0
    # Rev. 123 (F-171): payment sim presets ok/reject/timeout.
    if "--set-payment-preset" in args:
        idx = args.index("--set-payment-preset")
        value = args[idx + 1] if idx + 1 < len(args) else ""
        ok = tools.payment_preset_apply(value)
        print("ok" if ok else f"invalid preset: {value!r} (ok|reject|timeout)")
        return 0 if ok else 2
    # Rev. 123 (F-180): 10-event guard (Test/Chaos mode only — F-201 exempt).
    if "--sim-guard" in args:
        idx = args.index("--sim-guard")
        raw = args[idx + 1] if idx + 1 < len(args) else ""
        try:
            count = int(raw)
        except ValueError:
            print(f"invalid event count: {raw!r}")
            return 2
        from core import sim_mode as sim_mode_mod

        allowed, detail = sim_mode_mod.event_guard(count)
        print(detail)
        return 0 if allowed else 3
    # Rev. 123 (F-169/F-170): scenario library + chaos catalog overview.
    if "--list-scenarios" in args:
        from core import scenarios as scenario_mod

        for entry in scenario_mod.scenario_library():
            funcs = entry.get("functions", [])
            print(
                f"{entry.get('id', ''):<18} {len(funcs)} function(s)"
                f"  auto_stop={entry.get('auto_stop_min', 0)} min"
            )
        return 0
    if "--list-chaos" in args:
        from core import scenarios as scenario_mod

        for entry in scenario_mod.chaos_catalog():
            print(
                f"{entry.get('id', ''):<28} auto_stop_s={entry.get('auto_stop_s')}"
                f"  blast_radius={entry.get('blast_radius', '')}"
            )
        return 0
    # Rev. 112: print the 10-bundle simulation container plan (sim_state.json).
    if "--list-bundles" in args:
        from core import bundles as bundle_mod

        items = bundle_mod.load_bundles()
        print(f"Simulation container bundles (max {bundle_mod.max_containers()}) — {len(items)}:")
        for bundle in items:
            print(f"  {bundle.id:<24} {bundle.count()} function(s)")
            for fn in bundle.functions:
                print(f"      - {fn}")
        return 0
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
