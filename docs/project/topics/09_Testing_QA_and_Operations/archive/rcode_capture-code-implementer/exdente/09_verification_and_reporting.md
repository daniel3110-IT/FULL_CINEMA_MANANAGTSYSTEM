# 09 — Verification Gate, State Management & Final Reporting

## Tooling (in `/tmp`, recreated by this session)
| Script | Purpose |
|---|---|
| `/tmp/g802_split.py` | mechanical page → controller+view+delegator splitter (boundary asserted, strict_types preserved, `$renderView` guard appended) |
| `/tmp/g802_smoke.py` | HTTP smoke: guest/admin/JSON specs `mode>query|status|marker`; fails on status mismatch, marker missing, or PHP error patterns |
| `/tmp/g802_phpcs_check.py` | per-page phpcs regression gate vs `/tmp/g802_phpcs_baseline.csv` (sum of controller+view+page ≤ baseline) |
| `/tmp/g802_purity.py` | view purity grep (§2.3 of overview) |

## Gate invocation per batch
```bash
# 1) syntax
flatpak-spawn --host php -l kino/controllers/<n>.php   # for each touched file
# 2) phpcs regression
python3 /tmp/g802_phpcs_check.py <names…>
# 3) view purity
python3 /tmp/g802_purity.py
# 4) HTTP smoke (examples)
python3 /tmp/g802_smoke.py "G>seite=home|200|Home" "A>seite=admin_films|200|ch-panel-layout" \
                            "G>seite=film&film=abc|400|" "G>seite=film&film=999999|404|"
# 5) CI gate
cd <ROOT> && python3 -m unittest discover -s tests -p 'test_*.py' && python3 tools/code_audit.py
# 6) milestone suites (batch 0, C, E, G)
flatpak-spawn --host bash -c 'cd <ROOT> && bash tests/smoke.sh http://localhost:8081 && bash tests/e2e_rbac.sh …'
```

## State management
`PROGRESS_STATE.md` is rewritten after **every batch**: status table, touched files,
verification results, and exact resume instructions (which batch/script to run next).

## Final deliverables
1. `FINAL_COMPLETION_REPORT.md` — what was built, per-batch summary, verification results,
   deviations (helper-exception rule, flat layout), remaining manual steps.
2. Chat summary of the same.
3. Git commits per batch on branch `master` (only batch-touched paths staged).
