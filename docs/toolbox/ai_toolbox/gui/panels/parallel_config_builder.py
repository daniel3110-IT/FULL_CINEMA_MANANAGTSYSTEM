"""Parallel request helpers for the ControlPanel (Rev. 116).

Extracted from ``control_panel.py`` to keep that file under the 350-line cap
(AGENTS.md §2d): builds the parallel multi-mode configuration from the
ModelSlotMatrix / ParallelOptionsPanel panels and toggles panel visibility
for the adaptive Simple / Parallel UI mode.
"""

from __future__ import annotations

from typing import Any


def advanced_preset_spec(entry: dict[str, Any] | None) -> str:
    """Preset spec for the currently selected project preset (or default)."""
    if not entry:
        return "movie_poster"
    opts = entry.get("default_options") or {}
    width, height = opts.get("width"), opts.get("height")
    if width and height:
        return f"{width}x{height}"
    return "movie_poster"


def build_parallel_config(model_id: str, entry: dict[str, Any] | None,
                          parallel_options: Any, model_matrix: Any
                          ) -> dict[str, Any]:
    """Build the parallel multi-mode configuration from the GUI panels.

    ``parallel_options`` = ParallelOptionsPanel, ``model_matrix`` =
    ModelSlotMatrix. An empty model selection falls back to the manual
    Model entry; an empty preset selection falls back to the current preset.
    """
    media_types = parallel_options.selected_media_types()
    presets = parallel_options.selected_presets()
    formats = parallel_options.selected_formats()
    slots = model_matrix.selected_models()
    models = [{"model_id": s["model_id"],
               "provider": s.get("provider") or ""} for s in slots]
    if not models:
        models = [{"model_id": model_id, "provider": ""}]
    if not presets:
        presets = [advanced_preset_spec(entry)]
    config: dict[str, Any] = {
        "models": models,
        "presets": presets or ["movie_poster"],
        "formats": formats,
        "concurrency": 4,
    }
    if media_types:
        config["media_types"] = media_types
    return config


def apply_mode_visibility(mode: str, panels: list[tuple[Any, int]],
                          anchor: Any) -> None:
    """Show/hide the parallel-mode panels based on the UI mode.

    ``panels`` is a list of ``(widget, pad)`` tuples packed before ``anchor``
    (the AdvancedPanel) when ``mode`` is ``parallel``; otherwise hidden.
    """
    parallel = str(mode).strip().lower() == "parallel"
    for panel, pad in panels:
        if parallel:
            panel.pack(fill="x", pady=(pad, 0), before=anchor)
        else:
            panel.pack_forget()
