"""Project Requirements editor dialog — File -> Project Requirements…

Loads the project's requirements JSON (file formats + asset types), edits
them in the GUI and saves them back. Every list is free-form and can always
be extended (new formats, asset types, categories) without code changes.
"""

from __future__ import annotations

import tkinter as tk
from tkinter import filedialog, ttk
from typing import Any, Callable

from ..icon_manager import apply_window_icon
from ..theme import SPACING
from .requirements_tabs import AssetTypesTab, FormatsTab
from ...config_store import (
    config_path,
    get_active_project_requirements,
    portable_path,
    set_active_project_requirements,
)
from ...preset_loader import detect_json_kind
from ...requirements_loader import (
    asset_ids,
    empty_project,
    format_ids,
    load_requirements,
    save_requirements,
    validate_requirements,
)


class RequirementsDialog(tk.Toplevel):
    """Modal editor for the project requirements JSON (formats + asset types)."""

    def __init__(self, parent: Any,
                 on_close: Callable[[], None] | None = None) -> None:
        super().__init__(parent)
        self._on_close = on_close
        self.doc: dict[str, Any] = empty_project()
        self.path: str = ""
        self.title("Project Requirements — AI Toolbox")
        self.geometry("980x680")
        self.minsize(860, 580)
        apply_window_icon(self, "ai-toolbox")
        try:
            self.transient(parent)
        except Exception:
            pass

        # --- file row ---------------------------------------------------------
        top = ttk.Frame(self)
        top.pack(fill="x", padx=SPACING["pad"], pady=(SPACING["pad"], 0))
        ttk.Label(top, text="Requirements file (JSON)", style="Muted.TLabel").pack(
            anchor="w")
        file_row = ttk.Frame(top)
        file_row.pack(fill="x", pady=(2, SPACING["pad_sm"]))
        self.path_var = tk.StringVar()
        ttk.Entry(file_row, textvariable=self.path_var, state="readonly").pack(
            side="left", fill="x", expand=True)
        ttk.Button(file_row, text="Load…", width=8,
                   command=self._browse_load).pack(side="left",
                                                   padx=(SPACING["pad_sm"], 0))
        ttk.Button(file_row, text="Save", width=8,
                   command=self._save).pack(side="left",
                                             padx=(SPACING["pad_sm"], 0))
        ttk.Button(file_row, text="Save As…", width=10,
                   command=self._save_as).pack(side="left",
                                                padx=(SPACING["pad_sm"], 0))

        # --- project meta -----------------------------------------------------
        meta = ttk.Frame(self)
        meta.pack(fill="x", padx=SPACING["pad"], pady=(0, SPACING["pad_sm"]))
        self.project_var = tk.StringVar()
        self.desc_var = tk.StringVar()
        ttk.Label(meta, text="Project", style="Muted.TLabel").grid(
            row=0, column=0, sticky="w")
        ttk.Entry(meta, textvariable=self.project_var, width=28).grid(
            row=1, column=0, sticky="ew", padx=(0, SPACING["pad"]))
        ttk.Label(meta, text="Description", style="Muted.TLabel").grid(
            row=0, column=1, sticky="w")
        ttk.Entry(meta, textvariable=self.desc_var).grid(
            row=1, column=1, sticky="ew")
        meta.columnconfigure(1, weight=1)

        # --- tabs -------------------------------------------------------------
        notebook = ttk.Notebook(self)
        notebook.pack(fill="both", expand=True, padx=SPACING["pad"],
                      pady=SPACING["pad"])
        self.assets_tab = AssetTypesTab(notebook, lambda: self.doc,
                                        notify=self._set_status,
                                        on_change=self._autosave)
        self.formats_tab = FormatsTab(notebook, lambda: self.doc,
                                      notify=self._set_status,
                                      on_change=self._autosave)
        notebook.add(self.assets_tab, text="Asset Types")
        notebook.add(self.formats_tab, text="File Formats")

        # --- footer -----------------------------------------------------------
        footer = ttk.Frame(self)
        footer.pack(fill="x", padx=SPACING["pad"], pady=(0, SPACING["pad"]))
        self.status_label = ttk.Label(footer, text="", style="Muted.TLabel")
        self.status_label.pack(side="left", fill="x", expand=True)
        ttk.Button(footer, text="Close", command=self.close).pack(side="right")

        self.protocol("WM_DELETE_WINDOW", self.close)
        try:
            self.grab_set()
        except Exception:
            pass

        initial = get_active_project_requirements()
        if initial:
            self._load_path(initial)

    # --- load / save ----------------------------------------------------------
    def _set_status(self, text: str) -> None:
        self.status_label.configure(text=text[:140])

    def _browse_load(self) -> None:
        path = filedialog.askopenfilename(
            title="Load project requirements",
            initialdir=str(config_path().parent),
            filetypes=[("JSON", "*.json")])
        if path:
            self._load_path(path)

    def _load_path(self, path: str) -> None:
        doc, problems = load_requirements(path)
        self.doc = doc
        self.path = path
        self.path_var.set(portable_path(path))
        self.project_var.set(str(doc.get("project_name") or ""))
        self.desc_var.set(str(doc.get("description") or ""))
        self.assets_tab.refresh()
        self.formats_tab.refresh()
        if detect_json_kind(path) == "combined":
            set_active_project_requirements(path)
        msg = (f"Loaded: {len(asset_ids(doc))} asset types, "
               f"{len(format_ids(doc))} formats")
        if problems:
            msg += f" · {len(problems)} warning(s): {problems[0][:60]}"
        self._set_status(msg)

    def _sync_meta(self) -> None:
        self.doc["project_name"] = self.project_var.get().strip()
        self.doc["description"] = self.desc_var.get().strip()

    def _autosave(self) -> None:
        """Write-through: keep the JSON file in sync with GUI edits."""
        if not self.path:
            return
        self._sync_meta()
        try:
            save_requirements(self.path, self.doc)
        except OSError as exc:
            self._set_status(f"Cannot save: {exc}")

    def _save(self) -> None:
        if not self.path:
            self._save_as()
            return
        self._sync_meta()
        try:
            save_requirements(self.path, self.doc)
        except OSError as exc:
            self._set_status(f"Cannot save: {exc}")
            return
        if detect_json_kind(self.path) == "combined":
            set_active_project_requirements(self.path)
        problems = validate_requirements(self.doc)
        msg = f"Saved: {self.path}"
        if problems:
            msg += f" · {len(problems)} warning(s): {problems[0][:60]}"
        self._set_status(msg)

    def _save_as(self) -> None:
        path = filedialog.asksaveasfilename(
            title="Save project requirements", defaultextension=".json",
            initialdir=str(config_path().parent),
            filetypes=[("JSON", "*.json")],
            initialfile="configproject.confproject.json")
        if not path:
            return
        self.path = path
        self.path_var.set(portable_path(path))
        self._save()

    def close(self) -> None:
        """Release the modal grab, destroy, notify the main window."""
        self._autosave()
        try:
            self.grab_release()
        except Exception:
            pass
        if callable(self._on_close):
            self._on_close()
        self.destroy()
