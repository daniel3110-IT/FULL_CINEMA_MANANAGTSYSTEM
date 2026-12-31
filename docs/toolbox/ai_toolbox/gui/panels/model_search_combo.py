"""Searchable model combobox for the Generation panel (Rev. 116c).

A filter entry + editable combobox over the model catalog: typing narrows
the list (FLUX, Seedream, Qwen Image, Z-Image, ...), selecting a model
triggers ``on_select`` (auto-checks capabilities, suggests the provider).
Free-form model IDs remain possible (combobox state="normal").
"""

from __future__ import annotations

import tkinter as tk
from tkinter import ttk
from typing import Any, Callable

from ...model_catalog import search_models


class ModelSearchCombo(ttk.Frame):
    """Filter entry + editable combobox over the model catalog."""

    MAX_VALUES = 120

    def __init__(self, parent: Any, model_var: tk.StringVar,
                 get_media_type: Callable[[], str] | None = None,
                 on_select: Callable[[str], None] | None = None) -> None:
        super().__init__(parent)
        self.model_var = model_var
        self.get_media_type = get_media_type
        self.on_select = on_select
        self.search_var = tk.StringVar()
        self.search_entry = ttk.Entry(self, textvariable=self.search_var)
        self.search_entry.pack(fill="x")
        self.search_entry.bind(
            "<KeyRelease>", lambda _e: self.refresh())
        self.combo = ttk.Combobox(self, textvariable=model_var,
                                  state="normal")
        self.combo.pack(fill="x", pady=(2, 0))
        self.combo.bind("<KeyRelease>", lambda _e: self.refresh())
        self.combo.bind("<<ComboboxSelected>>", self._selected)
        self.status = ttk.Label(self, text="", style="Muted.TLabel")
        self.status.pack(anchor="w")
        self.refresh()

    def refresh(self) -> None:
        """Filter the catalog list by search text + current media type."""
        query = self.search_var.get().strip() or self.model_var.get().strip()
        media = ""
        if callable(self.get_media_type):
            try:
                media = str(self.get_media_type() or "")
            except Exception:
                media = ""
        hits = search_models(query=query, media_type=media)
        ids = [h["id"] for h in hits]
        self.combo.configure(values=ids[:self.MAX_VALUES])
        if hits:
            self.status.configure(
                text=f"{len(hits)} Modell(e) im Katalog"
                     + (f" — {media}" if media else ""))
        else:
            self.status.configure(
                text="Kein Katalog-Treffer — freie Modell-ID möglich")

    def _selected(self, _event: Any = None) -> None:
        model_id = self.model_var.get().strip()
        if callable(self.on_select) and model_id:
            self.on_select(model_id)
