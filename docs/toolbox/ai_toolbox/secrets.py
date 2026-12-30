"""Zero-exposure API-key handling — OS keyring first, env vars as fallback.

Threat model: no coding agent, file scanner or git commit may read API keys
from project files or config JSONs. Therefore:

* Keys are stored ONLY in the OS native keyring (Python ``keyring`` library,
  service ``full_cinema_ai_toolbox``).
* Fallback is runtime-only environment variables (``<PROVIDER>_API_KEY``) —
  never written to disk inside the repository.
* Nothing in this module ever prints or logs key values or key lengths.
  ``mask_key``/``key_status`` expose only ``configured`` vs ``missing``.
* A legacy plaintext ``.secrets.json`` from older versions can be migrated
  into the keyring and deleted via ``migrate_legacy_secrets()``.
"""

from __future__ import annotations

import json
import os
from pathlib import Path
from typing import Any

SERVICE_NAME = "full_cinema_ai_toolbox"
LEGACY_SECRETS_PATH: Path = Path(__file__).resolve().parent / ".secrets.json"

CONFIGURED_KEYRING = "Configured in Keyring"
CONFIGURED_ENV = "Configured via Environment"
MISSING = "Missing"
NOT_REQUIRED = "Not required"

try:  # keyring is optional at import time (headless/minimal hosts)
    import keyring as _keyring  # type: ignore
    from keyring.errors import KeyringError  # type: ignore
except Exception:  # pragma: no cover - dependency optional
    _keyring = None  # type: ignore

    class KeyringError(Exception):  # type: ignore
        """Fallback error type when the keyring package is unavailable."""


def _account(provider: str) -> str:
    return f"{provider.strip().lower()}_api_key"


def _env_var(provider: str) -> str:
    return provider.strip().upper().replace("-", "_") + "_API_KEY"


def keyring_available() -> bool:
    """True when a working OS keyring backend is importable."""
    if _keyring is None:
        return False
    try:
        backend = _keyring.get_keyring()
        name = type(backend).__name__.lower()
        return "fail" not in name and "null" not in name
    except Exception:
        return False


def keyring_backend_name() -> str:
    """Human-readable keyring backend name (never a secret)."""
    if not keyring_available():
        return "unavailable"
    try:
        return str(_keyring.get_keyring().name)
    except Exception:
        return "unavailable"


def env_key_configured(provider: str) -> bool:
    """True when a runtime env variable supplies the key (value unseen)."""
    return bool(os.environ.get(_env_var(provider), "").strip())


def keyring_key_configured(provider: str) -> bool:
    """True when the OS keyring holds a key for ``provider``."""
    if not keyring_available():
        return False
    try:
        return bool(_keyring.get_password(SERVICE_NAME, _account(provider)))
    except KeyringError:
        return False
    except Exception:
        return False


def get_api_key(provider: str) -> str | None:
    """Return the raw key: keyring first, runtime env var fallback, else None."""
    if keyring_available():
        try:
            stored = _keyring.get_password(SERVICE_NAME, _account(provider))
            if stored:
                return str(stored)
        except KeyringError:
            pass
        except Exception:
            pass
    env_value = os.environ.get(_env_var(provider), "").strip()
    return env_value or None


def set_api_key(provider: str, key: str) -> None:
    """Store/overwrite the key in the OS keyring (never on disk in the repo)."""
    if not keyring_available():
        raise RuntimeError(
            "OS keyring is not available. Install the 'keyring' package and a "
            "SecretService backend, or provide keys via runtime environment "
            f"variables ({_env_var(provider)})."
        )
    if not key.strip():
        raise ValueError("API key must not be empty")
    _keyring.set_password(SERVICE_NAME, _account(provider), key)


def remove_api_key(provider: str) -> None:
    """Delete the key for ``provider`` from the OS keyring if present."""
    if not keyring_available():
        return
    try:
        _keyring.delete_password(SERVICE_NAME, _account(provider))
    except KeyringError:
        pass
    except Exception:
        pass


def is_configured(provider: str) -> bool:
    """True when a key exists in the keyring or runtime env (never revealed)."""
    return keyring_key_configured(provider) or env_key_configured(provider)


def key_status(provider: str, *, requires_key: bool = True) -> str:
    """Status label for UI display — never reveals key content or length."""
    if keyring_key_configured(provider):
        return CONFIGURED_KEYRING
    if env_key_configured(provider):
        return CONFIGURED_ENV
    if not requires_key:
        return NOT_REQUIRED
    return MISSING


def list_provider_status(providers: list[str] | None = None) -> dict[str, str]:
    """Map provider id → status label (no secret material)."""
    if providers is None:
        from .providers import list_available_providers

        providers = list_available_providers()
    return {p: key_status(p) for p in providers}


def mask_key(key: str | None) -> str:
    """Backward-compatible display helper — shows only configured/missing."""
    return "(configured)" if key else "(missing)"


class SecretVault:
    """Secure gateway capsule for API keys (agent-proof by design).

    No AI agent, log line, config dict or ``repr()`` can read a key from this
    object. Callers hand in a short-lived ``request_callback(key)``; the raw key
    exists only for the duration of that call and only the *result* is returned.
    """

    def __init__(self, service: str = SERVICE_NAME) -> None:
        self._service = service

    def has_key(self, provider: str) -> bool:
        """True when a key exists (keyring or runtime env) — never reveals it."""
        return is_configured(provider)

    def set_key(self, provider: str, api_key: str) -> None:
        """Store a key in the OS keyring (never on disk inside the repo)."""
        set_api_key(provider, api_key)

    def remove_key(self, provider: str) -> None:
        """Delete the provider key from the OS keyring."""
        remove_api_key(provider)

    def _internal_key(self, provider: str) -> str | None:
        return get_api_key(provider)

    def execute_authorized_request(self, provider: str,
                                   request_callback: Any, *,
                                   requires_key: bool = True) -> Any:
        """Run ``request_callback(key)`` without returning the key to the caller.

        Raises ``PermissionError`` when a key is required but missing.
        """
        key = self._internal_key(provider)
        if requires_key and not key:
            raise PermissionError(
                f"Kein API-Key für Provider '{provider}' konfiguriert.")
        return request_callback(key or "")

    def __repr__(self) -> str:
        return "<SecretVault: PROTECTED>"

    def __str__(self) -> str:
        return "<SecretVault: PROTECTED>"


VAULT = SecretVault()


def migrate_legacy_secrets() -> dict[str, Any]:
    """Move a legacy plaintext ``.secrets.json`` into keyring + config store.

    Returns a summary dict: ``{"migrated_keys": int, "removed_file": bool}``.
    Only non-secret values (custom providers, budget caps) go to config_store.
    """
    summary: dict[str, Any] = {"migrated_keys": 0, "removed_file": False}
    if not LEGACY_SECRETS_PATH.is_file():
        return summary
    try:
        data = json.loads(LEGACY_SECRETS_PATH.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return summary
    if not isinstance(data, dict):
        return summary

    from . import config_store

    for provider, key in (data.get("api_keys") or {}).items():
        if provider and isinstance(key, str) and key and keyring_available():
            try:
                set_api_key(provider, key)
                summary["migrated_keys"] += 1
            except Exception:
                continue

    store = config_store.load_config()
    if data.get("custom_providers"):
        store.setdefault("custom_providers", {}).update(data["custom_providers"])
    if data.get("budget"):
        store["budget"] = data["budget"]
    config_store.save_config(store)

    try:
        LEGACY_SECRETS_PATH.unlink()
        summary["removed_file"] = True
    except OSError:
        pass
    return summary
