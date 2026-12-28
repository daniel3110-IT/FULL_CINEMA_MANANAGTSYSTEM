# FINOPS_MODEL_OPTIMIZATION_REPORT — AI_CINEHAUS_Cinemasystem

> **Comparative analysis:** unoptimized baseline vs. cost-optimized execution strategy.
> Basis: OpenRouter usage export 2026-11-15 → 2026-12-15 (generated 15.12.2026 23:04 UTC,
> two PDFs), dashboard screenshot (16.12.2026), `docs/reference/finops/ledger.md`,
> `finops/reference/model-routing-recommendations.md`, measured token usage of this session.
> Data appendix: `finel_prozese_plaung/chat_handoff/finops_pdf_extract_2026-12-16.md`.
> Phase 02 of `finel_prozese_plaung/` · Created 16.12.2026.

## 0. Executive summary

| KPI | Value |
|---|---:|
| Actual spend (period) | **$73.91** |
| Total tokens | 2,055,921,566 |
| Total requests | 7,066 |
| Ledger cap (period 1) | $20.00 — **exceeded 3.7×** |
| Spend on escalation/frontier models | **$58.13 = 78.7 %** for **7.9 %** of tokens (626 req = 8.9 %) |
| Cheap-tier tokens share | 91.4 % (1.88 B tokens) for $12.71 = 17.2 % of spend — **works as designed** |
| Counterfactual, escalation re-routed to cheap tier | **$16.88 → saving $57.02 (77.2 %)** |
| Counterfactual, escalation re-routed to mid tier | **$51.85 → saving $22.06 (29.8 %)** |
| All tokens at cheap blended rate ($0.00677/1M) | $13.91 → saving $59.99 (81.2 %) |

**Conclusion:** the cheap/mid tiers (DeepSeek V4.1 Flash, Qwen4 35B A3B, V4 Pro) carried 92 % of
the token volume for 21 % of the spend. The overrun comes from a handful of escalation/frontier
calls (626 requests) — Opus 5.5 alone cost **$0.1227 per request** vs. Qwen4 35B at **$0.0019**
(≈ 65×). Strict application of the existing policy (`docs/reference/finops/ledger.md` §2,
85/12/3 distribution) would have kept this period at ≈ **$17–52**.

## 1. Data basis & method

1. **Usage export (primary):** `explorer_total_usage_2026-11-15_2026-12-15.pdf` (spend by
   model/day) + `(1).pdf` (spend, tokens, requests by model). Extracted 16.12.2026 with a
   stdlib Python CID/ToUnicode PDF extractor (no `pdftotext` on the host).
2. **Dashboard screenshot:** verified — 7-day total $73.91, top models identical to the PDF.
3. **Earlier account analysis** (`openrouter_usage_analysis.md`, snapshot $66.89 / 5,571 req /
   7 models) is a subset of the same period (earlier cut; the second PDF adds DeepSeek V4.1
   Flash 1214 and the remaining 12-15 spend). The report below uses the **newer, complete** export.
4. **Derived metric:** effective $/1M tokens = spend ÷ (tokens ÷ 1 M). Cross-checked against
   `docs/reference/finops/ledger.md` §2 — identical values for Flash 1017 (0.0063) and Qwen4 35B (0.0071).
5. **Tier mapping** (per ledger §2 + `model-routing-table.md`): cheap = Flash 1017 / Flash 1214 /
   Qwen4 35B · mid = DeepSeek V4 Pro · escalation = Qwen3.6 Plus, Qwen4 Max (approval-only) ·
   frontier = Claude Opus 5.5 (avoid) · other = Claude Haiku 5.5.

## 2. Actual baseline (measured, 2026-12-11 → 2026-12-15)

| Model | Tier | Spend $ | Tokens | Requests | $/1M tokens | Cost/req |
|---|---|---:|---:|---:|---:|---:|
| Claude Opus 5.5 | frontier | 28.090 | 61,915,567 | 229 | 0.4537 | $0.1227 |
| Qwen3.6 Plus | escalation | 25.430 | 94,435,119 | 346 | 0.2693 | $0.0735 |
| Qwen4 35B A3B | cheap | 6.521 | 917,024,719 | 3,459 | 0.0071 | $0.0019 |
| Qwen4 Max | escalation | 4.202 | 4,005,089 | 44 | 1.0492 | $0.0955 |
| DeepSeek V4.1 Flash 1214 | cheap | 3.495 | 531,695,298 | 1,391 | 0.0066 | $0.0025 |
| DeepSeek V4 Pro 0423 | mid | 3.065 | 13,873,141 | 78 | 0.2209 | $0.0393 |
| DeepSeek V4.1 Flash 1017 | cheap | 2.698 | 430,058,094 | 1,512 | 0.0063 | $0.0018 |
| Claude Haiku 5.5 | other | 0.406 | 2,914,539 | 7 | 0.1393 | $0.0580 |
| **TOTAL** | | **73.910** | **2,055,921,566** | **7,066** | 0.0360 | $0.0105 |

### 2.1 Tier distribution vs. policy target (85 / 12 / 3 %)

| Tier group | Spend | Spend share | Token share | Request share |
|---|---:|---:|---:|---:|
| cheap | $12.71 | 17.2 % | **91.4 %** | **90.0 %** |
| mid | $3.06 | 4.1 % | 0.7 % | 1.1 % |
| escalation + frontier + other | **$58.13** | **78.7 %** | 7.9 % | 8.9 % |

**Policy conformance:** token/request volume matches the 85/12/3 intent (cheap ≈ 90 %), but
**spend is inverted**: 78.7 % of money went to the 7.9 % of tokens that the policy reserves for
rare, justified escalations. Peak day 12-14 (Opus 28.09 + Qwen3.6 Plus 15.27 + Qwen4 Max 2.41 +
Flash 1017 1.55 + Qwen4 35B 0.55 = 47.87) and 12-15 (19.67) carry 91 % of the period spend.

## 3. Cost-optimized execution strategy

All levers already exist in the template suite — the optimization is **enforcement**, not new tooling:

1. **Routing by task class** (`model-routing-table.md`):
   - Low = `deepseek-v4.1-flash` (codegen, bulk edits, scripts, seeds, tests, docs, inventories)
     and `qwen4-35b-a3b` (multimodal/UI tweaks, bulk) — *default for ≥ 85 % of tasks*.
   - Mid = `deepseek-v4-pro` (planning, audits, schema/refactors, security review) — *≤ 12 %*.
   - High (approval-only) = `qwen3.6-plus` (complex debugging) / `qwen4-max` (multi-file
     architectural reasoning) — *≤ 3 %, Yes/No justification required per task*.
   - **Claude Opus 5.5: avoid** (ledger §2 "Frontier — meiden"); Haiku only as mid-cap.
2. **Prompt caching on, prefix-stable system prompts** (cache reads 80–95 % cheaper).
3. **Context pruning:** grep first, read line ranges, never full-file dumps "to be safe";
   fresh thread per task switch; diff-only output.
4. **No auto-escalation** (ledger rule G10-07/08/09): stop and ask before switching upward.
5. **Budget checkpoints 50/80/100 %** per phase; spend logged in `docs/reference/finops/ledger.md`
   after every phase (single source of truth).

## 4. Baseline vs. optimized — comparative analysis

Counterfactual = same token volume and request mix, with the 163.3 M escalation-group tokens
re-routed at the cheap blended rate (measured $0.00677/1M) or at mid rate ($0.2209/1M);
the cheap/mid spend stays as measured.

| Scenario | Cost | Saving vs. actual | Notes |
|---|---:|---:|---|
| **A — actual baseline (unoptimized)** | **$73.91** | — | 78.7 % spend on 7.9 % tokens |
| B — escalation-group tokens at **mid** rate | $51.85 | $22.06 (29.8 %) | conservative; keeps quality margin |
| C — escalation-group tokens at **cheap** rate | **$16.88** | **$57.02 (77.2 %)** | target scenario under strict routing |
| D — all 2.056 B tokens at cheap rate (floor) | $13.91 | $59.99 (81.2 %) | theoretical floor |
| E — Opus 5.5 only → mid rate | $59.50 | $14.41 (19.5 %) | single biggest saving with least risk |
| F — Opus 5.5 only → cheap rate | $46.24 | $27.67 (37.4 %) | 61.9 M tokens move off frontier |
| G — phase 02–05 budget at plan tiers (0–15 M tokens) | ≈ $0.06–0.6 | — | Low/Mid per matrix in §5 |

Caching adds a further −30…−90 % on repeated prefixes (not claimed in the numbers above —
conservative). Previous planning estimate (chapter 10.4: 85–130 M in / 3–5 M out ≈ €2.4–9.4
for pure Qwen4 35B) is consistent with scenario C/D once the ~2 B token volume of the
Phase-2 automation runs is acknowledged.

## 5. Task-by-task decision matrix

*Columns: Task | Recommended tier | High-End required? (Yes/No) | Technical justification |
Estimated cost impact (per run, at measured rates: cheap ≈ $0.0068/1M, mid ≈ $0.22/1M,
escalation ≈ $0.26–1.05/1M, frontier ≈ $0.45/1M).*

| Task | Tier | High-End? | Technical justification | Est. cost impact |
|---|---|:--:|---|---|
| P00 Bootstrap: inventory, PDF extract, plan files | **Low** | No | deterministic file walking, regex, zlib — no reasoning | ≈ $0.01 (2–4 M tokens) |
| P01 Guide audit & drift fixes (03_guides) | **Mid** | No | cross-reference facts across code/config; single-domain | ≈ $0.2–0.5 (1–3 M) |
| P01 `SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md` | **Mid** | No | synthesis of grep evidence; no cross-system design | incl. above |
| P02 FinOps report + effort recalibration | **Mid** | No | tabular arithmetic, dated sources | ≈ $0.5–1.0 (3–6 M) |
| P03 `dev_and_test/` reference sweep (bulk edits) | **Low** | No | mechanical `git mv` + grep/replace | ≈ $0.05–0.2 (10–30 M) |
| P03 consolidation plan & regression risk review | **Mid** | No | dependency graph of paths/CI/GUI | ≈ $0.2–0.4 |
| P03 *debugging breakage after moves* | **High** — only if failed twice | **Conditional Yes** (Qwen3.6 Plus, user approval) | cross-file runtime coupling (Control Center, executor, CI) | ≈ $0.5–2 (2–8 M) — capped by approval gate |
| P04 Template audit (diff two suites, link check) | **Mid** | No | consistency/residue scan | ≈ $0.2–0.5 |
| P04 README rewrite + copy/export to `KI_PROJECT_TEMPLATES/` | **Low** | No | text generation + rsync | ≈ $0.05–0.1 |
| P05 MVP gates + roadmap stubs M1–M5 | **Mid** | No | planning, budget rows, acceptance criteria | ≈ $0.2–0.5 |
| M1 Photo gallery (asset pipeline, WebP reuse) | **Low** + Mid review | No | reuses `ImageBridge`/`optimize_images.php` patterns | ≈ $0.3–1 per slice |
| M2 UI/UX redesign (layout audit) | **Mid (vision)** | No | screenshot/layout checks with a cheap vision model suffice | ≈ $0.5–2 per page batch |
| M3 Design system & branding (tokens, `ch-*`) | **Mid** | No | design-system coherence across CSS | ≈ $0.5–2 |
| M4 Ratings & reviews (schema + moderation) | **Mid** | No | guarded schema change + RBAC reuse; audit review | ≈ $0.6–2.5 |
| M5 Extended tests + external metadata APIs | **Low** + Mid | No | stdlib mocks, existing TMDB client extended | ≈ $0.3–1.5 |
| *Cross-cutting architectural rework (e.g. FE↔BE contract break)* | **High** — with approval | **Yes** (Qwen4 Max; Opus only on evidence) | multi-file reasoning; ≤ 3 % share; per-task justification mandatory | ≈ $2–10 (2–8 M at escalation rate) |

**Rule of thumb for estimation:** 1 M tokens costs ≈ $0.007 (Low) · $0.22 (Mid) · $0.26–1.05
(High) · $0.45+ (frontier). A feature slice that reads 3 files and writes a 100-line diff is
2–5 M tokens → **$0.02–0.03 at Low vs. $0.5–1.1 at Mid** — a factor of ~30 per misrouted task.

## 6. Budget reconciliation (`docs/reference/finops/ledger.md`)

| Item | Period 1 (15.12.2026) | Period 2 (16.12.2026 →) |
|---|---:|---:|
| Cap | $20.00 | **$15.00 — proposed, pending owner confirmation** |
| Alert thresholds | 50/80/100 % | 50 % = $7.50 · 80 % = $12.00 · 100 % = $15.00 |
| Spent (tracked) | $0.24 (Phase 1 audit only) | $0.00 |
| Spent (actuals, export) | **$73.91 → 100 % threshold exceeded (3.7×)** | — |

Required ledger edits (applied 16.12.2026, see `docs/reference/finops/ledger.md`):
1. Period 1 closed with the **actual** figure ($73.91), breach flagged.
2. Period 2 opened with the proposed cap ($15.00) and the routing enforcement of §3.
3. Checkpoint protocol: after **every** phase, append actuals to the usage table (not only
   at period end). No phase may exceed its tier's allocation without a documented Yes/No
   high-end justification (see §5 matrix).

## 7. Guardrails & monitoring (going forward)

- **No automatic escalation** — high-end usage requires an explicit user approval, logged in
  the handoff (`Decisions log` D-05).
- **Per-phase checkpoint** in `chat_handoff/EXTERNAL_CHAT_HANDOFF.md` (§Progress) +
  ledger row.
- **Weekly review** of the OpenRouter dashboard against this matrix; any spend on
  `frontier` tier must map to a logged justification or be re-routed.
- **Alert on single-request outliers** (cost/req > $0.05 at Low tier).

## 8. Limitations

- Counterfactuals assume equal token volume per task (real re-routing may need retries at
  cheaper tiers — typically 5–15 %; the §4 numbers are conservative upper bounds of quality risk,
  not lower bounds of cost).
- PDF export gives total tokens (in+out merged); the input/output split for the 12/15 cut is
  taken from the earlier analysis (~99.6 % input). Rates are therefore blended effective rates.
- Local runtime (LM Studio/Ollama on host) was not part of this export (€0 marginal).
- Ledger period 1 tracked only $0.24; $73.91 is the provider-side truth and now recorded as such.

## Appendix — formulas

```
effective_rate($/1M) = spend / (tokens / 1_000_000)
cheap_blended        = 12.714 / 1_878.78 = $0.00677 /1M
mid_rate (V4 Pro)    = 3.065 / 13.873   = $0.2209  /1M
counterfactual_cheap = 73.91 - 58.13 + 163.27M * 0.00677/1M = $16.88  (-77.2 %)
counterfactual_mid   = 73.91 - 58.13 + 163.27M * 0.2209/1M  = $51.85  (-29.8 %)
floor_all_cheap      = 2_055.92M * 0.00677/1M               = $13.91  (-81.2 %)
```
*Sources: `finel_prozese_plaung/chat_handoff/finops_pdf_extract_2026-12-16.md`;
`docs/reference/finops/ledger.md`; `finops/reference/model-routing-recommendations.md`;
`openrouter_usage_analysis.md` (earlier cut). Computation: `/tmp/finops_calc.py` (stdlib).*


