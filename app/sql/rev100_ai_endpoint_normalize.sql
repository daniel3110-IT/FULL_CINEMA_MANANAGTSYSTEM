-- ============================================================================
-- Rev. 100 — AI endpoint normalisation patch (idempotent, re-runnable)
--
-- Purpose:
--   1) Existing `ki_endpoint` rows without a path (e.g. http://192.168.178.71:1234)
--      get the OpenAI-compatible `/v1` prefix appended. LM Studio (and every
--      OpenAI-compatible runtime) serves /v1/models, /v1/chat/completions and
--      /v1/embeddings ONLY under /v1 — without it the runtime logs
--      "Unexpected endpoint or method".
--   2) The LM Studio chat model identifier is the "API Model Identifier"
--      `google/gemma-4-e2b` (not the bare `gemma-4-e2b`).
--   3) The LM Studio embedding model identifier is
--      `text-embedding-nomic-embed-text-v1.5`.
--
-- Usage (privileged/root, Dev/Test):
--   mariadb -u root -p cinemagsys < app/sql/rev100_ai_endpoint_normalize.sql
-- The PHP-side normalisation (app/includes/ai.php ki_normalize_endpoint())
-- already appends /v1 at request time — this patch only makes the stored
-- configuration consistent for the admin panel display.
-- ============================================================================

-- 1) Append /v1 to a bare scheme://host[:port][/] endpoint (no path present).
UPDATE `configurations`
   SET `value` = CONCAT(TRIM(TRAILING '/' FROM `value`), '/v1')
 WHERE `key_name` = 'ki_endpoint'
   AND `value` <> ''
   AND `value` REGEXP '^https?://[^/]+/?$';

-- 2) LM Studio chat model: bare identifier → canonical API Model Identifier.
UPDATE `configurations`
   SET `value` = 'google/gemma-4-e2b'
 WHERE `key_name` = 'ki_modell'
   AND `value` = 'gemma-4-e2b';

-- 3) LM Studio embedding model: short alias → versioned API identifier.
UPDATE `configurations`
   SET `value` = 'text-embedding-nomic-embed-text-v1.5'
 WHERE `key_name` = 'ki_embedding_modell'
   AND `value` = 'text-embedding-nomic-embed-text';
