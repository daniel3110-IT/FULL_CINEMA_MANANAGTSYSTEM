"""Main window assembly — 2-column studio layout with a native menu bar.

Left: ControlPanel (Media Type, Model, Preset, Prompt, Advanced Options,
Generate CTA). Right: PreviewPanel + slim StatusStrip.
Menu: File -> Config… / Reload JSON / Exit · Tools -> Status… / Optimise
image / Publish to Cinema / Batch generate (see ``panels/tools_menu.py``) ·
Help -> About. Everything else (project config, schema, requirements) lives
in Config.
"""

from __future__ import annotations

import queue
import tkinter as tk
from tkinter import filedialog, messagebox, ttk
from typing import Any

from .generation_request import normalize_request, run_generation_request
from .icon_manager import apply_taskbar_identity, apply_window_icon
from .panels.config_dialog import ConfigDialog
from .panels.control_panel import ControlPanel
from .panels.preview_panel import PreviewPanel
from .panels.queue_status_panel import QueueStatusPanel
from .panels.requirements_dialog import RequirementsDialog
from .panels.status_strip import StatusStrip
from .panels.tools_menu import build_tools_menu
from .theme import SPACING, WINDOW_MIN, WINDOW_SIZE, WINDOW_TITLE, apply_theme
from .worker import JobHandle, ToolWorker
from .. import __version__
from ..config_manager import (ConfigManager, activate_schema, combined_document,
                              configured_schema_path)
from ..config_store import config_path, get_active_project_config, set_active_project_config
from ..preset_loader import detect_json_kind, empty_project, load_project_presets
from ..requirements_loader import empty_project as empty_requirements, load_requirements

APP_ID = "ai-toolbox"


class MainWindow(tk.Tk):
    """Root window: menu bar + horizontal split (controls | preview)."""

    def __init__(self) -> None:
        super().__init__(className=APP_ID)
        self.title(WINDOW_TITLE)
        self.geometry(WINDOW_SIZE)
        self.minsize(*WINDOW_MIN)
        apply_theme(self)
        apply_taskbar_identity(self, APP_ID)
        apply_window_icon(self, APP_ID)

        self.event_queue: "queue.Queue[tuple[Any, ...]]" = queue.Queue()
        self.worker = ToolWorker(self.event_queue)
        self.config_manager = ConfigManager()
        self._active_media_type = "image"

        self._build_menu()
        self._build_body()
        self._load_initial_project()
        self.after(100, self._poll_events)
        self.protocol("WM_DELETE_WINDOW", self._on_close)

    # --- assembly ---------------------------------------------------------
    def _build_menu(self) -> None:
        menubar = tk.Menu(self)
        file_menu = tk.Menu(menubar, tearoff=0)
        file_menu.add_command(label="Config…", accelerator="Ctrl+,",
                              command=self.open_config)
        file_menu.add_command(label="Reload JSON", command=self.reload_project_files)
        file_menu.add_separator()
        file_menu.add_command(label="Exit", command=self._on_close)
        menubar.add_cascade(label="File", menu=file_menu)
        build_tools_menu(menubar, self)   # Status / Optimise / Publish / Batch
        help_menu = tk.Menu(menubar, tearoff=0)
        help_menu.add_command(label="About", command=self._show_about)
        menubar.add_cascade(label="Help", menu=help_menu)
        self.config(menu=menubar)
        self.bind("<Control-comma>", lambda _e: self.open_config())

    def _build_body(self) -> None:
        self.paned = ttk.PanedWindow(self, orient="horizontal")
        self.paned.pack(fill="both", expand=True)

        left, right = ttk.Frame(self.paned), ttk.Frame(self.paned)

        self.control_panel = ControlPanel(left, self)
        self.control_panel.pack(fill="both", expand=True)

        self.preview_panel = PreviewPanel(right)
        self.preview_panel.pack(fill="both", expand=True)
        self.queue_status = QueueStatusPanel(right)
        self.queue_status.pack(fill="x")
        ttk.Separator(right, orient="horizontal").pack(fill="x")
        self.status_strip = StatusStrip(right, on_cancel=self.cancel_job)
        self.status_strip.pack(fill="x")

        self.paned.add(left, weight=2)
        self.paned.add(right, weight=3)

    # --- project config (requirements + presets + manifest in ONE file) ------
    def _load_initial_project(self) -> None:
        path = get_active_project_config()
        if path: self._apply_combined(path, notify=False)
        else: self._clear_project_state()

    def _clear_project_state(self, reason: str = "") -> None:
        """Invalid/missing config → no presets or asset types may stay selectable."""
        self.control_panel.set_project_requirements(empty_requirements(), "")
        self.control_panel.set_project_presets(empty_project(), "")
        self.control_panel.set_project_state(False, reason)
        self._refresh_window_title()
        self.config_manager.reset()

    def _config_invalid(self, notify: bool) -> None:  # clear UI + report why rejected
        self._clear_project_state(self.config_manager.last_error)
        if notify:
            self.notify(f"Config invalid: {self.config_manager.last_error[:80]}", error=True)

    def _apply_presets(self, path: str, *, notify: bool = True) -> None:
        """Legacy presets-only JSON — validated, session only (not persisted)."""
        doc, problems = load_project_presets(path)
        merged = combined_document(self.control_panel.requirements_document(),
                                   doc.get("presets", {}))
        if not self.config_manager.load_document(merged, source=path):
            self._config_invalid(notify)
            return
        self.control_panel.set_project_presets(doc, path)
        self.control_panel.set_project_state(True)
        self._refresh_window_title()
        if problems and notify:
            self.notify(f"Presets loaded with {len(problems)} warning(s): {problems[0][:70]}",
                        error=True)
        elif notify:
            self.notify("Project presets loaded (session only).", error=False)

    def load_presets_dialog(self) -> None:
        """Config -> Output / Change… picker — project config, presets, requirements, schema."""
        path = filedialog.askopenfilename(
            title="Load project config / presets / requirements / schema",
            initialdir=str(config_path().parent),
            filetypes=[("JSON", "*.json")])
        if not path:
            return
        handler = {"combined": self._apply_combined, "requirements": self._apply_requirements,
                   "presets": self._apply_presets, "schema": self._apply_schema}.get(
                       detect_json_kind(path))
        if handler is None:
            self.notify("Unsupported JSON — not a project config/presets/requirements/schema.",
                        error=True)
        else:
            handler(path)

    def _apply_schema(self, path: str, *, notify: bool = True) -> None:  # schema JSON
        self.config_manager = activate_schema(path)
        if get_active_project_config():
            self._apply_combined(get_active_project_config(), notify=False)
        if notify:
            ok = self.config_manager.is_valid
            self.notify(f"Schema loaded — {'project config valid.' if ok else self.config_manager.last_error[:70]}",
                        error=not ok)

    def _apply_combined(self, path: str, *, notify: bool = True) -> None:
        """Combined config — validated against configproject.schema.json FIRST."""
        if not self.config_manager.load(path):
            self._config_invalid(notify)
            return
        req_doc, req_problems = load_requirements(path)
        pre_doc, pre_problems = load_project_presets(path)
        self.control_panel.set_project_requirements(req_doc, path)
        self.control_panel.set_project_presets(pre_doc, path)
        self.control_panel.set_project_state(True)
        set_active_project_config(path)
        self._refresh_window_title()
        problems = req_problems + pre_problems
        if problems and notify:
            self.notify(f"Config loaded with {len(problems)} warning(s): {problems[0][:70]}",
                        error=True)
        elif notify:
            self.notify("Combined project config loaded.", error=False)

    def _apply_requirements(self, path: str, *, notify: bool = True) -> None:
        """Legacy requirements-only JSON — validated, session only (not persisted)."""
        doc, problems = load_requirements(path)
        merged = combined_document(doc,
                                   self.control_panel.presets_document().get("presets", {}))
        if not self.config_manager.load_document(merged, source=path):
            self._config_invalid(notify)
            return
        self.control_panel.set_project_requirements(doc, path)
        self.control_panel.set_project_state(True)
        self._refresh_window_title()
        if problems and notify:
            self.notify(f"Requirements loaded with {len(problems)} warning(s): {problems[0][:70]}",
                        error=True)
        elif notify:
            self.notify("Project requirements loaded (session only).", error=False)

    def reload_project_files(self) -> None:
        """File -> Reload JSON — re-read project config AND schema from disk."""
        if self.config_manager.schema_path != configured_schema_path(): self.config_manager = ConfigManager()
        path = get_active_project_config()
        if not path:
            self._clear_project_state()
            self.notify("No project config file configured yet.", error=True)
            return
        self._apply_combined(path, notify=False)  # ConfigManager re-reads the schema file
        if self.config_manager.is_valid:
            self.notify("JSON reloaded (project config + schema).", error=False)
        else:
            self.notify(f"Config invalid: {self.config_manager.last_error[:76]}", error=True)

    def _refresh_window_title(self) -> None:
        """Window title shows the project title from the loaded JSON (if any)."""
        name = self.control_panel.project_name()
        self.title(f"{WINDOW_TITLE} — {name}" if name else WINDOW_TITLE)

    # --- config ----------------------------------------------------------------
    def open_config(self) -> None:
        """File -> Config… (modal dialog; also hosts requirements editor)."""
        ConfigDialog(self, on_close=self._on_config_closed,
                     on_requirements=self.open_requirements)

    def _on_config_closed(self) -> None:  # → reload / unload project config
        self.control_panel.refresh_after_config()
        if self.config_manager.schema_path != configured_schema_path(): self.config_manager = ConfigManager()
        path = get_active_project_config()
        if path and (path != self.config_manager.source_path
                     or not self.config_manager.is_valid):
            self._apply_combined(path, notify=False)
        elif not path and self.config_manager.source_path:
            self._clear_project_state()

    def open_requirements(self) -> None:
        """File -> Project Requirements… (GUI editor for the requirements JSON)."""
        RequirementsDialog(self, on_close=self._on_requirements_closed)

    def _on_requirements_closed(self) -> None:
        path = get_active_project_config()
        if path: self._apply_combined(path, notify=False)

    # --- generation lifecycle -------------------------------------------------
    def notify(self, text: str, *, error: bool = True) -> None:
        """Transient status-strip message (never logs secrets)."""
        self.status_strip.flash(text, error=error)

    def start_generation(self, request: dict[str, Any]) -> None:
        """Submit a generation job (worker thread, non-blocking)."""
        if self.worker.is_running:
            self.notify("A generation is already running — cancel it first.",
                        error=True)
            return
        request = normalize_request(request)
        media_type = request["media_type"]
        self._active_media_type = media_type
        job = JobHandle(label=f"{media_type}:{request['model']}",
                        media_type=media_type, model=request["model"])

        def _work(handle: JobHandle) -> dict[str, Any]:
            if handle.cancelled:
                return {"ok": False, "files": [], "error": "Cancelled"}
            return run_generation_request(request, self.config_manager)

        if not self.worker.submit(job, _work, on_done=self._generation_done):
            self.notify("Worker busy.", error=True)

    def cancel_job(self) -> None:
        """Request cancellation of the active generation."""
        self.worker.cancel()

    def _generation_done(self, result: dict[str, Any] | None,
                         error: str | None = None) -> None:
        if result is None and error:
            tail = error.strip().splitlines()[-1] if error.strip() else "unknown"
            self.notify(f"Generation failed: {tail[:80]}", error=True)
            return
        if not isinstance(result, dict):
            self.notify("Generation returned no result.", error=True)
            return
        if result.get("results") is not None:
            # Parallel batch summary (Rev. 116) — show per-task table.
            self.queue_status.show_results(result)
        if result.get("ok"):
            files = result.get("files", [])
            self.preview_panel.show_result(files, self._active_media_type)
            prefix = "Agent done" if result.get("steps") else "Done"
            self.notify(f"{prefix} — {len(files)} file(s) generated.", error=False)
            return
        if result.get("results") is not None and result.get("succeeded"):
            files = result.get("files", [])
            self.preview_panel.show_result(files, self._active_media_type)
            self.notify(
                f"Parallel batch partly done — {result.get('succeeded')}/"
                f"{result.get('total')} tasks ok.", error=False)
            return
        err = result.get("error", "")
        if isinstance(err, dict):
            err = err.get("action_required") or err.get("error") or "no_api_key"
        if not err and result.get("errors"):
            first = result["errors"][0]
            err = first.get("error", "") if isinstance(first, dict) else first
        if not err:
            err = "unknown error"
        self.notify(f"Error: {str(err)[:90]}", error=True)

    # --- worker event dispatch --------------------------------------------
    def _poll_events(self) -> None:
        try:
            while True:
                self._dispatch(self.event_queue.get_nowait())
        except queue.Empty:
            pass
        self.after(100, self._poll_events)

    def _dispatch(self, event: tuple[Any, ...]) -> None:
        kind = event[0]
        if kind == "started":
            self.status_strip.set_job(event[1])
            self.control_panel.generate_btn.configure(state="disabled")
            return
        if kind == "success":
            _, _job, result, on_done = event
            self.status_strip.clear_job()
            self.control_panel.refresh_ui_state()
            if callable(on_done):
                on_done(result)
            return
        if kind == "error":
            _, _job, error_text, on_done = event
            self.status_strip.clear_job()
            self.control_panel.refresh_ui_state()
            if callable(on_done):
                on_done(None, error_text)
            return
        if kind == "cancelled":
            self.status_strip.clear_job()
            self.control_panel.refresh_ui_state()
            self.notify("Generation cancelled.", error=False)

    # --- lifecycle --------------------------------------------------------
    def _show_about(self) -> None:
        msg = (f"CINEHAUS AI Media Toolbox v{__version__}\nDev/Test only. API keys "
               "live in the OS keyring (File -> Config).\n"
               "CLI: python3 -m docs.toolbox.ai_toolbox --help")
        messagebox.showinfo("About — AI Toolbox", msg)

    def _on_close(self) -> None:
        if self.worker.is_running and not messagebox.askokcancel(
                "Quit", "A generation is still running. Quit anyway?"):
            return
        self.destroy()
