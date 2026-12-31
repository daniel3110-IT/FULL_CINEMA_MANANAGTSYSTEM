"""CTkTabview core tabs: Basis & Presets, Modelle (+ Tab 3/4 mixins)."""

from __future__ import annotations

import json
import tkinter as tk
from tkinter import BooleanVar, StringVar
from typing import Any

import customtkinter as ctk

from .tabs_advanced import AdvancedTabMixin
from .tabs_base import (ASSET_TYPES, CAPABILITY_CHIPS, MEDIA_LABELS, OUTPUT_DIR,
                        SLOTS_PATH, _label, ensure_var)
from .tabs_media import MediaTabMixin
from .tabs_presets import PresetsTabMixin

DEFAULT_PROJECT_FILE = "config/configproject.confproject.json"
DEFAULT_SCHEMA_FILE = "config/configproject.schema.json"


def _default_project_text() -> str:
    """Active project config (portable) or the bundled confproject default."""
    try:
        from ..config_store import get_active_project_config, portable_path
        return portable_path(get_active_project_config()) or DEFAULT_PROJECT_FILE
    except Exception:
        return DEFAULT_PROJECT_FILE


def _default_schema_text() -> str:
    """Configured project schema (portable) or configproject.schema.json."""
    try:
        from ..config_manager import get_project_schema
        from ..config_store import portable_path
        return portable_path(get_project_schema()) or DEFAULT_SCHEMA_FILE
    except Exception:
        return DEFAULT_SCHEMA_FILE


class ControlsTabs(PresetsTabMixin, MediaTabMixin, AdvancedTabMixin):
    """Owns the five CTkTabview tabs and exposes state helpers to the window."""

    def __init__(self, tabview: Any, state: dict[str, Any],
                 callbacks: dict[str, Any]):
        self.tv = tabview
        self.state = state
        self.cb = callbacks
        self.state.setdefault("refs", [])
        self.state.setdefault("first_frame", "")
        self.state.setdefault("last_frame", "")
        self.state.setdefault("ref_media", [])
        self.tv.add("Basis & Presets")
        self.tv.add("Modelle")
        self.tv.add("Medien-Inputs")
        self.tv.add("Advanced")
        self.tv.add("Presets")
        self._built_tabs: set[str] = set()
        self.state["_built_tabs"] = self._built_tabs
        self._build_basic()
        self._built_tabs.add("Basis & Presets")

    _TAB_BUILDERS = {
        "Modelle": "_build_models",
        "Medien-Inputs": "_build_media",
        "Advanced": "_build_advanced",
        "Presets": "_build_presets",
    }

    def ensure_tab(self, name: str) -> None:
        """Build a deferred tab on first use (lazy startup, Rev. 118 perf)."""
        if name in self._built_tabs or name not in self._TAB_BUILDERS:
            return
        self._built_tabs.add(name)
        getattr(self, self._TAB_BUILDERS[name])()
        if name == "Medien-Inputs":
            self.refresh_media_sections()

    # ------------------------------------------------------- Tab 1: Basis
    def _build_basic(self) -> None:
        tab = self.tv.tab("Basis & Presets")
        tab.grid_columnconfigure(1, weight=1)
        media_var = ensure_var(self.state, "v_media_type", default="Image")
        ctk.CTkOptionMenu(tab, values=MEDIA_LABELS, variable=media_var,
                          command=lambda _v: self._on_media_type()
                          ).grid(row=0, column=1, sticky="ew", padx=(8, 0), pady=4)
        _label(tab, "Media Type").grid(row=0, column=0, sticky="w", pady=4)
        provider_row = ctk.CTkFrame(tab, fg_color="transparent")
        provider_row.grid(row=1, column=0, columnspan=2, sticky="ew", pady=4)
        provider_row.grid_columnconfigure(0, weight=1)
        ctk.CTkEntry(provider_row, state="readonly",
                     placeholder_text="Provider: OpenRouter"
                     ).grid(row=0, column=0, sticky="ew")
        ctk.CTkButton(provider_row, text="Config...", width=90,
                      fg_color="transparent", border_width=1,
                      command=lambda: self.cb.get("open_config", lambda: None)()
                      ).grid(row=0, column=1, padx=(8, 0))
        ctk.CTkOptionMenu(tab, values=ASSET_TYPES,
                          variable=ensure_var(self.state, "v_asset_type",
                                              default="Poster")
                          ).grid(row=2, column=1, sticky="ew", padx=(8, 0), pady=4)
        _label(tab, "Asset Type (project requirements)").grid(
            row=2, column=0, sticky="w", pady=4)
        preset_row = ctk.CTkFrame(tab, fg_color="transparent")
        preset_row.grid(row=3, column=0, columnspan=2, sticky="ew", pady=4)
        preset_row.grid_columnconfigure(0, weight=1)
        ctk.CTkEntry(preset_row,
                     textvariable=ensure_var(self.state, "v_project_file",
                                             default=_default_project_text())
                     ).grid(row=0, column=0, sticky="ew")
        ctk.CTkButton(preset_row, text="Change...", width=90,
                      fg_color="transparent", border_width=1,
                      command=lambda: self.cb.get("choose_project", lambda: None)()
                      ).grid(row=0, column=1, padx=(8, 0))
        _label(tab, "Projekt-Datei (configproject.confproject.json)").grid(
            row=4, column=0, columnspan=2, sticky="w")
        schema_row = ctk.CTkFrame(tab, fg_color="transparent")
        schema_row.grid(row=5, column=0, columnspan=2, sticky="ew", pady=4)
        schema_row.grid_columnconfigure(0, weight=1)
        ctk.CTkEntry(schema_row,
                     textvariable=ensure_var(self.state, "v_schema_file",
                                             default=_default_schema_text())
                     ).grid(row=0, column=0, sticky="ew")
        ctk.CTkButton(schema_row, text="Change...", width=90,
                      fg_color="transparent", border_width=1,
                      command=lambda: self.cb.get("choose_schema", lambda: None)()
                      ).grid(row=0, column=1, padx=(8, 0))
        ctk.CTkButton(schema_row, text="Prüfen", width=70,
                      fg_color="transparent", border_width=1,
                      command=lambda: self.cb.get("validate_project",
                                                  lambda: None)()
                      ).grid(row=0, column=2, padx=(4, 0))
        _label(tab, "Projekt-Schema (configproject.schema.json)").grid(
            row=6, column=0, columnspan=2, sticky="w")
        self.schema_status = ctk.CTkLabel(
            tab, anchor="w", justify="left", wraplength=520,
            text="Validierung: noch nicht geprüft",
            text_color=("gray40", "gray60"))
        self.schema_status.grid(row=7, column=0, columnspan=2, sticky="ew",
                                pady=(2, 4))
        ctk.CTkLabel(tab, anchor="w", justify="left", wraplength=520,
                     text="CINEHAUS Studio: Text-to-Image, Multi-Referenz-Editing mit "
                          "Markup, Video mit Start-/Endbild und Video-zu-Video.",
                     text_color=("gray40", "gray60")
                     ).grid(row=8, column=0, columnspan=2, sticky="ew", pady=(8, 4))

    def _on_media_type(self) -> None:
        self.refresh_media_sections()
        sync = self.cb.get("sync_mode_switch")
        if callable(sync):
            sync()
        callback = self.cb.get("on_state_change")
        if callable(callback):
            callback()

    def set_media_type(self, label: str) -> None:
        """Programmatically switch the media type (used by preview edit actions)."""
        ensure_var(self.state, "v_media_type").set(label)
        self._on_media_type()

    def current_model(self) -> str:
        """Model id from the entry var or the first enabled Modelle slot (#1…)."""
        model = str(ensure_var(self.state, "v_model").get() or "").strip()
        if model:
            return model
        for widget in getattr(self, "slot_widgets", []):
            if widget["on"].get():
                candidate = str(widget["model"].get() or "").strip()
                if candidate:
                    return candidate
        return ""

    # ------------------------------------------------------ Tab 2: Modelle
    def _build_models(self) -> None:
        tab = self.tv.tab("Modelle")
        tab.grid_columnconfigure(0, weight=1)
        tab.grid_rowconfigure(0, weight=1)
        # Native tk rows instead of CTk widgets: first draw ~10x faster.
        scroll = ctk.CTkScrollableFrame(tab, height=170, fg_color="#141A22")
        scroll.grid(row=0, column=0, sticky="nsew")
        scroll.grid_columnconfigure(1, weight=1)
        saved = self._load_slots()
        self.slot_widgets: list[dict[str, Any]] = []
        for idx in range(10):
            entry = saved[idx] if idx < len(saved) else {}
            on_var = BooleanVar(value=bool(entry.get("on", idx == 0)))
            model_var = StringVar(value=str(entry.get("model") or ""))
            tk.Checkbutton(scroll, text=f"#{idx + 1}", variable=on_var,
                           bg="#141A22", fg="#E5E7EB", selectcolor="#1E2733",
                           activebackground="#141A22",
                           activeforeground="#E5E7EB", highlightthickness=0,
                           bd=0, anchor="w", width=4
                           ).grid(row=idx, column=0, sticky="w", padx=(4, 6))
            tk.Entry(scroll, textvariable=model_var, bg="#1B2430",
                     fg="#E5E7EB", insertbackground="#E5E7EB", relief="flat",
                     highlightthickness=1, highlightbackground="#3A4350",
                     highlightcolor="#C83E3B"
                     ).grid(row=idx, column=1, sticky="ew", pady=2)
            tk.Label(scroll, text="OpenRouter · Bild·Video", anchor="w",
                     bg="#141A22", fg="#8A94A6"
                     ).grid(row=idx, column=2, columnspan=2, sticky="w",
                             padx=(6, 4))
            self.slot_widgets.append({"on": on_var, "model": model_var,
                                      "row": idx})
        tk.Label(scroll, text="Modell-ID manuell eintragen (OpenRouter) · leer = nicht gesetzt",
                 anchor="w", bg="#141A22", fg="#8A94A6"
                 ).grid(row=10, column=0, columnspan=4, sticky="w", padx=(4, 0),
                         pady=(4, 2))
        chips_row = tk.Frame(tab, bg="#141A22")
        chips_row.grid(row=1, column=0, sticky="ew", pady=(6, 0))
        for idx, chip in enumerate(CAPABILITY_CHIPS):
            chips_row.grid_columnconfigure(idx % 5, weight=1)
            tk.Checkbutton(chips_row, text=chip, bg="#141A22", fg="#E5E7EB",
                           selectcolor="#1E2733",
                           activebackground="#141A22",
                           activeforeground="#E5E7EB", highlightthickness=0,
                           bd=0, anchor="w"
                           ).grid(row=idx // 5, column=idx % 5, sticky="w")
        btn_row = ctk.CTkFrame(tab, fg_color="transparent")
        btn_row.grid(row=2, column=0, sticky="ew", pady=(6, 0))
        btn_row.grid_columnconfigure(1, weight=1)
        ctk.CTkButton(btn_row, text="Save slots", width=110,
                      command=self.save_slots).grid(row=0, column=0, sticky="w")
        self.slots_status = ctk.CTkLabel(btn_row, text="", anchor="e",
                                         text_color=("gray40", "gray60"))
        self.slots_status.grid(row=0, column=1, sticky="e")

    def _load_slots(self) -> list[dict[str, Any]]:
        try:
            data = json.loads(SLOTS_PATH.read_text(encoding="utf-8"))
            return data if isinstance(data, list) else []
        except (OSError, ValueError):
            return []

    def save_slots(self) -> None:
        payload = [{"on": bool(w["on"].get()), "model": w["model"].get().strip(),
                    "provider": "OpenRouter"} for w in self.slot_widgets]
        try:
            OUTPUT_DIR.mkdir(parents=True, exist_ok=True)
            SLOTS_PATH.write_text(json.dumps(payload, indent=2), encoding="utf-8")
        except OSError as exc:
            self.slots_status.configure(text=f"Speichern fehlgeschlagen: {exc}")
            return
        first_on = next((s["model"] for s in payload if s["on"] and s["model"]), "")
        if first_on:
            ensure_var(self.state, "v_model").set(first_on)
        self.slots_status.configure(text=f"{len(payload)} Slots gespeichert.")
