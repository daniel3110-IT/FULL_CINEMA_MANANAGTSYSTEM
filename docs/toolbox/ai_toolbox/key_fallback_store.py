"""Per-user fallback key file store (Rev. 116j).

Used by ``secrets.py`` when no OS keyring is available: API keys are saved
to a per-user file (0600, outside the repository) so the GUI "Save to System
Keyring" action still works — the status then reads "Configured in local
file (fallback)". Runtime env vars remain the higher-priority fallback.
Split out of secrets.py to keep that file under the 350-line cap.
"""

from __future__ import annotations

import json
import os
import tempfile
from pathlib import Path

FALLBACK_KEYS_FILENAME = "keys.json"
CONFIGURED_FILE = "Configured in local file (fallback)"


def fallback_path() -> Path:
    """Per-user fallback key file (0600) used when the OS keyring is unusable."""
    from .config_store import config_dir
    return config_dir() / FALLBACK_KEYS_FILENAME


def read_fallback() -> dict[str, str]:
    try:
        data = json.loads(fallback_path().read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return {}
    if not isinstance(data, dict):
        return {}
    return {str(k): str(v) for k, v in data.items()
            if isinstance(v, str) and v}


def write_fallback(data: dict[str, str]) -> None:
    """Atomic write of the fallback key file with 0600 permissions."""
    path = fallback_path()
    path.parent.mkdir(parents=True, exist_ok=True)
    fd, tmp_name = tempfile.mkstemp(dir=str(path.parent), prefix=".keys-",
                                    suffix=".tmp")
    try:
        with os.fdopen(fd, "w", encoding="utf-8") as fh:
            json.dump(data, fh, indent=2)
        if os.name == "posix":
            os.chmod(tmp_name, 0o600)
        os.replace(tmp_name, path)
    except BaseException:
        try:
            os.unlink(tmp_name)
        except OSError:
            pass
        raise


def fallback_key_configured(provider: str) -> bool:
    """True when the per-user fallback key file holds a key for provider."""
    return bool(read_fallback().get(provider.strip().lower(), ""))


# Private aliases kept for secrets.py internal use.
_read_fallback = read_fallback
_write_fallback = write_fallback
