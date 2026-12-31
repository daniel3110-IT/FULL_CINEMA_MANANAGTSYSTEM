"""Model Slots tab — configure up to 10 models for parallel generation.

Feature 2 (Rev. 116): each of the 10 rows holds a custom model ID, the
provider it maps to, a display label and an enabled toggle. Non-secret data
only — stored in ``config.json`` via ``multi_model_config``. API keys stay in
the OS keyring (keyring fallback behaviour unchanged).
"""

from __future__ import annotations

import tkinter as tk
from tkinter import ttk
from typing import Any

from ..theme import SPACING
from ...config_store import get_active_provider
from ...multi_model_config import get_model_slots, save_model_slots
from ...providers import list_available_providers
from ...validation import MAX_MODELS


class ModelSlotsTab(ttk.Frame):
    """10-row editor for the multi-model configuration."""

    def __init__(self, parent: Any) -> None:
        super().__init__(parent, padding=SPACING["pad"])
        self._rows: list[dict[str, Any]] = []
        self._providers = ["auto"] + list_available_providers()
        self._build()
        self._load()

    def _build(self) -> None:
        ttk.Label(self, text=f"Model slots 1–{MAX_MODELS} (non-secret — stored "
                             "in config.json; API keys stay in the OS keyring)",
                  style="Muted.TLabel").pack(anchor="w",
                                             pady=(0, SPACING["pad_sm"]))
        grid = ttk.Frame(self)
        grid.pack(fill="x")
        for col, head in enumerate(("#", "Enabled", "Model ID", "Provider",
                                    "Label")):
            ttk.Label(grid, text=head, style="Muted.TLabel").grid(
                row=0, column=col, sticky="w", padx=SPACING["pad_sm"])
        for i in range(1, MAX_MODELS + 1):
            enabled_var = tk.BooleanVar(value=False)
            model_var = tk.StringVar()
            provider_var = tk.StringVar(value="auto")
            label_var = tk.StringVar()
            ttk.Label(grid, text=str(i)).grid(
                row=i, column=0, sticky="w", padx=SPACING["pad_sm"])
            ttk.Checkbutton(grid, variable=enabled_var).grid(
                row=i, column=1, sticky="w", padx=SPACING["pad_sm"])
            ttk.Entry(grid, textvariable=model_var, width=30).grid(
                row=i, column=2, sticky="ew", padx=SPACING["pad_sm"])
            ttk.Combobox(grid, textvariable=provider_var, width=13,
                         values=self._providers, state="readonly").grid(
                row=i, column=3, sticky="w", padx=SPACING["pad_sm"])
            ttk.Entry(grid, textvariable=label_var, width=14).grid(
                row=i, column=4, sticky="ew", padx=SPACING["pad_sm"])
            self._rows.append({
                "slot": i, "enabled": enabled_var, "model_id": model_var,
                "provider": provider_var, "label": label_var})
        grid.columnconfigure(2, weight=1)
        grid.columnconfigure(4, weight=1)
        ttk.Button(self, text="Save Model Slots",
                   command=self._save).pack(anchor="w",
                                            pady=(SPACING["pad"], 0))
        self.status = ttk.Label(self, text="", style="Muted.TLabel")
        self.status.pack(anchor="w")

    def _load(self) -> None:
        active = get_active_provider() or "auto"
        slots = get_model_slots()
        for row, slot in zip(self._rows, slots):
            row["enabled"].set(bool(slot.get("enabled")))
            row["model_id"].set(str(slot.get("model_id") or ""))
            provider = str(slot.get("provider") or active)
            if provider not in self._providers:
                provider = "auto"
            row["provider"].set(provider)
            row["label"].set(str(slot.get("label") or ""))

    def _save(self) -> None:
        slots: list[dict[str, Any]] = []
        for row in self._rows:
            slots.append({
                "slot": int(row["slot"]),
                "model_id": row["model_id"].get().strip(),
                "provider": row["provider"].get().strip(),
                "enabled": bool(row["enabled"].get()),
                "label": row["label"].get().strip(),
            })
        save_model_slots(slots)
        enabled = sum(1 for s in slots if s["enabled"] and s["model_id"])
        self.status.configure(
            text=f"Saved {len(slots)} model slots ({enabled} enabled).")
