"""Left column — compact generation controls.

Contains only what is needed to generate: Media Type, Model (entered
manually), Project Preset, Prompt, collapsible Advanced Options and the
Generate CTA. Provider setup / API keys live exclusively in File -> Config;
the provider dropdown there selects the active generation provider.
"""

from __future__ import annotations

import tkinter as tk
from pathlib import Path
from tkinter import ttk
from typing import Any

from ..theme import COLORS, SPACING
from .advanced_panel import AdvancedPanel
from .collapsible_section import CollapsibleSection
from .model_state_mixin import ModelStateMixin
from .model_capabilities_panel import ModelCapabilitiesPanel
from .model_slot_matrix import ModelSlotMatrix
from .parallel_config_builder import build_parallel_config
from .parallel_options_panel import ParallelOptionsPanel
from .project_gating import ProjectGateMixin
from .project_state_mixin import NO_ASSET, ProjectStateMixin
from .reference_slot_list import ReferenceSlotList
from .scroll_frame import ScrollFrame
from ...config_store import get_active_provider
from ...media_types import MEDIA_TYPE_LABELS, MEDIA_TYPES
from ...preset_loader import compose_prompt, empty_project, iter_entries
from ...providers import get_provider_def
from ...requirements_loader import empty_project as empty_requirements

NO_PRESET = "— none —"


class ControlPanel(ProjectStateMixin, ModelStateMixin, ProjectGateMixin, ttk.Frame):
    """Generation workspace controls (left split-pane column)."""

    def __init__(self, parent: Any, app: Any) -> None:
        super().__init__(parent, padding=(SPACING["pad_lg"], SPACING["pad_lg"]))
        self.app = app
        self._project_ready = False
        self._preset_doc: dict[str, Any] = empty_project()
        self._preset_path = ""
        self._entries: list[dict[str, Any]] = []
        self._req_doc: dict[str, Any] = empty_requirements()
        self._req_entries: list[dict[str, Any]] = []
        self._build()

    # --- layout ----------------------------------------------------------------
    def _build(self) -> None:
        # Scrollable column: expanded Advanced Options stay fully reachable.
        self.scroll = ScrollFrame(self)
        self.scroll.pack(fill="both", expand=True)
        self.body = self.scroll.body

        ttk.Label(self.body, text="Generation", style="Header.TLabel").pack(anchor="w")
        self.project_label = ttk.Label(self.body, text="Project: —")
        self.project_label.pack(anchor="w", pady=(2, 0))

        self.model_section = CollapsibleSection(
            self.body, "Modelle & Fähigkeiten (0/10)",
            initially_open=True)
        self.model_section.pack(fill="x", pady=(SPACING["pad"], 0))
        mbody = self.model_section.body
        self.model_var = tk.StringVar()
        # Rev. 116h: ONE block — up to 10 models entered manually, no search.
        self.model_matrix = ModelSlotMatrix(mbody, app=self.app)
        self.model_matrix.on_change = self._on_slots_changed
        self.model_matrix.pack(fill="x", pady=(2, SPACING["pad_sm"]))
        self.model_caps = ModelCapabilitiesPanel(
            mbody, on_change=self._refresh_model_title)
        self.model_caps.pack(fill="x", pady=(0, SPACING["pad_sm"]))
        self.model_var.trace_add("write", self._on_model_var_changed)


        ttk.Label(self.body, text="Media Type", style="Muted.TLabel").pack(
            anchor="w", pady=(SPACING["pad"], 0))
        self.media_var = tk.StringVar(value=MEDIA_TYPE_LABELS[MEDIA_TYPES[0]])
        self.media_box = ttk.Combobox(
            self.body, textvariable=self.media_var, state="readonly",
            values=[MEDIA_TYPE_LABELS[m] for m in MEDIA_TYPES])
        self.media_box.pack(fill="x", pady=(2, SPACING["pad_sm"]))
        self.media_box.bind("<<ComboboxSelected>>", lambda _e: self._on_media_change())

        provider_row = ttk.Frame(self.body)
        provider_row.pack(fill="x", pady=(0, SPACING["pad"]))
        self.provider_label = ttk.Label(provider_row, text="",
                                        style="Muted.TLabel")
        self.provider_label.pack(side="left", fill="x", expand=True)
        ttk.Button(provider_row, text="Config…", width=8,
                   command=self.app.open_config).pack(side="right")
        self._refresh_provider()

        ttk.Label(self.body, text="Asset Type (project requirements)",
                  style="Muted.TLabel").pack(anchor="w")
        self.asset_var = tk.StringVar(value=NO_ASSET)
        self.asset_box = ttk.Combobox(self.body, textvariable=self.asset_var,
                                      state="readonly")
        self.asset_box.pack(fill="x", pady=(2, SPACING["pad_sm"]))
        self.asset_box.bind("<<ComboboxSelected>>",
                            lambda _e: self._on_asset_change())
        self.asset_hint = ttk.Label(self.body, text="No project requirements loaded",
                                    style="Muted.TLabel")
        self.asset_hint.pack(anchor="w")

        ttk.Label(self.body, text="Project Preset",
                  style="Muted.TLabel").pack(anchor="w")
        self.preset_var = tk.StringVar(value=NO_PRESET)
        self.preset_box = ttk.Combobox(self.body, textvariable=self.preset_var,
                                       state="readonly")
        self.preset_box.pack(fill="x", pady=(2, SPACING["pad_sm"]))
        self.preset_box.bind("<<ComboboxSelected>>", lambda _e: self._on_preset_change())
        self.preset_hint = ttk.Label(self.body, text="", style="Muted.TLabel")
        self.preset_hint.pack(anchor="w")

        path_row = ttk.Frame(self.body)
        path_row.pack(fill="x", pady=(SPACING["pad_sm"], SPACING["pad"]))
        self.preset_path_label = ttk.Label(
            path_row, text="No project presets loaded", style="Muted.TLabel",
            width=10)
        self.preset_path_label.pack(side="left", fill="x", expand=True)
        ttk.Button(path_row, text="Change…", width=9,
                   command=self.app.load_presets_dialog).pack(side="right")

        ttk.Label(self.body, text="Prompt", style="Muted.TLabel").pack(anchor="w")
        prompt_frame = ttk.Frame(self.body)
        prompt_frame.pack(fill="x", pady=(2, SPACING["pad_sm"]))
        self.prompt_text = tk.Text(
            prompt_frame, height=5, wrap="word", bg=COLORS["surface"],
            fg=COLORS["fg"], insertbackground=COLORS["fg"],
            relief="flat", highlightthickness=1,
            highlightbackground=COLORS["border"],
            highlightcolor=COLORS["accent"])
        self.prompt_text.pack(fill="x", expand=True)

        # --- Rev. 116f unified single + parallel panels (always available) ---
        self.reference_panel = ReferenceSlotList(self.body)
        self.reference_panel.pack(fill="x", pady=(SPACING["pad_sm"], 0))
        self.parallel_options = ParallelOptionsPanel(self.body)
        self.parallel_options.pack(fill="x", pady=(SPACING["pad_sm"], 0))

        self.advanced = AdvancedPanel(self.body)
        self.advanced.pack(fill="x", pady=(SPACING["pad_sm"], SPACING["pad"]))
        self.advanced.on_change = self.update_estimate

        self.agent_var = tk.BooleanVar(value=False)
        self.agent_check = ttk.Checkbutton(
            self.body, text="Als strukturierten AI-Agent ausführen",
            variable=self.agent_var, state="disabled")
        self.agent_check.pack(anchor="w", pady=(SPACING["pad_sm"], 0))

        self.generate_btn = ttk.Button(self.body, text="Generate",
                                       style="Accent.TButton",
                                       command=self._on_generate)
        self.generate_btn.pack(fill="x", pady=(SPACING["pad_sm"], 0))

        self.estimate_label = ttk.Label(self.body, text="", style="Muted.TLabel")
        self.estimate_label.pack(anchor="w", pady=(2, 0))

        self.prompt_text.bind("<KeyRelease>", lambda _e: self.update_estimate())
        self._on_media_change()
        self.set_project_state(False)
        self.apply_config_defaults()

    # --- state updates -----------------------------------------------------------
    def media_type(self) -> str:
        """Currently selected media type key (image/video/audio/sound/music)."""
        label = self.media_var.get()
        for key, display in MEDIA_TYPE_LABELS.items():
            if display == label:
                return key
        return "image"

    def _on_media_change(self) -> None:
        mt = self.media_type()
        self.advanced.set_media_type(mt)
        self.reference_panel.set_media_type(mt)
        if self._project_ready:
            self._refresh_presets()
        self.update_estimate()

    # Model capability state methods live in ModelStateMixin
    # (model_state_mixin.py) — split out per AGENTS.md §2d.

    def _refresh_provider(self) -> None:
        pid = get_active_provider()
        pdef = get_provider_def(pid) if pid else None
        if pdef is None:
            self.provider_label.configure(
                text="Provider: not set — open File -> Config")
        else:
            self.provider_label.configure(text=f"Provider: {pdef.label} ({pid})")

    def _refresh_presets(self) -> None:
        mt = self.media_type()
        self._entries = iter_entries(self._preset_doc, mt)
        labels = [NO_PRESET] + [
            f"{e.get('area', '')} / {e.get('name', e.get('id', ''))}"
            for e in self._entries
        ]
        self.preset_box.configure(values=labels)
        self.preset_var.set(NO_PRESET)
        self.preset_hint.configure(text="")

    def _selected_preset(self) -> dict[str, Any] | None:
        label = self.preset_var.get()
        if label == NO_PRESET:
            return None
        for entry in self._entries:
            name = f"{entry.get('area', '')} / {entry.get('name', entry.get('id', ''))}"
            if name == label:
                return entry
        return None

    def _on_preset_change(self) -> None:
        entry = self._selected_preset()
        if entry is None:
            self.preset_hint.configure(text="")
            return
        self.preset_hint.configure(
            text=str(entry.get("description", ""))[:72] or "Preset selected")
        self.advanced.apply_default_options(entry.get("default_options") or {})
        self.apply_config_defaults()
        # Model stays manual — no preselection from the preset (Rev. 116e).

    def set_project_presets(self, doc: dict[str, Any], path: str) -> None:
        """Adopt a loaded project preset document (from File menu)."""
        self._preset_doc = doc
        self._preset_path = path
        name = str(doc.get("project_name") or "").strip()
        short = Path(path).name if path else ""
        if short:
            self.preset_path_label.configure(
                text=f"{name or 'Unnamed project'} · {short}")
        else:
            self.preset_path_label.configure(text=name or "No project config loaded")
        self._refresh_presets()
        self._refresh_project_label()

    # Project title + asset-type state methods live in ProjectStateMixin
    # (project_state_mixin.py) — split out per AGENTS.md §2d.

    def refresh_after_config(self) -> None:
        """Called after the Config dialog closes (provider / key / defaults)."""
        self._refresh_provider()
        self.refresh_ui_state()
        self.apply_config_defaults()
        self.model_matrix.refresh()

    # --- generation ------------------------------------------------------------------
    def build_request(self, prompt: str | None = None, *,
                      batch_count: int | None = None) -> dict[str, Any] | None:
        """Assemble the generation request from the current UI state.

        Returns ``None`` (after notifying the operator) when a required field
        is missing or invalid. ``prompt`` overrides the Prompt box and
        ``batch_count`` overrides the variants per generation — both used by
        Tools → *Batch generate from prompts file…*.
        """
        if not self._project_ready:
            self.app.notify("Bitte Projekt-JSON & Schema-JSON laden.", error=True)
            return None
        text = (self.prompt_text.get("1.0", "end")
                if prompt is None else prompt).strip()
        if not text:
            self.app.notify("Enter a prompt first.", error=True)
            return None
        model_id = self._primary_model_id()
        if model_id and model_id != self.model_var.get().strip():
            self.model_var.set(model_id)
        if not model_id:
            self.app.notify("Enter a model ID first.", error=True)
            return None
        entry = self._selected_preset()
        final_prompt = compose_prompt(entry, text) if entry else text
        try:
            options = self.advanced.get_options()
        except ValueError as exc:
            self.app.notify(str(exc), error=True)
            return None
        style = str(options.pop("style_prompt", "") or "").strip()
        negative = str(options.get("negative_prompt", "") or "").strip()
        if style:
            final_prompt = f"{style} {final_prompt}".strip()
        count = int(options.get("batch_count", 1) or 1)
        if batch_count is not None:
            count = max(1, int(batch_count))
            options["batch_count"] = count
        references = self.reference_panel.get_references()
        if references:
            problems = self.reference_panel.validate()
            if problems:
                self.app.notify(problems[0], error=True)
                return None
        parallel_config: dict[str, Any] = {}
        wants_parallel = bool(
            len(self.model_matrix.selected_models()) > 1
            or self.parallel_options.selected_media_types()
            or self.parallel_options.selected_presets()
            or self.parallel_options.selected_formats())
        if wants_parallel:
            parallel_config = build_parallel_config(
                model_id, entry, self.parallel_options, self.model_matrix)
        request = {
            "media_type": self.media_type(),
            "model": model_id,
            "provider": get_active_provider() or "auto",
            "prompt": final_prompt,
            "options": options,
            "batch_count": count,
            "system_prompt": style,
            "negative_prompt": negative,
            "asset_type": self._selected_asset() or {},
            "preset": entry or {},
            "agent_mode": bool(self.agent_var.get()),
            "references": references,
            "capabilities": self.model_caps.get_capabilities(),
        }
        if parallel_config:
            request["parallel"] = True
            request["parallel_config"] = parallel_config
        return request

    def _on_generate(self) -> None:
        request = self.build_request()
        if request is not None:
            self.app.start_generation(request)
