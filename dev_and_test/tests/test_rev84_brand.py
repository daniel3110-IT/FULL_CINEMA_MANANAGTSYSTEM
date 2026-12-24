"""Rev. 84 S1 — CineHouse brand & token layer (static gates)."""

import json
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
CSS = ROOT / "app" / "assets" / "css"
ICONS = ROOT / "app" / "assets" / "img" / "icons"


def _read(path: Path) -> str:
    return path.read_text(encoding="utf-8")


class BrandTokensTest(unittest.TestCase):
    def test_base_canvas_obsidian(self) -> None:
        tokens = _read(CSS / "tokens.css")
        self.assertIn("--ch-color-bg: #090a0f;", tokens)
        self.assertIn("--ch-color-surface: #12141d;", tokens)

    def test_brand_tokens_defined(self) -> None:
        tokens = _read(CSS / "tokens.css")
        self.assertIn("--ch-brand-crimson: #ff2a5f;", tokens)
        self.assertIn("--ch-brand-amber: #ff8c00;", tokens)
        self.assertIn(
            "--ch-gradient-brand: linear-gradient(135deg, #ff2a5f 0%, #ff8c00 100%);",
            tokens,
        )
        self.assertIn(
            "--ch-gradient-akzent: linear-gradient(135deg, #ff2a5f 0%, #ff8c00 100%);",
            tokens,
        )

    def test_glass_16px_gold_tint(self) -> None:
        tokens = _read(CSS / "tokens.css")
        self.assertIn("--ch-glass-blur: blur(16px) saturate(1.2);", tokens)
        self.assertIn("--ch-glass-hairline: rgba(212, 175, 55, 0.35);", tokens)

    def test_lux_amber_burgundy(self) -> None:
        tokens = _read(CSS / "tokens.css")
        self.assertIn("--ch-lux-amber: #e09f3e;", tokens)
        self.assertIn("--ch-lux-burgundy: #4a1525;", tokens)

    def test_cinehouse_css_in_chain_after_luxury(self) -> None:
        assets = _read(ROOT / "app" / "includes" / "assets.php")
        self.assertIn("'cinehouse.css',", assets)
        self.assertLess(
            assets.index("'luxury.css',"),
            assets.index("'cinehouse.css',"),
        )

    def test_brand_layer_rules(self) -> None:
        layer = _read(CSS / "cinehouse.css")
        self.assertIn(".ch-btn--primary", layer)
        self.assertIn("background-image: var(--ch-gradient-brand);", layer)
        self.assertIn(".ch-tab--active", layer)
        self.assertIn(".ch-scope-lux", layer)
        self.assertIn("--ch-panel-nav-active: var(--ch-brand-crimson);", layer)
        self.assertIn(".ch-wordmark", layer)
        self.assertIn(".ch-glass", layer)
        self.assertIn("[data-reveal]", layer)

    def test_icon_generator_has_brand_mark(self) -> None:
        generator = _read(ROOT / "app" / "tools" / "icon_generator.php")
        self.assertIn("'cinehouse' =>", generator)
        self.assertIn("Rev. 84", generator)

    def test_sprite_json_and_single_icon(self) -> None:
        sprite = _read(ICONS / "sprite.svg")
        self.assertIn('id="icon-cinehouse"', sprite)
        meta = json.loads(_read(ICONS / "icons.json"))
        self.assertIn("cinehouse", meta)
        self.assertEqual(meta["cinehouse"]["viewBox"], "0 0 24 24")
        single = _read(ICONS / "cinehouse.svg")
        self.assertIn("<path d=", single)

    def test_header_brand_mark(self) -> None:
        header = _read(ROOT / "app" / "includes" / "header.php")
        self.assertIn("class=\"ch-brand\"", header)
        self.assertIn("icon('cinehouse')", header)
        self.assertIn("ch-wordmark", header)
        self.assertIn(">CineHouse<", header)

    def test_footer_brand_and_reveal(self) -> None:
        footer = _read(ROOT / "app" / "includes" / "footer.php")
        self.assertIn("&copy; CineHouse", footer)
        self.assertIn("reveal.js", footer)

    def test_reveal_js_no_cdn(self) -> None:
        js = _read(ROOT / "app" / "assets" / "js" / "reveal.js")
        self.assertIn("IntersectionObserver", js)
        self.assertIn("prefers-reduced-motion", js)
        self.assertNotIn("http://", js)
        self.assertNotIn("https://", js)

    def test_line_cap_new_files(self) -> None:
        for rel in (
            "app/assets/css/cinehouse.css",
            "app/assets/js/reveal.js",
            "app/assets/css/tokens.css",
        ):
            count = len(_read(ROOT / rel).splitlines())
            self.assertLessEqual(count, 350, f"{rel} exceeds 350 lines ({count})")


if __name__ == "__main__":
    unittest.main()
