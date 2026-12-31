"""Queue / batch status table — live per-task results for parallel runs.

Feature 3/4 (Rev. 116): shows the per-task outcome of a parallel batch
(media type · model · preset · format → ✓/✗ + file count). Lives in the
right-hand column under the preview so the operator sees the queue state
while the worker executes the multi-media / multi-model / multi-format jobs.
"""

from __future__ import annotations

import tkinter as tk
from tkinter import ttk
from typing import Any

from ..theme import SPACING

_COLUMNS = ("media", "model", "preset", "format", "status", "files")


class QueueStatusPanel(ttk.Frame):
    """Treeview summarizing the latest parallel batch results."""

    def __init__(self, parent: Any) -> None:
        super().__init__(parent, padding=(SPACING["pad_sm"], SPACING["pad_sm"]))
        ttk.Label(self, text="Queue status", style="Muted.TLabel").pack(
            anchor="w")
        self.tree = ttk.Treeview(
            self, columns=_COLUMNS, show="headings", height=4)
        for col, width in zip(_COLUMNS,
                              (70, 170, 130, 60, 80, 60)):
            self.tree.heading(col, text=col.title())
            self.tree.column(col, width=width, anchor="w")
        self.tree.pack(fill="x", pady=(2, 0))
        self.summary_var = tk.StringVar(value="Idle — no parallel batch run yet.")
        ttk.Label(self, textvariable=self.summary_var,
                  style="Muted.TLabel").pack(anchor="w", pady=(2, 0))

    def show_results(self, summary: dict[str, Any]) -> None:
        """Populate the table from a ``parallel_engine`` summary envelope."""
        for item in self.tree.get_children():
            self.tree.delete(item)
        results = summary.get("results") or []
        for res in results:
            task = res.get("task") or {}
            self.tree.insert("", "end", values=(
                task.get("media_type", ""),
                str(task.get("model") or task.get("provider") or ""),
                task.get("preset", ""),
                task.get("format", ""),
                "OK" if res.get("ok") else "FAIL",
                len(res.get("files") or []),
            ))
        self.summary_var.set(
            f"{summary.get('succeeded', 0)}/{summary.get('total', 0)} tasks "
            f"ok · {len(summary.get('files') or [])} file(s) · "
            f"{summary.get('failed', 0)} failed")

    def set_running(self, total: int) -> None:
        """Show a pending state while a parallel batch is executing."""
        for item in self.tree.get_children():
            self.tree.delete(item)
        self.summary_var.set(f"Parallel batch running — {total} task(s)…")

    def clear(self) -> None:
        """Empty the queue table."""
        for item in self.tree.get_children():
            self.tree.delete(item)
        self.summary_var.set("Idle — no parallel batch run yet.")
