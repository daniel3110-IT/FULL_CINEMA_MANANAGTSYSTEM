#!/usr/bin/env python3
"""Static + functional tests for the Rev. 64 wave (S14–S19).

No PHP runtime / database required:
  - S14: backup/restore scripts + backup_helper (syntax, open-format contract)
  - S15: asset generators (compile, catalog counts, deterministic output, badges)
  - S16: Coming-2027 badge in the home premiere section
  - S17: classics browse moved into the Filmarchiv (Rev. 65/OT-003/OT-004) —
    no public route enum/title/alias, MVC trio removed, no header nav link
  - S18: docs truth-sync markers
  - guard: no rental tables (a cinema does not rent films out)

Run:  python3 -m unittest discover -s dev_and_test/tests -p 'test_rev64_static.py' -v
"""

from __future__ import annotations

import json
import shutil
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent
KINO = ROOT / "app"
TOOLS = KINO / "tools"
TOOLS_DEV = ROOT / "dev_and_test" / "tools_dev"
DOCS = ROOT / "docs" / "01_project_topics"  # renamed in e9d087d (was 01_project_open_topics)


def read(rel: str) -> str:
    return (KINO / rel).read_text(encoding="utf-8")


class Rev64KlassikerRouteTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.index = read("index.php")
        cls.header = read("includes/header.php")

    def test_route_enum_title_alias(self) -> None:
        # Rev. 65 (OT-003): the public classics route moved into the
        # Management-Interface Filmarchiv — enum/title/alias are gone.
        self.assertNotIn("case Klassiker            = 'klassiker';", self.index)
        self.assertNotIn("'Klassiker – CINEHAUS'", self.index)
        self.assertNotIn("'classics' => 'klassiker'", self.index)

    def test_mvc_trio_removed(self) -> None:
        # Rev. 65 (OT-004): the dead public classics MVC trio + filter module
        # were deleted — the feature lives in admin_films_archive (see test_rev65).
        for rel in ("pages/klassiker.php", "controllers/klassiker.php",
                    "views/klassiker.php", "includes/classics_filters.php"):
            self.assertFalse((KINO / rel).exists(), f"stale {rel} must be gone")

    def test_header_nav_link(self) -> None:
        # Rev. 65 (OT-003): no classics link in the public main navigation.
        self.assertNotIn("'klassiker'", self.header)

    def test_no_rental_schema(self) -> None:
        sql = read("sql/cinehausdb.sql")
        self.assertNotIn("BenutzerAusleihe", sql)
        self.assertNotIn("FilmAusleiheKonfig", sql)


class Rev64PosterFallbackTest(unittest.TestCase):
    def test_generated_poster_step_between_original_and_placeholder(self) -> None:
        poster = read("includes/poster.php")
        self.assertIn("media/movies/placeholderposter/' . $slug . '_poster.'", poster)
        i_original = poster.index("_original.' . $ext;")
        i_generated = poster.index("_poster.' . $ext;")
        i_placeholder = poster.index("_placeholder.svg';")
        self.assertLess(i_original, i_generated)
        self.assertLess(i_generated, i_placeholder)


class Rev64HomeBadgeTest(unittest.TestCase):
    def test_coming_2027_badge_present(self) -> None:
        home = read("views/home.php")
        self.assertIn("Coming 2027", home)
        self.assertIn(">= 2027", home)


class Rev64AssetGeneratorTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        if str(TOOLS) not in sys.path:
            sys.path.insert(0, str(TOOLS))
        import asset_catalog as cat
        cls.cat = cat

    def test_generator_files_exist_and_compile(self) -> None:
        for name in ("asset_catalog.py", "generate_movie_posters.py",
                     "generate_movie_backdrops.py", "generate_ui_icons.py"):
            path = TOOLS / name
            self.assertTrue(path.is_file(), f"missing {name}")
            compile(path.read_text(encoding="utf-8"), str(path), "exec")

    def test_catalog_counts_and_2027_titles(self) -> None:
        films = self.cat.all_films()
        self.assertEqual(len(films), 52)
        ids = sorted(int(f["id"]) for f in films)
        self.assertEqual(ids[0], 401)
        self.assertEqual(ids[-1], 530)
        upcoming = [f for f in films if str(f.get("premiere", "")).startswith("2027")]
        self.assertGreaterEqual(len(upcoming), 10)
        classics = [f for f in films if int(f.get("is_classic", 0)) == 1]
        self.assertEqual(len(classics), 20)

    def test_slug_mirrors_php_film_slug(self) -> None:
        self.assertEqual(self.cat.film_slug("Die letzte Fähre"), "Die_letzte_Faehre")
        self.assertEqual(self.cat.film_slug("Küstenwache: Sturmflut"), "Kuestenwache_Sturmflut")
        self.assertEqual(self.cat.film_slug("2001: A Space Odyssey"), "2001_A_Space_Odyssey")
        self.assertEqual(self.cat.film_slug("!!!"), "films")

    def test_icon_generator_smoke(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            out = Path(tmp) / "badges"
            r = subprocess.run([sys.executable, str(TOOLS / "generate_ui_icons.py"),
                                f"--out={out}"], capture_output=True, text=True)
            self.assertEqual(r.returncode, 0, r.stderr)
            names = sorted(p.name for p in out.glob("*.svg"))
            self.assertGreaterEqual(len(names), 19)
            for expected in ("tier_bronze.svg", "tier_platinum.svg", "fsk_0.svg",
                             "fsk_16.svg", "badge_classic.svg", "badge_watchlist.svg"):
                self.assertIn(expected, names)
            manifest = json.loads((Path(tmp) / "asset_manifest.json").read_text("utf-8"))
            self.assertIn("badges", manifest["sections"])

    def test_poster_generator_deterministic_svg_and_png(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            a, b = Path(tmp) / "a", Path(tmp) / "b"
            for d in (a, b):
                r = subprocess.run([sys.executable, str(TOOLS / "generate_movie_posters.py"),
                                    "--id=401", f"--out={d}"], capture_output=True, text=True)
                self.assertEqual(r.returncode, 0, r.stderr)
            svg_a = (a / "Nordlicht_poster.svg").read_bytes()
            self.assertEqual(svg_a, (b / "Nordlicht_poster.svg").read_bytes())
            self.assertEqual((a / "Nordlicht_poster.png").read_bytes(),
                             (b / "Nordlicht_poster.png").read_bytes())
            self.assertIn(b"FSK 12", svg_a)

    def test_backdrop_generator_one_film_svg(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            out = Path(tmp) / "bd"
            r = subprocess.run([sys.executable, str(TOOLS / "generate_movie_backdrops.py"),
                                "--id=502", "--no-png", f"--out={out}"],
                               capture_output=True, text=True)
            self.assertEqual(r.returncode, 0, r.stderr)
            svg = out / "2001_A_Space_Odyssey_backdrop.svg"
            self.assertTrue(svg.is_file())
            text = svg.read_text(encoding="utf-8")
            self.assertIn("<svg", text)
            self.assertIn("FSK 12", text)


class Rev64BackupScriptTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.backup = (TOOLS_DEV / "backup_cinehaus.sh").read_text("utf-8")
        cls.restore = (TOOLS_DEV / "restore_cinehaus.sh").read_text("utf-8")

    def test_scripts_exist_with_shebang(self) -> None:
        for rel in ("backup_cinehaus.sh", "restore_cinehaus.sh", "backup_helper.py"):
            self.assertTrue((TOOLS_DEV / rel).is_file(), f"missing {rel}")
        self.assertTrue(self.backup.startswith("#!/usr/bin/env bash"))
        self.assertTrue(self.restore.startswith("#!/usr/bin/env bash"))

    def test_backup_open_format_contract(self) -> None:
        for marker in ("db_full.sql", "SHA256SUMS", "sha256sum", "backup_helper.py",
                       "asset_manifest.json", "backup_metadata.json"):
            self.assertIn(marker, self.backup)

    def test_restore_confirmation_gate(self) -> None:
        self.assertIn("--yes", self.restore)
        self.assertIn("DRY RUN", self.restore)
        self.assertIn("sha256sum -c", self.restore)

    def test_backup_dir_gitignored(self) -> None:
        gi = (ROOT / ".gitignore").read_text(encoding="utf-8")
        self.assertIn("dev_and_test/backups/", gi, "backup output must never be committed")

    def test_bash_syntax(self) -> None:
        bash = shutil.which("bash")
        if not bash:
            self.skipTest("bash not installed")
        for rel in ("backup_cinehaus.sh", "restore_cinehaus.sh"):
            r = subprocess.run([bash, "-n", str(TOOLS_DEV / rel)],
                               capture_output=True, text=True)
            self.assertEqual(r.returncode, 0, f"{rel}: {r.stderr}")

    def test_backup_helper_jsonify(self) -> None:
        helper = TOOLS_DEV / "backup_helper.py"
        compile(helper.read_text(encoding="utf-8"), str(helper), "exec")
        with tempfile.TemporaryDirectory() as tmp:
            tsv = Path(tmp) / "t.tsv"
            out = Path(tmp) / "t.json"
            tsv.write_text("ID_Benutzer\tName\n2001\tCineClub Standard\n2002\tNULL\n",
                           encoding="utf-8")
            r = subprocess.run([sys.executable, str(helper), "jsonify",
                                str(tsv), str(out), "members"], capture_output=True, text=True)
            self.assertEqual(r.returncode, 0, r.stderr)
            data = json.loads(out.read_text("utf-8"))
            self.assertEqual(data["table"], "members")
            self.assertEqual(data["row_count"], 2)
            self.assertIsNone(data["rows"][1]["name"])


class Rev64DocsSyncTest(unittest.TestCase):
    def test_wave_docs_mention_rev64(self) -> None:
        status = (DOCS / "IMPLEMENTATION_STATUS.md").read_text("utf-8")
        tasks = (DOCS / "Open_New_Topics.md").read_text("utf-8")
        template = DOCS / "_project-templates" / "07_rev64_plan_and_assets.md"
        self.assertTrue(template.is_file(), "missing Rev. 64 template doc")
        self.assertIn("Rev. 64", status)
        self.assertIn("S14", status)
        self.assertIn("S14", tasks)
        self.assertIn("S19", tasks)
        readme = (ROOT / "README.md").read_text("utf-8")
        self.assertIn("Rev. 64", readme)

    def test_docs_hub_uses_renamed_folder(self) -> None:
        # e9d087d renamed docs/01_project_open_topics → docs/01_project_topics;
        # the active hub index and the root README must not point at the old name.
        self.assertTrue(DOCS.is_dir(), f"missing hub folder {DOCS}")
        for rel in ("docs/README.md", "README.md"):
            text = (ROOT / rel).read_text(encoding="utf-8")
            self.assertNotIn("01_project_open_topics", text,
                             f"{rel} still points at the removed hub folder")


if __name__ == "__main__":
    unittest.main()
