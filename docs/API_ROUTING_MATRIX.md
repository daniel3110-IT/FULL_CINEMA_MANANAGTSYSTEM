# API_ROUTING_MATRIX — AI_CINEHAUS_Cinemasystem

> Cost-optimized route selection. Local catalog & hardware: `docs/SYSTEM_INVENTORY.md`
> (single source of truth). Escalation rules: `../AI_PROJECT_TEMPLATES/rules/3-tier-pipeline.md`
> (template library; renamed from `rules/3TIER_PIPELINE.md` in v1.13.0).
> Budget ledger: `docs/reference/finops/ledger.md`. Template routing: `templates/finops/model-routing-table.md`.

## 1. Routing principle
**85 / 12 / 3** — ~85 % of work on Tier-1/cheap, ≤12 % on medium/reasoning,
≤3 % on frontier — and only with a written justification. **No automatic
escalation:** stop and ask before switching upward. Free tiers before paid.

## 1b. Development workflow routing (Rev. 52 — Plan/Act via OpenRouter)
The AI development workflow (planning, code, tests, docs) is routed **exclusively via
OpenRouter**:

| Mode | Primary model (OpenRouter ID) | Share of workflow tokens | Role | $/1M in · out |
|---|---|---:|---|---|
| Plan Mode | Qwen 3.6 Plus (`qwen/qwen3.6-plus`) | ~14–18 % | architecture, planning, feature breakdowns, multi-file analysis (1M context) | 0.325 · 1.950 |
| Plan escalation | Qwen4 Max (`qwen/qwen4-max`) | ~1–2 % (< 5 % of planning tokens) | deep code-structure analysis, complex architectural bottlenecks, root-cause debugging | 1.425 · 4.275 |
| Act Mode | DeepSeek V4.1 Flash 1214 (`deepseek/deepseek-v4.1-flash-1214`) | ~80–85 % | implementation, file edits, terminal commands, tests, iterative bug fixing | 0.036 · 0.380 |
| Act supporting | `deepseek/deepseek-v4.1-flash` · `qwen/qwen3.6-flash` · `qwen/qwen4-35b-a3b` | aux | lightweight auxiliary tasks, fast diffs, fallback routing | — |

Cache-read rates: $0.0325 / $0.07125 / ~$0.002 per 1M. Cost recalculation:
`docs/reference/status_history/effort_estimate_ai_vs_developers.md` ch. 14.

## 2. Matrix — task → preferred → fallback → cost
| Task | Tier 1 (code) | Tier 2 (local) | Tier 3 (fallback) | Cost |
|---|---|---|---|---|
| Text / code / prompt eng. | templates, Markdown | LM Studio `Qwen3-Coder-30B` / `Qwen3.6-35B` | OpenRouter: Act `deepseek/deepseek-v4.1-flash-1214` · Plan `qwen/qwen3.6-plus` | paid (Plan/Act) |
| Complex reasoning | — | LM Studio `Ministral-3-14B-Reasoning` | OpenRouter reasoning | local $0 |
| Icon / SVG | `generate_icon.py` | — | — | $0 |
| Diagram | `generate_diagram.py` | — | — | $0 |
| Poster / image | SVG placeholder | Pinokio `comfy` / `fooocus` | OpenRouter image / HF Inference | free→paid |
| Audio cue / SFX | `generate_audio.py` | — | Freesound (free) | $0 |
| TTS narration | `generate_audio.py` tone | Pinokio `VoiceStudio` | Groq / HF TTS (free) | $0 |
| Video / motion | storyboard SVG frames | Pinokio light video | **Higgsfield** (cinema-grade) | paid |
| 3D stub | `generate_3d_placeholder.py` | Blender `bpy --background` | — | $0 |
| Docs / PDF | LibreOffice / OnlyOffice | — | Sterling-PDF | $0 |

## 3. Local model catalog (summary — full list in `SYSTEM_INVENTORY.md` §4)
Text/code: `Qwen3-Coder-30B-A3B`, `Qwen3-Coder-REAP-25B-A3B`, `Qwen3.5-9B`,
`Qwen3.6-35B-A3B`, `Qwen3.8-27B`, `Qwen4-35B-A3B`, `gemma-4-E2B`, `gemma-4-26B`,
`Bonsai-27B`, `Ministral-3-14B-Reasoning`, `Inkling-2-Mini`.
Pinokio apps: `comfy` (image), `fooocus` (image), `VoiceStudio-Pinokio` (TTS).

## 4. Escalation gate (mandatory before any paid call)
1. State why Tier 1 and Tier 2 are insufficient.
2. Estimate cost (tokens / minutes / images) and expected benefit.
3. Get explicit user approval.
4. Prefer free tiers (HF Inference / Groq / Freesound) before paid.

## 5. Cloud endpoints (cost-optimized)
| Service | Use | Tier |
|---|---|---|
| OpenRouter | reasoning / coding / batch beyond local quality | Paid (cost-to-performance routing) |
| Higgsfield | cinema-grade video / motion beyond 680M iGPU | Paid |
| HuggingFace Inference | asset generation / conversion | Free |
| Groq | fast text / TTS inference | Free |
| Freesound | SFX / audio assets | Free |

## 6. Budget & tracking
- Record actuals per phase in `docs/reference/finops/ledger.md`.
- Alert thresholds 50 / 80 / 100 % of cap; per-phase checkpoints.
- Do not hard-code secrets — keys come from `.env` only.
