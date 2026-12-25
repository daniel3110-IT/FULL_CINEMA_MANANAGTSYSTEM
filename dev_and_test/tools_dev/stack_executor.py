#!/usr/bin/env python3
"""
CINEHAUS stack executor – the ONLY place that calls docker (Rev. 39).

Invariant (AUDIT §4.1): the GUI and this module use the docker CLI through
subprocess only. No docker SDK, no docker socket mount, no psutil, no
privileged containers. `dev_and_test/tools_dev/code_audit.py` enforces this.

Public API:
    plan_commands(model)             -> list[list[str]]   (dry-run)
    start_stack(model, log)          -> int               (0 = all ok)
    stop_all(model, log)             -> int
    start_service(model, sid, log)   -> int
    stop_service(model, sid, log)    -> int
    restart_service(model, sid, log) -> int
    probe_url(url)                   -> bool

"OFF = not started" works by passing an EXPLICIT service list to
`docker compose up -d` (AUDIT §4.4); profiles only make services eligible.
"""

from __future__ import annotations

import json
import subprocess
import sys
import urllib.request
from pathlib import Path

try:                                   # as package (tests) …
    from .stack_model import COMPOSE_DIR, REPO_ROOT, StackModel
except ImportError:                    # … or as a plain script (GUI)
    from stack_model import COMPOSE_DIR, REPO_ROOT, StackModel

# Rev. 47: COMPOSE_DIR is layout-aware (stack_model.resolve_compose_dir) –
# canonical dev_and_test/docker_containers (legacy docker/dev fallback for old checkouts).
SIMCTL = REPO_ROOT / "simulations" / "simctl.sh"
LDAP_RENDER = COMPOSE_DIR / "bin" / "ldap-render.sh"

# Rev. 40: `docker compose down` ohne --profile laesst Profil-Dienste stehen
# (ldap/lam, nextcloud, collabora, coturn, phpmyadmin; Rev. 50: stalwart-mail).
# Sie halten die Projektnetze belegt, waehrend `down` dennoch rc=0 liefert.
# Rev. 85: added the profiles introduced in Rev. 71–82 (sim, sso, erp, sim-bus).
DEV_PROFILES = ("tools", "identity", "nextcloud", "office", "talk", "mail",
                "sim", "sso", "erp", "sim-bus")
INTEGRATION_NETWORK = "cinemagsys_integration"
PROJECT_LABEL = "com.docker.compose.project=cinemagsys-dev"


def run(args: list[str], timeout: int = 120,
        cwd: Path | None = None) -> tuple[int, str]:
    """Run a whitelisted command; returns (returncode, combined output)."""
    try:
        proc = subprocess.run(
            args, capture_output=True, text=True, timeout=timeout,
            cwd=str(cwd or COMPOSE_DIR),
        )
        return proc.returncode, (proc.stdout + proc.stderr).strip()
    except subprocess.TimeoutExpired:
        return 124, "timeout"
    except FileNotFoundError:
        return 127, f"command not found: {args[0]}"


def _compose_files() -> list[str]:
    """Rev. 71: merge the simulator-fleet file when present (same project name)."""
    files = ["-f", "docker-compose.yml"]
    if (COMPOSE_DIR / "docker-compose.sim.yml").is_file():
        files += ["-f", "docker-compose.sim.yml"]
    return files


def compose(*args: str, timeout: int = 300) -> tuple[int, str]:
    return run(["docker", "compose", *_compose_files(), *args],
               timeout=timeout, cwd=COMPOSE_DIR)


def _ensure_integration_network(log) -> None:
    """Rev. 40: ch_integration ist `external` – bei Bedarf anlegen."""
    rc, _out = run(["docker", "network", "inspect", INTEGRATION_NETWORK],
                   timeout=15, cwd=REPO_ROOT)
    if rc == 0:
        return
    rc, out = run(["docker", "network", "create", INTEGRATION_NETWORK],
                  timeout=30, cwd=REPO_ROOT)
    log(f"[stack] network {INTEGRATION_NETWORK}: {out or 'created'}")


def probe_url(url: str, timeout: float = 3.0) -> bool:
    try:
        with urllib.request.urlopen(url, timeout=timeout):
            return True
    except Exception:  # noqa: BLE001 – probes never raise
        return False


# Rev. 49: Mailcow-Unterstützung komplett entfernt (externer Stack aufgelöst);
# der Executor steuert nur noch den Dev-Stack, Simulatoren und Host-Probes.


def _dev_args(model: StackModel, services: list[str], build: bool = True) -> list[str]:
    profiles = sorted({model.services[s].profile for s in services
                       if model.services[s].profile})
    args: list[str] = []
    for profile in profiles:
        args += ["--profile", profile]
    args += ["up", "-d"]
    if build:
        args.append("--build")
    args += services
    return args


def _sim_targets(service_ids: list[str]) -> list[str]:
    targets: list[str] = []
    if "sim-payment" in service_ids:
        targets += ["paypal", "stripe", "credit_card"]
    if "sim-mail" in service_ids:
        targets += ["mail"]
    return targets


def _ldap_render_args() -> list[str]:
    return ["bash", str(LDAP_RENDER)]


def plan_commands(model: StackModel) -> list[tuple[str, list[str]]]:
    """Every (cwd, argv) start_stack() would run – dry-run + unit tests."""
    plan = model.plan()
    commands: list[tuple[str, list[str]]] = []
    # Rev. 39: LDAP bootstrap LDIFs are rendered from ldap/templates/*.tpl + .env
    # BEFORE `compose up`. `ldap/generated/` is gitignored – if it is missing or
    # empty the identity profile starts without OUs, groups and service accounts.
    if "ldap" in plan["dev"] and LDAP_RENDER.is_file():
        commands.append((str(REPO_ROOT), _ldap_render_args()))
    if plan["dev"]:
        commands.append((str(COMPOSE_DIR),
                         ["docker", "compose", *_compose_files(),
                          *_dev_args(model, plan["dev"])]))
    for target in _sim_targets(plan["sim"]):
        commands.append((str(REPO_ROOT), ["bash", str(SIMCTL), "start", target]))
    for sid in plan["host"]:
        # Rev. 39: argv must be a list – `_exec` dispatches on argv[0] == "probe";
        # a bare URL string was split into single characters (rc=127).
        commands.append(("probe", ["probe", model.services[sid].probe or ""]))
    return commands


def _exec(cwd: str, argv: list[str], timeout: int = 600) -> tuple[int, str]:
    if argv[0] == "probe":
        url = argv[1] if len(argv) > 1 else ""
        ok = probe_url(url)
        return (0 if ok else 1, f"probe {url}: {'reachable' if ok else 'unreachable'}")
    if argv[0] == "skip":
        # Rev. 40: Hinweis-Pseudobefehl – startet nichts, ist aber kein Fehler.
        return 0, f"[stack] {argv[1] if len(argv) > 1 else ''}"
    return run(argv, timeout=timeout, cwd=Path(cwd))


def _diagnose_dev_stack(services: list[str], log) -> None:
    """Rev. 40: nach einem fehlgeschlagenen compose up Status + Logs zeigen.

    `compose up` meldet bei einer verletzten depends_on-Bedingung nur
    "container cinemagsys-ldap is unhealthy" – ohne Logs ist die Ursache nicht
    sichtbar. Dieser Helfer liest den Status aus `compose ps --format json`
    und zeigt die letzten Zeilen der betroffenen Container.
    """
    rc, out = compose("ps", "--format", "json", timeout=30)
    if rc != 0:
        log(f"[stack] diagnostics: 'docker compose ps' failed (rc={rc}): {out[:300]}")
        return
    states: dict[str, str] = {}
    for line in out.splitlines():
        line = line.strip()
        if not line:
            continue
        try:
            entry = json.loads(line)
        except json.JSONDecodeError:
            continue
        sid = str(entry.get("Service") or "")
        if not sid:
            continue
        state = str(entry.get("State") or "unknown")
        health = str(entry.get("Health") or "")
        states[sid] = f"{state} ({health})" if health else state
    interesting = [sid for sid in services
                   if any(word in states.get(sid, "")
                          for word in ("unhealthy", "exited", "dead", "restarting"))]
    for sid in interesting:
        log(f"[stack] {sid}: {states[sid]}")
        rc, out = compose("logs", "--no-color", "--tail", "60", sid, timeout=30)
        log(f"[stack] --- last log lines: {sid} ---")
        log(out)
    if not interesting:
        summary = ", ".join(f"{sid}={states.get(sid, 'missing')}" for sid in services)
        log(f"[stack] no unhealthy/exited dev container found ({summary})")
    if "ldap" in services and "unhealthy" in states.get("ldap", ""):
        log("[stack] LDAP unhealthy (stale bootstrap volume?) – reset with: "
            "bash dev_and_test/docker_containers/bin/ldap-reset.sh --yes")


# Rev. 48: a leftover Docker Desktop config (~/.docker/config.json with
# "credsStore": "desktop" but no docker-credential-desktop binary) breaks every
# registry lookup – `compose up --build` then dies with "error getting
# credentials" even for anonymous pulls of a public base image. The buildkit
# dump does not tell the user what to do, so the executor appends the remedy.
CREDENTIAL_HINT = ("[stack] Docker-Credential-Helper fehlt (typisch: Rest von "
                   "Docker Desktop in ~/.docker/config.json: \"credsStore\": "
                   "\"desktop\"). Fix: credsStore leeren/entfernen oder den "
                   "Helper nachinstallieren – danach erneut starten.")


def credential_hint(output: str) -> str:
    """Remedy text when compose failed on a missing credential helper."""
    low = (output or "").lower()
    if "error getting credentials" in low:
        return CREDENTIAL_HINT
    if "docker-credential-" in low and "executable file not found" in low:
        return CREDENTIAL_HINT
    return ""


def _sync_db_credentials(log=lambda _msg: None) -> None:
    """Rev. 42 (F-INF-02): Sync DB credentials with current .env before compose up."""
    sync_script = COMPOSE_DIR / "bin" / "db-sync-credentials.sh"
    if sync_script.is_file():
        rc, out = run(["bash", str(sync_script)], timeout=30, cwd=COMPOSE_DIR)
        if rc != 0:
            log(f"[executor] credential sync skipped (container may not be running): {out}")
        else:
            log(f"[executor] credentials synced: {out}")


def start_stack(model: StackModel, log=lambda _msg: None,
                dry_run: bool = False) -> int:
    """Start exactly the effective (switched-ON) services. Returns rc."""
    written = model.write_integrations_json()
    log(f"[stack] integration flags written: {written}")
    plan = model.plan()
    log("[stack] plan: " + ", ".join(f"{k}={len(v)}" for k, v in plan.items()))

    commands = plan_commands(model)
    if dry_run:
        for cwd, argv in commands:
            log(f"[dry-run] (cd {cwd} && {' '.join(argv)})")
        return 0

    if plan["dev"]:
        _ensure_integration_network(log)
        # Rev. 42 (F-INF-02): Sync DB credentials with current .env before compose up
        _sync_db_credentials(log)

    rc_total = 0
    for cwd, argv in commands:
        log(f"[run] (cd {cwd} && {' '.join(argv)})")
        rc, out = _exec(cwd, argv)
        log(out)
        if rc != 0:
            rc_total = rc
            if argv == _ldap_render_args():
                # Rev. 39: without bootstrap LDIFs the ldap container exits (1).
                log("[stack] LDAP LDIF rendering failed – aborting before 'compose up'.")
                return rc
            if (cwd == str(COMPOSE_DIR) and argv[:2] == ["docker", "compose"]
                    and "up" in argv):
                # Rev. 48: a missing credential helper is a host problem, not a container state.
                hint = credential_hint(out)
                if hint:
                    log(hint)
                _diagnose_dev_stack(plan["dev"], log)
    return rc_total


def _project_container_ids() -> list[str]:
    """Rev. 40: alle Dev-Container per Projekt-Label (profil-unabhaengig)."""
    rc, out = run(["docker", "ps", "-aq", "--filter", f"label={PROJECT_LABEL}"],
                  timeout=30, cwd=REPO_ROOT)
    return out.split() if rc == 0 else []


def stop_all(model: StackModel, log=lambda _msg: None) -> int:
    """Stop the dev stack + simulators (Rev. 49: Mailcow entfernt).

    Rev. 40: `compose down` beruecksichtigt nur aktive Profile. ldap/lam
    (identity), nextcloud, collabora, coturn und phpmyadmin bleiben sonst
    laufen, halten die Projektnetze belegt und `down` meldet trotzdem rc=0.
    Darum: Simulatoren zuerst, down mit ALLEN Profilen, danach ein
    Label-basierter Fallback, der alle Projekt-Container entfernt.
    """
    rc_total = 0
    rc, out = run(["bash", str(SIMCTL), "stop", "--alle"],
                  timeout=120, cwd=REPO_ROOT)
    log(out)
    if rc != 0 and rc != 127:      # 127: simctl/docker absent – not fatal
        rc_total = rc

    down_args: list[str] = []
    for profile in DEV_PROFILES:
        down_args += ["--profile", profile]
    down_args += ["down", "--remove-orphans"]
    rc, out = compose(*down_args, timeout=300)
    log(out)
    if rc != 0:
        rc_total = rc

    leftovers = _project_container_ids()
    if leftovers:
        rc, out = run(["docker", "rm", "-f", *leftovers],
                      timeout=120, cwd=REPO_ROOT)
        log(out)
        log(f"[stack] {len(leftovers)} leftover container(s) removed by project label.")
        if rc != 0:
            rc_total = rc
        # Zweiter down-Lauf raeumt jetzt die Projektnetze (der erste scheiterte,
        # weil die Reste sie noch belegt hielten). External-Netze bleiben.
        rc, out = compose(*down_args, timeout=120)
        if out:
            log(out)
        if rc != 0:
            rc_total = rc
    return rc_total


def start_service(model: StackModel, sid: str, log=lambda _msg: None) -> int:
    """Start ONE service (per-row ▶ button). Profiles make it eligible."""
    svc = model.service(sid)
    if svc.stack == "dev":
        _ensure_integration_network(log)
        if sid == "ldap" and LDAP_RENDER.is_file():
            rc, out = run(_ldap_render_args(), timeout=60, cwd=REPO_ROOT)
            log(out)
            if rc != 0:
                return rc
        # Rev. 40: Einzelstart ohne --build. Ein Rebuild im Einzelstart erstellt
        # die ldap-Abhaengigkeit neu, waehrend compose auf ihren Healthcheck
        # wartet – das endet in "No such container: <id>".
        rc, out = compose(*_dev_args(model, [sid], build=False))
        log(out)
        if rc != 0:
            hint = credential_hint(out)
            if hint:
                log(hint)
        return rc
    if svc.stack == "sim":
        rc_total = 0
        for target in _sim_targets([sid]):
            rc, out = run(["bash", str(SIMCTL), "start", target],
                          timeout=180, cwd=REPO_ROOT)
            log(out)
            if rc != 0:
                rc_total = rc
        return rc_total
    if svc.stack == "host":
        ok = probe_url(svc.probe or "")
        log(f"probe {svc.probe}: {'reachable' if ok else 'unreachable'}")
        return 0 if ok else 1
    log(f"[stack] unknown stack for {sid}")
    return 2


def stop_service(model: StackModel, sid: str, log=lambda _msg: None) -> int:
    svc = model.service(sid)
    if svc.stack == "dev":
        rc, out = compose("stop", sid)
        log(out)
        return rc
    if svc.stack == "sim":
        rc_total = 0
        for target in _sim_targets([sid]):
            rc, out = run(["bash", str(SIMCTL), "stop", target],
                          timeout=120, cwd=REPO_ROOT)
            log(out)
            if rc != 0:
                rc_total = rc
        return rc_total
    log(f"[stack] {sid} is a host probe – nothing to stop.")
    return 0


def restart_service(model: StackModel, sid: str, log=lambda _msg: None) -> int:
    svc = model.service(sid)
    if svc.stack == "dev":
        rc, out = compose("restart", sid)
        log(out)
        return rc
    return stop_service(model, sid, log) or start_service(model, sid, log)


def _main(argv: list[str]) -> int:
    """CLI: `python3 dev_and_test/tools_dev/stack_executor.py --dry-run [--preset core]`."""
    model = StackModel()
    if "--preset" in argv:
        model.preset(argv[argv.index("--preset") + 1])
    dry = "--dry-run" in argv
    writer = (lambda msg: print(msg, flush=True)) if dry else (lambda _m: None)
    return start_stack(model, writer, dry_run=dry)


if __name__ == "__main__":
    sys.exit(_main(sys.argv[1:]))
