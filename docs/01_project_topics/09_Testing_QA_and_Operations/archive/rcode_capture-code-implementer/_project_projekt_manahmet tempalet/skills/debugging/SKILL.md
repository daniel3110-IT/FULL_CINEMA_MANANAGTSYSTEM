<!-- tier: all | trigger: something broke | outputs: root cause + regression test | acceptance: regression test fails-before/passes-after; no side effects -->

# SKILL — Debugging

Find and fix the root cause with minimal, side-effect-free changes.

## When
A bug, regression, or failure appears — anywhere.

## Inputs
The symptom, a reproduction (command/route + params), error output.

## Steps
1. **Reproduce** deterministically. No repro = no fix yet.
2. **Isolate the layer**: app / runtime / network / data. Use the smallest probe.
3. **Form one hypothesis**; test it with one change or probe.
4. **Find the root cause** (why it happens, not where the error surfaced).
5. **Smallest fix** that removes the cause — scope-limited.
6. **Add a regression test**: it must **fail before** and **pass after**.
7. **Run the full suite**: zero new failures.
8. **Verify the original repro is now fixed.**
9. **Incident?** write a blameless post-mortem (`workflows/04` §4).

## Discipline (hard rules)
- One hypothesis at a time.
- No "restart and hope"; explain any restart.
- No shotgun edits (change 5 things hoping one works).
- After **two** failed attempts: stop, report failing line + evidence (≤2 lines), escalate.

## Acceptance
- [ ] Deterministic repro exists.
- [ ] Root cause stated with evidence.
- [ ] Fix is minimal; diff scope-limited.
- [ ] Regression test fails-before/passes-after.
- [ ] Full suite: zero new failures.
- [ ] Post-mortem written for incidents.

## Anti-patterns
Symptom patching · side-effect fixes · endless retry loops · no regression test.
