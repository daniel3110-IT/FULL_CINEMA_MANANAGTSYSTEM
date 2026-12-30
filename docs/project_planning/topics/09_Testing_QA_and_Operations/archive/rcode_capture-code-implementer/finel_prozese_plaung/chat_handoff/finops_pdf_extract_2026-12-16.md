# FinOps PDF Extract — OpenRouter usage (Phase 0 appendix)

> Extracted: 16.12.2026 from the two PDFs in `~/Downloads/`
> (`explorer_total_usage_2026-11-15_2026-12-15.pdf` + `(1).pdf`).
> Method: stdlib Python extractor (`/tmp/extract_pdf2.py` — uncompressed PDF 1.3,
> CID fonts decoded via ToUnicode CMaps); `pdftotext` is not installed on this host.
> Report header: **OpenRouter, generated 12/15/2026, 11:04 PM UTC — period 2026-11-15 → 2026-12-15**.

## 1. Usage by model (PDF 2 — spend, tokens, requests)

| Model | Spend ($) | Tokens | Requests | Effective $/1M tokens |
|---|---:|---:|---:|---:|
| Claude Opus 5.5 | 28.090 | 61,915,567 | 229 | 0.4537 |
| Qwen3.6 Plus | 25.430 | 94,435,119 | 346 | 0.2693 |
| Qwen4 35B A3B | 6.521 | 917,024,719 | 3,459 | 0.0071 |
| Qwen4 Max | 4.202 | 4,005,089 | 44 | 1.0492 |
| DeepSeek V4.1 Flash 1214 | 3.495 | 531,695,298 | 1,391 | 0.0066 |
| DeepSeek V4 Pro 0423 | 3.065 | 13,873,141 | 78 | 0.2209 |
| DeepSeek V4.1 Flash 1017 | 2.698 | 430,058,094 | 1,512 | 0.0063 |
| Claude Haiku 5.5 | 0.406 | 2,914,539 | 7 | 0.1393 |
| **TOTAL** | **73.91** | **2,055,921,566** | **7,066** | **0.0360 (blended)** |

## 2. Daily breakdown (PDF 1 — totals by day per model)

| Model | 12-11 | 12-12 | 12-13 | 12-14 | 12-15 | Sum |
|---|---:|---:|---:|---:|---:|---:|
| Claude Opus 5.5 | – | – | – | 28.09 | – | 28.09 |
| Qwen3.6 Plus | – | – | – | 15.27 | 10.16 | 25.43 |
| Qwen4 35B A3B | 0.64 | 1.64 | 3.70 | 0.55 | – | 6.52 |
| Qwen4 Max | – | – | – | 2.41 | 1.80 | 4.20 |
| DeepSeek V4.1 Flash 1017 | – | – | – | 1.55 | 1.15 | 2.70 |
| DeepSeek V4.1 Flash 1214 | – | – | – | – | 3.50 | 3.50 |
| DeepSeek V4 Pro 0423 | – | – | – | – | 3.06 | 3.06 |
| Claude Haiku 5.5 | – | 0.41 | – | – | – | 0.41 |
| **Day total** | **0.64** | **2.05** | **3.70** | **47.87** | **19.67** | **73.91** |

(Day totals = sum of the per-model day rows above; 12-14 + 12-15 carry **91 %** of all spend.)

## 3. Observations for Phase 02 (FinOps report)

1. **Escalation/frontier overspend:** Opus 5.5 (28.09) + Qwen3.6 Plus (25.43) + Qwen4 Max (4.20)
   + Haiku (0.41) = **58.13 $ = 78.6 % of spend on ~163.3 M tokens (7.9 % of tokens)**.
   DeepSeek Flash + Qwen4 35B processed **1.88 B tokens (91.4 %) for 15.78 $ (21.3 %)**.
2. **Ledger cross-check:** `docs/reference/finops/ledger.md` §2 effective rates match the measured values
   (Flash 1017: 0.0063 measured = 0.0063 ledger; V4 Pro 0.2187 ≈ 0.2209; Qwen3.6 Plus 0.2620 ≈ 0.2693;
   Qwen4 35B 0.0071 = 0.0071).
3. **Budget breach:** ledger cap $20.00 — actual spend $73.91 (3.7×). Ledger shows only $0.24 Phase 1
   tracked → usage ledger must be reconciled in Phase 02 (proposal: close period 1 with actuals,
   re-baseline cap, alert thresholds stay 50/80/100 %).
4. **Single-day incident:** 12-14 = 47.87 $ — includes both Opus ($28.09, 229 requests) and most of
   Qwen3.6 Plus ($15.27). 12-15 adds Qwen3.6 Plus (10.16) + 1214 Flash (3.50) + V4 Pro (3.06).
5. **Counterfactual (to be computed exactly in Phase 02):** routing the 163.3 M escalation tokens
   at cheap-tier rates (≈ $0.0063–0.0071/1M) ≈ $1.1 instead of $58.13 → total ≈ $16.9, i.e. **≈ 77 %
   savings**; mid-tier (≈ $0.22/1M) ≈ $36 → total ≈ $52 (≈ 30 % savings).
