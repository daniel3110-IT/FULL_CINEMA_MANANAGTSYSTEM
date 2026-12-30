"""Scrollable container for tall tkinter/ttk panels (vertical scrolling).

Wraps a ttk.Frame (``self.body``) in a tk.Canvas + ttk.Scrollbar so the left
ControlPanel stays fully reachable on any window size — especially when the
Advanced Options are expanded (Lower values would otherwise be clipped).

Mouse wheel is supported on X11 (Button-4/5) and Windows/macOS (<MouseWheel>)
whenever the pointer is over the scrollable area. The inner frame always
stretches to the canvas width, so the panel scales with the window.
"""

from __future__ import annotations

import tkinter as tk
from tkinter import ttk
from typing import Any

from ..theme import COLORS

_SCROLL_STEP_PX = 24


class ScrollFrame(ttk.Frame):
    """Vertical scroll container — put panel widgets into ``self.body``."""

    def __init__(self, parent: Any) -> None:
        super().__init__(parent)
        self.canvas = tk.Canvas(
            self, bg=COLORS["bg"], highlightthickness=0, bd=0,
            yscrollincrement=_SCROLL_STEP_PX)
        self.scrollbar = ttk.Scrollbar(self, orient="vertical",
                                       command=self.canvas.yview)
        self.canvas.configure(yscrollcommand=self.scrollbar.set)
        self.canvas.pack(side="left", fill="both", expand=True)
        self.scrollbar.pack(side="right", fill="y")

        self.body = ttk.Frame(self.canvas)
        self._window = self.canvas.create_window(
            (0, 0), window=self.body, anchor="nw")

        self.body.bind("<Configure>", lambda _e: self._sync_region())
        self.canvas.bind("<Configure>", self._on_canvas_configure)
        for seq in ("<MouseWheel>", "<Button-4>", "<Button-5>"):
            self.bind_all(seq, self._on_wheel, add="+")

    def _sync_region(self) -> None:
        """Scroll region = full inner-frame size (grows when panels expand)."""
        self.canvas.configure(scrollregion=self.canvas.bbox("all"))

    def _on_canvas_configure(self, event: Any) -> None:
        """Stretch the inner frame to the canvas width (responsive layout)."""
        self.canvas.itemconfigure(self._window, width=event.width)

    def _on_wheel(self, event: Any) -> None:
        """Scroll when the pointer is inside this scrollable area."""
        try:
            widget = self.winfo_containing(event.x_root, event.y_root)
        except Exception:
            return
        if widget is None:
            return
        if not (widget is self.canvas or str(widget).startswith(str(self.canvas))):
            return
        num = getattr(event, "num", None)
        if num == 4:
            step = -1
        elif num == 5:
            step = 1
        else:
            step = -1 if getattr(event, "delta", 0) > 0 else 1
        try:
            self.canvas.yview_scroll(step, "units")
        except tk.TclError:
            pass
