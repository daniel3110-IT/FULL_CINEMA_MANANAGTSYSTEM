"""Management surface smoke (Rev. 123 — F-186)."""
import pytest

from _helpers import fetch


def test_mgmt_root_responds(surfaces):
    status = fetch(surfaces["mgmt"] + "/")
    if status is None:
        pytest.skip("management surface not reachable (stack down)")
    # Login redirects (302) are expected without a session.
    assert status in (200, 301, 302, 401, 403)


def test_mgmt_no_server_error(surfaces):
    status = fetch(surfaces["mgmt"] + "/?seite=management")
    if status is None:
        pytest.skip("management surface not reachable (stack down)")
    assert status < 500
