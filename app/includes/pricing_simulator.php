<?php

/**
 * Phase II S2-003 (F-042): pricing simulator — previews base price + rule chain
 * for the next upcoming screenings using the REAL dynamic pricing engine.
 */

declare(strict_types=1);

require_once __DIR__ . '/pricing_rules.php';

/** Render the pricing simulator card (GET param: preis = base price EUR). */
function pricing_simulator_render(): void
{
    $basis = isset($_GET['preis']) && $_GET['preis'] !== ''
        ? max(0.0, (float)str_replace(',', '.', (string)$_GET['preis'])) : 12.0;
    try {
        $screenings = pdo()->query(
            'SELECT screening_id, date, screening_time FROM screenings
              WHERE date >= CURDATE() ORDER BY date, screening_time LIMIT 5'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        $screenings = [];
    }
    $kettenTeile = [];
    foreach (preisregeln_laden() as $r) {
        if ((int)($r['is_active'] ?? 0) !== 1) {
            continue;
        }
        $kettenTeile[] = (string)$r['name'] . ' ×' . number_format((float)$r['multiplier'], 2, '.', '');
    }
    echo '<section class="ch-card"><h2 class="ch-card__title">'
        . e(__t('Preis-Simulator (Regelkette)', 'Pricing simulator (rule chain)')) . '</h2>';
    echo '<p class="ch-muted">' . e(__t('Aktive Regeln: ', 'Active rules: '))
        . e($kettenTeile ? implode(' → ', $kettenTeile) : __t('keine', 'none')) . '</p>';
    echo '<form method="get" class="ch-form"><input type="hidden" name="seite" value="admin_schedule">'
        . '<label class="ch-form__label" for="ps-preis">' . e(__t('Basispreis (€)', 'Base price (€)')) . '</label>'
        . ' <input id="ps-preis" type="text" name="preis" value="'
        . e(number_format($basis, 2, '.', '')) . '">'
        . ' <button class="ch-btn ch-btn--primary" type="submit">'
        . e(__t('Berechnen', 'Calculate')) . '</button></form>';
    echo '<table class="ch-table"><thead><tr><th>' . e(__t('Vorstellung', 'Screening')) . '</th>'
        . '<th>' . e(__t('Basis', 'Base')) . '</th><th>'
        . e(__t('Endpreis', 'Final price')) . '</th></tr></thead><tbody>';
    foreach ($screenings as $s) {
        $wt = (int)date('N', strtotime((string)$s['date']));
        $final = dynamischen_preis_berechnen($basis, (int)$s['screening_id'], $wt, (string)$s['screening_time']);
        echo '<tr><td>' . e($s['date'] . ' ' . substr((string)$s['screening_time'], 0, 5)) . '</td><td>'
            . e(number_format($basis, 2, ',', '.') . ' €') . '</td><td>'
            . e(number_format($final, 2, ',', '.') . ' €') . '</td></tr>';
    }
    echo '</tbody></table></section>';
}
