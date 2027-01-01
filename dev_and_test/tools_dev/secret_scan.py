#!/usr/bin/env python3
"""
CINEHAUS secret scan gate (Phase II, F-153).

Scans repository content for real-credential patterns and verifies the
.env guard. Placeholder values, environment lookups and the fictional
test credential sheet are allowlisted.

Usage:  python3 dev_and_test/tools_dev/secret_scan.py
Exit:   0 = clean, 1 = findings.
"""

from __future__ import annotations

import re
import sys
from pathlib import Path

MODULE_DIR = Path(__file__).resolve().parent
REPO = MODULE_DIR.parent
if REPO.name == "dev_and_test":
    REPO = REPO.parent

SCAN_GLOBS = [
    "app/**/*.php",
    "app/**/*.js",
    "app/sql/*.sql",
    "app/api/*.yaml",
    "dev_and_test/**/*.php",
    "dev_and_test/**/*.py",
    "dev_and_test/**/*.sh",
    "dev_and_test/**/*.yml",
    "scripts/*.sh",
    "docs/**/*.md",
    "*.md",
    "*.yml",
    "*.yaml",
]

# Scanner sources themselves + the fictional credential sheet are exempt.
SKIP_FILES = {
    "dev_and_test/tools_dev/secret_scan.py",
    "dev_and_test/tools_dev/guard_single_tenant.py",
    "test_credentials.md",
}

TOKEN_PATTERNS = [
    (re.compile(r"AKIA[0-9A-Z]{16}"), "aws-access-key"),
    (re.compile(r"ghp_[A-Za-z0-9]{36}"), "github-token"),
    (re.compile(r"xox[baprs]-[A-Za-z0-9-]{10,}"), "slack-token"),
    (re.compile(r"sk-[A-Za-z0-9]{20,}"), "openai-key"),
    (re.compile(r"-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----"),
     "private-key-block"),
]

# Placeholder / environment lookup allowlist for the generic assignment rule.
ALLOW_RE = re.compile(
    r"(changeme|REPLACE|example|dummy|test|fake|fictional|placeholder|"
    r"your[-_]|dev-|getenv|process\.env|os\.environ|\$\{|\{\{|<[a-z_]+>|"
    r"\$[A-Za-z_][A-Za-z0-9_]*|<[^>]*>|«[^»]*»|"
    r"^\s*$)",
    re.I,
)

GEN_RE = re.compile(
    r"(?i)(password|passwd|api[_-]?key|api[_-]?token|client[_-]?secret|"
    r"webhook[_-]?secret)\s*[:=]\s*[\"']([^\"']{8,})[\"']"
)


def scan_file(path: Path) -> list[str]:
    out: list[str] = []
    rel = path.relative_to(REPO).as_posix()
    if rel in SKIP_FILES:
        return out
    try:
        text = path.read_text(encoding="utf-8", errors="replace")
    except OSError:
        return out
    for i, line in enumerate(text.splitlines(), 1):
        for rx, rule in TOKEN_PATTERNS:
            if rx.search(line):
                out.append(f"{path}:{i} [{rule}]")
        match = GEN_RE.search(line)
        if match and not ALLOW_RE.search(match.group(2)):
            out.append(
                f"{path}:{i} [hardcoded-secret] keyword '{match.group(1)}'"
            )
    return out


def check_env_guard() -> list[str]:
    """The .env file must stay untracked: .gitignore carries the guard entry."""
    out: list[str] = []
    gitignore = REPO / ".gitignore"
    if not gitignore.is_file():
        return [".gitignore: missing (cannot verify the .env guard)"]
    entries = {
        line.strip()
        for line in gitignore.read_text(encoding="utf-8", errors="replace").splitlines()
    }
    if not entries.intersection({".env", "/.env", ".env*", "*.env"}):
        out.append(".gitignore: missing .env guard entry")
    return out


def main() -> int:
    findings: list[str] = []
    for pattern in SCAN_GLOBS:
        for path in sorted(REPO.glob(pattern)):
            if path.is_file():
                findings.extend(scan_file(path))
    findings.extend(check_env_guard())
    if findings:
        for item in findings:
            print(item)
        print(f"secret_scan: {len(findings)} finding(s).")
        return 1
    print("secret_scan: clean (no credential patterns, .env guard present).")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
