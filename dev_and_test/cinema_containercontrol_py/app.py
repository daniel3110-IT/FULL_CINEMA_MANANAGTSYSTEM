"""Cinema ContainerControl — main window, event loop, state management.

Thread rule (same as the Rust app): workers never touch CustomTkinter.
Every result crosses one queue.Queue event channel drained by the 100 ms
update tick (after()) — the UI thread never blocks on docker or I/O.
"""
from __future__ import annotations

import queue
import threading
import time
from collections import deque
from tkinter import messagebox

import customtkinter as ctk

from core import paths, stack_ops, theme
from core.log_pipeline import LOG_FLUSH_LINES, LOG_MAX_LINES, LogPipeline
from core.poller import StatusPoller, StatusSnapshot, load_cached_snapshot
from core.profiles import ProfileStore
from core.registry import Registry
from core.shell import ShellSession
from core.state_model import StateModel
from core.transport import Transport
from app_actions import ActionsMixin
from app_logs import LogsMixin
from app_tools import ToolsMixin
from ui.app_icon import APP_ID, apply_taskbar_identity, apply_window_icon
from ui.container_tree import ContainerTree
from ui.drawer import Drawer
from ui.top_bar import TopBar

UI_TICK_MS = 100


class CinemaApp(LogsMixin, ToolsMixin, ActionsMixin, ctk.CTk):
    """Main window: header + container tree + logs drawer + status bar."""

    def __init__(self, registry: Registry):
        # className keeps X11/Wayland WM_CLASS from defaulting to "Tk" so the
        # Ubuntu dock hover shows "Cinema Container Control", not "tk".
        super().__init__(className=APP_ID)
        ctk.set_appearance_mode("dark")
        self.title(f"{paths.APP_NAME} {paths.APP_VERSION} — dev container administration")
        self.geometry("1480x960")
        self.minsize(1180, 760)
        self.configure(fg_color=theme.WINDOW_BG)
        apply_taskbar_identity(self, APP_ID)
        apply_window_icon(self)
        self.registry = registry
        self.model = StateModel(registry)
        self.profiles = ProfileStore.load()
        self.pipeline = LogPipeline()
        self.shell_pipe = LogPipeline()
        self.events: queue.Queue = queue.Queue()
        self.snapshot = StatusSnapshot()
        self.status = "Ready. Toggle services, then press Start Stack."
        self.last_poll = ""
        self.busy = False
        self.selected: list[str] = []
        self.raw_lines: deque = deque(maxlen=LOG_MAX_LINES)
        self.raw_total = 0
        self.shell_lines: deque = deque(maxlen=4000)
        self.shell_total = 0
        self.filtered: list[str] = []
        self.filter_sig: tuple = ("", "All", -1)
        self.search = ""
        self.level = "All"
        self.tail = "200"
        default_pick = (
            "public-web"
            if "public-web" in registry.services
            else next(iter(registry.services), "")
        )
        self.pick = default_pick
        self.shell_pick = default_pick
        self.streaming = False
        self._stream_procs: list = []
        self.shell: ShellSession | None = None
        self.stats: dict[str, tuple[str, str]] = {}
        self.stats_at = 0.0
        self.stats_busy = False
        self.want_stats = False
        self._closing = False
        self.profile_dialog = None
        self._dialogs: dict[str, ctk.CTkToplevel] = {}
        self._build_layout()
        # Rev. 112: instant UI state from the last cached snapshot (no wait).
        cached = load_cached_snapshot()
        if cached is not None:
            self.snapshot = cached
            self.tree.apply_snapshot(cached)
            self.top_bar.refresh()
        self._poller = StatusPoller(
            registry, self.current_profile, self._on_snapshot_threadsafe
        )
        self._poller.start()
        self.protocol("WM_DELETE_WINDOW", self.on_close)
        self.after(UI_TICK_MS, self._tick)
        # Rev. 112: bounded startup — never stay on "connecting …" > 20 s.
        self.after(20_000, self._startup_watchdog)

    def _startup_watchdog(self) -> None:
        """Flip the badge to a real state if the first docker poll is slow."""
        if getattr(self, "_closing", False):
            return
        if self.snapshot.polled_at == 0.0 and not self.snapshot.error:
            self.snapshot = StatusSnapshot(
                error="initial connect is slow — Docker host not responding yet",
                polled_at=time.time(),
            )
            self.tree.apply_snapshot(self.snapshot)
            self.top_bar.refresh()

    def _build_layout(self) -> None:
        self.top_bar = TopBar(self, self)
        self.top_bar.pack(side="top", fill="x")
        self.status_bar = ctk.CTkFrame(
            self, fg_color=theme.SUBTLE_BG, corner_radius=0, height=24
        )
        self.status_bar.pack(side="bottom", fill="x")
        self.status_label = ctk.CTkLabel(
            self.status_bar, text=self.status, text_color=theme.TEXT_DIM, anchor="w"
        )
        self.status_label.pack(side="left", padx=8)
        self.poll_label = ctk.CTkLabel(
            self.status_bar, text="", text_color=theme.TEXT_DIM
        )
        self.poll_label.pack(side="right", padx=8)
        self.drawer = Drawer(self, self)
        self.drawer.pack(side="bottom", fill="x")
        self.tree = ContainerTree(self, self)
        self.tree.pack(side="top", fill="both", expand=True)

    # ------------------------------------------------------ event tick ---

    def _tick(self) -> None:
        self._poll_events()
        self._drain_logs()
        self.drawer.refresh_logs()
        self.drawer.refresh_shell()
        self._maybe_spawn_stats()
        if not self._closing:
            self.after(UI_TICK_MS, self._tick)

    def _on_snapshot_threadsafe(self, snapshot: StatusSnapshot) -> None:
        self.events.put(("snapshot", snapshot))

    def _poll_events(self) -> None:
        while True:
            try:
                event = self.events.get_nowait()
            except queue.Empty:
                break
            kind = event[0]
            if kind == "snapshot":
                snap = event[1]
                self.snapshot = snap
                if snap.polled_at:
                    self.last_poll = time.strftime(
                        "%H:%M:%S", time.localtime(snap.polled_at)
                    )
                    self.poll_label.configure(text=f"last poll {self.last_poll}")
                self.tree.apply_snapshot(snap)
                self.top_bar.refresh()
            elif kind == "action_done":
                _, label, rc = event
                self._set_busy(False)
                self.pipeline.push(f"[ui] {label} → rc={rc}\n")
                self.set_status(f"{label} finished (rc={rc}).")
                self.request_refresh()
            elif kind == "stream_state":
                self.streaming = bool(event[1])
                if not self.streaming:
                    self.set_status("Log stream ended.")
                self.drawer.update_stream_button()
            elif kind == "status":
                self.set_status(event[1])
            elif kind == "profile_test":
                dialog = self.profile_dialog
                if dialog is not None and dialog.winfo_exists():
                    dialog.set_result(bool(event[1]), event[2])
            elif kind == "seed_done":
                self.set_status(f"seed_massive {event[1]} finished (rc={event[2]}).")
                self.request_refresh()

    def _drain_logs(self) -> None:
        batch = self.pipeline.drain_batch(LOG_FLUSH_LINES)
        if batch:
            self.raw_lines.extend(batch)
            self.raw_total += len(batch)
        shell_batch = self.shell_pipe.drain_batch(120)
        if shell_batch:
            self.shell_lines.extend(shell_batch)
            self.shell_total += len(shell_batch)

    # ------------------------------------------------ status and busy ---

    def set_status(self, text: str) -> None:
        self.status = text
        self.status_label.configure(text=text)

    def _set_busy(self, busy: bool) -> None:
        self.busy = busy
        self.tree.set_busy(busy)
        self.top_bar.refresh()

    # ------------------------------------------- profile and transport ---

    def current_profile(self):
        return self.profiles.active_profile()

    def current_transport(self) -> Transport:
        return Transport(self.current_profile())

    def _model_snapshot(self) -> StateModel:
        return StateModel(
            self.registry,
            state_path=self.model.state_path,
            switch=dict(self.model.switch),
        )

    # ----------------------------------------------------- stack actions ---

    def spawn_action(self, label: str, work) -> None:
        """Submit a labeled stack action with the non-blocking busy flag."""
        if self.busy:
            self.set_status("Another stack operation is still running — please wait.")
            return
        self._set_busy(True)
        self.set_status(f"{label} …")

        def runner() -> None:
            try:
                rc = work()
            except Exception as exc:  # keep the UI alive on unexpected errors
                self.pipeline.push(f"[ui] {label} crashed: {exc}\n")
                rc = 1
            self.events.put(("action_done", label, rc))

        threading.Thread(target=runner, name=f"action-{label}", daemon=True).start()

    def service_action(self, sid: str, action: str) -> None:
        self.select_service(sid)
        registry = self.registry
        transport = self.current_transport()
        pipe = self.pipeline
        self.spawn_action(
            f"{action} {sid}",
            lambda: stack_ops.service_action(registry, transport, sid, action, pipe),
        )

    def group_action(self, gid: str, action: str) -> None:
        registry = self.registry
        model = self._model_snapshot()
        transport = self.current_transport()
        pipe = self.pipeline
        self.spawn_action(
            f"{action} group {gid}",
            lambda: stack_ops.group_action(registry, model, transport, gid, action, pipe),
        )

    def start_stack(self) -> None:
        registry = self.registry
        model = self._model_snapshot()
        transport = self.current_transport()
        pipe = self.pipeline
        self.spawn_action(
            "start stack",
            lambda: stack_ops.start_stack(registry, model, transport, pipe),
        )

    def request_stop_all(self) -> None:
        confirmed = messagebox.askyesno(
            "Stop All",
            "Stop all containers for the dev stacks (compose down + host simulators)?",
        )
        if confirmed:
            self.stop_all()

    def stop_all(self) -> None:
        registry = self.registry
        transport = self.current_transport()
        pipe = self.pipeline
        self.spawn_action(
            "stop all", lambda: stack_ops.stop_all(registry, transport, pipe)
        )

    def restart_selected(self) -> None:
        registry = self.registry
        model = self._model_snapshot()
        transport = self.current_transport()
        pipe = self.pipeline
        self.spawn_action(
            "restart selected",
            lambda: stack_ops.restart_effective(registry, model, transport, pipe),
        )

    def request_refresh(self) -> None:
        self.set_status("Refreshing container status …")
        self._poller.request_refresh()

    # -------------------------------------------------------- lifecycle ---

    def on_close(self) -> None:
        """Graceful shutdown: stop poller, streams and shell, then destroy."""
        self._closing = True
        try:
            self._poller.stop()
        except Exception:
            pass
        try:
            self.stop_stream()
        except Exception:
            pass
        try:
            self.close_shell()
        except Exception:
            pass
        self.destroy()


def run_gui(registry: Registry) -> int:
    """Launch the CustomTkinter GUI (blocks until the window closes)."""
    app = CinemaApp(registry)
    app.mainloop()
    return 0
