"""Pillow -> tk.PhotoImage bridge that never requires PIL.ImageTk.

The host Pillow build may ship without ``python3-pil.imagetk``; Tk 8.6 reads
PNG natively, so the image is re-encoded to PNG bytes and wrapped in a
``tk.PhotoImage(data=...)`` (works for canvas backgrounds and CTkLabel).
"""

from __future__ import annotations

import base64
import io
import tkinter as tk
from typing import Any


def pil_to_photo(image: Any, size: tuple[int, int] | None = None) -> tk.PhotoImage:
    """Convert a PIL image into a tk.PhotoImage (optional resize target)."""
    target = image.convert("RGB")
    if size is not None:
        target = target.resize((max(1, int(size[0])), max(1, int(size[1]))))
    buffer = io.BytesIO()
    target.save(buffer, format="PNG")
    data = base64.b64encode(buffer.getvalue()).decode("ascii")
    return tk.PhotoImage(data=data)
