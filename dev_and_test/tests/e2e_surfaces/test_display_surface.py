"""Kiosk display / foyer signage surface smoke (Rev. 123 — F-186)."""
import pytest

from _helpers import fetch


def test_display_route_responds(surfaces):
    status = fetch(surfaces["display"] + "/display")
    if status is None:
        pytest.skip("display surface not reachable (stack down)")
    assert status in (200, 301, 302)


def test_display_public_api_no_server_error(surfaces):
    status = fetch(surfaces["display"] + "/api/public/display")
    if status is None:
        pytest.skip("display surface not reachable (stack down)")
    assert status < 500
