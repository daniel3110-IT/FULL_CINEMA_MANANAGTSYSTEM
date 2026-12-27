"""Rev. 101: OpenLDAP login bootstrap after ContainerControl starts services.

ContainerControl's start flow runs ``docker compose up -d`` directly, so the
in-app login settings (Nextcloud user_ldap, Dolibarr conf.php/constants/users,
Invoice Ninja OIDC pointer + the browser hosts entry for authentik-server) are
not touched by a plain start. This module closes that gap and runs the
idempotent host script ``bin/ldap-login-provision.sh`` after a start that
included one of the connected services.

Stdlib only — never raises, only logs (same contract as authentik_bootstrap).
"""
from __future__ import annotations

from pathlib import Path

from core import paths
from core.log_pipeline import LogPipeline
from core.transport import Transport

# Services whose start needs the LDAP-login settings (registry ids).
# Rev. 106m: "stalwart-mail" added — its start must run stalwart-provision.sh
# (wizard-less Stalwart setup + welcome-mail seeding) via ldap-login-provision.sh.
CONNECTED_SIDS = {"nextcloud", "dolibarr", "invoice-ninja", "ldap", "authentik-server",
                  "stalwart-mail"}


def script_path() -> Path:
    """Host script that applies the OpenLDAP login settings (idempotent)."""
    return paths.compose_dir() / "bin" / "ldap-login-provision.sh"


def bootstrap_after_start(
    transport: Transport,
    log: LogPipeline,
    started_sids: list[str],
    timeout_s: int = 600,
) -> None:
    """Run LDAP-login provisioning when a connected service was started.

    Rev. 106m: timeout raised to 600 s — the script now also runs
    stalwart-provision.sh (Stalwart recovery-mode bootstrap + plan apply)."""
    if not (CONNECTED_SIDS & set(started_sids)):
        return
    script = script_path()
    if not script.is_file():
        log.push("[ldap-login] bin/ldap-login-provision.sh missing — skipped\n")
        return
    log.push("[ldap-login] applying OpenLDAP login settings (Nextcloud/Dolibarr/Invoice Ninja) ...\n")
    try:
        res = transport.run(["bash", str(script)], timeout_s, paths.compose_dir())
        out = res.out or ""
        if out:
            log.push(out if out.endswith("\n") else out + "\n")
        if res.rc != 0:
            log.push(f"[ldap-login] WARN: provisioning exited rc {res.rc} (details above)\n")
    except Exception as exc:  # a bootstrap step must never break the start flow
        log.push(f"[ldap-login] WARN: bootstrap failed: {exc}\n")
