"""Collapsible section widget (accordion-style) for the Generation panel.

Rev. 116 UI polish: the parallel-mode panels (reference files, model slots,
parallel options) live inside collapsible sections so the left column stays
clean and readable — the operator opens only the section they need, mirroring
the existing collapsible Advanced Options panel. Section titles carry live
counts (e.g. "Reference files (2/10)") so the state is visible while collapsed.
"""

from __future__ import annotations

from tkinter import ttk
from typing import Any


class CollapsibleSection(ttk.Frame):
    """Titled section with an expand/collapse toggle button and a body frame."""

    def __init__(self, parent: Any, title: str,
                 *, initially_open: bool = False) -> None:
        super().__init__(parent)
        self._base_title = title
        self._expanded = False
        self.toggle_btn = ttk.Button(self, text="", command=self.toggle)
        self.toggle_btn.pack(anchor="w")
        self.body = ttk.Frame(self)
        self._render()
        if initially_open:
            self.expand()

    # --- title -----------------------------------------------------------------
    def set_title(self, title: str) -> None:
        """Change the section title (e.g. to include live counts)."""
        self._base_title = title
        self._render()

    def _render(self) -> None:
        arrow = "▾" if self._expanded else "▸"
        self.toggle_btn.configure(text=f"{arrow} {self._base_title}")

    # --- visibility ------------------------------------------------------------
    @property
    def expanded(self) -> bool:
        """True while the section body is visible."""
        return self._expanded

    def toggle(self) -> None:
        """Expand a collapsed section or collapse an expanded one."""
        if self._expanded:
            self.collapse()
        else:
            self.expand()

    def expand(self) -> None:
        """Show the section body."""
        self.body.pack(fill="x", pady=(4, 0))
        self._expanded = True
        self._render()

    def collapse(self) -> None:
        """Hide the section body (title stays visible with its live count)."""
        self.body.pack_forget()
        self._expanded = False
        self._render()
