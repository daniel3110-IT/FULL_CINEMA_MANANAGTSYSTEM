"""Cost estimation and daily/monthly budget guardrails.

Thread-safe, in-memory counters with a persisted ledger inside the
non-secret config store (``config_store.py`` — never stores raw secrets).
``check_and_record`` is the single gate every paid generation must pass
before a network call.
"""

from __future__ import annotations

import threading
import time
from typing import Any

from .config_store import get_budget_caps, get_budget_total, load_config, save_config

# Rough per-unit price estimates (USD) — dated 2026-12, informational only.
ESTIMATES: dict[str, dict[str, float]] = {
    "openrouter": {"image": 0.004, "video": 0.08, "audio": 0.002},
    "fal_ai": {"image": 0.003, "video": 0.05, "audio": 0.002},
    "replicate": {"image": 0.005, "video": 0.09, "audio": 0.003},
    "openai": {"image": 0.040, "video": 0.10, "audio": 0.006},
    "stability": {"image": 0.065, "video": 0.12, "audio": 0.004},
    "default": {"image": 0.010, "video": 0.10, "audio": 0.004},
}


class BudgetTracker:
    """Singleton counter tracking daily/monthly spend per provider."""

    _instance: "BudgetTracker | None" = None
    _lock = threading.Lock()

    def __new__(cls) -> "BudgetTracker":
        if cls._instance is None:
            cls._instance = super().__new__(cls)
            cls._instance._daily: dict[str, float] = {}
            cls._instance._monthly: dict[str, float] = {}
            cls._instance._total = 0.0
            cls._instance._day_key = time.strftime("%Y-%m-%d")
            cls._instance._month_key = time.strftime("%Y-%m")
        return cls._instance

    def _roll_over(self) -> None:
        today = time.strftime("%Y-%m-%d")
        month = time.strftime("%Y-%m")
        if today != self._day_key:
            self._daily.clear()
            self._day_key = today
        if month != self._month_key:
            self._monthly.clear()
            self._month_key = month

    def spent(self, provider: str) -> dict[str, float]:
        with self._lock:
            self._roll_over()
            return {"daily": self._daily.get(provider, 0.0),
                    "monthly": self._monthly.get(provider, 0.0),
                    "total": self._total}

    def check_and_record(self, provider: str, estimated_cost: float) -> tuple[bool, str]:
        """Gate a paid call. Returns ``(allowed, reason)``."""
        caps = get_budget_caps()
        total_cap = get_budget_total()
        with self._lock:
            self._roll_over()
            daily_cap = caps["daily"].get(provider)
            monthly_cap = caps["monthly"].get(provider)
            cur_d = self._daily.get(provider, 0.0)
            cur_m = self._monthly.get(provider, 0.0)
            if daily_cap and cur_d + estimated_cost > daily_cap:
                return False, f"Daily budget cap exceeded for {provider} ({daily_cap:.2f})"
            if monthly_cap and cur_m + estimated_cost > monthly_cap:
                return False, f"Monthly budget cap exceeded for {provider} ({monthly_cap:.2f})"
            if total_cap and self._total + estimated_cost > total_cap:
                return False, f"Total budget cap exceeded ({total_cap:.2f})"
            self._daily[provider] = cur_d + estimated_cost
            self._monthly[provider] = cur_m + estimated_cost
            self._total += estimated_cost
        return True, ""

    def reset(self) -> None:
        """Reset in-memory counters (used in tests)."""
        with self._lock:
            self._daily.clear()
            self._monthly.clear()
            self._total = 0.0


def estimate_cost(provider: str, media_type: str, units: int = 1) -> float:
    """Return an estimated USD cost for a generation job."""
    table = ESTIMATES.get((provider or "").lower(), ESTIMATES["default"])
    per_unit = table.get(media_type, table["image"])
    return round(per_unit * max(1, int(units)), 4)


def budget_report() -> dict[str, Any]:
    """Non-secret budget overview for the status dashboard."""
    tracker = BudgetTracker()
    caps = get_budget_caps()
    providers = set(list(caps["daily"].keys()) + list(caps["monthly"].keys()))
    report: dict[str, Any] = {}
    for prov in sorted(providers):
        s = tracker.spent(prov)
        report[prov] = {
            "daily_spent": s["daily"],
            "daily_cap": caps["daily"].get(prov, 0.0),
            "monthly_spent": s["monthly"],
            "monthly_cap": caps["monthly"].get(prov, 0.0),
        }
    return report


def persist_ledger(ledger: dict[str, Any]) -> None:
    """Persist a cost ledger snapshot into the non-secret config store."""
    store = load_config()
    store["cost_ledger"] = ledger
    save_config(store)
