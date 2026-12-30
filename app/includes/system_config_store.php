<?php

/**
 * Rev. 115: system settings persistence helpers — extracted from
 * controllers/admin_system.php (350-line file cap).
 */

declare(strict_types=1);

/** Config-Wert schreiben (idempotent; gleiche Technik wie admin_ai/admin_news). */
function system_config_speichern(string $schluessel, string $wert): void
{
    $stmt = pdo()->prepare(
        'INSERT INTO `configurations` (`key_name`, `value`) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
    );
    $stmt->execute([$schluessel, $wert]);
}

/** Discard RSS cache so source changes are visible immediately. */
function system_rss_cache_leeren(): void
{
    $datei = __DIR__ . '/../cache/rss_news.json';
    if (is_file($datei)) {
        @unlink($datei);
    }
}
