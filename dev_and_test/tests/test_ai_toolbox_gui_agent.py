"""Unit tests for the GUI agent bridge (Rev. 116d).

Covers the agent action plan executor: an AI agent drives the GUI exactly
like a human (same widget vars, build_request, start_generation).
Uses duck-typed fakes — no tkinter needed (headless CI).
"""

from __future__ import annotations

import json
import sys
import unittest
from pathlib import Path

REPO_ROOT = Path(__file__).resolve().parents[2]
if str(REPO_ROOT) not in sys.path:
    sys.path.insert(0, str(REPO_ROOT))

from docs.toolbox.ai_toolbox.agent_bridge import (  # noqa: E402
    GuiAgentBridge,
    GuiAgentRunner,
    parse_plan,
)


class FakeVar:
    def __init__(self, value: str = "") -> None:
        self._v = value

    def get(self) -> str:
        return self._v

    def set(self, value: str) -> None:
        self._v = value


class FakePrompt:
    def __init__(self) -> None:
        self._text = ""

    def delete(self, *_a: object) -> None:
        self._text = ""

    def insert(self, *_a: object) -> None:
        self._text = str(_a[-1])

    def get(self, *_a: object) -> str:
        return self._text


class FakeCaps:
    def __init__(self) -> None:
        self.caps: list[str] = []

    def set_capabilities(self, caps: list[str]) -> None:
        self.caps = list(caps)

    def get_capabilities(self) -> list[str]:
        return list(self.caps)

    def load_for_model(self, model_id: str) -> None:
        from docs.toolbox.ai_toolbox.model_catalog import capabilities_for
        self.caps = capabilities_for(model_id)


class FakeModeToggle:
    def __init__(self) -> None:
        self._mode = "simple"

    def mode(self) -> str:
        return self._mode

    def set_mode(self, mode: str) -> None:
        self._mode = mode


class FakeRefs:
    def __init__(self) -> None:
        self.refs: list[str] = []

    def get_references(self) -> list[str]:
        return list(self.refs)

    def clear(self) -> None:
        self.refs = []

    def add_reference(self, path: str) -> bool:
        self.refs.append(path)
        return True


class FakeAdvanced:
    def __init__(self) -> None:
        self.options: dict = {}

    def apply_default_options(self, opts: dict) -> None:
        self.options = dict(opts)


class FakeControlPanel:
    def __init__(self) -> None:
        self._media = "image"
        self.media_var = FakeVar("Image")
        self.model_var = FakeVar("")
        self.mode_toggle = FakeModeToggle()
        self.model_caps = FakeCaps()
        self.prompt_text = FakePrompt()
        self.reference_panel = FakeRefs()
        self.advanced = FakeAdvanced()

    def media_type(self) -> str:
        return self._media

    def _on_media_change(self) -> None:
        label = self.media_var.get()
        lookup = {"Image": "image", "Video": "video", "Voice": "audio",
                  "Sound / SFX": "sound", "Music": "music"}
        self._media = lookup.get(label, self._media)

    def _on_model_selected(self, model_id: str) -> None:
        self.model_caps.load_for_model(model_id)

    def _refresh_model_title(self) -> None:
        pass

    def update_estimate(self) -> None:
        pass

    def _apply_mode(self, mode: str) -> None:
        pass

    def build_request(self) -> dict:
        return {"prompt": self.prompt_text.get(),
                "model": self.model_var.get()}


class FakeWorker:
    is_running = False


class FakePreview:
    def files(self) -> list[str]:
        return []


class FakeWindow:
    def __init__(self) -> None:
        self.control_panel = FakeControlPanel()
        self.worker = FakeWorker()
        self.preview_panel = FakePreview()
        self.generated: list[dict] = []

    def start_generation(self, request: dict) -> None:
        self.generated.append(request)

    def after(self, _ms: int, cb) -> None:
        cb()  # synchronous stepping for tests


class ParsePlanTests(unittest.TestCase):
    def test_parse_list(self) -> None:
        plan = parse_plan(json.dumps([{"action": "state"}, 5]))
        self.assertEqual(plan, [{"action": "state"}])

    def test_parse_actions_wrapper(self) -> None:
        plan = parse_plan(json.dumps({"actions": [{"action": "wait"}]}))
        self.assertEqual(plan, [{"action": "wait"}])

    def test_parse_invalid(self) -> None:
        with self.assertRaises(ValueError):
            parse_plan(json.dumps({"nope": 1}))


class BridgeTests(unittest.TestCase):
    def setUp(self) -> None:
        self.win = FakeWindow()
        self.bridge = GuiAgentBridge(self.win)

    def test_state_snapshot(self) -> None:
        st = self.bridge.state()
        self.assertEqual(st["media_type"], "image")
        self.assertEqual(st["mode"], "simple")
        self.assertIn("running", st)

    def test_set_media_type_valid_and_invalid(self) -> None:
        res = self.bridge.apply({"action": "set_media_type",
                                 "value": "video"})
        self.assertTrue(res["ok"])
        self.assertEqual(self.win.control_panel.media_var.get(), "Video")
        bad = self.bridge.apply({"action": "set_media_type",
                                 "value": "bogus"})
        self.assertFalse(bad["ok"])

    def test_set_model_loads_capabilities(self) -> None:
        res = self.bridge.apply({"action": "set_model",
                                 "model": "fal-ai/flux/dev"})
        self.assertTrue(res["ok"])
        self.assertEqual(res["capabilities"],
                         ["image_generation", "image_reference"])
        self.assertEqual(self.win.control_panel.model_var.get(),
                         "fal-ai/flux/dev")

    def test_set_model_requires_model(self) -> None:
        res = self.bridge.apply({"action": "set_model"})
        self.assertFalse(res["ok"])

    def test_set_capabilities_override(self) -> None:
        res = self.bridge.apply({"action": "set_capabilities",
                                 "capabilities": ["text", "image_edit"]})
        self.assertTrue(res["ok"])
        self.assertEqual(self.win.control_panel.model_caps.get_capabilities(),
                         ["text", "image_edit"])

    def test_set_prompt(self) -> None:
        res = self.bridge.apply({"action": "set_prompt", "prompt": "Hallo"})
        self.assertTrue(res["ok"])
        self.assertEqual(self.bridge.state()["prompt"], "Hallo")

    def test_set_mode(self) -> None:
        self.assertTrue(self.bridge.apply(
            {"action": "set_mode", "value": "parallel"})["ok"])
        self.assertEqual(self.win.control_panel.mode_toggle.mode(), "parallel")
        self.assertFalse(self.bridge.apply(
            {"action": "set_mode", "value": "nope"})["ok"])

    def test_set_options(self) -> None:
        res = self.bridge.apply({"action": "set_options",
                                 "options": {"steps": 30}})
        self.assertTrue(res["ok"])
        self.assertEqual(self.win.control_panel.advanced.options,
                         {"steps": 30})

    def test_set_references(self) -> None:
        res = self.bridge.apply({"action": "set_references",
                                 "references": ["a.png", "b.png"]})
        self.assertTrue(res["ok"])
        self.assertEqual(self.win.control_panel.reference_panel.get_references(),
                         ["a.png", "b.png"])

    def test_generate_uses_build_request(self) -> None:
        self.bridge.apply({"action": "set_model", "model": "m1"})
        self.bridge.apply({"action": "set_prompt", "prompt": "p"})
        res = self.bridge.apply({"action": "generate"})
        self.assertTrue(res["ok"])
        self.assertEqual(len(self.win.generated), 1)
        self.assertEqual(self.win.generated[0], {"prompt": "p", "model": "m1"})

    def test_unknown_action(self) -> None:
        res = self.bridge.apply({"action": "fly"})
        self.assertFalse(res["ok"])
        self.assertIn("Unknown action", res["error"])


class RunnerTests(unittest.TestCase):
    def test_full_plan_runs_in_order(self) -> None:
        win = FakeWindow()
        runner = GuiAgentRunner(win)
        done: list = []
        plan = [
            {"action": "set_model", "model": "fal-ai/flux/dev"},
            {"action": "set_prompt", "prompt": "Poster"},
            {"action": "generate"},
            {"action": "wait"},
            {"action": "state"},
        ]
        runner.run(plan, on_done=done.append)
        self.assertEqual(len(done), 1)
        self.assertTrue(done[0]["ok"])
        self.assertEqual(len(win.generated), 1)
        actions = [r["action"] for r in done[0]["results"]]
        self.assertEqual(actions, ["set_model", "set_prompt", "generate",
                                   "wait", "state"])

    def test_runner_waits_for_busy_worker(self) -> None:
        class BusyWorker:
            def __init__(self) -> None:
                self.checks = 0

            @property
            def is_running(self) -> bool:
                self.checks += 1
                return self.checks <= 2  # busy for the first 2 polls

        win = FakeWindow()
        win.worker = BusyWorker()
        runner = GuiAgentRunner(win)
        done: list = []
        runner.run([{"action": "state"}], on_done=done.append)
        self.assertEqual(len(done), 1)
        self.assertTrue(done[0]["ok"])
        self.assertGreaterEqual(win.worker.checks, 3)


if __name__ == "__main__":
    unittest.main()
