<!-- tier: opt,T2,T3,T4 | deps: design tokens | load-when: any UI | acceptance: layout verified vs spec; evidence attached -->

# Blueprint — Layout & UI Regression Verification

> **Problem it solves:** features shipped that *work* but *look broken* — overflow,
> overlapping elements, dead breakpoints, missing focus. **Rule:** a UI change is not
> done until the rendered result is verified against the intended layout.

## 1. What to verify (checklist)

| Area | Check |
|---|---|
| Overflow | no horizontal scroll; long content wraps not clips |
| Overlap | no elements colliding at any breakpoint |
| Responsive | verified at mobile / tablet / desktop breakpoints |
| Density | spacing from tokens, not arbitrary values |
| Keyboard | tab order sane; focus ring visible; no keyboard traps |
| Contrast | text ≥ 4.5:1; interactive states distinguishable |
| Motion | `prefers-reduced-motion` respected |
| Content | empty/loading/error states render correctly |
| Tokens | no hardcoded hex outside the token file |

## 2. Procedure

```
1. Render the changed page/component.
2. Capture evidence (screenshot or DOM-structure snapshot) at each breakpoint.
3. Compare against the intended layout / design spec.
4. Walk the checklist above.
5. Record pass/fail with the evidence attached to the task.
```

For components, verify in isolation (story/health page) **and** in the real page.

## 3. Breakpoints (define in tokens)
Use a small, named set (e.g. mobile < 600, tablet 600–1024, desktop ≥ 1024) and test
each. A breakpoint that was never checked is presumed broken.

## 4. Accessibility is part of layout
- Every control has a label.
- Focus moves logically; modals trap and restore focus correctly.
- Images have alt text; icons that convey meaning have accessible names.
- Color is never the only signal.

## 5. Automated hooks (optional but recommended)
- Visual diff (screenshot comparison) in CI for stable pages.
- A DOM/structure assertion test for critical layouts.
- A lint rule: "no hex outside tokens.css".

## 6. Anti-patterns
- "It renders, ship it" (renders ≠ correct).
- Verifying only at desktop width.
- Hardcoded colors/spacing that bypass tokens (breaks theming).
- Ignoring reduced-motion / focus states.

## 7. Acceptance
- [ ] Evidence captured at all breakpoints.
- [ ] Checklist passed (overflow, overlap, responsive, keyboard, contrast, motion, states).
- [ ] No hardcoded values outside tokens.
- [ ] Component verified in isolation and in context.
- [ ] Automated hook added where feasible.
