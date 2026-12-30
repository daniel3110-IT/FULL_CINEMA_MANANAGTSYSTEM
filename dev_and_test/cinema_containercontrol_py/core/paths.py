"""Canonical path resolution — mirrors the Rust ``paths.rs`` module.

Every module resolves repository paths through this module only.
Environment overrides (tests / CI / custom checkouts):
  CINEHAUS_COMPOSE_DIR     dev compose project directory
  CINEHAUS_CC_CONFIG_DIR   profile + settings directory
  CINEHAUS_CC_REGISTRY     registry JSON override
"""
from __future__ import annotations

import os
import sys
from pathlib import Path

APP_NAME = "Cinema ContainerControl"
APP_VERSION = "86.0.0-py"


def package_dir() -> Path:
    """dev_and_test/cinema_containercontrol_py — this package's directory."""
    return Path(__file__).resolve().parent.parent


def dev_and_test() -> Path:
    """dev_and_test — the parent of the package directory."""
    return package_dir().parent


def repo_root() -> Path:
    """Repository root — the parent of dev_and_test."""
    return dev_and_test().parent


def _env_path(name: str) -> Path | None:
    value = os.environ.get(name, "").strip()
    return Path(value) if value else None


def resolve_compose_dir() -> Path:
    """CINEHAUS_COMPOSE_DIR override, else the first existing candidate."""
    override = _env_path("CINEHAUS_COMPOSE_DIR")
    if override is not None:
        return override
    primary = dev_and_test() / "docker_containers"
    if primary.is_dir():
        return primary
    legacy = repo_root() / "docker" / "dev"
    if legacy.is_dir():
        return legacy
    return primary


def compose_dir() -> Path:
    """Shorthand for the dev compose project directory."""
    return resolve_compose_dir()


def registry_file() -> Path:
    """Registry JSON: env override, else the bundled copy in this package."""
    override = _env_path("CINEHAUS_CC_REGISTRY")
    if override is not None:
        return override
    return package_dir() / "container_registry.json"


def icons_dir() -> Path:
    """Bundled CINEHAUS mascot icon set (generated from new_reference)."""
    return package_dir() / "assets" / "icons"


def _home_dir() -> Path:
    home = os.environ.get("HOME")
    return Path(home) if home else Path(os.path.expanduser("~"))


def config_dir() -> Path:
    """OS-standard per-user config dir (~/.config/cinema-containercontrol)."""
    override = _env_path("CINEHAUS_CC_CONFIG_DIR")
    if override is not None:
        return override
    if sys.platform == "win32":
        base = os.environ.get("APPDATA") or str(_home_dir())
        return Path(base) / "cinema-containercontrol"
    if sys.platform == "darwin":
        return _home_dir() / "Library" / "Application Support" / "cinema-containercontrol"
    xdg = os.environ.get("XDG_CONFIG_HOME") or str(_home_dir() / ".config")
    return Path(xdg) / "cinema-containercontrol"


def profiles_file() -> Path:
    return config_dir() / "profiles.json"


def switches_file() -> Path:
    return config_dir() / "switches.json"


def logs_dir() -> Path:
    return dev_and_test() / "logs"


def pos_state_file() -> Path:
    """Canonical POS simulator state (dev_and_test/simulations/...)."""
    return dev_and_test() / "simulations" / "pos_terminal_state.json"


def simctl_script() -> Path:
    return dev_and_test() / "simulations" / "simctl.sh"


def integrations_file() -> Path:
    """Dynamic on purpose: honours a runtime CINEHAUS_COMPOSE_DIR override."""
    return resolve_compose_dir() / "integrations.json"


def dev_env_file() -> Path:
    return resolve_compose_dir() / ".env"


def dev_compose_files() -> list[Path]:
    """Main dev stack files in merge order (labels overrides follow their base)."""
    directory = compose_dir()
    files = [directory / "docker-compose.yml"]
    for optional in (
        "docker-compose.labels.yml",
        "docker-compose.sim-bundles.yml",
        "docker-compose.sim.labels.yml",
    ):
        candidate = directory / optional
        if candidate.is_file():
            files.append(candidate)
    return files


def quickdev_compose_file() -> Path:
    return repo_root() / "docker-compose.dev.yml"


def ldap_render_script() -> Path:
    return compose_dir() / "bin" / "ldap-render.sh"
