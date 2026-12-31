"""Zero-exposure API-key handling — OS keyring first, graceful fallbacks.

* OS keyring (``keyring``, service ``full_cinema_ai_toolbox``) when available;
  runtime env vars (``<PROVIDER>_API_KEY``) override; no keyring → per-user
  key file from ``key_fallback_store.py`` (0600, outside the repo).
* Never prints or logs key values/lengths; ``key_status`` shows only
  configured vs. missing. Legacy ``.secrets.json`` → ``migrate_legacy_secrets()``.
"""

from __future__ import annotations

import json
import os
import sys
from pathlib import Path
from typing import Any

from .key_fallback_store import (  # noqa: F401 — re-exported
    CONFIGURED_FILE, FALLBACK_KEYS_FILENAME, _read_fallback,
    _write_fallback, fallback_key_configured, fallback_path,
)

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


def _backend_usable(backend: Any) -> bool:
    """True when ``backend`` is a real secret store (not keyring's fail/null)."""
    blob = " ".join((
        type(backend).__module__,
        type(backend).__name__,
        str(getattr(backend, "name", "")),
    )).lower()
    return not any(bad in blob for bad in ("fail", "null"))


def _usable_backend() -> Any | None:
    """Return the active keyring backend, or None when no key can be stored.

    ``keyring.get_keyring()`` falls back to ``keyring.backends.fail.Keyring``
    (class name ``Keyring``, module ``keyring.backends.fail``) when no secret
    service is reachable — checking the class name alone would wrongly report
    "available", therefore module + ``name`` are inspected as well.
    """
    if _keyring is None:
        return None
    try:
        backend = _keyring.get_keyring()
    except Exception:
        return None
    if type(backend).__name__ == "ChainerBackend":
        for inner in list(getattr(backend, "backends", []) or []):
            if type(inner).__name__ != "ChainerBackend" and _backend_usable(inner):
                return inner
        return None
    return backend if _backend_usable(backend) else None


def keyring_available() -> bool:
    """True when a working OS keyring backend is importable."""
    return _usable_backend() is not None


def keyring_backend_name() -> str:
    """Human-readable keyring backend name (never a secret)."""
    backend = _usable_backend()
    if backend is None:
        return "unavailable"
    try:
        return str(backend.name)
    except Exception:
        return "unavailable"


def env_var_name(provider: str) -> str:
    """Name of the runtime environment variable that may hold ``provider``'s key."""
    return _env_var(provider)


def keyring_diagnosis() -> str:
    """Why the OS keyring is unusable ('' when it works) — never a secret."""
    if keyring_available():
        return ""
    if _keyring is None:
        return ("the Python 'keyring' package is not installed for "
                f"{sys.executable or 'this interpreter'}")
    try:
        reported = str(getattr(_keyring.get_keyring(), "name", "") or "no backend")
    except Exception:
        reported = "no backend"
    return ("the 'keyring' package found no usable OS secret service "
            f"(reported backend: {reported})")


def _pip_managed_interpreter() -> bool:
    """True when PEP 668 marks this interpreter as externally managed."""
    try:
        import sysconfig  # stdlib, imported lazily (only used for the hint)
        stdlib = sysconfig.get_path("stdlib")
    except Exception:
        return False
    return bool(stdlib) and (Path(stdlib) / "EXTERNALLY-MANAGED").is_file()


def keyring_install_hint() -> str:
    """Copy-pasteable fix for the interpreter that is running right now."""
    py = sys.executable or "python3"
    if sys.platform == "win32":
        return f'"{py}" -m pip install --user keyring'
    pip_cmd = f"{py} -m pip install --user keyring secretstorage"
    if _pip_managed_interpreter():
        # PEP 668: pip refuses --user installs without this flag (Ubuntu/Debian)
        pip_cmd = (f"{py} -m pip install --user --break-system-packages "
                   "keyring secretstorage")
    if sys.platform.startswith("linux"):
        return (f"{pip_cmd}   (Ubuntu/Debian alternative: "
                "sudo apt install python3-keyring gnome-keyring)")
    return pip_cmd


def keyring_unavailable_message(provider: str = "") -> str:
    """Actionable message for UI/CLI when no key can be written to the keyring."""
    env_var = _env_var(provider) if provider else "<PROVIDER>_API_KEY"
    return (
        f"OS keyring is not available — {keyring_diagnosis()}. "
        f"Fix: {keyring_install_hint()} — then restart the toolbox. "
        f"Alternative: provide the key at runtime via the {env_var} "
        "environment variable (never written to disk)."
    )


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
    if env_value:
        return env_value
    return _read_fallback().get(provider.strip().lower()) or None


def set_api_key(provider: str, key: str) -> None:
    """Store/overwrite the key: OS keyring first, per-user fallback file
    (0600, outside the repo) when no OS keyring is available."""
    if not key.strip():
        raise ValueError("API key must not be empty")
    if keyring_available():
        try:
            _keyring.set_password(SERVICE_NAME, _account(provider), key)
        except Exception as exc:  # locked collection, D-Bus error, … (no key)
            raise RuntimeError(
                f"Could not write to the OS keyring ({keyring_backend_name()}): "
                f"{type(exc).__name__} — unlock the keyring and retry, or use "
                f"the {_env_var(provider)} environment variable."
            ) from None
        return
    data = _read_fallback()
    data[provider.strip().lower()] = key
    _write_fallback(data)


def remove_api_key(provider: str) -> None:
    """Delete the key for ``provider`` from keyring and fallback file."""
    if keyring_available():
        try:
            _keyring.delete_password(SERVICE_NAME, _account(provider))
        except KeyringError:
            pass
        except Exception:
            pass
    data = _read_fallback()
    if data.pop(provider.strip().lower(), None) is not None:
        try:
            _write_fallback(data)
        except OSError:
            pass


def is_configured(provider: str) -> bool:
    """True when a key exists in keyring, env or fallback file (unrevealed)."""
    return (keyring_key_configured(provider)
            or env_key_configured(provider)
            or fallback_key_configured(provider))


def key_status(provider: str, *, requires_key: bool = True) -> str:
    """Status label for UI display — never reveals key content or length."""
    if keyring_key_configured(provider):
        return CONFIGURED_KEYRING
    if env_key_configured(provider):
        return CONFIGURED_ENV
    if fallback_key_configured(provider):
        return CONFIGURED_FILE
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
