#!/usr/bin/env python3
"""Fallback PHP structural linter — host gate: PHP CLI (`php -l`) unavailable.

Lightweight, dependency-free sanity checker for PHP source files:

* tokenises PHP segments (`<?php ... ?>`, `<?= ... ?>`) while skipping HTML,
  strings (incl. `{$...}` interpolation), comments and heredoc/nowdoc blocks,
* verifies balanced `()` / `[]` / `{}` delimiters,
* verifies alternative control-structure syntax across HTML boundaries
  (`if:` ... `endif;`, `foreach:` ... `endforeach;`, `for:`/`while:`/`switch:`),
* reports unclosed strings / comments / heredoc and mismatched closers as
  `path:line: message`.

This is NOT a full PHP parser — it is an automated gate for hosts where the
PHP CLI is missing. Exit code 0 = no structural findings, 1 = findings.

Usage (default path: app):
    python3 dev_and_test/tools_dev/php_lint_fallback.py [path ...]

Project rule: standard library only, no external dependencies.
"""
from __future__ import annotations

import os
import re
import sys

CONTROL_KW = {"if", "elseif", "foreach", "for", "while", "switch"}
ALT_PUSH = {"if", "foreach", "for", "while", "switch"}
ALT_END = {
    "endif": "if",
    "endforeach": "foreach",
    "endfor": "for",
    "endwhile": "while",
    "endswitch": "switch",
}
IDENT_RE = re.compile(r"[A-Za-z_\x80-\uffff][A-Za-z0-9_\x80-\uffff]*")
PHP_OPEN_RE = re.compile(r"<\?(?:php(?=\s|$)|=)", re.IGNORECASE)
HEREDOC_RE = re.compile(
    r"<<<[ \t]*(['\"]?)([A-Za-z_][A-Za-z0-9_]*)\1[ \t]*\r?\n"
)


class Scanner:
    def __init__(self, path: str, src: str, report: "Report") -> None:
        self.path = path
        self.src = src
        self.n = len(src)
        self.report = report
        self.line = 1
        self.php = False
        self.stack: list[tuple[str, int, object]] = []
        self.pending_ctrl: str | None = None
        self.after_ctrl: str | None = None

    # --- string helpers -----------------------------------------------------

    def skip_single(self, i: int) -> int:
        start = self.line
        i += 1
        while i < self.n:
            c = self.src[i]
            if c == "\\":
                i += 2
                continue
            if c == "'":
                return i + 1
            if c == "\n":
                self.line += 1
            i += 1
        self.report.err(start, "unclosed single-quoted string")
        return i

    def skip_dq(self, i: int, quote: str) -> int:
        """Double-quoted / backtick string with `{$...}` `${...}` interpolation."""
        start = self.line
        i += 1
        while i < self.n:
            c = self.src[i]
            if c == "\\":
                i += 2
                continue
            if c == quote:
                return i + 1
            if c == "{" and i + 1 < self.n and self.src[i + 1] == "$":
                i = self.scan_interpolation(i)
                continue
            if c == "$" and i + 1 < self.n and self.src[i + 1] == "{":
                i = self.scan_interpolation(i + 1)
                continue
            if c == "\n":
                self.line += 1
            i += 1
        self.report.err(start, "unclosed double-quoted string")
        return i

    def scan_interpolation(self, i: int) -> int:
        """`i` points at the opening `{`; returns the index after its `}`."""
        start = self.line
        depth = 0
        while i < self.n:
            c = self.src[i]
            if c == "{":
                depth += 1
                i += 1
            elif c == "}":
                depth -= 1
                i += 1
                if depth == 0:
                    return i
            elif c == "'":
                i = self.skip_single(i)
            elif c == '"':
                i = self.skip_dq(i, '"')
            else:
                if c == "\n":
                    self.line += 1
                i += 1
        self.report.err(start, "unclosed string interpolation")
        return i

    def skip_heredoc(self, i: int) -> int:
        start = self.line
        m = HEREDOC_RE.match(self.src, i)
        if not m:
            self.report.err(start, "invalid heredoc opener")
            return i + 3
        label = m.group(2)
        self.line += 1
        i = m.end()
        while i < self.n:
            nl = self.src.find("\n", i)
            end = self.n if nl == -1 else nl
            seg = self.src[i:end]
            stripped = seg.lstrip(" \t")
            if stripped.startswith(label):
                rest = stripped[len(label):]
                if rest == "" or rest[0] in ";,)\r" or rest[0] in " \t":
                    lead = len(seg) - len(stripped)
                    return i + lead + len(label)
            if nl == -1:
                break
            self.line += 1
            i = nl + 1
        self.report.err(start, "unclosed heredoc/nowdoc block")
        return i

    # --- delimiter matching ------------------------------------------------

    def close_round(self) -> None:
        self.pending_ctrl = None
        if not self.stack or self.stack[-1][0] != "(":
            self.report.err(self.line, "unmatched ')'")
            self.after_ctrl = None
            return
        _kind, _oline, ctrl = self.stack.pop()
        self.after_ctrl = str(ctrl) if ctrl else None

    def close_square(self) -> None:
        if self.stack and self.stack[-1][0] == "[":
            self.stack.pop()
        else:
            self.report.err(self.line, "unmatched ']'")

    def close_curly(self) -> None:
        if self.stack and self.stack[-1][0] == "{":
            self.stack.pop()
        else:
            self.report.err(self.line, "unmatched '}'")

    def close_alt(self, word: str) -> None:
        expected = ALT_END[word]
        if self.stack and self.stack[-1][0] == "alt" and self.stack[-1][2] == expected:
            self.stack.pop()
            return
        top = self.stack[-1] if self.stack else None
        desc = f"{top[0]} opened at line {top[1]}" if top else "empty stack"
        self.report.err(self.line, f"unexpected '{word};' (top: {desc})")

    # --- main scan ---------------------------------------------------------

    def run(self) -> None:
        src, n = self.src, self.n
        i = 0
        while i < n:
            if not self.php:
                m = PHP_OPEN_RE.search(src, i)
                if not m:
                    return
                i = m.end()
                self.php = True
                self.pending_ctrl = None
                self.after_ctrl = None
                continue
            c = src[i]
            if c == "\n":
                self.line += 1
                i += 1
                continue
            if c in " \t\r":
                i += 1
                continue
            if c == "?" and i + 1 < n and src[i + 1] == ">":
                self.php = False
                i += 2
                continue
            if c in "'\"`":
                self.after_ctrl = None
                i = self.skip_single(i) if c == "'" else self.skip_dq(i, c)
                continue
            if c == "/" and i + 1 < n and src[i + 1] == "/":
                i += 2
                while i < n:
                    if src[i] == "\n":
                        break
                    if src[i] == "?" and i + 1 < n and src[i + 1] == ">":
                        break
                    i += 1
                continue
            if c == "#":
                if i + 1 < n and src[i + 1] == "[":
                    self.stack.append(("[", self.line, None))
                    self.after_ctrl = None
                    i += 2
                    continue
                i += 1
                while i < n:
                    if src[i] == "\n":
                        break
                    if src[i] == "?" and i + 1 < n and src[i + 1] == ">":
                        break
                    i += 1
                continue
            if c == "/" and i + 1 < n and src[i + 1] == "*":
                end = src.find("*/", i + 2)
                if end == -1:
                    self.report.err(self.line, "unclosed block comment")
                    return
                self.line += src.count("\n", i + 2, end)
                i = end + 2
                continue
            if c == "<" and src.startswith("<<<", i):
                self.pending_ctrl = None
                self.after_ctrl = None
                i = self.skip_heredoc(i)
                continue
            m = IDENT_RE.match(src, i)
            if m:
                word = m.group(0)
                i = m.end()
                if word in CONTROL_KW:
                    self.pending_ctrl = word
                    continue
                if word in ALT_END:
                    self.close_alt(word)
                    self.after_ctrl = None
                    self.pending_ctrl = None
                    continue
                self.pending_ctrl = None
                self.after_ctrl = None
                continue
            if c == "(":
                self.stack.append(("(", self.line, self.pending_ctrl))
                self.pending_ctrl = None
                self.after_ctrl = None
                i += 1
                continue
            if c == ")":
                self.close_round()
                i += 1
                continue
            if c == "[":
                self.stack.append(("[", self.line, None))
                self.after_ctrl = None
                i += 1
                continue
            if c == "]":
                self.close_square()
                i += 1
                continue
            if c == "{":
                self.stack.append(("{", self.line, None))
                self.pending_ctrl = None
                self.after_ctrl = None
                i += 1
                continue
            if c == "}":
                self.close_curly()
                i += 1
                continue
            if c == ":":
                if self.after_ctrl in ALT_PUSH:
                    self.stack.append(("alt", self.line, self.after_ctrl))
                self.pending_ctrl = None
                self.after_ctrl = None
                i += 1
                continue
            if c == ";":
                self.pending_ctrl = None
                self.after_ctrl = None
                i += 1
                continue
            self.pending_ctrl = None
            self.after_ctrl = None
            i += 1

    def finish(self) -> None:
        for kind, oline, ctrl in self.stack:
            label = f"alt:{ctrl}" if kind == "alt" else kind
            self.report.err(oline, f"unclosed '{label}' opened here")


class Report:
    def __init__(self, path: str) -> None:
        self.path = path
        self.items: list[str] = []

    def err(self, line: int, msg: str) -> None:
        self.items.append(f"{self.path}:{line}: {msg}")


def lint_file(path: str) -> list[str]:
    try:
        with open(path, "r", encoding="utf-8", errors="replace") as fh:
            src = fh.read()
    except OSError as exc:
        return [f"{path}:0: cannot read file ({exc})"]
    report = Report(path)
    scanner = Scanner(path, src, report)
    scanner.run()
    scanner.finish()
    return report.items


def collect_php(paths: list[str]) -> list[str]:
    files: list[str] = []
    for p in paths:
        if os.path.isdir(p):
            for root, dirs, names in os.walk(p):
                dirs.sort()
                for nm in sorted(names):
                    if nm.endswith(".php"):
                        files.append(os.path.join(root, nm))
        elif p.endswith(".php"):
            files.append(p)
    return files


def main(argv: list[str]) -> int:
    targets = argv[1:] or ["app"]
    files = collect_php(targets)
    error_count = 0
    for f in files:
        items = lint_file(f)
        for item in items:
            print(item)
        error_count += len(items)
    status = "OK" if error_count == 0 else "FINDINGS"
    print(f"php_lint_fallback: {len(files)} file(s) checked, "
          f"{error_count} finding(s) — {status}")
    return 0 if error_count == 0 else 1


if __name__ == "__main__":
    sys.exit(main(sys.argv))

