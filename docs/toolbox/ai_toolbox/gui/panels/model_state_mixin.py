"""Model + capability state mixin for the ControlPanel (Rev. 116c).

Extracted from ``control_panel.py`` to keep that file under the 350-line cap
(AGENTS.md §2d). Handles the model search selection (capability auto-load +
provider suggestion) and the live section-title summary.
"""

from __future__ import annotations

from typing import Any

from ...config_store import get_active_provider


class ModelStateMixin:
    """Model selection + capability summary state (ControlPanel mixin)."""

    def _on_model_selected(self, model_id: str) -> None:
        """Auto-load capabilities + suggest the provider for a catalog model."""
        from ...model_catalog import suggest_provider
        self.model_caps.load_for_model(model_id)
        suggested = suggest_provider(model_id)
        if suggested:
            self._apply_provider_hint(suggested)
        self._refresh_model_title()

    def _apply_provider_hint(self, provider_id: str) -> None:
        """Switch the active provider to the model's catalogue provider."""
        from ...config_store import set_active_provider
        from ...providers import list_available_providers
        if provider_id == get_active_provider():
            return
        if provider_id in list_available_providers():
            set_active_provider(provider_id)
            self._refresh_provider()

    def _on_model_var_changed(self, *_args: Any) -> None:
        self._refresh_model_title()

    def _on_slots_changed(self) -> None:
        """Keep model_var + capabilities in sync with the first slot model."""
        if getattr(self, "_slots_sync_busy", False):
            return
        self._slots_sync_busy = True
        try:
            primary = self._primary_model_id()
            if primary != self.model_var.get().strip():
                self.model_var.set(primary)
                self.model_caps.load_for_model(primary)
        finally:
            self._slots_sync_busy = False
        self._refresh_model_title()

    def _primary_model_id(self) -> str:
        """Primary model: first ticked slot, else first filled slot."""
        matrix = getattr(self, "model_matrix", None)
        if matrix is not None:
            picks = matrix.selected_models()
            if picks:
                return str(picks[0]["model_id"])
            filled = matrix.filled_models()
            if filled:
                return str(filled[0]["model_id"])
        return self.model_var.get().strip()

    def _refresh_model_title(self) -> None:
        """Section title carries the model + capability summary (also collapsed)."""
        from ...model_catalog import cap_label
        from ...validation import MAX_MODELS
        matrix = getattr(self, "model_matrix", None)
        filled = len(matrix.filled_models()) if matrix is not None else 0
        mid = self.model_var.get().strip()
        if not mid:
            self.model_section.set_title(
                f"Modelle & Fähigkeiten ({filled}/{MAX_MODELS})")
            return
        caps = self.model_caps.get_capabilities()
        labels = ", ".join(cap_label(c) for c in caps[:3])
        more = f" +{len(caps) - 3}" if len(caps) > 3 else ""
        suffix = f" · {labels}{more}" if caps else ""
        self.model_section.set_title(
            f"Modelle & Fähigkeiten ({filled}/{MAX_MODELS}) — {mid}{suffix}")
