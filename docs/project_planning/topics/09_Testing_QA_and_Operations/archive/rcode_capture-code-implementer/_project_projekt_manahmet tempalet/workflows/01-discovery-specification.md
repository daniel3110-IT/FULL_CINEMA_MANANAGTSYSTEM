# 01 — Discovery & Requirements Specification

> Turn a vague idea into an **unambiguous, testable spec** before writing code.
> Output artefact: a spec file with acceptance criteria. No code in this phase.

## 1. Steps

1. **Restate the goal** in one sentence (the outcome, not the mechanism).
2. **Identify the actors** (users/roles/systems) and their goals.
3. **List the jobs-to-be-done** — what must become possible?
4. **Decompose into acceptance criteria** — each must be objectively verifiable.
5. **Map constraints**: tier, NFRs, integrations, deadlines, compliance.
6. **Map unknowns & assumptions** explicitly; mark the risky ones.
7. **Define non-goals** (what is explicitly out of scope).
8. **Write the spec** (template below) and get sign-off.

## 2. Spec template (copy)

```
# Spec: <feature>
Status: draft | approved     Tier: T<N>     Date: YYYY-MM-DD
## Goal (1 sentence)
## Actors
## User stories / jobs-to-be-done
- As a <role>, I want <capability> so that <outcome>.
## Acceptance criteria (each objectively testable)
- [ ] AC1: <observable behaviour + how verified>
- [ ] AC2: …
## Constraints & NFRs
## Integrations (default OFF unless stated)
## Non-goals
## Open questions / assumptions (risk-marked)
```

## 3. Quality bar for acceptance criteria

| Bad | Good |
|---|---|
| "login should be fast" | "login p95 < 300 ms at 20 concurrent users (load test)" |
| "show errors nicely" | "invalid form input returns 422 with a field-level message, no stack trace" |
| "works with LDAP" | "with LDAP flag ON, valid user logs in; with flag OFF, form still renders and login falls back" |

A criterion is acceptable **only if** another person could verify it with a command,
a test, or an observation — no interpretation needed.

## 4. Anti-patterns

- Coding during discovery (locks in a solution before the problem is understood).
- Acceptance criteria written by the *implementer* only (no independent check).
- Skipping non-goals (guarantees scope creep).
- Hiding assumptions instead of listing them.

## 5. Exit criteria
- [ ] Spec file exists, all sections filled.
- [ ] Every acceptance criterion is objectively verifiable.
- [ ] Non-goals listed.
- [ ] Unknowns/assumptions risk-marked.
- [ ] Sign-off recorded (who, when).
