# Visual Regression Baselines (Rev. 123 — F-188)

Baseline screenshots per surface for `dev_and_test/tests/audit_e2e_screenshots.py`.

## Layout

```
baselines/
  public.png    mgmt.png    pos.png    control.png    display.png
  manifest.json  <- surface list + viewport + capture date
```

## Workflow

1. Capture current screenshots: `python3 dev_and_test/tests/audit_e2e_screenshots.py`
   (writes to `../current/`).
2. Review the changes visually; when accepted, copy the new PNGs here and
   refresh `manifest.json`.
3. `--compare` reports `identical` / `changed` / `no_baseline` per surface
   (hash-based; pixel-level diffs use the same PNG pair in a diff tool).

## Rules

- Viewport baseline: 1440x900 (desktop), full-page capture.
- Golden rule: a changed baseline is only committed after a human review.
- Baseline files are PNG only; never embed credentials or real customer data.
