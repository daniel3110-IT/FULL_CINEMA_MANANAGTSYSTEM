"""Parallel multi-media / multi-model / multi-format execution engine.

Expands a batch specification into atomic generation tasks and runs them
concurrently with bounded ``asyncio`` concurrency (Feature 3, Rev. 116):

  * parallel media types — image, video, voice, sound, music in one run,
  * parallel formats & parameters — e.g. PNG + WEBP, 16:9 + 9:16 at once,
  * parallel models — the same prompt/reference payload against 1–10 models.

Each atomic task carries its full context (media type, model, preset, format,
references) so a single failure never aborts the remaining batch.
"""

from __future__ import annotations

import asyncio
from typing import Any

from .batch_config import normalize_job
from .validation import MAX_MODELS, MAX_REFERENCES


def expand_job(job: dict[str, Any], default_models: list[str] | None = None,
               default_provider: str = "auto") -> list[dict[str, Any]]:
    """Expand ONE job into atomic tasks over models × presets × formats.

    ``models`` empty → ``default_models`` (or [""] for the default model).
    ``formats`` empty → one task with no explicit format override.
    """
    job = normalize_job(job)
    models = (job.get("models") or default_models or [""])[:MAX_MODELS]
    presets = job.get("presets") or ["movie_poster"]
    formats = job.get("formats") or [""]
    tasks: list[dict[str, Any]] = []
    for model in models:
        for preset in presets:
            for fmt in formats:
                options = dict(job.get("options") or {})
                if fmt:
                    options["output_format"] = fmt
                tasks.append({
                    "media_type": job["media_type"],
                    "prompt": job["prompt"],
                    "model": model,
                    "provider": job.get("provider") or default_provider,
                    "preset": preset,
                    "format": fmt,
                    "references": list(job.get("references") or [])[:MAX_REFERENCES],
                    "options": options,
                    "count": job.get("count", 1),
                    "asset_type": job.get("asset_type", ""),
                })
    return tasks


def expand_batch(jobs: list[dict[str, Any]],
                 default_models: list[str] | None = None,
                 default_provider: str = "auto") -> list[dict[str, Any]]:
    """Expand all jobs of a batch document into one flat task list."""
    tasks: list[dict[str, Any]] = []
    for job in jobs:
        tasks.extend(expand_job(job, default_models, default_provider))
    return tasks


def _run_task(task: dict[str, Any]) -> dict[str, Any]:
    """Execute one atomic task via ``generator.generate_sync`` (thread-safe)."""
    from .generator import generate_sync

    result = generate_sync(
        task["media_type"], task["prompt"], task["preset"],
        provider=task.get("provider") or "auto",
        model=task.get("model") or None,
        count=int(task.get("count", 1) or 1),
        options=task.get("options") or {},
        references=task.get("references") or None,
    )
    return {
        "task": {k: task.get(k) for k in
                 ("media_type", "model", "provider", "preset", "format")},
        "ok": bool(result.get("ok")),
        "files": result.get("files", []),
        "error": result.get("error", ""),
    }


async def run_parallel_tasks(tasks: list[dict[str, Any]],
                             concurrency: int = 4
                             ) -> list[dict[str, Any]]:
    """Run atomic tasks concurrently; one failure never aborts the batch."""
    sem = asyncio.Semaphore(max(1, min(16, int(concurrency))))

    async def _one(task: dict[str, Any]) -> dict[str, Any]:
        async with sem:
            try:
                return await asyncio.to_thread(_run_task, task)
            except Exception as exc:  # isolate per-task failure
                return {
                    "task": {k: task.get(k) for k in
                             ("media_type", "model", "provider", "preset",
                              "format")},
                    "ok": False, "files": [], "error": str(exc),
                }

    return list(await asyncio.gather(*[_one(t) for t in tasks]))


def summarize_results(results: list[dict[str, Any]]) -> dict[str, Any]:
    """Aggregate per-task results into the batch summary envelope."""
    ok_count = sum(1 for r in results if r.get("ok"))
    files: list[str] = []
    errors: list[dict[str, str]] = []
    for r in results:
        files.extend(r.get("files") or [])
        if not r.get("ok"):
            errors.append({
                "task": str(r.get("task", {})),
                "error": str(r.get("error", ""))[:200],
            })
    return {
        "ok": ok_count == len(results) and bool(results),
        "total": len(results),
        "succeeded": ok_count,
        "failed": len(results) - ok_count,
        "files": files,
        "errors": errors,
        "results": results,
    }


def run_parallel_sync(tasks: list[dict[str, Any]],
                      concurrency: int = 4) -> dict[str, Any]:
    """Synchronous entry point — used by the CLI and the GUI worker."""
    results = asyncio.run(run_parallel_tasks(tasks, concurrency=concurrency))
    return summarize_results(results)


def run_batch_sync(jobs: list[dict[str, Any]], *,
                   concurrency: int = 4,
                   default_models: list[str] | None = None,
                   default_provider: str = "auto") -> dict[str, Any]:
    """Expand + run a whole batch document synchronously → summary envelope."""
    tasks = expand_batch(jobs, default_models, default_provider)
    if not tasks:
        return {"ok": False, "total": 0, "succeeded": 0, "failed": 0,
                "files": [], "errors": [{"task": "", "error": "No tasks"}],
                "results": []}
    return run_parallel_sync(tasks, concurrency=concurrency)
