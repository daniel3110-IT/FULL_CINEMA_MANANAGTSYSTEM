"""Static guards for the AI Toolbox keyring diagnostics (docs/toolbox/ai_toolbox).

Stdlib only - no keyring package, no secret service and no display needed.
Covers the "Cannot save: OS keyring is not available" diagnosis path:

  detect    a missing package and keyring's fail/null backend are reported as
            "unavailable" (the class name alone would wrongly report True)
  message   the unavailable message names the env-var fallback and a
            copy-pasteable install command for the running interpreter
  status    ``status.collect_status()`` exposes available/backend/diagnosis
  ui        the Config dialog shows the diagnosis instead of a bare
            "unavailable" label, and the docs carry the troubleshooting row
"""
import sys
import types
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent
if str(ROOT) not in sys.path:
    sys.path.insert(0, str(ROOT))

TOOLBOX = ROOT / "docs" / "toolbox" / "ai_toolbox"

from docs.toolbox.ai_toolbox import secrets  # noqa: E402


def _backend(module: str, label: str) -> object:
    """Build a keyring-backend look-alike (module + class name + ``name``)."""
    cls = type("Keyring", (), {"name": label})
    cls.__module__ = module
    return cls()


class DetectTest(unittest.TestCase):
    def setUp(self) -> None:
        self._saved = secrets._keyring

    def tearDown(self) -> None:
        secrets._keyring = self._saved

    def test_missing_package_is_unavailable(self) -> None:
        secrets._keyring = None
        self.assertFalse(secrets.keyring_available())
        self.assertEqual(secrets.keyring_backend_name(), "unavailable")
        self.assertIn("not installed", secrets.keyring_diagnosis())

    def test_fail_backend_is_unavailable(self) -> None:
        fail = _backend("keyring.backends.fail", "fail Keyring")
        secrets._keyring = types.SimpleNamespace(get_keyring=lambda: fail,
                                                 get_password=lambda *a: None)
        self.assertFalse(secrets.keyring_available(), "fail backend must never count")
        self.assertIn("fail Keyring", secrets.keyring_diagnosis())

    def test_null_backend_is_unavailable(self) -> None:
        null = _backend("keyring.backends.null", "null Keyring")
        secrets._keyring = types.SimpleNamespace(get_keyring=lambda: null,
                                                 get_password=lambda *a: None)
        self.assertFalse(secrets.keyring_available())

    def test_real_backend_is_available(self) -> None:
        real = _backend("keyring.backends.SecretService", "SecretService Keyring")
        secrets._keyring = types.SimpleNamespace(get_keyring=lambda: real,
                                                 get_password=lambda *a: None)
        self.assertTrue(secrets.keyring_available())
        self.assertEqual(secrets.keyring_backend_name(), "SecretService Keyring")
        self.assertEqual(secrets.keyring_diagnosis(), "")


class MessageTest(unittest.TestCase):
    def test_env_var_name(self) -> None:
        self.assertEqual(secrets.env_var_name("openrouter"), "OPENROUTER_API_KEY")
        self.assertEqual(secrets.env_var_name("fal_ai"), "FAL_AI_API_KEY")

    def test_unavailable_message_is_actionable(self) -> None:
        message = secrets.keyring_unavailable_message("openrouter")
        self.assertIn("OS keyring is not available", message)
        self.assertIn("OPENROUTER_API_KEY", message)
        self.assertIn("-m pip install --user", message)

    def test_install_hint_targets_running_interpreter(self) -> None:
        hint = secrets.keyring_install_hint()
        if sys.platform != "win32":
            self.assertIn(sys.executable or "python3", hint)

    def test_set_api_key_without_keyring_uses_local_fallback(self) -> None:
        import os as _os
        import tempfile
        saved = secrets._keyring
        old_env = _os.environ.get("CINEHAUS_TOOLBOX_CONFIG_DIR")
        old_key = _os.environ.pop("OPENROUTER_API_KEY", None)
        tmp = tempfile.TemporaryDirectory()
        _os.environ["CINEHAUS_TOOLBOX_CONFIG_DIR"] = tmp.name
        secrets._keyring = None
        try:
            secrets.set_api_key("openrouter", "sk-not-a-real-key")
            self.assertEqual(secrets.get_api_key("openrouter"),
                             "sk-not-a-real-key")
            self.assertEqual(secrets.key_status("openrouter"),
                             secrets.CONFIGURED_FILE)
            self.assertTrue(secrets.fallback_path().is_file())
            secrets.remove_api_key("openrouter")
            self.assertIsNone(secrets.get_api_key("openrouter"))
        finally:
            secrets._keyring = saved
            if old_env is None:
                _os.environ.pop("CINEHAUS_TOOLBOX_CONFIG_DIR", None)
            else:
                _os.environ["CINEHAUS_TOOLBOX_CONFIG_DIR"] = old_env
            if old_key is not None:
                _os.environ["OPENROUTER_API_KEY"] = old_key
            tmp.cleanup()

    def test_status_labels_never_reveal_keys(self) -> None:
        import os as _os
        import tempfile
        saved = secrets._keyring
        old_env = _os.environ.get("CINEHAUS_TOOLBOX_CONFIG_DIR")
        old_key = _os.environ.pop("OPENROUTER_API_KEY", None)
        tmp = tempfile.TemporaryDirectory()
        _os.environ["CINEHAUS_TOOLBOX_CONFIG_DIR"] = tmp.name
        secrets._keyring = None
        try:
            label = secrets.key_status("openrouter")
            self.assertEqual(label, secrets.MISSING)
            self.assertEqual(secrets.key_status("comfyui", requires_key=False),
                             secrets.NOT_REQUIRED)
            self.assertNotIn("sk-", label)
        finally:
            secrets._keyring = saved
            if old_env is None:
                _os.environ.pop("CINEHAUS_TOOLBOX_CONFIG_DIR", None)
            else:
                _os.environ["CINEHAUS_TOOLBOX_CONFIG_DIR"] = old_env
            if old_key is not None:
                _os.environ["OPENROUTER_API_KEY"] = old_key
            tmp.cleanup()


class StatusAndUiTest(unittest.TestCase):
    def test_status_snapshot_reports_keyring_diagnosis(self) -> None:
        from docs.toolbox.ai_toolbox.status import collect_status

        snapshot = collect_status()
        for field in ("keyring_available", "keyring_backend", "keyring_diagnosis"):
            self.assertIn(field, snapshot)
        self.assertIsInstance(snapshot["keyring_available"], bool)
        if snapshot["keyring_available"]:
            self.assertEqual(snapshot["keyring_diagnosis"], "")

    def test_config_dialog_shows_diagnosis_and_fallback(self) -> None:
        source = (TOOLBOX / "gui" / "panels" / "config_dialog.py").read_text(
            encoding="utf-8")
        for symbol in ("keyring_available", "keyring_diagnosis",
                       "keyring_install_hint", "env_var_name"):
            self.assertIn(symbol, source, f"{symbol} not wired into the Config dialog")
        self.assertIn("OS keyring unavailable", source)
        self.assertIn("never written to disk", source)

    def test_docs_carry_the_troubleshooting_row(self) -> None:
        guide = (TOOLBOX / "GUIDE.md").read_text(encoding="utf-8")
        self.assertIn("Cannot save: OS keyring is not available", guide)
        self.assertIn("python3-keyring", guide)
        readme = (TOOLBOX / "README.md").read_text(encoding="utf-8")
        self.assertIn("keyring secretstorage", readme)


if __name__ == "__main__":
    unittest.main()
