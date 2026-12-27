"""Log pipeline: bounded buffer, log command builder, search/level filter.

Producers (stream readers, actions, tools) push plain text into one bounded
pipeline; the UI tick drains a batch per frame — never one insert per line.
"""
from __future__ import annotations

import re
import threading
from collections import deque
from pathlib import Path

from core import paths
from core.registry import Registry
from core.transport import compose_argv, compose_env_file_for, compose_files_for

LOG_QUEUE_LIMIT = 6000
LOG_FLUSH_LINES = 250
LOG_MAX_LINES = 5000
TAIL_CHOICES = ["100", "200", "500", "All"]
LEVEL_CHOICES = ["All", "Error", "Warn", "Info"]

_LEVEL_PATTERNS = {
    "Error": re.compile(r"\b(error|fatal|critical|exception|traceback|fail(ed|ure)?)\b", re.I),
    "Warn": re.compile(r"\b(warn(ing)?|deprecat|retry|timeout)\b", re.I),
    "Info": re.compile(r"\b(info|notice|started|listening|ready)\b", re.I),
}


class LogPipeline:
    """Thread-safe, bounded log sink with drop-oldest semantics."""

    def __init__(self, limit: int = LOG_QUEUE_LIMIT):
        self._lines: deque[str] = deque()
        self._dropped = 0
        self._limit = limit
        self._lock = threading.Lock()

    def push(self, text: str) -> None:
        if not text:
            return
        with self._lock:
            for line in text.splitlines():
                if len(self._lines) >= self._limit:
                    self._lines.popleft()
                    self._dropped += 1
                self._lines.append(line)

    def drain_batch(self, limit: int) -> list[str]:
        """Drain up to ``limit`` lines; prepends a drop notice when lines were lost."""
        out: list[str] = []
        with self._lock:
            dropped = self._dropped
            self._dropped = 0
            if dropped > 0:
                out.append(f"[ui] {dropped} log line(s) dropped (ui too slow)")
            while len(out) < limit and self._lines:
                out.append(self._lines.popleft())
        return out

    def pending(self) -> int:
        with self._lock:
            return len(self._lines)


def filter_lines(lines: list[str], query: str, level: str) -> list[str]:
    """Client-side search + level filter (empty query / "All" = pass-through)."""
    q = query.strip().lower()
    pattern = _LEVEL_PATTERNS.get(level)
    out: list[str] = []
    for line in lines:
        if q and q not in line.lower():
            continue
        if pattern is not None and not pattern.search(line):
            continue
        out.append(line)
    return out


def build_log_commands(
    registry: Registry, sids: list[str], tail: int, follow: bool
) -> list[tuple[list[str], Path]]:
    """[(argv, cwd)] per stack group for the selected log sources."""
    groups: dict[str, list[str]] = {}
    for sid in sids:
        svc = registry.services.get(sid)
        if svc is not None:
            groups.setdefault(svc.stack, []).append(sid)
    flags = ["--no-color"]
    if tail > 0:
        flags += ["--tail", str(tail)]
    if follow:
        flags.append("-f")
    commands: list[tuple[list[str], Path]] = []
    dev_sids = groups.pop("dev", []) + groups.pop("sim", [])
    if dev_sids:
        files, cwd = compose_files_for("dev")
        names = [
            registry.services[s].compose_service_name()
            for s in dev_sids
            if s in registry.services
        ]
        args = ["logs", *flags, *names]
        commands.append((compose_argv(files, paths.dev_env_file(), args), cwd))
    if "quickdev" in groups:
        files, cwd = compose_files_for("quickdev")
        names = [
            registry.services[s].compose_service_name()
            for s in groups["quickdev"]
            if s in registry.services
        ]
        args = ["logs", *flags, *names]
        commands.append((compose_argv(files, compose_env_file_for("quickdev"), args), cwd))
    for sid in groups.get("host-sim", []):
        svc = registry.services.get(sid)
        if svc is None:
            continue
        names = []
        if svc.container_name:
            names.append(svc.container_name)
        names.extend(svc.extra_containers)
        for name in names:
            commands.append((["docker", "logs", *flags, name], paths.repo_root()))
    return commands
