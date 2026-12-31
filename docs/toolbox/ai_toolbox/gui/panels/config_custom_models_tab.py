"""Custom Models tab — GUI parity for `models --add/--remove` (Rev. 116i).

Manage user-defined models with capabilities (the same data the CLI writes
to config.json `custom_models`). Bidirectional: models added here appear in
`models` CLI output and vice versa.
"""

from __future__ import annotations

import tkinter as tk
from tkinter import ttk
from typing import Any

from ..theme import SPACING
from ...custom_models_store import (add_custom_model, get_custom_models,
                                    remove_custom_model)
from ...model_catalog import ALL_CAPS
from ...providers import list_available_providers


class CustomModelsTab(ttk.Frame):
    """Add/remove custom models with capabilities."""

    def __init__(self, parent: Any) -> None:
        super().__init__(parent, padding=SPACING["pad"])
        self._providers = ["auto"] + list_available_providers()
        self._build()
        self._refresh()

    def _build(self) -> None:
        ttk.Label(self,
                  text="Custom models (same data as CLI: models --add/--remove)",
                  style="Muted.TLabel").pack(anchor="w")
        self.listbox = tk.Listbox(self, height=8, bg="#12141D", fg="#E8E6F0",
                                  selectbackground="#2A2E3F", relief="flat")
        self.listbox.pack(fill="both", expand=True,
                          pady=(2, SPACING["pad_sm"]))

        form = ttk.Frame(self)
        form.pack(fill="x")
        self.id_var = tk.StringVar()
        self.label_var = tk.StringVar()
        self.provider_var = tk.StringVar(value="auto")
        self.caps_var = tk.StringVar()
        rows = (
            ("Model ID:", ttk.Entry(form, textvariable=self.id_var)),
            ("Label:", ttk.Entry(form, textvariable=self.label_var)),
            ("Provider:", ttk.Combobox(form, textvariable=self.provider_var,
                                       values=self._providers,
                                       state="readonly", width=18)),
            ("Capabilities (comma):", ttk.Entry(form,
                                                textvariable=self.caps_var)),
        )
        for i, (label, widget) in enumerate(rows):
            ttk.Label(form, text=label, style="Muted.TLabel").grid(
                row=i, column=0, sticky="w", padx=(0, SPACING["pad_sm"]),
                pady=2)
            widget.grid(row=i, column=1, sticky="ew", pady=2)
        form.columnconfigure(1, weight=1)

        btns = ttk.Frame(self)
        btns.pack(fill="x", pady=(SPACING["pad_sm"], 0))
        ttk.Button(btns, text="Add / Update", command=self._add).pack(
            side="left")
        ttk.Button(btns, text="Remove Selected", command=self._remove).pack(
            side="left", padx=(SPACING["pad_sm"], 0))
        self.status = ttk.Label(btns, text="", style="Muted.TLabel")
        self.status.pack(side="left", padx=(SPACING["pad_sm"], 0))
        ttk.Label(self, text="Capabilities: " + ", ".join(ALL_CAPS),
                  style="Muted.TLabel", wraplength=700,
                  justify="left").pack(anchor="w")

    def _refresh(self) -> None:
        self.listbox.delete(0, "end")
        for m in get_custom_models():
            caps = ",".join(m.get("capabilities", []))
            self.listbox.insert(
                "end", f"{m['id']} — {m.get('label', '')} "
                       f"({m.get('provider', 'auto')}) [{caps}]")

    def _add(self) -> None:
        model_id = self.id_var.get().strip()
        if not model_id:
            self.status.configure(text="Enter a Model ID.")
            return
        caps = [c.strip() for c in self.caps_var.get().split(",") if c.strip()]
        bad = [c for c in caps if c not in ALL_CAPS]
        if bad:
            self.status.configure(
                text=f"Unknown capabilities: {', '.join(bad)}")
            return
        add_custom_model(model_id, self.label_var.get().strip() or model_id,
                         self.provider_var.get().strip() or "auto", caps)
        self.status.configure(text=f"Saved: {model_id}")
        self._refresh()

    def _remove(self) -> None:
        sel = self.listbox.curselection()
        if not sel:
            return
        model_id = self.listbox.get(sel[0]).split(" — ", 1)[0].strip()
        if remove_custom_model(model_id):
            self.status.configure(text=f"Removed: {model_id}")
        self._refresh()
