# Comprehensive OpenRouter API Cost and Performance Analysis (As of December 2026)

This report provides a detailed, data-driven evaluation of current OpenRouter API models and their token prices (Input / Output per 1 million tokens in USD) for the nine requested providers: **DeepSeek, NVIDIA, Baidu, Google, OpenAI, Meta, Alibaba (Qwen), Zhipu (Z.ai / GLM), and Anthropic**.

Based on current OpenRouter market data (December 2026), the models have been categorized into three price tiers (**Cheap / Budget**, **Medium / Balanced**, **Expensive / Frontier**) and specifically evaluated across three technical domains: **Design**, **Code**, and **Infrastructure & Automation**.

---

## General Notes on the OpenRouter Pricing Structure (December 2026)
* **List Price vs. Routing:** OpenRouter passes through the providers' list prices without any token markup (only a platform fee applies when topping up credits: 5.5% Standard / 8% Business).
* **Open-Weight Advantage:** For open-weight models (e.g., DeepSeek, Qwen, GLM, Nemotron, Llama), OpenRouter automatically routes requests through the cheapest available inference provider (e.g., DeepInfra, Wafer, Fireworks, Baseten), often reducing effective costs by 40% to 80% compared to official vendor endpoints.
* **Prompt Caching:** For iterative audits, large codebases, and IaC (Infrastructure-as-Code) repositories, cache reads reduce input costs by **80% to 95%** across almost all models (often down to $0.001 – $0.20 / 1M tokens).

---

## 1. Domain: Design (UI/UX, System Design, Visual & Structural Architecture Planning)

For design audits, wireframe analyses, design system improvements, and frontend architectures, **multimodality (vision capabilities)**, a large context window for design tokens/style guides, and spatial/structural understanding are decisive.

| Provider      | Model                               | Tier      | Model Type                 | Context | Price (Input / Output per 1M Tokens) | Strength in Audit & Planning (Design)                                                                                                    |
| :------------ | :---------------------------------- | :-------- | :------------------------- | :------ | :----------------------------------- | :--------------------------------------------------------------------------------------------------------------------------------------- |
| **DeepSeek**  | `deepseek/deepseek-v4.1-flash-1214` | Cheap     | MoE / Fast                 | 1.0M    | $0.018 / $0.45                       | Extremely cost-efficient for structured design token audits (JSON/CSS variables) and accessibility checks (WCAG) in code.                |
| **DeepSeek**  | `deepseek/deepseek-v4-pro`          | Medium    | Reasoning / MoE            | 1.0M    | $0.90 / $1.50                        | Very strong at logical consistency checks of complex component hierarchies and state transitions in UI architectures.                    |
| **NVIDIA**    | `nvidia/nemotron-3-nano-omni`       | Cheap     | Multimodal MoE (30B-A3B)   | 256K    | Free ($0.00 / $0.00)                 | Accepts text, image, video, and audio; ideal as a free sub-agent for rapid visual UI regression checks.                                  |
| **NVIDIA**    | `nvidia/nemotron-3.5-super-vl`      | Cheap     | Vision-Language (VL)       | 1.0M    | $0.06 / $0.35                        | Outstanding price-performance ratio for screenshot-to-code audits, layout analyses, and design system documentation.                     |
| **NVIDIA**    | `nvidia/nemotron-3-ultra`           | Medium    | Frontier Reasoning (550B)  | 262K    | $0.25 / $2.00                        | Strong analytical planning for complex, data-intensive dashboards and UX workflow optimizations.                                         |
| **Baidu**     | `baidu/ernie-5.5-flash-preview`     | Cheap     | Multimodal MoE (280B-A14B) | 1.0M    | $0.28 / $1.13 *(Free tier avail.)*   | High generation speed (>200 tok/s) for rapid prototyping of design specifications and information architecture.                          |
| **Baidu**     | `baidu/ernie-light-dt-1.0`          | Medium    | Sparse Attention           | 1.0M    | $1.13 / $3.94                        | Thanks to Baidu Sparse Attention (BSA), ideal for massive design system documentation without high KV-cache overhead.                    |
| **Google**    | `google/gemini-3.8-flash`           | Medium    | Multimodal / Fast          | 1.05M   | $0.82 / $4.13                        | One of the best models for multimodal UI/UX audits (screenshots, Figma exports, video walkthroughs) at high speed.                       |
| **Google**    | `google/gemini-4-hydrogen`          | Medium    | Multimodal / Balanced      | 1.05M   | $1.50 / $7.50                        | Excellent spatial understanding; ideal for layout critique, responsive grid planning, and interactive prototype generation.              |
| **Google**    | `google/gemini-4-carbon`            | Expensive | Multimodal Frontier        | 1.05M   | $4.00 / $20.00                       | Top-tier for holistic product design audits (combines user flow videos, design specs, and frontend code in a single context).            |
| **OpenAI**    | `openai/gpt-6-luna-pro`             | Cheap     | Lightweight Multimodal     | 1.05M   | $0.11 / $0.53                        | Very affordable entry-level model for UX copywriting, microcopy audits, and simple component specifications.                             |
| **OpenAI**    | `openai/gpt-6.1-terra`              | Medium    | Balanced Multimodal        | 1.05M   | $1.00 / $5.00                        | Reliable architecture planning for design systems and consistent translation of design guidelines into React/Tailwind structures.        |
| **OpenAI**    | `openai/gpt-6.3-astra`              | Expensive | Frontier Reasoning         | 1.05M   | $8.00 / $40.00                       | Maximum precision for highly complex UX architectures, design system migrations, and deep usability analyses.                            |
| **Meta**      | `meta-llama/llama-4-maverick`       | Cheap     | Multimodal Open-Weight     | 524K    | $0.35 / $1.00                        | Solid baseline evaluation of web layouts, UI components, and data visualizations at an extremely low price.                            |
| **Meta**      | `meta/muse-spark-1.2`               | Medium    | Multimodal Reasoning       | 1.05M   | $1.25 / $4.25                        | Strong visual reasoning (MMMU-Pro >80%) for detailed design reviews and UI inconsistency detection.                                      |
| **Meta**      | `meta/muse-wonder`                  | Expensive | Agentic Frontier           | 1.05M   | $4.00 / $20.00                       | Trained on "Active Focus"; ideal for multi-step design-to-implementation pipelines across many UI components.                            |
| **Alibaba**   | `qwen/qwen4-35b-a3b`                | Cheap     | Multimodal MoE (35B-A3B)   | 1.05M   | $0.029 / $0.175                      | Extremely cheap multimodal model with configurable reasoning for quick UI checks and CSS/SVG generation.                                 |
| **Alibaba**   | `qwen/qwen3.6-plus`                 | Medium    | Multimodal / Hybrid        | 1.0M    | $0.325 / $1.95                       | Very well-balanced for frontend architecture planning, design token mapping, and accessible component development.                       |
| **Alibaba**   | `qwen/qwen4-max`                    | Medium    | Flagship Multimodal        | 1.0M    | $1.425 / $4.275                      | Strong on "Vibe Code Bench" (74%); outstandingly suited for translating visual design ideas directly into high-quality UI architectures.  |
| **Zhipu**     | `z-ai/glm-5.3`                      | Cheap     | Reasoning / Hybrid         | 1.0M    | $0.07 / $1.40                        | Very cost-effective for structured design system audits and automated style guide validation.                                            |
| **Zhipu**     | `z-ai/glm-5.4`                      | Medium    | Flagship Reasoning         | 1.05M   | $1.20 / $4.00                        | High speed (196 tok/s) and strong structuring capability for complex information architectures.                                          |
| **Anthropic** | `anthropic/claude-haiku-5.5`        | Cheap     | Fast / Vision              | 1.0M    | $0.10 / $0.50                        | Lightning-fast for UI component reviews, Tailwind class optimization, and design system documentation.                                  |
| **Anthropic** | `anthropic/claude-sonnet-5.5`       | Medium    | Balanced Frontier          | 1.0M    | $2.00 / $10.00                       | The gold standard for design-to-code implementation; nails aesthetic proportions, typography, and UX details with extreme precision.     |
| **Anthropic** | `anthropic/claude-fable-5.2`        | Expensive | Top-Tier Frontier          | 1.0M    | $8.00 / $40.00                       | Unmatched for holistic UX/UI audits, complex design system architectures, and flawless frontend implementation.                          |

---

## 2. Domain: Code (Audit, Analysis, Refactoring, Architecture Planning & Implementation)

For software audits (security, performance, clean code), multi-file refactoring, and complex implementations, **coding benchmarks (Terminal-Bench, FrontierCode, SWE-bench)**, **low hallucination rates**, and **agentic tool-calling** are decisive.

| Provider | Model | Tier | Model Type | Context | Price (Input / Output per 1M Tokens) | Strength in Audit & Planning (Code) |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **DeepSeek** | `deepseek/deepseek-v4.1-flash-1214` | Cheap | MoE / Coding-Optimized | 1.0M | $0.018 / $0.45 | Most-used coding model on OpenRouter; ideal for high-frequency CI/CD code reviews, unit tests, and bug fixes. |
| **DeepSeek** | `deepseek/deepseek-v4-pro` | Medium | Deep Reasoning MoE | 1.0M | $0.90 / $1.50 | Excellent price-performance ratio for deep security audits, database schema analyses, and refactoring plans. |
| **NVIDIA** | `nvidia/nemotron-3.5-lightning` | Cheap | Fast Reasoning | 262K | $0.074 / $0.21 | Extremely low price and high speed for static code analyses, linting rules, and boilerplate generation. |
| **NVIDIA** | `nvidia/nemotron-3-ultra` | Medium | Frontier Reasoning (550B) | 262K | $0.25 / $2.00 | Strong at algorithmic optimization, enterprise backend logic, and complex code migration plans. |
| **Baidu** | `baidu/ernie-5.5-flash-preview` | Cheap | MoE (280B-A14B) | 1.0M | $0.28 / $1.13 | Good agentic coding capabilities at very high throughput (>200 tok/s) for rapid repository scans. |
| **Baidu** | `baidu/ernie-light-dt-1.0` | Medium | Sparse Attention | 1.0M | $1.13 / $3.94 | Optimized for extremely long code contexts (monorepos) with a stable tool-call error rate (<0.8%). |
| **Google** | `google/gemini-3.8-flash` | Medium | Fast / Reasoning | 1.05M | $0.82 / $4.13 | Ideal for ingesting entire repositories (up to 1M tokens) at once and mapping architectural dependencies. |
| **Google** | `google/gemini-4-neon` | Expensive | High-Reasoning | 1.05M | $3.00 / $15.00 | Very strong at deep system audits, race condition analyses, and complex backend architecture planning. |
| **Google** | `google/gemini-4-carbon` | Expensive | Frontier Allrounder | 1.05M | $4.00 / $20.00 | High Engineering Index (65.0); masters long-horizon, multi-step software engineering tasks and complex refactorings. |
| **OpenAI** | `openai/gpt-6-luna-pro` | Cheap | Fast / Efficient | 1.05M | $0.11 / $0.53 | Very affordable for automated PR summaries, docstring generation, and simple bugfix suggestions. |
| **OpenAI** | `openai/gpt-5.2-codex` | Medium | Coding Specialist | 400K | $1.75 / $14.00 | Specialized in precise code diffs, legacy code modernization, and strict adherence to API specifications. |
| **OpenAI** | `openai/gpt-6.2-sol` | Medium | Balanced Reasoning | 1.05M | $2.00 / $10.00 | Outstanding all-rounder for software architecture decisions (ADRs), API design, and full-stack implementation. |
| **OpenAI** | `openai/gpt-6.3-astra` | Expensive | Frontier Coding/Agent | 1.05M | $8.00 / $40.00 | Top scores on Terminal-Bench 4.1 and Vals Code Migration; ideal for critical core system audits and complex migrations. |
| **Meta** | `meta-llama/llama-4-maverick` | Cheap | Open-Weight MoE | 524K | $0.35 / $1.00 | Solid baseline performance for code explanations, regex/SQL generation, and standard CRUD implementations. |
| **Meta** | `meta/muse-spark-1.2` | Medium | Reasoning | 1.05M | $1.25 / $4.25 | Strong scientific and logical reasoning (GPQA 90.4%) for complex business logic and test suite generation. |
| **Meta** | `meta/muse-wonder` | Expensive | Agentic Engineering | 1.05M | $4.00 / $20.00 | Excellent for multi-file refactorings (Terminal-Bench 4.1: 53.5%); does not lose focus during long agentic sessions. |
| **Alibaba** | `qwen/qwen-3-coder` | Cheap | Coding Specialist | 131K | $0.32 / $1.28 | Dedicated coding model; extremely strong at syntax accuracy, code completion, and targeted bug fixes. |
| **Alibaba** | `qwen/qwen3.8-27b` | Cheap | Dense / Efficient (27B) | 1.02M | $0.06 / $1.96 | Surprisingly high coding intelligence (score 73) at a tiny input price for large code contexts. |
| **Alibaba** | `qwen/qwen4-max` | Medium | Flagship Reasoning | 1.0M | $1.425 / $4.275 | Top scores on Terminal-Bench (49.5%) and Engineering (50.0); outstanding for architecture audits and full-stack planning. |
| **Zhipu** | `z-ai/glm-5.3` | Cheap | Reasoning MoE | 1.0M | $0.07 / $1.40 | Very cost-efficient coding agent; ideal for iterative test-driven development (TDD) loops. |
| **Zhipu** | `z-ai/glm-5.4` | Medium | Flagship Reasoning | 1.05M | $1.20 / $4.00 | Fast output (196 tok/s) and strong FrontierCode scores (28.2%); ideal for interactive IDE integrations. |
| **Anthropic** | `anthropic/claude-haiku-5.5` | Cheap | Fast / Agentic | 1.0M | $0.10 / $0.50 | Beats significantly more expensive models on fast coding tasks; optimal for sub-agents, linting, and quick code checks. |
| **Anthropic** | `anthropic/claude-sonnet-5.5` | Medium | Coding Workhorse | 1.0M | $2.00 / $10.00 | Industry favorite for daily software architecture, deep code reviews, and clean implementation across many files. |
| **Anthropic** | `anthropic/claude-opus-5.5` / `fable-5.2` | Expensive | Frontier Reasoning | 1.0M | $4.00 / $20.00 *(Fable: $8 / $40)* | Maximum depth for security audits, zero-day vulnerability analysis, and highly complex system architectures. |

---

## 3. Domain: Infrastructure & Architecture Automation
*(Python, Bash, PowerShell, DevOps, Linux, Docker, LXC, Kubernetes, Ansible, Terraform, Proxmox, CI/CD)*

For Infrastructure-as-Code (IaC), system administration, and DevOps automation, **Terminal-Bench scores (CLI mastery)**, **precise YAML/HCL/JSON syntax**, **safety against destructive commands**, and **deep Linux/networking and virtualization knowledge** are decisive.

| Provider | Model | Tier | Model Type | Context | Price (Input / Output per 1M Tokens) | Strength in Audit & Planning (Infra, DevOps & IaC) |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **DeepSeek** | `deepseek/deepseek-v4.1-flash-1214` | Cheap | MoE / Fast | 1.0M | $0.018 / $0.45 | Ideal for log analyses (syslog, K8s events), Dockerfile optimization, and quick Bash/Python automation scripts. |
| **DeepSeek** | `deepseek/deepseek-v4-pro` | Medium | Reasoning MoE | 1.0M | $0.90 / $1.50 | Strong at auditing Terraform state changes, Ansible playbook idempotency, and network segmentation plans (Proxmox/VLANs). |
| **NVIDIA** | `nvidia/nemotron-3.5-lightning` | Cheap | Fast / Infra-Optimized | 262K | $0.074 / $0.21 | Extremely fast for real-time log triage, Prometheus alert evaluation, and simple systemd/Bash scripts. |
| **NVIDIA** | `nvidia/nemotron-3-ultra` | Medium | Frontier Reasoning (550B) | 262K | $0.25 / $2.00 | Excellent understanding of GPU cluster orchestration, Kubernetes scheduling, Linux kernel tuning, and high-availability architectures. |
| **Baidu** | `baidu/ernie-5.5-flash-preview` | Cheap | MoE (280B-A14B) | 1.0M | $0.28 / $1.13 | Rapid generation of CI/CD pipelines (GitLab CI, GitHub Actions) and container configurations (Docker/LXC). |
| **Baidu** | `baidu/ernie-light-dt-1.0` | Medium | Sparse Attention | 1.0M | $1.13 / $3.94 | Very reliable with structured outputs (0.00% error rate); ideal for complex Helm charts and Terraform modules. |
| **Google** | `google/gemini-3.8-flash` | Medium | Fast / Large Context | 1.05M | $0.82 / $4.13 | Can inspect entire infrastructure repositories (Terraform + Ansible + K8s manifests) simultaneously for drift and misconfigurations. |
| **Google** | `google/gemini-4-neon` | Expensive | High-Reasoning | 1.05M | $3.00 / $15.00 | Strong at disaster recovery planning, multi-cloud architecture audits, and complex Kubernetes network debugging (Cilium/Istio). |
| **Google** | `google/gemini-4-carbon` | Expensive | Frontier Agent | 1.05M | $4.00 / $20.00 | AutomationBench-AA: 77.8%; outstanding for autonomous DevOps workflows, infrastructure migrations, and security hardening. |
| **OpenAI** | `openai/gpt-6-luna-pro` | Cheap | Lightweight | 1.05M | $0.11 / $0.53 | Very affordable for PowerShell/Bash one-liners, cron jobs, Proxmox CLI commands (`qm`, `pct`), and simple YAML validations. |
| **OpenAI** | `openai/gpt-5.6-sol` | Expensive | CLI & Agent Frontier | 1.1M | $5.00 / $30.00 | Specifically trained on command-line and multi-step tasks; excellent for autonomous troubleshooting on Linux and K8s systems. |
| **OpenAI** | `openai/gpt-6.3-astra` | Expensive | Frontier Reasoning | 1.05M | $8.00 / $40.00 | Highest score on Terminal-Bench 4.1; unmatched for critical infrastructure audits, Zero-Trust planning, and complex IaC refactoring. |
| **Meta** | `meta-llama/llama-4-maverick` | Cheap | Open-Weight MoE | 524K | $0.35 / $1.00 | Cost-effective for standard Ansible roles, Docker Compose setups, and basic Linux administration tasks. |
| **Meta** | `meta/muse-spark-1.2` | Medium | Reasoning | 1.05M | $1.25 / $4.25 | Strong analytical thinking for capacity planning, Proxmox cluster design (Ceph/ZFS), and backup strategies. |
| **Meta** | `meta/muse-wonder` | Expensive | Agentic Infrastructure | 1.05M | $4.00 / $20.00 | Terminal-Bench 4.1 (53.5%); extremely strong for multi-step infrastructure rollouts across Terraform, Ansible, and Kubernetes. |
| **Alibaba** | `qwen/qwen-3-coder` | Cheap | Code & Scripting | 131K | $0.32 / $1.28 | Very precise for Python automation (Boto3, Kubernetes client, Proxmoxer), Bash, and PowerShell scripts. |
| **Alibaba** | `qwen/qwen4-max` | Medium | Flagship Reasoning | 1.0M | $1.425 / $4.275 | Strong Terminal-Bench score (49.5%) & AutomationBench (72.6%); excellent for enterprise DevOps audits and hybrid-cloud planning. |
| **Zhipu** | `z-ai/glm-5.3` | Cheap | Reasoning MoE | 1.0M | $0.07 / $1.40 | Very good price-performance ratio for automated compliance checks (CIS benchmarks) in IaC templates. |
| **Zhipu** | `z-ai/glm-5.4` | Medium | Flagship Reasoning | 1.05M | $1.20 / $4.00 | High throughput (196 tok/s) for interactive CLI assistants and rapid generation of Terraform/Ansible playbooks. |
| **Anthropic** | `anthropic/claude-haiku-5.5` | Cheap | Fast / Reliable | 1.0M | $0.10 / $0.50 | Extremely reliable for YAML/HCL formatting, quick log analyses, and script debugging without syntax errors. |
| **Anthropic** | `anthropic/claude-sonnet-5.5` | Medium | DevOps Favorite | 1.0M | $2.00 / $10.00 | Excellent understanding of Linux internals, Proxmox/LXC networking, Kubernetes security (RBAC/NetworkPolicies), and clean Terraform. |
| **Anthropic** | `anthropic/claude-opus-5.5` / `fable-5.2` | Expensive | Security & Infra Audit | 1.0M | $4.00 / $20.00 *(Fable: $8 / $40)* | Highest safety against destructive operations; ideal for deep infrastructure security audits, disaster recovery, and architecture reviews. |

---

## 4. Strategic Recommendation: Multi-Model Routing via OpenRouter

Since OpenRouter enables switching between models via a single API key, a **two-stage workflow (Audit & Planning vs. Execution & Implementation)** is recommended for maximum cost efficiency at the highest quality:

1. **Phase 1: Audit, Analysis & Architecture Planning (Expensive / Medium – Frontier Reasoning)**
   * **Design:** `anthropic/claude-sonnet-5.5` ($2/$10) or `google/gemini-4-carbon` ($4/$20) for multimodal analyses.
   * **Code:** `anthropic/claude-opus-5.5` ($4/$20) or `openai/gpt-6.3-astra` ($8/$40) for critical architecture and security audits; `qwen/qwen4-max` ($1.43/$4.28) as the price-performance winner.
   * **Infrastructure & IaC:** `anthropic/claude-sonnet-5.5` ($2/$10) or `meta/muse-wonder` ($4/$20) for Terraform/Kubernetes/Proxmox architecture designs and risk analyses.

2. **Phase 2: Execution, Implementation & Automation (Cheap / Medium – Execution)**
   * Once the architecture plan is in place, fast, inexpensive models handle the heavy lifting (boilerplate, unit tests, Ansible tasks, Bash/Python scripts, CSS components):
   * **Top Execution Recommendations:** `deepseek/deepseek-v4.1-flash-1214` ($0.018/$0.45), `anthropic/claude-haiku-5.5` ($0.10/$0.50), or `z-ai/glm-5.3` ($0.07/$1.40).
   * **Savings:** This division lowers total project costs by **up to 85%** while keeping architecture quality at a frontier level.
