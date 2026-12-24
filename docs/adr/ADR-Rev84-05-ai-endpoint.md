# ADR-Rev84-05 — Management AI local-first (D5)

- **Status:** Accepted (2026-12-24)
- **Decision:** local endpoint = LM Studio `http://localhost:1234/v1` (declared in `PROJECT_PROFILE.yaml`) via the existing `llm_bridge` chain. Ollama is not declared and not activated. Cloud fallback stays OFF unless separately approved (AGENTS.md §2c).
- **Consequence:** widget hidden when the `llm` flag is OFF or `ki_aktiv()` is off; no core-page probes.
