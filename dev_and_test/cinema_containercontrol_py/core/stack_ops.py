"""Stack-level actions: start_stack, stop_all, per-service/group actions."""
from __future__ import annotations

from core import paths
from core.actions import (
    DEV_PROFILES,
    restart_services,
    simctl,
    start_services,
    stop_services,
)
from core.log_pipeline import LogPipeline
from core.registry import Registry
from core.state_model import StateModel
from core.transport import (
    Transport,
    compose_argv,
    compose_env_file_for,
    compose_files_for,
    strv,
)


def start_stack(
    registry: Registry,
    model: StateModel,
    transport: Transport,
    log: LogPipeline,
) -> int:
    """Write integration flags, then start exactly the effective services."""
    try:
        written = model.write_integrations_json(registry)
        log.push(f"[stack] integration flags written: {written}\n")
    except OSError as exc:
        log.push(f"[stack] integration flags failed: {exc}\n")
    plan = model.plan(registry)
    if not plan:
        summary = "nothing switched on"
    else:
        summary = ", ".join(f"{stack}={len(ids)}" for stack, ids in plan)
    log.push(f"[stack] plan: {summary}\n")
    sids = [sid for _stack, ids in plan for sid in ids]
    if not sids:
        return 0
    return start_services(registry, transport, sids, log, True)


def stop_all(_registry: Registry, transport: Transport, log: LogPipeline) -> int:
    """Stop host simulators, down every dev project, remove project leftovers."""
    rc_total = simctl(transport, "stop", ["sim-payment", "sim-mail"], log)
    down: list[str] = []
    for profile in DEV_PROFILES:
        down += ["--profile", profile]
    down += ["down", "--remove-orphans"]
    files, cwd = compose_files_for("dev")
    res = transport.run(compose_argv(files, paths.dev_env_file(), down), 300, cwd)
    log.push(res.out + "\n")
    if res.rc != 0:
        rc_total = res.rc
    if paths.quickdev_compose_file().is_file():
        files, cwd = compose_files_for("quickdev")
        args = ["--profile", "tools", "down", "--remove-orphans"]
        res = transport.run(
            compose_argv(files, compose_env_file_for("quickdev"), args), 300, cwd
        )
        log.push(res.out + "\n")
        if res.rc != 0:
            rc_total = res.rc
    for project in (
        "cinehaus-dev",
        "cinehaus-apps",
        "cinehaus-quickdev",
        "cinemagsys-dev",
        "cinemagsys-apps",
    ):
        filt = f"label=com.docker.compose.project={project}"
        res = transport.run(
            strv(["docker", "ps", "-aq", "--filter", filt]), 30, paths.repo_root()
        )
        leftovers = res.out.split() if res.rc == 0 else []
        if leftovers:
            res = transport.run(
                ["docker", "rm", "-f", *leftovers], 120, paths.repo_root()
            )
            log.push(res.out + "\n")
            log.push(f"[stack] {len(leftovers)} leftover {project} container(s) removed.\n")
    return rc_total


def service_action(
    registry: Registry,
    transport: Transport,
    sid: str,
    action: str,
    log: LogPipeline,
) -> int:
    sids = [sid]
    if action == "start":
        return start_services(registry, transport, sids, log, False)
    if action == "stop":
        return stop_services(registry, transport, sids, log)
    if action == "restart":
        return restart_services(registry, transport, sids, log)
    return 2


def group_action(
    registry: Registry,
    model: StateModel,
    transport: Transport,
    gid: str,
    action: str,
    log: LogPipeline,
) -> int:
    sids = model.effective_in_group(registry, gid)
    if not sids:
        log.push(f"[stack] group {gid}: no effective services switched on.\n")
        return 0
    if action == "start":
        return start_services(registry, transport, sids, log, False)
    return stop_services(registry, transport, sids, log)


def restart_effective(
    registry: Registry,
    model: StateModel,
    transport: Transport,
    log: LogPipeline,
) -> int:
    sids = [
        svc.id
        for svc in registry.all()
        if model.effective(registry, svc.id) and svc.stack in ("dev", "sim", "apps")
    ]
    if not sids:
        log.push("[stack] nothing switched on to restart.\n")
        return 0
    return restart_services(registry, transport, sids, log)
