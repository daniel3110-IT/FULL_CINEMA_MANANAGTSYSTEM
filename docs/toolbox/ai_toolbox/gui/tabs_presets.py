"""CTkTabview "Presets" tab: browse, search and apply creative presets.

Same catalogue as the CLI ``presets`` command (65 camera moves, 43 effects,
9 image actions): filter by kind, search, select a row (tk.Listbox — fast,
no per-row CTk widgets), apply via button or double-click; random pick and
reset.
"""

from __future__ import annotations

import random
import tkinter as tk

import customtkinter as ctk

from ..creative_prompts import filter_presets
from .tabs_base import ensure_var

KIND_LABELS = ["Kamera", "Effekt", "Bild-Aktion"]
KIND_BY_LABEL = {"Kamera": "camera", "Effekt": "effect", "Bild-Aktion": "action"}
NONE_VALUES = {"camera": "Kein Preset", "effect": "Kein Preset",
               "action": "Keine Aktion"}
STATE_KEYS = {"camera": "v_camera", "effect": "v_effect",
              "action": "v_image_action"}


class PresetsTabMixin:
    """Builds the "Presets" tab and applies presets to the shared UI state."""

    def _build_presets(self) -> None:
        tab = self.tv.tab("Presets")
        tab.grid_columnconfigure(0, weight=1)
        tab.grid_rowconfigure(3, weight=1)
        bar = ctk.CTkFrame(tab, fg_color="transparent")
        bar.grid(row=0, column=0, sticky="ew", pady=(0, 4))
        bar.grid_columnconfigure(2, weight=1)
        self.preset_kind = ctk.CTkSegmentedButton(
            bar, values=KIND_LABELS, command=lambda _v: self.refresh_presets())
        self.preset_kind.set("Kamera")
        self.preset_kind.grid(row=0, column=0)
        self.preset_search = ctk.CTkEntry(bar, placeholder_text="Preset suchen …")
        self.preset_search.grid(row=0, column=1, sticky="ew", padx=(8, 8))
        self.preset_search.bind("<KeyRelease>", lambda _e: self.refresh_presets())
        ctk.CTkButton(bar, text="Zufall", width=66, fg_color="transparent",
                      border_width=1, command=self.random_preset
                      ).grid(row=0, column=2, sticky="e")
        ctk.CTkButton(bar, text="Zurücksetzen", width=104, fg_color="transparent",
                      border_width=1, command=self.clear_preset
                      ).grid(row=0, column=3, padx=(6, 0))
        self.preset_active = ctk.CTkLabel(
            tab, anchor="w", justify="left", text="Aktiv: —",
            text_color=("gray40", "gray60"))
        self.preset_active.grid(row=1, column=0, sticky="ew", pady=(2, 2))
        self.preset_hint = ctk.CTkLabel(
            tab, anchor="w", justify="left", wraplength=520, text="",
            text_color=("gray40", "gray60"))
        self.preset_hint.grid(row=2, column=0, sticky="ew", pady=(0, 2))
        self.preset_list = tk.Listbox(tab, height=7, bg="#141A22", fg="#E5E7EB",
                                      selectbackground="#C83E3B",
                                      highlightthickness=0, borderwidth=0,
                                      exportselection=False)
        self.preset_list.grid(row=3, column=0, sticky="nsew")
        self.preset_list.bind("<Double-Button-1>",
                              lambda _e: self.apply_selected())
        ctk.CTkButton(tab, text="Auswahl übernehmen", height=28,
                      command=self.apply_selected
                      ).grid(row=4, column=0, sticky="w", pady=(4, 0))
        self._preset_rows: list[dict[str, str]] = []
        self.refresh_presets()

    def _preset_kind(self) -> str:
        return KIND_BY_LABEL.get(self.preset_kind.get(), "camera")

    def refresh_presets(self) -> None:
        """Rebuild the visible preset list for the selected kind + search."""
        rows = filter_presets(self._preset_kind(), self.preset_search.get().strip())
        self._preset_rows = rows
        self.preset_list.delete(0, "end")
        for row in rows:
            text = row["label"]
            if row["group"]:
                text = f"{text}  ·  {row['group']}"
            self.preset_list.insert("end", text)
        self.preset_hint.configure(
            text=f"{len(rows)} Preset(s) — Doppelklick oder 'Auswahl übernehmen'.")
        self._refresh_preset_active()

    def apply_selected(self) -> None:
        """Apply the highlighted list row."""
        selection = self.preset_list.curselection()
        if selection and 0 <= int(selection[0]) < len(self._preset_rows):
            self.apply_preset(self._preset_rows[int(selection[0])])

    def apply_preset(self, row: dict[str, str]) -> None:
        """Apply a preset row: sets the state var + matching media type."""
        kind = row.get("kind", "camera")
        key = STATE_KEYS.get(kind)
        if not key:
            return
        ensure_var(self.state, key, default=NONE_VALUES[kind]).set(row["label"])
        if kind == "action":
            self.set_media_type("Image-Edit")
        else:
            current = ensure_var(self.state, "v_media_type", default="Image").get()
            if current not in ("Video", "Video-Edit"):
                self.set_media_type("Video")
        self._notify_change()
        self.preset_hint.configure(text=row.get("prompt", "")[:300])
        self._refresh_preset_active()

    def random_preset(self) -> None:
        rows = self._preset_rows or filter_presets(self._preset_kind(), "")
        if rows:
            self.apply_preset(random.choice(rows))

    def clear_preset(self) -> None:
        kind = self._preset_kind()
        ensure_var(self.state, STATE_KEYS[kind], default=NONE_VALUES[kind]).set(
            NONE_VALUES[kind])
        self._notify_change()
        self.preset_hint.configure(text="")
        self._refresh_preset_active()

    def _refresh_preset_active(self) -> None:
        camera = ensure_var(self.state, "v_camera", default="Kein Preset").get()
        effect = ensure_var(self.state, "v_effect", default="Kein Preset").get()
        action = ensure_var(self.state, "v_image_action",
                            default="Keine Aktion").get()
        self.preset_active.configure(
            text=f"Aktiv: Kamera={camera} · Effekt={effect} · Bild-Aktion={action}")
