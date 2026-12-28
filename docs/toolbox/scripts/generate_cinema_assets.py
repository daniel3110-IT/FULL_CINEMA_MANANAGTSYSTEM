#!/usr/bin/env python3
"""CINEHAUS - memory-safe multi-tool cinema asset pipeline (Rev. 99).

Runs `scripts/assets_manifest.json` strictly sequentially (ComfyUI first, then
the optional flatpak tools PhotoCraft / VectorCraft / PDFCraft) and keeps the
generation footprint (process RSS + non-CPU VRAM) inside a dedicated 25-30 GB
window: on the 30 GB ceiling it posts ComfyUI `/free` ({"unload_models": true,
"free_memory": true}) and waits until the footprint drops below 25 GB.

Usage: python3 scripts/generate_cinema_assets.py [--dry-run] [--only ID|TOOL]
Spec: docs/comfyui-asset-spec.md - Manifest: scripts/assets_manifest.json
"""

from __future__ import annotations

import argparse
import json
import os
import shutil
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path
from typing import Any

from cinema_asset_workflows import build_workflow

ROOT = Path(__file__).resolve().parent.parent
DEFAULT_MANIFEST = ROOT / "scripts" / "assets_manifest.json"
DEFAULT_COMFY = "http://127.0.0.1:8188"

WINDOW_MIN_GB = 25.0    # after cleanup / before a tool switch the footprint must be below this
WINDOW_MAX_GB = 30.0    # hard ceiling - the generation pipeline must never exceed this
POLL_SECONDS, CLEANUP_TIMEOUT_S = 3.0, 180.0
FLATPAK_TOOLS = ("photocraft", "vectorcraft", "pdfcraft")
_BASELINE_FREE_GB: float | None = None  # MemAvailable baseline (fallback footprint measurement)


# --- memory budget ------------------------------------------------------------------------

def read_ram_bytes(pid: int) -> int:
    """Resident set size (VmRSS) of one process in bytes; 0 when unreadable."""
    try:
        with open(f"/proc/{pid}/status", encoding="utf-8") as handle:
            for line in handle:
                if line.startswith("VmRSS:"):
                    return int(line.split()[1]) * 1024
    except (OSError, ValueError, IndexError):
        pass
    return 0


def generation_pids() -> list[int]:
    """PIDs of the generation stack (ComfyUI + flatpak craft apps)."""
    needles = ("comfyui", "ai.storyteller.", *FLATPAK_TOOLS)
    pids: list[int] = []
    try:
        entries = os.listdir("/proc")
    except OSError:
        return pids
    for entry in entries:
        if not entry.isdigit():
            continue
        pid = int(entry)
        try:
            with open(f"/proc/{pid}/cmdline", "rb") as handle:
                cmdline = handle.read().replace(b"\0", b" ").decode("utf-8", "replace").lower()
            cwd = os.readlink(f"/proc/{pid}/cwd").lower()
        except OSError:
            continue
        if any(needle in cmdline for needle in needles) or ("main.py" in cmdline and "comfy" in cwd):
            pids.append(pid)
    return pids


def http_json(url: str, payload: dict[str, Any] | None = None, timeout: float = 8.0) -> Any:
    """Minimal JSON client (GET without payload, POST with payload)."""
    data = json.dumps(payload).encode("utf-8") if payload is not None else None
    headers = {"Content-Type": "application/json"} if data is not None else {}
    request = urllib.request.Request(url, data=data, headers=headers,
                                     method="POST" if data is not None else "GET")
    with urllib.request.urlopen(request, timeout=timeout) as response:
        body = response.read().decode("utf-8")
    return json.loads(body) if body else {}


def comfy_stats(comfy: str) -> dict[str, Any] | None:
    """ComfyUI /system_stats, or None when the server is unreachable."""
    try:
        return http_json(comfy.rstrip("/") + "/system_stats")
    except (urllib.error.URLError, OSError, ValueError):
        return None


def mem_available_gb() -> float | None:
    """MemAvailable in GB from /proc/meminfo, or None when unreadable."""
    try:
        with open("/proc/meminfo", encoding="utf-8") as handle:
            for line in handle:
                if line.startswith("MemAvailable:"):
                    return int(line.split()[1]) * 1024 / 1024**3
    except (OSError, ValueError, IndexError):
        pass
    return None


def footprint_gb(comfy: str) -> float:
    """Active generation footprint: generation-process RSS + non-CPU VRAM.

    A shared iGPU draws from system RAM, therefore only dedicated (non-"cpu")
    devices of /system_stats are added - no double counting with the RSS sum.
    When ComfyUI is invisible to /proc (other PID namespace), the MemAvailable
    drop against the clean baseline is the conservative fallback measure.
    """
    total = sum(read_ram_bytes(pid) for pid in generation_pids()) / 1024**3
    stats = comfy_stats(comfy) or {}
    for device in stats.get("devices", []):
        if str(device.get("type", "")).lower() != "cpu":
            total += max(0, int(device.get("vram_total", 0)) - int(device.get("vram_free", 0))) / 1024**3
    available = mem_available_gb()
    if total <= 0.0 and available is not None and _BASELINE_FREE_GB is not None:
        total = max(0.0, _BASELINE_FREE_GB - available)
    return total


def comfy_free(comfy: str) -> bool:
    """POST /free - unload ComfyUI models and release memory."""
    try:
        http_json(comfy.rstrip("/") + "/free", {"unload_models": True, "free_memory": True})
        return True
    except (urllib.error.URLError, OSError, ValueError):
        return False


def wait_below_window(comfy: str, timeout_s: float = CLEANUP_TIMEOUT_S) -> bool:
    """Poll until the generation footprint drops below the 25 GB window floor."""
    deadline = time.monotonic() + timeout_s
    while True:
        value = footprint_gb(comfy)
        if value <= WINDOW_MIN_GB:
            global _BASELINE_FREE_GB
            _BASELINE_FREE_GB = mem_available_gb()
            return True
        if time.monotonic() >= deadline:
            print(f"[budget] still {value:.1f} GB after {timeout_s:.0f}s cleanup wait")
            return False
        time.sleep(POLL_SECONDS)


def ensure_budget(comfy: str) -> bool:
    """Hard ceiling guard, called before every queued task."""
    value = footprint_gb(comfy)
    if value <= WINDOW_MAX_GB:
        return True
    print(f"[budget] {value:.1f} GB exceeds the {WINDOW_MAX_GB:.0f} GB ceiling - unloading models")
    comfy_free(comfy)
    return wait_below_window(comfy)


# --- comfyui generation -------------------------------------------------------------------

# build_workflow (checkpoint + Flux graphs) lives in cinema_asset_workflows.py


def comfy_generate(comfy: str, asset: dict[str, Any], prompt_style: dict[str, str]) -> list[Path]:
    """Queue one prompt, wait for it in /history and download the images via /view."""
    base = comfy.rstrip("/")
    queued = http_json(base + "/prompt",
                       {"prompt": build_workflow(asset, prompt_style), "client_id": "cinehaus-pipeline"})
    prompt_id = str(queued.get("prompt_id", ""))
    if not prompt_id:
        raise RuntimeError("ComfyUI rejected the prompt: " + str(queued)[:200])
    deadline = time.monotonic() + 2400.0  # whole asset budget (CPU mode can be slow)
    history: dict[str, Any] = {}
    while True:
        history = http_json(f"{base}/history/{prompt_id}")
        if prompt_id in history:
            break
        if time.monotonic() >= deadline:
            raise TimeoutError(f"ComfyUI prompt {prompt_id} timed out")
        time.sleep(POLL_SECONDS)
    staging = Path(tempfile.mkdtemp(prefix="cinehaus_assets_"))
    files: list[Path] = []
    for node in history[prompt_id].get("outputs", {}).values():
        for image in node.get("images", []):
            query = urllib.parse.urlencode({
                "filename": image["filename"], "subfolder": image.get("subfolder", ""),
                "type": image.get("type", "output")})
            destination = staging / str(image["filename"])
            with urllib.request.urlopen(f"{base}/view?{query}", timeout=120) as response:
                destination.write_bytes(response.read())
            files.append(destination)
    if not files:
        raise RuntimeError(f"no images in the ComfyUI history of {prompt_id}")
    return files


# --- output routing / optimization ---------------------------------------------------------

def route_output(source: Path, target: Path, fmt: str, width: int, height: int) -> str:
    """Route one generated file into app/assets or app/media (best-effort web optimization).

    Pillow (optional) resizes and converts; otherwise ffmpeg (optional) writes webp;
    otherwise the raw file is copied with its own suffix (returned in the status).
    """
    target.parent.mkdir(parents=True, exist_ok=True)
    try:
        from PIL import Image  # type: ignore[import-not-found]
        with Image.open(source) as image:
            converted = image.convert("RGBA" if fmt == "png" else "RGB")
            if width > 0 and height > 0 and converted.size != (width, height):
                converted = converted.resize((width, height))
            converted.save(target, fmt.upper())
        return "pillow"
    except Exception:  # Pillow missing or conversion failed -> try ffmpeg / raw copy
        pass
    ffmpeg = shutil.which("ffmpeg")
    if fmt == "webp" and ffmpeg:
        done = subprocess.run(
            [ffmpeg, "-y", "-loglevel", "error", "-i", str(source),
             "-vf", f"scale={width}:{height}", str(target)], capture_output=True)
        if done.returncode == 0:
            return "ffmpeg"
    fallback = target.with_suffix(source.suffix or ".png")
    shutil.copy2(source, fallback)
    return "copy:" + fallback.name


# --- flatpak tools (optional) ----------------------------------------------------------------

def flatpak_installed(app_id: str) -> bool:
    """True when flatpak exists and the app is installed (`flatpak info <app_id>`)."""
    executable = shutil.which("flatpak")
    if not executable:
        return False
    result = subprocess.run([executable, "info", app_id], capture_output=True)
    return result.returncode == 0


def run_flatpak(app_id: str, flatpak_argv: list[str]) -> int:
    """Sequential flatpak invocation (no shell, one worker at a time)."""
    executable = shutil.which("flatpak") or "flatpak"
    result = subprocess.run([executable, "run", app_id, *flatpak_argv],
                            capture_output=True, timeout=1800)
    return result.returncode


# --- orchestration ---------------------------------------------------------------------------

def process_asset(asset: dict[str, Any], manifest: dict[str, Any], comfy: str) -> str:
    """Run one manifest asset and return its status line."""
    tool = str(asset.get("tool", ""))
    target = ROOT / str(asset["target"])
    fmt = str(asset.get("format") or target.suffix.lstrip(".") or "png").lower()
    if tool == "comfyui":
        source = comfy_generate(comfy, asset, manifest.get("prompt_style", {}))[0]
        note = route_output(source, target, fmt, int(asset.get("width", 0)), int(asset.get("height", 0)))
        return f"generated ({note}) -> {asset['target']}"
    if tool in FLATPAK_TOOLS:
        app_id = str(manifest.get("tools", {}).get(tool, {}).get("app_id", ""))
        if not flatpak_installed(app_id):
            return f"skipped: flatpak app {app_id} not installed"
        flatpak_argv = asset.get("flatpak_argv")
        if not flatpak_argv:
            return "skipped: no flatpak_argv configured (docs/comfyui-asset-spec.md section 7)"
        code = run_flatpak(app_id, [str(part) for part in flatpak_argv])
        return f"flatpak exit {code}"
    return f"skipped: unknown tool '{tool}'"


def main(argv: list[str] | None = None) -> int:
    """CLI entry: dry-run plan or strictly sequential generation queue."""
    parser = argparse.ArgumentParser(description="CINEHAUS memory-safe cinema asset pipeline (Rev. 99)")
    parser.add_argument("--manifest", default=str(DEFAULT_MANIFEST))
    parser.add_argument("--only", default="", help="comma-separated asset ids or tool names")
    parser.add_argument("--dry-run", action="store_true", help="print the plan, generate nothing")
    args = parser.parse_args(argv)

    manifest = json.loads(Path(args.manifest).read_text(encoding="utf-8"))
    tools = manifest.get("tools", {})
    comfy = os.environ.get(str(tools.get("comfyui", {}).get("env", "COMFYUI_URL")), DEFAULT_COMFY)
    only = [part for part in args.only.split(",") if part]
    assets = [a for a in manifest.get("assets", [])
              if not only or any(p in (a.get("id"), a.get("tool")) for p in only)]

    stats = comfy_stats(comfy)
    print(f"[env] ComfyUI {comfy}: {'reachable' if stats else 'UNREACHABLE'}")
    print(f"[budget] window {WINDOW_MIN_GB:.0f}-{WINDOW_MAX_GB:.0f} GB; footprint now {footprint_gb(comfy):.1f} GB")
    for name in FLATPAK_TOOLS:
        app_id = str(tools.get(name, {}).get("app_id", ""))
        state = "installed" if flatpak_installed(app_id) else "NOT installed (tasks skipped)"
        print(f"[env] {name}: {app_id} {state}")
    if args.dry_run:
        for asset in assets:
            print(f"[plan] {asset.get('id', '?'):<28} {asset.get('tool', '?'):<12} -> {asset.get('target', '?')}")
        return 0
    if not stats:
        print("[abort] ComfyUI is not reachable - start it via Pinokio first", file=sys.stderr)
        return 1

    global _BASELINE_FREE_GB
    comfy_free(comfy)
    time.sleep(POLL_SECONDS)
    _BASELINE_FREE_GB = mem_available_gb()
    failures = 0
    previous_tool = ""
    for asset in assets:
        tool = str(asset.get("tool", ""))
        if previous_tool and tool != previous_tool:
            # Tool switch: unload models and wait below the 25 GB window floor.
            comfy_free(comfy)
            wait_below_window(comfy)
        previous_tool = tool
        if not ensure_budget(comfy):
            print(f"[abort] memory ceiling reached before {asset.get('id')} - stopping (sequential)")
            return 1
        try:
            print(f"[done] {asset.get('id')}: {process_asset(asset, manifest, comfy)}")
        except Exception as error:  # one failed asset must not abort the queue
            failures += 1
            print(f"[fail] {asset.get('id')}: {type(error).__name__}: {error}")
    comfy_free(comfy)
    return 1 if failures else 0


if __name__ == "__main__":
    raise SystemExit(main())
