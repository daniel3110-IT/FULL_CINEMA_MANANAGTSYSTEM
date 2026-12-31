"""Unit tests for the AI Toolbox batch config loader (Rev. 116).

Covers Feature 3: JSON/YAML batch document parsing + validation and the
in-memory payload builder used by CLI flags.
"""

from __future__ import annotations

import json
import sys
import tempfile
import unittest
from pathlib import Path

REPO_ROOT = Path(__file__).resolve().parents[2]
if str(REPO_ROOT) not in sys.path:
    sys.path.insert(0, str(REPO_ROOT))

from docs.toolbox.ai_toolbox.batch_config import (  # noqa: E402
    build_batch_payload,
    concurrency_from_document,
    is_parallel_document,
    load_batch_file,
    normalize_job,
    parse_batch_config,
    validate_batch_document,
)


class BatchConfigTests(unittest.TestCase):
    """Batch document validation, loading and normalization."""

    def setUp(self) -> None:
        self._tmp = tempfile.TemporaryDirectory()
        self.tmp = Path(self._tmp.name)

    def tearDown(self) -> None:
        self._tmp.cleanup()

    def _write_json(self, name: str, doc: object) -> Path:
        path = self.tmp / name
        path.write_text(json.dumps(doc), encoding="utf-8")
        return path

    def test_valid_minimal_document(self) -> None:
        doc = {"jobs": [{"media_type": "image", "prompt": "poster"}]}
        self.assertEqual(validate_batch_document(doc), [])

    def test_missing_jobs_rejected(self) -> None:
        self.assertTrue(validate_batch_document({}))
        self.assertTrue(validate_batch_document({"jobs": []}))

    def test_missing_prompt_rejected(self) -> None:
        problems = validate_batch_document(
            {"jobs": [{"media_type": "image"}]})
        self.assertTrue(any("missing prompt" in p for p in problems))

    def test_too_many_models_rejected(self) -> None:
        models = [f"m{i}" for i in range(11)]
        doc = {"jobs": [{"prompt": "x", "models": models}]}
        problems = validate_batch_document(doc)
        self.assertTrue(any("too many models" in p for p in problems))

    def test_too_many_references_rejected(self) -> None:
        refs = [f"r{i}.png" for i in range(11)]
        doc = {"jobs": [{"prompt": "x", "references": refs}]}
        problems = validate_batch_document(doc)
        self.assertTrue(any("too many references" in p for p in problems))

    def test_parse_batch_config_normalizes(self) -> None:
        doc = {"jobs": [{
            "media_type": "MUSIC", "prompt": " ambient intro ",
            "models": "m1, m2", "presets": "movie_poster",
            "formats": ["wav", "mp3"],
        }]}
        jobs, problems = parse_batch_config(doc)
        self.assertEqual(problems, [])
        job = jobs[0]
        self.assertEqual(job["media_type"], "music")
        self.assertEqual(job["prompt"], "ambient intro")
        self.assertEqual(job["models"], ["m1", "m2"])
        self.assertEqual(job["formats"], ["wav", "mp3"])

    def test_parse_rejects_invalid_doc(self) -> None:
        jobs, problems = parse_batch_config({"jobs": [{}]})
        self.assertEqual(jobs, [])
        self.assertTrue(problems)

    def test_normalize_job_defaults(self) -> None:
        job = normalize_job({"prompt": "p"})
        self.assertEqual(job["media_type"], "image")
        self.assertEqual(job["presets"], ["movie_poster"])
        self.assertEqual(job["provider"], "auto")
        self.assertEqual(job["count"], 1)

    def test_load_batch_file_json(self) -> None:
        path = self._write_json("batch.json", {
            "parallel": True,
            "jobs": [{"media_type": "image", "prompt": "x"}],
        })
        doc, error = load_batch_file(path)
        self.assertEqual(error, "")
        self.assertIsInstance(doc, dict)
        self.assertTrue(is_parallel_document(doc))

    def test_load_batch_file_missing(self) -> None:
        doc, error = load_batch_file(self.tmp / "nope.json")
        self.assertIsNone(doc)
        self.assertIn("not found", error)

    def test_load_batch_file_invalid_json(self) -> None:
        path = self.tmp / "broken.json"
        path.write_text("{not json", encoding="utf-8")
        doc, error = load_batch_file(path)
        self.assertIsNone(doc)
        self.assertIn("JSON parse error", error)

    def test_concurrency_bounds(self) -> None:
        self.assertEqual(concurrency_from_document({"concurrency": 99}), 16)
        self.assertEqual(concurrency_from_document({"concurrency": -3}), 1)
        self.assertEqual(concurrency_from_document({}), 4)

    def test_build_batch_payload(self) -> None:
        doc = build_batch_payload("poster", "image", models=["m1"],
                                  presets=["movie_poster", "display_landscape"],
                                  formats=["png", "webp"])
        self.assertTrue(doc["parallel"])
        job = doc["jobs"][0]
        self.assertEqual(job["models"], ["m1"])
        self.assertEqual(job["formats"], ["png", "webp"])
        self.assertEqual(job["presets"],
                         ["movie_poster", "display_landscape"])


if __name__ == "__main__":
    unittest.main()
