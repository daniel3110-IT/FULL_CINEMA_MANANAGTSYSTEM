"""Static guards for the AI Toolbox GUI tools menu (docs/toolbox/ai_toolbox/gui).

Stdlib only - no tkinter, no display, no provider call. Covers the
"everything the CLI can do is also reachable in the GUI" contract:

  layout    the new GUI modules exist and every GUI file stays < 350 lines
  menu      MainWindow attaches the Tools cascade; the four entries map to
            status / optimize / publish_to_cinema / generate-batch
  config    Config dialog registers the Budget Caps tab + provider enable
  bridge    Generate and Batch share generation_request (one request path)
  security  the cinema token is masked, env-sourced and never persisted
"""
import re
import sys
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent
if str(ROOT) not in sys.path:
    sys.path.insert(0, str(ROOT))

TOOLBOX = ROOT / "docs" / "toolbox" / "ai_toolbox"
GUI = TOOLBOX / "gui"
PANELS = GUI / "panels"
MAX_LINES = 350

NEW_MODULES = [
    GUI / "generation_request.py",
    PANELS / "config_budget_tab.py",
    PANELS / "status_dialog.py",
    PANELS / "tools_menu.py",
]


def _read(path: Path) -> str:
    return path.read_text(encoding="utf-8")


class LayoutTest(unittest.TestCase):
    def test_new_modules_exist(self) -> None:
        missing = [str(p.relative_to(ROOT)) for p in NEW_MODULES if not p.is_file()]
        self.assertEqual(missing, [], f"missing GUI modules: {missing}")

    def test_gui_files_stay_under_line_cap(self) -> None:
        files = sorted(GUI.glob("*.py")) + sorted(PANELS.glob("*.py"))
        self.assertTrue(files, "no GUI modules found")
        for path in files:
            with self.subTest(file=path.name):
                lines = len(_read(path).splitlines())
                self.assertLess(lines, MAX_LINES, f"{path.name}: {lines} lines")


class MenuTest(unittest.TestCase):
    def test_main_window_attaches_tools_menu(self) -> None:
        source = _read(GUI / "main_window.py")
        self.assertIn("build_tools_menu(menubar, self)", source)

    def test_tools_entries_cover_the_cli_commands(self) -> None:
        source = _read(PANELS / "tools_menu.py")
        for label in ("Status…", "Optimise image to WebP…",
                      "Publish to Cinema…", "Batch generate from prompts file…"):
            self.assertIn(label, source, f"Tools entry missing: {label}")
        for symbol in ("publish_to_cinema", "optimize_image",
                       "run_generation_request", "StatusDialog"):
            self.assertIn(symbol, source, f"{symbol} not wired into the Tools menu")
        self.assertRegex(source, r"menubar\.add_cascade\(label=\"Tools\"")

    def test_tools_jobs_use_the_shared_worker(self) -> None:
        source = _read(PANELS / "tools_menu.py")
        self.assertEqual(len(re.findall(r"app\.worker\.submit\(", source)), 3,
                         "optimise, publish and batch must run in the worker")


class ConfigTest(unittest.TestCase):
    def test_config_dialog_registers_budget_tab(self) -> None:
        source = _read(PANELS / "config_dialog.py")
        self.assertIn("BudgetTab", source)
        self.assertIn('text="Budget Caps"', source)

    def test_budget_tab_matches_cli_budget_commands(self) -> None:
        source = _read(PANELS / "config_budget_tab.py")
        self.assertIn("set_budget_cap", source)
        self.assertIn("get_budget_caps", source)
        self.assertIn("BudgetTracker", source)
        for period in ('"daily"', '"monthly"'):
            self.assertIn(period, source)

    def test_provider_can_be_enabled_and_disabled(self) -> None:
        source = _read(PANELS / "config_dialog.py")
        self.assertIn("set_provider_enabled", source)
        self.assertIn("is_provider_enabled", source)
        self.assertIn("Enabled for generation", source)


class BridgeTest(unittest.TestCase):
    def test_generation_request_is_the_single_bridge(self) -> None:
        source = _read(GUI / "generation_request.py")
        for symbol in ("def normalize_request", "def preset_name",
                       "def run_generation_request", "generate_sync", "run_agent"):
            self.assertIn(symbol, source)
        main = _read(GUI / "main_window.py")
        self.assertIn("run_generation_request", main)
        self.assertIn("normalize_request", main)
        self.assertNotIn("generate_sync(", main,
                         "main_window must not call the generator directly")

    def test_control_panel_exposes_build_request(self) -> None:
        source = _read(PANELS / "control_panel.py")
        self.assertIn("def build_request", source)
        self.assertIn("batch_count", source)
        tools = _read(PANELS / "tools_menu.py")
        self.assertIn("build_request(", tools)

    def test_status_dialog_reuses_the_cli_dashboard(self) -> None:
        source = _read(PANELS / "status_dialog.py")
        self.assertIn("collect_status", source)
        self.assertIn("recent_history", source)
        self.assertIn("keyring_diagnosis", source)


class SecurityTest(unittest.TestCase):
    def test_cinema_token_is_masked_and_never_persisted(self) -> None:
        source = _read(PANELS / "tools_menu.py")
        self.assertIn('show="*"', source)
        self.assertIn("CINEHAUS_INTERNAL_TOKEN", source)
        self.assertNotIn("set_api_key", source)
        self.assertNotIn("save_config", source)
        self.assertNotIn("set_budget_cap", source)

    def test_notices_never_echo_tokens(self) -> None:
        source = _read(PANELS / "tools_menu.py")
        for line in source.splitlines():
            if "notify(" in line and "token" in line.lower():
                self.fail(f"token must never be part of a status message: {line.strip()}")


if __name__ == "__main__":
    unittest.main()
