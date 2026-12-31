"""CTkTabview media tab mixin: reference stack, markup canvas, video inputs."""

from __future__ import annotations

import tkinter as tk
from pathlib import Path
from typing import Any

from .markup_canvas import MarkupCanvas
from .tabs_base import (BG, FG, MAX_REFS, MEDIA_LABEL_TO_TYPE, MUTED, RED,
                        VIDEO_RESOLUTIONS, _tk_button, _tk_check, _tk_frame,
                        _tk_label, _tk_menu, _tk_scale, ensure_var)

from ..camera_presets import camera_labels
from ..effect_presets import effect_labels
from ..image_actions import action_labels

CAMERA_CHOICES = ["Kein Preset"] + camera_labels()
EFFECT_CHOICES = ["Kein Preset"] + effect_labels()
ACTION_CHOICES = ["Keine Aktion"] + action_labels()


class MediaTabMixin:
    # ---------------------------------------------- Tab 3: Medien-Inputs
    def _build_media(self) -> None:
        tab = self.tv.tab("Medien-Inputs")
        tab.grid_columnconfigure(0, weight=1)
        tab.grid_rowconfigure(0, weight=1)
        self.image_section = _tk_frame(tab)
        self.video_section = _tk_frame(tab)
        self._video_ready = False
        self._build_image_section(self.image_section)

    def _ensure_video_section(self) -> None:
        """Build video widgets only when a video mode is selected (perf)."""
        if getattr(self, "_video_ready", True):
            return
        self._video_ready = True
        self._build_video_section(self.video_section)

    def _build_image_section(self, sec: Any) -> None:
        sec.grid_columnconfigure(0, weight=1)
        sec.grid_rowconfigure(5, weight=1)
        edit_row = _tk_frame(sec)
        edit_row.grid(row=0, column=0, sticky="ew", pady=(0, 4))
        edit_row.grid_columnconfigure(1, weight=1)
        _tk_button(edit_row, "Bild bearbeiten …",
                   lambda: self.cb.get("edit_image", lambda *a: None)()
                   ).grid(row=0, column=0, sticky="w")
        _tk_label(edit_row, "Datei wählen → Image-Edit mit Markup (links)",
                  fg=MUTED).grid(row=0, column=1, sticky="w", padx=(8, 0))
        _tk_label(edit_row, "Bild-Aktion").grid(row=1, column=0, sticky="w",
                                                pady=(4, 0))
        _tk_menu(edit_row, ACTION_CHOICES,
                 ensure_var(self.state, "v_image_action",
                            default="Keine Aktion"), self._notify_change
                 ).grid(row=1, column=1, sticky="w", padx=(8, 0), pady=(4, 0))
        head = _tk_frame(sec)
        head.grid(row=1, column=0, sticky="ew")
        head.grid_columnconfigure(0, weight=1)
        self.refs_label = _tk_label(head, "Referenz-Stack (0/10)")
        self.refs_label.grid(row=0, column=0, sticky="w")
        btn_bar = _tk_frame(head)
        btn_bar.grid(row=0, column=1, sticky="e")
        specs = (("+ Dateien", self.add_refs), ("↑", lambda: self._move_ref(-1)),
                 ("↓", lambda: self._move_ref(1)), ("Entf.", self.remove_ref),
                 ("Leeren", self.clear_refs))
        for idx, (text, cmd) in enumerate(specs):
            _tk_button(btn_bar, text, cmd).grid(row=0, column=idx, padx=(4, 0))
        self.refs_list = tk.Listbox(sec, height=4, bg=BG, fg=FG,
                                    selectbackground=RED, highlightthickness=0,
                                    borderwidth=0)
        self.refs_list.grid(row=2, column=0, sticky="ew", pady=(4, 4))
        multiturn = _tk_frame(sec)
        multiturn.grid(row=3, column=0, sticky="ew", pady=(0, 4))
        multiturn.grid_columnconfigure(0, weight=1)
        _tk_button(multiturn, "Ergebnis als #1 übernehmen (Weiterbearbeiten)",
                   lambda: self.cb.get("use_latest_as_ref", lambda: None)()
                   ).grid(row=0, column=0, sticky="ew")
        _tk_button(multiturn, "Undo",
                   lambda: self.cb.get("undo_ref", lambda: None)()
                   ).grid(row=0, column=1, padx=(6, 0))
        _tk_label(sec, "Interaktiver Markup-Editor (Bild #1)").grid(
            row=4, column=0, sticky="w", pady=(4, 0))
        self.markup = MarkupCanvas(sec, height=168, on_change=self._notify_change)
        self.markup.grid(row=5, column=0, sticky="nsew")

    def _build_video_section(self, sec: Any) -> None:
        sec.grid_columnconfigure(1, weight=1)
        edit_row = _tk_frame(sec)
        edit_row.grid(row=0, column=0, columnspan=2, sticky="ew", pady=(0, 4))
        edit_row.grid_columnconfigure(1, weight=1)
        _tk_button(edit_row, "Video bearbeiten …",
                   lambda: self.cb.get("edit_video", lambda *a: None)()
                   ).grid(row=0, column=0, sticky="w")
        _tk_label(edit_row, "Quellvideo wählen → Video-Edit (Style-Transfer)",
                  fg=MUTED).grid(row=0, column=1, sticky="w", padx=(8, 0))
        creative = _tk_frame(sec)
        creative.grid(row=1, column=0, columnspan=2, sticky="ew", pady=(0, 4))
        creative.grid_columnconfigure(1, weight=1)
        creative.grid_columnconfigure(3, weight=1)
        _tk_label(creative, "Kamera-Preset").grid(row=0, column=0, sticky="w")
        _tk_menu(creative, CAMERA_CHOICES,
                 ensure_var(self.state, "v_camera", default="Kein Preset"),
                 self._notify_change
                 ).grid(row=0, column=1, sticky="w", padx=(6, 12))
        _tk_label(creative, "Effekt").grid(row=0, column=2, sticky="w")
        _tk_menu(creative, EFFECT_CHOICES,
                 ensure_var(self.state, "v_effect", default="Kein Preset"),
                 self._notify_change
                 ).grid(row=0, column=3, sticky="w", padx=(6, 0))
        row = 2
        for label, key in (("Startbild (first_frame)", "first_frame"),
                           ("Endbild (last_frame)", "last_frame")):
            _tk_label(sec, label).grid(row=row, column=0, sticky="w", pady=2)
            box = _tk_frame(sec)
            box.grid(row=row, column=1, sticky="ew", pady=2)
            box.grid_columnconfigure(0, weight=1)
            lbl = _tk_label(box, "—", fg=MUTED)
            lbl.grid(row=0, column=0, sticky="ew")
            _tk_button(box, "Wählen...",
                       lambda k=key, l=lbl: self._pick_frame(k, l)
                       ).grid(row=0, column=1, padx=(6, 0))
            _tk_button(box, "X",
                       lambda k=key, l=lbl: self._clear_frame(k, l)
                       ).grid(row=0, column=2, padx=(4, 0))
            setattr(self, f"_{key}_label", lbl)
            row += 1
        _tk_label(sec, "Quellvideo / Stil-Referenzen").grid(
            row=row, column=0, sticky="w", pady=2)
        box = _tk_frame(sec)
        box.grid(row=row, column=1, sticky="ew", pady=2)
        box.grid_columnconfigure(0, weight=1)
        self.ref_media_label = _tk_label(box, "—", fg=MUTED)
        self.ref_media_label.grid(row=0, column=0, sticky="ew")
        _tk_button(box, "Add files...", self.add_ref_media).grid(
            row=0, column=1, padx=(6, 0))
        _tk_button(box, "Clear", self.clear_ref_media).grid(
            row=0, column=2, padx=(4, 0))
        row += 1
        opts = _tk_frame(sec)
        opts.grid(row=row, column=0, columnspan=2, sticky="ew", pady=(8, 0))
        opts.grid_columnconfigure(3, weight=1)
        _tk_label(opts, "Auflösung").grid(row=0, column=0, sticky="w")
        _tk_menu(opts, VIDEO_RESOLUTIONS,
                 ensure_var(self.state, "v_video_res", default="1080p"),
                 self._notify_change
                 ).grid(row=0, column=1, padx=(6, 12))
        _tk_check(opts, "Native Audio (generate_audio)",
                  ensure_var(self.state, "v_generate_audio", "bool", True)
                  ).grid(row=0, column=2)
        row += 1
        dur = _tk_frame(sec)
        dur.grid(row=row, column=0, columnspan=2, sticky="ew", pady=(6, 0))
        dur.grid_columnconfigure(1, weight=1)
        _tk_label(dur, "Dauer").grid(row=0, column=0, sticky="w")
        _tk_scale(dur, 2, 30, ensure_var(self.state, "v_duration", "dbl", 8.0),
                  command=lambda v: self._on_duration(v)
                  ).grid(row=0, column=1, sticky="ew", padx=8)
        self.duration_label = _tk_label(dur, "8 s")
        self.duration_label.configure(width=4, anchor="e")
        self.duration_label.grid(row=0, column=2)
        _tk_check(dur, "Auto-Länge (-1) wie Quellvideo",
                  ensure_var(self.state, "v_auto_duration", "bool", False)
                  ).grid(row=1, column=0, columnspan=3, sticky="w", pady=(4, 0))

    def _on_duration(self, value: float) -> None:
        self.duration_label.configure(text=f"{int(float(value))} s")
        self._notify_change()

    def _notify_change(self) -> None:
        callback = self.cb.get("on_state_change")
        if callable(callback):
            callback()

    # ------------------------------------------------ Referenzen / Frames
    def _ask_files(self, kinds: list[tuple[str, str]]) -> list[str]:
        from tkinter import filedialog
        return list(filedialog.askopenfilenames(title="Dateien wählen",
                                                filetypes=kinds))

    def add_refs(self) -> None:
        paths = self._ask_files([("Bilder", "*.png *.jpg *.jpeg *.webp"),
                                 ("Alle Dateien", "*.*")])
        for path in paths:
            if len(self.state["refs"]) >= MAX_REFS:
                break
            if path not in self.state["refs"]:
                self.state["refs"].append(path)
        self._refresh_refs()

    def _selected_ref(self) -> int:
        selection = self.refs_list.curselection()
        if selection:
            return int(selection[0])
        return len(self.state["refs"]) - 1

    def remove_ref(self) -> None:
        refs = self.state["refs"]
        if not refs:
            return
        idx = self._selected_ref()
        if 0 <= idx < len(refs):
            refs.pop(idx)
        self._refresh_refs()

    def _move_ref(self, delta: int) -> None:
        refs = self.state["refs"]
        idx = self._selected_ref()
        target = idx + delta
        if not (0 <= idx < len(refs)) or not (0 <= target < len(refs)):
            return
        refs[idx], refs[target] = refs[target], refs[idx]
        self._refresh_refs()
        self.refs_list.selection_clear(0, "end")
        self.refs_list.selection_set(target)

    def clear_refs(self) -> None:
        self.state["refs"] = []
        self._markup_base = None
        self._refresh_refs()

    def _refresh_refs(self) -> None:
        if not hasattr(self, "refs_list"):
            self.ensure_tab("Medien-Inputs")
        refs = self.state["refs"]
        self.refs_list.delete(0, "end")
        for idx, path in enumerate(refs):
            prefix = "#1 Basisbild" if idx == 0 else f"#{idx + 1} Referenz"
            self.refs_list.insert("end", f"{prefix}: {Path(path).name}")
        self.refs_label.configure(text=f"Referenz-Stack ({len(refs)}/{MAX_REFS})")
        first = refs[0] if refs else ""
        if not first:
            self._markup_base = None
            if hasattr(self.markup, "reset"):
                self.markup.reset()
        elif first != getattr(self, "_markup_base", None) and Path(first).is_file():
            self._markup_base = first
            self.markup.set_base_image(first)
        self._notify_change()

    def _pick_frame(self, key: str, label: Any) -> None:
        paths = self._ask_files([("Bilder", "*.png *.jpg *.jpeg *.webp"),
                                 ("Alle Dateien", "*.*")])
        if not paths:
            return
        self.state[key] = paths[0]
        label.configure(text=Path(paths[0]).name)
        self._notify_change()

    def _clear_frame(self, key: str, label: Any) -> None:
        self.state[key] = ""
        label.configure(text="—")
        self._notify_change()

    def add_ref_media(self) -> None:
        kinds = [("Medien", "*.mp4 *.mov *.webm *.png *.jpg *.jpeg *.webp"),
                 ("Alle Dateien", "*.*")]
        for path in self._ask_files(kinds):
            if len(self.state["ref_media"]) >= MAX_REFS:
                break
            if path not in self.state["ref_media"]:
                self.state["ref_media"].append(path)
        self._refresh_ref_media()

    def clear_ref_media(self) -> None:
        self.state["ref_media"] = []
        self._refresh_ref_media()

    def _refresh_ref_media(self) -> None:
        if not hasattr(self, "ref_media_label"):
            self.ensure_tab("Medien-Inputs")
        if not hasattr(self, "ref_media_label"):
            self._ensure_video_section()
        items = self.state["ref_media"]
        text = ", ".join(Path(p).name for p in items) if items else "—"
        self.ref_media_label.configure(text=text[:120])
        self._notify_change()

    def refresh_media_sections(self) -> None:
        if not hasattr(self, "video_section") or not hasattr(self, "image_section"):
            return
        media_type = MEDIA_LABEL_TO_TYPE.get(self.state["v_media_type"].get(),
                                             "image")
        if media_type in ("image", "image-edit"):
            self.video_section.grid_remove()
            self.image_section.grid(row=0, column=0, sticky="nsew")
        else:
            self._ensure_video_section()
            self.image_section.grid_remove()
            self.video_section.grid(row=0, column=0, sticky="nsew")

