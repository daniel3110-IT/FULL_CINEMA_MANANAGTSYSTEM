"""Slim Active Jobs / Status strip — shows only what is running right now.

Replaces the old log console dump. When idle it stays minimal and
unobtrusive (a single muted "Idle" line). While a generation runs it shows a
spinner, active media type + model, elapsed time and a Cancel button.
Transient error/notice messages flash briefly, then fall back to "Idle".
"""

from __future__ import annotations

import time
import tkinter as tk
from tkinter import ttk
from typing import Any, Callable

from ..theme import COLORS, FONTS, SPACING

SPINNER_FRAMES = ("⠋", "⠙", "⠹", "⠸", "⠼", "⠴", "⠦", "⠧", "⠇", "⠏")
FLASH_MS = 5000


class StatusStrip(ttk.Frame):
    """Bottom status strip of the right preview column."""

    def __init__(self, parent: Any, on_cancel: Callable[[], None]) -> None:
        super().__init__(parent, padding=(SPACING["pad"], SPACING["pad_sm"]))
        self._on_cancel = on_cancel
        self._job: Any = None
        self._frame = 0
        self._flash_after: str | None = None

        self.state_label = ttk.Label(self, text="Idle", style="Status.TLabel")
        self.state_label.grid(row=0, column=0, sticky="w")
        self.spinner = ttk.Label(self, text="", style="Status.TLabel",
                                 width=2)
        self.spinner.grid(row=0, column=1, sticky="w")
        self.job_label = ttk.Label(self, text="", style="Status.TLabel")
        self.job_label.grid(row=0, column=2, sticky="w", padx=(4, 0))
        self.elapsed_label = ttk.Label(self, text="", style="Status.TLabel")
        self.elapsed_label.grid(row=0, column=3, sticky="e", padx=(8, 0))
        self.cancel_btn = ttk.Button(self, text="Cancel", command=self._cancel,
                                     state="disabled", width=8)
        self.cancel_btn.grid(row=0, column=4, sticky="e", padx=(8, 0))
        self.columnconfigure(2, weight=1)

        self._tick()

    # --- public API ---------------------------------------------------------
    def set_job(self, job: Any) -> None:
        """Show an active job (JobHandle-like: media_type, model, elapsed)."""
        self._job = job
        self._clear_flash()
        self.state_label.configure(text="Running", foreground=COLORS["info"])
        media = getattr(job, "media_type", "") or ""
        model = getattr(job, "model", "") or ""
        self.job_label.configure(text=f"{media} · {model}".strip(" ·"))
        self.elapsed_label.configure(text="0.0s")
        self.cancel_btn.configure(state="normal")
        self.spinner.configure(text=SPINNER_FRAMES[0])

    def clear_job(self) -> None:
        """Return to the minimal idle state."""
        self._job = None
        self.state_label.configure(text="Idle", foreground=COLORS["fg_muted"])
        self.spinner.configure(text="")
        self.job_label.configure(text="")
        self.elapsed_label.configure(text="")
        self.cancel_btn.configure(state="disabled")

    def flash(self, text: str, *, error: bool = True) -> None:
        """Show a transient message for a few seconds, then back to idle."""
        self._clear_flash()
        color = COLORS["error"] if error else COLORS["success"]
        self.state_label.configure(text=text[:120], foreground=color)
        self.job_label.configure(text="")
        self.elapsed_label.configure(text="")
        try:
            self._flash_after = self.after(FLASH_MS, self._end_flash)
        except Exception:
            self._flash_after = None

    # --- internals -----------------------------------------------------------
    def _end_flash(self) -> None:
        self._flash_after = None
        if self._job is None:
            self.state_label.configure(text="Idle", foreground=COLORS["fg_muted"])

    def _clear_flash(self) -> None:
        if self._flash_after is not None:
            try:
                self.after_cancel(self._flash_after)
            except Exception:
                pass
            self._flash_after = None

    def _cancel(self) -> None:
        if self._job is not None:
            self._on_cancel()
            self.job_label.configure(text="Cancelling…")

    def _tick(self) -> None:
        if self._job is not None:
            self._frame = (self._frame + 1) % len(SPINNER_FRAMES)
            self.spinner.configure(text=SPINNER_FRAMES[self._frame])
            try:
                elapsed = float(self._job.elapsed)
            except Exception:
                elapsed = 0.0
            self.elapsed_label.configure(text=f"{elapsed:.1f}s")
        try:
            self.after(100, self._tick)
        except tk.TclError:
            pass  # window destroyed


def format_elapsed(seconds: float) -> str:
    """Human-friendly elapsed formatting for status displays."""
    if seconds < 60:
        return f"{seconds:.1f}s"
    return time.strftime("%M:%S", time.gmtime(seconds))
