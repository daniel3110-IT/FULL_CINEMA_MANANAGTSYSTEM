#!/usr/bin/env bash
# Launch Cinema Container Control from any working directory.
# Used as Exec= target by the cinema-container-control.desktop launcher entry.
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"

if [[ -x "${APP_DIR}/run.sh" ]]; then
  exec "${APP_DIR}/run.sh" "$@"
fi
exec "${PYTHON_BIN:-python3}" "${APP_DIR}/main.py" "$@"
