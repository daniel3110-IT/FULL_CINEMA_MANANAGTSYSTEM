"""Environment configuration — DEV/TEST isolation via CINEMA_ENV (dev|test).

Aligned with the real running stack (cinemagsys-* containers,
docker-compose.dev.yml, web portal 127.0.0.1:8081).
"""
from __future__ import annotations

import os
from pathlib import Path

PROJECT_ROOT = Path(__file__).resolve().parent.parent

ENVIRONMENTS = {
    "dev": {
        "compose_file": "docker-compose.dev.yml",
        "web_portal_url": "http://localhost:8081",
        "nextcloud_url": "http://localhost:8080",
        "nextcloud_container": "cinemagsys-nextcloud",
        "dolibarr_url": "http://localhost:8092",
        "dolibarr_container": "cinemagsys-dolibarr",
        "openldap_container": "cinemagsys-ldap",
        "erp_db_container": "cinemagsys-erp-db",
        "smtp": "localhost:1025",
        "reset_mode": "preserve",
    },
    "test": {
        "compose_file": "docker-compose.test.yml",
        "web_portal_url": "http://localhost:8082",
        "nextcloud_url": "http://localhost:8080",
        "nextcloud_container": "cinemagsys-nextcloud",
        "dolibarr_url": "http://localhost:8092",
        "dolibarr_container": "cinemagsys-dolibarr",
        "openldap_container": "cinemagsys-ldap",
        "erp_db_container": "cinemagsys-erp-db",
        "smtp": "localhost:2025",
        "reset_mode": "down-v",
    },
}

CINEMA_ENV = os.environ.get("CINEMA_ENV", "dev").strip().lower()
CFG = ENVIRONMENTS.get(CINEMA_ENV, ENVIRONMENTS["dev"])


def setting(key: str, default: str = "") -> str:
    """Resolve a setting: environment variable first, then env profile."""
    return os.environ.get(key, CFG.get(key, default))


def dotenv_value(path: Path, key: str, default: str = "") -> str:
    """Read KEY=VALUE from a dotenv file (never logs the value)."""
    try:
        for line in Path(path).read_text(encoding="utf-8").splitlines():
            if line.startswith(key + "="):
                return line.split("=", 1)[1].strip().strip('"').strip("'") or default
    except OSError:
        pass
    return default


def stack_env(key: str, default: str = "") -> str:
    """Resolve service credentials from os.environ or the docker_containers .env."""
    value = os.environ.get(key)
    if value:
        return value
    for candidate in (
        PROJECT_ROOT / "dev_and_test" / "docker_containers" / ".env",
        PROJECT_ROOT / ".env",
    ):
        value = dotenv_value(candidate, key)
        if value:
            return value
    return default
