#!/usr/bin/env bash
# Register the AI Toolbox launcher for the current OS / desktop environment.
#
#   Linux (GNOME, KDE, XFCE, Cinnamon, MATE, …) → XDG .desktop entry
#        + hicolor icon theme + desktop/KDE caches refreshed
#   macOS                                        → ~/Applications/AI Toolbox.app
#        (Info.plist + ai-toolbox.icns + launcher script)
#   Windows (Git Bash / MSYS)                    → hint to the .bat launcher and
#        the PowerShell shortcut installer
#
#   --uninstall  removes the desktop entry + hicolor icons again (Linux: also
#                refreshes the desktop/icon caches; macOS: removes the .app)
#
# Icons come from scripts/generate_ai_toolbox_icons.py (independent logo).
set -euo pipefail

UNINSTALL=0
if [[ "${1:-}" == "--uninstall" ]]; then
  UNINSTALL=1
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
ICON="${SCRIPT_DIR}/icons/ai-toolbox-256.png"
ICON_ICNS="${SCRIPT_DIR}/icons/ai-toolbox.icns"
LAUNCHER="${SCRIPT_DIR}/launch-ai-toolbox.sh"
TEMPLATE="${SCRIPT_DIR}/ai-toolbox.desktop"

if [[ ! -f "${ICON}" ]]; then
  echo "ERROR: icon not found: ${ICON}" >&2
  echo "       run: python3 scripts/generate_ai_toolbox_icons.py" >&2
  exit 1
fi
chmod +x "${LAUNCHER}" 2>/dev/null || true

uninstall_linux() {
  local desktop_dir="${DESKTOP_APPS_DIR:-${HOME}/.local/share/applications}"
  local desktop_file="${desktop_dir}/ai-toolbox.desktop"
  local hicolor="${HOME}/.local/share/icons/hicolor"
  rm -f "${desktop_file}"
  rm -f "${hicolor}"/*/apps/ai-toolbox.png "${hicolor}"/scalable/apps/ai-toolbox.svg
  rm -f "${HOME}/.cache/icon-cache.kcache" 2>/dev/null || true
  command -v update-desktop-database >/dev/null 2>&1 && \
    update-desktop-database "${desktop_dir}" >/dev/null 2>&1 || true
  command -v gtk-update-icon-cache >/dev/null 2>&1 && \
    gtk-update-icon-cache -f -t "${hicolor}" >/dev/null 2>&1 || true
  for kb in kbuildsycoca6 kbuildsycoca5; do
    if command -v "${kb}" >/dev/null 2>&1; then
      "${kb}" --noincremental >/dev/null 2>&1 || true
    fi
  done
  echo "Removed (Linux): ${desktop_file} + hicolor icons"
  echo "  Hint: if the icon is still pinned to the dock/desktop → right-click it"
  echo "        and choose 'Unpin'/'Remove', or log out and back in."
}

uninstall_macos() {
  rm -rf "${HOME}/Applications/AI Toolbox.app"
  echo "Removed (macOS): ${HOME}/Applications/AI Toolbox.app"
}

install_linux() {
  # Explicit ~/.local/share paths so a sandboxed XDG_DATA_HOME (Flatpak IDE)
  # cannot divert the install away from the real desktop session.
  local desktop_dir="${DESKTOP_APPS_DIR:-${HOME}/.local/share/applications}"
  local desktop_file="${desktop_dir}/ai-toolbox.desktop"
  local hicolor="${HOME}/.local/share/icons/hicolor"
  mkdir -p "${desktop_dir}"

  sed -e "s|@LAUNCHER@|${LAUNCHER}|g" -e "s|@ICON@|${ICON}|g" \
    "${TEMPLATE}" > "${desktop_file}"
  chmod +x "${desktop_file}"

  # hicolor theme icons (KDE/XFCE/GNOME app menus resolve "ai-toolbox" too)
  for size in 16 32 48 64 128 256; do
    local src="${SCRIPT_DIR}/icons/ai-toolbox-${size}.png"
    [[ -f "${src}" ]] || continue
    mkdir -p "${hicolor}/${size}x${size}/apps"
    cp -f "${src}" "${hicolor}/${size}x${size}/apps/ai-toolbox.png"
  done
  if [[ -f "${SCRIPT_DIR}/icons/ai-toolbox.svg" ]]; then
    mkdir -p "${hicolor}/scalable/apps"
    cp -f "${SCRIPT_DIR}/icons/ai-toolbox.svg" "${hicolor}/scalable/apps/ai-toolbox.svg"
  fi

  # Invalidate caches so GNOME/KDE pick up a changed logo immediately.
  touch "${ICON}" 2>/dev/null || true
  rm -f "${HOME}/.cache/icon-cache.kcache" 2>/dev/null || true
  command -v update-desktop-database >/dev/null 2>&1 && \
    update-desktop-database "${desktop_dir}" >/dev/null 2>&1 || true
  command -v gtk-update-icon-cache >/dev/null 2>&1 && \
    gtk-update-icon-cache -f -t "${hicolor}" >/dev/null 2>&1 || true
  for kb in kbuildsycoca6 kbuildsycoca5; do
    if command -v "${kb}" >/dev/null 2>&1; then
      "${kb}" --noincremental >/dev/null 2>&1 || true
    fi
  done

  echo "Installed (Linux): ${desktop_file}"
  echo "  Icon theme:      ${hicolor}/*/apps/ai-toolbox.*"
  echo "  WMClass:         ai-toolbox"
  echo "  Hint: dock/menu still shows an old icon → restart the app; if it"
  echo "        persists → log out/in (desktop-shell icon cache)."
}

install_macos() {
  local app_dir="${HOME}/Applications/AI Toolbox.app"
  local macos_dir="${app_dir}/Contents/MacOS"
  local res_dir="${app_dir}/Contents/Resources"
  mkdir -p "${macos_dir}" "${res_dir}"

  if [[ -f "${ICON_ICNS}" ]]; then
    cp -f "${ICON_ICNS}" "${res_dir}/ai-toolbox.icns"
  else
    echo "WARN: ${ICON_ICNS} missing — run scripts/generate_ai_toolbox_icons.py" >&2
  fi

  cat > "${macos_dir}/AI Toolbox" <<EOF
#!/bin/bash
exec "${LAUNCHER}" "\$@"
EOF
  chmod +x "${macos_dir}/AI Toolbox"

  cat > "${app_dir}/Contents/Info.plist" <<'EOF'
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
  <key>CFBundleName</key><string>AI Toolbox</string>
  <key>CFBundleDisplayName</key><string>AI Toolbox</string>
  <key>CFBundleIdentifier</key><string>dev.cinehaus.ai-toolbox</string>
  <key>CFBundleExecutable</key><string>AI Toolbox</string>
  <key>CFBundleIconFile</key><string>ai-toolbox.icns</string>
  <key>CFBundlePackageType</key><string>APPL</string>
  <key>CFBundleVersion</key><string>1.0.0</string>
  <key>CFBundleShortVersionString</key><string>1.0.0</string>
  <key>NSHighResolutionCapable</key><true/>
  <key>LSMinimumSystemVersion</key><string>10.15</string>
</dict>
</plist>
EOF
  touch "${app_dir}" 2>/dev/null || true   # nudge Finder/LaunchServices

  echo "Installed (macOS): ${app_dir}"
  echo "  Start via Launchpad/Finder/Spotlight: 'AI Toolbox'"
  echo "  Or from a terminal: bash ${LAUNCHER}"
}

install_windows_hint() {
  echo "Windows detected (Git Bash/MSYS). Use the native Windows launchers:"
  echo "  Launch:    assets\\launch-ai-toolbox.bat"
  echo "  Shortcut:  powershell -ExecutionPolicy Bypass -File assets\\install-windows-shortcut.ps1"
  echo "  (uses the multi-resolution ai-toolbox.ico for Start-Menu/Desktop)"
}

case "$(uname -s)" in
  Linux*)
    if [[ "${UNINSTALL}" == "1" ]]; then uninstall_linux; else install_linux; fi ;;
  Darwin*)
    if [[ "${UNINSTALL}" == "1" ]]; then uninstall_macos; else install_macos; fi ;;
  MINGW*|MSYS*|CYGWIN*) install_windows_hint ;;
  *)
    echo "Unsupported OS: $(uname -s)." >&2
    echo "Launch directly instead: bash ${LAUNCHER}" >&2
    exit 1
    ;;
esac

