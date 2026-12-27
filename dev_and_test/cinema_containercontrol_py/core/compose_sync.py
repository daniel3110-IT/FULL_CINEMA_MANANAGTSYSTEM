"""Registry <-> compose drift audit and ``--sync-registry`` adoption.

Never modifies the compose files. ``adopt()`` appends missing compose services
to container_registry.json so newly added containers become first-class
registry entries (until then they show up under "Unassigned / New").
"""
from __future__ import annotations

import json
import os
import re
from dataclasses import dataclass, field
from pathlib import Path

from core import paths
from core.registry import Registry
from core.transport import Transport, compose_env_file_for

PROJECTS = {"dev": "cinemagsys-dev", "sim": "cinemagsys-dev"}
COMPOSE_FILES = {"dev": "docker-compose.yml", "sim": "docker-compose.sim.yml"}
IGNORED_SERVICES = ("web",)
KEYWORDS = [
    ("sim", "simulation", "sim_data"),
    ("db", "core", "databases"),
    ("sql", "core", "databases"),
    ("redis", "core", "caching_bus"),
    ("ldap", "core", "identity_sso"),
    ("auth", "core", "identity_sso"),
    ("mail", "management", "mail_groupware"),
    ("web", "core", "web_app"),
    ("api", "core", "api_gateway"),
    ("admin", "management", "admin_uis"),
]

_SERVICE_NAME = re.compile(r"^[A-Za-z0-9][A-Za-z0-9_.-]*$")


@dataclass
class StackBundle:
    stack: str
    files: list[str]
    cwd: Path


@dataclass
class DriftReport:
    stack: str
    missing_in_registry: list[str] = field(default_factory=list)
    missing_in_compose: list[str] = field(default_factory=list)

    def clean(self) -> bool:
        return not self.missing_in_registry and not self.missing_in_compose


def bundles() -> list[StackBundle]:
    """Compose bundles present in this checkout."""
    result = [
        StackBundle("dev", ["docker-compose.yml"], paths.compose_dir()),
    ]
    if (paths.compose_dir() / "docker-compose.sim.yml").is_file():
        result.append(
            StackBundle("sim", ["docker-compose.sim.yml"], paths.compose_dir())
        )
    return result


def compose_service_names(
    transport: Transport, files: list[str], cwd: Path, stack: str
) -> tuple[int, list[str], str]:
    argv = ["docker", "compose", "--env-file", str(compose_env_file_for(stack))]
    for name in files:
        argv += ["-f", name]
    argv += ["config", "--services"]
    res = transport.run(argv, 60, cwd)
    if res.rc != 0:
        return res.rc, [], res.out
    names = [
        line.strip()
        for line in res.out.splitlines()
        if line.strip() and _SERVICE_NAME.match(line.strip())
    ]
    return 0, names, res.out


def audit(registry: Registry, transport: Transport) -> list[DriftReport]:
    reports: list[DriftReport] = []
    for bundle in bundles():
        rc, names, out = compose_service_names(
            transport, bundle.files, bundle.cwd, bundle.stack
        )
        if rc != 0:
            reports.append(
                DriftReport(bundle.stack, [f"!compose unavailable rc={rc}: {out[:80]}"])
            )
            continue
        registered = {
            svc.compose_service_name()
            for svc in registry.services.values()
            if svc.stack == bundle.stack
        }
        names_set = set(names)
        missing_in_registry = sorted(
            (names_set - registered) - set(IGNORED_SERVICES)
        )
        missing_in_compose = sorted(registered - names_set)
        reports.append(
            DriftReport(bundle.stack, missing_in_registry, missing_in_compose)
        )
    return reports


def guess_group(service: str) -> tuple[str, str]:
    """Heuristic placement for a newly discovered compose service."""
    low = service.lower()
    for keyword, group, subgroup in KEYWORDS:
        if keyword in low:
            return group, subgroup
    return "unassigned", "new"


def suggest_entry(service: str, stack: str) -> dict:
    group, subgroup = guess_group(service)
    return {
        "id": service,
        "label": service,
        "description": "Auto-added by --sync-registry — refine label/description",
        "group": group,
        "subgroup": subgroup,
        "stack": stack,
        "project": PROJECTS.get(stack, "cinemagsys-dev"),
        "compose_file": COMPOSE_FILES.get(stack, "docker-compose.yml"),
        "container_name": "",
        "profile": None,
        "tier": "tool",
        "default_on": False,
        "depends_on": [],
        "endpoint": "",
    }


def adopt(registry: Registry, reports: list[DriftReport]) -> list[str]:
    """Append missing compose services to container_registry.json. Returns ids."""
    missing = [
        (report.stack, name)
        for report in reports
        for name in report.missing_in_registry
        if not name.startswith("!")
    ]
    if not missing:
        return []
    raw = json.loads(Path(registry.path).read_text(encoding="utf-8"))
    services = raw.setdefault("services", [])
    existing = {s.get("id") for s in services if isinstance(s, dict)}
    added: list[str] = []
    for stack, name in missing:
        if name in existing:
            continue
        services.append(suggest_entry(name, stack))
        added.append(name)
    if added:
        tmp = Path(str(registry.path) + ".tmp")
        tmp.write_text(json.dumps(raw, indent=2) + "\n", encoding="utf-8")
        os.replace(tmp, registry.path)
    return added
