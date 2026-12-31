"""GUI agent bridge — an AI agent drives the GUI exactly like a human (Rev. 116d).

The agent works on the SAME window the user sees: every action goes through
the same widget variables, the same ``build_request`` and the same
``MainWindow.start_generation`` a mouse click would use. No tkinter import
here (pure logic on duck-typed widgets) so the bridge is unit-testable
headless and safe on the Tk thread.

Action plan (JSON list, or {"actions": [...]}):

    [
      {"action": "set_media_type", "value": "image"},
      {"action": "set_model", "model": "fal-ai/flux/dev"},
      {"action": "set_capabilities",
       "capabilities": ["image_generation", "image_reference"]},
      {"action": "set_prompt", "prompt": "Cinema poster, neon rain"},
      {"action": "set_options", "options": {"steps": 30, "width": 1080}},
      {"action": "generate"},
      {"action": "wait"},
      {"action": "state"}
    ]

CLI: ``python -m docs.toolbox.ai_toolbox gui-script --file plan.json``
"""

from __future__ import annotations

import json
from typing import Any

from .media_types import MEDIA_TYPE_LABELS


def parse_plan(text: str) -> list[dict[str, Any]]:
    """Parse a JSON action plan → list of action dicts (ValueError on bad input)."""
    doc = json.loads(text)
    if isinstance(doc, dict) and isinstance(doc.get("actions"), list):
        doc = doc["actions"]
    if not isinstance(doc, list):
        raise ValueError(
            "Action plan must be a JSON list or {'actions': [...]}")
    return [a for a in doc if isinstance(a, dict)]


class GuiAgentBridge:
    """Applies agent actions to a live MainWindow (duck-typed for tests)."""

    def __init__(self, window: Any) -> None:
        self.window = window

    # --- state ------------------------------------------------------------
    def state(self) -> dict[str, Any]:
        """Snapshot of the GUI state (same values the widgets show)."""
        cp = self.window.control_panel
        files_fn = getattr(getattr(self.window, "preview_panel", None),
                           "files", None)
        files = files_fn() if callable(files_fn) else []
        return {
            "media_type": cp.media_type(),
            "model": cp.model_var.get().strip(),
            "mode": (cp.mode_toggle.mode()
                     if getattr(cp, "mode_toggle", None) is not None
                     else "unified"),
            "capabilities": cp.model_caps.get_capabilities(),
            "prompt": cp.prompt_text.get("1.0", "end").strip(),
            "references": cp.reference_panel.get_references(),
            "running": bool(getattr(self.window.worker, "is_running", False)),
            "files": list(files or []),
        }

    # --- actions ----------------------------------------------------------
    def apply(self, action: dict[str, Any]) -> dict[str, Any]:
        """Execute ONE action dict → {'ok': bool, ...} (never raises)."""
        name = str(action.get("action") or "").strip().lower()
        handler = {
            "state": self._state,
            "set_media_type": self._set_media_type,
            "set_model": self._set_model,
            "set_capabilities": self._set_capabilities,
            "set_prompt": self._set_prompt,
            "set_mode": self._set_mode,
            "set_options": self._set_options,
            "set_references": self._set_references,
            "generate": self._generate,
            "wait": self._wait,
        }.get(name)
        if handler is None:
            return {"ok": False, "error": f"Unknown action: {name!r}"}
        try:
            return handler(action)
        except Exception as exc:
            return {"ok": False, "error": f"{type(exc).__name__}: {exc}"}

    def _state(self, action: dict[str, Any]) -> dict[str, Any]:
        return {"ok": True, "state": self.state()}

    def _set_media_type(self, action: dict[str, Any]) -> dict[str, Any]:
        key = str(action.get("value") or "").strip().lower()
        label = MEDIA_TYPE_LABELS.get(key)
        if label is None:
            return {"ok": False,
                    "error": f"Unknown media type: {key!r} "
                             f"(known: {', '.join(MEDIA_TYPE_LABELS)})"}
        cp = self.window.control_panel
        cp.media_var.set(label)
        cp._on_media_change()
        return {"ok": True, "media_type": key}

    def _set_model(self, action: dict[str, Any]) -> dict[str, Any]:
        model_id = str(action.get("model") or action.get("value") or "").strip()
        if not model_id:
            return {"ok": False, "error": "Missing 'model'"}
        cp = self.window.control_panel
        cp.model_var.set(model_id)
        cp._on_model_selected(model_id)  # caps auto-load + provider hint
        matrix = getattr(cp, "model_matrix", None)
        if matrix is not None and hasattr(matrix, "set_first_free_model"):
            matrix.set_first_free_model(model_id)
        return {"ok": True, "model": model_id,
                "capabilities": cp.model_caps.get_capabilities()}

    def _set_capabilities(self, action: dict[str, Any]) -> dict[str, Any]:
        caps = action.get("capabilities") or []
        caps = [str(c) for c in caps if isinstance(c, str)]
        cp = self.window.control_panel
        cp.model_caps.set_capabilities(caps)
        cp._refresh_model_title()
        return {"ok": True, "capabilities": cp.model_caps.get_capabilities()}

    def _set_prompt(self, action: dict[str, Any]) -> dict[str, Any]:
        prompt = str(action.get("prompt") or action.get("value") or "")
        cp = self.window.control_panel
        cp.prompt_text.delete("1.0", "end")
        cp.prompt_text.insert("1.0", prompt)
        cp.update_estimate()
        return {"ok": True}

    def _set_mode(self, action: dict[str, Any]) -> dict[str, Any]:
        mode = str(action.get("value") or "simple").strip().lower()
        if mode not in ("simple", "parallel"):
            return {"ok": False, "error": f"Unknown mode: {mode!r}"}
        cp = self.window.control_panel
        toggle = getattr(cp, "mode_toggle", None)
        if toggle is None:
            return {"ok": False,
                    "error": "Mode toggle removed — unified single + "
                             "parallel UI (Rev. 116f)"}
        toggle.set_mode(mode)
        cp._apply_mode(mode)
        return {"ok": True, "mode": mode}

    def _set_options(self, action: dict[str, Any]) -> dict[str, Any]:
        options = action.get("options")
        if not isinstance(options, dict):
            return {"ok": False, "error": "'options' must be an object"}
        cp = self.window.control_panel
        cp.advanced.apply_default_options(dict(options))
        return {"ok": True, "options": dict(options)}

    def _set_references(self, action: dict[str, Any]) -> dict[str, Any]:
        refs = action.get("references") or []
        refs = [str(r) for r in refs if isinstance(r, str)]
        cp = self.window.control_panel
        cp.reference_panel.clear()
        added = [r for r in refs if cp.reference_panel.add_reference(r)]
        return {"ok": True, "references": added}

    def _generate(self, action: dict[str, Any]) -> dict[str, Any]:
        cp = self.window.control_panel
        request = cp.build_request()
        if request is None:
            return {"ok": False,
                    "error": "build_request returned None "
                             "(prompt/model/project state invalid)"}
        self.window.start_generation(request)
        return {"ok": True, "started": True}

    def _wait(self, action: dict[str, Any]) -> dict[str, Any]:
        return {"ok": True, "running": bool(
            getattr(self.window.worker, "is_running", False))}


class GuiAgentRunner:
    """Sequential executor for an action plan on the Tk main loop."""

    POLL_MS = 200

    def __init__(self, window: Any, bridge: GuiAgentBridge | None = None,
                 delay_ms: int = 60) -> None:
        self.window = window
        self.bridge = bridge or GuiAgentBridge(window)
        self.delay_ms = delay_ms
        self.results: list[dict[str, Any]] = []
        self._queue: list[dict[str, Any]] = []
        self._on_done: Any = None

    def run(self, actions: list[dict[str, Any]], on_done: Any = None) -> None:
        """Start executing ``actions`` sequentially (non-blocking)."""
        self._queue = [a for a in actions if isinstance(a, dict)]
        self.results = []
        self._on_done = on_done
        self.window.after(self.delay_ms, self._step)

    def _step(self) -> None:
        if getattr(self.window.worker, "is_running", False):
            self.window.after(self.POLL_MS, self._step)
            return
        if not self._queue:
            summary = {"ok": all(r.get("ok", False) for r in self.results),
                       "results": self.results}
            if callable(self._on_done):
                self._on_done(summary)
            return
        action = self._queue.pop(0)
        result = self.bridge.apply(action)
        result["action"] = str(action.get("action") or "").strip().lower()
        self.results.append(result)
        self.window.after(self.delay_ms, self._step)
