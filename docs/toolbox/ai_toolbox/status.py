"""Fast status dashboard and interactive terminal menu.

<10 ms status scan: keyring + file-existence checks only, no deep walks.
Never prints raw secrets — API keys show only as configured/missing.
"""

from __future__ import annotations

import json
import sys
from typing import Any

from . import __version__
from .budget import budget_report
from .generator import output_dir_healthy, recent_history
from .providers import provider_summary
from .secrets import (
    fallback_path,
    keyring_available,
    keyring_backend_name,
    keyring_diagnosis,
    keyring_install_hint,
)


def collect_status() -> dict[str, Any]:
    """Build the machine-readable status snapshot."""
    providers = provider_summary()
    configured = [p["id"] for p in providers if p["configured"]]
    missing = [p["id"] for p in providers if not p["configured"]]
    try:
        from .multi_model_config import enabled_model_slots
        model_slots = [{"slot": s["slot"], "model_id": s["model_id"],
                        "provider": s["provider"]}
                       for s in enabled_model_slots()]
    except Exception:
        model_slots = []
    return {
        "toolbox_version": __version__,
        "keyring_available": keyring_available(),
        "keyring_backend": keyring_backend_name(),
        "keyring_diagnosis": keyring_diagnosis(),
        "providers": providers,
        "configured_count": len(configured),
        "missing_count": len(missing),
        "configured": configured,
        "missing": missing,
        "budget": budget_report(),
        "output_dir_healthy": output_dir_healthy(),
        "history_size": len(recent_history(limit=50)),
        "model_slots_enabled": model_slots,
    }


def _print_table(status: dict[str, Any]) -> None:
    """Render a compact human-readable dashboard to stdout."""
    print(f"CINEHAUS AI Media Toolbox v{status['toolbox_version']}")
    print("=" * 62)
    keyring_note = status.get("keyring_backend", "unavailable")
    if status.get("keyring_available"):
        print(f"Keyring:      available ({keyring_note})")
    else:
        print("Keyring:      UNAVAILABLE (local key-file fallback active)")
        print(f"              reason: {status.get('keyring_diagnosis', '')}")
        print(f"              fix:    {keyring_install_hint()}")
        print(f"              keys:   {fallback_path()}")
    print(f"Output dir:   {'healthy' if status['output_dir_healthy'] else 'UNHEALTHY'}")
    print(f"History:      {status['history_size']} recent generation(s)")
    slots = status.get("model_slots_enabled") or []
    print(f"Model slots:  {len(slots)} enabled (multi-model parallel ready)")
    print("-" * 62)
    print("Providers:")
    print(f"  {'ID':<12} {'Status':<12} {'Default model'}")
    print(f"  {'-' * 12} {'-' * 12} {'-' * 34}")
    for p in status["providers"]:
        flag = "OK" if p["configured"] else "-- missing"
        print(f"  {p['id']:<12} {flag:<12} {p['default_model'][:34]}")
    print("-" * 62)
    if status["budget"]:
        print("Budget:")
        for prov, b in status["budget"].items():
            print(
                f"  {prov}: daily ${b['daily_spent']:.2f}/{b['daily_cap']:.2f} "
                f"· monthly ${b['monthly_spent']:.2f}/{b['monthly_cap']:.2f}"
            )
    else:
        print("Budget: no caps configured")
    print("=" * 62)


def status_main(as_json: bool = False) -> int:
    """Entry point for ``python -m ... status [--json]``."""
    snapshot = collect_status()
    if as_json:
        print(json.dumps(snapshot, indent=2))
    else:
        _print_table(snapshot)
    return 0


def _read_choice(prompt: str) -> str:
    try:
        return input(prompt).strip().lower()
    except (EOFError, KeyboardInterrupt):
        return "q"


def interactive_menu() -> int:
    """Simple terminal menu mirroring the control-center UX pattern."""
    actions = {
        "1": "Show status",
        "2": "Open Config UI (key setup)",
        "3": "Generate image",
        "4": "Generate batch",
        "5": "Show recent history",
        "q": "Quit",
    }
    while True:
        print("\n=== AI Media Toolbox Menu ===")
        for key, label in actions.items():
            print(f"  [{key}] {label}")
        choice = _read_choice("Select: ")
        if choice in ("q", "", "quit", "exit"):
            return 0
        if choice == "1":
            status_main(as_json=False)
        elif choice == "2":
            from .config_ui import launch_config_ui
            launch_config_ui()
        elif choice == "3":
            from .cli import _cmd_generate
            _cmd_generate(["--type", "image", "--prompt", "cinematic cinema poster",
                           "--preset", "movie_poster"])
        elif choice == "4":
            from .cli import _cmd_generate_batch
            _cmd_generate_batch([])
        elif choice == "5":
            for h in recent_history(10):
                print(f"  {h.get('ts')} · {h.get('provider')} · {h.get('preset')} → {len(h.get('files', []))} file(s)")
        else:
            print("Unknown choice.")


if __name__ == "__main__":
    sys.exit(status_main(as_json="--json" in sys.argv))
