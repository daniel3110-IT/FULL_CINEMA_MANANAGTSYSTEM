"""Tools menu — GUI counterparts of the CLI-only commands.

Adds a **Tools** cascade to the main window so everything the CLI can do is
reachable from the GUI as well:

======================  ==========================================================
Menu entry              CLI command
======================  ==========================================================
Status…                 ``status`` (keyring, providers, budget, history)
Optimise image…         ``optimize`` (WebP, downscale-only, metadata stripped)
Publish to Cinema…      ``import`` / ``generate --publish-to-cinema``
Batch generate…         ``generate-batch --prompts-file`` (one prompt per line)
======================  ==========================================================

Long-running work always goes through the shared ``ToolWorker`` so the
tkinter loop never blocks; API tokens are shown masked and never persisted.
"""

from __future__ import annotations

import os
import tkinter as tk
from pathlib import Path
from tkinter import filedialog, ttk
from typing import Any, Callable

from ..generation_request import run_generation_request
from ..theme import SPACING
from ..worker import JobHandle
from .status_dialog import StatusDialog
from ...cinema_import import DEFAULT_API_BASE, publish_to_cinema
from ...config_store import config_path
from ...image_opt import optimize_image

MAX_BATCH = 25
IMAGE_TYPES = [("Images", "*.png *.jpg *.jpeg *.webp *.bmp"),
               ("All files", "*.*")]
TOKEN_ENV = "CINEHAUS_INTERNAL_TOKEN"
BASE_ENV = "CINEHAUS_API_BASE"


def build_tools_menu(menubar: Any, app: Any) -> Any:
    """Attach the Tools cascade (Status / Optimise / Publish / Batch)."""
    menu = tk.Menu(menubar, tearoff=0)
    menu.add_command(label="Status…", command=lambda: StatusDialog(app))
    menu.add_separator()
    menu.add_command(label="Optimise image to WebP…",
                     command=lambda: optimise_image_dialog(app))
    menu.add_command(label="Publish to Cinema…",
                     command=lambda: publish_dialog(app))
    menu.add_command(label="Batch generate from prompts file…",
                     command=lambda: batch_dialog(app))
    menubar.add_cascade(label="Tools", menu=menu)
    return menu


def _tail(error: str | None) -> str:
    """Last line of a traceback (the actual exception message)."""
    lines = (error or "").strip().splitlines()
    return lines[-1][:80] if lines else "unknown error"


def _kb(num_bytes: int) -> str:
    """Compact byte-size label for notices."""
    return f"{num_bytes / 1024:.1f} KB" if num_bytes >= 1024 else f"{num_bytes} B"


def optimise_image_dialog(app: Any) -> None:
    """Tools → Optimise image to WebP (CLI: ``optimize``)."""
    source_name = filedialog.askopenfilename(title="Select image to optimise",
                                             filetypes=IMAGE_TYPES)
    if not source_name:
        return
    source = Path(source_name)
    target_name = filedialog.asksaveasfilename(
        title="Save optimised WebP as", defaultextension=".webp",
        initialdir=str(source.parent), initialfile=f"{source.stem}.webp",
        filetypes=[("WebP image", "*.webp")])
    if not target_name:
        return
    job = JobHandle(label="optimize", media_type="image", model="webp")

    def _work(_handle: JobHandle) -> dict[str, Any]:
        return {"output": target_name, "bytes": optimize_image(source, target_name)}

    def _done(result: dict[str, Any] | None, error: str | None = None) -> None:
        if error or not result:
            app.notify(f"Optimise failed: {_tail(error)}", error=True)
            return
        before = source.stat().st_size if source.is_file() else 0
        app.preview_panel.show_result([str(result["output"])], "image")
        app.notify(f"Optimised → {Path(str(result['output'])).name} "
                   f"({_kb(before)} → {_kb(int(result['bytes']))})", error=False)

    if not app.worker.submit(job, _work, on_done=_done):
        app.notify("Worker busy — wait for the running job.", error=True)



class PublishDialog(tk.Toplevel):
    """Collect files, API base and token for ``publish_to_cinema``.

    The token is masked, pre-filled from ``CINEHAUS_INTERNAL_TOKEN`` when set
    and never written to ``config.json`` or the keyring.
    """

    def __init__(self, parent: Any, files: list[str],
                 on_submit: Callable[[list[str], str, str], None]) -> None:
        super().__init__(parent)
        self.title("Publish to Cinema")
        self.resizable(False, False)
        self._files = list(files)
        self._on_submit = on_submit

        body = ttk.Frame(self, padding=SPACING["pad"])
        body.pack(fill="both", expand=True)
        self.count_label = ttk.Label(body, text="", style="Muted.TLabel")
        self.count_label.pack(anchor="w")
        ttk.Button(body, text="Choose files…",
                   command=self._choose).pack(anchor="w",
                                              pady=(2, SPACING["pad_sm"]))
        ttk.Label(body, text="API base", style="Muted.TLabel").pack(anchor="w")
        self.base_var = tk.StringVar(
            value=os.environ.get(BASE_ENV, DEFAULT_API_BASE))
        ttk.Entry(body, textvariable=self.base_var, width=46).pack(anchor="w")
        ttk.Label(body, text="API token (masked — not stored)",
                  style="Muted.TLabel").pack(anchor="w",
                                             pady=(SPACING["pad_sm"], 0))
        self.token_var = tk.StringVar(value=os.environ.get(TOKEN_ENV, ""))
        ttk.Entry(body, textvariable=self.token_var, show="*",
                  width=46).pack(anchor="w")
        row = ttk.Frame(body)
        row.pack(fill="x", pady=(SPACING["pad_sm"], 0))
        ttk.Button(row, text="Publish", command=self._submit).pack(side="right")
        ttk.Button(row, text="Cancel", command=self.destroy).pack(
            side="right", padx=(0, SPACING["pad_sm"]))
        self._refresh_count()
        try:
            self.transient(parent)
            self.grab_set()
        except Exception:
            pass

    def _refresh_count(self) -> None:
        self.count_label.configure(
            text=f"{len(self._files)} file(s) selected for the cinema media pool")

    def _choose(self) -> None:
        chosen = filedialog.askopenfilenames(title="Files to publish")
        if chosen:
            self._files = list(chosen)
            self._refresh_count()

    def _submit(self) -> None:
        files = self._files
        base = self.base_var.get().strip()
        token = self.token_var.get().strip()
        self.destroy()
        self._on_submit(files, base, token)


def publish_dialog(app: Any) -> None:
    """Tools → Publish to Cinema (CLI: ``import`` / ``--publish-to-cinema``)."""
    files = [f for f in app.preview_panel.files() if Path(f).is_file()]
    PublishDialog(app, files, lambda picked, base, token: _run_publish(
        app, picked, base, token))


def _run_publish(app: Any, files: list[str], api_base: str,
                 api_token: str) -> None:
    """Register the selected files in the cinema media pool (worker thread)."""
    if not files:
        app.notify("Select at least one file to publish.", error=True)
        return
    kind = app.control_panel.media_type()
    kind = "audio" if kind == "sound" else kind
    job = JobHandle(label=f"publish:{len(files)}", media_type="import",
                    model=api_base)

    def _work(_handle: JobHandle) -> dict[str, Any]:
        return publish_to_cinema(files, media_kind=kind, api_base=api_base,
                                 api_token=api_token)

    def _done(result: dict[str, Any] | None, error: str | None = None) -> None:
        if error or not result:
            app.notify(f"Publish failed: {_tail(error)}", error=True)
            return
        registered = int(result.get("registered", 0))
        total = int(result.get("total", 0))
        if result.get("ok"):
            app.notify(f"Published {registered}/{total} file(s) to the cinema "
                       "media pool.", error=False)
            return
        first_error = next((r.get("error", "") for r in result.get("results", [])
                            if not r.get("ok")), "unknown error")
        app.notify(f"Publish: {registered}/{total} registered — "
                   f"{str(first_error)[:60]}", error=True)

    if not app.worker.submit(job, _work, on_done=_done):
        app.notify("Worker busy — wait for the running job.", error=True)


def batch_dialog(app: Any) -> None:
    """Tools → Batch generate from prompts file (CLI: ``generate-batch``).

    One prompt per line; every prompt uses the current Media Type, Model,
    Provider, Preset and Advanced Options (one file set per prompt). Runs
    sequentially in the worker thread so Cancel stops after the current prompt.
    """
    name = filedialog.askopenfilename(
        title="Prompts file — one prompt per line",
        initialdir=str(config_path().parent),
        filetypes=[("Text", "*.txt *.md"), ("All files", "*.*")])
    if not name:
        return
    try:
        prompts = [ln.strip() for ln in
                   Path(name).read_text(encoding="utf-8").splitlines()
                   if ln.strip()]
    except OSError as exc:
        app.notify(f"Cannot read {Path(name).name}: {exc}", error=True)
        return
    if not prompts:
        app.notify("Prompts file is empty.", error=True)
        return
    if len(prompts) > MAX_BATCH:
        app.notify(f"Only the first {MAX_BATCH} of {len(prompts)} prompts are used.",
                   error=True)
        prompts = prompts[:MAX_BATCH]
    # Build every request on the UI thread (build_request reads widgets and
    # notifies the operator); the worker only executes plain dicts afterwards.
    requests: list[dict[str, Any]] = []
    for prompt in prompts:
        request = app.control_panel.build_request(prompt, batch_count=1)
        if request is None:
            return  # build_request already told the operator what is missing
        requests.append(request)

    job = JobHandle(label=f"batch:{len(requests)}",
                    media_type=requests[0]["media_type"],
                    model=requests[0]["model"])

    def _work(handle: JobHandle) -> dict[str, Any]:
        files: list[str] = []
        failed = 0
        done = 0
        for request in requests:
            if handle.cancelled:
                break
            result = run_generation_request(
                request, getattr(app, "config_manager", None))
            done += 1
            if result.get("ok"):
                files.extend(result.get("files") or [])
            else:
                failed += 1
        return {"ok": bool(files), "files": files, "done": done,
                "prompts": len(requests), "failed": failed}

    def _done(result: dict[str, Any] | None, error: str | None = None) -> None:
        if error or not result:
            app.notify(f"Batch failed: {_tail(error)}", error=True)
            return
        files = list(result.get("files") or [])
        if files:
            app.preview_panel.show_result(files, requests[0]["media_type"])
        note = (f"Batch: {result.get('done', 0)}/{result.get('prompts', 0)} "
                f"prompt(s) · {len(files)} file(s)")
        if result.get("failed"):
            note += f" · {result['failed']} failed"
        app.notify(note, error=not files)

    if not app.worker.submit(job, _work, on_done=_done):
        app.notify("Worker busy — wait for the running job.", error=True)
