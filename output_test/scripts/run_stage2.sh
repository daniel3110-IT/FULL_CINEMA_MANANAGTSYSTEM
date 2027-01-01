#!/bin/bash
# Stage 2: wait for main batch, then re-run mitglied (email fallback), login sweep, third-party audits.
set -u
cd "$(dirname "$0")"
LOG=../logs/batch_stage2.log

echo "=== WAIT for main batch $(date -u +%FT%TZ)" >> "$LOG"
for i in $(seq 1 240); do
  if grep -q 'BATCH COMPLETE' ../logs/batch_walkthrough.log 2>/dev/null; then
    break
  fi
  sleep 5
done
echo "=== main batch done, stage2 start $(date -u +%FT%TZ)" >> "$LOG"

echo "=== mitglied rerun (email fallback)" >> "$LOG"
timeout 600 python3 run_walkthrough.py --system 01_public_web --account mitglied >> "$LOG" 2>&1
echo "=== mitglied rc=$? $(date -u +%FT%TZ)" >> "$LOG"

echo "=== login sweep app first (lockout budget)" >> "$LOG"
timeout 600 python3 run_login_sweep.py app >> "$LOG" 2>&1
echo "=== login sweep app rc=$? $(date -u +%FT%TZ)" >> "$LOG"

echo "=== login sweep ldap" >> "$LOG"
timeout 900 python3 run_login_sweep.py ldap >> "$LOG" 2>&1
echo "=== login sweep ldap rc=$? $(date -u +%FT%TZ)" >> "$LOG"

echo "=== third party audits" >> "$LOG"
timeout 600 python3 run_third_party.py >> "$LOG" 2>&1
echo "=== third party rc=$? $(date -u +%FT%TZ)" >> "$LOG"

echo "STAGE2 COMPLETE $(date -u +%FT%TZ)" >> "$LOG"
