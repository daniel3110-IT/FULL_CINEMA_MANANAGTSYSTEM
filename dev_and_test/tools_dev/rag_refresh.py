#!/usr/bin/env python3
"""Scheduled RAG ai_chunks refresh + quality report (Rev. 123 — F-196).

Refresh step: runs the configured refresh command (env CINEHAUS_RAG_REFRESH_CMD)
or the default knowledge importer inside the admin-suite container.
Quality report: aggregates a chunks snapshot JSON (wiki_id, sequence, text,
model) into coverage metrics and writes dev_and_test/logs/rag_chunks_quality_report.json.

Usage:  python3 rag_refresh.py [--refresh] [--snapshot FILE] [--json]
Cron:   0 3 * * * python3 dev_and_test/tools_dev/rag_refresh.py --refresh
"""
from __future__ import annotations

import argparse
import json
import os
import shlex
import subprocess
import sys
import time
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent.parent
REPORT = ROOT / "dev_and_test" / "logs" / "rag_chunks_quality_report.json"
DEFAULT_CMD = ["docker", "exec", "cinemagsys-admin-suite", "php", "cli/import_knowledge.php"]


def refresh() -> dict:
    """Run the knowledge importer (refresh ai_chunks). Never raises."""
    cmd_env = os.environ.get("CINEHAUS_RAG_REFRESH_CMD", "").strip()
    cmd = shlex.split(cmd_env) if cmd_env else list(DEFAULT_CMD)
    try:
        res = subprocess.run(cmd, capture_output=True, text=True, timeout=300)
        return {"ok": res.returncode == 0, "rc": res.returncode,
                "out": (res.stdout or res.stderr or "").strip()[:400]}
    except (OSError, subprocess.SubprocessError) as exc:
        return {"ok": False, "rc": -1, "out": str(exc)[:200]}


def quality_report(chunks: list) -> dict:
    """Build coverage/quality metrics from an ai_chunks snapshot."""
    texts: list[str] = []
    wikis: set = set()
    models: dict[str, int] = {}
    empty = 0
    for chunk in chunks:
        if not isinstance(chunk, dict):
            continue
        text = str(chunk.get("text", "") or "")
        if not text.strip():
            empty += 1
        texts.append(text)
        if chunk.get("wiki_id") is not None:
            wikis.add(chunk.get("wiki_id"))
        model = str(chunk.get("model", "") or "unknown")
        models[model] = models.get(model, 0) + 1
    duplicates = len(texts) - len(set(texts))
    avg_chars = round(sum(len(t) for t in texts) / len(texts), 1) if texts else 0.0
    return {
        "generated_at": time.strftime("%Y-%m-%dT%H:%M:%S"),
        "chunk_count": len(texts),
        "wiki_count": len(wikis),
        "empty_chunks": empty,
        "duplicate_texts": duplicates,
        "avg_chunk_chars": avg_chars,
        "model_distribution": models,
        "ok": empty == 0 and len(texts) > 0,
    }


def load_snapshot(path: str) -> list:
    if not path:
        return []
    try:
        raw = json.loads(Path(path).read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return []
    if isinstance(raw, dict):
        raw = raw.get("chunks", [])
    return raw if isinstance(raw, list) else []


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="RAG ai_chunks refresh + quality report (F-196)")
    parser.add_argument("--refresh", action="store_true", help="run the importer first")
    parser.add_argument("--snapshot", default="", help="ai_chunks snapshot JSON for the report")
    parser.add_argument("--json", action="store_true")
    ns = parser.parse_args(argv)
    result: dict = {}
    if ns.refresh:
        result["refresh"] = refresh()
    report = quality_report(load_snapshot(ns.snapshot))
    result["quality"] = report
    REPORT.parent.mkdir(parents=True, exist_ok=True)
    REPORT.write_text(json.dumps(result, indent=2) + "\n", encoding="utf-8")
    if ns.json:
        print(json.dumps(result, indent=2))
    else:
        if "refresh" in result:
            print(f"refresh: {'ok' if result['refresh']['ok'] else 'FAILED'}"
                  f" (rc={result['refresh']['rc']})")
        q = report
        print(f"chunks: {q['chunk_count']} · wikis: {q['wiki_count']} · "
              f"empty: {q['empty_chunks']} · duplicates: {q['duplicate_texts']} · "
              f"avg chars: {q['avg_chunk_chars']}")
        print(f"quality report -> {REPORT}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
