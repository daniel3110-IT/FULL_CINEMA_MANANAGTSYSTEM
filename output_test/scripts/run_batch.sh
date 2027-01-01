#!/bin/bash
# Sequential E2E walkthrough batch runner (CDP).
set -u
cd "$(dirname "$0")"
LOG=../logs/batch_walkthrough.log
mkdir -p ../logs

run() {
  echo "=== START $1 $2 $(date -u +%FT%TZ)" >> "$LOG"
  timeout 1200 python3 run_walkthrough.py --system "$1" --account "$2" >> "$LOG" 2>&1
  echo "=== DONE  $1 $2 rc=$? $(date -u +%FT%TZ)" >> "$LOG"
}

run 01_public_web anon
run 01_public_web Test
run 01_public_web test1
run 01_public_web mitglied
run 02_management super_admin
run 02_management qa01
run 02_management qa02
run 03_pos_kiosk super_admin
run 04_cinemacontrol_web super_admin
run 05_kino_display anon

echo "BATCH COMPLETE $(date -u +%FT%TZ)" >> "$LOG"
