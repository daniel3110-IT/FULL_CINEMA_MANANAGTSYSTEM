"""Transport layer — local docker CLI, SSH exec, Docker context, TCP+TLS.

Stdlib-grade: subprocess + shell quoting. Never imports a docker SDK and
never touches the Docker socket path.
"""
from __future__ import annotations

import os
import shlex
import subprocess
from dataclasses import dataclass
from pathlib import Path

from core import paths
from core.profiles import ConnectionProfile, expand_home


@dataclass
class RunResult:
    rc: int
    out: str


def strv(items: list[str] | tuple[str, ...]) -> list[str]:
    """Build an owned argv from string literals."""
    return [str(item) for item in items]


def is_local(transport: "Transport") -> bool:
    return transport.profile.kind == "local"


class Transport:
    """Subprocess bridge for one execution target (one connection profile)."""

    def __init__(self, profile: ConnectionProfile):
        self.profile = profile

    def env_map(self) -> dict[str, str]:
        env = dict(os.environ)
        if self.profile.kind != "ssh":
            env.update(self.profile.env_overrides)
        if self.profile.kind == "tcp_tls":
            port = self.profile.port if self.profile.port > 0 else 2376
            env["DOCKER_HOST"] = f"tcp://{self.profile.host.strip()}:{port}"
            env["DOCKER_TLS_VERIFY"] = "1"
        return env

    def argv(self, argv: list[str]) -> list[str]:
        """Rewrite an argv for the active profile kind."""
        if self.profile.kind == "context":
            if argv and argv[0] == "docker":
                return [
                    "docker",
                    "--context",
                    self.profile.docker_context.strip(),
                    *argv[1:],
                ]
            return list(argv)
        if self.profile.kind == "ssh":
            remote_dir = self.profile.compose_dir.strip() or str(paths.compose_dir())
            cmd = [
                "ssh",
                "-o",
                "BatchMode=yes",
                "-o",
                "ConnectTimeout=8",
                "-o",
                "StrictHostKeyChecking=accept-new",
            ]
            if self.profile.port > 0:
                cmd += ["-p", str(self.profile.port)]
            if self.profile.ssh_key.strip():
                cmd += ["-i", expand_home(self.profile.ssh_key.strip())]
            cmd.append(f"{self.profile.ssh_user.strip()}@{self.profile.host.strip()}")
            cmd.append("--")
            joined = " ".join(shlex.quote(arg) for arg in argv)
            cmd.append(f"cd {shlex.quote(remote_dir)} && {joined}")
            return cmd
        return list(argv)

    def effective_cwd(self, cwd: Path | None) -> Path | None:
        if self.profile.kind == "ssh":
            return None  # remote cd happens inside the ssh command
        return Path(cwd) if cwd is not None else paths.compose_dir()

    def run(self, argv: list[str], timeout_s: int, cwd: Path | None = None) -> RunResult:
        """Run one command to completion with a timeout; returns rc + merged output."""
        final_argv = self.argv(argv)
        if not final_argv:
            return RunResult(2, "empty command")
        workdir = self.effective_cwd(cwd)
        kwargs: dict = {
            "capture_output": True,
            "text": True,
            "errors": "replace",
            "env": self.env_map(),
            "stdin": subprocess.DEVNULL,
            "timeout": max(1, int(timeout_s)),
            "shell": False,
        }
        if workdir is not None and workdir.is_dir():
            kwargs["cwd"] = str(workdir)
        try:
            proc = subprocess.run(final_argv, **kwargs)
        except FileNotFoundError:
            return RunResult(127, f"command not found: {final_argv[0]}")
        except subprocess.TimeoutExpired:
            preview = " ".join(argv[:6])
            return RunResult(124, f"timeout after {timeout_s}s: {preview}")
        except OSError as exc:
            return RunResult(1, f"spawn failed: {exc}")
        text = (proc.stdout or "") + (proc.stderr or "")
        rc = proc.returncode if proc.returncode is not None else 1
        return RunResult(rc, text.strip())

    def popen(self, argv: list[str], cwd: Path | None = None) -> subprocess.Popen:
        """Start a streaming child process (merged stdout/stderr, line-buffered)."""
        final_argv = self.argv(argv)
        workdir = self.effective_cwd(cwd)
        kwargs: dict = {
            "stdout": subprocess.PIPE,
            "stderr": subprocess.STDOUT,
            "stdin": subprocess.DEVNULL,
            "text": True,
            "errors": "replace",
            "bufsize": 1,
            "env": self.env_map(),
            "shell": False,
        }
        if workdir is not None and workdir.is_dir():
            kwargs["cwd"] = str(workdir)
        return subprocess.Popen(final_argv, **kwargs)

    def docker_version(self) -> RunResult:
        return self.run(
            strv(["docker", "version", "--format", "{{.Server.Version}}"]),
            12,
            paths.repo_root(),
        )

    def compose_version(self) -> RunResult:
        return self.run(strv(["docker", "compose", "version", "--short"]), 12, paths.repo_root())


def compose_argv(files: list[str], env_file: Path | None, args: list[str]) -> list[str]:
    """``docker compose [--env-file <env>] -f <file> ... <args>`` argv builder."""
    argv = ["docker", "compose"]
    if env_file is not None:
        argv += ["--env-file", str(env_file)]
    for name in files:
        argv += ["-f", name]
    return argv + list(args)


def compose_env_file_for(stack: str) -> Path:
    """Explicit env file per stack — dev/sim/apps share the project-local ``.env``."""
    if stack in ("dev", "sim", "apps"):
        return paths.dev_env_file()
    return paths.repo_root() / ".env"


def compose_files_for(stack: str) -> tuple[list[str], Path]:
    """(compose file names, working dir) for one stack id."""
    if stack == "dev":
        files = [p.name for p in paths.dev_compose_files()]
        return files, paths.compose_dir()
    if stack == "quickdev":
        return [str(paths.quickdev_compose_file())], paths.repo_root()
    return [], paths.compose_dir()
