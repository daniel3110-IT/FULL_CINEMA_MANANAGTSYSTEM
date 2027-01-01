"""POS kiosk surface smoke (Rev. 123 — F-186)."""
import pytest

from _helpers import fetch


def test_pos_root_responds(surfaces):
    status = fetch(surfaces["pos"] + "/")
    if status is None:
        pytest.skip("POS surface not reachable (stack down)")
    assert status in (200, 301, 302, 401, 403)


def test_pos_no_server_error(surfaces):
    status = fetch(surfaces["pos"] + "/?seite=pos")
    if status is None:
        pytest.skip("POS surface not reachable (stack down)")
    assert status < 500
