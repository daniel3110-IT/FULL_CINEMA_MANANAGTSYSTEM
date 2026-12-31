"""Unit tests for the CLI config parity commands (Rev. 116i).

Covers: config show/set, slots list/set/clear, providers active/list,
budget show (incl. total) — the same config.json the GUI reads/writes.
"""

from __future__ import annotations

import contextlib
import io
import os
import sys
import tempfile
import unittest
from pathlib import Path

REPO_ROOT = Path(__file__).resolve().parents[2]
if str(REPO_ROOT) not in sys.path:
    sys.path.insert(0, str(REPO_ROOT))


def _run(argv: list[str], stdin_text: str | None = None) -> tuple[int, str]:
    """Parse + dispatch a CLI config command, capturing stdout."""
    from docs.toolbox.ai_toolbox.cli import _build_parser
    from docs.toolbox.ai_toolbox.cli_config import dispatch_config
    ns = _build_parser().parse_args(argv)
    buf = io.StringIO()
    old_stdin = sys.stdin
    if stdin_text is not None:
        sys.stdin = io.StringIO(stdin_text)
    try:
        with contextlib.redirect_stdout(buf):
            rc = dispatch_config(ns)
    finally:
        sys.stdin = old_stdin
    return rc, buf.getvalue()


class CliConfigTests(unittest.TestCase):
    """Bidirectional GUI <-> CMD config parity via config_store."""

    def setUp(self) -> None:
        self._tmp = tempfile.TemporaryDirectory()
        self._old = os.environ.get("CINEHAUS_TOOLBOX_CONFIG_DIR")
        os.environ["CINEHAUS_TOOLBOX_CONFIG_DIR"] = self._tmp.name

    def tearDown(self) -> None:
        if self._old is None:
            os.environ.pop("CINEHAUS_TOOLBOX_CONFIG_DIR", None)
        else:
            os.environ["CINEHAUS_TOOLBOX_CONFIG_DIR"] = self._old
        self._tmp.cleanup()

    # --- config show/set -------------------------------------------------
    def test_config_show_json_has_expected_keys(self) -> None:
        import json
        rc, out = _run(["config", "show", "--json"])
        self.assertEqual(rc, 0)
        snap = json.loads(out)
        for key in ("active_provider", "output_dir", "model_slots",
                    "custom_models", "budget", "defaults", "ui_mode"):
            self.assertIn(key, snap)

    def test_config_set_roundtrip(self) -> None:
        from docs.toolbox.ai_toolbox import config_store as cs
        rc, _ = _run(["config", "set", "active_provider", "fal_ai"])
        self.assertEqual(rc, 0)
        self.assertEqual(cs.get_active_provider(), "fal_ai")
        rc, _ = _run(["config", "set", "defaults.batch_count", "2"])
        self.assertEqual(rc, 0)
        self.assertEqual(cs.get_default_batch_count(), 2)
        rc, _ = _run(["config", "set", "budget.total", "12.5"])
        self.assertEqual(rc, 0)
        self.assertEqual(cs.get_budget_total(), 12.5)

    def test_config_set_unknown_key_rejected(self) -> None:
        rc, out = _run(["config", "set", "nonsense", "1"])
        self.assertEqual(rc, 1)
        self.assertIn("Unknown key", out)

    # --- slots -----------------------------------------------------------
    def test_slots_set_list_clear(self) -> None:
        rc, _ = _run(["slots", "set", "1", "--model", "my-model",
                      "--provider", "fal_ai", "--on"])
        self.assertEqual(rc, 0)
        rc, out = _run(["slots", "list"])
        self.assertIn("my-model", out)
        self.assertIn("[on ]", out)
        rc, _ = _run(["slots", "clear", "1"])
        self.assertEqual(rc, 0)
        rc, out = _run(["slots", "list", "--json"])
        self.assertNotIn("my-model", out)

    def test_slots_invalid_index(self) -> None:
        rc, out = _run(["slots", "set", "99", "--model", "x"])
        self.assertEqual(rc, 1)
        self.assertIn("1-10", out)

    # --- providers -------------------------------------------------------
    def test_providers_active(self) -> None:
        from docs.toolbox.ai_toolbox import config_store as cs
        rc, _ = _run(["providers", "active", "openrouter"])
        self.assertEqual(rc, 0)
        self.assertEqual(cs.get_active_provider(), "openrouter")
        rc, out = _run(["providers", "list"])
        self.assertIn("Active: openrouter", out)

    def test_providers_add_list_remove(self) -> None:
        rc, _ = _run(["providers", "add", "mylocal",
                      "http://127.0.0.1:9999", "--models", "m1,m2"])
        self.assertEqual(rc, 0)
        rc, out = _run(["providers", "list"])
        self.assertIn("mylocal", out)
        rc, _ = _run(["providers", "remove", "mylocal"])
        self.assertEqual(rc, 0)

    # --- budget ----------------------------------------------------------
    def test_budget_show_includes_total(self) -> None:
        import json
        rc, out = _run(["budget", "show"])
        self.assertEqual(rc, 0)
        report = json.loads(out)
        self.assertIn("total_cap", report)
        self.assertIn("total_spent", report)

    def test_budget_set_cap(self) -> None:
        from docs.toolbox.ai_toolbox import config_store as cs
        rc, _ = _run(["budget", "set", "daily", "openrouter", "5.0"])
        self.assertEqual(rc, 0)
        self.assertEqual(cs.get_budget_caps()["daily"]["openrouter"], 5.0)

    # --- keys (security: never echo the value) ---------------------------
    def test_keys_set_stdin_status_remove_never_echo_key(self) -> None:
        from docs.toolbox.ai_toolbox import secrets
        saved = secrets._keyring
        old_key = os.environ.pop("OPENROUTER_API_KEY", None)
        secrets._keyring = None  # force the fallback-file store for the test
        try:
            rc, out = _run(["keys", "set", "openrouter", "--stdin"],
                           stdin_text="sk-test-xyz\n")
            self.assertEqual(rc, 0)
            self.assertNotIn("sk-test-xyz", out)
            rc, status_out = _run(["keys", "status", "--json"])
            self.assertEqual(rc, 0)
            self.assertIn("openrouter", status_out)
            self.assertIn(secrets.CONFIGURED_FILE, status_out)
            self.assertNotIn("sk-test-xyz", status_out)
            rc, cfg_out = _run(["config", "show", "--json"])
            self.assertNotIn("sk-test-xyz", cfg_out)
            self.assertEqual(secrets.get_api_key("openrouter"),
                             "sk-test-xyz")
            rc, rm_out = _run(["keys", "remove", "openrouter"])
            self.assertEqual(rc, 0)
            self.assertNotIn("sk-test-xyz", rm_out)
            self.assertIsNone(secrets.get_api_key("openrouter"))
        finally:
            secrets._keyring = saved
            if old_key is not None:
                os.environ["OPENROUTER_API_KEY"] = old_key

    def test_keys_set_requires_provider(self) -> None:
        rc, out = _run(["keys", "set", "--stdin"], stdin_text="x")
        self.assertEqual(rc, 1)
        self.assertIn("provider", out.lower())

    def test_keys_set_empty_key_rejected(self) -> None:
        rc, out = _run(["keys", "set", "openrouter", "--stdin"],
                       stdin_text="   \n")
        self.assertEqual(rc, 1)
        self.assertIn("Empty key", out)


if __name__ == "__main__":
    unittest.main()
