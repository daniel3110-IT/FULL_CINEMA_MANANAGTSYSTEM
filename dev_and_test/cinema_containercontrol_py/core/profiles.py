"""Connection profiles — local, Docker context, SSH exec, TCP+TLS.

Persisted to ~/.config/cinema-containercontrol/profiles.json (atomic, 0600).
Only key *paths* are stored — never key material or passwords.
"""
from __future__ import annotations

import json
import os
import sys
from dataclasses import dataclass, field
from pathlib import Path

from core import paths

KINDS = [
    ("local", "Local Dev (docker CLI on this host)"),
    ("context", "Docker Context (docker --context <name>)"),
    ("ssh", "Remote VM via SSH exec"),
    ("tcp_tls", "Remote VM via TCP + TLS (DOCKER_HOST)"),
]
DEFAULT_PROFILE_NAME = "Local Dev"


def expand_home(raw: str) -> str:
    """Expand a leading ``~`` to $HOME (used for ssh key paths)."""
    if raw.startswith("~/"):
        home = os.environ.get("HOME", ".").rstrip("/")
        return f"{home}/{raw[2:]}"
    return raw


@dataclass
class ConnectionProfile:
    name: str = DEFAULT_PROFILE_NAME
    kind: str = "local"
    host: str = ""
    port: int = 0
    ssh_user: str = ""
    ssh_key: str = ""
    docker_context: str = ""
    compose_dir: str = ""
    env_overrides: dict[str, str] = field(default_factory=dict)

    def validate(self) -> list[str]:
        problems: list[str] = []
        if not self.name.strip():
            problems.append("profile name is required")
        if not any(k == self.kind for k, _ in KINDS):
            problems.append(f"unknown kind: {self.kind}")
        if self.kind == "ssh":
            if not self.host.strip():
                problems.append("SSH host is required")
            if not self.ssh_user.strip():
                problems.append("SSH user is required")
            if self.ssh_key.strip():
                if not Path(expand_home(self.ssh_key.strip())).is_file():
                    problems.append(f"SSH key file not found: {self.ssh_key}")
        if self.kind == "context" and not self.docker_context.strip():
            problems.append("Docker context name is required")
        if self.kind == "tcp_tls" and not self.host.strip():
            problems.append("TCP host is required")
        if self.port != 0 and not (0 < self.port < 65536):
            problems.append("port must be 1-65535")
        return problems

    @classmethod
    def from_dict(cls, raw: dict) -> "ConnectionProfile":
        known = set(cls.__dataclass_fields__)  # type: ignore[attr-defined]
        data = {key: value for key, value in raw.items() if key in known}
        env = data.get("env_overrides")
        if not isinstance(env, dict):
            data["env_overrides"] = {}
        else:
            data["env_overrides"] = {str(k): str(v) for k, v in env.items()}
        try:
            data["port"] = int(data.get("port") or 0)
        except (TypeError, ValueError):
            data["port"] = 0
        profile = cls(**data)
        profile.name = str(profile.name or DEFAULT_PROFILE_NAME)
        return profile

    def to_dict(self) -> dict:
        return {
            "name": self.name,
            "kind": self.kind,
            "host": self.host,
            "port": self.port,
            "ssh_user": self.ssh_user,
            "ssh_key": self.ssh_key,
            "docker_context": self.docker_context,
            "compose_dir": self.compose_dir,
            "env_overrides": dict(self.env_overrides),
        }


class ProfileStore:
    """In-memory profile list + atomic persistence to profiles.json."""

    def __init__(self, path: Path, profiles: list[ConnectionProfile], active: str):
        self.path = path
        self.profiles = profiles
        self.active = active

    @classmethod
    def load(cls) -> "ProfileStore":
        path = paths.profiles_file()
        try:
            raw = json.loads(path.read_text(encoding="utf-8"))
        except (OSError, json.JSONDecodeError):
            raw = {}
        profiles: list[ConnectionProfile] = []
        for entry in raw.get("profiles", []) if isinstance(raw, dict) else []:
            if isinstance(entry, dict):
                profiles.append(ConnectionProfile.from_dict(entry))
        if not profiles:
            profiles = [ConnectionProfile()]
        names = [p.name for p in profiles]
        active_raw = raw.get("active", "") if isinstance(raw, dict) else ""
        active = active_raw if active_raw in names else names[0]
        return cls(path, profiles, active)

    def save(self) -> bool:
        try:
            self.path.parent.mkdir(parents=True, exist_ok=True)
        except OSError:
            return False
        payload = {
            "version": 1,
            "active": self.active,
            "profiles": [p.to_dict() for p in self.profiles],
        }
        tmp = self.path.with_suffix(".tmp")
        try:
            tmp.write_text(json.dumps(payload, indent=2) + "\n", encoding="utf-8")
            if sys.platform != "win32":
                os.chmod(tmp, 0o600)
            os.replace(tmp, self.path)
        except OSError:
            return False
        return True

    def names(self) -> list[str]:
        return [p.name for p in self.profiles]

    def get(self, name: str) -> ConnectionProfile | None:
        return next((p for p in self.profiles if p.name == name), None)

    def active_profile(self) -> ConnectionProfile:
        return self.get(self.active) or self.profiles[0] or ConnectionProfile()

    def set_active(self, name: str) -> None:
        if any(p.name == name for p in self.profiles):
            self.active = name
            self.save()

    def upsert(self, profile: ConnectionProfile) -> None:
        for i, existing in enumerate(self.profiles):
            if existing.name == profile.name:
                self.profiles[i] = profile
                break
        else:
            self.profiles.append(profile)
        self.save()

    def delete(self, name: str) -> bool:
        if len(self.profiles) <= 1:
            return False  # always keep one profile
        before = len(self.profiles)
        self.profiles = [p for p in self.profiles if p.name != name]
        if len(self.profiles) == before:
            return False
        if self.active == name:
            self.active = self.profiles[0].name
        self.save()
        return True
