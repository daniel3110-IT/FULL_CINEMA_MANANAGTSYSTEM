#!/usr/bin/env python3
"""
Unit tests for services/pos_payment_simulator/server.py (Rev. 61).

Pure-logic tests against the simulator module — no Docker, no network.
Run:  python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py' -v
"""

from __future__ import annotations

import importlib.util
import os
import unittest
from pathlib import Path

# Zero simulated latency before the module reads its env (module-level config).
os.environ["SIM_DELAY_MIN_MS"] = "0"
os.environ["SIM_DELAY_MAX_MS"] = "0"

_REPO = Path(__file__).resolve().parents[2]
# Rev. 84 (fixture sync): Rev. 46 centralized the simulators under
# dev_and_test/simulations/ — the old path was stale.
_SIM_PATH = (
    _REPO / "dev_and_test" / "simulations" / "services" / "pos_payment_simulator" / "server.py"
)


def _load_sim():
    """Load the simulator module under a unique name (avoids `server` clashes)."""
    spec = importlib.util.spec_from_file_location("pos_payment_simulator_server", _SIM_PATH)
    if spec is None or spec.loader is None:
        raise unittest.SkipTest(f"simulator module not found: {_SIM_PATH}")
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


class PosSimulatorTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.sim = _load_sim()

    def setUp(self) -> None:
        self.sim._config["preset"] = "auto"

    # -- change breakdown -------------------------------------------------
    def test_change_breakdown_701_cents(self) -> None:
        breakdown = self.sim._change_breakdown(701)
        self.assertEqual(
            breakdown,
            [
                {"denomination": "5 EUR", "count": 1},
                {"denomination": "2 EUR", "count": 1},
                {"denomination": "1 ct", "count": 1},
            ],
        )

    def test_change_breakdown_zero(self) -> None:
        self.assertEqual(self.sim._change_breakdown(0), [])

    # -- Bar / cash settle ------------------------------------------------
    def test_cash_settle_success(self) -> None:
        antwort = self.sim._handle_cash({
            "transaction_id": "T-001",
            "amount_due_cents": 1299,
            "amount_tendered_cents": 2000,
            "register_id": "KASSE-01",
        })
        self.assertEqual(antwort["status"], "settled")
        self.assertEqual(antwort["change_cents"], 701)
        self.assertTrue(antwort["drawer_opened"])
        self.assertIn("receipt_text", antwort)
        total = sum(
            int(eintrag["count"]) * self.sim.DENOMINATIONS[self.sim.DENOM_LABELS.index(eintrag["denomination"])]
            for eintrag in antwort["change_breakdown"]
        )
        self.assertEqual(total, 701)

    def test_cash_insufficient_tender(self) -> None:
        antwort = self.sim._handle_cash({
            "amount_due_cents": 1299,
            "amount_tendered_cents": 1000,
        })
        self.assertEqual(antwort["status"], "rejected")
        self.assertEqual(antwort["error_code"], "INSUFFICIENT_TENDER")

    def test_cash_drawer_malfunction_preset(self) -> None:
        self.sim._config["preset"] = "declined"
        antwort = self.sim._handle_cash({
            "amount_due_cents": 500,
            "amount_tendered_cents": 500,
        })
        self.assertEqual(antwort["status"], "rejected")
        self.assertEqual(antwort["error_code"], "DRAWER_ERROR")

    # -- Karte / card authorize --------------------------------------------
    def test_card_approved(self) -> None:
        antwort = self.sim._handle_card({
            "transaction_id": "T-002",
            "simulated_outcome": "approved",
            "terminal_id": "TERM-01",
            "amount_cents": 1299,
        })
        self.assertEqual(antwort["status"], "approved")
        self.assertTrue(antwort["auth_code"].startswith("AUTH-"))
        self.assertTrue(antwort["masked_pan"].startswith("****"))
        self.assertIn(antwort["scheme"], self.sim.SCHEMES)

    def test_card_declined_preset(self) -> None:
        self.sim._config["preset"] = "declined"
        antwort = self.sim._handle_card({"simulated_outcome": "approved"})
        self.assertEqual(antwort["status"], "declined")
        self.assertEqual(antwort["auth_code"], "")

    def test_card_timeout_preset(self) -> None:
        self.sim._config["preset"] = "timeout"
        antwort = self.sim._handle_card({"simulated_outcome": "approved"})
        self.assertEqual(antwort["status"], "timeout")

    def test_card_auto_uses_requested_outcome(self) -> None:
        antwort = self.sim._handle_card({"simulated_outcome": "insufficient_funds"})
        self.assertEqual(antwort["status"], "declined")
        self.assertEqual(antwort["error_code"], "INSUFFICIENT_FUNDS")


if __name__ == "__main__":
    unittest.main()
