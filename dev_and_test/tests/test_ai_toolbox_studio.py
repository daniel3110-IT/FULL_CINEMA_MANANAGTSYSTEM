"""Unit tests for the AI Toolbox Studio engine (Rev. 118).

Covers: image-edit payloads (multi-reference + markup + compression/seed),
video payloads (frames/audio/duration) & video-edit (duration -1, no audio),
RGBA markup overlay export, video polling (mocked), budget guardrails and the
CLI --dry-run JSON output for image-edit / video / video-edit.
"""

from __future__ import annotations

import base64
import io
import json
import sys
import tempfile
import unittest
from contextlib import redirect_stdout
from pathlib import Path
from types import SimpleNamespace
from unittest import mock

REPO_ROOT = Path(__file__).resolve().parents[2]
if str(REPO_ROOT) not in sys.path:
    sys.path.insert(0, str(REPO_ROOT))

from docs.toolbox.ai_toolbox import (  # noqa: E402
    budget_guard, cli, cli_studio, media_utils, openrouter_client,
)
from docs.toolbox.ai_toolbox.openrouter_payloads import (  # noqa: E402
    build_image_payload, build_legacy_image_payload, build_video_payload,
    validate_request,
)


class StubGuard:
    """Budget-guard double without config-store / tracker side effects."""

    def __init__(self, allowed: bool = True, reason: str = "cap reached"):
        self.allowed = allowed
        self.reason = reason
        self.jobs: list[dict] = []

    def estimate(self, media_type: str, *, resolution=None, variants: int = 1,
                 duration=None) -> float:
        return budget_guard.estimate_request_cost(
            media_type, resolution=resolution, variants=variants,
            duration=duration)

    def allow(self, estimated_cost: float) -> tuple[bool, str]:
        return self.allowed, "" if self.allowed else self.reason

    def record_job(self, job: dict) -> None:
        self.jobs.append(job)


class MediaUtilsTests(unittest.TestCase):
    """Data-URI encoding and RGBA markup overlay export."""

    def test_encode_passthrough_urls_and_data_uris(self) -> None:
        self.assertEqual(media_utils.encode_to_data_uri("https://x/y.png"),
                         "https://x/y.png")
        self.assertEqual(media_utils.encode_to_data_uri("data:image/png;base64,AAA"),
                         "data:image/png;base64,AAA")

    def test_encode_local_png_file(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            path = Path(tmp) / "ref.png"
            path.write_bytes(b"\x89PNG\r\n\x1a\nfake")
            uri = media_utils.encode_to_data_uri(path)
            self.assertTrue(uri.startswith("data:image/png;base64,"))
            decoded = base64.b64decode(uri.split(",", 1)[1])
            self.assertEqual(decoded, path.read_bytes())

    def test_encode_local_mp4_file(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            path = Path(tmp) / "clip.mp4"
            path.write_bytes(b"MP4")
            uri = media_utils.encode_to_data_uri(path)
            self.assertTrue(uri.startswith("data:video/mp4;base64,"))

    def test_encode_missing_file_raises(self) -> None:
        with self.assertRaises(FileNotFoundError):
            media_utils.encode_to_data_uri("/nonexistent/ref.png")

    def test_markup_overlay_is_transparent_rgba(self) -> None:
        strokes = [
            {"tool": "brush", "points": [[10, 10], [40, 30]], "size": 8,
             "color": (255, 0, 0, 200)},
            {"tool": "rect", "bbox": [5, 5, 60, 40], "size": 2},
            {"tool": "eraser", "points": [[20, 20], [25, 25]], "size": 4},
        ]
        image = media_utils.build_markup_rgba((80, 50), strokes)
        self.assertEqual(image.size, (80, 50))
        self.assertEqual(image.mode, "RGBA")
        self.assertGreater(image.getchannel("A").getextrema()[1], 0)
        # untouched corner stays fully transparent
        self.assertEqual(image.getpixel((79, 49))[3], 0)

    def test_save_markup_overlay_writes_png(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            dst = media_utils.save_markup_overlay(
                (32, 32), [{"tool": "rect", "bbox": [2, 2, 20, 20], "size": 2}],
                Path(tmp) / "sub" / "mask.png")
            self.assertTrue(dst.is_file())
            self.assertGreater(dst.stat().st_size, 0)


class ImagePayloadTests(unittest.TestCase):
    """POST /api/v1/images payloads (text-to-image + image-edit)."""

    def test_image_edit_payload_full(self) -> None:
        payload = build_image_payload(
            model="qwen/qwen-image-2.1-pro", prompt="Ersetze", aspect_ratio="2:3",
            resolution="2K", output_format="webp", variants=2,
            output_compression=90, seed=42,
            reference_images=["a.png", "b.png"], markup_overlay="m.png",
            dry_run=True)
        self.assertEqual(payload["model"], "qwen/qwen-image-2.1-pro")
        self.assertEqual(payload["n"], 2)
        self.assertEqual(payload["aspect_ratio"], "2:3")
        self.assertEqual(payload["resolution"], "2K")
        self.assertEqual(payload["output_format"], "webp")
        self.assertEqual(payload["output_compression"], 90)
        self.assertEqual(payload["seed"], 42)
        refs = payload["input_references"]
        self.assertEqual(len(refs), 2)
        self.assertEqual(refs[0]["type"], "image_url")
        self.assertEqual(refs[0]["image_url"]["url"], "dry-run://a.png")
        self.assertEqual(refs[1]["image_url"]["url"], "dry-run://b.png")
        self.assertEqual(payload["markup"]["image_url"]["url"], "dry-run://m.png")

    def test_compression_only_for_webp_and_jpeg(self) -> None:
        png = build_image_payload(model="m", prompt="p", output_format="png",
                                  output_compression=50)
        self.assertNotIn("output_compression", png)
        jpeg = build_image_payload(model="m", prompt="p", output_format="jpeg",
                                   output_compression=50)
        self.assertEqual(jpeg["output_compression"], 50)

    def test_variants_clamped_and_optional_fields_omitted(self) -> None:
        payload = build_image_payload(model="m", prompt="p", variants=9)
        self.assertEqual(payload["n"], 4)
        self.assertNotIn("seed", payload)
        self.assertNotIn("input_references", payload)
        self.assertNotIn("markup", payload)
        self.assertNotIn("aspect_ratio", payload)

    def test_legacy_payload_dimensions(self) -> None:
        legacy = build_legacy_image_payload(
            model="m", prompt="p", aspect_ratio="16:9", resolution="1K",
            variants=2)
        self.assertEqual(legacy["width"], 1024)
        self.assertEqual(legacy["height"], 576)
        self.assertEqual(legacy["n"], 2)
        portrait = build_legacy_image_payload(
            model="m", prompt="p", aspect_ratio="2:3", resolution="2K")
        self.assertEqual((portrait["width"], portrait["height"]),
                         (1365, 2048))


class VideoPayloadTests(unittest.TestCase):
    """POST /api/v1/videos payloads (video gen + video-edit)."""

    def test_video_with_frames_and_audio(self) -> None:
        payload = build_video_payload(
            model="alibaba/wan-3.0", prompt="Smooth transition",
            resolution="1080p", aspect_ratio="16:9", generate_audio=True,
            duration=8, first_frame="start.png", last_frame="end.png",
            dry_run=True)
        self.assertEqual(payload["duration"], 8)
        self.assertTrue(payload["generate_audio"])
        frames = payload["frame_images"]
        self.assertEqual([f["frame_type"] for f in frames],
                         ["first_frame", "last_frame"])
        self.assertEqual(frames[0]["image_url"]["url"], "dry-run://start.png")
        self.assertEqual(frames[1]["image_url"]["url"], "dry-run://end.png")
        self.assertNotIn("input_references", payload)

    def test_video_edit_auto_duration_without_audio(self) -> None:
        payload = build_video_payload(
            model="alibaba/wan-3.0", prompt="Restyle neon noir",
            resolution="1080p", generate_audio=False, duration=-1,
            reference_media=["raw.mp4"], dry_run=True)
        self.assertEqual(payload["duration"], -1)
        self.assertFalse(payload["generate_audio"])
        self.assertEqual(payload["input_references"][0]["image_url"]["url"],
                         "dry-run://raw.mp4")
        self.assertNotIn("frame_images", payload)


class ValidationTests(unittest.TestCase):
    """German pre-flight error messages before spending credits."""

    def test_duration_bounds(self) -> None:
        errors = validate_request("video", model="m", duration=99)
        self.assertTrue(any("Dauer" in e for e in errors))
        self.assertTrue(any("Dauer" in e
                            for e in validate_request("video", model="m",
                                                      duration=1)))
        self.assertEqual(validate_request("video", model="m", duration=8), [])
        self.assertEqual(validate_request("video-edit", model="m", duration=-1,
                                           references=1), [])
        self.assertTrue(any("Auto-Länge" in e
                            for e in validate_request("video", model="m",
                                                      duration=-1)))

    def test_reference_limit_and_edit_requirements(self) -> None:
        errors = validate_request("image-edit", model="m", references=11)
        self.assertTrue(any("10" in e for e in errors))
        self.assertTrue(validate_request("image-edit", model="m", references=0))
        self.assertTrue(validate_request("video-edit", model="m", references=0))
        self.assertEqual(validate_request("image-edit", model="m",
                                           references=2), [])

    def test_modality_resolution_sets(self) -> None:
        self.assertTrue(validate_request("video", model="m",
                                          resolution="4K"))
        self.assertTrue(validate_request("image", model="m",
                                          resolution="1080p"))
        self.assertEqual(validate_request("image", model="m",
                                          resolution="4K"), [])
        self.assertEqual(validate_request("video", model="m",
                                          resolution="1080p"), [])

    def test_invalid_aspect_ratio(self) -> None:
        errors = validate_request("image", model="m", aspect_ratio="7:3")
        self.assertTrue(any("Seitenverhältnis" in e for e in errors))

    def test_empty_model_passes_preflight_but_blocks_real_calls(self) -> None:
        self.assertEqual(validate_request("image"), [])
        self.assertEqual(validate_request("video", model="  "), [])

    def test_catalog_constraints(self) -> None:
        catalog = {"m": {"supported_resolutions": ["1K"],
                         "supported_aspect_ratios": ["1:1"],
                         "supported_durations": [5]}}
        errors = validate_request("video", model="m", resolution="1080p",
                                  aspect_ratio="16:9", duration=9,
                                  catalog=catalog)
        self.assertEqual(len(errors), 3)
        self.assertEqual(validate_request("video-edit", model="m", duration=-1,
                                           references=1, catalog=catalog), [])


class VideoPollingTests(unittest.TestCase):
    """Async video lifecycle: submit -> poll -> download (all HTTP mocked)."""

    def test_submit_poll_download_success(self) -> None:
        responses = [
            {"id": "vid1",
             "polling_url": "https://openrouter.ai/api/v1/videos/vid1"},
            {"status": "processing"},
            {"status": "completed",
             "unsigned_urls": ["https://cdn.example/vid1.mp4"],
             "usage": {"cost": 0.5}},
        ]
        calls: list[tuple[str, str]] = []

        def fake_authorized(method: str, url: str, payload=None,
                            timeout: float = 150.0) -> dict:
            calls.append((method, url))
            return responses.pop(0)

        guard = StubGuard()
        updates: list[str] = []
        with tempfile.TemporaryDirectory() as tmp, \
                mock.patch.object(openrouter_client, "_authorized_json",
                                  side_effect=fake_authorized), \
                mock.patch.object(openrouter_client, "_raw_request",
                                  return_value=b"MP4DATA") as raw_mock, \
                mock.patch.object(openrouter_client, "get_models_catalog",
                                  return_value={}):
            result = openrouter_client.generate_video(
                model="alibaba/wan-3.0", prompt="p", resolution="1080p",
                aspect_ratio="16:9", generate_audio=True, duration=8,
                out_dir=tmp, guard=guard,
                on_update=lambda s, _e: updates.append(s),
                sleep_fn=lambda _s: None)
            self.assertTrue(result["ok"])
            self.assertEqual(result["id"], "vid1")
            self.assertEqual(result["status"], "completed")
            self.assertEqual(len(result["files"]), 1)
            self.assertTrue(Path(result["files"][0]).is_file())
            self.assertEqual(updates, ["processing", "completed"])
            self.assertEqual(calls[0], ("POST", openrouter_client.VIDEOS_URL))
            self.assertEqual(calls[1], ("GET",
                                        "https://openrouter.ai/api/v1/videos/vid1"))
            raw_mock.assert_called_once_with(
                "GET", "https://cdn.example/vid1.mp4", timeout=300.0)
            self.assertEqual(guard.jobs[0]["kind"], "video")

    def test_poll_cancel_stops_loop(self) -> None:
        class Cancel:
            flag = False

            def is_set(self) -> bool:
                return self.flag

        cancel = Cancel()

        def fake_sleep(_seconds: float) -> None:
            cancel.flag = True  # user presses Cancel during the first wait

        with mock.patch.object(openrouter_client, "_authorized_json",
                               return_value={"status": "processing"}):
            result = openrouter_client.poll_video(
                "https://openrouter.ai/api/v1/videos/vid1",
                cancel_event=cancel, sleep_fn=fake_sleep)
        self.assertFalse(result["ok"])
        self.assertTrue(result.get("cancelled"))

    def test_poll_failed_status_returns_error(self) -> None:
        with mock.patch.object(
                openrouter_client, "_authorized_json",
                return_value={"status": "failed", "error": "content policy"}):
            result = openrouter_client.poll_video(
                "https://p", sleep_fn=lambda _s: None)
        self.assertFalse(result["ok"])
        self.assertIn("content policy", result["error"])

    def test_poll_timeout(self) -> None:
        ticks = iter([0.0, 1.0, 50.0, 100.0, 200.0])
        with mock.patch.object(openrouter_client, "_authorized_json",
                               return_value={"status": "queued"}):
            result = openrouter_client.poll_video(
                "https://p", timeout=30.0, sleep_fn=lambda _s: None,
                clock=lambda: next(ticks))
        self.assertFalse(result["ok"])
        self.assertIn("Timeout", result["error"])

    def test_download_content_fallback(self) -> None:
        with tempfile.TemporaryDirectory() as tmp, \
                mock.patch.object(openrouter_client, "_authorized_bytes",
                                  return_value=b"VID") as auth_mock:
            result = openrouter_client.download_video(
                {"ok": True, "raw": {"status": "completed"}}, video_id="vid9",
                out_dir=tmp)
            self.assertTrue(result["ok"])
            self.assertEqual(Path(result["files"][0]).read_bytes(), b"VID")
            auth_mock.assert_called_once_with(
                f"{openrouter_client.VIDEOS_URL}/vid9/content")


class ImageGenerationTests(unittest.TestCase):
    """POST /api/v1/images execution with mocked transport."""

    def test_generate_b64_results_and_payload(self) -> None:
        guard = StubGuard()
        response = {
            "data": [{"b64_json": base64.b64encode(b"WEBPDATA").decode()}],
            "usage": {"cost": 0.08},
        }
        with tempfile.TemporaryDirectory() as tmp:
            ref = Path(tmp) / "base.png"
            ref.write_bytes(b"\x89PNG\r\n\x1a\nfake")
            with mock.patch.object(openrouter_client, "_authorized_json",
                                   return_value=response) as auth_mock, \
                    mock.patch.object(openrouter_client, "get_models_catalog",
                                      return_value={}):
                result = openrouter_client.generate_images(
                    model="qwen/qwen-image-2.1-pro", prompt="edit",
                    aspect_ratio="2:3", resolution="2K", output_format="webp",
                    variants=2, output_compression=90, seed=1,
                    references=[str(ref)], guard=guard, out_dir=tmp)
            self.assertTrue(result["ok"])
            self.assertEqual(result["cost"], 0.08)
            self.assertEqual(len(result["files"]), 1)
            self.assertTrue(result["files"][0].endswith(".webp"))
            self.assertEqual(Path(result["files"][0]).read_bytes(), b"WEBPDATA")
            payload = auth_mock.call_args[0][2]
            self.assertEqual(payload["n"], 2)
            self.assertEqual(payload["output_format"], "webp")
            self.assertEqual(payload["output_compression"], 90)
            self.assertEqual(payload["seed"], 1)
            self.assertEqual(len(payload["input_references"]), 1)
            self.assertTrue(payload["input_references"][0]["image_url"]["url"]
                            .startswith("data:image/png;base64,"))
            self.assertEqual(guard.jobs[0]["kind"], "image-edit")

    def test_generate_falls_back_to_legacy_endpoint(self) -> None:
        guard = StubGuard()
        calls: list[tuple[str, dict]] = []

        def fake_authorized(method: str, url: str, payload=None,
                            timeout: float = 150.0) -> dict:
            calls.append((url, payload or {}))
            if url.endswith("/api/v1/images"):
                raise RuntimeError("OpenRouter HTTP 404: Not Found")
            return {"data": [{"b64": base64.b64encode(b"IMG").decode()}],
                    "usage": {"cost": 0.04}}

        with tempfile.TemporaryDirectory() as tmp, \
                mock.patch.object(openrouter_client, "_authorized_json",
                                  side_effect=fake_authorized), \
                mock.patch.object(openrouter_client, "get_models_catalog",
                                  return_value={}):
            result = openrouter_client.generate_images(
                model="m", prompt="p", aspect_ratio="16:9", resolution="1K",
                variants=2, guard=guard, out_dir=tmp)
            self.assertTrue(result["ok"])
            self.assertEqual(result["route"], "api/v1/images/generations")
            self.assertEqual(len(result["files"]), 1)
            self.assertEqual(len(calls), 2)
            self.assertTrue(calls[1][0].endswith("/images/generations"))
            self.assertEqual(calls[1][1]["width"], 1024)
            self.assertEqual(calls[1][1]["height"], 576)
            self.assertEqual(calls[1][1]["n"], 2)

    def test_generate_without_model_blocks_before_network(self) -> None:
        with mock.patch.object(openrouter_client, "_authorized_json") as auth_mock, \
                mock.patch.object(openrouter_client, "get_models_catalog",
                                  return_value={}), \
                mock.patch.object(openrouter_client, "_load_cache",
                                  return_value={}):
            result = openrouter_client.generate_images(
                model="", prompt="p", guard=StubGuard())
            dry = openrouter_client.generate_images(
                model="", prompt="p", guard=StubGuard(), dry_run=True)
        self.assertFalse(result["ok"])
        self.assertIn("Kein Modell", result["error"])
        auth_mock.assert_not_called()
        self.assertTrue(dry["ok"])
        self.assertTrue(dry["dry_run"])
        self.assertEqual(dry["payload"]["model"], "")


class BudgetGuardTests(unittest.TestCase):
    """Cost estimation, cap gate and job history."""

    def test_estimate_math(self) -> None:
        self.assertEqual(budget_guard.estimate_request_cost("image", variants=2),
                         0.08)
        self.assertEqual(budget_guard.estimate_request_cost("image-edit",
                                                            resolution="2K"), 0.04)
        self.assertEqual(budget_guard.estimate_request_cost(
            "video", resolution="720p", duration=8), 0.35)
        self.assertEqual(budget_guard.estimate_request_cost(
            "video", resolution="1080p", duration=8), 0.56)
        self.assertEqual(budget_guard.estimate_request_cost(
            "video-edit", resolution="1080p", duration=-1), 0.56)

    def test_allow_delegates_to_budget_tracker(self) -> None:
        tracker = mock.Mock()
        tracker.check_and_record.return_value = (False, "Daily budget cap exceeded")
        with mock.patch.object(budget_guard, "BudgetTracker", return_value=tracker):
            allowed, reason = budget_guard.BudgetGuard().allow(0.5)
        self.assertFalse(allowed)
        self.assertIn("Daily", reason)
        tracker.check_and_record.assert_called_once_with("openrouter", 0.5)

    def test_guard_blocks_generation_before_network(self) -> None:
        guard = StubGuard(allowed=False)
        with mock.patch.object(openrouter_client, "_authorized_json") as auth_mock, \
                mock.patch.object(openrouter_client, "get_models_catalog",
                                  return_value={}):
            result = openrouter_client.generate_images(
                model="m", prompt="p", guard=guard)
        self.assertFalse(result["ok"])
        self.assertIn("Budget-Guardrail", result["error"])
        auth_mock.assert_not_called()

    def test_record_job_history_roundtrip(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            history_path = Path(tmp) / "jobs_history.json"
            with mock.patch.object(budget_guard, "OUTPUT_DIR", Path(tmp)), \
                    mock.patch.object(budget_guard, "HISTORY_PATH", history_path):
                guard = budget_guard.BudgetGuard()
                guard.record_job({"kind": "image", "files": ["a.png"]})
                guard.record_job({"kind": "video", "files": ["b.mp4"]})
                history = guard.history()
        self.assertEqual(len(history), 2)
        self.assertEqual(history[0]["kind"], "image")
        self.assertIn("ts", history[0])


class CliDryRunTests(unittest.TestCase):
    """python -m docs.toolbox.ai_toolbox generate ... --dry-run (no network)."""

    def _run(self, argv: list[str]) -> tuple[int, dict]:
        buf = io.StringIO()
        with mock.patch.object(openrouter_client, "_load_cache",
                               return_value={}), redirect_stdout(buf):
            code = cli.main(argv)
        return code, json.loads(buf.getvalue())

    def test_image_edit_dry_run_payload(self) -> None:
        code, data = self._run([
            "generate", "--type", "image-edit",
            "--model", "qwen/qwen-image-2.1-pro",
            "--ref", "app/media/movies/poster/base.png",
            "--ref", "app/media/movies/poster/logo_overlay.png",
            "--markup", "temp/region_mask.png", "--aspect-ratio", "2:3",
            "--resolution", "2K", "--format", "webp", "--compression", "90",
            "--variants", "2", "--seed", "42", "--import-pool", "--dry-run",
            "--prompt", "Ersetze den markierten Bereich"])
        self.assertEqual(code, 0)
        self.assertTrue(data["dry_run"])
        self.assertEqual(data["kind"], "image-edit")
        payload = data["payload"]
        self.assertEqual(payload["n"], 2)
        self.assertEqual(payload["aspect_ratio"], "2:3")
        self.assertEqual(payload["resolution"], "2K")
        self.assertEqual(payload["output_format"], "webp")
        self.assertEqual(payload["output_compression"], 90)
        self.assertEqual(payload["seed"], 42)
        self.assertEqual(len(payload["input_references"]), 2)
        self.assertEqual(payload["markup"]["image_url"]["url"],
                         "dry-run://temp/region_mask.png")
        self.assertEqual(data["estimate"], 0.08)

    def test_video_dry_run_payload(self) -> None:
        code, data = self._run([
            "generate", "--type", "video", "--model", "alibaba/wan-3.0",
            "--first-frame", "app/media/movies/poster/frame_start.png",
            "--last-frame", "app/media/movies/poster/frame_end.png",
            "--resolution", "1080p", "--aspect-ratio", "16:9",
            "--duration", "8", "--import-pool", "--dry-run",
            "--prompt", "Smooth cinematic transition"])
        self.assertEqual(code, 0)
        self.assertEqual(data["endpoint"],
                         "https://openrouter.ai/api/v1/videos")
        payload = data["payload"]
        self.assertEqual(payload["duration"], 8)
        self.assertTrue(payload["generate_audio"])
        frames = payload["frame_images"]
        self.assertEqual([f["frame_type"] for f in frames],
                         ["first_frame", "last_frame"])
        self.assertEqual(frames[0]["image_url"]["url"],
                         "dry-run://app/media/movies/poster/frame_start.png")

    def test_video_edit_dry_run_payload(self) -> None:
        code, data = self._run([
            "generate", "--type", "video-edit", "--model", "alibaba/wan-3.0",
            "--ref-media", "trailers/teaser_raw.mp4", "--duration", "-1",
            "--resolution", "1080p", "--no-audio", "--dry-run",
            "--prompt", "Restyle neon noir"])
        self.assertEqual(code, 0)
        payload = data["payload"]
        self.assertEqual(payload["duration"], -1)
        self.assertFalse(payload["generate_audio"])
        self.assertEqual(payload["input_references"][0]["image_url"]["url"],
                         "dry-run://trailers/teaser_raw.mp4")

    def test_dry_run_reports_validation_errors(self) -> None:
        code, data = self._run([
            "generate", "--type", "video", "--duration", "99",
            "--dry-run", "--prompt", "x"])
        self.assertEqual(code, 1)
        self.assertFalse(data["ok"])
        self.assertIn("Dauer", data["error"])


class RoutingTests(unittest.TestCase):
    """Legacy generate invocations must keep using the old generator pipeline."""

    def _parse(self, argv: list[str]):
        return cli._build_parser().parse_args(argv)

    def test_legacy_generate_stays_on_old_pipeline(self) -> None:
        ns = self._parse([
            "generate", "--prompt", "x", "--preset", "movie_poster",
            "--formats", "png", "--type", "image",
            "--model", "black-forest-labs/flux.2-pro"])
        self.assertFalse(cli_studio.wants_studio(ns))

    def test_studio_flags_route_to_studio(self) -> None:
        builder = self._parse
        self.assertTrue(cli_studio.wants_studio(
            builder(["generate", "--prompt", "x", "--type", "image-edit",
                     "--ref", "a.png"])))
        self.assertTrue(cli_studio.wants_studio(
            builder(["generate", "--prompt", "x", "--type", "video"])))
        self.assertTrue(cli_studio.wants_studio(
            builder(["generate", "--prompt", "x", "--type", "video-edit"])))
        self.assertTrue(cli_studio.wants_studio(
            builder(["generate", "--prompt", "x", "--variants", "3"])))
        self.assertTrue(cli_studio.wants_studio(
            builder(["generate", "--prompt", "x", "--dry-run"])))


class ProjectSchemaTests(unittest.TestCase):
    """configproject.schema.json exists and validates the bundled project."""

    def test_default_schema_and_project_files_exist(self) -> None:
        from docs.toolbox.ai_toolbox.config_manager import DEFAULT_SCHEMA_PATH
        self.assertTrue(DEFAULT_SCHEMA_PATH.is_file())
        project = DEFAULT_SCHEMA_PATH.parent / "configproject.confproject.json"
        self.assertTrue(project.is_file())

    def test_bundled_project_validates_against_schema(self) -> None:
        from docs.toolbox.ai_toolbox.config_manager import (
            DEFAULT_SCHEMA_PATH, ConfigManager,
        )
        project = DEFAULT_SCHEMA_PATH.parent / "configproject.confproject.json"
        manager = ConfigManager(schema_path=DEFAULT_SCHEMA_PATH)
        self.assertTrue(manager.load(project), manager.last_error)
        self.assertEqual(manager.project_name(), "FULL_CINEMA_MANANAGTSYSTEM")
        self.assertGreater(len(manager.get_asset_types()), 0)
        self.assertGreater(len(manager.get_presets()), 0)

    def test_invalid_project_is_reported(self) -> None:
        from docs.toolbox.ai_toolbox.config_manager import (
            DEFAULT_SCHEMA_PATH, ConfigManager,
        )
        with tempfile.TemporaryDirectory() as tmp:
            bad = Path(tmp) / "broken.json"
            bad.write_text(json.dumps({"project_name": "X",
                                       "asset_types": "not-a-list"}),
                           encoding="utf-8")
            manager = ConfigManager(schema_path=DEFAULT_SCHEMA_PATH)
            self.assertFalse(manager.load(bad))
            self.assertTrue(manager.last_error)


class StudioUiWiringTests(unittest.TestCase):
    """Static wiring checks (no display): schema row + preview edit actions."""

    GUI = REPO_ROOT / "docs" / "toolbox" / "ai_toolbox" / "gui"

    def _read(self, name: str) -> str:
        return (self.GUI / name).read_text(encoding="utf-8")

    def test_basis_tab_has_project_schema_row(self) -> None:
        source = self._read("tabs_controls.py")
        self.assertIn("configproject.schema.json", source)
        self.assertIn("v_schema_file", source)
        self.assertIn("validate_project", source)
        self.assertIn('"choose_schema"', source)

    def test_actions_validate_via_config_manager(self) -> None:
        source = self._read("studio_actions.py")
        for symbol in ("def validate_project", "validate_project_files",
                       "def choose_schema", "set_project_schema"):
            self.assertIn(symbol, source, symbol)

    def test_editing_controls_live_in_left_media_tab(self) -> None:
        media = self._read("tabs_media.py")
        self.assertIn("Bild bearbeiten …", media)
        self.assertIn("Video bearbeiten …", media)
        self.assertIn('"edit_image"', media)
        self.assertIn('"edit_video"', media)
        preview = self._read("preview_panel.py")
        self.assertNotIn("Bild bearbeiten", preview)
        self.assertNotIn("Video bearbeiten", preview)
        self.assertNotIn("_edit_image", preview)
        window = self._read("app_window.py")
        self.assertIn('"edit_image": self.edit_image_file', window)
        self.assertIn('"edit_video": self.edit_video_file', window)
        self.assertNotIn('preview.callbacks["edit_image"]', window)

    def test_top_mode_switch_is_wired(self) -> None:
        window = self._read("app_window.py")
        self.assertIn("mode_switch", window)
        self.assertIn("_on_mode_switch", window)
        self.assertIn('"Image-Edit"', window)
        self.assertIn("sync_mode_switch", window)

    def test_edit_actions_fall_back_to_file_picker(self) -> None:
        actions = self._read("studio_actions.py")
        self.assertIn("def edit_image_file", actions)
        self.assertIn("def edit_video_file", actions)
        self.assertGreaterEqual(actions.count("filedialog.askopenfilename"), 2)
        self.assertIn("Bild zum Bearbeiten wählen", actions)
        self.assertIn("Video zum Bearbeiten wählen", actions)

    def test_no_builtin_default_models(self) -> None:
        root = REPO_ROOT / "docs" / "toolbox" / "ai_toolbox"
        studio = (root / "cli_studio.py").read_text(encoding="utf-8")
        self.assertNotIn("DEFAULT_MODELS", studio)
        self.assertNotIn("AUTO_MODEL", studio)
        self.assertNotIn("openrouter/auto", studio)
        jobs = (root / "gui" / "studio_jobs.py").read_text(encoding="utf-8")
        self.assertNotIn("DEFAULT_MODELS", jobs)
        self.assertNotIn("AUTO_MODEL", jobs)
        self.assertIn("Kein Modell", jobs)
        client = (root / "openrouter_client.py").read_text(encoding="utf-8")
        self.assertNotIn("AUTO_MODEL", client)
        creative = (root / "creative_prompts.py").read_text(encoding="utf-8")
        self.assertNotIn("openrouter/auto", creative)
        tabs = (root / "gui" / "tabs_controls.py").read_text(encoding="utf-8")
        self.assertIn("def current_model", tabs)
        self.assertIn("Modell-ID manuell eintragen", tabs)
        window = (root / "gui" / "app_window.py").read_text(encoding="utf-8")
        self.assertIn('_switch_tab("Modelle")', window)

    def test_markup_canvas_undo_and_fast_redraw(self) -> None:
        source = self._read("markup_canvas.py")
        for symbol in ("def undo", "Rückgängig", "_refresh_strokes",
                       "_photo_key", 'delete("stroke")', 'tags=("stroke",)'):
            self.assertIn(symbol, source, symbol)

    def test_creative_presets_wired_in_gui(self) -> None:
        media = self._read("tabs_media.py")
        for symbol in ("Kamera-Preset", "Bild-Aktion", "v_camera", "v_effect",
                       "v_image_action"):
            self.assertIn(symbol, media, symbol)
        request = self._read("studio_request.py")
        self.assertIn("video_prompt_with_presets", request)
        self.assertIn("image_prompt_with_action", request)
        window = self._read("app_window.py")
        self.assertIn("preset_errors", window)
        self.assertIn("Bild-Aktion benötigt", window)

    def test_presets_tab_and_preview_dialog_wired(self) -> None:
        presets_tab = self._read("tabs_presets.py")
        for symbol in ("def refresh_presets", "def apply_preset",
                       "def random_preset", "Preset suchen"):
            self.assertIn(symbol, presets_tab, symbol)
        controls = self._read("tabs_controls.py")
        self.assertIn("PresetsTabMixin", controls)
        self.assertIn('self.tv.add("Presets")', controls)
        window = self._read("app_window.py")
        self.assertIn('text="Vorschau"', window)
        self.assertIn("def show_preview", window)
        self.assertIn("preview_text", window)
        self.assertIn("plan_box", window)
        self.assertIn("plan_summary", window)
        creative = (REPO_ROOT / "docs" / "toolbox" / "ai_toolbox"
                    / "creative_prompts.py").read_text(encoding="utf-8")
        self.assertIn("def preview_text", creative)
        self.assertIn("def filter_presets", creative)


    def test_lazy_tabs_deferred_right_column_and_fast_preview(self) -> None:
        controls = self._read("tabs_controls.py")
        for symbol in ("def ensure_tab", "_TAB_BUILDERS", "_built_tabs"):
            self.assertIn(symbol, controls, symbol)
        self.assertNotIn("self._build_models()", controls)
        self.assertNotIn("self._build_presets()", controls)
        window = self._read("app_window.py")
        self.assertIn("command=self._on_tab_changed", window)
        self.assertIn("self.after(10, self._build_right)", window)
        self.assertIn("def _on_tab_changed", window)
        self.assertIn('ensure_tab("Medien-Inputs")', window)
        actions = self._read("studio_actions.py")
        self.assertIn("ensure_tab(name)", actions)
        preview = self._read("preview_panel.py")
        for symbol in ("def _on_configure", "after_idle", "_photo_key",
                       "_last_box", "id(self._pil)"):
            self.assertIn(symbol, preview, symbol)
        media = self._read("tabs_media.py")
        self.assertIn("def _ensure_video_section", media)
        self.assertIn('ensure_tab("Medien-Inputs")', media)

    def test_fast_tk_widgets_replace_ctk_in_tabs(self) -> None:
        base = self._read("tabs_base.py")
        for symbol in ("def _tk_label", "def _tk_button", "def _tk_menu",
                       "def _tk_scale", "def _tk_check"):
            self.assertIn(symbol, base, symbol)
        presets = self._read("tabs_presets.py")
        self.assertIn("tk.Listbox", presets)
        self.assertIn("def apply_selected", presets)
        self.assertNotIn("CTkScrollableFrame", presets)
        controls = self._read("tabs_controls.py")
        self.assertIn("tk.Entry", controls)
        self.assertIn("tk.Checkbutton", controls)
        self.assertIn("def _load_slots", controls)
        media = self._read("tabs_media.py")
        self.assertIn("_tk_button", media)
        self.assertIn("_tk_menu", media)
        advanced = self._read("tabs_advanced.py")
        self.assertIn("tk.Scale", advanced)
        self.assertIn("tk.OptionMenu", advanced)


class CliParityTests(unittest.TestCase):
    """Newest GUI functions are reachable from the CMD as well."""

    def test_config_validate_cli_ok(self) -> None:
        buf = io.StringIO()
        with redirect_stdout(buf):
            code = cli.main(["config", "validate"])
        self.assertEqual(code, 0)
        self.assertIn("Schema gültig", buf.getvalue())
        self.assertIn("Asset-Types", buf.getvalue())

    def test_config_validate_cli_json(self) -> None:
        buf = io.StringIO()
        with redirect_stdout(buf):
            code = cli.main(["config", "validate", "--json"])
        data = json.loads(buf.getvalue())
        self.assertEqual(code, 0)
        self.assertTrue(data["ok"])
        self.assertEqual(data["project_name"], "FULL_CINEMA_MANANAGTSYSTEM")
        self.assertGreater(data["asset_types"], 0)

    def test_config_validate_cli_reports_bad_schema(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            bad = Path(tmp) / "bad.schema.json"
            bad.write_text("{not json", encoding="utf-8")
            buf = io.StringIO()
            with redirect_stdout(buf):
                code = cli.main(["config", "validate", "--schema", str(bad),
                                 "--json"])
            data = json.loads(buf.getvalue())
        self.assertEqual(code, 1)
        self.assertFalse(data["ok"])
        self.assertTrue(data["error"])

    def test_edit_shortcut_image_dry_run(self) -> None:
        buf = io.StringIO()
        with mock.patch.object(openrouter_client, "_load_cache",
                               return_value={}), redirect_stdout(buf):
            code = cli.main(["generate", "--prompt", "p", "--model",
                             "example/model-x", "--edit",
                             "preview.png", "--dry-run"])
        data = json.loads(buf.getvalue())
        self.assertEqual(code, 0)
        self.assertEqual(data["kind"], "image-edit")
        ref = data["payload"]["input_references"][0]["image_url"]["url"]
        self.assertEqual(ref, "dry-run://preview.png")

    def test_edit_shortcut_video_dry_run(self) -> None:
        buf = io.StringIO()
        with mock.patch.object(openrouter_client, "_load_cache",
                               return_value={}), redirect_stdout(buf):
            code = cli.main(["generate", "--prompt", "p", "--model",
                             "example/model-x", "--edit",
                             "clip.mp4", "--dry-run"])
        data = json.loads(buf.getvalue())
        self.assertEqual(code, 0)
        self.assertEqual(data["kind"], "video-edit")
        ref = data["payload"]["input_references"][0]["image_url"]["url"]
        self.assertEqual(ref, "dry-run://clip.mp4")

    def test_dry_run_without_model_shows_plan(self) -> None:
        buf = io.StringIO()
        with mock.patch.object(openrouter_client, "_load_cache",
                               return_value={}), redirect_stdout(buf):
            code = cli.main(["generate", "--prompt", "p", "--edit",
                             "preview.png", "--dry-run"])
        data = json.loads(buf.getvalue())
        self.assertEqual(code, 0)
        self.assertTrue(data["dry_run"])
        self.assertEqual(data["payload"]["model"], "")

    def test_generate_without_model_requires_model_entry(self) -> None:
        buf = io.StringIO()
        with redirect_stdout(buf):
            code = cli.main(["generate", "--prompt", "p", "--edit",
                             "preview.png"])
        data = json.loads(buf.getvalue())
        self.assertEqual(code, 1)
        self.assertFalse(data["ok"])
        self.assertIn("Kein Modell", data["error"])

    def test_edit_shortcut_triggers_studio_routing(self) -> None:
        ns = cli._build_parser().parse_args(
            ["generate", "--prompt", "p", "--edit", "preview.png"])
        self.assertTrue(cli_studio.wants_studio(ns))

    def test_keys_status_cli_routes_to_handler(self) -> None:
        buf = io.StringIO()
        with redirect_stdout(buf):
            code = cli.main(["keys", "status", "--json"])
        data = json.loads(buf.getvalue())
        self.assertEqual(code, 0)
        self.assertIsInstance(data, list)
        for row in data:
            self.assertNotIn("sk-or-", json.dumps(row))
            self.assertIn("key_status", row)


class SecretSafetyTests(unittest.TestCase):
    """API keys stay inside the SecretVault callback — never in results/logs."""

    SENTINEL = "sk-or-TESTSENTINEL-0123456789"

    def test_key_only_used_in_auth_header_never_in_result_or_history(self) -> None:
        sentinel = self.SENTINEL
        seen: dict[str, object] = {}
        captured: dict[str, object] = {}

        class VaultStub:
            def execute_authorized_request(self, provider, callback, *,
                                           requires_key=True):
                seen["provider"] = provider
                seen["requires_key"] = requires_key
                return callback(sentinel)

        def fake_raw_request(method, url, payload=None, headers=None,
                             timeout=120.0):
            captured["headers"] = dict(headers or {})
            return json.dumps({
                "data": [{"b64_json": base64.b64encode(b"IMG").decode()}],
                "usage": {"cost": 0.04},
            }).encode("utf-8")

        guard = StubGuard()
        with tempfile.TemporaryDirectory() as tmp:
            with mock.patch.object(openrouter_client, "VAULT", VaultStub()), \
                    mock.patch.object(openrouter_client, "_raw_request",
                                      side_effect=fake_raw_request), \
                    mock.patch.object(openrouter_client, "get_models_catalog",
                                      return_value={}):
                result = openrouter_client.generate_images(
                    model="m", prompt="p", guard=guard, out_dir=tmp)
        self.assertTrue(result["ok"])
        self.assertEqual(seen["provider"], "openrouter")
        self.assertTrue(seen["requires_key"])
        self.assertEqual(captured["headers"].get("Authorization"),
                         f"Bearer {sentinel}")
        blob = json.dumps({"result": result, "jobs": guard.jobs})
        self.assertNotIn(sentinel, blob)

    def test_error_message_never_contains_key(self) -> None:
        sentinel = self.SENTINEL

        class VaultStub:
            def execute_authorized_request(self, provider, callback, *,
                                           requires_key=True):
                return callback(sentinel)

        def failing_raw_request(method, url, payload=None, headers=None,
                                timeout=120.0):
            raise RuntimeError("OpenRouter HTTP 401: unauthorized")

        with mock.patch.object(openrouter_client, "VAULT", VaultStub()), \
                mock.patch.object(openrouter_client, "_raw_request",
                                  side_effect=failing_raw_request), \
                mock.patch.object(openrouter_client, "get_models_catalog",
                                  return_value={}):
            result = openrouter_client.generate_images(
                model="m", prompt="p", guard=StubGuard())
        self.assertFalse(result["ok"])
        self.assertNotIn(sentinel, json.dumps(result))

    def test_dry_run_never_touches_the_secret_vault(self) -> None:
        class ExplodingVault:
            def execute_authorized_request(self, *args, **kwargs):
                raise AssertionError("dry-run must not access the SecretVault")

        buf = io.StringIO()
        with mock.patch.object(openrouter_client, "VAULT", ExplodingVault()), \
                mock.patch.object(openrouter_client, "_load_cache",
                                  return_value={}), \
                redirect_stdout(buf):
            code = cli.main(["generate", "--type", "image-edit",
                             "--model", "example/model-x", "--ref", "x.png",
                             "--dry-run", "--prompt", "p"])
        self.assertEqual(code, 0)
        self.assertTrue(json.loads(buf.getvalue())["dry_run"])

    def test_job_history_file_never_contains_key(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            history = Path(tmp) / "jobs_history.json"
            with mock.patch.object(budget_guard, "OUTPUT_DIR", Path(tmp)), \
                    mock.patch.object(budget_guard, "HISTORY_PATH", history):
                guard = budget_guard.BudgetGuard()
                guard.record_job({"kind": "image", "model": "m",
                                  "files": ["a.png"], "cost": 0.04})
                text = history.read_text(encoding="utf-8")
        self.assertNotIn("sk-or-", text)
        self.assertNotIn("api_key", text.lower())

    def test_static_secret_hygiene(self) -> None:
        root = REPO_ROOT / "docs" / "toolbox" / "ai_toolbox"
        client = (root / "openrouter_client.py").read_text(encoding="utf-8")
        self.assertIn("execute_authorized_request", client)
        self.assertNotIn("print(", client)
        dialog = (root / "gui" / "config_dialog.py").read_text(encoding="utf-8")
        self.assertIn('show="*"', dialog)
        cli_cfg = (root / "cli_config.py").read_text(encoding="utf-8")
        self.assertIn("getpass.getpass", cli_cfg)
        self.assertNotIn("print(key", cli_cfg)
        jobs = (root / "gui" / "studio_jobs.py").read_text(encoding="utf-8")
        self.assertNotIn("api_key", jobs)
        self.assertNotIn("token", jobs.lower())


class CreativePresetTests(unittest.TestCase):
    """Higgsfield-style presets: camera moves, effects, image actions."""

    def test_catalogue_sizes_and_integrity(self) -> None:
        from docs.toolbox.ai_toolbox.camera_presets import (CAMERA_PRESETS,
                                                             list_cameras)
        from docs.toolbox.ai_toolbox.effect_presets import (EFFECT_PRESETS,
                                                             list_effects)
        from docs.toolbox.ai_toolbox.image_actions import (IMAGE_ACTIONS,
                                                            list_actions)
        self.assertGreaterEqual(len(CAMERA_PRESETS), 50)
        self.assertGreaterEqual(len(EFFECT_PRESETS), 40)
        self.assertGreaterEqual(len(IMAGE_ACTIONS), 8)
        for slug, (label, group, prompt) in CAMERA_PRESETS.items():
            self.assertTrue(label and group and prompt, slug)
        for slug, (label, prompt) in EFFECT_PRESETS.items():
            self.assertTrue(label and prompt, slug)
        self.assertEqual(len(list_cameras()), len(CAMERA_PRESETS))
        self.assertEqual(len(list_effects()), len(EFFECT_PRESETS))
        self.assertEqual(len(list_actions()), len(IMAGE_ACTIONS))
        self.assertTrue(any(r["group"] == "vehicle" for r in list_cameras()))

    def test_video_prompt_composition(self) -> None:
        from docs.toolbox.ai_toolbox.creative_prompts import (
            video_prompt_with_presets,
        )
        composed = video_prompt_with_presets(
            "Hero enters the lobby", camera="crash_zoom_in",
            effect="bullet_time")
        self.assertEqual(composed["errors"], [])
        self.assertEqual(composed["camera"], "crash_zoom_in")
        self.assertEqual(composed["effect"], "bullet_time")
        self.assertIn("Hero enters the lobby", composed["prompt"])
        self.assertIn("Camera movement:", composed["prompt"])
        self.assertIn("Visual effect:", composed["prompt"])
        by_label = video_prompt_with_presets("p", camera="Bullet Time")
        self.assertEqual(by_label["camera"], "bullet_time")
        plain = video_prompt_with_presets("p", camera="Kein Preset",
                                          effect="Kein Preset")
        self.assertEqual(plain["prompt"], "p")
        self.assertEqual(plain["errors"], [])
        bad = video_prompt_with_presets("p", camera="nope", effect="nada")
        self.assertEqual(len(bad["errors"]), 2)

    def test_image_action_composition(self) -> None:
        from docs.toolbox.ai_toolbox.creative_prompts import (
            image_prompt_with_action,
        )
        res = image_prompt_with_action("", "remove_object")
        self.assertEqual(res["action"], "remove_object")
        self.assertEqual(res["errors"], [])
        self.assertIn("Remove the marked", res["prompt"])
        rep = image_prompt_with_action("a glowing CINEHAUS logo",
                                       "replace_object")
        self.assertIn("a glowing CINEHAUS logo", rep["prompt"])
        self.assertIn("Replace the marked area", rep["prompt"])
        ctx = image_prompt_with_action("only the left cable", "remove_object")
        self.assertIn("only the left cable", ctx["prompt"])
        none = image_prompt_with_action("keep me", "Keine Aktion")
        self.assertEqual(none["prompt"], "keep me")
        self.assertIsNone(none["action"])
        bad = image_prompt_with_action("x", "does_not_exist")
        self.assertTrue(bad["errors"])
        self.assertEqual(bad["prompt"], "x")

    def test_filter_presets_for_gui_browser(self) -> None:
        from docs.toolbox.ai_toolbox.creative_prompts import filter_presets
        all_rows = filter_presets("all")
        self.assertEqual(len(all_rows), 65 + 43 + 9)
        zoom = filter_presets("camera", "zoom")
        self.assertGreaterEqual(len(zoom), 8)
        for row in zoom:
            blob = (row["slug"] + row["label"] + row["group"]
                    + row["prompt"]).lower()
            self.assertIn("zoom", blob)
        actions = filter_presets("action", "remove")
        self.assertTrue(actions)
        self.assertTrue(all(r["kind"] == "action" for r in actions))

    def test_preview_text_contains_composed_prompt(self) -> None:
        from docs.toolbox.ai_toolbox.creative_prompts import preview_text
        text = preview_text({
            "media_type": "video", "model": "example/m",
            "prompt": "Hero enters. Camera movement: crash zoom.",
            "camera": "crash_zoom_in", "effect": "bullet_time",
            "resolution": "1080p", "duration": 8, "generate_audio": True,
            "reference_media": ["clips/x.mp4"], "preset_errors": []})
        self.assertIn("Medientyp: video", text)
        self.assertIn("Kamera-Preset: crash_zoom_in", text)
        self.assertIn("Effekt-Preset: bullet_time", text)
        self.assertIn("Camera movement: crash zoom", text)
        self.assertIn("Quellmedien: x.mp4", text)
        self.assertIn("Dauer: 8", text)
        missing = preview_text({
            "media_type": "image", "model": "", "prompt": "p",
            "resolution": "2K", "variants": 2, "output_format": "webp",
            "preset_errors": ["Unbekanntes Effekt-Preset 'x'"]})
        self.assertIn("FEHLER:", missing)
        self.assertIn("— (nicht gesetzt)", missing)

    def test_plan_summary_for_image_and_video(self) -> None:
        from docs.toolbox.ai_toolbox.creative_prompts import plan_summary
        img = plan_summary({"media_type": "image-edit", "model": "m",
                            "prompt": "Remove the marked object",
                            "image_action": "remove_object",
                            "references": ["a/base.png"]})
        self.assertIn("Geplant: image-edit", img)
        self.assertIn("Bild-Aktion=remove_object", img)
        self.assertIn("Refs: base.png", img)
        self.assertIn("Remove the marked object", img.splitlines()[1])
        vid = plan_summary({"media_type": "video", "model": "",
                            "prompt": "Hero enters. Camera movement: zoom.",
                            "camera": "crash_zoom_in", "effect": "bullet_time",
                            "reference_media": ["clips/x.mp4"]})
        self.assertIn("Kamera=crash_zoom_in", vid)
        self.assertIn("Effekt=bullet_time", vid)
        self.assertIn("— (nicht gesetzt)", vid)
        self.assertIn("Quelle: x.mp4", vid)


class CreativeCliTests(unittest.TestCase):
    """Creative presets reachable from the CMD (presets + generate flags)."""

    def test_presets_cli_json(self) -> None:
        buf = io.StringIO()
        with redirect_stdout(buf):
            code = cli.main(["presets", "--json"])
        data = json.loads(buf.getvalue())
        self.assertEqual(code, 0)
        self.assertGreaterEqual(len(data["camera"]), 50)
        self.assertGreaterEqual(len(data["effect"]), 40)
        self.assertGreaterEqual(len(data["action"]), 8)

    def test_presets_cli_text_kind(self) -> None:
        buf = io.StringIO()
        with redirect_stdout(buf):
            code = cli.main(["presets", "--kind", "action"])
        self.assertEqual(code, 0)
        text = buf.getvalue()
        self.assertIn("remove_object", text)
        self.assertNotIn("== camera", text)

    def test_presets_cli_search_filter(self) -> None:
        buf = io.StringIO()
        with redirect_stdout(buf):
            code = cli.main(["presets", "--kind", "camera", "--search",
                             "zoom", "--json"])
        data = json.loads(buf.getvalue())
        self.assertEqual(code, 0)
        rows = data["camera"]
        self.assertGreaterEqual(len(rows), 8)
        self.assertTrue(all("zoom" in r["slug"] or "zoom" in r["label"]
                            or "zoom" in r.get("group", "") for r in rows))

    def test_camera_effect_dry_run(self) -> None:
        buf = io.StringIO()
        with mock.patch.object(openrouter_client, "_load_cache",
                               return_value={}), redirect_stdout(buf):
            code = cli.main(["generate", "--prompt", "Hero enters",
                             "--model", "example/m", "--camera",
                             "crash_zoom_in", "--effect", "bullet_time",
                             "--dry-run"])
        data = json.loads(buf.getvalue())
        self.assertEqual(code, 0)
        self.assertEqual(data["kind"], "video")
        prompt = data["payload"]["prompt"]
        self.assertIn("Hero enters", prompt)
        self.assertIn("Camera movement:", prompt)
        self.assertIn("Visual effect:", prompt)

    def test_image_action_dry_run(self) -> None:
        buf = io.StringIO()
        with mock.patch.object(openrouter_client, "_load_cache",
                               return_value={}), redirect_stdout(buf):
            code = cli.main(["generate", "--prompt", "", "--model", "example/m",
                             "--action", "remove_object", "--ref", "x.png",
                             "--dry-run"])
        data = json.loads(buf.getvalue())
        self.assertEqual(code, 0)
        self.assertEqual(data["kind"], "image-edit")
        self.assertIn("Remove the marked", data["payload"]["prompt"])
        self.assertEqual(len(data["payload"]["input_references"]), 1)

    def test_unknown_preset_fails_cleanly(self) -> None:
        buf = io.StringIO()
        with redirect_stdout(buf):
            code = cli.main(["generate", "--prompt", "p", "--model", "m",
                             "--camera", "does-not-exist", "--dry-run"])
        data = json.loads(buf.getvalue())
        self.assertEqual(code, 1)
        self.assertFalse(data["ok"])
        self.assertIn("Kamera-Preset", data["error"])

    def test_action_requires_reference(self) -> None:
        buf = io.StringIO()
        with mock.patch.object(openrouter_client, "_load_cache",
                               return_value={}), redirect_stdout(buf):
            code = cli.main(["generate", "--prompt", "", "--model", "m",
                             "--action", "relight", "--dry-run"])
        data = json.loads(buf.getvalue())
        self.assertEqual(code, 1)
        self.assertIn("Referenz", data["error"])


if __name__ == "__main__":
    unittest.main()
