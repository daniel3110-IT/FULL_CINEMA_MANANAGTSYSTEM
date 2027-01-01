"""CinemaControl web shell surface smoke (Rev. 123 — F-186)."""
import pytest

from _helpers import fetch


def test_control_root_responds(surfaces):
    status = fetch(surfaces["control"] + "/")
    if status is None:
        pytest.skip("control surface not reachable (stack down)")
    assert status in (200, 301, 302, 401, 403)


def test_control_no_server_error(surfaces):
    status = fetch(surfaces["control"] + "/?seite=admin_containers")
    if status is None:
        pytest.skip("control surface not reachable (stack down)")
    assert status < 500
