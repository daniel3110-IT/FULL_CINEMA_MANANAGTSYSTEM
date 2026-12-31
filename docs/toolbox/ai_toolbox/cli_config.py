"""CLI config parity handlers (Rev. 116i): config / slots / providers / budget.

Everything configurable in the GUI is visible AND settable from the CMD, and
vice versa — both read/write the same non-secret config.json (config_store).
Split out of cli.py to keep that file under the 350-line cap (AGENTS.md §2d).
"""

from __future__ import annotations

import json
from typing import Any


def add_config_parsers(sub: Any) -> None:
    """Register config / slots / providers / budget subparsers."""
    cf = sub.add_parser("config", help="Show/set/validate the toolbox config (GUI parity)")
    cf.add_argument("action", choices=["show", "set", "validate"])
    cf.add_argument("key", nargs="?", help="Config key for 'set'")
    cf.add_argument("value", nargs="?", help="Value for 'set'")
    cf.add_argument("--project", default="",
                    help="Project config JSON for 'validate' (default: active)")
    cf.add_argument("--schema", default="",
                    help="Schema JSON for 'validate' (default: configured)")
    cf.add_argument("--json", action="store_true")

    sl = sub.add_parser("slots", help="List/set/clear model slots (GUI parity)")
    sl.add_argument("action", choices=["list", "set", "clear"])
    sl.add_argument("index", nargs="?", type=int, help="Slot number 1-10")
    sl.add_argument("--model", default="", help="Model id for 'set'")
    sl.add_argument("--provider", default="", help="Provider id for 'set'")
    sl.add_argument("--on", action="store_true", help="Enable slot")
    sl.add_argument("--off", action="store_true", help="Disable slot")
    sl.add_argument("--json", action="store_true")

    pr = sub.add_parser("providers", help="List/add/remove/activate providers")
    pr.add_argument("action", choices=["list", "add", "remove", "active"])
    pr.add_argument("name", nargs="?")
    pr.add_argument("endpoint", nargs="?")
    pr.add_argument("--models", default="")

    bu = sub.add_parser("budget", help="Show or set budget caps (+total)")
    bu.add_argument("action", choices=["show", "set"])
    bu.add_argument("period", nargs="?", choices=["daily", "monthly"])
    bu.add_argument("provider", nargs="?")
    bu.add_argument("amount", nargs="?", type=float)

    ky = sub.add_parser(
        "keys",
        help="API keys: status/set/remove (masked, never shows values)")
    ky.add_argument("action", choices=["status", "set", "remove"],
                    nargs="?", default="status")
    ky.add_argument("provider", nargs="?")
    ky.add_argument("--stdin", action="store_true",
                    help="Read the key from stdin (no echo)")
    ky.add_argument("--json", action="store_true")


def dispatch_config(ns: Any) -> int:
    """Route config / slots / providers / budget to their handlers."""
    if ns.command == "config":
        return cmd_config(ns)
    if ns.command == "slots":
        return cmd_slots(ns)
    if ns.command == "providers":
        return cmd_providers(ns)
    if ns.command == "budget":
        return cmd_budget(ns)
    if ns.command == "keys":
        return cmd_keys(ns)
    return 1


def _snapshot() -> dict[str, Any]:
    """Non-secret config snapshot (same data the GUI Config dialog shows)."""
    from . import config_store as cs
    from .custom_models_store import get_custom_models
    from .multi_model_config import get_model_slots
    cfg = cs.load_config()
    return {
        "active_provider": cs.get_active_provider(),
        "output_dir": cfg.get("output_dir", ""),
        "active_project_config": cfg.get("active_project_config", ""),
        "project_schema": cfg.get("project_schema", ""),
        "defaults": cs.get_defaults(),
        "budget": {**cs.get_budget_caps(), "total": cs.get_budget_total()},
        "model_slots": get_model_slots(),
        "custom_models": get_custom_models(),
        "custom_providers": cs.get_custom_providers(),
        "providers_disabled": cs.get_disabled_providers(),
        "ui_mode": cs.get_ui_mode(),
        "updated_at": cfg.get("updated_at", ""),
    }


def cmd_config(ns: Any) -> int:
    """config show / set KEY VALUE / validate [--project] [--schema]."""
    from . import config_store as cs
    from .config_manager import set_project_schema
    if ns.action == "validate":
        from .config_manager import validate_project_files
        result = validate_project_files(getattr(ns, "project", "") or None,
                                        getattr(ns, "schema", "") or None)
        if ns.json:
            print(json.dumps(result, indent=2, ensure_ascii=False))
        elif result.get("ok"):
            print(f"✓ {result['project_name']}: Schema gültig · "
                  f"{result['asset_types']} Asset-Types · {result['presets']} Presets "
                  f"({result['project']} ↔ {result['schema']})")
        else:
            print(f"✗ {result['error']} "
                  f"({result['project']} ↔ {result['schema']})")
        return 0 if result.get("ok") else 1
    if ns.action == "show":
        snap = _snapshot()
        if ns.json:
            print(json.dumps(snap, indent=2, ensure_ascii=False))
        else:
            for key, value in snap.items():
                print(f"{key}: {json.dumps(value, ensure_ascii=False)}")
        return 0
    setters = {
        "active_provider": cs.set_active_provider,
        "output_dir": cs.set_output_dir,
        "active_project_config": cs.set_active_project_config,
        "project_schema": set_project_schema,
        "defaults.batch_count": lambda v: cs.set_default_batch_count(int(v)),
        "budget.total": lambda v: cs.set_budget_total(float(v)),
    }
    key = str(ns.key or "").strip()
    if key not in setters or ns.value is None:
        print(json.dumps({"ok": False, "error":
              f"Unknown key or missing value. Keys: {', '.join(setters)}"}))
        return 1
    try:
        setters[key](ns.value)
    except (TypeError, ValueError) as exc:
        print(json.dumps({"ok": False, "error": f"Invalid value: {exc}"}))
        return 1
    print(f"config set: {key} = {ns.value}")
    return 0


def cmd_slots(ns: Any) -> int:
    """slots list / set N / clear N."""
    from .multi_model_config import (clear_model_slot, get_model_slots,
                                     set_model_slot)
    if ns.action == "list":
        slots = get_model_slots()
        if ns.json:
            print(json.dumps(slots, indent=2))
        else:
            for s in slots:
                state = "on " if s["enabled"] else "off"
                print(f"{s['slot']:>2} [{state}] {s['model_id'] or '-':<40} "
                      f"{s['provider'] or '-'}")
        return 0
    if ns.index is None or not 1 <= ns.index <= 10:
        print(json.dumps({"ok": False, "error": "Provide slot index 1-10"}))
        return 1
    if ns.action == "clear":
        clear_model_slot(ns.index)
        print(f"Slot {ns.index} cleared.")
        return 0
    current = get_model_slots()[ns.index - 1]
    enabled = current["enabled"]
    if ns.on:
        enabled = True
    if ns.off:
        enabled = False
    model_id = ns.model or current["model_id"]
    provider = ns.provider or current["provider"]
    set_model_slot(ns.index, model_id=model_id, provider=provider,
                   enabled=enabled, label=current.get("label", ""))
    print(f"Slot {ns.index} set: {model_id} ({provider}) "
          f"{'on' if enabled else 'off'}")
    return 0


def cmd_providers(ns: Any) -> int:
    """providers list / add / remove / active."""
    from .providers import BUILTIN_PROVIDERS
    from . import config_store as cs
    if ns.action == "list":
        active = cs.get_active_provider()
        print("Active:", active or "(none)")
        print("Built-in:", ", ".join(BUILTIN_PROVIDERS.keys()))
        print("Custom:", ", ".join(cs.get_custom_providers().keys()) or "(none)")
        return 0
    if ns.action == "active" and ns.name:
        cs.set_active_provider(ns.name)
        print(f"Active provider set: {ns.name}")
        return 0
    if ns.action == "add" and ns.name and ns.endpoint:
        models = [m.strip() for m in (ns.models or "").split(",") if m.strip()]
        cs.add_custom_provider(ns.name, ns.endpoint, models or ["default"])
        print(f"Custom provider added: {ns.name}")
        return 0
    if ns.action == "remove" and ns.name:
        cs.remove_custom_provider(ns.name)
        print(f"Custom provider removed: {ns.name}")
        return 0
    print("Usage: providers list | active <id> | add <name> <endpoint> "
          "--models a,b | remove <name>")
    return 1


def cmd_budget(ns: Any) -> int:
    """budget show (incl. total) / set daily|monthly."""
    from .budget import BudgetTracker, budget_report
    from . import config_store as cs
    if ns.action == "show":
        report = budget_report()
        report["total_cap"] = cs.get_budget_total()
        report["total_spent"] = BudgetTracker().spent("").get("total", 0.0)
        print(json.dumps(report, indent=2))
        return 0
    if ns.period and ns.provider and ns.amount is not None:
        cs.set_budget_cap(ns.period, ns.provider, ns.amount)
        print(f"Budget cap set: {ns.period} {ns.provider} = ${ns.amount:.2f}")
        return 0
    print("Usage: budget show | set <daily|monthly> <provider> <amount> "
          "(overall total via: config set budget.total <amount>)")
    return 1


def cmd_keys(ns: Any) -> int:
    """keys status / set <provider> [--stdin] / remove <provider>.

    Security: the key value is NEVER printed, echoed or logged — only the
    non-secret status label (keyring / env / fallback file / missing).
    """
    from . import secrets
    action = ns.action or "status"
    if action == "status":
        from .providers import provider_summary
        rows = provider_summary()
        payload = [{"id": r["id"], "configured": r["configured"],
                    "key_status": r["key_status"]} for r in rows]
        if ns.json:
            print(json.dumps(payload, indent=2))
        else:
            for row in payload:
                print(f"{row['id']:<12} {row['key_status']}")
        return 0
    provider = str(ns.provider or "").strip().lower()
    if not provider:
        print(json.dumps({"ok": False, "error": "Provide a provider id"}))
        return 1
    if action == "remove":
        secrets.remove_api_key(provider)
        print(f"Key removed for {provider}"
              f" (status: {secrets.key_status(provider)})")
        return 0
    key = ""
    if ns.stdin:
        import sys
        key = sys.stdin.read().strip()
    else:
        import getpass
        try:
            key = getpass.getpass(f"API key for {provider} (masked): ").strip()
        except (EOFError, KeyboardInterrupt):
            return 1
    if not key:
        print(json.dumps({"ok": False, "error": "Empty key — nothing saved"}))
        return 1
    try:
        secrets.set_api_key(provider, key)
    except (RuntimeError, ValueError) as exc:
        print(json.dumps({"ok": False, "error": str(exc)}))
        return 1
    print(f"Key saved for {provider} (status: {secrets.key_status(provider)})")
    return 0
