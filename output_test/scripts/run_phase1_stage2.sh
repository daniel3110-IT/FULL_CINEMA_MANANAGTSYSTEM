#!/bin/bash
# Phase 1 stage 2: wait for matrix main → run matrix rest after the lockout window
# → then browser login proofs for every account (long run).
set -u
cd "$(dirname "$0")"
LOG=../logs/phase1_stage2.log

echo "=== stage2 wait $(date -u +%FT%TZ)" >> "$LOG"
for i in $(seq 1 120); do
  if grep -q 'MATRIX DONE' ../logs/phase1_login_matrix_main.log 2>/dev/null; then
    break
  fi
  sleep 5
done

# wait for the 15-fail lockout window to expire (fails at 17:16Z → expires ~17:31:30Z)
TARGET=$(date -u -d '2027-01-01 17:32:00' +%s 2>/dev/null || echo 0)
NOW=$(date -u +%s)
if [ "$TARGET" -gt "$NOW" ]; then
  sleep $((TARGET - NOW))
fi

echo "=== matrix rest $(date -u +%FT%TZ)" >> "$LOG"
timeout 600 python3 phase1_login_matrix.py rest >> "$LOG" 2>&1
echo "=== matrix rest rc=$? $(date -u +%FT%TZ)" >> "$LOG"

echo "=== browser proofs start $(date -u +%FT%TZ)" >> "$LOG"
timeout 7200 python3 phase1_browser_proofs.py >> "$LOG" 2>&1
echo "=== browser proofs rc=$? $(date -u +%FT%TZ)" >> "$LOG"

echo "PHASE1 STAGE2 COMPLETE $(date -u +%FT%TZ)" >> "$LOG"
