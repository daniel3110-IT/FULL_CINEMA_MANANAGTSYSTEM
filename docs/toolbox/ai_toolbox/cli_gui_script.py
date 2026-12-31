"""CLI handler for the `gui-script` subcommand (Rev. 116d).

Launches the AI Toolbox GUI and executes a JSON action plan against it —
an AI agent (or automation) drives the SAME window the operator uses
(same widgets, same build_request, same start_generation).
"""

from __future__ import annotations

import json
from pathlib import Path
from typing import Any


def cmd_gui_script(ns: Any) -> int:
    """Run a GUI action plan; prints the JSON summary when done."""
    text = str(getattr(ns, "json_text", "") or "")
    if getattr(ns, "file", ""):
        try:
            text = Path(ns.file).read_text(encoding="utf-8")
        except OSError as exc:
            print(json.dumps({"ok": False,
                              "error": f"Plan unreadable: {exc}"}))
            return 1
    if not text.strip():
        print(json.dumps({
            "ok": False,
            "error": "Provide --file PLAN.json or --json '[...]'"}))
        return 1
    from .agent_bridge import GuiAgentRunner, parse_plan
    try:
        actions = parse_plan(text)
    except (ValueError, json.JSONDecodeError) as exc:
        print(json.dumps({"ok": False, "error": f"Plan invalid: {exc}"}))
        return 1
    try:
        from .gui.main_window import MainWindow
    except ImportError as exc:
        print(f"AI Toolbox GUI is not available: {exc}")
        print("On Linux install tkinter first: sudo apt install python3-tk")
        return 1
    try:
        app = MainWindow()
    except Exception as exc:
        print(f"Cannot open the GUI window: {exc}")
        print("Headless alternative: "
              "python -m docs.toolbox.ai_toolbox generate …")
        return 1
    runner = GuiAgentRunner(app)

    def _done(summary: dict[str, Any]) -> None:
        print(json.dumps(summary, indent=2, ensure_ascii=False))
        if getattr(ns, "exit_when_done", False):
            try:
                app.destroy()
            except Exception:
                pass

    app.after(600, lambda: runner.run(actions, on_done=_done))
    app.mainloop()
    return 0
