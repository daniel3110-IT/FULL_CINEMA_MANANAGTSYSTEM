#!/usr/bin/env bash
# Launch the CINEHAUS AI Toolbox GUI from any working directory.
# Works on Linux (GNOME/KDE/XFCE/…) and macOS; used as the Exec= target of the
# ai-toolbox.desktop entry and the macOS .app bundle.
# Windows: use assets\launch-ai-toolbox.bat instead.
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
REPO_ROOT="$(cd "${APP_DIR}/../../.." && pwd)"
PY="${PYTHON_BIN:-python3}"

if ! command -v "${PY}" >/dev/null 2>&1; then
  echo "ERROR: python3 not found on PATH (Windows: use launch-ai-toolbox.bat)." >&2
  exit 2
fi
if ! "${PY}" -c 'import tkinter' >/dev/null 2>&1; then
  echo "ERROR: tkinter is missing for ${PY} — install it first:" >&2
  echo "  Debian/Ubuntu:  sudo apt install python3-tk" >&2
  echo "  Fedora:         sudo dnf install python3-tkinter" >&2
  echo "  Arch:           sudo pacman -S tk" >&2
  echo "  macOS (brew):   brew install python-tk" >&2
  exit 2
fi

export PYTHONPATH="${REPO_ROOT}${PYTHONPATH:+:${PYTHONPATH}}"
cd "${REPO_ROOT}"
exec "${PY}" -m docs.toolbox.ai_toolbox.gui_app "$@"
