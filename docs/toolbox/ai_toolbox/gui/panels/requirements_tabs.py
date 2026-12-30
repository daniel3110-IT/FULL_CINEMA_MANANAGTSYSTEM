"""Requirement editor tabs — Asset Types + File Formats (free-form lists).

Both tabs edit their list in the shared requirements document (``get_doc()``)
and can always be extended: every field is free text, new ids/categories/
formats are appended without code changes.
"""

from __future__ import annotations

import json
import tkinter as tk
from tkinter import ttk
from typing import Any, Callable

from ..theme import SPACING
from ...requirements_loader import (
    ASSET_MEDIA_TYPES,
    FORMAT_CATEGORIES,
    normalize_asset_type,
    normalize_format,
)

_ASSET_CATEGORIES = ["print", "digital", "social", "video", "audio", "document"]
_VENDORS = ["", "microsoft", "openoffice", "universal", "adobe"]


class AssetTypesTab(ttk.Frame):
    """Asset type list (poster, banner, card, promo video, …) + edit form."""

    def __init__(self, parent: Any, get_doc: Callable[[], dict[str, Any]],
                 notify: Callable[[str], None] | None = None,
                 on_change: Callable[[], None] | None = None) -> None:
        super().__init__(parent, padding=SPACING["pad"])
        self._get_doc = get_doc
        self._notify = notify or (lambda _msg: None)
        self._on_change = on_change or (lambda: None)
        self._build()
        self.refresh()

    def _build(self) -> None:
        cols = ("id", "label", "category", "media_type", "formats")
        self.tree = ttk.Treeview(self, columns=cols, show="headings", height=8)
        for col, text, width in (
            ("id", "Asset ID", 130), ("label", "Label", 120),
            ("category", "Category", 90), ("media_type", "Media type", 90),
            ("formats", "Formats", 170),
        ):
            self.tree.heading(col, text=text)
            self.tree.column(col, width=width)
        self.tree.pack(fill="both", expand=True)
        self.tree.bind("<<TreeviewSelect>>", lambda _e: self._on_select())

        form = ttk.Frame(self)
        form.pack(fill="x", pady=(SPACING["pad"], 0))
        self.id_var = tk.StringVar()
        self.label_var = tk.StringVar()
        self.category_var = tk.StringVar()
        self.media_var = tk.StringVar()
        self.formats_var = tk.StringVar()
        self.desc_var = tk.StringVar()
        self.opts_var = tk.StringVar()

        ttk.Label(form, text="Asset ID", style="Muted.TLabel").grid(
            row=0, column=0, sticky="w")
        ttk.Entry(form, textvariable=self.id_var, width=22).grid(
            row=0, column=1, sticky="ew", padx=(0, SPACING["pad"]))
        ttk.Label(form, text="Label", style="Muted.TLabel").grid(
            row=0, column=2, sticky="w")
        ttk.Entry(form, textvariable=self.label_var, width=22).grid(
            row=0, column=3, sticky="ew", pady=(0, SPACING["pad_sm"]))
        ttk.Label(form, text="Category (free text)", style="Muted.TLabel").grid(
            row=1, column=0, sticky="w")
        ttk.Combobox(form, textvariable=self.category_var,
                     values=_ASSET_CATEGORIES).grid(
            row=1, column=1, sticky="ew", padx=(0, SPACING["pad"]),
            pady=(0, SPACING["pad_sm"]))
        ttk.Label(form, text="Media type", style="Muted.TLabel").grid(
            row=1, column=2, sticky="w")
        ttk.Combobox(form, textvariable=self.media_var, state="readonly",
                     values=ASSET_MEDIA_TYPES).grid(
            row=1, column=3, sticky="ew", pady=(0, SPACING["pad_sm"]))
        ttk.Label(form, text="Formats (comma)", style="Muted.TLabel").grid(
            row=2, column=0, sticky="w")
        ttk.Entry(form, textvariable=self.formats_var).grid(
            row=2, column=1, sticky="ew", padx=(0, SPACING["pad"]),
            pady=(0, SPACING["pad_sm"]))
        ttk.Label(form, text="Default options (JSON)", style="Muted.TLabel").grid(
            row=2, column=2, sticky="w")
        ttk.Entry(form, textvariable=self.opts_var).grid(
            row=2, column=3, sticky="ew", pady=(0, SPACING["pad_sm"]))
        ttk.Label(form, text="Description", style="Muted.TLabel").grid(
            row=3, column=0, sticky="w")
        ttk.Entry(form, textvariable=self.desc_var).grid(
            row=3, column=1, columnspan=3, sticky="ew")
        form.columnconfigure(1, weight=1)
        form.columnconfigure(3, weight=1)

        btns = ttk.Frame(self)
        btns.pack(fill="x", pady=(SPACING["pad_sm"], 0))
        ttk.Button(btns, text="Add / Update Asset Type",
                   command=self._save).pack(side="left")
        ttk.Button(btns, text="Remove Selected",
                   command=self._remove).pack(side="left",
                                               padx=(SPACING["pad_sm"], 0))
        ttk.Button(btns, text="Clear Form",
                   command=self._clear).pack(side="left",
                                              padx=(SPACING["pad_sm"], 0))

    # --- list <-> doc ------------------------------------------------------------
    def refresh(self) -> None:
        for item in self.tree.get_children():
            self.tree.delete(item)
        for entry in self._get_doc().get("asset_types", []):
            self.tree.insert("", "end", values=(
                entry.get("id", ""), entry.get("label", ""),
                entry.get("category", ""), entry.get("media_type", ""),
                ", ".join(entry.get("formats", [])),
            ))

    def _on_select(self) -> None:
        sel = self.tree.selection()
        if not sel:
            return
        aid = str(self.tree.item(sel[0], "values")[0])
        for entry in self._get_doc().get("asset_types", []):
            if entry.get("id") == aid:
                self.id_var.set(aid)
                self.label_var.set(entry.get("label", ""))
                self.category_var.set(entry.get("category", ""))
                self.media_var.set(entry.get("media_type", ""))
                self.formats_var.set(", ".join(entry.get("formats", [])))
                self.desc_var.set(entry.get("description", ""))
                opts = entry.get("default_options") or {}
                self.opts_var.set(json.dumps(opts) if opts else "")
                return

    def _save(self) -> None:
        asset_id = self.id_var.get().strip()
        if not asset_id:
            self._notify("Asset ID must not be empty.")
            return
        opts_text = self.opts_var.get().strip()
        opts: dict[str, Any] = {}
        if opts_text:
            try:
                parsed = json.loads(opts_text)
                if not isinstance(parsed, dict):
                    raise ValueError("must be a JSON object")
                opts = parsed
            except ValueError as exc:
                self._notify(f"Default options JSON invalid: {exc}")
                return
        entry = normalize_asset_type({
            "id": asset_id, "label": self.label_var.get().strip(),
            "category": self.category_var.get().strip(),
            "media_type": self.media_var.get().strip() or "image",
            "description": self.desc_var.get().strip(),
            "formats": self.formats_var.get(), "default_options": opts,
        })
        doc = self._get_doc()
        assets = [e for e in doc.get("asset_types", []) if e.get("id") != asset_id]
        assets.append(entry)
        doc["asset_types"] = assets
        self.refresh()
        self._on_change()
        self._notify(f"Asset type '{asset_id}' saved.")

    def _remove(self) -> None:
        sel = self.tree.selection()
        if not sel:
            return
        aid = str(self.tree.item(sel[0], "values")[0])
        doc = self._get_doc()
        doc["asset_types"] = [
            e for e in doc.get("asset_types", []) if e.get("id") != aid
        ]
        self.refresh()
        self._on_change()
        self._notify(f"Asset type '{aid}' removed.")

    def _clear(self) -> None:
        for var in (self.id_var, self.label_var, self.category_var,
                    self.media_var, self.formats_var, self.desc_var,
                    self.opts_var):
            var.set("")


class FormatsTab(ttk.Frame):
    """File format list (jpg, png, svg, mp4, mp3, wav, docx, odt, …) + form."""

    def __init__(self, parent: Any, get_doc: Callable[[], dict[str, Any]],
                 notify: Callable[[str], None] | None = None,
                 on_change: Callable[[], None] | None = None) -> None:
        super().__init__(parent, padding=SPACING["pad"])
        self._get_doc = get_doc
        self._notify = notify or (lambda _msg: None)
        self._on_change = on_change or (lambda: None)
        self._build()
        self.refresh()

    def _build(self) -> None:
        cols = ("id", "label", "category", "vendor", "extensions")
        self.tree = ttk.Treeview(self, columns=cols, show="headings", height=8)
        for col, text, width in (
            ("id", "Format ID", 100), ("label", "Label", 170),
            ("category", "Category", 90), ("vendor", "Vendor", 100),
            ("extensions", "Extensions", 140),
        ):
            self.tree.heading(col, text=text)
            self.tree.column(col, width=width)
        self.tree.pack(fill="both", expand=True)
        self.tree.bind("<<TreeviewSelect>>", lambda _e: self._on_select())

        form = ttk.Frame(self)
        form.pack(fill="x", pady=(SPACING["pad"], 0))
        self.id_var = tk.StringVar()
        self.label_var = tk.StringVar()
        self.category_var = tk.StringVar()
        self.vendor_var = tk.StringVar()
        self.ext_var = tk.StringVar()

        ttk.Label(form, text="Format ID", style="Muted.TLabel").grid(
            row=0, column=0, sticky="w")
        ttk.Entry(form, textvariable=self.id_var, width=22).grid(
            row=0, column=1, sticky="ew", padx=(0, SPACING["pad"]))
        ttk.Label(form, text="Label", style="Muted.TLabel").grid(
            row=0, column=2, sticky="w")
        ttk.Entry(form, textvariable=self.label_var, width=22).grid(
            row=0, column=3, sticky="ew", pady=(0, SPACING["pad_sm"]))
        ttk.Label(form, text="Category", style="Muted.TLabel").grid(
            row=1, column=0, sticky="w")
        ttk.Combobox(form, textvariable=self.category_var,
                     values=list(FORMAT_CATEGORIES)).grid(
            row=1, column=1, sticky="ew", padx=(0, SPACING["pad"]),
            pady=(0, SPACING["pad_sm"]))
        ttk.Label(form, text="Vendor (free text)", style="Muted.TLabel").grid(
            row=1, column=2, sticky="w")
        ttk.Combobox(form, textvariable=self.vendor_var, values=_VENDORS).grid(
            row=1, column=3, sticky="ew", pady=(0, SPACING["pad_sm"]))
        ttk.Label(form, text="Extensions (comma)", style="Muted.TLabel").grid(
            row=2, column=0, sticky="w")
        ttk.Entry(form, textvariable=self.ext_var).grid(
            row=2, column=1, columnspan=3, sticky="ew")
        form.columnconfigure(1, weight=1)
        form.columnconfigure(3, weight=1)

        btns = ttk.Frame(self)
        btns.pack(fill="x", pady=(SPACING["pad_sm"], 0))
        ttk.Button(btns, text="Add / Update Format",
                   command=self._save).pack(side="left")
        ttk.Button(btns, text="Remove Selected",
                   command=self._remove).pack(side="left",
                                               padx=(SPACING["pad_sm"], 0))
        ttk.Button(btns, text="Clear Form",
                   command=self._clear).pack(side="left",
                                              padx=(SPACING["pad_sm"], 0))

    # --- list <-> doc ------------------------------------------------------------
    def refresh(self) -> None:
        for item in self.tree.get_children():
            self.tree.delete(item)
        for entry in self._get_doc().get("file_formats", []):
            self.tree.insert("", "end", values=(
                entry.get("id", ""), entry.get("label", ""),
                entry.get("category", ""), entry.get("vendor", ""),
                ", ".join(entry.get("extensions", [])),
            ))

    def _on_select(self) -> None:
        sel = self.tree.selection()
        if not sel:
            return
        fid = str(self.tree.item(sel[0], "values")[0])
        for entry in self._get_doc().get("file_formats", []):
            if entry.get("id") == fid:
                self.id_var.set(fid)
                self.label_var.set(entry.get("label", ""))
                self.category_var.set(entry.get("category", ""))
                self.vendor_var.set(entry.get("vendor", ""))
                self.ext_var.set(", ".join(entry.get("extensions", [])))
                return

    def _save(self) -> None:
        fid = self.id_var.get().strip().lower()
        if not fid:
            self._notify("Format ID must not be empty.")
            return
        entry = normalize_format({
            "id": fid, "label": self.label_var.get().strip(),
            "category": self.category_var.get().strip() or "document",
            "vendor": self.vendor_var.get().strip(),
            "extensions": self.ext_var.get(),
        })
        doc = self._get_doc()
        formats = [e for e in doc.get("file_formats", []) if e.get("id") != fid]
        formats.append(entry)
        doc["file_formats"] = formats
        self.refresh()
        self._on_change()
        self._notify(f"Format '{fid}' saved.")

    def _remove(self) -> None:
        sel = self.tree.selection()
        if not sel:
            return
        fid = str(self.tree.item(sel[0], "values")[0])
        doc = self._get_doc()
        doc["file_formats"] = [
            e for e in doc.get("file_formats", []) if e.get("id") != fid
        ]
        self.refresh()
        self._on_change()
        self._notify(f"Format '{fid}' removed.")

    def _clear(self) -> None:
        for var in (self.id_var, self.label_var, self.category_var,
                    self.vendor_var, self.ext_var):
            var.set("")
