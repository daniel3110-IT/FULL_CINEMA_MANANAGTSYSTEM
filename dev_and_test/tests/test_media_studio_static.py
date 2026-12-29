"""Static guards for the Rev. 108 Media Studio module (app/media/studio).

Stdlib only - no PHP runtime and no ComfyUI needed. Covers:
  layout    expected module files exist; every code file stays under 350 lines
  hygiene   PHP files open with <?php + declare(strict_types=1), no tabs,
            <= 120 columns, no curl_close(), no TODO/FIXME/XXX/HACK markers
  presets   style / lighting / format JSON is valid and complete (ids, zones)
  workflows API-format graphs: class_type + inputs, links resolve, token list
  symbols   Class::method references resolve against declared class members
  cli       dispatch table maps to functions that exist in cli/*.php
  docs      spec document exists and is linked from the docs index
  guard     .htaccess denies direct web access to the studio
"""
import json
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent

STUDIO = ROOT / "app" / "media" / "studio"
SRC = STUDIO / "src"
CLI = STUDIO / "cli"
MAX_LINES = 350
MAX_COLS = 120

EXPECTED = [
    "bootstrap.php",
    "cli.php",
    "cli/generate.php",
    "cli/tools.php",
    "README.md",
    ".htaccess",
    "presets/styles.json",
    "presets/lighting.json",
    "presets/formats.json",
    "workflows/README.md",
    "workflows/txt2img_sdxl.api.json",
    "workflows/txt2img_sdxl_hires.api.json",
    "workflows/img2img_sdxl.api.json",
    "workflows/inpaint_sdxl.api.json",
    "workflows/controlnet_union_sdxl.api.json",
    "workflows/ipadapter_style_sdxl.api.json",
    "workflows/flux_txt2img.api.json",
    "workflows/upscale_esrgan.api.json",
    "src/MediaPresetLibrary.php",
    "src/MediaPromptComposer.php",
    "src/MediaVramProfile.php",
    "src/MediaComfyGraphs.php",
    "src/MediaComfyClient.php",
    "src/MediaJobStore.php",
    "src/MediaComfyRunner.php",
    "src/MediaVectorPipeline.php",
    "src/MediaAssetLibrary.php",
    "src/MediaMaskCanvas.php",
    "src/MediaMaskRenderer.php",
    "src/MediaComicToolkit.php",
    "src/MediaLayeredExport.php",
    "src/MediaExternalBridge.php",
    "src/MediaStudio.php",
    "src/MediaStudioReferences.php",
]

STYLE_IDS = {
    "luxury_cinema", "imax_epic", "film_noir_luxury", "cartoon_art", "vector_art",
    "comic_graphic_novel", "comic_ink_noir", "comic_halftone_pop", "comic_manga_anime",
}
LIGHTING_IDS = {
    "golden_hour", "chiaroscuro_low_key", "volumetric_god_rays",
    "neon_rim_light", "soft_studio_key", "candlelight_lounge",
}
FORMAT_IDS = {
    "poster_cinema_2x3", "backdrop_cinema_16x9", "event_premiere_banner",
    "event_special_screening", "event_vip_night", "scene_widescreen_16x9", "scene_scope_239",
}
TOKEN_ALLOW = {
    "model", "positive", "negative", "width", "height", "seed", "steps", "cfg",
    "sampler", "scheduler", "prefix", "input_image", "mask_image", "grow_mask_by",
    "denoise", "refiner_model", "refiner_steps", "refiner_cfg", "refiner_denoise",
    "hires_width", "hires_height", "controlnet_model", "controlnet_image", "strength",
    "start_percent", "end_percent", "ipadapter_model", "reference_image", "weight",
    "weight_type", "start_at", "end_at", "unet", "weight_dtype", "clip_l", "t5",
    "vae", "upscale_model",
}
CLI_COMMANDS = [
    "presets", "compose", "generate", "edit", "inpaint", "upscale", "status",
    "health", "upload", "assets", "comic", "open", "reimport",
]


def php_files() -> list:
    return sorted(STUDIO.glob("*.php")) + sorted(SRC.glob("*.php")) + sorted(CLI.glob("*.php"))


class LayoutTest(unittest.TestCase):
    def test_expected_files_exist(self) -> None:
        missing = [rel for rel in EXPECTED if not (STUDIO / rel).is_file()]
        self.assertEqual(missing, [], f"missing module files: {missing}")

    def test_every_php_file_under_line_cap(self) -> None:
        for path in php_files():
            with self.subTest(file=path.name):
                lines = path.read_text(encoding="utf-8").splitlines()
                self.assertLess(len(lines), MAX_LINES, f"{path.name}: {len(lines)} lines")


class HygieneTest(unittest.TestCase):
    def test_php_header_and_style(self) -> None:
        for path in php_files():
            with self.subTest(file=path.name):
                text = path.read_text(encoding="utf-8")
                head = text.splitlines()[0]
                self.assertTrue(head.startswith("<?php") or head.startswith("#!"),
                                "must open with <?php (a #! shebang is allowed for CLI files)")
                self.assertIn("<?php", text[:64], "<?php must follow the shebang")
                self.assertIn("declare(strict_types=1);", text)
                self.assertNotIn("\t", text, "tab character found")
                self.assertNotIn("curl_close(", text)
                for marker in ("TODO", "FIXME", "XXX", "HACK"):
                    self.assertNotIn(marker, text, f"{marker} marker found")
                for number, line in enumerate(text.splitlines(), 1):
                    self.assertLessEqual(len(line), MAX_COLS, f"line {number} too long")

    def test_bootstrap_requires_every_src_file(self) -> None:
        bootstrap = (STUDIO / "bootstrap.php").read_text(encoding="utf-8")
        for path in sorted(SRC.glob("*.php")):
            self.assertIn(f"/src/{path.name}", bootstrap, f"{path.name} not required in bootstrap")


class PresetTest(unittest.TestCase):
    def load(self, name: str) -> dict:
        return json.loads((STUDIO / "presets" / name).read_text(encoding="utf-8"))

    def test_style_presets_complete(self) -> None:
        doc = self.load("styles.json")
        ids = {style["id"] for style in doc["styles"]}
        self.assertEqual(ids, STYLE_IDS)
        self.assertIn(doc["default"], ids)
        for style in doc["styles"]:
            for key in ("label", "family", "band", "lens", "rendering", "negative", "denoise_hint"):
                self.assertTrue(str(style.get(key, "")).strip(), f"{style['id']} missing {key}")
            self.assertTrue(0.1 <= float(style["denoise_hint"]) <= 0.9)

    def test_lighting_presets_complete(self) -> None:
        doc = self.load("lighting.json")
        ids = {entry["id"] for entry in doc["lighting"]}
        self.assertEqual(ids, LIGHTING_IDS)
        for entry in doc["lighting"]:
            self.assertTrue(entry["prompt"].strip())
            self.assertTrue(entry.get("modifiers"), f"{entry['id']} needs modifiers")
            for unit in entry.get("controlnet", []):
                self.assertIn(unit["unit"], ("depth", "canny", "normal", "lineart"))

    def test_format_presets_complete(self) -> None:
        doc = self.load("formats.json")
        ids = {fmt["id"] for fmt in doc["formats"]}
        self.assertEqual(ids, FORMAT_IDS)
        for entry in doc["formats"]:
            for key in ("use", "aspect", "width", "height", "output_width", "output_height", "target_dir"):
                self.assertIn(key, entry, f"{entry['id']} missing {key}")
            self.assertEqual(entry["width"] % 64, 0, f"{entry['id']} width not a multiple of 64")
            self.assertEqual(entry["height"] % 64, 0, f"{entry['id']} height not a multiple of 64")
            self.assertTrue(entry["target_dir"].startswith("app/media/"))
        poster = next(fmt for fmt in doc["formats"] if fmt["id"] == "poster_cinema_2x3")
        self.assertEqual(poster["aspect"], "2:3")
        self.assertEqual({zone["id"] for zone in poster["safe_zones"]},
                         {"title_safe", "billing_block", "top_margin"})
        uses = {fmt["use"] for fmt in doc["formats"]}
        self.assertTrue({"poster", "event", "scene"} <= uses)


class WorkflowTest(unittest.TestCase):
    def test_api_graphs_shape_links_and_tokens(self) -> None:
        files = sorted((STUDIO / "workflows").glob("*.api.json"))
        self.assertEqual(len(files), 8)
        for path in files:
            with self.subTest(graph=path.name):
                graph = json.loads(path.read_text(encoding="utf-8"))
                self.assertTrue(graph, "graph is empty")
                tokens = set()
                for node_id, node in graph.items():
                    self.assertRegex(str(node_id), r"^[0-9]+$")
                    self.assertIn("class_type", node)
                    self.assertIsInstance(node.get("inputs"), dict)
                    for value in node["inputs"].values():
                        if isinstance(value, str):
                            tokens |= set(re.findall(r"\{\{([a-z0-9_]+)\}\}", value))
                        if isinstance(value, list) and len(value) == 2:
                            self.assertIn(str(value[0]), graph, f"dangling link {value[0]}")
                self.assertTrue(tokens, f"{path.name} has no placeholders")
                self.assertTrue(tokens <= TOKEN_ALLOW, f"{path.name} unknown tokens {tokens - TOKEN_ALLOW}")


class SymbolTest(unittest.TestCase):
    def test_class_member_references_resolve(self) -> None:
        declared = {}
        for path in sorted(SRC.glob("*.php")):
            text = path.read_text(encoding="utf-8")
            match = re.search(r"final class (\w+)", text)
            self.assertIsNotNone(match, f"{path.name} declares no class")
            members = set(re.findall(r"function (\w+)\s*\(", text))
            members |= set(re.findall(r"\bconst (\w+)", text))
            declared[match.group(1)] = members
        self.assertEqual(len(declared), len(list(SRC.glob("*.php"))), "duplicate class names")
        for path in php_files():
            text = path.read_text(encoding="utf-8")
            for cls, member in re.findall(r"\b(Media[A-Z]\w+)::(\w+)\b", text):
                with self.subTest(file=path.name, ref=f"{cls}::{member}"):
                    self.assertIn(cls, declared, f"unknown class {cls}")
                    self.assertIn(member, declared[cls], f"{cls}::{member} not declared")


class CliTest(unittest.TestCase):
    def test_dispatch_table_maps_to_defined_functions(self) -> None:
        cli = (STUDIO / "cli.php").read_text(encoding="utf-8")
        handlers = dict(re.findall(r"'([a-z]+)'\s*=>\s*'(media_cli_[a-z_]+)'", cli))
        self.assertEqual(sorted(handlers), sorted(CLI_COMMANDS))
        defined = set()
        for path in CLI.glob("*.php"):
            defined |= set(re.findall(r"function (\w+)\s*\(", path.read_text(encoding="utf-8")))
        for command, handler in handlers.items():
            self.assertIn(handler, defined, f"{command} handler {handler} missing")
        self.assertIn("cli_parse_args", defined)
        self.assertIn("cli_parse_args(", cli)


class DocsTest(unittest.TestCase):
    def test_spec_doc_wave_register_and_links(self) -> None:
        spec = ROOT / "docs" / "toolbox" / "pipelines" / "media-studio.md"
        self.assertTrue(spec.is_file(), "spec document missing")
        self.assertIn("Rev. 108", spec.read_text(encoding="utf-8"))
        index = (ROOT / "docs" / "README.md").read_text(encoding="utf-8")
        self.assertIn("toolbox/pipelines/media-studio.md", index)
        hub = (ROOT / "docs" / "toolbox" / "pipelines" / "README.md").read_text(encoding="utf-8")
        self.assertIn("media-studio.md", hub)
        wave = (ROOT / "docs" / "project" / "topics" / "00_OPEN_TOPICS"
                / "Rev108_Media_Studio" / "00_EXECUTION_PLAN.md")
        self.assertTrue(wave.is_file(), "wave register missing")

    def test_runtime_target_dirs_have_markers(self) -> None:
        for rel in ("app/media/events/.gitkeep", "app/media/scenes/.gitkeep"):
            self.assertTrue((ROOT / rel).is_file(), rel)


class GuardTest(unittest.TestCase):
    def test_htaccess_denies_direct_access(self) -> None:
        text = (STUDIO / ".htaccess").read_text(encoding="utf-8")
        self.assertIn("Require all denied", text)
        self.assertIn("Deny from all", text)


if __name__ == "__main__":
    unittest.main()


