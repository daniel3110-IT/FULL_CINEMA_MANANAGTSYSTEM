"""Output tab of the Config dialog — output dir + project config load/unload.

Paths are shown and stored RELATIVE to the toolbox folder (e.g.
``config/configproject.confproject.json``) — never machine-specific
``/home/...`` paths, because the repo location differs per dev/test/prod
environment.
"""

from __future__ import annotations

import os
import tkinter as tk
from tkinter import filedialog, ttk
from typing import Any

from ...config_manager import (
    DEFAULT_SCHEMA_PATH,
    get_project_schema,
    set_project_schema,
)
from ...config_store import (
    config_path,
    get_active_project_config,
    get_output_dir,
    portable_path,
    set_active_project_config,
    set_output_dir,
)
from ..theme import SPACING


class OutputTab(ttk.Frame):
    """Output directory defaults + the single active project config (load/unload).

    All project data (requirements, presets, manifest) lives in ONE combined
    JSON file — see ``config/configproject.confproject.json``.
    """

    def __init__(self, parent: Any,
                 on_requirements: Any = None) -> None:
        super().__init__(parent, padding=SPACING["pad"])
        self._on_requirements = on_requirements
        self.out_var = tk.StringVar(value=portable_path(get_output_dir()))
        self.config_var = tk.StringVar(
            value=portable_path(get_active_project_config()))

        ttk.Label(self, text="Default output directory (standalone output/ "
                             "subfolder — relative, e.g. output)",
                  style="Muted.TLabel").pack(
            anchor="w", pady=(SPACING["pad"], 0))
        row = ttk.Frame(self)
        row.pack(fill="x", pady=(2, SPACING["pad"]))
        ttk.Entry(row, textvariable=self.out_var).pack(
            side="left", fill="x", expand=True)
        ttk.Button(row, text="Browse…", command=self._browse_out).pack(
            side="left", padx=(SPACING["pad_sm"], 0))
        ttk.Button(row, text="Save", command=self._save_out).pack(
            side="left", padx=(SPACING["pad_sm"], 0))

        ttk.Label(self, text="Project config — configproject.confproject.json "
                             "(requirements + presets + manifest in ONE file · load / unload)",
                  style="Muted.TLabel").pack(anchor="w")
        row2 = ttk.Frame(self)
        row2.pack(fill="x", pady=(2, SPACING["pad"]))
        ttk.Entry(row2, textvariable=self.config_var).pack(
            side="left", fill="x", expand=True)
        ttk.Button(row2, text="Browse…", command=self._browse_config).pack(
            side="left", padx=(SPACING["pad_sm"], 0))
        ttk.Button(row2, text="Load", command=self._save_config).pack(
            side="left", padx=(SPACING["pad_sm"], 0))
        ttk.Button(row2, text="Unload", command=self._unload_config).pack(
            side="left", padx=(SPACING["pad_sm"], 0))

        ttk.Label(self, text="Project schema — configproject.schema.json "
                             "(validates the project config; empty = default)",
                  style="Muted.TLabel").pack(anchor="w")
        row3 = ttk.Frame(self)
        row3.pack(fill="x", pady=(2, SPACING["pad"]))
        self.schema_var = tk.StringVar(value=self._effective_schema())
        ttk.Entry(row3, textvariable=self.schema_var).pack(
            side="left", fill="x", expand=True)
        ttk.Button(row3, text="Browse…", command=self._browse_schema).pack(
            side="left", padx=(SPACING["pad_sm"], 0))
        ttk.Button(row3, text="Save", command=self._save_schema).pack(
            side="left", padx=(SPACING["pad_sm"], 0))

        req_row = ttk.Frame(self)
        req_row.pack(fill="x", pady=(0, SPACING["pad_sm"]))
        ttk.Button(req_row, text="Project Requirements… (asset types / file formats)",
                   command=self._open_requirements,
                   state="normal" if on_requirements else "disabled").pack(side="left")

        ttk.Label(self, text="Paths are stored relative to the toolbox folder "
                             "(e.g. config/configproject.confproject.json) — no "
                             "machine-specific /home/... paths.",
                  style="Muted.TLabel").pack(anchor="w")
        ttk.Label(self, text="The main window reloads / unloads the project "
                             "config when this dialog closes.",
                  style="Muted.TLabel").pack(anchor="w")
        self.usage_label = ttk.Label(self, text="", style="Muted.TLabel")
        self.usage_label.pack(anchor="w", pady=(SPACING["pad_sm"], 0))
        self.status = ttk.Label(self, text="", style="Muted.TLabel")
        self.status.pack(anchor="w", pady=(SPACING["pad_sm"], 0))
        self._refresh_usage()

    def _browse_out(self) -> None:
        chosen = filedialog.askdirectory(initialdir=self.out_var.get() or None)
        if chosen:
            self.out_var.set(portable_path(chosen))

    def _browse_config(self) -> None:
        chosen = filedialog.askopenfilename(
            initialdir=str(config_path().parent),
            filetypes=[("JSON", "*.json")],
            title="Select project config file")
        if chosen:
            self.config_var.set(portable_path(chosen))

    def _browse_schema(self) -> None:
        chosen = filedialog.askopenfilename(
            initialdir=str(config_path().parent),
            filetypes=[("JSON", "*.json")],
            title="Select project schema file")
        if chosen:
            self.schema_var.set(portable_path(chosen))

    def _save_out(self) -> None:
        set_output_dir(self.out_var.get().strip())
        self.out_var.set(portable_path(get_output_dir()))
        self.status.configure(text="Output directory saved (portable path).")

    def _save_config(self) -> None:
        set_active_project_config(self.config_var.get().strip())
        self.config_var.set(portable_path(get_active_project_config()))
        self._refresh_usage()
        self.status.configure(
            text="Project config loaded — applies when this dialog closes.")

    def _unload_config(self) -> None:
        set_active_project_config("")
        self.config_var.set("")
        self._refresh_usage()
        self.status.configure(
            text="Project config unloaded — nothing is loaded until Load.")

    def _save_schema(self) -> None:
        set_project_schema(self.schema_var.get().strip())
        self.schema_var.set(self._effective_schema())
        self._refresh_usage()
        self.status.configure(
            text="Schema file saved — the project config is re-validated on close.")

    def _open_requirements(self) -> None:
        cb = self._on_requirements
        if callable(cb):
            cb()

    # --- what is actually read ---------------------------------------------------
    @staticmethod
    def _effective_schema() -> str:
        """Portable path of the schema in use (default when unset)."""
        return portable_path(get_project_schema()) or portable_path(str(DEFAULT_SCHEMA_PATH))

    def _refresh_usage(self) -> None:
        """Show which files are read: project config + schema, with ✓/✗."""
        cfg = get_active_project_config()
        schema = get_project_schema() or str(DEFAULT_SCHEMA_PATH)
        cfg_txt = (f"{portable_path(cfg)} {'✓' if os.path.isfile(cfg) else '✗'}"
                   if cfg else "(none loaded)")
        self.usage_label.configure(
            text=f"In use → project config: {cfg_txt}  ·  schema: "
                 f"{portable_path(schema)} {'✓' if os.path.isfile(schema) else '✗'}")
