"""Command-line dispatcher for the CINEHAUS AI Media Toolbox.

Usage: ``python -m docs.toolbox.ai_toolbox <command> [options]``
"""

from __future__ import annotations

import argparse
import asyncio
import json
import sys
from pathlib import Path
from typing import Any


def _build_parser() -> argparse.ArgumentParser:
    p = argparse.ArgumentParser(
        prog="ai_toolbox",
        description="CINEHAUS AI Media Generation Toolbox (Dev/Test only)",
    )
    sub = p.add_subparsers(dest="command")

    g = sub.add_parser("generate", help="Generate a single media asset")
    g.add_argument("--type", dest="media_type", default="image",
                   choices=["image", "video", "audio"])
    g.add_argument("--prompt", required=True)
    g.add_argument("--preset", default="movie_poster")
    g.add_argument("--provider", default="auto")
    g.add_argument("--model", default="")
    g.add_argument("--count", type=int, default=1)
    g.add_argument("--publish-to-cinema", action="store_true")
    g.add_argument("--api-base", default="")
    g.add_argument("--api-token", default="")

    b = sub.add_parser("generate-batch", help="Generate several assets concurrently")
    b.add_argument("--prompts-file", default="")
    b.add_argument("--preset", default="movie_poster")
    b.add_argument("--provider", default="auto")
    b.add_argument("--concurrency", type=int, default=4)

    sub.add_parser("config-ui", help="Launch the Configuration Settings Popup")

    s = sub.add_parser("status", help="Show status dashboard")
    s.add_argument("--json", action="store_true")

    sub.add_parser("menu", help="Interactive terminal menu")

    pr = sub.add_parser("providers", help="List/add/remove custom providers")
    pr.add_argument("action", choices=["list", "add", "remove"])
    pr.add_argument("name", nargs="?")
    pr.add_argument("endpoint", nargs="?")
    pr.add_argument("--models", default="")

    bu = sub.add_parser("budget", help="Show or set budget caps")
    bu.add_argument("action", choices=["show", "set"])
    bu.add_argument("period", nargs="?", choices=["daily", "monthly"])
    bu.add_argument("provider", nargs="?")
    bu.add_argument("amount", nargs="?", type=float)

    o = sub.add_parser("optimize", help="Optimise image(s) to WebP")
    o.add_argument("--input", required=True)
    o.add_argument("--output", default="")

    im = sub.add_parser("import", help="Register file(s) into the Cinema Media Pool")
    im.add_argument("files", nargs="+")
    im.add_argument("--kind", default="image")
    im.add_argument("--api-base", default="")
    im.add_argument("--api-token", default="")
    return p


def _parse_with_defaults(argv: list[str], subcommand: str) -> Any:
    """Parse the full command line with the subcommand parser."""
    return _build_parser().parse_args([subcommand, *argv])


def _cmd_generate(args: list[str]) -> int:
    ns = _parse_with_defaults(args, "generate")
    from .generator import generate_sync
    result = generate_sync(ns.media_type, ns.prompt, ns.preset,
                           provider=ns.provider, model=ns.model or None,
                           count=ns.count)
    if not result.get("ok"):
        print(json.dumps({"ok": False, "error": result.get("error")}, indent=2))
        return 1
    if ns.publish_to_cinema:
        from .cinema_import import publish_to_cinema
        result["cinema_import"] = publish_to_cinema(
            result["files"], media_kind=ns.media_type,
            api_base=ns.api_base or None, api_token=ns.api_token or None)
    print(json.dumps(result, indent=2))
    return 0


def _cmd_generate_batch(args: list[str]) -> int:
    ns = _parse_with_defaults(args, "generate-batch")
    prompts: list[str] = []
    if ns.prompts_file:
        text = Path(ns.prompts_file).read_text(encoding="utf-8")
        prompts = [ln.strip() for ln in text.splitlines() if ln.strip()]
    if not prompts:
        print(json.dumps({"ok": False, "error": "No prompts supplied."}))
        return 1
    from .generator import generate_batch
    results = asyncio.run(generate_batch(prompts, ns.preset,
                                         provider=ns.provider,
                                         concurrency=ns.concurrency))
    print(json.dumps(results, indent=2))
    return 0


def main(argv: list[str] | None = None) -> int:
    """Top-level CLI entry; returns process exit code."""
    argv = list(sys.argv[1:] if argv is None else argv)
    parser = _build_parser()
    if not argv or argv[0] in ("-h", "--help"):
        parser.print_help()
        return 0
    ns = parser.parse_args(argv)

    if ns.command == "config-ui":
        from .config_ui import launch_config_ui
        return launch_config_ui()
    if ns.command == "status":
        from .status import status_main
        return status_main(as_json=ns.json)
    if ns.command == "menu":
        from .status import interactive_menu
        return interactive_menu()
    if ns.command == "generate":
        return _cmd_generate(argv[1:])
    if ns.command == "generate-batch":
        return _cmd_generate_batch(argv[1:])
    if ns.command == "providers":
        return _cmd_providers(ns)
    if ns.command == "budget":
        return _cmd_budget(ns)
    if ns.command == "optimize":
        return _cmd_optimize(ns)
    if ns.command == "import":
        return _cmd_import(ns)
    parser.print_help()
    return 0


def _cmd_providers(ns: Any) -> int:
    from .providers import BUILTIN_PROVIDERS
    from .config_store import add_custom_provider, get_custom_providers, remove_custom_provider
    if ns.action == "list":
        print("Built-in:", ", ".join(BUILTIN_PROVIDERS.keys()))
        print("Custom:", ", ".join(get_custom_providers().keys()) or "(none)")
        return 0
    if ns.action == "add" and ns.name and ns.endpoint:
        models = [m.strip() for m in (ns.models or "").split(",") if m.strip()]
        add_custom_provider(ns.name, ns.endpoint, models or ["default"])
        print(f"Custom provider added: {ns.name}")
        return 0
    if ns.action == "remove" and ns.name:
        remove_custom_provider(ns.name)
        print(f"Custom provider removed: {ns.name}")
        return 0
    print("Usage: providers list | add <name> <endpoint> --models a,b | remove <name>")
    return 1


def _cmd_budget(ns: Any) -> int:
    from .budget import budget_report
    from .config_store import set_budget_cap
    if ns.action == "show":
        print(json.dumps(budget_report(), indent=2))
        return 0
    if ns.period and ns.provider and ns.amount is not None:
        set_budget_cap(ns.period, ns.provider, ns.amount)
        print(f"Budget cap set: {ns.period} {ns.provider} = ${ns.amount:.2f}")
        return 0
    print("Usage: budget show | set <daily|monthly> <provider> <amount>")
    return 1


def _cmd_optimize(ns: Any) -> int:
    from .image_opt import optimize_image
    src = Path(ns.input)
    if not src.is_file():
        print(json.dumps({"ok": False, "error": f"File not found: {src}"}))
        return 1
    dst = Path(ns.output) if ns.output else src.with_suffix(".webp")
    size = optimize_image(src, dst)
    print(json.dumps({"ok": True, "output": str(dst), "bytes": size}))
    return 0


def _cmd_import(ns: Any) -> int:
    from .cinema_import import publish_to_cinema
    res = publish_to_cinema(ns.files, media_kind=ns.kind,
                            api_base=ns.api_base or None,
                            api_token=ns.api_token or None)
    print(json.dumps(res, indent=2))
    return 0 if res.get("ok") else 1


if __name__ == "__main__":
    raise SystemExit(main())
