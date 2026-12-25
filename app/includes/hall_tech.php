<?php

/**
 * Rev. 85 (S12): 4D / Dolby Atmos / IMAX hall compatibility guard (server-side truth).
 * Booking/POS/schedule MUST call validate_edition_for_hall() before persisting.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Technology codes required by an edition (e.g. '4d' -> ['4dx','dbox']). */
function edition_tech_candidates(string $tech): array
{
    return match ($tech) {
        '4d' => ['4dx', 'dbox'],
        default => [$tech],
    };
}

/** Required hall tech key for an edition key (null = no special requirement). */
function edition_required_tech(string $editionKey): ?string
{
    try {
        $stmt = pdo()->prepare('SELECT requires_hall_tech FROM showtime_editions WHERE edition_key = ? LIMIT 1');
        $stmt->execute([$editionKey]);
        $val = $stmt->fetchColumn();
        return ($val === false || $val === null || $val === '') ? null : (string)$val;
    } catch (Throwable) {
        return null;
    }
}

/** Does a hall support one tech key? (Saal.TechFeatures SET, FIND_IN_SET). */
function hall_supports_tech(int $hallId, string $techKey): bool
{
    try {
        $stmt = pdo()->prepare(
            'SELECT COUNT(*) FROM halls WHERE hall_id = ? AND FIND_IN_SET(?, tech_features) > 0'
        );
        $stmt->execute([$hallId, $techKey]);
        return (int)$stmt->fetchColumn() > 0;
    } catch (Throwable) {
        return false;
    }
}

/**
 * Validate that an edition can play in a hall. Returns ['ok'=>bool,'error'=>string].
 * Server-side truth: a mismatch is rejected with 422 by callers.
 */
function validate_edition_for_hall(string $editionKey, int $hallId): array
{
    $tech = edition_required_tech($editionKey);
    if ($tech === null) {
        return ['ok' => true, 'error' => ''];
    }
    foreach (edition_tech_candidates($tech) as $cand) {
        if (hall_supports_tech($hallId, $cand)) {
            return ['ok' => true, 'error' => ''];
        }
    }
    return ['ok' => false,
            'error' => "Edition '{$editionKey}' requires hall tech '{$tech}' not available in hall {$hallId}."];
}
