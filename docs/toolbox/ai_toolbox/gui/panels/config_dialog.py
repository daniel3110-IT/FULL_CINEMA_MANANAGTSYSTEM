"""Modal Config dialog (File -> Config) — minimal provider, key & model setup.

* Provider — dropdown menu of all providers, easily extendable by adding a
  new entry (name + endpoint) below.
* API key — manual entry in a masked field, stored only in the OS keyring
  (values never displayed, printed or logged).
* Tabs: "Providers & Keys" and "Output & Presets".

The model ID is entered manually in the Generation workspace; the provider
selected in this dropdown is the active provider used for generation.
"""

from __future__ import annotations

import tkinter as tk
from tkinter import ttk
from typing import Any, Callable

from ..icon_manager import apply_window_icon
from ..theme import SPACING
from .config_defaults_tab import DefaultsTab
from .config_output_tab import OutputTab
from ...config_store import (
    add_custom_provider,
    get_active_provider,
    get_custom_providers,
    remove_custom_provider,
    set_active_provider,
)
from ...providers import get_provider_def, list_available_providers
from ...secrets import (
    key_status,
    keyring_backend_name,
    migrate_legacy_secrets,
    remove_api_key,
    set_api_key,
)


class ProvidersTab(ttk.Frame):
    """Provider dropdown + masked keyring key input + add-new-provider form."""

    def __init__(self, parent: Any) -> None:
        super().__init__(parent, padding=SPACING["pad"])
        self._providers: list[str] = []
        self._labels: list[str] = []
        self._build()
        self._refresh(select=get_active_provider())

    def _build(self) -> None:
        ttk.Label(self, text="Provider", style="Muted.TLabel").pack(anchor="w")
        self.provider_var = tk.StringVar()
        self.provider_box = ttk.Combobox(self, textvariable=self.provider_var,
                                         state="readonly")
        self.provider_box.pack(fill="x", pady=(2, SPACING["pad"]))
        self.provider_box.bind("<<ComboboxSelected>>",
                               lambda _e: self._on_select())

        ttk.Label(self, text="API Key (masked — saved to system keyring)",
                  style="Muted.TLabel").pack(anchor="w")
        key_row = ttk.Frame(self)
        key_row.pack(fill="x", pady=(2, SPACING["pad_sm"]))
        self.key_var = tk.StringVar()
        self.key_entry = ttk.Entry(key_row, textvariable=self.key_var, show="*")
        self.key_entry.pack(side="left", fill="x", expand=True)
        ttk.Button(key_row, text="Save to System Keyring",
                   command=self._save_key).pack(side="left",
                                                padx=(SPACING["pad_sm"], 0))
        ttk.Button(key_row, text="Remove Key",
                   command=self._remove_key).pack(side="left",
                                                  padx=(SPACING["pad_sm"], 0))

        self.key_status_label = ttk.Label(self, text="", style="Muted.TLabel")
        self.key_status_label.pack(anchor="w")
        ttk.Label(self, text=f"Keyring backend: {keyring_backend_name()}",
                  style="Muted.TLabel").pack(anchor="w")

        add = ttk.LabelFrame(self,
                             text="Add new provider (extend the dropdown)")
        add.pack(fill="x", pady=(SPACING["pad"], 0))
        self.name_var, self.endpoint_var = tk.StringVar(), tk.StringVar()
        for i, (label, var) in enumerate((
            ("Name", self.name_var), ("Endpoint URL", self.endpoint_var),
        )):
            ttk.Label(add, text=label, style="Muted.TLabel").grid(
                row=i, column=0, sticky="w", padx=SPACING["pad_sm"], pady=2)
            ttk.Entry(add, textvariable=var).grid(
                row=i, column=1, sticky="ew", padx=SPACING["pad_sm"], pady=2)
        add.columnconfigure(1, weight=1)
        btn_row = ttk.Frame(add)
        btn_row.grid(row=2, column=0, columnspan=2, sticky="w",
                     padx=SPACING["pad_sm"], pady=SPACING["pad_sm"])
        ttk.Button(btn_row, text="Add Provider",
                   command=self._add_provider).pack(side="left")
        ttk.Button(btn_row, text="Remove Custom Provider",
                   command=self._remove_custom).pack(
            side="left", padx=(SPACING["pad_sm"], 0))

    # --- provider selection ----------------------------------------------------
    def _refresh(self, select: str = "") -> None:
        self._providers, self._labels = [], []
        for pid in list_available_providers():
            pdef = get_provider_def(pid)
            if pdef is None:
                continue
            self._providers.append(pid)
            self._labels.append(f"{pdef.label} ({pid})")
        self.provider_box.configure(values=self._labels)
        target = select if select in self._providers else (
            self._providers[0] if self._providers else "")
        if target:
            self.provider_var.set(self._labels[self._providers.index(target)])
            set_active_provider(target)
        self._refresh_detail()

    def _selected_id(self) -> str:
        label = self.provider_var.get()
        if label.endswith(")") and "(" in label:
            candidate = label.rsplit("(", 1)[1].rstrip(")")
            if candidate in self._providers:
                return candidate
        return self._providers[0] if self._providers else ""

    def _on_select(self) -> None:
        pid = self._selected_id()
        if pid:
            set_active_provider(pid)
        self._refresh_detail()

    def _refresh_detail(self) -> None:
        pid = self._selected_id()
        pdef = get_provider_def(pid) if pid else None
        if pdef is None:
            self.key_status_label.configure(text="")
            return
        self.key_status_label.configure(
            text=f"Key status: {key_status(pid, requires_key=pdef.requires_key)}"
                 f"  ·  {pdef.endpoint}")

    # --- key handling -------------------------------------------------------------
    def _save_key(self) -> None:
        pid = self._selected_id()
        if not pid or not self.key_var.get().strip():
            return
        try:
            set_api_key(pid, self.key_var.get().strip())
        except (RuntimeError, ValueError) as exc:
            self.key_status_label.configure(text=f"Cannot save: {exc}")
            return
        self.key_var.set("")
        self._refresh_detail()

    def _remove_key(self) -> None:
        pid = self._selected_id()
        if pid:
            remove_api_key(pid)
            self._refresh_detail()

    # --- extend provider list ------------------------------------------------------
    def _add_provider(self) -> None:
        name = self.name_var.get().strip()
        endpoint = self.endpoint_var.get().strip()
        if not name or not endpoint:
            return
        add_custom_provider(name, endpoint, ["default"])
        self.name_var.set("")
        self.endpoint_var.set("")
        self._refresh(select=name)

    def _remove_custom(self) -> None:
        pid = self._selected_id()
        if pid and pid in get_custom_providers():
            remove_custom_provider(pid)
            self._refresh()


class ConfigDialog(tk.Toplevel):
    """Modal settings window opened via File -> Config."""

    def __init__(self, parent: Any,
                 on_close: Callable[[], None] | None = None,
                 on_requirements: Callable[[], None] | None = None) -> None:
        super().__init__(parent)
        self._on_close = on_close
        self.title("Config — AI Toolbox")
        self.geometry("820x520")
        self.minsize(720, 460)
        migrate_legacy_secrets()
        apply_window_icon(self, "ai-toolbox")
        try:
            self.transient(parent)
        except Exception:
            pass

        notebook = ttk.Notebook(self)
        notebook.pack(fill="both", expand=True, padx=SPACING["pad"],
                      pady=SPACING["pad"])
        self.providers_tab = ProvidersTab(notebook)
        notebook.add(self.providers_tab, text="Providers & Keys")
        notebook.add(OutputTab(notebook, on_requirements=on_requirements),
                     text="Output")
        notebook.add(DefaultsTab(notebook), text="Defaults & Budget")

        footer = ttk.Frame(self)
        footer.pack(fill="x", padx=SPACING["pad"], pady=(0, SPACING["pad"]))
        ttk.Button(footer, text="Close", command=self.close).pack(side="right")

        self.protocol("WM_DELETE_WINDOW", self.close)
        try:
            self.grab_set()
        except Exception:
            pass

    def close(self) -> None:
        """Release the modal grab, destroy, notify the main window."""
        try:
            self.grab_release()
        except Exception:
            pass
        if callable(self._on_close):
            self._on_close()
        self.destroy()
