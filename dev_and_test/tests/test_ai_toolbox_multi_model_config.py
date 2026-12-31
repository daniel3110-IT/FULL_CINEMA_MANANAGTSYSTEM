"""Unit tests for the multi-model slot configuration (Rev. 116).

Covers Feature 2: configure, save and select up to 10 models simultaneously.
Uses CINEHAUS_TOOLBOX_CONFIG_DIR to isolate the config store in a tempdir so
the real config.json is never touched.
"""

from __future__ import annotations

import os
import sys
import tempfile
import unittest
from pathlib import Path

REPO_ROOT = Path(__file__).resolve().parents[2]
if str(REPO_ROOT) not in sys.path:
    sys.path.insert(0, str(REPO_ROOT))


class MultiModelConfigTests(unittest.TestCase):
    """Model slot CRUD + persistence isolation."""

    def setUp(self) -> None:
        self._tmp = tempfile.TemporaryDirectory()
        self._old_env = os.environ.get("CINEHAUS_TOOLBOX_CONFIG_DIR")
        os.environ["CINEHAUS_TOOLBOX_CONFIG_DIR"] = self._tmp.name

    def tearDown(self) -> None:
        if self._old_env is None:
            os.environ.pop("CINEHAUS_TOOLBOX_CONFIG_DIR", None)
        else:
            os.environ["CINEHAUS_TOOLBOX_CONFIG_DIR"] = self._old_env
        self._tmp.cleanup()

    def test_default_slots_ten_empty(self) -> None:
        from docs.toolbox.ai_toolbox.multi_model_config import get_model_slots
        slots = get_model_slots()
        self.assertEqual(len(slots), 10)
        self.assertEqual([s["slot"] for s in slots], list(range(1, 11)))
        self.assertTrue(all(not s["enabled"] for s in slots))

    def test_set_and_read_slot(self) -> None:
        from docs.toolbox.ai_toolbox.multi_model_config import (
            get_model_slots, set_model_slot)
        self.assertTrue(set_model_slot(
            2, model_id="fal-ai/flux/dev", provider="fal_ai",
            enabled=True, label="Flux"))
        slots = get_model_slots()
        self.assertEqual(slots[1]["model_id"], "fal-ai/flux/dev")
        self.assertEqual(slots[1]["provider"], "fal_ai")
        self.assertTrue(slots[1]["enabled"])
        self.assertEqual(slots[1]["label"], "Flux")

    def test_slot_index_out_of_range(self) -> None:
        from docs.toolbox.ai_toolbox.multi_model_config import set_model_slot
        self.assertFalse(set_model_slot(0, model_id="x"))
        self.assertFalse(set_model_slot(11, model_id="x"))

    def test_save_limits_to_ten(self) -> None:
        from docs.toolbox.ai_toolbox.multi_model_config import (
            get_model_slots, save_model_slots)
        slots = [{"slot": i, "model_id": f"m{i}", "provider": "openrouter",
                  "enabled": True} for i in range(1, 15)]
        save_model_slots(slots)
        saved = get_model_slots()
        self.assertEqual(len(saved), 10)
        self.assertEqual(saved[-1]["model_id"], "m10")

    def test_enabled_model_slots_filters(self) -> None:
        from docs.toolbox.ai_toolbox.multi_model_config import (
            enabled_model_slots, save_model_slots)
        save_model_slots([
            {"slot": 1, "model_id": "a", "provider": "openrouter",
             "enabled": True},
            {"slot": 2, "model_id": "b", "provider": "openrouter",
             "enabled": False},
            {"slot": 3, "model_id": "", "provider": "openrouter",
             "enabled": True},
        ])
        enabled = enabled_model_slots()
        self.assertEqual([s["model_id"] for s in enabled], ["a"])

    def test_clear_model_slot(self) -> None:
        from docs.toolbox.ai_toolbox.multi_model_config import (
            clear_model_slot, get_model_slots, set_model_slot)
        set_model_slot(1, model_id="m1", provider="openai", enabled=True)
        self.assertTrue(clear_model_slot(1))
        self.assertEqual(get_model_slots()[0]["model_id"], "")

    def test_model_ids_and_provider_lookup(self) -> None:
        from docs.toolbox.ai_toolbox.multi_model_config import (
            model_ids_for_slots, provider_for_model)
        slots = [
            {"slot": 1, "model_id": "a", "provider": "openai",
             "enabled": True},
            {"slot": 2, "model_id": "b", "provider": "fal_ai",
             "enabled": True},
        ]
        self.assertEqual(model_ids_for_slots(slots), ["a", "b"])
        self.assertEqual(provider_for_model(slots, "b"), "fal_ai")
        self.assertEqual(provider_for_model(slots, "zzz"), "")

    def test_ui_mode_default_and_roundtrip(self) -> None:
        from docs.toolbox.ai_toolbox.config_store import get_ui_mode, set_ui_mode
        self.assertEqual(get_ui_mode(), "simple")
        set_ui_mode("parallel")
        self.assertEqual(get_ui_mode(), "parallel")
        set_ui_mode("bogus")
        self.assertEqual(get_ui_mode(), "simple")


if __name__ == "__main__":
    unittest.main()
