"""Interactive markup canvas: brush / rectangle / eraser with RGBA overlay export."""

from __future__ import annotations

import time
import tkinter as tk
from pathlib import Path
from typing import Any, Callable

import customtkinter as ctk
from PIL import Image

from .image_photo import pil_to_photo

OUTPUT_DIR = Path(__file__).resolve().parents[1] / "output"
TOOL_LABELS = {"Pinsel": "brush", "Rechteck": "rect", "Radierer": "eraser"}
CANVAS_BG = "#141A22"


class MarkupCanvas(ctk.CTkFrame):
    """Draws markup strokes over reference image #1 and exports a transparent PNG."""

    def __init__(self, master: Any, height: int = 240,
                 on_change: Callable[[], None] | None = None):
        super().__init__(master)
        self.on_change = on_change
        self._image: Any = None
        self._photo: Any = None
        self._photo_key: tuple[int, int] | None = None
        self._scale = 1.0
        self._offset = (0, 0)
        self._active: dict[str, Any] | None = None
        self.strokes: list[dict[str, Any]] = []
        self.grid_columnconfigure(0, weight=1)
        self.grid_rowconfigure(1, weight=1)
        self._build_toolbar()
        self.canvas = tk.Canvas(self, height=height, bg=CANVAS_BG,
                                highlightthickness=0)
        self.canvas.grid(row=1, column=0, sticky="nsew", padx=8, pady=(0, 8))
        self.canvas.bind("<ButtonPress-1>", self._on_press)
        self.canvas.bind("<B1-Motion>", self._on_drag)
        self.canvas.bind("<ButtonRelease-1>", self._on_release)
        self.canvas.bind("<Configure>", lambda _e: self._render())

    def _build_toolbar(self) -> None:
        bar = ctk.CTkFrame(self, fg_color="transparent")
        bar.grid(row=0, column=0, sticky="ew", padx=8, pady=8)
        bar.grid_columnconfigure(4, weight=1)
        self.tool_seg = ctk.CTkSegmentedButton(
            bar, values=list(TOOL_LABELS.keys()), command=self._set_tool)
        self.tool_seg.set("Pinsel")
        self.tool_seg.grid(row=0, column=0, padx=(0, 8))
        ctk.CTkLabel(bar, text="Stärke").grid(row=0, column=1, padx=(4, 4))
        self.size_slider = ctk.CTkSlider(bar, from_=4, to=80, width=110,
                                         command=lambda v: self._set_size(int(v)))
        self.size_slider.set(24)
        self.size_slider.grid(row=0, column=2, padx=(0, 8))
        actions = ctk.CTkFrame(bar, fg_color="transparent")
        actions.grid(row=0, column=3)
        ctk.CTkButton(actions, text="Rückgängig", width=88, fg_color="transparent",
                      border_width=1, command=self.undo).grid(row=0, column=0)
        ctk.CTkButton(actions, text="Maske löschen", width=104,
                      fg_color="transparent", border_width=1, command=self.clear
                      ).grid(row=0, column=1, padx=(4, 0))
        self.info = ctk.CTkLabel(bar, text="Keine Referenz geladen", anchor="e",
                                 text_color=("gray40", "gray60"))
        self.info.grid(row=0, column=4, sticky="ew", padx=(8, 0))

    # ---------------------------------------------------------------- state
    def _set_tool(self, label: str) -> None:
        self._tool = TOOL_LABELS.get(label, "brush")

    def _set_size(self, value: int) -> None:
        self._size = max(4, min(80, value))

    def tool(self) -> str:
        return getattr(self, "_tool", "brush")

    def brush_size(self) -> int:
        return getattr(self, "_size", 24)

    def set_base_image(self, path: str | Path) -> None:
        """Load reference #1 as markup background (resets existing strokes)."""
        self._image = Image.open(str(path)).convert("RGBA")
        self._photo = None
        self._photo_key = None
        self.strokes = []
        self._active = None
        width, height = self._image.size
        self.info.configure(text=f"{Path(path).name} · {width}×{height} px")
        self._notify()
        self.update_idletasks()
        self._render()

    def clear(self) -> None:
        self.strokes = []
        self._active = None
        self._notify()
        self._refresh_strokes()

    def undo(self) -> None:
        """Remove the most recent markup stroke (Rückgängig)."""
        if not self.strokes:
            return
        self.strokes.pop()
        self._active = None
        self._notify()
        self._refresh_strokes()

    def reset(self) -> None:
        """Unload the base image and drop all strokes."""
        self._image = None
        self._photo = None
        self._photo_key = None
        self.strokes = []
        self._active = None
        self.info.configure(text="Keine Referenz geladen")
        self._notify()
        self._render()

    def has_strokes(self) -> bool:
        return bool(self.strokes)

    def export_overlay(self, out_path: str | Path | None = None) -> Path | None:
        """Write the RGBA markup PNG (same size as reference #1)."""
        if self._image is None or not self.strokes:
            return None
        from ..media_utils import save_markup_overlay
        target = Path(out_path) if out_path else (
            OUTPUT_DIR / f"markup-{int(time.time() * 1000)}.png")
        return save_markup_overlay(self._image.size, self.strokes, target)

    # -------------------------------------------------------------- drawing
    def _notify(self) -> None:
        if callable(self.on_change):
            self.on_change()

    def _to_image(self, event: Any) -> list[int]:
        width, height = self._image.size
        x = (event.x - self._offset[0]) / max(self._scale, 0.001)
        y = (event.y - self._offset[1]) / max(self._scale, 0.001)
        return [max(0, min(width - 1, int(x))), max(0, min(height - 1, int(y)))]

    def _on_press(self, event: Any) -> None:
        if self._image is None:
            return
        point = self._to_image(event)
        if self.tool() == "rect":
            self._active = {"tool": "rect", "bbox": point + point, "size": 3,
                            "color": (255, 210, 77, 170)}
        else:
            self._active = {"tool": self.tool(), "points": [point],
                            "size": self.brush_size(),
                            "color": (255, 77, 77, 160)}
        self._refresh_strokes()

    def _on_drag(self, event: Any) -> None:
        if self._active is None or self._image is None:
            return
        point = self._to_image(event)
        if self._active["tool"] == "rect":
            self._active["bbox"] = [self._active["bbox"][0],
                                    self._active["bbox"][1], point[0], point[1]]
        else:
            self._active["points"].append(point)
        self._refresh_strokes()

    def _on_release(self, _event: Any) -> None:
        if self._active is None:
            return
        stroke, self._active = self._active, None
        if stroke["tool"] == "rect":
            x0, y0, x1, y1 = stroke["bbox"]
            stroke["bbox"] = [min(x0, x1), min(y0, y1), max(x0, x1), max(y0, y1)]
            if stroke["bbox"][2] - stroke["bbox"][0] < 2 or \
                    stroke["bbox"][3] - stroke["bbox"][1] < 2:
                self._refresh_strokes()
                return
        self.strokes.append(stroke)
        self._notify()
        self._refresh_strokes()

    def _render(self) -> None:
        self.canvas.delete("all")
        width = max(1, self.canvas.winfo_width())
        height = max(1, self.canvas.winfo_height())
        if self._image is None:
            self.canvas.create_text(width // 2, height // 2, fill="#7C8798",
                                    text="Referenzbild #1 laden, um zu markieren")
            return
        img_w, img_h = self._image.size
        self._scale = min(width / img_w, height / img_h, 1.0) or 0.001
        disp_w = max(1, int(img_w * self._scale))
        disp_h = max(1, int(img_h * self._scale))
        ox, oy = (width - disp_w) // 2, (height - disp_h) // 2
        self._offset = (ox, oy)
        key = (disp_w, disp_h)
        if self._photo is None or self._photo_key != key:
            self._photo = pil_to_photo(self._image, key)
            self._photo_key = key
        self.canvas.create_image(ox, oy, image=self._photo, anchor="nw",
                                 tags=("base",))
        self._refresh_strokes()

    def _refresh_strokes(self) -> None:
        """Redraw only the markup items (base photo stays cached — fast drag)."""
        if self._image is None:
            self._render()
            return
        self.canvas.delete("stroke")
        for stroke in self.strokes:
            self._draw_stroke(stroke)
        if self._active is not None:
            self._draw_stroke(self._active)

    def _draw_stroke(self, stroke: dict[str, Any]) -> None:
        ox, oy = self._offset

        def to_canvas(pt: list[int]) -> tuple[float, float]:
            return ox + pt[0] * self._scale, oy + pt[1] * self._scale

        if stroke["tool"] == "rect":
            x0, y0, x1, y1 = stroke["bbox"]
            a = to_canvas([x0, y0])
            b = to_canvas([x1, y1])
            self.canvas.create_rectangle(a[0], a[1], b[0], b[1],
                                         outline="#FFD24D", width=2,
                                         tags=("stroke",))
            return
        points = [to_canvas(p) for p in stroke.get("points") or []]
        if not points:
            return
        colour = CANVAS_BG if stroke["tool"] == "eraser" else "#FF4D4D"
        line_w = max(1, int(int(stroke.get("size", 24)) * self._scale))
        if len(points) == 1:
            x, y = points[0]
            radius = max(1, line_w // 2)
            self.canvas.create_oval(x - radius, y - radius, x + radius, y + radius,
                                    fill=colour, outline="", tags=("stroke",))
            return
        flat: list[float] = [coord for pt in points for coord in pt]
        self.canvas.create_line(*flat, fill=colour, width=line_w,
                                capstyle=tk.ROUND, joinstyle=tk.ROUND,
                                tags=("stroke",))
