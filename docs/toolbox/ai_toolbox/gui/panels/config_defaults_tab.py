"""Defaults tab of the Config dialog — optional fixed generation defaults.

Both options are strictly OPTIONAL and stored in config.json:

* **Variants per generation** (``defaults.batch_count``, 1–4) — pinned for
  every generation when set; "not set" keeps the Advanced Options value.
* **Budget for generation** (``budget.total``, USD) — overall money provided
  for generation; enforced by ``BudgetTracker.check_and_record`` before every
  paid call. Empty = not set (unlimited).
"""

from __future__ import annotations

import tkinter as tk
from tkinter import ttk
from typing import Any

from ..theme import SPACING
from ...budget import BudgetTracker
from ...config_store import (
    get_budget_total,
    get_default_batch_count,
    set_budget_total,
    set_default_batch_count,
)

NOT_SET = "— not set —"
CHOICES = [NOT_SET] + [str(n) for n in range(1, 5)]


class DefaultsTab(ttk.Frame):
    """Config tab for optional fixed defaults (batch count + budget)."""

    def __init__(self, parent: Any) -> None:
        super().__init__(parent, padding=SPACING["pad"])
        current = get_default_batch_count()
        ttk.Label(self, text="Variants per generation (optional)",
                  style="Muted.TLabel").pack(anchor="w", pady=(SPACING["pad"], 0))
        self.batch_var = tk.StringVar(value=str(current) if current else NOT_SET)
        ttk.Combobox(self, textvariable=self.batch_var, state="readonly",
                     values=CHOICES, width=14).pack(anchor="w",
                                                    pady=(2, SPACING["pad"]))
        total = get_budget_total()
        ttk.Label(self, text="Budget for generation (USD, optional)",
                  style="Muted.TLabel").pack(anchor="w")
        self.budget_var = tk.StringVar(value=f"{total:g}" if total else "")
        ttk.Entry(self, textvariable=self.budget_var, width=14).pack(
            anchor="w", pady=(2, SPACING["pad_sm"]))
        ttk.Button(self, text="Save", command=self._save).pack(anchor="w")
        ttk.Label(self,
                  text="Stored in config.json (defaults.batch_count / budget.total). "
                       "Empty budget = not set (unlimited); a set budget is checked "
                       "before every paid generation.",
                  style="Muted.TLabel").pack(anchor="w", pady=(SPACING["pad"], 0))
        spent = BudgetTracker().spent("").get("total", 0.0)
        self.status = ttk.Label(self, text=f"Spent so far: ${spent:.4f}",
                                style="Muted.TLabel")
        self.status.pack(anchor="w")

    def _save(self) -> None:
        try:
            count = int(self.batch_var.get().strip())
        except ValueError:
            count = 0
        set_default_batch_count(count)
        try:
            budget = float(self.budget_var.get().strip().replace(",", "."))
        except ValueError:
            budget = 0.0
        set_budget_total(budget)
        parts = ["variants pinned" if count else "variants optional",
                 f"budget ${budget:.2f}" if budget else "budget unlimited"]
        self.status.configure(text="Saved: " + " · ".join(parts) + ".")

