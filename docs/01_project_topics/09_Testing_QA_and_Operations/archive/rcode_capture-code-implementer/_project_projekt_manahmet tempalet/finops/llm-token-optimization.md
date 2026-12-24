# LLM & API Token Optimization

> Bidirectional: this covers **(a)** the cost of the AI *assistant* writing your code
> and **(b)** the token cost of the AI *features* you ship. The tactics overlap.

## 1. The cost model

LLM billing ≈ `input_tokens × in_price + output_tokens × out_price`. **Input usually
dominates** (agents re-send file content + history every call). Optimize input first.

## 2. Tactics (ordered by impact)

### 2.1 Model routing — biggest lever
- Route by task class (see `model-routing-table.md`): cheap/fast for ~85 % of work.
- Escalate to reasoning/frontier only on evidence (failed eval, hard refactor).
- Never default to the most expensive model.

### 2.2 Prompt / context caching
- Cache the stable prefix (system prompt, conventions, large files) — cache reads are
  80–95 % cheaper across most providers.
- Keep prompts **prefix-stable** so the cache actually hits (don't reorder the header).

### 2.3 Context pruning (RAG vs full read)
- **RAG / retrieval** for large corpora; read only the relevant chunks.
- **Line ranges**, not whole files, for code edits.
- **Summarize** stale conversation turns; drop tool output you'll never re-read.
- **Grep first**, load second (see `AGENTS.md` §3).

### 2.4 Batching
- Batch independent requests; batch embeddings; batch classification.
- Fewer large calls usually beat many tiny calls (less repeated context).

### 2.5 Output control
- Ask for diffs/unified output, not whole-file rewrites.
- Cap `max_tokens` to the task; disable unnecessary verbose reasoning for simple tasks.

### 2.6 Caching layers you control
- Cache embeddings, RAG results, and AI responses with a TTL where acceptable.
- Avoid health-probing the model on every page render (cache the status).

## 3. For shipped AI features

| Tactic | Effect |
|---|---|
| Route cheap by default | large per-request savings |
| Cache system prompt + RAG context | cuts repeated input |
| Cap context window per request | bounds worst-case cost |
| Rate-limit per user/bucket | prevents runaway spend |
| Budget ceiling per feature | hard stop when exceeded |
| Prune log/history tables | avoids unbounded growth |

## 4. Anti-patterns (source-project lessons)

- Health-probe on every page → latency + tokens.
- Full-file reads "to be safe" → input explosion.
- Brute-force cosine search in-app for scale → move to a vector index.
- Unbounded AI concierge with no rate limit → cost incidents.
- One premium model for everything → 10–100× overspend.

## 5. Quick checklist
- [ ] Task classes mapped to model tiers.
- [ ] Prompt prefix stable + cached.
- [ ] Context retrieved, not dumped.
- [ ] Rate limits + budget ceilings set.
- [ ] Embedding/RAG caches with TTL.
- [ ] Cost tracked in `cost-tracking-template.md`.
