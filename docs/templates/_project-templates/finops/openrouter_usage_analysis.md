# OpenRouter Usage & Spend Analysis (2026-11-15 to 2026-12-15)

**Account:** Daniel Buschmann (`d.buschmann3110@gmail.com`)  
**Reporting Period:** November 15, 2026 – December 15, 2026 (Active usage concentrated between December 11 and December 15, 2026)  
**Dashboard Snapshot:** $66.89 (Last 7 Days) | $45.46 Credits used this month | $0.00 BYOK | 5-day active streak

---

## 1. Executive Summary

Between December 11 and December 15, 2026, a total of **5,571 API requests** were processed across **7 distinct language models**, consuming **1,512,936,032 total tokens** (1,506,905,246 prompt tokens and 6,030,786 completion tokens) for a total expenditure of **$66.90** (displayed as $66.89 in the 7-day dashboard summary due to rounding).

### Key Takeaways
* **Cost Concentration:** Two models—**Claude Opus 5.5** ($28.09) and **Qwen3.6 Plus** ($24.24)—account for **78.22% ($52.33)** of total spending, despite representing only **9.75% (543)** of total requests.
* **Volume Drivers:** **Qwen4 35B A3B** (3,459 requests; 917.02M tokens) and **DeepSeek V4.1 Flash 1017** (1,500 requests; 424.16M tokens) handle **89.01%** of all requests and **88.65%** of all tokens, yet cost only **$9.19 combined (13.74% of spend)**.
* **Prompt-Heavy Workload:** **99.60%** of all tokens processed were prompt (input) tokens, indicating large-context workflows (such as document analysis, RAG, or long-context coding sessions) with relatively short outputs (~1,083 completion tokens per request on average).
* **Peak Activity Days:** Usage surged on **December 14** ($37.86 across 1,672 requests) and **December 15** ($26.11 across 761 requests), accounting for **95.62%** of total spend.

---

## 2. Overall Model Performance & Cost Breakdown

The table below consolidates spend, request volume, prompt tokens, completion tokens, and unit economics across all seven models used during the period.

| Model | Provider | Spend ($) | Share of Spend | Requests | Prompt Tokens | Completion Tokens | Total Tokens | Avg Cost / Req | Effective Cost / 1M Tokens |
| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| **Claude Opus 5.5** | Anthropic | $28.09 | 41.99% | 229 | 61,419,709 | 495,858 | 61,915,567 | $0.1227 | $0.4537 |
| **Qwen3.6 Plus** | Qwen | $24.24 | 36.23% | 314 | 92,299,517 | 219,740 | 92,519,257 | $0.0772 | $0.2620 |
| **Qwen4 35B A3B** | Qwen | $6.52 | 9.75% | 3,459 | 913,336,200 | 3,688,519 | 917,024,719 | $0.0019 | $0.0071 |
| **DeepSeek V4.1 Flash 1017** | DeepSeek | $2.67 | 3.99% | 1,500 | 422,614,110 | 1,542,094 | 424,156,204 | $0.0018 | $0.0063 |
| **DeepSeek V4 Pro 0423** | DeepSeek | $2.56 | 3.83% | 48 | 11,647,562 | 56,447 | 11,704,009 | $0.0533 | $0.2187 |
| **Qwen4 Max** | Qwen | $2.41 | 3.60% | 14 | 1,680,910 | 20,827 | 1,701,737 | $0.1721 | $1.4162 |
| **Claude Haiku 5.5** | Anthropic | $0.41 | 0.61% | 7 | 2,907,238 | 7,301 | 2,914,539 | $0.0586 | $0.1407 |
| **TOTAL** | — | **$66.90** | **100.00%** | **5,571** | **1,506,905,246** | **6,030,786** | **1,512,936,032** | **$0.0120** | **$0.0442** |

*Note: Completion tokens are derived as `Total Tokens - Prompt Tokens`. Minor cent discrepancies ($66.89 vs. $66.90) reflect OpenRouter's per-model rounding.*

---

## 3. Daily Usage & Spend Breakdown

All recorded activity occurred over a **5-day streak** from **December 11 to December 15, 2026** (no prior usage between November 15 and December 10).

### Daily Summary Table

| Date | Active Models | Requests | Prompt Tokens | Completion Tokens | Total Tokens | Daily Spend ($) | Share of Spend |
| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: |
| **2026-12-11** | Qwen4 35B A3B | 184 | 55,725,410 | 299,838 | 56,025,248 | $0.41 | 0.61% |
| **2026-12-12** | Qwen4 35B A3B, Claude Haiku 5.5 | 1,562 | 386,177,200 | 1,329,736 | 387,506,936 | $2.28 | 3.41% |
| **2026-12-13** | Qwen4 35B A3B | 1,555 | 406,896,240 | 1,804,548 | 408,700,788 | $2.47 | 3.69% |
| **2026-12-14** | Claude Opus 5.5, Qwen4 Max, Qwen3.6 Plus, Qwen4 35B A3B, DeepSeek V4.1 Flash 1017 | 1,672 | 432,757,063 | 1,846,462 | 434,603,525 | $37.86 | 56.59% |
| **2026-12-15** | Qwen3.6 Plus, DeepSeek V4 Pro 0423, DeepSeek V4.1 Flash 1017 | 761 | 225,349,333 | 750,202 | 226,099,535 | $26.11 | 39.03% |
| **TOTAL** | **7 Models** | **5,571** | **1,506,905,246** | **6,030,786** | **1,512,936,032** | **$66.90** | **100.00%** |

---

## 4. Granular Model-by-Model Daily Breakdown

### 4.1 Claude Opus 5.5
* **Role:** Highest total spend ($28.09; 41.99% of budget), used exclusively on December 14.
* **Workload Profile:** 229 requests averaging ~268.2K prompt tokens and ~2,165 completion tokens per request.

| Date | Requests | Prompt Tokens | Completion Tokens | Total Tokens | Spend ($) |
| :--- | ---: | ---: | ---: | ---: | ---: |
| 2026-12-14 | 229 | 61,419,709 | 495,858 | 61,915,567 | $28.09 |
| **Subtotal** | **229** | **61,419,709** | **495,858** | **61,915,567** | **$28.09** |

### 4.2 Qwen3.6 Plus
* **Role:** Second-highest spend ($24.24; 36.23% of budget), ramped up heavily on December 15 ($22.42).
* **Workload Profile:** 314 requests averaging ~293.9K prompt tokens and ~700 completion tokens per request.

| Date | Requests | Prompt Tokens | Completion Tokens | Total Tokens | Spend ($) |
| :--- | ---: | ---: | ---: | ---: | ---: |
| 2026-12-14 | 84 | 12,793,210 | 83,427 | 12,876,637 | $1.82 |
| 2026-12-15 | 230 | 79,506,307 | 136,313 | 79,642,620 | $22.42 |
| **Subtotal** | **314** | **92,299,517** | **219,740** | **92,519,257** | **$24.24** |

### 4.3 Qwen4 35B A3B
* **Role:** Primary high-volume, low-cost workhorse ($6.52; 9.75% of budget), handling 62.09% of all requests and 60.61% of all tokens.
* **Workload Profile:** 3,459 requests averaging ~264.0K prompt tokens and ~1,066 completion tokens per request at just ~$0.0071 per 1M tokens.

| Date | Requests | Prompt Tokens | Completion Tokens | Total Tokens | Spend ($) |
| :--- | ---: | ---: | ---: | ---: | ---: |
| 2026-12-11 | 184 | 55,725,410 | 299,838 | 56,025,248 | $0.41 |
| 2026-12-12 | 1,555 | 383,269,962 | 1,322,435 | 384,592,397 | $1.87 |
| 2026-12-13 | 1,555 | 406,896,240 | 1,804,548 | 408,700,788 | $2.47 |
| 2026-12-14 | 165 | 67,444,588 | 261,698 | 67,706,286 | $1.78 |
| **Subtotal** | **3,459** | **913,336,200** | **3,688,519** | **917,024,719** | **$6.52** |

### 4.4 DeepSeek V4.1 Flash 1017
* **Role:** Secondary high-volume efficiency model ($2.67; 3.99% of budget), replacing Qwen4 35B A3B for bulk traffic on December 14–15.
* **Workload Profile:** 1,500 requests averaging ~281.7K prompt tokens and ~1,028 completion tokens per request at ~$0.0063 per 1M tokens.

| Date | Requests | Prompt Tokens | Completion Tokens | Total Tokens | Spend ($) |
| :--- | ---: | ---: | ---: | ---: | ---: |
| 2026-12-14 | 1,017 | 288,418,556 | 965,769 | 289,384,325 | $1.55 |
| 2026-12-15 | 483 | 134,195,554 | 576,325 | 134,771,879 | $1.13 |
| **Subtotal** | **1,500** | **422,614,110** | **1,542,094** | **424,156,204** | **$2.67** |

### 4.5 DeepSeek V4 Pro 0423
* **Role:** Targeted reasoning/complex task model ($2.56; 3.83% of budget) used on December 15.
* **Workload Profile:** 48 requests averaging ~242.7K prompt tokens and ~1,176 completion tokens per request.

| Date | Requests | Prompt Tokens | Completion Tokens | Total Tokens | Spend ($) |
| :--- | ---: | ---: | ---: | ---: | ---: |
| 2026-12-15 | 48 | 11,647,562 | 56,447 | 11,704,009 | $2.56 |
| **Subtotal** | **48** | **11,647,562** | **56,447** | **11,704,009** | **$2.56** |

### 4.6 Qwen4 Max
* **Role:** Highest per-token cost model ($1.4162 / 1M tokens), used for 14 specialized requests on December 14 ($2.41; 3.60% of budget).
* **Workload Profile:** 14 requests averaging ~120.1K prompt tokens and ~1,488 completion tokens per request.

| Date | Requests | Prompt Tokens | Completion Tokens | Total Tokens | Spend ($) |
| :--- | ---: | ---: | ---: | ---: | ---: |
| 2026-12-14 | 14 | 1,680,910 | 20,827 | 1,701,737 | $2.41 |
| **Subtotal** | **14** | **1,680,910** | **20,827** | **1,701,737** | **$2.41** |

### 4.7 Claude Haiku 5.5
* **Role:** Light testing/evaluation usage on December 12 ($0.41; 0.61% of budget).
* **Workload Profile:** 7 requests averaging ~415.3K prompt tokens and ~1,043 completion tokens per request.

| Date | Requests | Prompt Tokens | Completion Tokens | Total Tokens | Spend ($) |
| :--- | ---: | ---: | ---: | ---: | ---: |
| 2026-12-12 | 7 | 2,907,238 | 7,301 | 2,914,539 | $0.41 |
| **Subtotal** | **7** | **2,907,238** | **7,301** | **2,914,539** | **$0.41** |

---

## 5. Key Efficiency & Optimization Insights

1. **Massive Context-to-Output Ratio (250:1):** Across all models, every 1 completion token required ~250 prompt tokens. Ensuring **prompt caching** is enabled—especially on Anthropic (**Claude Opus 5.5**) and **Qwen3.6 Plus**—can reduce input costs by 50% to 90% on repeated context prefixes.
2. **Tiered Routing Effectiveness:** Routing 89% of high-volume automated tasks to **Qwen4 35B A3B** ($0.0071/1M tokens) and **DeepSeek V4.1 Flash 1017** ($0.0063/1M tokens) saved significant budget compared to running those 1.34 billion tokens through frontier models (which would have cost ~$350–$600+).
3. **Frontier Spend Spike (Dec 14–15):** While **Claude Opus 5.5** ($0.4537/1M effective) and **Qwen3.6 Plus** ($0.2620/1M effective) deliver strong reasoning capabilities, reserving them strictly for final synthesis or complex decision steps—while keeping iterative steps on Flash/35B models—will keep daily spend predictable.
