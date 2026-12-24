<!-- tier: all | trigger: new feature / vague idea | outputs: spec with ACs | acceptance: every AC verifiable; sign-off recorded -->

# SKILL — Spec Writing

Turn a vague request into an unambiguous, verifiable spec. **No code in this skill.**

## When
A new feature/idea arrives, or an existing request lacks testable acceptance criteria.

## Inputs
The raw request, the project tier, known constraints/NFRs.

## Steps
1. **Restate** the goal in one sentence (outcome, not mechanism).
2. **List actors** and their jobs-to-be-done.
3. **Write acceptance criteria** — each must be objectively verifiable (see test below).
4. **List constraints** (tier, NFRs, integrations, compliance, deadline).
5. **List non-goals** (explicit out-of-scope).
6. **Mark unknowns/assumptions** with a risk flag.
7. **Fill the spec template** (`workflows/01-discovery-specification.md` §2).
8. **Get sign-off** and record who/when.

## The "verifiable" test
A criterion passes only if another person could confirm it with a command, a test, or
an unambiguous observation. "Login is fast" fails; "login p95 < 300 ms at 20 users"
passes.

## Output template
```
# Spec: <feature>   Status: draft|approved   Tier: T<N>   Date: YYYY-MM-DD
## Goal
## Actors
## Jobs-to-be-done
## Acceptance criteria  - [ ] AC1: ... (verified by ...)
## Constraints & NFRs
## Non-goals
## Open questions / assumptions (risk)
```

## Acceptance
- [ ] Every AC is objectively verifiable.
- [ ] Non-goals listed.
- [ ] Assumptions risk-marked.
- [ ] Sign-off recorded.

## Anti-patterns
Coding during spec · implementer-only ACs · skipped non-goals · hidden assumptions.
