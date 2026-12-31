"""Project title + asset-type state mixin for the ControlPanel (Rev. 116).

Extracted from ``control_panel.py`` to keep that file under the 350-line cap
(AGENTS.md §2d). Mixed into ``ControlPanel`` — handles the project title from
the loaded JSON docs and the Asset Type dropdown (project requirements).
"""

from __future__ import annotations

from typing import Any

from ...media_types import MEDIA_TYPE_LABELS

NO_ASSET = "— none —"


class ProjectStateMixin:
    """Project title + asset-type dropdown state (ControlPanel mixin)."""

    # --- project title (from the loaded JSON files) ---------------------------
    def project_name(self) -> str:
        """Project title: requirements JSON first, then presets JSON."""
        req = str(self._req_doc.get("project_name") or "").strip()
        if req:
            return req
        return str(self._preset_doc.get("project_name") or "").strip()

    def _refresh_project_label(self) -> None:
        name = self.project_name()
        self.project_label.configure(
            text=f"Project: {name}" if name else "Project: —")

    # --- project requirements (asset types) -------------------------------------
    def set_project_requirements(self, doc: dict[str, Any], path: str) -> None:
        """Adopt a loaded project requirements document (asset types)."""
        self._req_doc = doc
        self._req_entries = [e for e in doc.get("asset_types", [])
                             if isinstance(e, dict)]
        labels = [NO_ASSET] + [
            f"{e.get('label', e.get('id', ''))} ({e.get('id', '')})"
            for e in self._req_entries
        ]
        self.asset_box.configure(values=labels)
        self.asset_var.set(NO_ASSET)
        if self._req_entries:
            name = doc.get("project_name") or "project"
            self.asset_hint.configure(
                text=f"{len(self._req_entries)} asset types from {name}")
        else:
            self.asset_hint.configure(text="No project requirements loaded")
        self._refresh_project_label()

    def _selected_asset(self) -> dict[str, Any] | None:
        label = self.asset_var.get()
        if label == NO_ASSET:
            return None
        for entry in self._req_entries:
            cand = (f"{entry.get('label', entry.get('id', ''))} "
                    f"({entry.get('id', '')})")
            if cand == label:
                return entry
        return None

    def _on_asset_change(self) -> None:
        entry = self._selected_asset()
        if entry is None:
            return
        media = str(entry.get("media_type") or "")
        if media in MEDIA_TYPE_LABELS:
            self.media_var.set(MEDIA_TYPE_LABELS[media])
            self._on_media_change()
        formats = ", ".join(entry.get("formats", [])) or "—"
        desc = str(entry.get("description") or "")
        hint = f"Formats: {formats}"
        if media == "document":
            hint += " · document type (no generation modality)"
        elif desc:
            hint += f" · {desc}"
        self.asset_hint.configure(text=hint[:96])
        self.advanced.apply_default_options(entry.get("default_options") or {})
        self.apply_config_defaults()
