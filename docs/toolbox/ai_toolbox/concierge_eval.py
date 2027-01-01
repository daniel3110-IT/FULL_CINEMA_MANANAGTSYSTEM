#!/usr/bin/env python3
"""Concierge golden Q/A eval runner (Rev. 123 — F-197).

Scores concierge answers against concierge_eval_set.json (keyword/topic match
per question) and reports the overall pass rate vs the configured threshold.
Stdlib only; no network calls.

Usage:  python3 concierge_eval.py --answers answers.json   ({"q01": "answer", ...})
"""
from __future__ import annotations

import argparse
import json
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
EVAL_SET = HERE / "concierge_eval_set.json"


def load_eval_set() -> dict:
    try:
        raw = json.loads(EVAL_SET.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return {}
    return raw if isinstance(raw, dict) else {}


def score_question(question: dict, answer: str) -> bool:
    """True when the answer contains at least one expected keyword/topic."""
    haystack = (answer or "").lower()
    needles = [str(v).lower() for v in
               list(question.get("expected_keywords", []))
               + list(question.get("expected_topics", []))]
    return any(needle in haystack for needle in needles if needle)


def evaluate(answers: dict[str, str]) -> dict:
    eval_set = load_eval_set()
    questions = eval_set.get("questions", [])
    threshold = float(eval_set.get("threshold", 0.85))
    rows: list[dict] = []
    passed = 0
    for q in questions:
        qid = str(q.get("id", ""))
        answer = str(answers.get(qid, ""))
        ok = score_question(q, answer)
        passed += 1 if ok else 0
        rows.append({"id": qid, "passed": ok})
    total = len(rows)
    rate = round(passed / total, 3) if total else 0.0
    return {"total": total, "passed": passed, "pass_rate": rate,
            "threshold": threshold, "ok": total > 0 and rate >= threshold,
            "rows": rows}


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="Concierge Q/A eval (F-197)")
    parser.add_argument("--answers", required=True,
                        help="JSON map question id -> answer text")
    parser.add_argument("--json", action="store_true")
    ns = parser.parse_args(argv)
    try:
        answers = json.loads(Path(ns.answers).read_text(encoding="utf-8"))
    except (OSError, ValueError):
        print("answers file missing or invalid")
        return 2
    result = evaluate(answers if isinstance(answers, dict) else {})
    if ns.json:
        print(json.dumps(result, indent=2))
    else:
        print(f"pass rate: {result['pass_rate']:.0%} "
              f"({result['passed']}/{result['total']}) threshold={result['threshold']:.0%}")
        for row in result["rows"]:
            print(f"  {row['id']}: {'PASS' if row['passed'] else 'FAIL'}")
    return 0 if result["ok"] else 1


if __name__ == "__main__":
    sys.exit(main())
