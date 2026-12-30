"""Static guards for the booking form contract (Rev. 52 · B-01 / B-04 / B-05).

B-01: the view posted sitze/modus=kombi while the controller reads
      $_POST['seats'] and compares modus === 'combo' -> every browser booking
      failed, combo snacks were silently dropped.
B-04: the 1062 duplicate-seat handler compared getCode() (SQLSTATE '23000')
      instead of errorInfo[1] -> dead race handler -> HTTP 500.
B-05: the seat loops reused "$b", overwriting the logged-in user.
"""
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent


def src(rel: str) -> str:
    return (ROOT / rel).read_text(encoding="utf-8")


class BookingContractTest(unittest.TestCase):
    def test_seat_form_fields_match_controller(self) -> None:
        view = src("app/views/seats.php")
        ctrl = src("app/controllers/seats.php")
        self.assertIn('name="seats"', view)
        self.assertNotIn('name="sitze"', view)
        self.assertNotIn('name="auffuehrung"', view)
        self.assertIn('name="screening"', view)
        self.assertIn('name="modus" value="combo"', view)
        self.assertNotIn('value="kombi"', view)
        self.assertIn("$_POST['seats']", ctrl)
        self.assertIn("=== 'combo'", ctrl)

    def test_combo_mode_survives_the_post_action(self) -> None:
        view = src("app/views/seats.php")
        # the form action must carry modus=combo, otherwise the POST loses it
        self.assertIn("$modusKombi ? ['modus' => 'combo'] : []", view)

    def test_duplicate_key_handler_uses_errorinfo(self) -> None:
        for rel in ("app/controllers/seats.php", "dev_and_test/tes_seed/seed_test_data.php"):
            text = src(rel)
            self.assertIn("$e->errorInfo[1]", text, rel)
            self.assertNotIn("$e->getCode() === 1062", text, rel)

    def test_user_variable_is_not_shadowed(self) -> None:
        ctrl = src("app/controllers/seats.php")
        assigns = re.findall(r"^\s*\$b\s*=", ctrl, re.M)
        self.assertEqual(len(assigns), 1, "only $b = benutzer() may assign $b")
        self.assertIn("$b = benutzer();", ctrl)
        self.assertIn("$belegteZeile", ctrl)


if __name__ == "__main__":
    unittest.main()
