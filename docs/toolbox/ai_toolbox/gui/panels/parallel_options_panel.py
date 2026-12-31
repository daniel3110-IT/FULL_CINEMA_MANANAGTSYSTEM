"""Parallel media-type + format/preset selectors (Parallel mode only).

Feature 3 (Rev. 116): generate several media types concurrently (Image, Video,
Voice, Sound, Music) and multiple formats/presets/ratios in one run — e.g.
exporting PNG + WEBP or 16:9 + 9:16 simultaneously. Visible only when the
adaptive UI mode is toggled to *parallel* (see ``mode_toggle.py``).
"""

from __future__ import annotations

import tkinter as tk
from tkinter import ttk
from typing import Any

from ..theme import SPACING
from .collapsible_section import CollapsibleSection
from ...media_types import MEDIA_TYPE_LABELS, MEDIA_TYPES
from ...presets import preset_names

PARALLEL_FORMATS: tuple[str, ...] = (
    "png", "webp", "jpg", "mp4", "webm", "wav", "mp3")
PARALLEL_PRESETS: tuple[str, ...] = tuple(preset_names())


class ParallelOptionsPanel(ttk.Frame):
    """Checkbox rows for parallel media types, presets and output formats."""

    def __init__(self, parent: Any) -> None:
        super().__init__(parent)
        self._media_vars: dict[str, tk.BooleanVar] = {}
        self._preset_vars: dict[str, tk.BooleanVar] = {}
        self._format_vars: dict[str, tk.BooleanVar] = {}
        self.section = CollapsibleSection(
            self, "Parallel options — media types · presets · output formats")
        self.section.pack(fill="x")
        self._build()

    def _build(self) -> None:
        body = self.section.body
        ttk.Label(body, text="Parallel media types (multi-select)",
                  style="Muted.TLabel").pack(anchor="w",
                                             pady=(SPACING["pad_sm"], 0))
        row = ttk.Frame(body)
        row.pack(anchor="w", fill="x")
        for mt in MEDIA_TYPES:
            var = tk.BooleanVar(value=False)
            self._media_vars[mt] = var
            ttk.Checkbutton(row, text=MEDIA_TYPE_LABELS[mt],
                            variable=var).pack(side="left",
                                               padx=(0, SPACING["pad_sm"]))

        ttk.Label(body, text="Parallel presets (aspect ratios, multi-select)",
                  style="Muted.TLabel").pack(anchor="w",
                                             pady=(SPACING["pad_sm"], 0))
        prow = ttk.Frame(body)
        prow.pack(anchor="w", fill="x")
        for name in PARALLEL_PRESETS:
            var = tk.BooleanVar(value=False)
            self._preset_vars[name] = var
            ttk.Checkbutton(prow, text=name, variable=var).pack(
                side="left", padx=(0, SPACING["pad_sm"]))

        ttk.Label(body, text="Parallel output formats (multi-select)",
                  style="Muted.TLabel").pack(anchor="w",
                                             pady=(SPACING["pad_sm"], 0))
        frow = ttk.Frame(body)
        frow.pack(anchor="w", fill="x")
        for fmt in PARALLEL_FORMATS:
            var = tk.BooleanVar(value=False)
            self._format_vars[fmt] = var
            ttk.Checkbutton(frow, text=fmt.upper(), variable=var).pack(
                side="left", padx=(0, SPACING["pad_sm"]))

    def selected_media_types(self) -> list[str]:
        """Selected parallel media types ([] = use the single Media Type box)."""
        return [mt for mt, var in self._media_vars.items() if var.get()]

    def selected_presets(self) -> list[str]:
        """Selected parallel presets ([] = use the single Preset box)."""
        return [name for name, var in self._preset_vars.items() if var.get()]

    def selected_formats(self) -> list[str]:
        """Selected parallel output formats ([] = provider default)."""
        return [fmt for fmt, var in self._format_vars.items() if var.get()]

    def clear(self) -> None:
        """Reset every parallel selector checkbox."""
        for var in (*self._media_vars.values(), *self._preset_vars.values(),
                    *self._format_vars.values()):
            var.set(False)
