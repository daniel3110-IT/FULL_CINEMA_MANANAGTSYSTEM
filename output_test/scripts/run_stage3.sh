#!/bin/bash
# Stage 3: wait for the IP login lockout to expire, then rerun test1 (email login)
# + remaining email sweep + re-analyze.
set -u
cd "$(dirname "$0")"
LOG=../logs/batch_stage3.log

echo "=== WAIT until 2027-01-01T16:27:30Z $(date -u +%FT%TZ)" >> "$LOG"
TARGET=$(date -u -d '2027-01-01 16:27:30' +%s 2>/dev/null || echo 0)
NOW=$(date -u +%s)
if [ "$TARGET" -gt "$NOW" ]; then
  sleep $((TARGET - NOW))
fi
echo "=== stage3 start $(date -u +%FT%TZ)" >> "$LOG"

echo "=== test1 walkthrough (email fallback)" >> "$LOG"
timeout 600 python3 run_walkthrough.py --system 01_public_web --account test1 >> "$LOG" 2>&1
echo "=== test1 rc=$? $(date -u +%FT%TZ)" >> "$LOG"

echo "=== email sweep part 2" >> "$LOG"
timeout 600 python3 run_email_sweep2.py >> "$LOG" 2>&1
echo "=== sweep2 rc=$? $(date -u +%FT%TZ)" >> "$LOG"

echo "=== re-analyze" >> "$LOG"
python3 analyze_results.py >> "$LOG" 2>&1
echo "STAGE3 COMPLETE $(date -u +%FT%TZ)" >> "$LOG"
