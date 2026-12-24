#!/usr/bin/env python3
"""
Static regression tests for the archive filter LIKE escaping (G3-08 / M-16).

Run:  python3 -m unittest tests.test_archive_filter_static -v

The test reads app/includes/archive_filters.php (no PHP runtime required) and
asserts that user search input is escaped with an explicit ESCAPE clause.
"""

from __future__ import annotations

import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
# Rev. 46: the app code lives in <repo>/app, this test lives in
# dev_and_test/tests — same layout-aware climb as code_audit.py.
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent
SRC = ROOT / "app" / "includes" / "archive_filters.php"


class ArchiveFilterEscapeTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.source = SRC.read_text(encoding="utf-8")

    def test_file_exists(self) -> None:
        self.assertTrue(SRC.is_file(), f"missing {SRC}")

    def test_explicit_escape_clause_present(self) -> None:
        self.assertIn("ESCAPE '!'", self.source,
                      "archive search must use an explicit ESCAPE clause (G3-08)")

    def test_wildcards_and_escape_char_are_escaped(self) -> None:
        self.assertIn("str_replace(['!', '%', '_'], ['!!', '!%', '!_']", self.source,
                      "search input must escape !, % and _")

    def test_no_unescaped_like_without_escape(self) -> None:
        # every LIKE on the free-text search must be followed by ESCAPE '!'
        for line in self.source.splitlines():
            if "LIKE ?" in line and "f.Titel" in line:
                self.assertIn("ESCAPE '!'", line)


if __name__ == "__main__":
    unittest.main()
