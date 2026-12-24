<?php

/**
 * Film archive (Rev. 44) – public archive view with search & filters.
 *
 * Filter: Titel/Reihe (suche) · Genre · Typ (alle/Klassiker/Filmreihen/Standard)
 *         · Filmreihe (reihe -> ORDER BY series_order) · Erscheinungsjahr.
 * Shows only archived films (Aktiv = 0). Classics and franchise entries are
 * marked with visible badges (classic / series #number).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/archive_filters.php';
require_once __DIR__ . '/../includes/poster.php';

$filter  = archiv_filter();
$filme   = archiv_filme($filter);
$reihen  = archiv_reihen();
$genreListe = archiv_genre_liste();
$anzahl  = count($filme);

$aktiveReihe = null;
if ($filter['reihe'] > 0) {
    foreach ($reihen as $r) {
        if ((int)$r['ID_Reihe'] === (int)$filter['reihe']) {
            $aktiveReihe = $r;
            break;
        }
    }
}
$hatFilter = $filter['suche'] !== '' || $filter['genre'] !== ''
    || $filter['typ'] !== 'alle' || $filter['reihe'] > 0 || $filter['jahr'] > 0;

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
