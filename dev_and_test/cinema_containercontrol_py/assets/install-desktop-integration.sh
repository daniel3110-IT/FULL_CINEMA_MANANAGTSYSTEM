#!/usr/bin/env bash
# Register the Cinema Container Control desktop entry (Ubuntu dock name + mascot icon).
# Reads the portable template assets/cinema-container-control.desktop
# (@LAUNCHER@/@ICON@ placeholders — no machine-specific paths in the repo) and
# writes the resolved entry to ~/.local/share/applications/.
#
#   --uninstall  removes the desktop entry again (~/.local/share/applications)
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
ICON="${SCRIPT_DIR}/icons/cinema-container-control-256.png"
LAUNCHER="${SCRIPT_DIR}/launch-cinema-container-control.sh"
TEMPLATE="${SCRIPT_DIR}/cinema-container-control.desktop"
# Desktop session applications dir (explicit ~/.local/share so a sandboxed
# XDG_DATA_HOME, e.g. from a Flatpak IDE terminal, cannot divert the install).
DESKTOP_DIR="${DESKTOP_APPS_DIR:-${HOME}/.local/share/applications}"
DESKTOP_FILE="${DESKTOP_DIR}/cinema-container-control.desktop"

if [[ "${1:-}" == "--uninstall" ]]; then
  rm -f "${DESKTOP_FILE}"
  if command -v update-desktop-database >/dev/null 2>&1; then
    update-desktop-database "${DESKTOP_DIR}" >/dev/null 2>&1 || true
  fi
  for kb in kbuildsycoca6 kbuildsycoca5; do
    if command -v "${kb}" >/dev/null 2>&1; then
      "${kb}" --noincremental >/dev/null 2>&1 || true
    fi
  done
  echo "Removed: ${DESKTOP_FILE}"
  echo "If the icon is still pinned to the dock/desktop -> right-click it and"
  echo "choose 'Unpin'/'Remove', or log out and back in."
  exit 0
fi

if [[ ! -f "${ICON}" ]]; then
  echo "ERROR: icon not found: ${ICON} (run scripts/generate_mascot_icons.py)" >&2
  exit 1
fi
mkdir -p "${DESKTOP_DIR}"
chmod +x "${LAUNCHER}" 2>/dev/null || true

sed -e "s|@LAUNCHER@|${LAUNCHER}|g" -e "s|@ICON@|${ICON}|g" \
  "${TEMPLATE}" > "${DESKTOP_FILE}"
chmod +x "${DESKTOP_FILE}"

if command -v update-desktop-database >/dev/null 2>&1; then
  update-desktop-database "${DESKTOP_DIR}" >/dev/null 2>&1 || true
fi

echo "Installed: ${DESKTOP_FILE}"
echo "Name:      Cinema Container Control"
echo "Icon:      ${ICON}"
echo "WMClass:   cinema-container-control"
