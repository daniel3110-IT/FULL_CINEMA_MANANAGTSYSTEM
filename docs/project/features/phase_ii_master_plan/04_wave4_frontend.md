# Wave 4 — Frontend UI Kit, Design Tokens & Accessibility

> Features: F-141 (M, P1), F-142 (S, P1), F-149 (M, P1)
> Depends on: Wave 1 (F-137 structure) · Independent of Waves 2–3

## Slice order

```
S4-A  F-142  token lint gate (hardcoded hex ban outside tokens.css)
S4-B  F-141  shared UI kit documentation + component polish
S4-C  F-149  accessibility baseline (WCAG AA)
```

---

## F-141 — Shared UI kit (designated path: `app/core/ui/`)

**Current components (verified):** `ch_table.php`, `ch_table_nav.php`,
`ch_form.php`, `ch_modal.php`, `ch_toast.php`, `ch_skeleton.php`,
`page_anatomy.php`, `shell/` (header/footer/admin_panel_shell/management nav).

### Atomic steps

1. Create `app/core/ui/README.md` (English):
   - Component catalog: purpose, function signatures, options array keys,
     HTML contract/classes, usage example per component
     (`ch_table_open/ch_table_th/ch_table_empty/ch_table_close`,
     `ch_form_*`, `ch_modal_*`, `ch_toast_*`).
   - Rule: components must only emit `ch-*` classes and reference
     `var(--ch-*)` tokens (never hex values — enforced by F-142).
2. Audit each component file for missing PHPDoc (input/output arrays) —
   add short docblocks where absent (no behaviour change).
3. Create `app/assets/css/components.css` ONLY IF missing (check first):
   consolidate component CSS that is still inline; keep tokens-only.
4. Acceptance: README covers 4 core components + shell; quality gate green;
   no PHP behaviour changed (smoke same).

---

## F-142 — Token lint gate (no hardcoded hex outside tokens.css)

### Atomic steps

1. Create `dev_and_test/tools_dev/token_lint.py` (stdlib only):
   - Scans `app/assets/css/*.css` (except `tokens.css`),
     `app/views/*.php`, `app/core/ui/**/*.php`, `app/pages/*.php` for
     `#[0-9a-fA-F]{3,8}\b` occurrences.
   - ALLOW list (verified realities):
     - `app/assets/css/tokens.css` (the only hex source),
     - `app/core/db.php` `saal_farbe()` map (dynamic hall colour names),
     - inline `<svg ... fill="#...">` in generated asset helpers? (only if
       verified present — start with a `BASELINE` file mechanism instead:
       record current counts per file|rule like code_audit baseline).
2. Baseline mechanism (same pattern as `code_audit_baseline.txt`):
   `token_lint_baseline.txt` with `path | count` rows for pre-existing
   hex usages; only NEW hex usage fails the gate.
3. Wire into `quality_gate.sh`:
   `python3 dev_and_test/tools_dev/token_lint.py || fail "token_lint"`.
4. Acceptance: gate green with baseline; planting `#ff0000` in a NEW css/php
   file turns it red.

---

## F-149 — Accessibility baseline (WCAG AA per surface)

### Atomic steps

1. Create `app/assets/css/accessibility.css`:
   - `:focus-visible` ring for `a, button, input, select, textarea, [tabindex]`
     using `var(--ch-color-accent)` outline + offset;
   - `@media (prefers-reduced-motion: reduce)` → disable transitions/animations
     (`animation-duration: 0.01ms !important` pattern);
   - `.ch-skip-link` (visually hidden until focused, jumps to `#main`).
2. Include `accessibility.css` in the shared CSS bundle order (find where
   `tokens.css` is linked: `app/core/ui/shell/header.php` / header include
   — grep `tokens.css` first). Add skip link markup in header shell.
3. Contrast audit (documented, measured):
   - Create `docs/project/features/phase_ii_master_plan/F-149_contrast_audit.md`
     computing WCAG ratios for the `--ch-*` pairs in use (text on bg/surface,
     accent on bg, error/success on surface, muted on surface).
   - Fix any failing pair by adjusting ONLY the token values in `tokens.css`
     (names stay stable); re-measure and record evidence.
4. Semantic/ARIA pass on `ch_table.php` (already has aria-sort/scope),
   `ch_modal.php` (role=dialog, aria-modal, label), `ch_form.php`
   (aria-describedby/aria-invalid hints) — smallest diffs; document in a
  11-point checklist inside `F-149_contrast_audit.md`.
5. Create `dev_and_test/tools_dev/a11y_check.py` (static heuristics):
   - Verifies focus-visible rule exists in a CSS file; `prefers-reduced-motion`
     block exists; `aria-hidden="true"` paired with icon usage inside links
     having text; `<img` tags have `alt=` (scan `app/views/*.php` HTML strings).
   - Baseline mechanism for pre-existing findings (same pattern as above).
   - Wire into `quality_gate.sh`.
6. Acceptance: accessibility.css loaded on rendered page (curl grep); gate
   green; contrast audit file lists all measured pairs ≥ 4.5:1 (or explicit
   large-text 3:1 exceptions).
