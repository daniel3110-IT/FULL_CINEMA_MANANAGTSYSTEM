"""Reference slot list — up to 10 reference files per generation request.

Feature 1 (Rev. 116): every media type supports text-to-X AND reference-to-X
(image-to-image, video-to-video, audio-to-voice/sound/music) with up to 10
reference files. Validation is delegated to ``validation.validate_references``
so the GUI and CLI enforce identical rules (max count + per-modality formats).
"""

from __future__ import annotations

import tkinter as tk
from tkinter import filedialog, ttk
from typing import Any

from ..theme import SPACING
from .collapsible_section import CollapsibleSection
from ...validation import (MAX_REFERENCES, allowed_extensions,
                           validate_references)


class ReferenceSlotList(ttk.Frame):
    """File-picker / drag-and-drop list with strict validation badges."""

    def __init__(self, parent: Any) -> None:
        super().__init__(parent)
        self._paths: list[str] = []
        self._media_type = "image"
        self.section = CollapsibleSection(
            self, f"Reference files (0/{MAX_REFERENCES}) — "
                  "image-to-X / reference-to-X")
        self.section.pack(fill="x")
        self._build()
        self._refresh()

    def _build(self) -> None:
        body = self.section.body
        self.listbox = tk.Listbox(
            body, height=3, bg="#12141D", fg="#E8E6F0",
            selectbackground="#2A2E3F", relief="flat")
        self.listbox.pack(fill="x", pady=(2, SPACING["pad_sm"]))
        row = ttk.Frame(body)
        row.pack(fill="x")
        ttk.Button(row, text="Add files…", command=self._add_files).pack(
            side="left")
        ttk.Button(row, text="Remove", command=self._remove).pack(
            side="left", padx=(SPACING["pad_sm"], 0))
        ttk.Button(row, text="Clear", command=self.clear).pack(
            side="left", padx=(SPACING["pad_sm"], 0))
        self.status_label = ttk.Label(body, text="", style="Muted.TLabel")
        self.status_label.pack(anchor="w", pady=(2, 0))

    def set_media_type(self, media_type: str) -> None:
        """Update the validation context (formats allowed per media type)."""
        self._media_type = media_type or "image"
        self._refresh()

    def _filetypes(self) -> list[tuple[str, str]]:
        exts = " ".join(f"*{e}" for e in allowed_extensions(self._media_type))
        return [("Supported references", exts), ("All files", "*")]

    def _add_files(self) -> None:
        chosen = filedialog.askopenfilenames(
            title="Add reference files (max 10)",
            filetypes=self._filetypes())
        if not chosen:
            return
        for path in chosen:
            if len(self._paths) >= MAX_REFERENCES:
                break
            if path not in self._paths:
                self._paths.append(str(path))
        self._refresh()

    def _remove(self) -> None:
        sel = self.listbox.curselection()
        if sel:
            del self._paths[sel[0]]
            self._refresh()

    def clear(self) -> None:
        """Remove all reference files from the list."""
        self._paths.clear()
        self._refresh()

    def _refresh(self) -> None:
        self.listbox.delete(0, "end")
        self.section.set_title(
            f"Reference files ({len(self._paths)}/{MAX_REFERENCES}) — "
            "image-to-X / reference-to-X")
        problems = validate_references(self._paths, self._media_type)
        problem_by_path: dict[str, str] = {}
        for raw in self._paths:
            single = validate_references([raw], self._media_type)
            if single:
                problem_by_path[raw] = single[0]
        for path in self._paths:
            short = path.rsplit("/", 1)[-1].rsplit("\\", 1)[-1]
            badge = "✗" if path in problem_by_path else "✓"
            self.listbox.insert("end", f"{badge}  {short}")
        if problems:
            self.status_label.configure(
                text=f"{len(self._paths)}/{MAX_REFERENCES} · {problems[0][:80]}")
        else:
            self.status_label.configure(
                text=f"{len(self._paths)}/{MAX_REFERENCES} reference(s) valid")

    def get_references(self) -> list[str]:
        """Return the current reference path list (≤ MAX_REFERENCES)."""
        return list(self._paths[:MAX_REFERENCES])

    def add_reference(self, path: str) -> bool:
        """Add one reference programmatically (e.g. drag-and-drop target)."""
        if len(self._paths) >= MAX_REFERENCES or path in self._paths:
            return False
        self._paths.append(str(path))
        self._refresh()
        return True

    def validate(self) -> list[str]:
        """Validate the current list → problems ([] = valid)."""
        return validate_references(self._paths, self._media_type)
