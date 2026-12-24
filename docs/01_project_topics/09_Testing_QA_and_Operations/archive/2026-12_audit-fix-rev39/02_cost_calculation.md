# COST_CALCULATION — Phase 2 Implementation Budget (OpenRouter, December 2026)

> **Status:** Phase 1 deliverable. Scope = **Phase 2 execution only** (`PROJECT_MANAGEMENT_PLAN.md` §4).
> Phase 1 (this audit) and human time are **not** included.

## 1. Assumptions

| Parameter | Value | Source |
|---|---|---|
| Input tokens (base case) | **50 000 000** | client brief; reproduced bottom-up in `PROJECT_MANAGEMENT_PLAN.md` §4.4 (92 tasks) |
| Output tokens (base case) | **2 000 000** | same |
| Exchange rate | **1 USD = 0.93 EUR** | client brief |
| Price unit | USD per **1 M tokens** | OpenRouter convention |
| Price schema | December 2026 OpenRouter list prices **as supplied in the client brief** | see §1.1 |
| Excluded | VAT, OpenRouter credit-purchase fees, prompt-cache discounts (shown separately in §5), failed-request retries above the 10 % in the base case | — |

### 1.1 Price-source disclaimer

The per-token prices below are the **client-supplied December 2026 schema** and are used exactly as given. They could not be checked against the live OpenRouter catalogue during this audit. The model names in each class are **representative labels**: real list prices of individual models inside a class can differ significantly (for example, several "Top class" models list well below $15/$75). Before Phase 2 starts, re-read the prices from `https://openrouter.ai/models` or `GET https://openrouter.ai/api/v1/models` and replace the table in §2 if they changed.

**Formula:**

```
Cost_USD = (Input_tokens / 1e6) × Price_in  +  (Output_tokens / 1e6) × Price_out
Cost_EUR = Cost_USD × 0.93
Base case: Cost_USD = 50 × Price_in + 2 × Price_out
```

---

## 2. Scenario comparison — base case (50 M in / 2 M out)

| # | Scenario | Example models | Price in ($/1M) | Price out ($/1M) | Input cost ($) | Output cost ($) | **Total ($)** | **Total (€)** | × vs. Qwen low | × vs. Qwen high |
|:-:|---|---|---:|---:|---:|---:|---:|---:|---:|---:|
| 0a | **Actual planned — low** | Qwen4 35B A3B | 0.024 | 0.144 | 1.20 | 0.288 | **1.49** | **1.38** | 1.0 | 0.4 |
| 0b | **Actual planned — high** | Qwen4 35B A3B | 0.060 | 0.360 | 3.00 | 0.72 | **3.72** | **3.46** | 2.5 | 1.0 |
| 1 | Budget class | DeepSeek-V3 / Qwen3-Coder | 0.30 | 1.10 | 15.00 | 2.20 | **17.20** | **16.00** | 11.6 | 4.6 |
| 2 | Mid class | Gemma-3 / GLM-4 | 1.00 | 3.00 | 50.00 | 6.00 | **56.00** | **52.08** | 37.6 | 15.1 |
| 3 | Premium class | Claude Sonnet | 3.00 | 15.00 | 150.00 | 30.00 | **180.00** | **167.40** | 121.0 | 48.4 |
| 4 | Top class | Claude Opus / GPT-4.1 | 15.00 | 75.00 | 750.00 | 150.00 | **900.00** | **837.00** | 604.8 | 241.9 |

**Reconciliation with the client brief:**

| Scenario | Brief | Exact (this calc) | Note |
|---|---|---|---|
| Qwen4 35B A3B | ~$1.49–3.72 (≈ €1.40–3.50) | $1.488–3.720 (€1.384–3.460) | brief EUR values are rounded up; exact is **€1.38–3.46** |
| Budget | ~$17.20 (≈ €16) | $17.20 (€16.00) | ✔ |
| Mid | ~$56.00 (≈ €52) | $56.00 (€52.08) | ✔ |
| Premium | ~$180.00 (≈ €167) | $180.00 (€167.40) | ✔ |
| Top | ~$900.00 (≈ €835) | $900.00 (**€837.00**) | brief is €2.00 low (900 × 0.93 = 837.00) |

### 2.1 Cost structure insight

| Scenario | Input share of total | Output share of total |
|---|---:|---:|
| Qwen4 (low/high) | 80.6 % | 19.4 % |
| Budget | 87.2 % | 12.8 % |
| Mid | 89.3 % | 10.7 % |
| Premium | 83.3 % | 16.7 % |
| Top | 83.3 % | 16.7 % |

**In every class, more than 80 % of the cost is input tokens.** The biggest lever is therefore **context discipline** (small task cards, line-range file excerpts, prompt caching), not the output length. This is exactly why `PROJECT_MANAGEMENT_PLAN.md` §2 limits each card to ≤ 2 files and explicit line ranges.

---

## 3. Sensitivity — token volume (retries, context bloat)

Costs scale linearly with token volume. The factor applies to both input and output.

| Volume factor | Tokens (in / out) | Qwen4 low ($ / €) | Qwen4 high ($ / €) | Budget ($ / €) | Mid ($ / €) | Premium ($ / €) | Top ($ / €) |
|---:|---|---:|---:|---:|---:|---:|---:|
| 0.5× | 25 M / 1 M | 0.74 / 0.69 | 1.86 / 1.73 | 8.60 / 8.00 | 28.00 / 26.04 | 90.00 / 83.70 | 450.00 / 418.50 |
| **1.0×** | **50 M / 2 M** | **1.49 / 1.38** | **3.72 / 3.46** | **17.20 / 16.00** | **56.00 / 52.08** | **180.00 / 167.40** | **900.00 / 837.00** |
| 2.0× | 100 M / 4 M | 2.98 / 2.77 | 7.44 / 6.92 | 34.40 / 31.99 | 112.00 / 104.16 | 360.00 / 334.80 | 1 800.00 / 1 674.00 |
| 3.0× | 150 M / 6 M | 4.46 / 4.15 | 11.16 / 10.38 | 51.60 / 47.99 | 168.00 / 156.24 | 540.00 / 502.20 | 2 700.00 / 2 511.00 |

> Even the pessimistic 3× case with the planned model (≤ $11.16 / €10.38) stays below the 1× Budget-class cost. A 3× blow-up is realistic if small models loop on failing acceptance tests, so the escalation ladder (`PROJECT_MANAGEMENT_PLAN.md` §6.2) caps retries at 2 per class.

---

## 4. Dynamic model mixing via OpenRouter routing

### 4.1 Mixed-portfolio scenarios (token share per class, base case 50 M / 2 M)

Shares apply to input **and** output equally. Qwen4 is priced at both ends of its range.

| Mix | Qwen4 | Budget | Mid | Premium | Top | Total $ (Qwen low → high) | Total € (low → high) | Intended use |
|---|---:|---:|---:|---:|---:|---:|---:|---|
| **M-Lean** | 90 % | 10 % | — | — | — | **3.06 → 5.07** | **2.85 → 4.71** | only if every [VERIFY] is closed and cards are verbatim |
| **M-Recommended** | 85 % | 10 % | — | 5 % | — | **11.98 → 13.88** | **11.15 → 12.91** | default for this programme (Premium = security review of M5 + card rewrites) |
| M-Quality | 60 % | 20 % | 10 % | 10 % | — | 27.93 → 29.27 | 25.98 → 27.22 | if Phase 2 starts before G1 is complete |
| M-Safety-net | 80 % | 10 % | — | 8 % | 2 % | 35.31 → 37.10 | 32.84 → 34.50 | only for a production go-live review by a top model |

Per-class building blocks (base case, so every row can be re-checked):

| Class | 1 % of tokens = 0.5 M in + 0.02 M out costs |
|---|---:|
| Qwen4 low / high | $0.01488 / $0.0372 |
| Budget | $0.172 |
| Mid | $0.56 |
| Premium | $1.80 |
| Top | $9.00 |

Example: M-Quality (Qwen high) = 60 × 0.0372 + 20 × 0.172 + 10 × 0.56 + 10 × 1.80 = 2.232 + 3.44 + 5.60 + 18.00 = **$29.27**.

<details><summary>Calculation trace (M-Recommended, Qwen high)</summary>

```
Qwen4    in 42.5 M × 0.060 =  2.550   out 1.70 M × 0.360 = 0.612
Budget   in  5.0 M × 0.300 =  1.500   out 0.20 M × 1.100 = 0.220
Premium  in  2.5 M × 3.000 =  7.500   out 0.10 M × 15.00 = 1.500
Σ input 11.550  + Σ output 2.332  = 13.882 USD  → × 0.93 = 12.910 EUR
(Qwen low: 1.020 + 0.245 replaces 2.550 + 0.612 → 11.985 USD / 11.146 EUR)
```
</details>

**Takeaway:** 5 % of tokens on Premium costs **2.8–7.1× the whole 85 % Qwen4 share** ($9.00 vs. $1.26–3.16). Premium tokens must therefore go **only** to high-leverage work: card rewrites, security review, design decisions. They must never go into code generation loops.

### 4.2 Routing policy (task attribute → model class)

| Rule | Condition (from the task card) | Route | Expected token share |
|---|---|---|---:|
| RT-1 | Size S/M, verbatim snippet, ≤ 2 files (M1, M2, M3, M6, M7 cards) | **Qwen4 35B A3B** | ~85 % |
| RT-2 | 1st failure of RT-1 | Qwen4 again, with the error log + narrowed context | (inside RT-1) |
| RT-3 | 2nd failure, or card tagged **B** (LDIF, occ, compose networks, `LdapClient`, mail queue) | **Budget** (DeepSeek-V3 / Qwen3-Coder) | ~10 % |
| RT-4 | Security review (M5, T-205/206/210), card rewrite after RT-3 failure, milestone review sample | **Premium** (Claude Sonnet) | ~5 % |
| RT-5 | Mid class | **not routed by default**: its price ($1/$3) is 3.3× Budget with no clear quality step for this repo's task profile. Only use it if Budget fails a specific language/tool task | 0 % |
| RT-6 | Top class | **never in Phase 2**. Optional single go-live review (≤ 2 % tokens) | 0–2 % |

### 4.3 OpenRouter request templates

> Field names follow the public OpenRouter API (`models` fallback array, `provider` preferences). **[VERIFY]** model slugs and fields against the current API docs before use. The `qwen/…` slug below is a placeholder for the planned model.

**Default Phase 2 call (RT-1 with automatic fallback to RT-3):**

```json
{
  "models": ["qwen/qwen4-35b-a3b", "deepseek/deepseek-chat", "qwen/qwen3-coder"],
  "provider": {
    "sort": "price",
    "allow_fallbacks": true,
    "max_price": { "prompt": 0.30, "completion": 1.10 }
  },
  "temperature": 0.1,
  "max_tokens": 4000,
  "messages": [
    { "role": "system", "content": "<Conventions block — PROJECT_MANAGEMENT_PLAN.md §2.2>" },
    { "role": "user",   "content": "<Task card + listed file excerpts only>" }
  ]
}
```

**Review call (RT-4), never with fallback to a cheaper model:**

```json
{
  "model": "anthropic/claude-sonnet",
  "provider": { "allow_fallbacks": false },
  "temperature": 0,
  "max_tokens": 3000,
  "messages": [
    { "role": "system", "content": "Review the diff against the card and AUDIT_FIX_PLAN.md §5.2 / §6. Output: PASS or a numbered defect list." },
    { "role": "user",   "content": "<card> + <unified diff> + <acceptance output>" }
  ]
}
```

### 4.4 Orchestrator logic (pseudo-code, runs on the developer host)

```python
ROUTES = {
    "Q": ["qwen/qwen4-35b-a3b"],
    "B": ["deepseek/deepseek-chat", "qwen/qwen3-coder"],
    "P": ["anthropic/claude-sonnet"],
}
BUDGET_EUR = {"total": 15.00, "P": 10.00}       # hard caps for M-Recommended (+ ~15 % reserve)
EUR_PER_USD = 0.93

MAX_P_REWRITES = 3                                 # PROJECT_MANAGEMENT_PLAN.md §6.2 hard stop

def run_card(card, ledger, rewrites: int = 0):
    ladder = ["Q", "Q", "B"] if card.model == "Q" else ["B", "B"]
    for attempt, cls in enumerate(ladder, start=1):
        if ledger.eur_total() >= BUDGET_EUR["total"]:
            return halt("budget exhausted → human decision")
        resp = openrouter_chat(models=ROUTES[cls], card=card,
                               extra_context=card.last_error if attempt > 1 else None)
        ledger.add(cls, resp.usage.prompt_tokens, resp.usage.completion_tokens, resp.cost_usd)
        apply_diff(resp.diff, allowed_files=card.files, max_lines=150 if cls == "Q" else 400)
        ok, log = run_acceptance(card.acceptance)          # + php -l / bash -n / code_audit.py
        if ok:
            return commit(f"rev39({card.id}): {card.title}")
        card.last_error = log[-4000:]                      # keep the retry context small
        git_restore(card.files)
    if rewrites < MAX_P_REWRITES and ledger.eur_class("P") < BUDGET_EUR["P"]:
        card = rewrite_card_with("P", card)                # P rewrites the CARD, not the code
        return run_card(card, ledger, rewrites + 1)
    return halt("escalation exhausted → human decision")
```

Ledger source of truth: the `usage` object returned per request plus the OpenRouter activity export. Reconcile weekly against §5.

---

## 5. Efficiency levers (ordered by savings)

| # | Lever | Mechanism | Effect on the 50 M input |
|:-:|---|---|---|
| E-1 | **Line-range context** | cards list `path:from-to`; never whole files (`cinehausdb.sql` alone is thousands of lines) | −30 … −50 % |
| E-2 | **Stable prompt prefix** | conventions block (§2.2 PM plan) + repo map always identical and first → provider-side prompt caching where the routed provider supports it **[VERIFY per provider]** | cached input is billed at a provider-specific discount; budget only after measuring |
| E-3 | **One task = one session** | no long-running agent chat; a fresh context per card stops history growth | −20 % |
| E-4 | **Short retry context** | retry gets the last 4 k chars of the error log, not the full transcript | −10 % on failed tasks |
| E-5 | **Deterministic acceptance** | copy-paste commands → fewer "is it done?" turns | −5 … −10 % |
| E-6 | **No Premium in loops** | Premium only for reviews and card rewrites (RT-4) | protects the € cap |
| E-7 | **Batch mechanical tasks** | T-404 (permission map) and T-701 (doc drift) as uniform cards → identical prefix | improves cache hits |

> Cache discounts are deliberately **not** included in §2–§4. Treat the base case as an upper bound for the given token volume.

---

## 6. Budget recommendation & controls

| Item | Value (EUR) | Basis |
|---|---:|---|
| Planned spend (M-Recommended, Qwen high end) | **12.91** | §4.1 |
| Contingency (+ 15 %) | 1.94 | retries / re-plans |
| **Approved Phase 2 cap** | **≈ 15.00** | orchestrator hard cap `BUDGET_EUR["total"]` |
| Of which Premium sub-cap | 10.00 | `BUDGET_EUR["P"]` |
| Pure-Qwen4 floor (theoretical) | 1.38 – 3.46 | §2 scenario 0 |
| Cost avoided vs. all-Premium | 167.40 − 12.91 = **154.49** | §2 vs. §4.1 |
| Cost avoided vs. all-Top | 837.00 − 12.91 = **824.09** | §2 vs. §4.1 |

**Control points**

1. Set an OpenRouter **key-level credit limit** equal to the cap (≈ $16.13 = €15.00 / 0.93) on a dedicated API key for Phase 2.
2. Weekly reconciliation: ledger € vs. milestone progress. More than 30 % of the cap consumed before M3 is done ⇒ stop and re-plan the cards (context is too large).
3. Per-milestone soft budget (input-share weighted, from `PROJECT_MANAGEMENT_PLAN.md` §4.4):

| Milestone | Input share | Soft budget (€) of the 15.00 cap |
|---|---:|---:|
| M1 | 5 % | 0.75 |
| M2 | 9 % | 1.35 |
| M3 | 12 % | 1.80 |
| M4 | 12.6 % | 1.89 |
| M5 | 19.8 % | 2.97 |
| M6 | 22.8 % | 3.42 |
| M7 | 10.8 % | 1.62 |
| Reviews / escalations | 8 % | 1.20 |
| **Σ** | **100 %** | **15.00** |

---

## 7. Summary

- **Base case 50 M / 2 M:** Qwen4 35B A3B costs **$1.49–3.72 (€1.38–3.46)**. That is **4.6–11.6× cheaper than Budget**, **48–121× cheaper than Premium** and **242–605× cheaper than Top class**.
- **Over 80 % of the cost is input tokens** in every class, so context discipline beats model choice as a lever.
- **Recommended:** route dynamically (85 % Qwen4 / 10 % Budget / 5 % Premium review) at **€11.15–12.91**, capped at **€15.00**. Never route Top class into Phase 2 code generation.
- **Price caveat:** all prices are the client-supplied December 2026 schema; re-validate against the live OpenRouter catalogue before spending (§1.1).

