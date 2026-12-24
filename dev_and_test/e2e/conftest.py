"""pytest configuration for the CINEHAUS E2E suite.

Captures a structured JSON summary (outcome + duration per test) into
``dev_and_test/e2e/artifacts/pytest_results.json`` so the report can quote real
results / timings.  Playwright failure screenshots are written next to it by
the tests themselves.
"""
from __future__ import annotations

import json
import pathlib
import pytest

ARTIFACT_DIR = pathlib.Path(__file__).resolve().parent / "artifacts"
ARTIFACT_DIR.mkdir(parents=True, exist_ok=True)

_RESULTS: list[dict] = []
_SEEN: dict[str, int] = {}


def _record(rep) -> None:
    nodeid = rep.nodeid
    entry = {
        "nodeid": nodeid,
        "outcome": rep.outcome,
        "duration_s": round(getattr(rep, "duration", 0.0), 3),
    }
    # keep only the most relevant phase per nodeid (call > setup)
    idx = _SEEN.get(nodeid)
    if idx is None:
        _SEEN[nodeid] = len(_RESULTS)
        _RESULTS.append(entry)
    elif rep.when == "call":
        _RESULTS[idx] = entry


@pytest.hookimpl(hookwrapper=True)
def pytest_runtest_makereport(item, call):
    outcome = yield
    rep = outcome.get_result()
    if rep.when == "call" or (rep.when == "setup" and rep.skipped):
        _record(rep)


def pytest_sessionfinish(session, exitstatus):
    payload = {
        "exitstatus": int(exitstatus),
        "total": len(_RESULTS),
        "passed": sum(1 for r in _RESULTS if r["outcome"] == "passed"),
        "failed": sum(1 for r in _RESULTS if r["outcome"] == "failed"),
        "skipped": sum(1 for r in _RESULTS if r["outcome"] == "skipped"),
        "total_duration_s": round(sum(r["duration_s"] for r in _RESULTS), 3),
        "tests": _RESULTS,
    }
    (ARTIFACT_DIR / "pytest_results.json").write_text(
        json.dumps(payload, indent=2), encoding="utf-8"
    )
