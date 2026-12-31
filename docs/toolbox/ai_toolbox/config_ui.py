"""Configuration Settings Popup — keyring-based API key & provider management.

Launch: ``python -m docs.toolbox.ai_toolbox config-ui``

API keys are stored ONLY in the OS native keyring (see ``secrets.py``);
inputs are masked password fields and a key value is never printed or logged.
Falls back to a masked console prompt (getpass) when no display is available.
"""

from __future__ import annotations

import sys
from typing import Any

from .config_store import (
    add_custom_provider,
    get_budget_caps,
    get_custom_providers,
    remove_custom_provider,
    set_budget_cap,
)
from .providers import BUILTIN_PROVIDERS, list_available_providers
from .secrets import (
    fallback_path,
    key_status,
    keyring_available,
    keyring_backend_name,
    keyring_diagnosis,
    keyring_install_hint,
    migrate_legacy_secrets,
    remove_api_key,
    set_api_key,
)


def _has_display() -> bool:
    if sys.platform.startswith("linux"):
        import os

        return bool(os.environ.get("DISPLAY") or os.environ.get("WAYLAND_DISPLAY"))
    return True


def launch_config_ui() -> int:
    """Open the tkinter popup, or the console fallback when headless."""
    migrate_legacy_secrets()
    if not _has_display():
        return _console_config_ui()
    try:
        import tkinter as tk  # type: ignore
    except Exception:
        return _console_config_ui()
    return _tk_config_ui(tk)


def _tk_config_ui(tk: Any) -> int:
    """Tkinter Configuration Settings Popup with 3 tabs."""
    root = tk.Tk(className="ai-toolbox-config")
    root.title("AI Toolbox — Config Settings")
    root.geometry("720x520")
    notebook = _build_tabs(tk, root)
    notebook.pack(fill="both", expand=True, padx=8, pady=8)
    tk.Button(root, text="Close", command=root.destroy).pack(pady=6)
    root.mainloop()
    return 0


def _build_tabs(tk: Any, parent: Any) -> Any:
    from tkinter import ttk

    tabs = ttk.Notebook(parent)
    tabs.add(_providers_tab(tk, tabs), text="Providers & Keys")
    tabs.add(_custom_providers_tab(tk, tabs), text="Custom Providers")
    tabs.add(_budget_tab(tk, tabs), text="Budget Caps")
    return tabs


def _providers_tab(tk: Any, parent: Any) -> Any:
    from tkinter import ttk

    frame = ttk.Frame(parent)
    providers = list_available_providers()
    sel_var = tk.StringVar(value=providers[0] if providers else "openrouter")
    ttk.Label(frame, text="Provider:").grid(row=0, column=0, sticky="w", padx=6, pady=4)
    box = ttk.Combobox(frame, textvariable=sel_var, values=providers, state="readonly")
    box.grid(row=0, column=1, sticky="ew", padx=6, pady=4)
    key_var = tk.StringVar(value="")
    ttk.Label(frame, text="API Key:").grid(row=1, column=0, sticky="w", padx=6, pady=4)
    entry = ttk.Entry(frame, textvariable=key_var, show="*", width=50)
    entry.grid(row=1, column=1, sticky="ew", padx=6, pady=4)

    status_var = tk.StringVar(value="")

    def _refresh() -> None:
        p = sel_var.get()
        requires = p not in BUILTIN_PROVIDERS or BUILTIN_PROVIDERS[p].requires_key
        status_var.set("Keyring status: " + key_status(p, requires_key=requires))

    def _save() -> None:
        p = sel_var.get()
        if key_var.get().strip():
            try:
                set_api_key(p, key_var.get().strip())
            except (RuntimeError, ValueError) as exc:
                status_var.set(f"Cannot save: {exc}")
                return
            key_var.set("")
            _refresh()

    def _clear() -> None:
        remove_api_key(sel_var.get())
        _refresh()

    box.bind("<<ComboboxSelected>>", lambda _e: _refresh())
    ttk.Label(frame, textvariable=status_var).grid(row=2, column=1, sticky="w", padx=6)
    ttk.Button(frame, text="Save to System Keyring", command=_save).grid(
        row=3, column=1, sticky="w", padx=6, pady=6)
    ttk.Button(frame, text="Remove Key", command=_clear).grid(row=3, column=2, sticky="w", padx=6)
    if keyring_available():
        keyring_text = f"Keyring backend: {keyring_backend_name()}"
    else:
        keyring_text = (f"⚠ OS keyring unavailable — {keyring_diagnosis()}.\n"
                        f"Fix: {keyring_install_hint()}")
    ttk.Label(frame, text=keyring_text, wraplength=620, justify="left").grid(
        row=4, column=1, sticky="w", padx=6)
    frame.columnconfigure(1, weight=1)
    _refresh()
    return frame


def _custom_providers_tab(tk: Any, parent: Any) -> Any:
    from tkinter import ttk

    frame = ttk.Frame(parent)
    name_var, endpoint_var, models_var = tk.StringVar(), tk.StringVar(), tk.StringVar()
    rows = [("Name:", name_var), ("Endpoint URL:", endpoint_var), ("Models (comma):", models_var)]
    for i, (label, var) in enumerate(rows):
        ttk.Label(frame, text=label).grid(row=i, column=0, sticky="w", padx=6, pady=3)
        ttk.Entry(frame, textvariable=var, width=50).grid(row=i, column=1, sticky="ew", padx=6)
    listbox = tk.Listbox(frame, height=8)
    listbox.grid(row=4, column=0, columnspan=2, sticky="nsew", padx=6, pady=6)

    def _refresh() -> None:
        listbox.delete(0, "end")
        for name, meta in get_custom_providers().items():
            listbox.insert("end", f"{name} -> {meta.get('endpoint', '')}")

    def _add() -> None:
        name = name_var.get().strip()
        endpoint = endpoint_var.get().strip()
        models = [m.strip() for m in models_var.get().split(",") if m.strip()]
        if name and endpoint and models:
            add_custom_provider(name, endpoint, models)
            name_var.set("")
            endpoint_var.set("")
            models_var.set("")
            _refresh()

    def _remove() -> None:
        sel = listbox.curselection()
        if sel:
            remove_custom_provider(listbox.get(sel[0]).split(" -> ")[0])
            _refresh()

    ttk.Button(frame, text="Add", command=_add).grid(row=5, column=0, sticky="w", padx=6, pady=4)
    ttk.Button(frame, text="Remove Selected", command=_remove).grid(
        row=5, column=1, sticky="w", padx=6)
    frame.columnconfigure(1, weight=1)
    frame.rowconfigure(4, weight=1)
    _refresh()
    return frame


def _budget_tab(tk: Any, parent: Any) -> Any:
    from tkinter import ttk

    frame = ttk.Frame(parent)
    caps = get_budget_caps()
    providers = list_available_providers()
    daily_vars: dict[str, Any] = {}
    monthly_vars: dict[str, Any] = {}
    ttk.Label(frame, text="Provider").grid(row=0, column=0, padx=6, pady=3)
    ttk.Label(frame, text="Daily $").grid(row=0, column=1, padx=6)
    ttk.Label(frame, text="Monthly $").grid(row=0, column=2, padx=6)
    for i, p in enumerate(providers, start=1):
        d = tk.StringVar(value=str(caps["daily"].get(p, "") or ""))
        m = tk.StringVar(value=str(caps["monthly"].get(p, "") or ""))
        daily_vars[p], monthly_vars[p] = d, m
        ttk.Label(frame, text=p).grid(row=i, column=0, sticky="w", padx=6)
        ttk.Entry(frame, textvariable=d, width=10).grid(row=i, column=1, padx=6)
        ttk.Entry(frame, textvariable=m, width=10).grid(row=i, column=2, padx=6)

    def _save() -> None:
        for p in providers:
            if daily_vars[p].get().strip():
                set_budget_cap("daily", p, float(daily_vars[p].get()))
            if monthly_vars[p].get().strip():
                set_budget_cap("monthly", p, float(monthly_vars[p].get()))

    ttk.Button(frame, text="Save Caps", command=_save).grid(
        row=len(providers) + 1, column=1, sticky="w", padx=6, pady=8)
    return frame


def _console_config_ui() -> int:
    """Headless fallback: masked key prompt stored in the OS keyring."""
    import getpass

    print("AI Toolbox Config (console mode — no display detected)")
    print("Keyring backend:", keyring_backend_name())
    if not keyring_available():
        print(f"  ⚠ OS keyring unavailable — {keyring_diagnosis()}.")
        print(f"  Fix: {keyring_install_hint()}")
        print(f"  Fallback active: keys are saved to {fallback_path()}")
    print("Available providers:", ", ".join(list_available_providers()) or "(none)")
    try:
        provider = input("Provider id: ").strip().lower()
        key = getpass.getpass("API key (masked input, empty to skip): ").strip()
    except (EOFError, KeyboardInterrupt):
        return 1
    if provider and key:
        try:
            set_api_key(provider, key)
        except (RuntimeError, ValueError) as exc:
            print(f"Cannot save: {exc}")
            return 1
        print(f"Saved key for {provider} to the system keyring ({key_status(provider)}).")
    else:
        print("Nothing changed.")
    return 0
