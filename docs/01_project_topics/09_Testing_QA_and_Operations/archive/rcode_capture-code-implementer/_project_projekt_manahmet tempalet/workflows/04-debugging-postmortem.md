# 04 — Root-Cause Debugging & Post-Mortem

> Fix the cause, not the symptom — and do it **without introducing side effects**.
> Output artefact: a root-cause statement + a regression test + (for incidents) a post-mortem.

## 1. Debugging discipline (hard rules)

1. **Reproduce before you touch anything.** A fix without a repro is a guess.
2. **One hypothesis at a time.** Change one thing, re-observe.
3. **Smallest possible probe** to isolate the guilty layer (app / runtime / network / data).
4. **No "fix by restart".** If a restart hides it, find why.
5. **No shotgun edits.** Don't change 5 things hoping one works.
6. After **two** failed attempts: stop, report the failing line + evidence (≤2 lines), escalate.
7. **Every fix gets a regression test** that fails before and passes after.

## 2. Triage sequence

```
Reproduce → Isolate layer → Find root cause (evidence) → Smallest fix
→ Regression test → Full suite (zero new failures) → Verify fix → Document
```

| Step | Question |
|---|---|
| Reproduce | What is the exact command/route + params that triggers it? |
| Isolate | Which layer is guilty? What probe proves it? |
| Root cause | Why does it happen (not where the error surfaced)? |
| Fix | What is the smallest change that removes the cause? |
| Guard | What test prevents this class from returning? |

## 3. No-side-effect rule
- The fix touches only what the root cause requires (`git diff --stat` reviewed).
- No opportunistic refactors inside a bug fix.
- If the fix reveals a design flaw, fix the bug **now**; file the refactor as a separate, tracked task.

## 4. Post-mortem template (for incidents / regressions)

```
# Post-mortem: <incident>
Date: YYYY-MM-DD   Severity: S1|S2|S3
## Summary (2 lines)
## Impact (who/what/how long)
## Timeline (UTC)
## Root cause (technical, specific)
## Detection (how/when found; why not sooner)
## Resolution (what fixed it)
## Prevention (action items, each with owner + due date)
- [ ] <action> — owner — due
## Lessons (what class of problem is this?)
```

**Blameless:** the post-mortem targets systems and process, never individuals.

## 5. Exit criteria
- [ ] Root cause stated with evidence.
- [ ] Fix is minimal and scoped.
- [ ] Regression test added and passing.
- [ ] Full suite shows zero new failures.
- [ ] Incident post-mortem written (if severity warranted) with owners + due dates.
