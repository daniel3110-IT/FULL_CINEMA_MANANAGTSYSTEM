#!/usr/bin/env bash
# Cinema test environment setup wrapper (Bash 3.2+ / Zsh 5 safe, fail-fast).
set -euo pipefail
IFS=$'\n\t'

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"
DRY_RUN=0
MODE="with-demo"

while [[ $# -gt 0 ]]; do
  case "$1" in
    --dry-run)   DRY_RUN=1; shift ;;
    --with-demo) MODE="with-demo"; shift ;;
    --clean)     MODE="clean"; shift ;;
    -h|--help)   echo "usage: $0 [--dry-run] [--with-demo | --clean]"; exit 0 ;;
    *) echo "unknown argument: $1" >&2; exit 2 ;;
  esac
done

run() {
  if [[ "$DRY_RUN" -eq 1 ]]; then
    printf '[dry-run] %s\n' "$*"
  else
    "$@"
  fi
}

command -v python3 >/dev/null 2>&1 || { echo "python3 not found on PATH" >&2; exit 2; }

echo "=========================================="
echo "CINEHAUS Test Environment Setup"
echo "=========================================="
echo "Mode:    $MODE"
echo "Dry-run: $DRY_RUN"
echo ""

if [[ "$MODE" == "clean" ]]; then
  echo "Clean mode: configuration check only, no demo data is written."
  run python3 "$PROJECT_ROOT/scripts/run_seeds.py" --dry-run
else
  echo "Demo mode: generate German test data, documents and seed all services."
  if [[ "$DRY_RUN" -eq 1 ]]; then
    run python3 "$PROJECT_ROOT/scripts/run_seeds.py" --dry-run
  else
    run python3 "$PROJECT_ROOT/scripts/run_seeds.py"
  fi
fi

echo ""
echo "Done: $MODE mode"
exit 0
