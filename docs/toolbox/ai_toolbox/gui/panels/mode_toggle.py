"""Adaptive UI mode toggle — Simple (default) vs. Parallel (advanced).

Feature 4 (Rev. 116): every multi-reference, multi-model and parallel
multi-media/multi-format capability is strictly optional. In *simple* mode the
Generation workspace stays a clean single-stream interface. Toggling *parallel
mode* reveals the reference slots (up to 10), the model slot matrix (up to 10),
the parallel media-type selectors and the parallel format/preset options.

The preference persists via ``config_store.set_ui_mode`` (``ui_mode`` key in
config.json: ``simple`` | ``parallel``).
"""

from __future__ import annotations

import tkinter as tk
from tkinter import ttk
from typing import Any, Callable

from ...config_store import get_ui_mode, set_ui_mode


class ModeToggle(ttk.Frame):
    """Simple / Parallel mode toggle bound to the persisted ui_mode setting."""

    def __init__(self, parent: Any,
                 on_change: Callable[[str], None] | None = None) -> None:
        super().__init__(parent)
        self.on_change = on_change
        self.mode_var = tk.BooleanVar(value=(get_ui_mode() == "parallel"))
        self.check = ttk.Checkbutton(
            self,
            text="Parallel / Advanced mode (up to 10 references · 10 models "
                 "· parallel media & formats)",
            variable=self.mode_var, command=self._toggle)
        self.check.pack(anchor="w")
        self.info_label = ttk.Label(
            self, text="", style="Muted.TLabel")
        self.info_label.pack(anchor="w", pady=(2, 0))
        self._render_label()

    def _toggle(self) -> None:
        mode = "parallel" if self.mode_var.get() else "simple"
        set_ui_mode(mode)
        self._render_label()
        if callable(self.on_change):
            self.on_change(mode)

    def _render_label(self) -> None:
        if self.mode_var.get():
            self.info_label.configure(
                text="Parallel mode: open the collapsible sections below "
                     "(▸ Reference files · ▸ Model slots · ▸ Parallel options).")
        else:
            self.info_label.configure(
                text="Simple mode: single media type, single model, single "
                     "prompt (toggle for parallel capabilities).")

    def mode(self) -> str:
        """Current UI mode: 'simple' or 'parallel'."""
        return "parallel" if self.mode_var.get() else "simple"

    def set_mode(self, mode: str) -> None:
        """Programmatically switch the mode without firing callbacks."""
        self.mode_var.set(str(mode).strip().lower() == "parallel")
        self._render_label()
