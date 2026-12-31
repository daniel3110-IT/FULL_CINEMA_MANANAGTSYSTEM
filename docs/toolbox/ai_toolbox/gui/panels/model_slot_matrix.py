"""Model slot matrix — enter and select 1 to 10 models for parallel runs.

Feature 2 (Rev. 116) + capabilities (Rev. 116c): each of the 10 rows holds a
selection checkbox, an editable model combobox backed by the catalog and a
provider dropdown. Picking a catalog model auto-fills the provider and shows
the model's capabilities (German labels) — everything visible in the main
Generation panel, no extra dialog.
"""

from __future__ import annotations

import tkinter as tk
from tkinter import ttk
from typing import Any

from ..theme import SPACING
from .collapsible_section import CollapsibleSection
from ...config_store import get_active_provider
from ...multi_model_config import get_model_slots, save_model_slots
from ...model_catalog import cap_label, capabilities_for, suggest_provider
from ...providers import list_available_providers
from ...validation import MAX_MODELS


class ModelSlotMatrix(ttk.Frame):
    """Editable checkbox matrix over 10 model slots (1-10) with capabilities."""

    def __init__(self, parent: Any, app: Any = None) -> None:
        super().__init__(parent)
        self.app = app
        self.on_change: Any = None
        self._rows: list[dict[str, Any]] = []
        self._providers = ["auto"] + list_available_providers()
        self.section = CollapsibleSection(
            self, f"Model slots (0/{MAX_MODELS}) — enter model IDs directly",
            initially_open=True)
        self.section.pack(fill="x")
        self._build()
        self.refresh()

    def _build(self) -> None:
        body = self.section.body
        grid = ttk.Frame(body)
        grid.pack(fill="x", pady=(2, SPACING["pad_sm"]))
        heads = ("#", "On", "Model ID", "Provider", "Capabilities")
        for col, head in enumerate(heads):
            ttk.Label(grid, text=head, style="Muted.TLabel").grid(
                row=0, column=col, sticky="w", padx=(0, SPACING["pad_sm"]))
        for i in range(1, MAX_MODELS + 1):
            enabled_var = tk.BooleanVar(value=False)
            model_var = tk.StringVar()
            provider_var = tk.StringVar(value="auto")
            caps_var = tk.StringVar(value="")
            ttk.Label(grid, text=str(i), style="Muted.TLabel").grid(
                row=i, column=0, sticky="w")
            ttk.Checkbutton(
                grid, variable=enabled_var, command=self._update_title).grid(
                row=i, column=1, sticky="w")
            ttk.Entry(grid, textvariable=model_var, width=26).grid(
                row=i, column=2, sticky="ew",
                padx=(SPACING["pad_sm"], SPACING["pad_sm"]))
            ttk.Combobox(grid, textvariable=provider_var, width=11,
                         values=self._providers, state="readonly").grid(
                row=i, column=3, sticky="w")
            ttk.Label(grid, textvariable=caps_var,
                      style="Muted.TLabel").grid(
                row=i, column=4, sticky="w", padx=(SPACING["pad_sm"], 0))
            model_var.trace_add("write", lambda *_, s=i: self._on_model_text(s))
            self._rows.append({"slot": i, "enabled": enabled_var,
                               "model_id": model_var,
                               "provider": provider_var,
                               "caps_var": caps_var})
        grid.columnconfigure(2, weight=1)
        btn_row = ttk.Frame(body)
        btn_row.pack(fill="x")
        ttk.Button(btn_row, text="Save slots", command=self.save_slots).pack(
            side="left")
        self.hint = ttk.Label(btn_row, text="", style="Muted.TLabel")
        self.hint.pack(side="left", padx=(SPACING["pad_sm"], 0))
        self._update_title()

    def _on_model_text(self, slot: int) -> None:
        """Manual model change — provider hint (if auto) + capabilities."""
        row = self._rows[slot - 1]
        suggested = suggest_provider(row["model_id"].get().strip())
        if suggested and row["provider"].get() in ("", "auto")                 and suggested in self._providers:
            row["provider"].set(suggested)
        self._refresh_caps(slot)
        self._update_title()

    def _refresh_caps(self, slot: int) -> None:
        """Show the capability labels of the slot's model id."""
        row = self._rows[slot - 1]
        caps = capabilities_for(row["model_id"].get().strip())
        text = ", ".join(cap_label(c) for c in caps[:4])
        if len(caps) > 4:
            text += f" +{len(caps) - 4}"
        row["caps_var"].set(text)

    def refresh(self) -> None:
        """Reload the rows from the persisted multi-model config."""
        active = get_active_provider() or "auto"
        for row, slot in zip(self._rows, get_model_slots()):
            row["enabled"].set(bool(slot.get("enabled")))
            row["model_id"].set(str(slot.get("model_id") or ""))
            provider = str(slot.get("provider") or "auto")
            if provider not in self._providers:
                provider = active if active in self._providers else "auto"
            row["provider"].set(provider)
            self._refresh_caps(row["slot"])
        self._update_title()

    def save_slots(self) -> None:
        """Persist the current rows (model IDs, providers, enabled flags)."""
        slots = [{
            "slot": int(row["slot"]),
            "model_id": row["model_id"].get().strip(),
            "provider": row["provider"].get().strip() or "auto",
            "enabled": bool(row["enabled"].get()),
        } for row in self._rows]
        save_model_slots(slots)
        self.hint.configure(
            text=f"Saved {sum(1 for s in slots if s['model_id'])} model ID(s).")
        self._update_title()

    def selected_models(self) -> list[dict[str, Any]]:
        """Return ticked rows that carry a model ID (live widget values)."""
        out: list[dict[str, Any]] = []
        for row in self._rows:
            if not row["enabled"].get():
                continue
            model_id = row["model_id"].get().strip()
            if not model_id:
                continue
            provider = row["provider"].get().strip()
            out.append({"slot": row["slot"], "model_id": model_id,
                        "provider": "" if provider == "auto" else provider,
                        "capabilities": capabilities_for(model_id)})
        self._update_title()
        return out

    def selected_model_ids(self) -> list[str]:
        """Return the selected model ids."""
        return [str(s["model_id"]) for s in self.selected_models()]

    def filled_models(self) -> list[dict[str, Any]]:
        """Rows that carry a model ID (ticked or not) — live values."""
        out: list[dict[str, Any]] = []
        for row in self._rows:
            model_id = row["model_id"].get().strip()
            if not model_id:
                continue
            provider = row["provider"].get().strip()
            out.append({"slot": row["slot"], "model_id": model_id,
                        "provider": "" if provider == "auto" else provider,
                        "capabilities": capabilities_for(model_id)})
        return out

    def set_first_free_model(self, model_id: str) -> None:
        """Put a model id into the first empty row (or row 1) and tick it."""
        target = next((r for r in self._rows
                       if not r["model_id"].get().strip()), None)
        if target is None:
            target = self._rows[0]
        target["enabled"].set(True)
        target["model_id"].set(model_id)
        self._on_model_text(int(target["slot"]))

    def _update_title(self) -> None:
        selected = sum(
            1 for row in self._rows
            if row["enabled"].get() and row["model_id"].get().strip())
        self.section.set_title(
            f"Model slots ({selected}/{MAX_MODELS}) — enter model IDs directly")
        cb = self.on_change
        if callable(cb):
            try:
                cb()
            except Exception:
                pass
