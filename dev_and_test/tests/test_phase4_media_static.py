"""Static guards for Rev. 46 Phase 4.0 (M-6 media posters + test seed).

Covers — static, no database or PHP runtime needed:
  FR-3  9 generated WebP posters exist (exact names, 800x1200, <= 300 KB each,
        total <= 2.5 MB, RIFF/WEBP magic)
  FR-4/5/6 seed 08: film IDs 100-108, PosterUrl files resolve, 18 screenings
        IDs 200-217, Master Admin argon2id hash (verifies the documented
        password when argon2-cffi is installed), INSERT IGNORE idempotency,
        verification SELECTs
  poster.php accepts the new media/movies/posters/ folder
"""
import importlib.util
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent

POSTER_DIR = ROOT / "dev_and_test" / "assets" / "dev_test_media" / "movies" / "posters"
SEED_08 = ROOT / "database" / "seeds" / "dev_test" / "sql" / "08_seed_media_and_test.sql"
GENERATOR = ROOT / "dev_and_test" / "tools_dev" / "generate_test_posters.py"

EXPECTED = [
    (100, "neon_horizon"),
    (101, "whispering_pines"),
    (102, "clockwork_alchemist"),
    (103, "crimson_velocity"),
    (104, "stardust_melody"),
    (105, "abyssal_echo"),
    (106, "paws_of_valhalla"),
    (107, "the_last_architect"),
    (108, "midnight_espresso"),
]
MAX_BYTES = 300 * 1024
TOTAL_MAX_BYTES = 2_500_000


def _webp_dimensions(path: Path) -> tuple[int, int] | None:
    """Parse width/height from a VP8 (lossy) WebP RIFF chunk."""
    data = path.read_bytes()
    if len(data) < 30 or data[0:4] != b"RIFF" or data[8:12] != b"WEBP":
        return None
    if data[12:16] != b"VP8 ":
        return None
    payload = data[20:]
    if payload[3:6] != b"\x9d\x01\x2a":
        return None
    w = int.from_bytes(payload[6:8], "little") & 0x3FFF
    h = int.from_bytes(payload[8:10], "little") & 0x3FFF
    return w, h


class PosterAssetTest(unittest.TestCase):
    """FR-3: 9 original WebP posters with exact names and limits."""

    def test_exact_nine_files_exist(self) -> None:
        # Rev. 65 (OT-005): the folder also holds the Rev. 64 generated assets
        # (<slug>_poster.svg|png) — scope the exact-match check to the nine
        # legacy poster_<id>_<slug>.webp assets this guard is responsible for.
        names = sorted(p.name for p in POSTER_DIR.glob("poster_*.webp") if p.is_file())
        expected = sorted(f"poster_{fid}_{slug}.webp" for fid, slug in EXPECTED)
        self.assertEqual(names, expected)

    def test_each_poster_is_valid_webp_800x1200_under_limit(self) -> None:
        total = 0
        for fid, slug in EXPECTED:
            path = POSTER_DIR / f"poster_{fid}_{slug}.webp"
            with self.subTest(poster=path.name):
                self.assertLessEqual(path.stat().st_size, MAX_BYTES)
                total += path.stat().st_size
                self.assertEqual(_webp_dimensions(path), (800, 1200))
        self.assertLessEqual(total, TOTAL_MAX_BYTES)


class Seed08Test(unittest.TestCase):
    """FR-4/5/6: seed content, poster linkage, admin hash, idempotency."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.sql = SEED_08.read_text(encoding="utf-8")

    def test_nine_films_ids_100_108_with_existing_posters(self) -> None:
        for fid, slug in EXPECTED:
            with self.subTest(film=fid):
                pat = rf"\({fid},'[^']+',.*?'media/movies/posters/poster_{fid}_{slug}\.webp'"
                self.assertRegex(self.sql, pat)
                self.assertTrue((POSTER_DIR / f"poster_{fid}_{slug}.webp").is_file())

    def test_eighteen_screenings_ids_200_217_across_halls(self) -> None:
        rows = re.findall(
            r"\((\d{3}),\s*DATE_ADD\(CURDATE\(\), INTERVAL (\d+) DAY\),\s*'(\d\d:\d\d:\d\d)',"
            r"\s*(\d+),\s*(10\d),",
            self.sql,
        )
        self.assertEqual(len(rows), 18)
        ids = sorted(int(r[0]) for r in rows)
        self.assertEqual(ids, list(range(200, 218)))
        films_in = [int(r[4]) for r in rows]
        for fid, _slug in EXPECTED:
            self.assertGreaterEqual(films_in.count(fid), 2, f"film {fid} needs >= 2 screenings")
        halls: dict[int, set[int]] = {}
        for r in rows:
            halls.setdefault(int(r[4]), set()).add(int(r[3]))
        for fid, hall_set in halls.items():
            self.assertGreaterEqual(len(hall_set), 2, f"film {fid} should use >= 2 halls")

    def test_master_admin_argon2id_row(self) -> None:
        m = re.search(
            r"\('admin@ki-cinehaus\.local','[^']+','(\$argon2id\$[^']+)','mgmt',1\)", self.sql
        )
        self.assertIsNotNone(m, "master admin INSERT row missing")
        self.assertIn("Admin!Test2026", self.sql, "test password must be documented inline")
        self.assertNotRegex(self.sql, r"PassHash[^\\n]*Admin!Test2026")

    def test_hash_verifies_documented_password(self) -> None:
        try:
            from argon2 import PasswordHasher
        except ImportError:
            self.skipTest("argon2-cffi not installed")
        m = re.search(r"(\$argon2id\$[^']+)", self.sql)
        self.assertIsNotNone(m)
        self.assertTrue(PasswordHasher().verify(m.group(1), "Admin!Test2026"))

    def test_idempotent_inserts_and_verification_selects(self) -> None:
        inserts = re.findall(r"INSERT(?: IGNORE)? INTO `(Film|Auffuehrung|Benutzer)`", self.sql)
        self.assertEqual(sorted(inserts), ["Auffuehrung", "Benutzer", "Film"])
        for table in ("Film", "Auffuehrung", "Benutzer"):
            self.assertIn(f"INSERT IGNORE INTO `{table}`", self.sql)
        self.assertIn("08_seed_media_and_test OK", self.sql)
        self.assertGreaterEqual(self.sql.count("expect"), 3)


class PosterResolverTest(unittest.TestCase):
    """poster_pfad() must accept the new media/movies/posters/ folder."""

    def test_resolver_accepts_plural_posters_folder(self) -> None:
        src_php = (ROOT / "app" / "includes" / "poster.php").read_text(encoding="utf-8")
        self.assertIn("str_starts_with($rel, 'media/movies/poster/')", src_php)
        self.assertIn("str_starts_with($rel, 'media/movies/posters/')", src_php)


class GeneratorDeterminismTest(unittest.TestCase):
    """Tier-1 generator: deterministic output, no time/random seeding."""

    def test_generator_exists_and_is_deterministic(self) -> None:
        text = GENERATOR.read_text(encoding="utf-8")
        self.assertIn("random.Random(fid", text)
        self.assertNotIn("random.seed()", text)
        spec = importlib.util.spec_from_file_location("gen_posters", GENERATOR)
        module = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(module)
        film = module.FILMS[0]
        original = (module.WIDTH, module.HEIGHT)
        try:
            module.WIDTH, module.HEIGHT = 48, 72
            first = module.render_film(film)
            second = module.render_film(film)
        finally:
            module.WIDTH, module.HEIGHT = original
        self.assertEqual(len(first), 72)
        self.assertEqual(first, second)


if __name__ == "__main__":
    unittest.main()

