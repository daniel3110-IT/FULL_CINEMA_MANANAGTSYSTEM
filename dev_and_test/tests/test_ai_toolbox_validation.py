"""Unit tests for the AI Toolbox reference validation (Rev. 116).

Covers Feature 1: max 10 reference files per job and per-modality format
validation shared between CLI flags and the GUI reference-slot list.
"""

from __future__ import annotations

import sys
import tempfile
import unittest
from pathlib import Path

REPO_ROOT = Path(__file__).resolve().parents[2]
if str(REPO_ROOT) not in sys.path:
    sys.path.insert(0, str(REPO_ROOT))

from docs.toolbox.ai_toolbox.validation import (  # noqa: E402
    MAX_MODELS,
    MAX_REFERENCES,
    allowed_extensions,
    reference_kind,
    summarize_references,
    validate_model_ids,
    validate_reference_path,
    validate_references,
)


class ValidationTests(unittest.TestCase):
    """Reference and model-id validation rules."""

    def setUp(self) -> None:
        self._tmp = tempfile.TemporaryDirectory()
        self.tmp = Path(self._tmp.name)

    def tearDown(self) -> None:
        self._tmp.cleanup()

    def _touch(self, name: str) -> str:
        path = self.tmp / name
        path.write_bytes(b"x")
        return str(path)

    def test_max_references_constant(self) -> None:
        self.assertEqual(MAX_REFERENCES, 10)
        self.assertEqual(MAX_MODELS, 10)

    def test_allowed_extensions_audio_family(self) -> None:
        for media in ("audio", "sound", "music", "voice"):
            self.assertIn(".wav", allowed_extensions(media))
        self.assertIn(".png", allowed_extensions("image"))
        self.assertIn(".mp4", allowed_extensions("video"))

    def test_reference_kind(self) -> None:
        self.assertEqual(reference_kind("image"), "image")
        self.assertEqual(reference_kind("video"), "video")
        self.assertEqual(reference_kind("music"), "audio")

    def test_valid_image_reference(self) -> None:
        path = self._touch("ref.png")
        self.assertEqual(validate_reference_path(path, "image"), "")

    def test_wrong_format_rejected_per_media_type(self) -> None:
        path = self._touch("ref.mp4")
        problems = validate_reference_path(path, "image")
        self.assertIn("Unsupported reference format", problems)

    def test_missing_file_rejected(self) -> None:
        problems = validate_reference_path(self.tmp / "gone.png", "image")
        self.assertIn("not found", problems)

    def test_ten_references_valid(self) -> None:
        paths = [self._touch(f"r{i}.png") for i in range(10)]
        self.assertEqual(validate_references(paths, "image"), [])

    def test_eleven_references_rejected(self) -> None:
        paths = [self._touch(f"r{i}.png") for i in range(11)]
        problems = validate_references(paths, "image")
        self.assertTrue(any("Too many references" in p for p in problems))
        self.assertTrue(any("11" in p for p in problems))

    def test_empty_reference_list_valid(self) -> None:
        self.assertEqual(validate_references([], "video"), [])

    def test_audio_reference_for_music(self) -> None:
        path = self._touch("beat.wav")
        self.assertEqual(validate_references([path], "music"), [])

    def test_video_reference_for_video(self) -> None:
        path = self._touch("clip.mp4")
        self.assertEqual(validate_references([path], "video"), [])

    def test_validate_model_ids_limit(self) -> None:
        ids = [f"model-{i}" for i in range(10)]
        self.assertEqual(validate_model_ids(ids), [])
        problems = validate_model_ids(ids + ["model-10"])
        self.assertTrue(any("Too many models" in p for p in problems))

    def test_validate_model_ids_empty_entry(self) -> None:
        problems = validate_model_ids(["m1", " "])
        self.assertTrue(any("Empty model id" in p for p in problems))

    def test_summarize_references(self) -> None:
        path = self._touch("ref.webp")
        summary = summarize_references([path], "image")
        self.assertTrue(summary["valid"])
        self.assertEqual(summary["count"], 1)
        self.assertIn(".webp", summary["allowed_extensions"])


if __name__ == "__main__":
    unittest.main()
