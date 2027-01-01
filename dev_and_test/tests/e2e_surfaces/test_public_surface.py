"""Public website surface smoke (Rev. 123 — F-186)."""
import pytest

from _helpers import fetch


def test_public_home(surfaces):
    status = fetch(surfaces["public"] + "/")
    if status is None:
        pytest.skip("public surface not reachable (stack down)")
    assert status in (200, 301, 302)


def test_public_robots_or_404_not_500(surfaces):
    status = fetch(surfaces["public"] + "/robots.txt")
    if status is None:
        pytest.skip("public surface not reachable (stack down)")
    assert status < 500
