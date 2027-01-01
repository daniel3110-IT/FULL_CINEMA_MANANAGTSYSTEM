"""Per-surface E2E smoke fixtures (Rev. 123 — F-186).

Base URLs default to the loopback Dev/Test ports and can be overridden via
environment variables. Tests skip (not fail) when the surface is down.
"""
import os

import pytest


def _base(env: str, default: str) -> str:
    return os.environ.get(env, default).rstrip("/")


@pytest.fixture(scope="session")
def surfaces() -> dict:
    return {
        "public": _base("CINEHAUS_URL_PUBLIC", "http://127.0.0.1:8081"),
        "mgmt": _base("CINEHAUS_URL_MGMT", "http://127.0.0.1:8098"),
        "pos": _base("CINEHAUS_URL_POS", "http://127.0.0.1:8099"),
        "control": _base("CINEHAUS_URL_CONTROL", "http://127.0.0.1:8100"),
        "display": _base("CINEHAUS_URL_DISPLAY", "http://127.0.0.1:8101"),
    }
