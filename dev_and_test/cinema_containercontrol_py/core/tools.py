"""Headless-safe helpers: POS simulation, SSO bridge, connection tests, IAM sync.

Every file path comes from paths.py (canonical dev_and_test/simulations/
pos_terminal_state.json and dev_and_test/docker_containers/integrations.json).
"""
from __future__ import annotations

import datetime
import json
import os

from core import paths, state_model
from core.http_client import probe_url
from core.log_pipeline import LogPipeline
from core.registry import Registry
from core.state_model import StateModel
from core.transport import Transport, is_local, strv

_POS_OUTCOMES = {
    "karte": ["ok", "reject", "timeout"],
    "bar": ["ok", "reject"],
}


def pos_outcomes(kind: str) -> list[str]:
    return _POS_OUTCOMES.get(kind, [])


# Rev. 123 (F-171): payment sim presets surfaced as ok/reject/timeout toggles.
_PAYMENT_PRESETS = {
    "ok": {"bar": "ok", "karte": "ok"},
    "reject": {"bar": "reject", "karte": "reject"},
    "timeout": {"bar": "ok", "karte": "timeout"},
}


def payment_presets() -> list[str]:
    """Available payment sim presets (ok/reject/timeout)."""
    return list(_PAYMENT_PRESETS)


def payment_preset_apply(preset: str) -> bool:
    """Apply one preset to the POS simulation state (bar + karte)."""
    outcomes = _PAYMENT_PRESETS.get(preset)
    if outcomes is None:
        return False
    ok = True
    for kind, outcome in outcomes.items():
        ok = pos_write(outcome, kind) and ok
    return ok


def pos_state() -> dict[str, str]:
    state = {"karte": "ok", "bar": "ok"}
    try:
        data = json.loads(paths.pos_state_file().read_text(encoding="utf-8"))
    except (OSError, json.JSONDecodeError):
        return state
    if not isinstance(data, dict):
        return state
    for kind in ("karte", "bar"):
        value = data.get(kind)
        if isinstance(value, str) and value in pos_outcomes(kind):
            state[kind] = value
    return state


def pos_read(kind: str) -> str:
    """Current simulated outcome for 'karte' or 'bar'."""
    return pos_state().get(kind, "ok")


def pos_write(outcome: str, kind: str) -> bool:
    """Atomically write one simulated outcome to the CANONICAL state file."""
    if outcome not in pos_outcomes(kind):
        return False
    target = paths.pos_state_file()
    state = pos_state()
    state[kind] = outcome
    state["updated"] = datetime.datetime.now().strftime("%Y-%m-%dT%H:%M:%S")
    try:
        target.parent.mkdir(parents=True, exist_ok=True)
        tmp = target.with_suffix(".json.tmp")
        tmp.write_text(json.dumps(state), encoding="utf-8")
        os.replace(tmp, target)
    except OSError:
        return False
    return True


def env_value(key: str) -> str:
    """Value of KEY=... in dev_and_test/docker_containers/.env ('' when missing)."""
    try:
        text = paths.dev_env_file().read_text(encoding="utf-8", errors="replace")
    except OSError:
        return ""
    prefix = f"{key}="
    for line in text.splitlines():
        trimmed = line.strip()
        if trimmed.startswith(prefix):
            return trimmed.split("=", 1)[1].strip().strip('"').strip("'")
    return ""


def sso_flag_read() -> bool:
    return state_model.read_integration_flag("sso")


def sso_flag_write(enabled: bool) -> bool:
    return state_model.set_integration_flag("sso", enabled)


def sso_secret_present() -> bool:
    return len(env_value("CINEHAUS_SSO_SECRET")) >= 16


def sso_verify_text() -> str:
    flag = "ON" if sso_flag_read() else "OFF"
    secret = "set" if sso_secret_present() else "MISSING (CINEHAUS_SSO_SECRET)"
    handoff = "configured" if env_value("CINEHAUS_SSO_HANDOFF_URL") else "not configured"
    return f"SSO flag: {flag}  |  secret: {secret}  |  handoff: {handoff}"


def connection_tests(
    transport: Transport, model: StateModel, registry: Registry
) -> list[tuple[str, bool]]:
    """Probe only EFFECTIVE rows; URL probes run for the local profile only."""
    results: list[tuple[str, bool]] = []
    eff = lambda sid: model.effective(registry, sid)  # noqa: E731
    if is_local(transport):
        checks: list[tuple[str, str]] = []
        if eff("public-web"):
            checks.append(("Public Web (:8081)", "http://127.0.0.1:8081/"))
        if eff("admin-suite"):
            checks.append(("Admin Suite (:8098)", "http://127.0.0.1:8098/"))
        if eff("pos-kiosk"):
            checks.append(("POS Kiosk (:8099)", "http://127.0.0.1:8099/"))
        if eff("cinema-control"):
            checks.append(("CinemaControl (:8100)", "http://127.0.0.1:8100/"))
        if eff("nextcloud"):
            checks.append(("Nextcloud (:8080)", "http://127.0.0.1:8080/"))
        if eff("public-web") and eff("ldap"):
            checks.append(
                (
                    "SSO status endpoint",
                    "http://127.0.0.1:8081/index.php?seite=sso&aktion=status",
                )
            )
        if eff("sim-payment"):
            checks.append(("paypal sim (:8181)", "http://127.0.0.1:8181/"))
        if eff("sim-mail"):
            checks.append(("mail sim (:8184)", "http://127.0.0.1:8184/"))
        if eff("stalwart-mail"):
            checks.append(("Stalwart Web Admin (:8091)", "http://127.0.0.1:8091/"))
        for name, url in checks:
            results.append((name, probe_url(url, 3.0)))
    probe_ct = "cinemagsys-core-api"
    for sid in ("public-web", "admin-suite", "pos-kiosk", "cinema-control"):
        if eff(sid):
            probe_ct = registry.services[sid].container_name or probe_ct
            break
    if eff("ldap"):
        res = transport.run(
            strv(["docker", "exec", probe_ct, "bash", "-c",
                  "exec 3<>/dev/tcp/ldap/389 && echo ok"]),
            15,
            paths.repo_root(),
        )
        results.append((f"{probe_ct} -> LDAP :389", res.rc == 0))
    if eff("db"):
        res = transport.run(
            strv(["docker", "exec", probe_ct, "bash", "-c",
                  "exec 3<>/dev/tcp/db/3306 && echo ok"]),
            15,
            paths.repo_root(),
        )
        results.append((f"{probe_ct} -> MariaDB :3306", res.rc == 0))
    return results


def iam_sync(transport: Transport, log: LogPipeline) -> int:
    """IAM pull: LDAP groups -> MitarbeiterRolle (cli/iam_sync.php --pull)."""
    res = transport.run(
        strv(["docker", "exec", "cinemagsys-admin-suite", "php", "cli/iam_sync.php", "--pull"]),
        300,
        paths.repo_root(),
    )
    log.push(f"\n--- IAM sync --pull (rc={res.rc}) ---\n{res.out}\n")
    return res.rc


SEED_TARGETS = [5000, 6000, 7000, 8000]
SEED_MODULES = ["customers", "staff", "catalog", "concessions", "erp"]


def seeds_build_argv(mode: str, target: int, modules: list[str]) -> list[str]:
    """docker exec argv for one seed run. mode: 'run' | 'dry-run' | 'reset'."""
    argv = [
        "docker", "exec", "cinemagsys-admin-suite",
        "php", "cli/seed_massive.php", f"--target={target}",
    ]
    if modules:
        argv.append(f"--only={','.join(modules)}")
    if mode == "dry-run":
        argv.append("--dry-run")
    if mode == "reset":
        argv.append("--reset")
    return argv
