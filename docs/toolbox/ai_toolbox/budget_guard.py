"""Studio budget guard: cost estimation, cap gate and job history.

Wraps the existing ``budget.BudgetTracker`` (daily/monthly/total caps) and adds
a simple JSON job history under ``output/jobs_history.json``.
"""

from __future__ import annotations

import json
import time
from pathlib import Path
from typing import Any

from .budget import BudgetTracker

OUTPUT_DIR = Path(__file__).resolve().parent / "output"
HISTORY_PATH = OUTPUT_DIR / "jobs_history.json"
MAX_HISTORY = 500

# Rough per-asset USD estimates (informational, dated 2026-12).
BASE_PRICES: dict[str, float] = {
    "image": 0.04,
    "image-edit": 0.04,
    "video": 0.35,
    "video-edit": 0.35,
    "audio": 0.01,
    "sound": 0.01,
    "music": 0.02,
}
VIDEO_RESOLUTION_FACTOR = {"480p": 0.6, "720p": 1.0, "1080p": 1.6}
VIDEO_DURATION_REF_SECONDS = 8.0


def estimate_request_cost(media_type: str, *, resolution: str | None = None,
                          variants: int = 1, duration: int | None = None) -> float:
    """Estimated USD cost for one studio request (variants/video factors applied)."""
    key = (media_type or "image").lower()
    base = BASE_PRICES.get(key, BASE_PRICES["image"])
    count = max(1, int(variants or 1))
    if key in ("video", "video-edit"):
        factor = VIDEO_RESOLUTION_FACTOR.get(str(resolution or "").lower(), 1.0)
        if duration is not None and int(duration) > 0:
            off = max(0.25, int(duration) / VIDEO_DURATION_REF_SECONDS)
        else:
            off = 1.0
        return round(base * factor * off, 4)
    return round(base * count, 4)


class BudgetGuard:
    """Single gate every paid studio request must pass before the network call."""

    provider = "openrouter"

    def estimate(self, media_type: str, *, resolution: str | None = None,
                 variants: int = 1, duration: int | None = None) -> float:
        return estimate_request_cost(media_type, resolution=resolution,
                                     variants=variants, duration=duration)

    def allow(self, estimated_cost: float) -> tuple[bool, str]:
        """Check and record the estimate against the configured caps."""
        return BudgetTracker().check_and_record(self.provider, max(0.0, estimated_cost))

    def record_job(self, job: dict[str, Any]) -> None:
        """Append a finished job to the JSON job history (best effort)."""
        try:
            OUTPUT_DIR.mkdir(parents=True, exist_ok=True)
            items: list[Any] = []
            if HISTORY_PATH.is_file():
                try:
                    loaded = json.loads(HISTORY_PATH.read_text(encoding="utf-8"))
                    if isinstance(loaded, list):
                        items = loaded
                except (OSError, ValueError):
                    items = []
            entry = {"ts": time.strftime("%Y-%m-%dT%H:%M:%S")}
            entry.update(job)
            items.append(entry)
            HISTORY_PATH.write_text(
                json.dumps(items[-MAX_HISTORY:], ensure_ascii=False, indent=2),
                encoding="utf-8")
        except OSError:
            pass

    def history(self) -> list[dict[str, Any]]:
        try:
            data = json.loads(HISTORY_PATH.read_text(encoding="utf-8"))
            return data if isinstance(data, list) else []
        except (OSError, ValueError):
            return []
