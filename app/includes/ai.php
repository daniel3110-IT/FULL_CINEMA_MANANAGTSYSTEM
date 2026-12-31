<?php

/**
 * KI-Anbindung (Rev. 9, Phase P9 – Doku: docs/02_architecture_and_design/01_system_overview.md Kap. 4).
 *
 * Spricht JEDE OpenAI-kompatible Runtime gleichwertig an: Ollama, LM Studio,
 * llama.cpp-server, vLLM – optional Cloud (Base-URL + Key per Konfiguration).
 * Switching ONLY via "Admin interface → AI" (admin_ki), never by code change;
 * changes take effect from the next request (konfiguration() caches per request).
 *
 * Regeln:
 * - API keys only as the NAME of an env variable (ki_api_key_env); the value is never in the DB.
 * - Error details exclusively to the server log/KiLog, never to visitors.
 * - Requires the PHP curl extension; without it a clear message instead of a fatal error.
 */

declare(strict_types=1);

// Phase II S3-005 split: provider config + HTTP client live in two parts;
// this facade keeps the historical include contract (require ai.php).
require_once __DIR__ . '/ai_provider.php';
require_once __DIR__ . '/ai_client.php';
