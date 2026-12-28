<!-- tier: opt,T2,T3,T4 | trigger: code smell / structure change | outputs: behaviour-preserving diff+tests | acceptance: full suite zero new failures; behaviour identical -->

# SKILL — Refactor

Improve structure **without changing behaviour**, proven by tests.

## When
Code smell, duplication, hard-to-test logic, a boundary in the wrong place — and the
change is *not* a bug fix or a feature.

## Inputs
Target code, the behaviour it must preserve, existing tests.

## Steps
1. **State the smell** and the intended structural change (one sentence).
2. **Confirm the behaviour baseline**: identify/run the tests that pin current behaviour.
   If none exist, **write characterization tests first**.
3. **Plan the smallest safe steps** (mechanical, each revertable).
4. **Apply step by step**; run tests after each step.
5. **No behaviour change**: if tests change, it's a feature/fix, not a refactor — split it.
6. **Review the diff** — scope-limited, no opportunistic edits.
7. **Record** structural decisions as an ADR if they change boundaries.

## Red flags (stop and split)
- You're tempted to "also fix" a bug → separate commit.
- You're changing tests to make them pass → behaviour changed → stop.
- The diff exceeds the planned scope → revert, split.

## Acceptance
- [ ] Characterization/unit tests pin the original behaviour.
- [ ] Full suite: zero new failures.
- [ ] Behaviour identical (tests unchanged in intent).
- [ ] Diff is scope-limited and mechanical.
- [ ] ADR recorded if a boundary/structure changed.

## Anti-patterns
Big-bang rewrite · mixing refactor with features/fixes · deleting tests to "fix" them.
