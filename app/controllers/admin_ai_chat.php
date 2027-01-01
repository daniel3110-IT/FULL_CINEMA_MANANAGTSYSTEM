<?php

/**
 * Controller: admin_ai_chat (Rev. 84 S6d) — embedded management AI chat.
 *
 * RBAC: admin_ai_chat => ai.manage (mgmt short-circuit; management-only).
 * Decoupling: the widget is HIDDEN when the llm flag is OFF or the AI
 * kill-switch is off — core pages never probe the AI endpoint.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireRecht('ai.manage');   // defense in depth: direct file access is denied
require_once __DIR__ . '/../includes/ai.php';

$mgmtChatAktiv = integration_enabled('llm') && ki_aktiv();

$renderView = true;
