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
                   choices=["image", "image-edit", "video", "video-edit",
                            "audio", "sound", "music"])
    g.add_argument("--prompt", required=True)
    g.add_argument("--preset", default="movie_poster")
    g.add_argument("--provider", default="auto")
    g.add_argument("--model", default="")
    g.add_argument("--models", default="",
                   help="Comma-separated model ids (1-10, parallel)")
    g.add_argument("--presets", default="",
                   help="Comma-separated presets (parallel multi-format)")
    g.add_argument("--formats", default="",
                   help="Comma-separated output formats (e.g. png,webp)")
    g.add_argument("--reference", action="append", default=[],
                   help="Reference file (repeatable, max 10)")
    g.add_argument("--parallel", action="store_true",
                   help="Force parallel multi-mode execution")
    g.add_argument("--single", action="store_true",
                   help="Force single-stream execution (default)")
    g.add_argument("--concurrency", type=int, default=4)
    g.add_argument("--count", type=int, default=1)
    g.add_argument("--publish-to-cinema", action="store_true")
    g.add_argument("--api-base", default="")
    g.add_argument("--api-token", default="")
    # Studio workflow flags (Rev. 118): image-edit/markup, video frames, dry-run.
    g.add_argument("--ref", action="append", default=[],
                   help="Reference image for image-edit (repeatable, max 10)")
    g.add_argument("--edit", default="",
                   help="Edit shortcut: image -> image-edit (ref #1), "
                        "video -> video-edit (source)")
    g.add_argument("--markup", default="",
                   help="RGBA PNG markup overlay (same size as first --ref)")
    g.add_argument("--action", default="",
                   help="Image action: remove_object, relight, … (presets --kind action)")
    g.add_argument("--camera", default="",
                   help="Camera preset, e.g. crash_zoom_in (presets --kind camera)")
    g.add_argument("--effect", default="",
                   help="Effect preset, e.g. bullet_time (presets --kind effect)")
    g.add_argument("--aspect-ratio", default="",
                   help="Aspect ratio: 1:1 2:3 3:2 16:9 9:16 21:9")
    g.add_argument("--resolution", default="",
                   help="Image: 1K/2K/4K - Video: 480p/720p/1080p")
    g.add_argument("--format", default="",
                   help="Single output format (png/webp/jpeg)")
    g.add_argument("--compression", type=int, default=None,
                   help="Output compression 0-100 (webp/jpeg)")
    g.add_argument("--variants", type=int, default=1,
                   help="Batch variants 1-4 (image)")
    g.add_argument("--seed", type=int, default=None)
    g.add_argument("--first-frame", default="", help="Video start frame image")
    g.add_argument("--last-frame", default="", help="Video end frame image")
    g.add_argument("--ref-media", action="append", default=[],
                   help="Source video/style reference (repeatable)")
    g.add_argument("--duration", type=int, default=None,
                   help="Video seconds 2-30 or -1 (auto, source length)")
    g.add_argument("--no-audio", action="store_true",
                   help="Disable native audio track (generate_audio=false)")
    g.add_argument("--import-pool", action="store_true",
                   help="Copy results into app/media (cinema media pool)")
    g.add_argument("--pool-category", default="",
                   help="Pool target: poster/placeholderposter/trailer/display")
    g.add_argument("--dry-run", action="store_true",
                   help="Print resolved payload + estimate without API call")

    b = sub.add_parser("generate-batch", help="Generate several assets concurrently")
    b.add_argument("--prompts-file", default="")
    b.add_argument("--preset", default="movie_poster")
    b.add_argument("--provider", default="auto")
    b.add_argument("--concurrency", type=int, default=4)

    gp = sub.add_parser("generate-parallel",
                        help="Parallel multi-model/media/format generation")
    gp.add_argument("--type", dest="media_type", default="image",
                    choices=["image", "video", "audio", "sound", "music"])
    gp.add_argument("--prompt", required=True)
    gp.add_argument("--models", default="",
                    help="Comma-separated model ids (1-10)")
    gp.add_argument("--presets", default="movie_poster",
                    help="Comma-separated presets (parallel multi-format)")
    gp.add_argument("--formats", default="",
                    help="Comma-separated output formats (e.g. png,webp)")
    gp.add_argument("--reference", action="append", default=[],
                    help="Reference file (repeatable, max 10)")
    gp.add_argument("--provider", default="auto")
    gp.add_argument("--concurrency", type=int, default=4)
    gp.add_argument("--count", type=int, default=1)

    bc = sub.add_parser("generate-batch-config",
                        help="Run a batch config file (JSON/YAML)")
    bc.add_argument("--file", required=True,
                    help="Batch config JSON/YAML path")
    bc.add_argument("--concurrency", type=int, default=0,
                    help="Max concurrency (0 = read from the batch file)")

    sub.add_parser("config-ui", help="Launch the Configuration Settings Popup")

    s = sub.add_parser("status", help="Show status dashboard")
    s.add_argument("--json", action="store_true")

    sub.add_parser("menu", help="Interactive terminal menu")

    from .cli_config import add_config_parsers
    add_config_parsers(sub)  # config / slots / providers / budget (Rev. 116i)
    from .cli_presets import add_presets_parser
    add_presets_parser(sub)  # creative presets (camera/effect/image action)

    o = sub.add_parser("optimize", help="Optimise image(s) to WebP")
    o.add_argument("--input", required=True)
    o.add_argument("--output", default="")

    im = sub.add_parser("import", help="Register file(s) into the Cinema Media Pool")
    im.add_argument("files", nargs="+")
    im.add_argument("--kind", default="image")
    im.add_argument("--api-base", default="")
    im.add_argument("--api-token", default="")

    ml = sub.add_parser("models", help="Model catalog with capabilities")
    ml.add_argument("--search", default="", help="Search model id/label")
    ml.add_argument("--cap", default="", help="Filter by capability id")
    ml.add_argument("--provider", default="", help="Filter by provider id")
    ml.add_argument("--type", dest="media_type", default="",
                    help="Filter by media type (image/video/audio/sound/music)")
    ml.add_argument("--json", action="store_true", help="JSON output")
    ml.add_argument("--stats", action="store_true",
                    help="Capability counts overview")
    ml.add_argument("--add", dest="add_id", default="",
                    help="Add/update a custom model id")
    ml.add_argument("--label", default="", help="Label for --add")
    ml.add_argument("--caps", default="",
                    help="Comma-separated capabilities for --add")
    ml.add_argument("--remove", dest="remove_id", default="",
                    help="Remove a custom model id")
    ga = sub.add_parser("gui-script",
                        help="Run a GUI action plan (agent drives the GUI)")
    ga.add_argument("--file", default="", help="JSON action plan path")
    ga.add_argument("--json", dest="json_text", default="",
                    help="Inline JSON action plan")
    ga.add_argument("--exit-when-done", action="store_true",
                    help="Close the GUI after the plan finishes")
    return p


def _parse_with_defaults(argv: list[str], subcommand: str) -> Any:
    """Parse the full command line with the subcommand parser."""
    return _build_parser().parse_args([subcommand, *argv])


def _split_csv(value: str) -> list[str]:
    """Split a comma-separated CLI value into clean non-empty entries."""
    return [v.strip() for v in str(value or "").split(",") if v.strip()]


def _cmd_generate(args: list[str]) -> int:
    ns = _parse_with_defaults(args, "generate")
    from .cli_studio import run_studio, wants_studio
    if wants_studio(ns):
        return run_studio(ns)
    models = _split_csv(ns.models)
    presets = _split_csv(ns.presets)
    formats = _split_csv(ns.formats)
    references = list(ns.reference or [])
    parallel = bool(ns.parallel or models or presets or formats)
    if parallel and not ns.single:
        from .parallel_engine import run_batch_sync
        job = {
            "media_type": ns.media_type, "prompt": ns.prompt,
            "models": models or ([ns.model] if ns.model else []),
            "presets": presets or [ns.preset],
            "formats": formats, "references": references,
            "provider": ns.provider, "count": ns.count,
        }
        summary = run_batch_sync([job], concurrency=ns.concurrency,
                                 default_models=[ns.model] if ns.model else None,
                                 default_provider=ns.provider)
        if ns.publish_to_cinema and summary.get("files"):
            from .cinema_import import publish_to_cinema
            summary["cinema_import"] = publish_to_cinema(
                summary["files"], media_kind=ns.media_type,
                api_base=ns.api_base or None, api_token=ns.api_token or None)
        print(json.dumps(summary, indent=2))
        return 0 if summary.get("succeeded", 0) else 1
    from .generator import generate_sync
    result = generate_sync(ns.media_type, ns.prompt, ns.preset,
                           provider=ns.provider, model=ns.model or None,
                           count=ns.count, references=references or None)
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


def _cmd_generate_parallel(args: list[str]) -> int:
    """Parallel multi-model / multi-format / multi-media generation."""
    ns = _parse_with_defaults(args, "generate-parallel")
    from .parallel_engine import run_batch_sync
    job = {
        "media_type": ns.media_type, "prompt": ns.prompt,
        "models": _split_csv(ns.models),
        "presets": _split_csv(ns.presets) or ["movie_poster"],
        "formats": _split_csv(ns.formats),
        "references": list(ns.reference or []),
        "provider": ns.provider, "count": ns.count,
    }
    summary = run_batch_sync([job], concurrency=ns.concurrency,
                             default_provider=ns.provider)
    print(json.dumps(summary, indent=2))
    return 0 if summary.get("succeeded", 0) else 1


def _cmd_generate_batch_config(args: list[str]) -> int:
    """Run a batch config file (JSON/YAML) through the parallel engine."""
    ns = _parse_with_defaults(args, "generate-batch-config")
    from .batch_config import (concurrency_from_document, is_parallel_document,
                               load_batch_file, parse_batch_config)
    from .parallel_engine import run_batch_sync
    doc, error = load_batch_file(ns.file)
    if doc is None:
        print(json.dumps({"ok": False, "error": error}, indent=2))
        return 1
    jobs, problems = parse_batch_config(doc)
    if problems:
        print(json.dumps({"ok": False, "error": problems}, indent=2))
        return 1
    concurrency = max(ns.concurrency, 1) if ns.concurrency else \
        concurrency_from_document(doc)
    summary = run_batch_sync(jobs, concurrency=concurrency)
    summary["parallel"] = is_parallel_document(doc)
    print(json.dumps(summary, indent=2))
    return 0 if summary.get("succeeded", 0) else 1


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
    if ns.command == "generate-parallel":
        return _cmd_generate_parallel(argv[1:])
    if ns.command == "generate-batch-config":
        return _cmd_generate_batch_config(argv[1:])
    if ns.command == "gui-script":
        from .cli_gui_script import cmd_gui_script
        return cmd_gui_script(ns)
    if ns.command == "models":
        from .cli_models import cmd_models
        return cmd_models(ns)
    if ns.command in ("config", "slots", "providers", "budget", "keys"):
        from .cli_config import dispatch_config
        return dispatch_config(ns)
    if ns.command == "presets":
        from .cli_presets import cmd_presets
        return cmd_presets(ns)
    if ns.command == "optimize":
        return _cmd_optimize(ns)
    if ns.command == "import":
        return _cmd_import(ns)
    parser.print_help()
    return 0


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


# _cmd_models lives in cli_models.py (350-line cap, AGENTS.md §2d).

if __name__ == "__main__":
    raise SystemExit(main())
