# AI Use Cases Overview

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** AI Engineering Lead

## Executive Summary
AI in CINEHAUS is optional runtime functionality configured in the admin panel — there are no
AI containers in the stack. All AI calls go through `LlmBridge` (LM Studio → Ollama → cloud)
and are flag-gated (`llm`). Production may keep AI disabled; Dev/Test simulators never call
external LLM hosts unless configured.

## 1. AI Feature Map
| Feature | Route / File | Status |
|---|---|---|
| Customer chat widget (RAG) | `chat.js` + `chat_send`/`chat_status` endpoints, knowledge base `WikiArtikel`/`KiChunk` | Working (Rev. 45) |
| Admin playground / connection test | `admin_ai` (`ai.manage`) | Working |
| Employee assistant (Prompts) | `controllers/management.php` POST `ki_assistent` (right `ai.use`) | Working (Rev. 45) |
| Dynamic pricing suggestions | `Preisregel` rules + optional LLM helper | Rules engine active; LLM suggestions backlog |
| Demand forecasting | `Prognose` table + `admin_forecasting` (`forecasting.view`) | Working core (Rev. 55) |
| Image generation (posters) | `ImageBridge` (A1111→ComfyUI→Pollinations→SVG) | Fallback SVG guaranteed |

## 2. Request Flow (runtime AI)

```mermaid
flowchart TD
    U[User prompt] --> E{ki_aktiv switch}
    E -->|off| OFF[No chat icon / friendly error]
    E -->|on| LB[LlmBridge.health cached]
    LB --> P[Provider chain: Admin endpoint → LM Studio → Ollama → Cloud key]
    P --> R[Response + KiLog tokens/ms]
    R --> UI[Chat / assistant answer]
```

## 3. Guardrails
- Global emergency switch `ki_aktiv` (Admin → System → General); chat icon hidden when off.
- Rate-limited concierge endpoint; health probe cached (file cache, Rev. 45).
- Knowledge base indexing requires an embedding model (`ki_embedding_modell`); otherwise a
  clear info alert is shown (no fatal).
- Prompts: system prompts max 240 chars stored in `ki_system_prompt`.

## 4. Cost / FinOps
- Model-routing target 85/12/3 (cheap/medium/frontier); local runtimes first.
- `KiLog` records tokens in/out, duration, estimated cost (configurable prices per 1M tokens).

## Cross-References
- [Dynamic pricing & scheduling](./02_dynamic_pricing_and_scheduling.md)
- [AI assistant & prompts](./03_ai_assistant_and_prompts.md)
- [Integration architecture](../02_Architecture_and_SystemDesign/04_integration_architecture.md)
