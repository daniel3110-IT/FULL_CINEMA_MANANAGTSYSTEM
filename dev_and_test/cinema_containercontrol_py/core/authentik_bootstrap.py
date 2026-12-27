"""Rev. 100: Authentik OIDC blueprint bootstrap after ContainerControl starts SSO.

ContainerControl's start flow runs ``docker compose up -d`` directly (no shell
helper), so the CINEHAUS blueprints are only applied by the Authentik worker's
watcher. When the watcher did not pick them up (fresh DB / crashed task), the
discovery document returns 404 ("OIDC discovery failed (404)" in admin_sso).

This module closes that gap: right after a start that included Authentik
services it waits for the API, checks the discovery documents and applies the
blueprints explicitly through ``ak apply_blueprint`` when they are missing.
Stdlib only — never raises, only logs.
"""
from __future__ import annotations

import time
import urllib.error
import urllib.request
from pathlib import Path

from core import paths
from core.log_pipeline import LogPipeline
from core.transport import Transport, compose_argv, compose_files_for

AUTHENTIK_SIDS = {"authentik-server", "authentik-worker", "authentik-db", "authentik-redis"}
OIDC_SLUGS = ("cinehaus", "cinehaus-nextcloud", "cinehaus-dolibarr", "cinehaus-invoiceninja")
BASE_URL = "http://127.0.0.1:9000"


def _http_code(url: str, timeout_s: float = 3.0) -> int:
    """HTTP status code of a GET probe; 0 when unreachable. Never raises."""
    try:
        with urllib.request.urlopen(url, timeout=timeout_s) as response:
            return int(response.status)
    except urllib.error.HTTPError as exc:
        return int(exc.code)
    except Exception:
        return 0


def discovery_ok(slug: str) -> bool:
    """True when the OIDC discovery document for the application answers 200."""
    return _http_code(f"{BASE_URL}/application/o/{slug}/.well-known/openid-configuration") == 200


def wait_for_authentik(timeout_s: float = 90.0) -> bool:
    """Poll the Authentik liveness endpoint until it answers 200."""
    deadline = time.time() + timeout_s
    while time.time() < deadline:
        if _http_code(f"{BASE_URL}/-/health/live/") == 200:
            return True
        time.sleep(3)
    return False


def blueprint_names() -> list[str]:
    """Blueprint files mounted at /blueprints (sorted, names only)."""
    blueprint_dir = paths.compose_dir() / "authentik" / "blueprints"
    if not blueprint_dir.is_dir():
        return []
    return sorted(path.name for path in blueprint_dir.glob("*.yaml"))


def apply_blueprints(transport: Transport, log: LogPipeline) -> int:
    """Apply every mounted blueprint explicitly (idempotent, Authentik side)."""
    names = blueprint_names()
    if not names:
        log.push("[authentik] no blueprints found — skipping\n")
        return 0
    files, cwd = compose_files_for("dev")
    rc_total = 0
    for name in names:
        args = [
            "--profile", "sso", "exec", "-T", "authentik-server",
            "ak", "apply_blueprint", f"/blueprints/custom/{name}",
        ]
        result = transport.run(compose_argv(files, paths.dev_env_file(), args), 120, cwd)
        if result.rc == 0:
            log.push(f"[authentik] blueprint applied: {name}\n")
        else:
            rc_total = result.rc
            log.push(f"[authentik] blueprint {name}: FAILED (rc {result.rc})\n{result.out}\n")
    return rc_total


def bootstrap_after_start(
    transport: Transport,
    log: LogPipeline,
    started_sids: list[str],
    timeout_s: float = 90.0,
) -> None:
    """Apply the blueprints after an Authentik start, then verify OIDC discovery.

    Rev. 101: blueprints are re-applied on EVERY start — the worker watcher does
    not deterministically pick up changed files (e.g. new redirect URIs for the
    split-stack callbacks / Invoice Ninja /auth/oidc). ak apply_blueprint is
    idempotent, so the extra call is cheap and closes the drift gap.
    """
    if not (AUTHENTIK_SIDS & set(started_sids)):
        return
    if not wait_for_authentik(timeout_s):
        log.push("[authentik] API not reachable after start — blueprint check skipped\n")
        return
    apply_blueprints(transport, log)
    missing = [slug for slug in OIDC_SLUGS if not discovery_ok(slug)]
    if missing:
        log.push(f"[authentik] OIDC discovery still missing: {', '.join(missing)}\n")
        log.push(
            "[authentik] Un-bootstrapped Authentik DB (default flows 404)? "
            "Reset only the authentik_db_data volume and start again.\n"
        )
    else:
        log.push("[authentik] OIDC discovery OK for all applications after blueprint apply\n")
