"""CinemaApp log streaming, bounded buffer and shell actions (mixin).

Mirrors the Rust ``app_logs.rs`` module: blocking docker/log/shell work runs
on background threads; the UI drains the bounded LogPipeline every tick.
"""
from __future__ import annotations

import datetime
import threading

from core import paths
from core.log_pipeline import build_log_commands, filter_lines
from core.shell import ShellSession


class LogsMixin:
    """Log sources, streaming, filter/copy/save and the interactive shell."""

    # ----------------------------------------------------- log sources ---

    def show_logs(self, sid: str) -> None:
        self.select_service(sid)
        self.add_source(sid)
        self.load_logs()

    def add_source(self, sid: str) -> None:
        if sid in self.registry.services and sid not in self.selected:
            self.selected.append(sid)
            self.drawer.refresh_chips()

    def remove_source(self, sid: str) -> None:
        if sid in self.selected:
            self.selected.remove(sid)
            self.drawer.refresh_chips()

    def tail_value(self) -> int:
        if self.tail == "All":
            return 0
        try:
            return int(self.tail)
        except ValueError:
            return 200

    def load_logs(self) -> None:
        if not self.selected:
            self.set_status("No log source selected — add a container first.")
            return
        tail = self.tail_value()
        commands = build_log_commands(self.registry, self.selected, tail, False)
        tail_text = "all" if tail == 0 else str(tail)
        self.pipeline.push(
            f"\n--- {', '.join(self.selected)} (tail {tail_text}) ---\n"
        )
        transport = self.current_transport()
        pipe = self.pipeline

        def worker() -> None:
            for argv, cwd in commands:
                res = transport.run(argv, 45, cwd)
                if res.out:
                    pipe.push(f"{res.out}\n[rc={res.rc}]\n")
                else:
                    pipe.push(f"[rc={res.rc}]\n")

        threading.Thread(target=worker, name="log-load", daemon=True).start()

    # -------------------------------------------------------- streaming ---

    def stop_stream(self) -> None:
        """Abort all running log-stream tasks (children are terminated)."""
        for proc in self._stream_procs:
            try:
                proc.terminate()
            except OSError:
                pass
        self._stream_procs = []
        self.streaming = False
        if hasattr(self, "drawer"):
            self.drawer.update_stream_button()

    def toggle_stream(self) -> None:
        if self.streaming:
            self.stop_stream()
            self.set_status("Log stream stopped.")
            return
        if not self.selected:
            self.set_status("No log source selected — add a container first.")
            return
        commands = build_log_commands(
            self.registry, self.selected, self.tail_value(), True
        )
        transport = self.current_transport()
        pipe = self.pipeline
        events = self.events
        procs: list = []
        for argv, cwd in commands:
            try:
                proc = transport.popen(argv, cwd)
            except OSError as exc:
                pipe.push(f"[stream] spawn failed: {exc}\n")
                continue
            procs.append(proc)

            def reader(p=proc) -> None:
                try:
                    for line in p.stdout or []:
                        pipe.push(line if line.endswith("\n") else line + "\n")
                except (OSError, ValueError):
                    pass
                finally:
                    try:
                        p.wait(timeout=2)
                    except Exception:
                        pass
                    pipe.push("\n[stream ended]\n")
                    events.put(("stream_state", False))

            threading.Thread(target=reader, name="log-stream", daemon=True).start()
        self._stream_procs = procs
        if procs:
            self.streaming = True
            self.set_status(f"Streaming logs: {', '.join(self.selected)}")
        self.drawer.update_stream_button()

    # ------------------------------------------- filter, copy and save ---

    def visible_lines(self) -> list[str]:
        """Lines currently shown in the Logs tab (filtered when a filter is active)."""
        if self.search.strip() or self.level != "All":
            return self.filtered
        return list(self.raw_lines)

    def ensure_filter_cache(self) -> None:
        """Recompute the filtered cache when search/level/raw lines changed."""
        filter_active = bool(self.search.strip()) or self.level != "All"
        if not filter_active:
            return
        sig = (self.search, self.level, self.raw_total)
        if sig != self.filter_sig or not self.filtered:
            self.filtered = filter_lines(list(self.raw_lines), self.search, self.level)
            self.filter_sig = sig

    def _visible_log_text(self) -> str:
        return "\n".join(self.visible_lines())

    def copy_log(self) -> None:
        content = self._visible_log_text()
        if not content:
            self.set_status("Log is empty — nothing to copy.")
            return
        lines = content.count("\n") + 1
        self.clipboard_clear()
        self.clipboard_append(content)
        self.set_status(f"Log copied ({lines} lines).")

    def save_log(self) -> None:
        content = self._visible_log_text()
        if not content:
            self.set_status("Log is empty — nothing to save.")
            return
        label = "-".join(self.selected) if self.selected else "stack"
        stamp = datetime.datetime.now().strftime("%Y%m%d_%H%M%S")
        directory = paths.logs_dir()
        try:
            directory.mkdir(parents=True, exist_ok=True)
            target = directory / f"{label}_{stamp}.log"
            target.write_text(content + "\n", encoding="utf-8")
            self.set_status(f"Log saved: {target}")
        except OSError as exc:
            self.set_status(f"Save failed: {exc}")

    def clear_log(self) -> None:
        self.raw_lines.clear()
        self.raw_total = 0
        self.filtered = []
        self.filter_sig = ("", "All", -1)

    # ----------------------------------------------------------- shell ---

    def toggle_shell(self) -> None:
        if self.shell is not None and self.shell.active():
            self.close_shell()
            return
        if self.current_profile().kind != "local":
            self.set_status("Shell is only available for the local profile.")
            return
        svc = self.registry.services.get(self.shell_pick)
        if svc is None:
            return
        container = svc.container_name or svc.id
        self.shell_lines.clear()
        self.shell_total = 0
        pipe = self.shell_pipe
        try:
            self.shell = ShellSession(container, lambda text: pipe.push(text))
            self.set_status(f"Shell attached: {container} (bash/sh)")
        except RuntimeError as exc:
            self.set_status(f"Shell failed: {exc}")
        self.drawer.update_shell_button()

    def close_shell(self) -> None:
        if self.shell is not None:
            self.shell.close()
            self.shell = None
        self.set_status("Shell closed.")
        if hasattr(self, "drawer"):
            self.drawer.update_shell_button()

    def send_shell(self, text: str) -> None:
        if self.shell is not None:
            self.shell.send(f"{text}\n")
