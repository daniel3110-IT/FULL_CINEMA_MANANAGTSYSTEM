# AI Assistant & Prompt Templates

> **Version:** 1.0 · **Status:** Review · **Last Updated:** 2026-12-20 · **Owner:** AI Prompt & Eval Engineer

## Executive Summary
Customer-facing chatbot (RAG) and internal staff assistant share one LLM pipeline. This
document captures prompt templates, configuration keys, knowledge-base indexing, and the
evaluation checklist.

## 1. Configuration Keys (Admin → AI, `ai.manage`)
| Key | Purpose |
|---|---|
| `ki_provider_typ` | lokal / extern / cloud |
| `ki_endpoint` | OpenAI-compatible base URL (`http://…:1234/v1`) |
| `ki_modell` | chat model identifier |
| `ki_embedding_modell` | embedding model for RAG (required for indexing) |
| `ki_api_key` | encrypted (AES-256, `KINO_SECRET_KEY`) |
| `ki_system_prompt` | chatbot persona (≤ 240 chars) |
| `ki_temperature`, `ki_max_tokens`, `ki_rag_topk` | generation settings |
| `ki_aktiv` | global kill-switch (Admin → System → General) |

## 2. Prompt Templates
**Customer chatbot system prompt (default):**
```
Du bist der CINEHAUS-Kinobot. Beantworte Fragen zu Programm, Tickets und Haus
kurz und freundlich. Wenn du etwas nicht weißt, verweise auf den Kontakt.
```
**Internal staff assistant (`ki_assistent`):**
```
Du bist der interne CINEHAUS-Mitarbeiter-Assistent. Antworte kurz und sachlich.
```
**Forecast prompt (draft, admin_forecasting):** aggregate `TagesKPI` history → ask for an
occupancy forecast table per weekday with confidence notes.

## 3. RAG Pipeline (Knowledge Base)
1. Articles stored in `WikiArtikel`; chunks embedded into `KiChunk` (vector table).
2. Query → embed → top-k (default 4) chunks → context blocks in prompt.
3. No embedding model set → indexing disabled with a clear admin info alert (no crash).

## 4. Safety & Cost Controls
- Rate limit on the concierge endpoint; chat input/heuristics; identity not exposed.
- `KiLog` records tokens in/out, duration, error and estimated cost — used for FinOps audits.
- No AI calls in Production unless explicitly configured; Dev/Test LLM flag default OFF.

## 5. Evaluation Checklist
- [ ] Answer grounded in RAG chunks (citation in source chips).
- [ ] Unknown topic → honest fallback (no invention).
- [ ] Latency logged; p95 within configured timeout (default 60 s stream).
- [ ] Token spend within FinOps ledger guardrails (85/12/3 distribution).

## Cross-References
- [AI use cases](./01_ai_use_cases_overview.md) · [Dynamic pricing](./02_dynamic_pricing_and_scheduling.md)
- [Security & GDPR](../08_DevOps_Security_and_Deployment/03_security_and_gdpr_compliance.md)

## Rev. 84 — RBAC-scoped management AI (in-app chat)

- Page `admin_ai_chat` (permission `ai.manage`, mgmt-only) + JSON endpoints
  `chat_mgmt_send` / `chat_mgmt_status`; widget `app/assets/js/mgmt_chat.js`.
- Context builders in `app/includes/mgmt_ai.php` (`mgmt_ai_kontext`) are permission-gated:
  roles/rights (mgmt endpoint), shift coverage (`employees.manage`), cost centers
  (`accounting.view`/`accounting.export`), knowledge base via RBAC-filtered `rag_suche()`.
- `WikiArtikel.Visibility` (public/staff/mgmt/accounting) + `rag_sichtbarkeit_erlaubt()`
  filter all RAG chunks by the caller's role — zero unauthorized leakage.
- Provider: local-first per PROJECT_PROFILE (LM Studio via `llm_bridge`); cloud fallback OFF
  unless separately approved (§2c). Widget hidden when the `llm` flag is OFF.
