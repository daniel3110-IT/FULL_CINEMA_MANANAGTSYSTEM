"""Budget Caps tab of the Config dialog — per-provider daily/monthly limits.

The GUI twin of ``budget show`` / ``budget set daily|monthly <provider> <amount>``:
one row per provider with the stored caps, the current spend and a *Save Caps*
action. Empty field = no cap (unlimited). Every paid generation passes
``BudgetTracker.check_and_record`` before the network call.
"""

from __future__ import annotations

import tkinter as tk
from tkinter import ttk
from typing import Any

from ..theme import SPACING
from ...budget import BudgetTracker
from ...config_store import get_budget_caps, set_budget_cap
from ...providers import list_available_providers


class BudgetTab(ttk.Frame):
    """Per-provider daily/monthly caps + live spend display."""

    def __init__(self, parent: Any) -> None:
        super().__init__(parent, padding=SPACING["pad"])
        self._daily: dict[str, Any] = {}
        self._monthly: dict[str, Any] = {}
        self._spent: dict[str, Any] = {}
        for col, text in enumerate(("Provider", "Daily $", "Monthly $", "Spent (d / m)")):
            ttk.Label(self, text=text, style="Muted.TLabel").grid(
                row=0, column=col, sticky="w", padx=6, pady=(0, SPACING["pad_sm"]))
        caps = get_budget_caps()
        tracker = BudgetTracker()
        for row, pid in enumerate(list_available_providers(), start=1):
            daily = tk.StringVar(value=self._fmt(caps["daily"].get(pid)))
            monthly = tk.StringVar(value=self._fmt(caps["monthly"].get(pid)))
            spent_label = ttk.Label(self, text="", style="Muted.TLabel")
            self._daily[pid], self._monthly[pid] = daily, monthly
            self._spent[pid] = spent_label
            ttk.Label(self, text=pid).grid(row=row, column=0, sticky="w", padx=6, pady=2)
            ttk.Entry(self, textvariable=daily, width=10).grid(row=row, column=1, padx=6)
            ttk.Entry(self, textvariable=monthly, width=10).grid(row=row, column=2, padx=6)
            spent_label.grid(row=row, column=3, sticky="w", padx=6)
            self._refresh_spent(pid, tracker)

        last = len(self._daily) + 1
        ttk.Button(self, text="Save Caps", command=self._save).grid(
            row=last, column=1, sticky="w", padx=6, pady=(SPACING["pad"], 0))
        ttk.Label(self,
                  text="Empty field = no cap (unlimited). Caps are checked before "
                       "every paid call — a blocked call returns the cap in the "
                       "status strip. Overall budget: tab “Defaults & Budget”.",
                  style="Muted.TLabel", wraplength=680, justify="left").grid(
            row=last + 1, column=0, columnspan=4, sticky="w", padx=6,
            pady=(SPACING["pad_sm"], 0))
        self.status = ttk.Label(self, text="", style="Muted.TLabel")
        self.status.grid(row=last + 2, column=0, columnspan=4, sticky="w", padx=6)
        self.columnconfigure(3, weight=1)

    # --- helpers ---------------------------------------------------------------
    @staticmethod
    def _fmt(value: Any) -> str:
        """Display form of a stored cap ('' when unset/0)."""
        try:
            amount = float(value or 0)
        except (TypeError, ValueError):
            return ""
        return f"{amount:g}" if amount > 0 else ""

    @staticmethod
    def _parse(text: str) -> float:
        """Parse an entry (comma or dot); empty → 0.0 (clears the cap)."""
        cleaned = text.strip().replace(",", ".")
        return float(cleaned) if cleaned else 0.0

    def _refresh_spent(self, pid: str, tracker: BudgetTracker) -> None:
        spent = tracker.spent(pid)
        self._spent[pid].configure(
            text=f"${spent['daily']:.2f} / ${spent['monthly']:.2f}")

    def _save(self) -> None:
        """Persist the caps of every provider (CLI: ``budget set``)."""
        saved = 0
        tracker = BudgetTracker()
        for pid in list(self._daily):
            try:
                daily = self._parse(self._daily[pid].get())
                monthly = self._parse(self._monthly[pid].get())
            except ValueError:
                self.status.configure(
                    text=f"Invalid amount for {pid} — use numbers like 5 or 12.50.")
                return
            if daily != self._previous("daily", pid):
                set_budget_cap("daily", pid, daily)
                saved += 1
            if monthly != self._previous("monthly", pid):
                set_budget_cap("monthly", pid, monthly)
                saved += 1
            self._daily[pid].set(self._fmt(daily))
            self._monthly[pid].set(self._fmt(monthly))
            self._refresh_spent(pid, tracker)
        self.status.configure(
            text=f"Saved — {saved} cap(s) updated (empty = unlimited)."
            if saved else "Nothing changed.")

    @staticmethod
    def _previous(period: str, pid: str) -> float:
        """Currently stored cap for one provider/period (0.0 when unset)."""
        try:
            return float(get_budget_caps()[period].get(pid, 0.0) or 0.0)
        except (KeyError, TypeError, ValueError):
            return 0.0
