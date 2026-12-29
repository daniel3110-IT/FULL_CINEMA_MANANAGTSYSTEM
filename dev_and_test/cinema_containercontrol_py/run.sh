#!/usr/bin/env bash
# Cinema ContainerControl — Python/CustomTkinter launcher (Bash 3.2+ safe).
# Starts WITHOUT a virtual environment whenever the system Python already has
# customtkinter; otherwise tries a user-site install, then falls back to .venv.
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
VENV_DIR="${SCRIPT_DIR}/.venv"
PYTHON_BIN="${PYTHON_BIN:-python3}"
REQ_FILE="${SCRIPT_DIR}/requirements.txt"

if ! command -v "${PYTHON_BIN}" >/dev/null 2>&1; then
  echo "ERROR: python3 not found on PATH (install Python 3.10+)." >&2
  exit 2
fi

if ! "${PYTHON_BIN}" -c 'import tkinter' >/dev/null 2>&1; then
  echo "ERROR: python3-tk is missing — install it first" >&2
  echo "       (Debian/Ubuntu: sudo apt install python3-tk · Fedora: sudo dnf install python3-tkinter)." >&2
  exit 2
fi

has_ctk() { "$1" -c 'import customtkinter' >/dev/null 2>&1; }

# 1) No venv needed: the system Python already has customtkinter.
if has_ctk "${PYTHON_BIN}"; then
  exec "${PYTHON_BIN}" "${SCRIPT_DIR}/main.py" "$@"
fi

# 2) Existing project venv that already has customtkinter.
if [[ -x "${VENV_DIR}/bin/python" ]] && has_ctk "${VENV_DIR}/bin/python"; then
  exec "${VENV_DIR}/bin/python" "${SCRIPT_DIR}/main.py" "$@"
fi

# 3) Try a user-site install (still no venv) — skipped on externally-managed Pythons.
# Rev. 112: bound pip install attempts (max 25 s) so a slow network never delays
# the GUI start for minutes.
PIP_TIMEOUT=""
if command -v timeout >/dev/null 2>&1; then PIP_TIMEOUT="timeout 25"; fi
echo "[run.sh] customtkinter not found — trying user-site install (no venv) …"
if ${PIP_TIMEOUT} "${PYTHON_BIN}" -m pip install --quiet --disable-pip-version-check \
     --user -r "${REQ_FILE}" >/dev/null 2>&1 \
   && has_ctk "${PYTHON_BIN}"; then
  exec "${PYTHON_BIN}" "${SCRIPT_DIR}/main.py" "$@"
fi

# 4) Fallback: create/refresh the project venv.
echo "[run.sh] user-site install unavailable — using virtual environment ${VENV_DIR} …"
if [[ ! -x "${VENV_DIR}/bin/python" ]]; then
  "${PYTHON_BIN}" -m venv "${VENV_DIR}" || {
    echo "ERROR: python3-venv missing and user-site install blocked." >&2
    echo "       Install one of them, e.g.: sudo apt install python3-venv" >&2
    exit 2
  }
fi
"${VENV_DIR}/bin/python" -m pip install --quiet --disable-pip-version-check --upgrade pip >/dev/null 2>&1 || true
${PIP_TIMEOUT} "${VENV_DIR}/bin/python" -m pip install --quiet --disable-pip-version-check \
  -r "${REQ_FILE}" || true
exec "${VENV_DIR}/bin/python" "${SCRIPT_DIR}/main.py" "$@"
