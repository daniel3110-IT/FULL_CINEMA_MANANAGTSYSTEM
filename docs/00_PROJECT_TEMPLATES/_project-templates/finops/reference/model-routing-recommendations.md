# OpenRouter Cost-Efficiency Recommendations (Without Anthropic – Focus: Qwen, DeepSeek, Zhipu/GLM, NVIDIA, Google & Meta)

Optimized model selection based on cross-referencing your OpenRouter usage data (Dec. 11–15, 2026) and current market list prices (as of December 2026). **All Anthropic models have been completely removed** and replaced with cost-efficient open-weight as well as Google/NVIDIA/Meta models.

---

## 1. Design (UI/UX, Frontend, CSS, Screenshots)

| Task Type / Role | Recommended Model | List Price (Input / Output) | Effective Price with Cache (approx.) | Why This Model Is Most Efficient |
| :--- | :--- | :--- | :--- | :--- |
| **Low-Cost Implementation** (CSS, Tailwind, SVG, UI tweaks) | `qwen/qwen4-35b-a3b` | $0.029 / $0.175 | **~$0.007 / 1M** | Absolute price-performance winner from the PDF report (multimodal + extremely cheap). |
| **Screenshot-to-Code & Layout Check** | `nvidia/nemotron-3.5-super-vl` | $0.06 / $0.35 | **~$0.015 / 1M** | Specialized vision model that replaces expensive models for visual checks. |
| **Free UI Sub-Agent** | `nvidia/nemotron-3-nano-omni` | **$0.00 / $0.00** | **$0.00 / 1M** | Completely free for fast visual regression checks (text/image/video). |
| **Complex Design Planning & Audit** | `google/gemini-3.8-flash` or `qwen/qwen3.6-plus` | $0.82 / $4.13 *(Qwen: $0.325 / $1.95)* | **~$0.08–$0.15 / 1M** | Ideal for Figma exports, design system audits & frontend architecture planning. |
| **Highly Complex UI Systems & Video Audits** *(Rare / Frontier)* | `qwen/qwen4-max` or `google/gemini-4-carbon` | $1.425 / $4.275 *(Gemini: $4 / $20)* | **~$0.25–$0.45 / 1M** | `Qwen4 Max` (74% Vibe Code Bench) as an affordable top planner; `Gemini 4 Carbon` for holistic video/UX audits. |

---

## 2. Code (Development, Refactoring, Bug Fixes, Audits)

| Task Type / Role                                                     | Recommended Model                             | List Price (Input / Output)            | Effective Price with Cache (approx.) | Why This Model Is Most Efficient                                                                                             |
| :------------------------------------------------------------------- | :-------------------------------------------- | :------------------------------------- | :----------------------------------- | :---------------------------------------------------------------------------------------------------------------------------- |
| **Daily Coding & Bug Fixes** (Primary Model)                         | `deepseek/deepseek-v4.1-flash-1214`           | $0.018 / $0.45                         | **~$0.005 / 1M**                     | Cheapest model in the PDF report; handles 90% of daily coding work.                                                           |
| **Fast Code Checks, TDD & Sub-Agent**                                | `z-ai/glm-5.3` or `qwen/qwen3.8-27b`        | $0.07 / $1.40 *(Qwen: $0.06 / $1.96)*  | **~$0.015 / 1M**                     | Completely replaces `Claude Haiku 5.5`: extremely strong for TDD loops & large code contexts (1M).                            |
| **Deep Refactoring & Security Audit**                                | `deepseek/deepseek-v4-pro`                    | $0.90 / $1.50                          | **~$0.15 / 1M**                      | Strong reasoning for database schemas & security – extremely cheap output ($1.50).                                            |
| **Architecture Planning** (Standard Starting Plan)                   | `z-ai/glm-5.4` or `nvidia/nemotron-3-ultra` | $1.20 / $4.00 *(Ultra: $0.25 / $2.00)* | **~$0.05–$0.20 / 1M**                | Fast flagship reasoning (`GLM-5.4` at 196 tok/s) for clean software architecture.                                             |
| **Critical Core Migrations & Deep Security** *(Rare / Frontier)*     | `qwen/qwen4-max` or `meta/muse-wonder`      | $1.425 / $4.275 *(Meta: $4 / $20)*     | **~$0.25–$0.45 / 1M**                | `Qwen4 Max` (Terminal-Bench 49.5%) as an extremely affordable top model; `Muse Wonder` (53.5%) for massive multi-file refactorings. |

---

## 3. Infrastructure & Automation (Docker, Proxmox, Ansible, Terraform, Bash)

| Task Type / Role | Recommended Model | List Price (Input / Output) | Effective Price with Cache (approx.) | Why This Model Is Most Efficient |
| :--- | :--- | :--- | :--- | :--- |
| **Scripts & Log Analysis** (Python, Bash, Syslog) | `deepseek/deepseek-v4.1-flash-1214` | $0.018 / $0.45 | **~$0.005 / 1M** | Unbeatably cheap for large log files (1M context) and automation. |
| **YAML, HCL, CIS Checks & Config Files** | `z-ai/glm-5.3` or `qwen/qwen-3-coder` | $0.07 / $1.40 *(Qwen: $0.32 / $1.28)* | **~$0.015–$0.05 / 1M** | Replaces `Claude Haiku 5.5`: `GLM-5.3` for compliance/YAML checks, `Qwen-3-Coder` for Python/Bash automation. |
| **Terraform & Network Check** (Proxmox/VLAN) | `deepseek/deepseek-v4-pro` | $0.90 / $1.50 | **~$0.15 / 1M** | Reliably checks Terraform state, Proxmox networks & playbook idempotency for logic errors. |
| **Critical Infra Architecture** (K8s / Cluster / HA) | `nvidia/nemotron-3-ultra` or `z-ai/glm-5.4` | $0.25 / $2.00 *(GLM: $1.20 / $4.00)* | **~$0.05–$0.20 / 1M** | Replaces `Claude Sonnet 5.5`: `Nemotron-3-Ultra` (550B) is extremely strong at Linux kernel, K8s & HA – for only $0.25 input. |
| **Multi-Cluster Rollouts, DR & Zero-Trust** *(Rare / Frontier)* | `qwen/qwen4-max` or `meta/muse-wonder` | $1.425 / $4.275 *(Meta: $4 / $20)* | **~$0.25–$0.45 / 1M** | `Qwen4 Max` (AutomationBench 72.6%) as a cost-effective all-rounder; `Muse Wonder` (53.5% Terminal-Bench) for critical rollouts. |

---

## Golden Rule for Everyday Use (85 / 12 / 3 Distribution Without Anthropic)

* **85% Everyday Tasks (Workers):** `deepseek/deepseek-v4.1-flash-1214` (Code/Infra), `qwen/qwen4-35b-a3b` (Design), and `z-ai/glm-5.3` (Configs/TDD).
* **12% Planning & Audits (Medium):** `deepseek/deepseek-v4-pro`, `nvidia/nemotron-3-ultra`, or `z-ai/glm-5.4`.
* **3% Highly Complex Edge Cases (Frontier):** Primarily `qwen/qwen4-max` ($1.425 / $4.275 – extremely strong at a very low price) and only in absolute special cases `meta/muse-wonder` or `google/gemini-4-carbon`.
