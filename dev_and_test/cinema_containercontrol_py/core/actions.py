"""Stack actions — the ONLY module issuing mutating docker commands.

Explicit service lists, profiles derived from the registry, LDIF render
before compose up, integration network guard, apps + quickdev stacks and
the host simulators.
"""
from __future__ import annotations

from core import authentik_bootstrap, ldap_login_bootstrap, paths
from core.log_pipeline import LogPipeline
from core.registry import Registry
from core.transport import (
    Transport,
    compose_argv,
    compose_env_file_for,
    compose_files_for,
    strv,
)

DEV_PROFILES = [
    "tools", "identity", "nextcloud", "office", "mail", "sim", "sso", "erp", "sim-bus",
]
INTEGRATION_NETWORK = "cinemagsys_integration"
SIM_TARGETS = [
    ("sim-payment", ["paypal", "stripe", "credit_card"]),
    ("sim-mail", ["mail"]),
]


def ensure_network(transport: Transport, log: LogPipeline) -> None:
    res = transport.run(
        strv(["docker", "network", "inspect", INTEGRATION_NETWORK]), 15, paths.repo_root()
    )
    if res.rc == 0:
        return
    res = transport.run(
        strv(["docker", "network", "create", INTEGRATION_NETWORK]), 30, paths.repo_root()
    )
    out = res.out or "created"
    log.push(f"[stack] network {INTEGRATION_NETWORK}: {out}\n")


def simctl(transport: Transport, verb: str, sids: list[str], log: LogPipeline) -> int:
    targets: list[str] = []
    for sid in sids:
        for sim_id, names in SIM_TARGETS:
            if sim_id == sid:
                targets.extend(names)
    rc_total = 0
    for target in targets:
        argv = ["bash", str(paths.simctl_script()), verb, target]
        res = transport.run(argv, 180, paths.dev_and_test())
        log.push(res.out + "\n")
        if res.rc != 0:
            rc_total = res.rc
    return rc_total


def by_stack(registry: Registry, sids: list[str]) -> dict[str, list[str]]:
    groups: dict[str, list[str]] = {}
    for sid in sids:
        svc = registry.services.get(sid)
        if svc is not None:
            groups.setdefault(svc.stack, []).append(sid)
    return groups


def compose_names(registry: Registry, sids: list[str]) -> list[str]:
    return [
        registry.services[s].compose_service_name()
        for s in sids
        if s in registry.services
    ]


def profile_args(registry: Registry, sids: list[str]) -> list[str]:
    """``--profile`` flags derived from the registry (profile-gated services)."""
    profiles = sorted(
        {registry.services[s].profile for s in sids if s in registry.services and registry.services[s].profile}
    )
    args: list[str] = []
    for profile in profiles:
        args += ["--profile", profile]
    return args


def start_services(
    registry: Registry,
    transport: Transport,
    sids: list[str],
    log: LogPipeline,
    build: bool,
) -> int:
    """Start an explicit service list (profiles make services eligible)."""
    rc_total = 0
    groups = by_stack(registry, sids)
    compose_sids = groups.pop("dev", []) + groups.pop("sim", [])
    if compose_sids:
        files, cwd = compose_files_for("dev")
        args = profile_args(registry, compose_sids)
        args += ["up", "-d"]
        if build:
            args.append("--build")
        args += compose_names(registry, compose_sids)
        ensure_network(transport, log)
        if "ldap" in compose_sids and paths.ldap_render_script().is_file():
            res = transport.run(
                ["bash", str(paths.ldap_render_script())], 60, paths.compose_dir()
            )
            log.push(res.out + "\n")
            if res.rc != 0:
                return res.rc  # no bootstrap LDIFs -> ldap exits (1)
        res = transport.run(
            compose_argv(files, paths.dev_env_file(), args), 600, cwd
        )
        msg = res.out or f"[stack] started {len(compose_sids)} service(s)"
        log.push(msg + "\n")
        if res.rc != 0:
            # Combined start failed — retry each service isolated so one
            # failing service never blocks the whole stack.
            log.push(
                f"[stack] combined start failed (rc {res.rc}) — "
                "retrying each service isolated\n"
            )
            failed: list[str] = []
            for sid in compose_sids:
                single = [sid]
                one_args = profile_args(registry, single) + ["up", "-d"]
                if build:
                    one_args.append("--build")
                one_args += compose_names(registry, single)
                one = transport.run(
                    compose_argv(files, paths.dev_env_file(), one_args), 600, cwd
                )
                if one.rc != 0:
                    failed.append(sid)
                    log.push(f"[stack] {sid}: FAILED (rc {one.rc})\n{one.out}\n")
                else:
                    log.push(f"[stack] {sid}: started (isolated)\n")
            if failed:
                rc_total = res.rc
                log.push(
                    f"[stack] isolated retry finished — failed service(s): "
                    f"{', '.join(failed)}\n"
                )
        # Rev. 100: after an Authentik start verify OIDC discovery and apply
        # the blueprints explicitly when they were not picked up by the worker.
        authentik_bootstrap.bootstrap_after_start(transport, log, compose_sids)
        # Rev. 101: apply the OpenLDAP login settings for the connected services
        # (Nextcloud user_ldap, Dolibarr LDAP + users, Invoice Ninja OIDC,
        # browser hosts entry) — idempotent host script, see core/ldap_login_bootstrap.py.
        ldap_login_bootstrap.bootstrap_after_start(transport, log, compose_sids)
    if "quickdev" in groups:
        files, cwd = compose_files_for("quickdev")
        args = profile_args(registry, groups["quickdev"]) + ["up", "-d"]
        args += compose_names(registry, groups["quickdev"])
        res = transport.run(
            compose_argv(files, compose_env_file_for("quickdev"), args), 600, cwd
        )
        log.push(res.out + "\n")
        if res.rc != 0:
            rc_total = res.rc
    if "host-sim" in groups:
        rc = simctl(transport, "start", groups["host-sim"], log)
        if rc != 0:
            rc_total = rc
    return rc_total


def stop_services(
    registry: Registry,
    transport: Transport,
    sids: list[str],
    log: LogPipeline,
) -> int:
    rc_total = 0
    groups = by_stack(registry, sids)
    compose_sids = groups.pop("dev", []) + groups.pop("sim", [])
    if compose_sids:
        files, cwd = compose_files_for("dev")
        args = profile_args(registry, compose_sids) + ["stop"]
        args += compose_names(registry, compose_sids)
        res = transport.run(compose_argv(files, paths.dev_env_file(), args), 180, cwd)
        log.push(res.out + "\n")
        if res.rc != 0:
            rc_total = res.rc
    if "quickdev" in groups:
        files, cwd = compose_files_for("quickdev")
        args = profile_args(registry, groups["quickdev"]) + ["stop"]
        args += compose_names(registry, groups["quickdev"])
        res = transport.run(
            compose_argv(files, compose_env_file_for("quickdev"), args), 180, cwd
        )
        log.push(res.out + "\n")
        if res.rc != 0:
            rc_total = res.rc
    if "host-sim" in groups:
        rc = simctl(transport, "stop", groups["host-sim"], log)
        if rc != 0:
            rc_total = rc
    return rc_total


def restart_services(
    registry: Registry,
    transport: Transport,
    sids: list[str],
    log: LogPipeline,
) -> int:
    rc_total = 0
    groups = by_stack(registry, sids)
    compose_sids = groups.pop("dev", []) + groups.pop("sim", [])
    if compose_sids:
        files, cwd = compose_files_for("dev")
        args = profile_args(registry, compose_sids) + ["restart"]
        args += compose_names(registry, compose_sids)
        res = transport.run(compose_argv(files, paths.dev_env_file(), args), 300, cwd)
        log.push(res.out + "\n")
        if res.rc != 0:
            rc_total = res.rc
    if "quickdev" in groups:
        files, cwd = compose_files_for("quickdev")
        args = profile_args(registry, groups["quickdev"]) + ["restart"]
        args += compose_names(registry, groups["quickdev"])
        res = transport.run(
            compose_argv(files, compose_env_file_for("quickdev"), args), 300, cwd
        )
        log.push(res.out + "\n")
        if res.rc != 0:
            rc_total = res.rc
    if "host-sim" in groups:
        simctl(transport, "stop", groups["host-sim"], log)
        rc = simctl(transport, "start", groups["host-sim"], log)
        if rc != 0:
            rc_total = rc
    return rc_total
