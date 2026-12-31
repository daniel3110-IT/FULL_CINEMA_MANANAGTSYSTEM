#!/usr/bin/env python3
"""
CINEHAUS code audit – static analyzer for the Rev. 32 standardization rules.

Stdlib only. Scans the delivery-critical files and reports:
  PHP    : missing strict_types, tabs, >120-char lines, mysql_* usage,
           eval(), query() with interpolated variables (injection heuristic),
           error suppression, TODO/FIXME markers, hardcoded secret patterns.
  Python : shell=True, eval/exec, >120-char lines, tabs, secret patterns.
  YAML   : tabs, ':latest' image tags.
  Shell  : missing shebang, TODO/FIXME.
  All    : secret-looking assignments (allowlist: placeholders/examples).

Usage:  python3 dev_and_test/tools_dev/code_audit.py [--strict]
        python3 dev_and_test/tools_dev/code_audit.py            # repo-root compat symlink
Exit code: 0 = no findings, 1 = findings (2 = --strict warnings counted).
"""

from __future__ import annotations

import re
import sys
from pathlib import Path

MODULE_DIR = Path(__file__).resolve().parent
REPO = MODULE_DIR.parent
# Rev. 47: Rev. 46 moved the tools from tools/ to dev_and_test/tools_dev/.
# All globs below are repo-root relative (app/…, dev_and_test/…,
# docker-compose.yml), so a module inside dev_and_test/ has to climb one level
# more – otherwise every glob misses and the audit reports a false "clean".
if REPO.name == "dev_and_test":
    REPO = REPO.parent

# Delivery-critical scopes (Rev. 39: new/changed code + all container plumbing).
# Rev. P2 (QE): widened from 19 hand-picked files (4 of them post-MVC page stubs)
# to every active MVC file: controllers, views, api, cli, includes and the
# top-level PHP entry points. `app/pages/*.php` are post-MVC delegator stubs
# (they only require controller + view) and are intentionally NOT scanned.
PHP_GLOBS = [
    "app/*.php",
    "app/includes/*.php",
    "app/controllers/*.php",
    "app/views/*.php",
    "app/api/*.php",
    "dev_and_test/tes_seed/*.php",
]
# Rev. 46: dev/test assets consolidated under dev_and_test/ (compat symlinks at
# the old paths keep `python3 dev_and_test/tools_dev/code_audit.py` working from the repo root).
PY_GLOBS = ["dev_and_test/tools_dev/*.py",
            # Rev. 87: legacy Python GUI + its Python tests removed (Rust GUI: cargo gates)
            "dev_and_test/tests/test_stack_model.py",
            "dev_and_test/tests/test_stack_executor.py"]
YAML_GLOBS = ["dev_and_test/docker_containers/docker-compose.yml", "docker-compose.yml"]
SH_GLOBS = ["dev_and_test/tests/e2e_core_only.sh",
            "dev_and_test/docker_containers/bin/*.sh",
            "dev_and_test/simulations/simctl.sh"]
LDIF_GLOBS = ["dev_and_test/docker_containers/ldap/templates/*.ldif.tpl"]

# Legacy files (pre-Rev. 32 style): only SECURITY rules apply to them,
# style rules (long-line, todo, strict-types) are informational there.
LEGACY_FILES = {"app/index.php", "app/config.php"}

# Rev. 39 (§4.1): the GUI must never gain a Docker SDK / socket / device path.
FORBIDDEN_CODE = [
    (re.compile(r"^\s*(?:import|from)\s+docker\b", re.M), "docker-sdk"),
    (re.compile(r"^\s*import\s+pynvml", re.M), "pynvml"),
    (re.compile(r"/var/run/docker\.sock"), "docker-socket-path"),
    (re.compile(r"^\s*privileged:\s*true", re.M | re.I), "privileged"),
    (re.compile(r"^\s*devices:", re.M), "device-mount"),
]

MAX_LINE = 120
# Phase II S3-006 (F-142): hard 350-line cap for deliverable PHP code files
# (guardrail G4; exemptions: legacy bootstrap files + G3-protected seeders).
MAX_FILE_LINES = 350
LINE_CAP_EXEMPT_PREFIXES = ("dev_and_test/tes_seed/",)
SECRET_ALLOW = re.compile(
    r"(changeme|REPLACE|hierDB|example|dummy|your[-_]|placeholder|dev-api-token"
    r"|dev-webhook-secret|\$\{|\{\{|getenv|process\.env|os\.environ|<[a-z_]+>)",
    re.I,
)
SECRET_RE = re.compile(
    r"(?i)(password|passwd|secret|api[_-]?token|apikey|api_key)\s*[:=]\s*"
    r"[\"']([^\"']{6,})[\"']"
)
TODO_RE = re.compile(r"\b(TODO|FIXME|XXX|HACK)\b")

# Rev. P2 regression rules (PHP 8.5 hygiene / security – must stay at 0 findings).
P2_PATTERNS = [
    (re.compile(r"openssl_encrypt\s*\([^;]*['\"]aes-256-cbc['\"]"),
     "cbc-encrypt", "unauthenticated AES-256-CBC encryption (use AES-256-GCM)"),
    (re.compile(r"\bcurl_close\s*\("),
     "curl-close", "curl_close() is deprecated in PHP 8.5"),
    (re.compile(r"ATTR_EMULATE_PREPARES\s*=>\s*true"),
     "emulate-prepares", "PDO emulated prepares enabled"),
]


class Finding:
    def __init__(self, path: str, line: int, rule: str, detail: str) -> None:
        self.path, self.line, self.rule, self.detail = path, line, rule, detail

    def __str__(self) -> str:
        return f"{self.path}:{self.line} [{self.rule}] {self.detail}"


def check_php(path: Path) -> list[Finding]:
    out: list[Finding] = []
    rel = path.relative_to(REPO).as_posix()
    legacy = rel in LEGACY_FILES
    text = path.read_text(encoding="utf-8", errors="replace")
    lines = text.splitlines()
    if not legacy and "declare(strict_types=1);" not in text:
        out.append(Finding(str(path), 1, "strict-types",
                           "missing declare(strict_types=1);"))
    for i, line in enumerate(lines, 1):
        if "\t" in line:
            out.append(Finding(str(path), i, "tabs", "tab character found"))
        if not legacy and len(line) > MAX_LINE:
            out.append(Finding(str(path), i, "long-line",
                               f"{len(line)} > {MAX_LINE} chars"))
        if re.search(r"\bmysql_query|\bmysql_fetch|\bmysql_connect", line):
            out.append(Finding(str(path), i, "legacy-mysqli",
                               "legacy mysql_* function"))
        if re.search(r"\beval\s*\(", line):
            out.append(Finding(str(path), i, "eval", "eval() usage"))
        if re.search(r"(?:->|\b)query\s*\(\s*['\"].*\$", line) and "prepare" not in line:
            out.append(Finding(str(path), i, "sql-interpolation",
                               "possible variable interpolation inside query()"))
        m = SECRET_RE.search(line)
        if m and not SECRET_ALLOW.search(m.group(2)):
            out.append(Finding(str(path), i, "secret",
                               f"hardcoded secret-like value '{m.group(1)}'"))
        if TODO_RE.search(line):
            out.append(Finding(str(path), i, "todo", "TODO/FIXME marker"))
    # Phase II S3-006 (F-142): 350-line cap for deliverable code files.
    if (
        not legacy
        and len(lines) > MAX_FILE_LINES
        and not rel.startswith(LINE_CAP_EXEMPT_PREFIXES)
    ):
        out.append(Finding(str(path), 1, "max-lines",
                           f"{len(lines)} > {MAX_FILE_LINES} lines"))
    # Rev. P2 regression patterns (must stay at 0).
    for i, line in enumerate(lines, 1):
        stripped = line.lstrip()
        if stripped.startswith(("//", "*", "/*", "#")):
            continue   # comment lines (e.g. "curl_close() entf.")
        for rx, rule, detail in P2_PATTERNS:
            if rx.search(line):
                out.append(Finding(str(path), i, rule, detail))
    if "CURLOPT_TIMEOUT" in text and "CURLOPT_CONNECTTIMEOUT" not in text:
        for i, line in enumerate(lines, 1):
            if "CURLOPT_TIMEOUT" in line:
                out.append(Finding(str(path), i, "curl-timeout",
                                   "CURLOPT_TIMEOUT without CURLOPT_CONNECTTIMEOUT"))
                break
    return out


def check_python(path: Path) -> list[Finding]:
    out: list[Finding] = []
    # The analyzer documents the very patterns it detects ("shell=True",
    # "eval/exec") in its docstring – skip those two rules for itself.
    self_scan = path.name == "code_audit.py"
    text = path.read_text(encoding="utf-8", errors="replace")
    for i, line in enumerate(text.splitlines(), 1):
        if "\t" in line:
            out.append(Finding(str(path), i, "tabs", "tab character found"))
        if len(line) > MAX_LINE:
            out.append(Finding(str(path), i, "long-line",
                               f"{len(line)} > {MAX_LINE} chars"))
        if not self_scan:
            if "shell" + "=True" in line:
                out.append(Finding(str(path), i, "shell-true",
                                   "subprocess with shell=True"))
            if re.search(r"^\s*(eval|exec)\s*\(", line):
                out.append(Finding(str(path), i, "eval-exec", "eval/exec usage"))
        m = SECRET_RE.search(line)
        if m and not SECRET_ALLOW.search(m.group(2)):
            out.append(Finding(str(path), i, "secret",
                               f"hardcoded secret-like value '{m.group(1)}'"))
    return out


def check_yaml(path: Path) -> list[Finding]:
    out: list[Finding] = []
    for i, line in enumerate(path.read_text(encoding="utf-8").splitlines(), 1):
        if "\t" in line:
            out.append(Finding(str(path), i, "tabs", "YAML forbids tabs"))
        if re.search(r"image:\s*\S+:latest\s*$", line):
            out.append(Finding(str(path), i, "latest-tag",
                               "unpinned :latest image tag"))
    return out


def check_shell(path: Path) -> list[Finding]:
    out: list[Finding] = []
    text = path.read_text(encoding="utf-8", errors="replace")
    lines = text.splitlines()
    if lines and not lines[0].startswith("#!"):
        out.append(Finding(str(path), 1, "shebang", "missing shebang"))
    if lines and "set -euo pipefail" not in text and "set -e" not in text:
        out.append(Finding(str(path), 1, "strict-mode",
                           "missing 'set -euo pipefail'"))
    for i, line in enumerate(lines, 1):
        if TODO_RE.search(line):
            out.append(Finding(str(path), i, "todo", "TODO/FIXME marker"))
    return out


def check_forbidden(path: Path, text: str) -> list[Finding]:
    """Rev. 39: Docker SDK / socket / privileged / device-mount guard."""
    out: list[Finding] = []
    for pattern, rule in FORBIDDEN_CODE:
        for match in pattern.finditer(text):
            line = text.count("\n", 0, match.start()) + 1
            out.append(Finding(str(path), line, rule,
                               "forbidden container abstraction"))
    return out


def check_ldif(path: Path) -> list[Finding]:
    """LDIF files must not carry hardcoded passwords (template {{ VAR }} only)."""
    out: list[Finding] = []
    for i, line in enumerate(path.read_text(encoding="utf-8").splitlines(), 1):
        if re.match(r"^\s*userPassword:\s*\{\{", line):
            continue
        if re.match(r"^\s*userPassword:\s*\S{4,}", line):
            out.append(Finding(str(path), i, "ldif-password",
                               "hardcoded userPassword (use {{ ENV_VAR }})"))
    return out


BASELINE_FILE = MODULE_DIR / "code_audit_baseline.txt"


def finding_key(f: Finding) -> str:
    """Stable (path | rule) key relative to the repo root (line numbers drift)."""
    try:
        rel = Path(f.path).resolve().relative_to(REPO).as_posix()
    except ValueError:
        rel = f.path
    return f"{rel} | {f.rule}"


def load_baseline() -> dict[str, int]:
    """Read the baseline file (path | rule | count) into a count map."""
    if not BASELINE_FILE.is_file():
        return {}
    counts: dict[str, int] = {}
    for raw in BASELINE_FILE.read_text(encoding="utf-8").splitlines():
        line = raw.strip()
        if not line or line.startswith("#"):
            continue
        parts = [p.strip() for p in line.split("|")]
        if len(parts) != 3:
            continue
        try:
            counts[f"{parts[0]} | {parts[1]}"] = int(parts[2])
        except ValueError:
            continue
    return counts


def write_baseline(findings: list[Finding]) -> None:
    """Record the current finding counts as the accepted baseline."""
    counts: dict[str, int] = {}
    for f in findings:
        k = finding_key(f)
        counts[k] = counts.get(k, 0) + 1
    lines = [
        "# code_audit baseline – pre-existing findings (path | rule | count).",
        "# Only findings ABOVE these counts fail the gate.",
        "# Regenerate: python3 dev_and_test/tools_dev/code_audit.py --update-baseline",
    ]
    for k in sorted(counts):
        rel, rule = k.split(" | ")
        lines.append(f"{rel} | {rule} | {counts[k]}")
    BASELINE_FILE.write_text("\n".join(lines) + "\n", encoding="utf-8")


def main() -> int:
    findings: list[Finding] = []
    missing: list[str] = []

    def collect(globs: list[str], checker) -> None:
        for pattern in globs:
            matches = sorted(REPO.glob(pattern))
            if not matches:
                # Rev. 47: a pattern that matches nothing used to be ignored, so a
                # wrong REPO root produced a silent "clean" – report it instead.
                missing.append(pattern)
                continue
            for path in matches:
                if path.is_file():
                    findings.extend(checker(path))
                else:
                    missing.append(pattern)

    collect(PHP_GLOBS, check_php)
    collect(PY_GLOBS, check_python)
    collect(YAML_GLOBS, check_yaml)
    collect(SH_GLOBS, check_shell)
    collect(LDIF_GLOBS, check_ldif)

    # Rev. 39: forbidden container abstractions across Python/YAML/Shell.
    for pattern in PY_GLOBS + YAML_GLOBS + SH_GLOBS:
        for path in sorted(REPO.glob(pattern)):
            if path.is_file():
                text = path.read_text(encoding="utf-8", errors="replace")
                findings.extend(check_forbidden(path, text))

    # Rev. P2 (QE): tolerate a recorded baseline of pre-existing findings.
    # Only findings ABOVE the baseline count fail the gate.
    if "--update-baseline" in sys.argv[1:]:
        write_baseline(findings)
        print(f"code_audit: baseline updated ({len(findings)} finding(s) recorded) "
              f"-> {BASELINE_FILE.name}")
        if missing:
            print("WARNING: not found: " + ", ".join(sorted(set(missing))))
        return 0

    baseline = load_baseline()
    if baseline:
        seen: dict[str, int] = {}
        delta: list[Finding] = []
        for f in findings:
            k = finding_key(f)
            seen[k] = seen.get(k, 0) + 1
            if seen[k] > baseline.get(k, 0):
                delta.append(f)
        findings = delta

    if findings:
        by_rule: dict[str, int] = {}
        for f in findings:
            by_rule[f.rule] = by_rule.get(f.rule, 0) + 1
            print(f)
        print(f"\n{len(findings)} finding(s): "
              + ", ".join(f"{k}={v}" for k, v in sorted(by_rule.items())))
    else:
        tail = " – baseline-tolerated." if baseline else "."
        print(f"code_audit: clean{tail}")
    if missing:
        print("WARNING: not found: " + ", ".join(sorted(set(missing))))
    return 1 if findings else 0


if __name__ == "__main__":
    raise SystemExit(main())
