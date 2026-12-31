"""Model capabilities panel — capability checkboxes in the main GUI (Rev. 116c).

Shows the 12 model capabilities as checkboxes in a compact 3-column grid,
directly inside the Generation panel (no extra dialog). Auto-checks the
catalog capabilities when a model is selected in the ModelSearchCombo; the
operator can tick/untick per model — the effective set travels with the
request as ``capabilities``.
"""

from __future__ import annotations

import tkinter as tk
from tkinter import ttk
from typing import Any, Callable

from ..theme import SPACING
from ...model_catalog import ALL_CAPS, cap_label, capabilities_for


class ModelCapabilitiesPanel(ttk.Frame):
    """Checkbox grid over the 12 model capabilities."""

    def __init__(self, parent: Any,
                 on_change: Callable[[], None] | None = None) -> None:
        super().__init__(parent)
        self.on_change = on_change
        self._vars: dict[str, tk.BooleanVar] = {}
        ttk.Label(self, text="Modell-Fähigkeiten (was kann das Modell?)",
                  style="Muted.TLabel").pack(anchor="w")
        grid = ttk.Frame(self)
        grid.pack(fill="x", pady=(2, 0))
        for idx, cap in enumerate(ALL_CAPS):
            var = tk.BooleanVar(value=False)
            self._vars[cap] = var
            ttk.Checkbutton(
                grid, text=cap_label(cap), variable=var,
                command=self._notify).grid(
                row=idx // 3, column=idx % 3, sticky="w",
                padx=(0, SPACING["pad_sm"]))
        self.summary = ttk.Label(self, text="", style="Muted.TLabel")
        self.summary.pack(anchor="w", pady=(2, 0))
        self._render_summary()

    def _notify(self) -> None:
        self._render_summary()
        if callable(self.on_change):
            self.on_change()

    def _render_summary(self) -> None:
        n = sum(1 for v in self._vars.values() if v.get())
        self.summary.configure(text=f"{n} Fähigkeit(en) aktiv")

    def load_for_model(self, model_id: str) -> None:
        """Auto-check the catalog capabilities for the selected model."""
        self.set_capabilities(capabilities_for(model_id))

    def set_capabilities(self, caps: list[str]) -> None:
        """Set the checkbox state from a capability list."""
        for cap, var in self._vars.items():
            var.set(cap in caps)
        self._render_summary()

    def get_capabilities(self) -> list[str]:
        """Return the ticked capability ids."""
        return [cap for cap, var in self._vars.items() if var.get()]

    def clear(self) -> None:
        """Untick all capabilities."""
        self.set_capabilities([])
