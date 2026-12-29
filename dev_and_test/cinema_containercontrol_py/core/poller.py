"""Status poller: one ``docker ps -a`` per cycle, single-flight, diff-friendly.

Mirrors the Rust poller: parse ``{{json .}}`` lines, classify containers via
the registry, merge into a diff-friendly status snapshot.
"""
from __future__ import annotations

import json
import threading
import time
from dataclasses import dataclass, field

from core import paths
from core.registry import Registry, Service
from core.transport import Transport, strv

# Retired legacy containers that must never appear in the tree.
RETIRED_CONTAINERS = (
    "cinehaus-web",
    "cinehaus-quick-web",
    "cinehaus-quick-db",
    "cinehaus-quick-pma",
)


@dataclass
class StatusSnapshot:
    states: dict[str, str] = field(default_factory=dict)
    health: dict[str, str] = field(default_factory=dict)
    endpoints: dict[str, str] = field(default_factory=dict)
    images: dict[str, str] = field(default_factory=dict)
    unassigned: list[Service] = field(default_factory=list)
    running: int = 0
    error: str = ""
    polled_at: float = 0.0


@dataclass
class ContainerInfo:
    project: str
    compose_service: str
    state: str
    health: str
    image: str
    ports: str
    labels: dict[str, str]


def parse_labels(raw: str) -> dict[str, str]:
    labels: dict[str, str] = {}
    for part in raw.split(","):
        if "=" in part:
            key, value = part.split("=", 1)
            labels[key.strip()] = value.strip()
    return labels


def health_from_status(status: str) -> str:
    low = status.lower()
    if "(healthy)" in low:
        return "healthy"
    if "(unhealthy)" in low:
        return "unhealthy"
    if "(health: starting)" in low:
        return "starting"
    return ""


def published_port(ports: str) -> int | None:
    """First published host port from the ``docker ps`` Ports text."""
    for chunk in ports.split(","):
        chunk = chunk.strip()
        if "->" not in chunk:
            continue
        left, _right = chunk.split("->", 1)
        tail = left.rsplit(":", 1)[-1].strip()
        if tail.isdigit():
            port = int(tail)
            if 0 < port < 65536:
                return port
    return None


def explain_error(rc: int, out: str) -> str:
    if rc == 127:
        return "docker CLI not found in PATH — install Docker Engine."
    if "permission denied" in out.lower():
        return (
            "docker: permission denied — your user is not in the 'docker' group "
            "(sudo usermod -aG docker $USER, then log out and in again)."
        )
    return f"'docker ps' failed (rc={rc}) — see the log pane."


def _now_epoch() -> float:
    return time.time()


# Rev. 112: fast startup — snapshot cache (config dir) + tight docker timeout.
DOCKER_PS_TIMEOUT_S = 8
SNAPSHOT_CACHE_FILE = "last_snapshot.json"


def _cache_path():
    return paths.config_dir() / SNAPSHOT_CACHE_FILE


def save_cached_snapshot(snapshot: StatusSnapshot) -> None:
    """Persist the last successful snapshot so the GUI shows state instantly."""
    if snapshot.error or not snapshot.polled_at:
        return
    try:
        import json

        target = _cache_path()
        target.parent.mkdir(parents=True, exist_ok=True)
        payload = {
            "states": snapshot.states,
            "health": snapshot.health,
            "endpoints": snapshot.endpoints,
            "images": snapshot.images,
            "running": snapshot.running,
            "polled_at": snapshot.polled_at,
        }
        target.write_text(json.dumps(payload), encoding="utf-8")
    except OSError:
        pass


def load_cached_snapshot() -> StatusSnapshot | None:
    """Return the last persisted snapshot (if any) — never raises."""
    try:
        import json

        raw = json.loads(_cache_path().read_text(encoding="utf-8"))
        if not isinstance(raw, dict):
            return None
        return StatusSnapshot(
            states=dict(raw.get("states", {})),
            health=dict(raw.get("health", {})),
            endpoints=dict(raw.get("endpoints", {})),
            images=dict(raw.get("images", {})),
            running=int(raw.get("running", 0)),
            error="",
            polled_at=float(raw.get("polled_at", 0.0)),
        )
    except (OSError, ValueError, TypeError):
        return None


def collect_snapshot(registry: Registry, transport: Transport) -> StatusSnapshot:
    """One status collection cycle (``docker ps -a --format '{{json .}}'``)."""
    res = transport.run(
        strv(["docker", "ps", "-a", "--format", "{{json .}}"]),
        DOCKER_PS_TIMEOUT_S,
        paths.repo_root(),
    )
    if res.rc != 0:
        return StatusSnapshot(error=explain_error(res.rc, res.out), polled_at=_now_epoch())
    infos: dict[str, ContainerInfo] = {}
    for line in res.out.splitlines():
        line = line.strip()
        if not line.startswith("{"):
            continue
        try:
            raw = json.loads(line)
        except json.JSONDecodeError:
            continue
        name = (
            (raw.get("Names") or "").split(",")[0].strip().lstrip("/")
        )
        if not name or name in RETIRED_CONTAINERS:
            continue
        labels = parse_labels(raw.get("Labels") or "")
        project = labels.get("com.docker.compose.project", "")
        if not registry.is_ours(name, project):
            continue
        infos[name] = ContainerInfo(
            project=project,
            compose_service=labels.get("com.docker.compose.service", ""),
            state=(raw.get("State") or "unknown").lower(),
            health=health_from_status(raw.get("Status") or ""),
            image=raw.get("Image") or "",
            ports=raw.get("Ports") or "",
            labels=labels,
        )
    return build_snapshot(registry, infos)


def build_snapshot(registry: Registry, infos: dict[str, ContainerInfo]) -> StatusSnapshot:
    """Merge live container infos into the diff-friendly status snapshot."""
    states: dict[str, str] = {}
    health: dict[str, str] = {}
    endpoints: dict[str, str] = {}
    images: dict[str, str] = {}
    unassigned: list[Service] = []
    for name in sorted(infos):
        info = infos[name]
        svc = registry.classify(name, info.project, info.compose_service)
        if svc is None:
            pseudo = registry.make_unassigned(name, info.labels)
            states[pseudo.id] = info.state or "unknown"
            if info.image:
                images[pseudo.id] = info.image
            unassigned.append(pseudo)
            continue
        sid = svc.id
        previous = states.get(sid)
        if previous == "running" or info.state == "running":
            states[sid] = "running"
        elif previous is None:
            states[sid] = info.state or "unknown"
        if info.health and (info.health == "unhealthy" or sid not in health):
            health[sid] = info.health
        if info.image:
            images[sid] = info.image
        port = published_port(info.ports)
        if port and sid not in endpoints:
            httpish = svc.endpoint.startswith(("http", "localhost", "127."))
            endpoints[sid] = (
                f"http://localhost:{port}" if httpish else f"localhost:{port}"
            )
    running = sum(
        1 for sid in registry.services if states.get(sid) == "running"
    )
    return StatusSnapshot(
        states=states,
        health=health,
        endpoints=endpoints,
        images=images,
        unassigned=unassigned,
        running=running,
        error="",
        polled_at=_now_epoch(),
    )


def _save_cache_after_success(snapshot: StatusSnapshot) -> None:
    """Persist a successful snapshot for the next start (best effort)."""
    save_cached_snapshot(snapshot)


class StatusPoller(threading.Thread):
    """Single-flight poller: 3 s cadence, 10 s back-off while errors persist."""

    def __init__(self, registry: Registry, profile_getter, on_snapshot):
        super().__init__(name="status-poller", daemon=True)
        self._registry = registry
        self._profile_getter = profile_getter  # callable -> ConnectionProfile
        self._on_snapshot = on_snapshot  # callable(snapshot) — must be thread-safe
        self._stop = threading.Event()
        self._refresh = threading.Event()

    def request_refresh(self) -> None:
        self._refresh.set()

    def stop(self) -> None:
        self._stop.set()
        self._refresh.set()

    def run(self) -> None:
        errors = 0
        # Rev. 112: show the last known state instantly (no "connecting …" wait).
        cached = load_cached_snapshot()
        if cached is not None and not self._stop.is_set():
            self._on_snapshot(cached)
        while not self._stop.is_set():
            transport = Transport(self._profile_getter())
            snapshot = collect_snapshot(self._registry, transport)
            errors = 0 if not snapshot.error else errors + 1
            if not snapshot.error:
                _save_cache_after_success(snapshot)
            self._on_snapshot(snapshot)
            # Rev. 112: poll interval 5 s (was 3 s) — lower subprocess churn and
            # GUI load; failures retry faster so errors are visible quickly.
            self._refresh.wait(timeout=3 if errors > 0 else 5)
            self._refresh.clear()
