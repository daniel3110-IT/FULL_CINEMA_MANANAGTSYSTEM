"""Collapsible Advanced Options panel — structured prompt + parameters.

Shared rows for every media type: Style / system prompt, Negative prompt,
Temperature (0.0–1.5), Seed + Random button, Batch count (1–4).
Media-type-specific rows:
  image  → aspect ratio, width/height, steps, CFG, sampler, output format
  video  → duration, FPS, resolution, motion strength, camera control, format
  audio  → duration, sample rate, format, voice/style, looping, prompt influence
  sound  → duration, sample rate, format, looping, prompt influence
Plus model-specific "Extra JSON" parameters for all media types.
"""

from __future__ import annotations

import json
import random
import tkinter as tk
from tkinter import ttk
from typing import Any, Callable

from ..theme import SPACING

# (key, label, kind, extra) definitions per media type.
_SPEC: dict[str, list[tuple[str, str, str, Any]]] = {
    "image": [
        ("aspect_ratio", "Aspect ratio", "combo",
         ["1:1", "2:3", "3:2", "16:9", "9:16", "21:9", "custom"]),
        ("width", "Width", "spin", (64, 4096, 64)),
        ("height", "Height", "spin", (64, 4096, 64)),
        ("steps", "Steps", "spin", (1, 150, 1)),
        ("cfg_scale", "CFG / guidance", "spin", (0.0, 30.0, 0.5)),
        ("sampler", "Sampler", "combo",
         ["euler", "euler_a", "dpmpp_2m", "ddim", "k_euler"]),
        ("output_format", "Output format", "combo", ["png", "jpg", "webp"]),
    ],
    "video": [
        ("duration", "Duration (s)", "spin", (1, 120, 1)),
        ("fps", "FPS", "spin", (8, 60, 1)),
        ("resolution", "Resolution", "combo", ["480p", "720p", "1080p", "4K"]),
        ("motion_strength", "Motion strength", "spin", (0.0, 1.0, 0.1)),
        ("camera_control", "Camera control", "combo",
         ["none", "pan", "tilt", "zoom", "dolly", "orbit"]),
        ("output_format", "Output format", "combo", ["mp4", "webm"]),
    ],
    "audio": [
        ("duration", "Duration (s)", "spin", (1, 600, 1)),
        ("sample_rate", "Sample rate (Hz)", "combo", ["22050", "44100", "48000"]),
        ("format", "Format", "combo", [".wav", ".mp3"]),
        ("voice", "Voice", "entry", None),
        ("style", "Style", "entry", None),
        ("looping", "Looping", "check", None),
        ("prompt_influence", "Prompt influence", "spin", (0.0, 1.0, 0.1)),
    ],
    "sound": [
        ("duration", "Duration (s)", "spin", (1, 300, 1)),
        ("sample_rate", "Sample rate (Hz)", "combo", ["22050", "44100", "48000"]),
        ("format", "Format", "combo", [".wav", ".mp3"]),
        ("looping", "Looping", "check", None),
        ("prompt_influence", "Prompt influence", "spin", (0.0, 1.0, 0.1)),
    ],
    "music": [
        ("duration", "Duration (s)", "spin", (1, 600, 1)),
        ("sample_rate", "Sample rate (Hz)", "combo", ["22050", "44100", "48000"]),
        ("format", "Format", "combo", [".wav", ".mp3"]),
        ("style", "Music style", "entry", None),
        ("looping", "Looping", "check", None),
        ("prompt_influence", "Prompt influence", "spin", (0.0, 1.0, 0.1)),
    ],
}

# Shared rows for every media type (structured prompt builder + parameters).
_SHARED: list[tuple[str, str, str, Any]] = [
    ("style_prompt", "Style / system prompt", "entry", None),
    ("negative_prompt", "Negative prompt", "entry", None),
    ("temperature", "Temperature", "scale", (0.0, 1.5)),
    ("seed", "Seed", "seed", None),
    ("batch_count", "Batch count (1–4)", "spin", (1, 4, 1)),
]

_DEFAULTS: dict[str, Any] = {
    "aspect_ratio": "16:9", "width": 1024, "height": 1024, "steps": 30,
    "cfg_scale": 7.0, "sampler": "euler", "output_format": "",
    "batch_count": 1, "duration": 5, "fps": 24, "resolution": "1080p",
    "motion_strength": 0.5, "camera_control": "none", "sample_rate": "48000",
    "format": ".wav", "voice": "", "style": "", "looping": False,
    "prompt_influence": 0.5, "style_prompt": "", "negative_prompt": "",
    "temperature": 0.7, "seed": "",
}

_INT_KEYS = {"width", "height", "steps", "batch_count", "duration", "fps",
             "seed", "sample_rate"}
_FLOAT_KEYS = {"cfg_scale", "motion_strength", "prompt_influence", "temperature"}
_RATIO_DIMS = {
    "1:1": (1024, 1024), "2:3": (1080, 1620), "3:2": (1620, 1080),
    "16:9": (1920, 1080), "9:16": (1080, 1920), "21:9": (2560, 1097),
}
_KNOWN_KEYS = set(_DEFAULTS.keys())


def _show_scale(label: Any, var: Any) -> None:
    """Update the numeric read-out next to a temperature slider."""
    try:
        label.configure(text=f"{float(var.get()):.2f}")
    except Exception:
        pass


class AdvancedPanel(ttk.Frame):
    """Collapsible options container with media-type-aware controls."""

    def __init__(self, parent: Any) -> None:
        super().__init__(parent)
        self._expanded = False
        self._vars: dict[str, Any] = {}
        self._media_frames: dict[str, ttk.Frame] = {}
        self._media_type = "image"
        self.on_change: Callable[[], None] | None = None

        self.toggle_btn = ttk.Button(self, text="▸ Advanced Options",
                                     command=self.toggle)
        self.toggle_btn.pack(anchor="w")

        self.body = ttk.Frame(self)
        self._container = ttk.Frame(self.body)
        self._container.pack(fill="x")

        shared_frame = ttk.Frame(self._container)
        shared_frame.grid(row=0, column=0, sticky="ew")
        self._build_spec(shared_frame, "shared", _SHARED)

        for media_type, spec in _SPEC.items():
            frame = ttk.Frame(self._container)
            self._media_frames[media_type] = frame
            self._build_spec(frame, media_type, spec)

        extra_row = ttk.Frame(self.body)
        extra_row.pack(fill="x", pady=(SPACING["pad_sm"], 0))
        ttk.Label(extra_row, text="Extra JSON", style="Muted.TLabel",
                  width=16).pack(side="left")
        self._vars["extra"] = tk.StringVar(value="")
        ttk.Entry(extra_row, textvariable=self._vars["extra"]).pack(
            side="left", fill="x", expand=True)
        self.set_media_type("image")

    # --- build ---------------------------------------------------------------
    def _build_spec(self, frame: ttk.Frame, media_type: str,
                    spec: list[tuple[str, str, str, Any]]) -> None:
        for row, (key, label, kind, extra) in enumerate(spec):
            ttk.Label(frame, text=label, style="Muted.TLabel",
                      width=16).grid(row=row, column=0, sticky="w",
                                     pady=SPACING["pad_sm"] // 2)
            var_key = f"{media_type}.{key}"
            default = _DEFAULTS.get(key, "")
            var: Any
            if kind == "combo":
                values = [str(v) for v in extra]
                initial = str(default) if str(default) in values else (
                    values[0] if values else "")
                var = tk.StringVar(value=initial)
                widget = ttk.Combobox(frame, textvariable=var, values=values,
                                      state="readonly", width=18)
                widget.grid(row=row, column=1, sticky="ew",
                            pady=SPACING["pad_sm"] // 2)
                if key == "aspect_ratio":
                    widget.bind("<<ComboboxSelected>>",
                                lambda _e, v=var: self._apply_ratio(v.get()))
            elif kind == "spin":
                low, high, step = extra
                var = tk.StringVar(value=str(default))
                widget = ttk.Spinbox(frame, textvariable=var, from_=low,
                                     to=high, increment=step, width=10)
                widget.grid(row=row, column=1, sticky="w",
                            pady=SPACING["pad_sm"] // 2)
            elif kind == "check":
                var = tk.BooleanVar(value=bool(default))
                widget = ttk.Checkbutton(frame, variable=var)
                widget.grid(row=row, column=1, sticky="w",
                            pady=SPACING["pad_sm"] // 2)
            elif kind == "scale":
                low, high = extra
                var = tk.DoubleVar(value=float(default))
                box = ttk.Frame(frame)
                box.grid(row=row, column=1, sticky="ew",
                         pady=SPACING["pad_sm"] // 2)
                ttk.Scale(box, variable=var, from_=low, to=high,
                          length=120).pack(side="left")
                val_label = ttk.Label(box, text=f"{float(default):.2f}",
                                      style="Muted.TLabel", width=5)
                val_label.pack(side="left", padx=(SPACING["pad_sm"], 0))
                var.trace_add("write",
                              lambda *_, v=var, lbl=val_label: _show_scale(lbl, v))
            elif kind == "seed":
                var = tk.StringVar(value=str(default))
                box = ttk.Frame(frame)
                box.grid(row=row, column=1, sticky="ew",
                         pady=SPACING["pad_sm"] // 2)
                ttk.Entry(box, textvariable=var).pack(
                    side="left", fill="x", expand=True)
                ttk.Button(
                    box, text="Random", width=8,
                    command=lambda v=var: v.set(str(random.randint(0, 2**32 - 1)))
                ).pack(side="left", padx=(SPACING["pad_sm"], 0))
            else:
                var = tk.StringVar(value=str(default))
                widget = ttk.Entry(frame, textvariable=var)
                widget.grid(row=row, column=1, sticky="ew",
                            pady=SPACING["pad_sm"] // 2)
            self._vars[var_key] = var
            try:
                var.trace_add("write", lambda *_: self._notify_change())
            except Exception:
                pass
        frame.columnconfigure(1, weight=1)

    def _notify_change(self) -> None:
        cb = self.on_change
        if callable(cb):
            try:
                cb()
            except Exception:
                pass

    def set_batch_count(self, count: int) -> None:
        """Pin the shared batch count (fixed default from Config -> Defaults)."""
        var = self._vars.get("shared.batch_count")
        if var is not None:
            var.set(str(int(count)))

    def _apply_ratio(self, ratio: str) -> None:
        dims = _RATIO_DIMS.get(ratio)
        if dims and self._media_type == "image":
            self._vars["image.width"].set(str(dims[0]))
            self._vars["image.height"].set(str(dims[1]))

    # --- visibility ------------------------------------------------------------
    def set_media_type(self, media_type: str) -> None:
        """Show only the option rows applicable to the chosen media type."""
        self._media_type = media_type
        for mt, frame in self._media_frames.items():
            if mt == media_type:
                frame.grid(row=1, column=0, sticky="ew")
            else:
                frame.grid_remove()

    def toggle(self) -> None:
        """Collapse or expand the advanced options body."""
        if self._expanded:
            self.collapse()
        else:
            self.expand()

    def expand(self) -> None:
        """Show the advanced options body."""
        self.body.pack(fill="x", pady=(SPACING["pad_sm"], 0))
        self._expanded = True
        self.toggle_btn.configure(text="▾ Advanced Options")

    def collapse(self) -> None:
        """Hide the advanced options body."""
        self.body.pack_forget()
        self._expanded = False
        self.toggle_btn.configure(text="▸ Advanced Options")

    # --- values ------------------------------------------------------------------
    def _coerce(self, key: str, raw: Any) -> Any:
        if key in _INT_KEYS:
            text = str(raw).strip()
            if text == "":
                return None
            return int(float(text))
        if key in _FLOAT_KEYS:
            return round(float(raw), 3)
        return raw

    def get_options(self) -> dict[str, Any]:
        """Collect shared + active media type options (+ Extra JSON).

        Raises ``ValueError`` for invalid numeric values or malformed JSON.
        """
        options: dict[str, Any] = {}
        for var_key, var in self._vars.items():
            if "." not in var_key:
                continue
            prefix, key = var_key.split(".", 1)
            if prefix not in ("shared", self._media_type):
                continue
            try:
                value = self._coerce(key, var.get())
            except (TypeError, ValueError) as exc:
                raise ValueError(f"Invalid value for {key}: {exc}") from exc
            if value is not None and value != "":
                options[key] = value
        extra_text = str(self._vars["extra"].get() or "").strip()
        if extra_text:
            try:
                extra = json.loads(extra_text)
            except ValueError as exc:
                raise ValueError(f"Extra JSON is invalid: {exc}") from exc
            if isinstance(extra, dict) and extra:
                options["extra"] = extra
        return options

    def apply_default_options(self, defaults: dict[str, Any]) -> None:
        """Populate controls from a preset's ``default_options`` dict."""
        extra: dict[str, Any] = {}
        extra_text = str(self._vars["extra"].get() or "").strip()
        if extra_text:
            try:
                parsed = json.loads(extra_text)
                if isinstance(parsed, dict):
                    extra = parsed
            except ValueError:
                extra = {}
        for key, value in defaults.items():
            if key in _KNOWN_KEYS:
                var = self._vars.get(f"{self._media_type}.{key}")
                if var is None:
                    var = self._vars.get(f"shared.{key}")
                if var is not None:
                    var.set(value)
            else:
                extra[key] = value
        self._vars["extra"].set(json.dumps(extra) if extra else "")
