"""Interactive container shell via pty (Linux/macOS dev workstations).

One ``docker exec -it <container> sh|bash`` shell with a pty bridge.
Output chunks are delivered from the reader thread through a callback that
the caller forwards into the thread-safe shell log pipeline.
"""
from __future__ import annotations

import os
import select
import subprocess
import threading
from typing import Callable

try:
    import pty

    _HAS_PTY = True
except ImportError:  # Windows — no pty module
    _HAS_PTY = False


def container_argv(container: str) -> list[str]:
    """exec argv that prefers bash and falls back to sh inside the container."""
    inner = "command -v bash >/dev/null 2>&1 && exec bash || exec sh"
    return ["docker", "exec", "-it", container, "sh", "-c", inner]


class ShellSession:
    """One interactive shell with a pty bridge (POSIX only)."""

    def __init__(self, container: str, on_output: Callable[[str], None]):
        if not _HAS_PTY:
            raise RuntimeError("shell needs a POSIX pty (Linux/macOS only)")
        self._on_output = on_output
        self._alive = True
        master_fd, slave_fd = pty.openpty()
        env = dict(os.environ)
        env["TERM"] = "xterm-256color"
        try:
            self._proc = subprocess.Popen(
                container_argv(container),
                stdin=slave_fd,
                stdout=slave_fd,
                stderr=slave_fd,
                close_fds=True,
                env=env,
                start_new_session=True,
            )
        except OSError as exc:
            os.close(master_fd)
            os.close(slave_fd)
            raise RuntimeError(f"failed to start shell: {exc}") from exc
        os.close(slave_fd)
        self._master = master_fd
        self._reader = threading.Thread(
            target=self._read_loop, name="shell-reader", daemon=True
        )
        self._reader.start()

    def _read_loop(self) -> None:
        while self._alive:
            try:
                ready, _w, _x = select.select([self._master], [], [], 0.25)
            except (OSError, ValueError):
                break
            if not ready:
                continue
            try:
                chunk = os.read(self._master, 4096)
            except OSError:
                break
            if not chunk:
                break
            self._on_output(chunk.decode("utf-8", "replace"))
        self._alive = False

    def active(self) -> bool:
        return self._alive and self._proc.poll() is None

    def send(self, text: str) -> None:
        if not self._alive:
            return
        try:
            os.write(self._master, text.encode("utf-8"))
        except OSError:
            pass

    def close(self) -> None:
        self._alive = False
        try:
            self._proc.terminate()
        except OSError:
            pass
        try:
            self._proc.wait(timeout=2)
        except Exception:
            pass
        try:
            os.close(self._master)
        except OSError:
            pass
