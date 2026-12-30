"""Strict project gating for the ControlPanel — schema-validated UI state.

Nothing (asset types, presets, Generate, agent mode) may be selectable unless
the project JSON AND ``configproject.schema.json`` were loaded and validated
by ``config_manager.ConfigManager``. Also renders the cost/token preview.
"""

from __future__ import annotations

from typing import Any

from ...budget import estimate_cost
from ...config_store import get_active_provider, get_default_batch_count
from ...providers import get_provider_def
from ...secrets import VAULT

NOT_READY = "Bitte Projekt-JSON & Schema-JSON laden."


class ProjectGateMixin:
    """Mixed into ControlPanel: dropdowns/CTA stay dead until config is valid."""

    def is_project_ready(self) -> bool:
        """True only when project JSON + schema were loaded and validated."""
        return bool(getattr(self, "_project_ready", False))

    def requirements_document(self) -> dict[str, Any]:
        """Currently loaded requirements document (asset types + formats)."""
        return self._req_doc

    def presets_document(self) -> dict[str, Any]:
        """Currently loaded project preset document."""
        return self._preset_doc

    def set_project_state(self, valid: bool, reason: str = "") -> None:
        """Gate the UI — nothing is selectable until config + schema are valid."""
        self._project_ready = bool(valid)
        state = "readonly" if valid else "disabled"
        self.asset_box.configure(state=state)
        self.preset_box.configure(state=state)
        if not valid:
            self.asset_box.configure(values=[])
            self.preset_box.configure(values=[])
            self.asset_var.set("")
            self.preset_var.set("")
            self._entries, self._req_entries = [], []
            self.asset_hint.configure(text=NOT_READY)
            self.agent_var.set(False)
        self.preset_hint.configure(text="" if valid else str(reason)[:96])
        self.refresh_ui_state()

    def refresh_ui_state(self) -> None:
        """Generate needs valid config; agent mode additionally needs a vault key."""
        pid = get_active_provider()
        pdef = get_provider_def(pid) if pid else None
        key_ok = bool(pdef) and (not pdef.requires_key or VAULT.has_key(pid))
        if self._project_ready:
            self.generate_btn.configure(state="normal")
            self.agent_check.configure(state="normal" if key_ok else "disabled")
        else:
            self.generate_btn.configure(state="disabled")
            self.agent_check.configure(state="disabled")
        if not key_ok:
            self.agent_var.set(False)
        self.update_estimate()

    def update_estimate(self) -> None:
        """Cost/token preview under the Generate CTA (informational only)."""
        try:
            options = self.advanced.get_options()
        except ValueError:
            options = {}
        batch = max(1, int(options.get("batch_count", 1) or 1))
        provider = get_active_provider() or ""
        est = estimate_cost(provider, self.media_type(), batch) if provider else 0.0
        chars = len(self.prompt_text.get("1.0", "end").strip())
        tokens = max(1, chars // 4) if chars else 0
        self.estimate_label.configure(
            text=f"Estimate: {batch} variant(s) · ≈ ${est:.4f} · prompt ≈ {tokens} tokens")

    def apply_config_defaults(self) -> None:
        """Pin optional fixed defaults from config.json (Config -> Defaults)."""
        count = get_default_batch_count()
        if count:
            self.advanced.set_batch_count(count)
        self.update_estimate()
