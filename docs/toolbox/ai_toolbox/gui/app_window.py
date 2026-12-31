"""CINEHAUS AI Studio — CustomTkinter main window (Rev. 118).

Responsive layout: fixed top toolbar, 2-column split (controls weight 3,
preview/queue weight 2), CTkTabview instead of endless scroll lists, dockable
live preview (docked / CTkToplevel popup / hidden) and a fixed Generate footer.
"""

from __future__ import annotations

from typing import Any

import customtkinter as ctk

from ..budget_guard import BudgetGuard
from ..creative_prompts import plan_summary, preview_text
from .preview_panel import DockablePreviewPanel
from .studio_actions import StudioActionsMixin
from .studio_jobs import StudioJobRunner, job_row_line
from .studio_request import collect_request, estimate_text, prompt_tokens
from .tabs_controls import ControlsTabs

BRAND_RED = "#C83E3B"
BRAND_RED_HOVER = "#A82E2B"
PREVIEW_LABELS = {"docked": "Angedockt", "popup": "Popup", "hidden": "Ausgeblendet"}
MEDIA_MODES = ["Image", "Image-Edit", "Video", "Video-Edit"]


class StudioApp(StudioActionsMixin, ctk.CTk):
    """Root window for the modern CustomTkinter studio."""

    def __init__(self) -> None:
        ctk.set_appearance_mode("dark")
        ctk.set_default_color_theme("dark-blue")
        super().__init__()
        self.title("CINEHAUS AI Studio — Media Generation Toolbox")
        self.geometry("1280x860")
        self.minsize(1120, 740)
        self.grid_columnconfigure(0, weight=3)
        self.grid_columnconfigure(1, weight=2)
        self.grid_rowconfigure(1, weight=1)
        self.ui_state: dict[str, Any] = {}
        self.guard = BudgetGuard()
        self.ref_history: list[list[str]] = []
        self._latest_files: list[str] = []
        self._preview_mode = "docked"
        self.runner = StudioJobRunner(self.guard, self._schedule_ui,
                                      self.set_status, self._on_job_done)
        self._build_toolbar()
        self._build_left()
        self.after(10, self._build_right)  # lazy right column (fast start)
        self._update_estimate()
        self.after(250, self._initial_validate)

    def _schedule_ui(self, fn: Any, *args: Any) -> None:
        """Thread-safe callback marshalling into the Tk main loop."""
        self.after(0, fn, *args)

    # ----------------------------------------------------------- toolbar
    def _build_toolbar(self) -> None:
        bar = ctk.CTkFrame(self, corner_radius=0)
        bar.grid(row=0, column=0, columnspan=2, sticky="ew")
        bar.grid_columnconfigure(1, weight=1)
        ctk.CTkLabel(bar, text="CINEHAUS — FULL_CINEMA_MANANAGTSYSTEM",
                     font=ctk.CTkFont(size=14, weight="bold")
                     ).grid(row=0, column=0, padx=(12, 12), pady=8)
        quick = ctk.CTkFrame(bar, fg_color="transparent")
        quick.grid(row=0, column=1, sticky="w")
        ctk.CTkButton(quick, text="Config...", width=84, height=28,
                      fg_color="transparent", border_width=1,
                      command=self.open_config).grid(row=0, column=0, padx=(0, 6))
        ctk.CTkButton(quick, text="Modelle syncen", width=124, height=28,
                      fg_color="transparent", border_width=1,
                      command=self.sync_models).grid(row=0, column=1, padx=(0, 6))
        self.preview_mode_seg = ctk.CTkSegmentedButton(
            bar, values=list(PREVIEW_LABELS.values()),
            command=self._on_preview_mode)
        self.preview_mode_seg.set(PREVIEW_LABELS["docked"])
        self.preview_mode_seg.grid(row=0, column=2, padx=12, pady=8)

    # ------------------------------------------------------ left column
    def _build_left(self) -> None:
        left = ctk.CTkFrame(self, corner_radius=0)
        left.grid(row=1, column=0, sticky="nsew", padx=(8, 4), pady=8)
        left.grid_columnconfigure(0, weight=1)
        left.grid_rowconfigure(2, weight=1)
        prompt_frame = ctk.CTkFrame(left, fg_color="transparent")
        prompt_frame.grid(row=0, column=0, sticky="ew")
        prompt_frame.grid_columnconfigure(0, weight=1)
        self.prompt_box = ctk.CTkTextbox(prompt_frame, height=72)
        self.prompt_box.grid(row=0, column=0, sticky="ew")
        self.prompt_box.bind("<KeyRelease>", lambda _e: self._update_estimate())
        self.token_label = ctk.CTkLabel(prompt_frame, text="prompt ~ 0 tokens",
                                        anchor="e", text_color=("gray40", "gray60"))
        self.token_label.grid(row=1, column=0, sticky="e")
        mode_row = ctk.CTkFrame(left, fg_color="transparent")
        mode_row.grid(row=1, column=0, sticky="ew", pady=(4, 0))
        mode_row.grid_columnconfigure(1, weight=1)
        ctk.CTkLabel(mode_row, text="Modus").grid(row=0, column=0, padx=(0, 8))
        self.mode_switch = ctk.CTkSegmentedButton(
            mode_row, values=MEDIA_MODES, command=self._on_mode_switch)
        self.mode_switch.set("Image")
        self.mode_switch.grid(row=0, column=1, sticky="w")
        self.tabs = ctk.CTkTabview(left, command=self._on_tab_changed)
        self.tabs.grid(row=2, column=0, sticky="nsew", pady=6)
        self.controls = ControlsTabs(self.tabs, self.ui_state, {
            "open_config": self.open_config,
            "choose_project": self.choose_project,
            "choose_schema": self.choose_schema,
            "validate_project": self.validate_project,
            "on_state_change": self._update_estimate,
            "sync_mode_switch": self._sync_mode_switch,
            "edit_image": self.edit_image_file,
            "edit_video": self.edit_video_file,
            "use_latest_as_ref": self.use_latest_as_ref,
            "undo_ref": self.undo_ref,
        })
        self.plan_box = ctk.CTkTextbox(left, height=58)
        self.plan_box.grid(row=3, column=0, sticky="ew", pady=(0, 4))
        self.plan_box.insert("1.0", "Geplant: —")
        self.plan_box.configure(state="disabled")
        footer = ctk.CTkFrame(left, fg_color="transparent")
        footer.grid(row=4, column=0, sticky="ew")
        footer.grid_columnconfigure(0, weight=1)
        self.generate_btn = ctk.CTkButton(
            footer, text="Generate", height=40, fg_color=BRAND_RED,
            hover_color=BRAND_RED_HOVER,
            font=ctk.CTkFont(size=15, weight="bold"),
            command=self.start_generation)
        self.generate_btn.grid(row=0, column=0, sticky="ew")
        self.preview_btn = ctk.CTkButton(
            footer, text="Vorschau", width=96, height=40, fg_color="transparent",
            border_width=1, command=self.show_preview)
        self.preview_btn.grid(row=0, column=1, padx=(6, 0))
        self.estimate_label = ctk.CTkLabel(footer, text="Estimate: —", anchor="w")
        self.estimate_label.grid(row=1, column=0, columnspan=2, sticky="w",
                                 pady=(4, 0))

    # ----------------------------------------------------- right column
    def _build_right(self) -> None:
        right = ctk.CTkFrame(self, corner_radius=0)
        right.grid(row=1, column=1, sticky="nsew", padx=(4, 8), pady=8)
        right.grid_columnconfigure(0, weight=1)
        right.grid_rowconfigure(0, weight=3)
        right.grid_rowconfigure(1, weight=2)
        self._right = right
        self.preview_container = ctk.CTkFrame(right, fg_color="transparent")
        self.preview_container.grid(row=0, column=0, sticky="nsew")
        self.preview_container.grid_columnconfigure(0, weight=1)
        self.preview_container.grid_rowconfigure(0, weight=1)
        self.preview = DockablePreviewPanel(self.preview_container,
                                            on_mode_change=self._apply_preview_mode)
        self.preview.grid(row=0, column=0, sticky="nsew")
        self.preview.callbacks["use_ref"] = self.use_preview_as_ref
        self.preview.callbacks["imported"] = \
            lambda dst: self.set_status(f"In Media Pool importiert: {dst}")
        queue = ctk.CTkFrame(right)
        queue.grid(row=1, column=0, sticky="nsew", pady=(8, 0))
        queue.grid_columnconfigure(0, weight=1)
        queue.grid_rowconfigure(1, weight=1)
        ctk.CTkLabel(queue, text="Queue Status",
                     font=ctk.CTkFont(size=14, weight="bold"), anchor="w"
                     ).grid(row=0, column=0, sticky="ew", padx=10, pady=(8, 4))
        self.queue_box = ctk.CTkTextbox(queue, height=110)
        self.queue_box.grid(row=1, column=0, sticky="nsew", padx=10, pady=4)
        self.queue_box.insert("end", "Zeit | Media | Model | Auflösung | Format | "
                                     "Status | Files\n")
        self.queue_box.configure(state="disabled")
        bar_row = ctk.CTkFrame(queue, fg_color="transparent")
        bar_row.grid(row=2, column=0, sticky="ew", padx=10, pady=(2, 8))
        bar_row.grid_columnconfigure(0, weight=1)
        self.progress = ctk.CTkProgressBar(bar_row)
        self.progress.set(0)
        self.progress.grid(row=0, column=0, sticky="ew")
        self.cancel_btn = ctk.CTkButton(bar_row, text="Cancel", width=76,
                                        fg_color="transparent", border_width=1,
                                        command=self.cancel_job)
        self.cancel_btn.grid(row=0, column=1, padx=(8, 0))
        self.status_label = ctk.CTkLabel(queue, text="Idle", anchor="w",
                                         text_color=("gray40", "gray60"))
        self.status_label.grid(row=3, column=0, sticky="ew", padx=10, pady=(0, 8))

    def _on_tab_changed(self, name: str) -> None:
        """Build deferred tabs lazily when the user opens them."""
        if hasattr(self, "controls"):
            self.controls.ensure_tab(name)

    # ------------------------------------------------------- mode switch
    def _on_mode_switch(self, label: str) -> None:
        """Top segmented switch: Image / Image-Edit / Video / Video-Edit."""
        self.controls.set_media_type(label)

    def _sync_mode_switch(self) -> None:
        if not hasattr(self, "mode_switch"):
            return
        var = self.ui_state.get("v_media_type")
        label = var.get() if var is not None else "Image"
        if label in MEDIA_MODES:
            try:
                self.mode_switch.set(label)
            except Exception:
                pass

    # ------------------------------------------------------ preview modes
    def _apply_preview_mode(self, mode: str) -> None:
        self._preview_mode = mode
        if hasattr(self, "preview_mode_seg"):
            self.preview_mode_seg.set(PREVIEW_LABELS.get(mode, "Angedockt"))
        if not hasattr(self, "preview_container"):
            return
        if mode == "docked":
            self.preview_container.grid(row=0, column=0, sticky="nsew")
            self._right.grid_rowconfigure(0, weight=3)
        else:
            self.preview_container.grid_remove()
            self._right.grid_rowconfigure(0, weight=0)

    def _on_preview_mode(self, selection: str) -> None:
        if not hasattr(self, "preview"):
            return
        mode = {v: k for k, v in PREVIEW_LABELS.items()}.get(selection, "docked")
        if mode == "popup":
            if self.preview._popup is None or not self.preview._popup.winfo_exists():
                self.preview._open_popup()
            return
        if self.preview._popup is not None:
            self.preview.dock_back(notify=False)
        self._apply_preview_mode(mode)

    # ------------------------------------------------- request & estimate
    def _current_request(self, with_markup: bool = False) -> dict[str, Any]:
        refs = list(self.ui_state.get("refs") or [])
        markup_path = None
        if with_markup and refs:
            self.controls.ensure_tab("Medien-Inputs")
            markup = getattr(self.controls, "markup", None)
            if markup is not None and markup.has_strokes():
                markup_path = markup.export_overlay()
        req = collect_request(
            self.ui_state, self.prompt_box.get("1.0", "end").strip(),
            markup_path=str(markup_path) if markup_path else None,
            has_refs=bool(refs))
        if not req.get("model"):
            req["model"] = self.controls.current_model()
        return req

    def _update_estimate(self) -> None:
        if not hasattr(self, "estimate_label"):
            return
        req = self._current_request()
        est = self.guard.estimate(req["media_type"],
                                  resolution=req.get("resolution"),
                                  variants=req.get("variants", 1),
                                  duration=req.get("duration"))
        self._last_estimate = est
        self.estimate_label.configure(text=estimate_text(req, est))
        self.token_label.configure(
            text=f"prompt ~ {prompt_tokens(req['prompt'])} tokens")
        if hasattr(self, "plan_box"):
            self.plan_box.configure(state="normal")
            self.plan_box.delete("1.0", "end")
            self.plan_box.insert("1.0", plan_summary(req))
            self.plan_box.configure(state="disabled")

    # ------------------------------------------------------- generation
    def show_preview(self) -> None:
        """Preview dialog: effective prompt + parameters (GUI twin of --dry-run)."""
        text = preview_text(self._current_request())
        win = ctk.CTkToplevel(self)
        win.title("Vorschau — effektiver Prompt (kein API-Aufruf)")
        win.geometry("640x480")
        win.grid_columnconfigure(0, weight=1)
        win.grid_rowconfigure(0, weight=1)
        box = ctk.CTkTextbox(win, wrap="word")
        box.grid(row=0, column=0, sticky="nsew", padx=10, pady=10)
        box.insert("1.0", text)
        box.configure(state="disabled")

    def start_generation(self) -> None:
        if self.runner.is_running():
            self.set_status("Ein Job läuft bereits — bitte warten oder Cancel drücken.")
            return
        req = self._current_request(with_markup=True)
        if not req["prompt"]:
            self.set_status("Bitte einen Prompt eingeben.")
            return
        if not req["model"]:
            self._switch_tab("Modelle")
            self.set_status("Kein Modell angegeben — bitte im Tab 'Modelle' "
                            "Slot #1 aktivieren und Modell-ID eintragen.")
            return
        if req.get("preset_errors"):
            self._switch_tab("Medien-Inputs")
            self.set_status("Preset-Fehler: " + "; ".join(req["preset_errors"]))
            return
        if req.get("image_action") and not req.get("references"):
            self._switch_tab("Medien-Inputs")
            self.set_status("Bild-Aktion benötigt eine Referenzdatei — bitte "
                            "links 'Bild bearbeiten …' wählen oder Datei "
                            "hinzufügen.")
            return
        self.generate_btn.configure(state="disabled", text="Running…")
        self._append_row(job_row_line(req, "running"))
        self.set_status("Running …")
        self.progress.start()
        self.runner.start(req)

    def _on_job_done(self, req: dict[str, Any], result: dict[str, Any]) -> None:
        self.progress.stop()
        self.progress.set(0)
        self.generate_btn.configure(state="normal", text="Generate")
        if result.get("ok"):
            files = result.get("files") or []
            self._latest_files = files
            preview = getattr(self, "preview", None)
            if preview is not None:
                preview.set_files(files)
            self._append_row(job_row_line(req, f"done ({len(files)} Datei(en))"))
            cost = float(result.get("cost") or 0.0)
            self.set_status(f"Fertig — {len(files)} Datei(en), Kosten ${cost:.4f}")
        else:
            self._append_row(job_row_line(req, "error"))
            self.set_status("Fehler: " + str(result.get("error", "unbekannt")))

    def cancel_job(self) -> None:
        if self.runner.cancel():
            self.set_status("Cancel angefordert …")

    def _append_row(self, text: str) -> None:
        self.queue_box.configure(state="normal")
        self.queue_box.insert("end", text + "\n")
        self.queue_box.see("end")
        self.queue_box.configure(state="disabled")

    def set_status(self, text: str) -> None:
        if hasattr(self, "status_label"):
            self.status_label.configure(text=text)


def launch_studio() -> int:
    """Open the CustomTkinter studio window and block until it is closed."""
    app = StudioApp()
    app.mainloop()
    return 0
