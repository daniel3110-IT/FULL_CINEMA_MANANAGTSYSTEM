"""Container registry v2 — services, 3 main groups, subgroups, discovery match.

Reads ``container_registry.json`` (data only — shared with the Rust app).
Single source of truth for grouping, descriptions and dependencies.
"""
from __future__ import annotations

import json
from dataclasses import dataclass, field
from pathlib import Path

from core import paths

# Compose projects owned by this dev workstation (discovery filter).
PROJECT_LABELS = ("cinehaus-dev", "cinehaus-apps", "cinemagsys-dev", "cinemagsys-apps")
NAME_PREFIXES = ("cinehaus-", "cinemagsys-", "sim-")


@dataclass
class Service:
    """One registry entry (v2 — additive over the legacy v1 schema)."""

    id: str
    label: str = ""
    description: str = ""
    group: str = "simulation"
    subgroup: str = "new"
    stack: str = "dev"
    project: str = "cinemagsys-dev"
    compose_file: str = "docker-compose.yml"
    compose_service: str = ""
    container_name: str = ""
    extra_containers: list[str] = field(default_factory=list)
    profile: str | None = None
    tier: str = "tool"
    default_on: bool = True
    locked: bool = False
    core_preset: bool = False
    depends_on: list[str] = field(default_factory=list)
    endpoint: str = ""
    image: str = ""
    volumes_text: str = ""
    health_text: str = ""
    ram_mb: int = 0

    def compose_service_name(self) -> str:
        """Compose service name — defaults to the registry id."""
        return self.compose_service or self.id

    @classmethod
    def from_dict(cls, raw: dict) -> "Service":
        known = set(cls.__dataclass_fields__)  # type: ignore[attr-defined]
        data = {key: value for key, value in raw.items() if key in known}
        data["id"] = str(raw.get("id", ""))
        for list_field in ("extra_containers", "depends_on"):
            if not isinstance(data.get(list_field), list):
                data[list_field] = []
        return cls(**data)


@dataclass
class GroupDef:
    id: str
    title: str
    subgroups: list[tuple[str, str]] = field(default_factory=list)


class Registry:
    """Static registry plus runtime container matching (headless, testable)."""

    def __init__(self, path: Path, groups: list[GroupDef], services: list[Service]):
        self.path = path
        self.groups = groups
        self.insertion_order = [svc.id for svc in services]
        self.services: dict[str, Service] = {svc.id: svc for svc in services}
        self._group_ids = [g.id for g in groups]
        self._sg_titles = {sg: title for g in groups for sg, title in g.subgroups}

    @classmethod
    def load(cls) -> "Registry":
        return cls.load_from(paths.registry_file())

    @classmethod
    def load_from(cls, path: Path) -> "Registry":
        try:
            text = Path(path).read_text(encoding="utf-8")
        except OSError as exc:
            raise ValueError(f"registry not readable ({path}): {exc}") from exc
        try:
            raw = json.loads(text)
        except json.JSONDecodeError as exc:
            raise ValueError(f"registry invalid: {exc}") from exc
        groups: list[GroupDef] = []
        for g in raw.get("groups", []):
            subs = [
                (str(s[0]), str(s[1]))
                for s in g.get("subgroups", [])
                if isinstance(s, list) and len(s) >= 2
            ]
            groups.append(
                GroupDef(id=str(g.get("id", "")), title=str(g.get("title", "")), subgroups=subs)
            )
        services = [
            Service.from_dict(s)
            for s in raw.get("services", [])
            if isinstance(s, dict) and s.get("id")
        ]
        return cls(Path(path), groups, services)

    # ------------------------------------------------------------ lookups ---

    def all(self) -> list[Service]:
        """All services in JSON insertion order."""
        return [self.services[sid] for sid in self.insertion_order if sid in self.services]

    def ordered(self) -> list[Service]:
        """Group order -> subgroup order -> JSON insertion order."""
        gidx = {gid: i for i, gid in enumerate(self._group_ids)}
        sgidx: dict[str, int] = {}
        for g in self.groups:
            for i, (sg, _title) in enumerate(g.subgroups):
                sgidx[sg] = i
        return sorted(
            self.all(),
            key=lambda s: (gidx.get(s.group, 99), sgidx.get(s.subgroup, 99)),
        )

    def group_title(self, gid: str) -> str:
        for g in self.groups:
            if g.id == gid:
                return g.title
        return gid

    def subgroup_title(self, sgid: str) -> str:
        return self._sg_titles.get(sgid, sgid)

    def services_in_group(self, gid: str) -> list[Service]:
        return [s for s in self.ordered() if s.group == gid]

    def services_in_subgroup(self, gid: str, sgid: str) -> list[Service]:
        return [s for s in self.ordered() if s.group == gid and s.subgroup == sgid]

    def by_stack(self, stack: str) -> list[Service]:
        return [s for s in self.ordered() if s.stack == stack]

    def classify(self, name: str, project: str, compose_service: str) -> Service | None:
        """Map a live container to its registry entry (name first, then project)."""
        for svc in self.all():
            if name and svc.container_name == name:
                return svc
            if name and name in svc.extra_containers:
                return svc
        if project and compose_service:
            for svc in self.all():
                if svc.project == project and svc.compose_service_name() == compose_service:
                    return svc
        return None

    def is_ours(self, name: str, project: str) -> bool:
        """True when a container belongs to this dev workstation's stacks."""
        if project in PROJECT_LABELS:
            return True
        return any(name.startswith(prefix) for prefix in NAME_PREFIXES)

    def make_unassigned(self, name: str, labels: dict[str, str]) -> Service:
        """Pseudo entry for an unregistered container (Unassigned / New bucket)."""
        hint = labels.get("cinehaus.group", "")
        guess = "unassigned"
        if name.startswith("sim-"):
            guess = "simulation"
        if hint in self._group_ids and hint != "unassigned":
            guess = hint
        group = guess if guess in self._group_ids else "unassigned"
        return Service(
            id=f"__new__:{name}",
            label=name,
            description="Unregistered container — run --sync-registry to adopt",
            group=group,
            subgroup="new",
            stack="unassigned",
            project=labels.get("com.docker.compose.project", ""),
            compose_file="docker-compose.yml",
            compose_service="",
            container_name=name,
            extra_containers=[],
            profile=None,
            tier="tool",
            default_on=False,
            locked=False,
            core_preset=False,
            depends_on=[],
            endpoint="",
            image="",
            volumes_text="",
            health_text="",
        )


def normalize_endpoint(endpoint: str) -> str:
    """Add the HTTP scheme to bare loopback endpoints (localhost:8092 -> http://...)."""
    if endpoint.startswith("http://") or endpoint.startswith("https://"):
        return endpoint
    if endpoint.startswith("localhost") or endpoint.startswith("127."):
        return f"http://{endpoint}"
    return endpoint
