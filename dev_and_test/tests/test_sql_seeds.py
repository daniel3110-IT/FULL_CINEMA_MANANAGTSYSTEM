#!/usr/bin/env python3
"""
Guards for the generated SQL seed files (database/seeds/dev_test/sql/01_seed_accounts.sql,
database/seeds/dev_test/sql/02_seed_bulk.sql). Stdlib unittest – no database needed.

Run:  python3 -m unittest tests.test_sql_seeds -v
"""

from __future__ import annotations

import importlib.util
import random
import re
import unittest
from pathlib import Path

REPO = Path(__file__).resolve().parent.parent
# Rev. 46: the app code lives in <repo>/app, this test lives in
# dev_and_test/tests — same layout-aware climb as code_audit.py.
if REPO.name == "dev_and_test":
    REPO = REPO.parent
SQL_DIR = REPO / "database" / "seeds" / "dev_test" / "sql"
GENERATOR = REPO / "app" / "tools" / "generate_sql_seeds.py"
HASH_RE = re.compile(r"\$argon2id\$[^']+")
SEED_FILES = ("01_seed_accounts.sql", "02_seed_bulk.sql")


def _strip_quotes(sql: str) -> str:
    """Drop quoted literals so parentheses/commas inside them do not count."""
    out: list[str] = []
    quote = ""
    i = 0
    while i < len(sql):
        ch = sql[i]
        if quote:
            if ch == "\\" and quote == "'":
                i += 2
                continue
            if ch == quote:
                if i + 1 < len(sql) and sql[i + 1] == quote:
                    i += 2
                    continue
                quote = ""
            i += 1
            continue
        if ch in ("'", '"'):
            quote = ch
            i += 1
            continue
        out.append(ch)
        i += 1
    return "".join(out)


def _statements(text: str) -> list[str]:
    cleaned = "".join(
        "" if line.lstrip().startswith("--") else line + "\n"
        for line in text.splitlines())
    return [stmt for stmt in _strip_quotes(cleaned).split(";") if stmt.strip()]


class SeedSqlSyntaxTest(unittest.TestCase):
    def test_no_row_comma_before_next_insert(self) -> None:
        for name in SEED_FILES:
            lines = (SQL_DIR / name).read_text(encoding="utf-8").splitlines()
            for i, line in enumerate(lines[:-1]):
                if (line.startswith("  (") and line.endswith("),")
                        and lines[i + 1].startswith("INSERT INTO")):
                    self.fail(f"{name}:{i + 1} ends with ',' before a new INSERT")

    def test_parentheses_balanced_per_statement(self) -> None:
        for name in SEED_FILES:
            text = (SQL_DIR / name).read_text(encoding="utf-8")
            for stmt in _statements(text):
                depth = 0
                for ch in stmt:
                    if ch == "(":
                        depth += 1
                    elif ch == ")":
                        depth -= 1
                        if depth < 0:
                            self.fail(f"{name}: unmatched ')' in: {stmt[:120]}")
                self.assertEqual(depth, 0,
                                 f"{name}: unmatched '(' in: {stmt[:120]}")


class SeedGeneratorTest(unittest.TestCase):
    """Generator must reproduce the committed files (argon2-cffi required)."""

    @classmethod
    def setUpClass(cls) -> None:
        try:
            import argon2  # noqa: F401
        except ImportError:
            raise unittest.SkipTest("argon2-cffi not installed") from None
        spec = importlib.util.spec_from_file_location(
            "generate_sql_seeds", GENERATOR)
        module = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(module)
        cls.generator = module

    def test_generated_bulk_sql_matches_committed_file(self) -> None:
        random.seed(20261213)          # generiere_02() consumes the global RNG
        expected = (SQL_DIR / "02_seed_bulk.sql").read_text(encoding="utf-8")
        self.assertEqual(self.generator.generiere_02(), expected)

    def test_generated_accounts_sql_matches_except_hash_salts(self) -> None:
        expected = HASH_RE.sub(
            "<HASH>",
            (SQL_DIR / "01_seed_accounts.sql").read_text(encoding="utf-8"))
        actual = HASH_RE.sub("<HASH>", self.generator.generiere_01())
        self.assertEqual(actual, expected)


if __name__ == "__main__":
    unittest.main()
