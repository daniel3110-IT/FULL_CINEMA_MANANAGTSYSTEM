"""Status dashboard window — the GUI twin of ``python -m ... status``.

Read-only snapshot of everything the CLI dashboard reports: keyring backend
(or the diagnosis + fix when it is unusable), output directory health,
providers (OK / missing / not required, enabled flag, default model), budget
spend vs. caps per provider and the recent generation history. Never shows
key material — only configured/missing labels.
"""

from __future__ import annotations

import tkinter as tk
from pathlib import Path
from tkinter import ttk
from typing import Any

from ..icon_manager import apply_window_icon
from ..theme import SPACING
from .preview_panel import open_with_system
from ...config_store import get_output_dir
from ...generator import OUTPUT_DIR, recent_history
from ...status import collect_status

HISTORY_LIMIT = 12


class StatusDialog(tk.Toplevel):
    """Operator dashboard: keyring, providers, budget and history."""

    def __init__(self, parent: Any) -> None:
        super().__init__(parent)
        self.title("Status — AI Toolbox")
        self.geometry("780x600")
        self.minsize(660, 480)
        apply_window_icon(self, "ai-toolbox")
        try:
            self.transient(parent)
        except Exception:
            pass

        body = ttk.Frame(self, padding=SPACING["pad"])
        body.pack(fill="both", expand=True)

        self.summary = ttk.Label(body, text="", style="Muted.TLabel",
                                 wraplength=730, justify="left")
        self.summary.pack(anchor="w", pady=(0, SPACING["pad_sm"]))

        ttk.Label(body, text="Providers", style="Header.TLabel").pack(anchor="w")
        self._providers = self._table(
            body, ("id", "status", "enabled", "model"),
            ("Provider", "Key / status", "Enabled", "Default model"), 7)

        ttk.Label(body, text="Budget (spent / cap)",
                  style="Header.TLabel").pack(anchor="w",
                                              pady=(SPACING["pad_sm"], 0))
        self._budget = self._table(
            body, ("provider", "daily", "monthly"),
            ("Provider", "Daily $", "Monthly $"), 5)

        ttk.Label(body, text=f"Recent generations (last {HISTORY_LIMIT})",
                  style="Header.TLabel").pack(anchor="w",
                                              pady=(SPACING["pad_sm"], 0))
        self._history = self._table(
            body, ("ts", "provider", "preset", "files"),
            ("When", "Provider", "Preset", "Files"), 6)

        footer = ttk.Frame(body)
        footer.pack(fill="x", pady=(SPACING["pad_sm"], 0))
        ttk.Button(footer, text="Refresh", command=self.refresh).pack(side="left")
        ttk.Button(footer, text="Open Output Folder",
                   command=self._open_output).pack(side="left",
                                                   padx=(SPACING["pad_sm"], 0))
        ttk.Button(footer, text="Close", command=self.destroy).pack(side="right")

        self.refresh()
        try:
            self.grab_set()
        except Exception:
            pass

    # --- building blocks -------------------------------------------------------
    def _table(self, parent: Any, columns: tuple[str, ...],
               headings: tuple[str, ...], height: int) -> Any:
        """Read-only Treeview with a vertical scrollbar."""
        frame = ttk.Frame(parent)
        frame.pack(fill="both", expand=True, pady=(2, 0))
        tree = ttk.Treeview(frame, columns=columns, show="headings",
                            height=height)
        for column, heading in zip(columns, headings):
            tree.heading(column, text=heading)
            tree.column(column, width=150, anchor="w", stretch=True)
        bar = ttk.Scrollbar(frame, orient="vertical", command=tree.yview)
        tree.configure(yscrollcommand=bar.set)
        tree.pack(side="left", fill="both", expand=True)
        bar.pack(side="right", fill="y")
        return tree

    @staticmethod
    def _clear(tree: Any) -> None:
        for item in tree.get_children():
            tree.delete(item)

    # --- data ------------------------------------------------------------------
    def refresh(self) -> None:
        """Re-read the status snapshot and repopulate every table."""
        snapshot = collect_status()
        self.summary.configure(text=self._summary_text(snapshot))
        self._clear(self._providers)
        for entry in snapshot.get("providers", []):
            self._providers.insert(
                "", "end",
                values=(entry.get("id", ""),
                        "OK" if entry.get("configured")
                        else entry.get("key_status", ""),
                        "yes" if entry.get("enabled", True) else "no",
                        entry.get("default_model", "")))
        self._clear(self._budget)
        for prov, data in (snapshot.get("budget") or {}).items():
            self._budget.insert(
                "", "end",
                values=(prov,
                        f"${data['daily_spent']:.2f} / ${data['daily_cap']:.2f}",
                        f"${data['monthly_spent']:.2f} / ${data['monthly_cap']:.2f}"))
        self._clear(self._history)
        for entry in recent_history(limit=HISTORY_LIMIT):
            self._history.insert(
                "", "end",
                values=(entry.get("ts", ""), entry.get("provider", ""),
                        entry.get("preset", ""),
                        len(entry.get("files") or [])))

    @staticmethod
    def _summary_text(snapshot: dict[str, Any]) -> str:
        """Keyring / output-dir / provider counts as one multi-line label."""
        version = snapshot.get("toolbox_version", "")
        if snapshot.get("keyring_available"):
            keyring = f"Keyring: available ({snapshot.get('keyring_backend', '')})"
        else:
            keyring = ("Keyring: UNAVAILABLE — "
                       f"{snapshot.get('keyring_diagnosis', '')}\n"
                       "Fix: File → Config → Providers & Keys shows the exact "
                       "install command")
        output = get_output_dir() or str(OUTPUT_DIR)
        health = "healthy" if snapshot.get("output_dir_healthy") else "UNHEALTHY"
        counts = (f"{snapshot.get('configured_count', 0)} configured · "
                  f"{snapshot.get('missing_count', 0)} missing · "
                  f"{snapshot.get('history_size', 0)} generation(s) in history")
        return (f"CINEHAUS AI Media Toolbox v{version}\n{keyring}\n"
                f"Output dir: {output} ({health})\n{counts}")

    def _open_output(self) -> None:
        target = Path(get_output_dir() or str(OUTPUT_DIR))
        if not target.is_dir():
            target = OUTPUT_DIR
        open_with_system(target)
