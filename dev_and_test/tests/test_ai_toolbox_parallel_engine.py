"""Unit tests for the AI Toolbox parallel engine (Rev. 116).

Covers Feature 3: parallel multi-media / multi-model / multi-format
expansions and result summarization. Network calls are never executed —
``_run_task`` is monkeypatched for the async executor test.
"""

from __future__ import annotations

import asyncio
import sys
import unittest
from pathlib import Path

REPO_ROOT = Path(__file__).resolve().parents[2]
if str(REPO_ROOT) not in sys.path:
    sys.path.insert(0, str(REPO_ROOT))

from docs.toolbox.ai_toolbox import parallel_engine  # noqa: E402
from docs.toolbox.ai_toolbox.parallel_engine import (  # noqa: E402
    expand_batch,
    expand_job,
    run_parallel_tasks,
    summarize_results,
)


class ParallelEngineTests(unittest.TestCase):
    """Task expansion + summary aggregation."""

    def test_expand_single_job_single_model(self) -> None:
        tasks = expand_job({"media_type": "image", "prompt": "poster",
                            "models": ["m1"], "presets": ["movie_poster"]})
        self.assertEqual(len(tasks), 1)
        task = tasks[0]
        self.assertEqual(task["media_type"], "image")
        self.assertEqual(task["model"], "m1")
        self.assertEqual(task["preset"], "movie_poster")

    def test_expand_job_models_times_presets_times_formats(self) -> None:
        tasks = expand_job({
            "media_type": "image", "prompt": "x",
            "models": ["m1", "m2"],
            "presets": ["movie_poster", "display_landscape"],
            "formats": ["png", "webp"],
        })
        self.assertEqual(len(tasks), 8)  # 2 models x 2 presets x 2 formats
        formats = {t["format"] for t in tasks}
        self.assertEqual(formats, {"png", "webp"})
        self.assertTrue(all(
            t["options"]["output_format"] == t["format"] for t in tasks))

    def test_expand_job_default_models(self) -> None:
        tasks = expand_job({"media_type": "music", "prompt": "intro"},
                           default_models=["mm1"])
        self.assertEqual(tasks[0]["model"], "mm1")
        self.assertEqual(tasks[0]["preset"], "movie_poster")

    def test_expand_job_references_capped(self) -> None:
        refs = [f"r{i}.png" for i in range(15)]
        tasks = expand_job({"media_type": "image", "prompt": "x",
                            "models": ["m1"], "references": refs})
        self.assertEqual(len(tasks[0]["references"]), 10)

    def test_expand_batch_multiple_media_types(self) -> None:
        jobs = [
            {"media_type": "image", "prompt": "a", "models": ["m1"]},
            {"media_type": "music", "prompt": "b", "models": ["m2"]},
            {"media_type": "video", "prompt": "c", "models": ["m3"]},
        ]
        tasks = expand_batch(jobs)
        self.assertEqual({t["media_type"] for t in tasks},
                         {"image", "music", "video"})

    def test_summarize_results_all_ok(self) -> None:
        results = [
            {"task": {"media_type": "image"}, "ok": True, "files": ["a.png"],
             "error": ""},
            {"task": {"media_type": "video"}, "ok": True, "files": ["b.mp4"],
             "error": ""},
        ]
        summary = summarize_results(results)
        self.assertTrue(summary["ok"])
        self.assertEqual(summary["succeeded"], 2)
        self.assertEqual(summary["failed"], 0)
        self.assertEqual(summary["files"], ["a.png", "b.mp4"])

    def test_summarize_results_partial_failure_isolated(self) -> None:
        results = [
            {"task": {"media_type": "image"}, "ok": True, "files": ["a.png"],
             "error": ""},
            {"task": {"media_type": "video"}, "ok": False, "files": [],
             "error": "boom"},
        ]
        summary = summarize_results(results)
        self.assertFalse(summary["ok"])
        self.assertEqual(summary["succeeded"], 1)
        self.assertEqual(summary["failed"], 1)
        self.assertEqual(len(summary["errors"]), 1)

    def test_summarize_results_empty(self) -> None:
        summary = summarize_results([])
        self.assertFalse(summary["ok"])
        self.assertEqual(summary["total"], 0)

    def test_run_parallel_tasks_monkeypatched(self) -> None:
        original = parallel_engine._run_task

        def fake_run(task: dict) -> dict:
            return {"task": {"media_type": task["media_type"]},
                    "ok": True, "files": [f"out-{task['model']}"],
                    "error": ""}

        parallel_engine._run_task = fake_run
        try:
            tasks = [{"media_type": "image", "model": "m1"},
                     {"media_type": "image", "model": "m2"}]
            results = asyncio.run(run_parallel_tasks(tasks, concurrency=2))
        finally:
            parallel_engine._run_task = original
        self.assertEqual(len(results), 2)
        self.assertTrue(all(r["ok"] for r in results))

    def test_run_parallel_tasks_exception_isolated(self) -> None:
        original = parallel_engine._run_task

        def broken_run(task: dict) -> dict:
            raise RuntimeError("network down")

        parallel_engine._run_task = broken_run
        try:
            tasks = [{"media_type": "image", "model": "m1"}]
            results = asyncio.run(run_parallel_tasks(tasks, concurrency=1))
        finally:
            parallel_engine._run_task = original
        self.assertEqual(len(results), 1)
        self.assertFalse(results[0]["ok"])
        self.assertIn("network down", results[0]["error"])


if __name__ == "__main__":
    unittest.main()
