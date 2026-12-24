<?php

/**
 * Controller: member (Rev. 63) — member center ("Mein CineClub").
 * Tabs: club (loyalty wallet) · pass (CinePass QR) · merkliste (watchlist) ·
 *       sitz (seat preferences) · journal (journal/stats/recommendations) ·
 *       gruppe (group booking / split-pay). View: app/views/member.php.
 * All mutations go through includes/member_actions.php + group_booking.php
 * (same service as the REST API v2 — server-side truth).
 */

declare(strict_types=1);

requireCineClub();   // Rev. 80: active membership required (staff without membership → 403)

require_once __DIR__ . '/../includes/member_center.php';
require_once __DIR__ . '/../includes/member_actions.php';
require_once __DIR__ . '/../includes/group_booking.php';
require_once __DIR__ . '/../includes/qr_ticket.php';

$b = benutzer();
$benutzerId = (int)$b['ID_Benutzer'];
$tabs = ['club', 'pass', 'watchlist', 'journal', 'profile', 'receipts'];
$tab = (string)($_GET['tab'] ?? 'club');
// Rev. 67 (WP1): seat preferences merged into the profile tab — legacy deep
// links (?tab=sitz) resolve to the profile tab.
// Rev. 70: legacy tab aliases keep old bookmarks working after the rename
// (merkliste->watchlist, gruppe->group, profil->profile, belege->receipts).
$tabAliases = [
    'sitz' => 'profile', 'merkliste' => 'watchlist',
    'profil' => 'profile', 'belege' => 'receipts',
];
$tab = $tabAliases[$tab] ?? $tab;
if (!in_array($tab, $tabs, true)) {
    $tab = 'club';
}

/** PRG redirect back to a member tab with a message. */
function member_weiter(string $tab, bool $ok, string $meldung, string $code = ''): void
{
    $url = seite('member') . '&tab=' . $tab
        . '&status=' . ($ok ? 'ok' : 'fehler')
        . '&meldung=' . rawurlencode($meldung);
    if ($code !== '') {
        $url .= '&code=' . rawurlencode($code);
    }
    umleitung($url);
}

// --- POST: all mutations (CSRF-checked, PRG) ---------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'watchlist_add') {
        $r = member_merkliste_hinzufuegen($benutzerId, (int)($_POST['film'] ?? 0));
        member_weiter('watchlist', $r['ok'], $r['msg']);
    }
    if ($aktion === 'watchlist_remove') {
        $r = member_merkliste_entfernen($benutzerId, (int)($_POST['film'] ?? 0));
        member_weiter('watchlist', $r['ok'], $r['msg']);
    }
    if ($aktion === 'sitzpraeferenz') {
        $r = member_sitzpraeferenz_speichern(
            $benutzerId,
            (int)($_POST['id_saal'] ?? 0),
            (int)($_POST['reihe'] ?? 0),
            (int)($_POST['spalte'] ?? 0),
            (string)($_POST['notiz'] ?? '')
        );
        member_weiter('profile', $r['ok'], $r['msg']);
    }
    if ($aktion === 'sitzpraeferenz_entfernen') {
        $r = member_sitzpraeferenz_entfernen($benutzerId, (int)($_POST['id_sitzpraeferenz'] ?? 0));
        member_weiter('profile', $r['ok'], $r['msg']);
    }
    if ($aktion === 'journal_add') {
        $bew = null;
        if (isset($_POST['bewertung']) && $_POST['bewertung'] !== '') {
            $bew = (int)$_POST['bewertung'];
        }
        $r = member_journal_speichern(
            $benutzerId,
            (int)($_POST['film'] ?? 0),
            (string)($_POST['besucht_am'] ?? date('Y-m-d')),
            $bew,
            (string)($_POST['notiz'] ?? '')
        );
        member_weiter('journal', $r['ok'], $r['msg']);
    }
    if ($aktion === 'praemie') {
        $r = member_praemie_einloesen($benutzerId, (int)($_POST['id_praemie'] ?? 0));
        member_weiter('club', $r['ok'], $r['msg'], (string)($r['code'] ?? ''));
    }
    if ($aktion === 'profile_save') {
        $r = member_praeferenzen_speichern($benutzerId, [
            'sprach_praeferenz' => $_POST['sprach_praeferenz'] ?? 'DE',
            'land'              => $_POST['land'] ?? 'DE',
            'favoriten_genres'  => $_POST['favoriten_genres'] ?? '',
            'bevorzugter_saal'  => $_POST['bevorzugter_saal'] ?? 0,
            'newsletter_optin'  => $_POST['newsletter_optin'] ?? 0,
            'push_optin'        => $_POST['push_optin'] ?? 0,
            'plz'               => $_POST['plz'] ?? '',
        ]);
        member_weiter('profile', $r['ok'], $r['msg']);
    }
    if ($aktion === 'gruppe_erstellen') {
        // Rev. 80: Gruppenkino removed from Mein CineClub — public route ?seite=gruppenkino.
        umleitung(seite('gruppenkino'));
    }
}

// --- GET message state + per-tab data -----------------------------------------
$status = (string)($_GET['status'] ?? '');
$meldung = isset($_GET['meldung']) ? (string)$_GET['meldung'] : null;
$codeParam = strtoupper(trim((string)($_GET['code'] ?? '')));

// Rev. 83 (S14): active-film picker list via the catalog gateway
// (direct SQL in dev, core-api internal REST in CINEHAUS_DATA_MODE=service).
require_once __DIR__ . '/../includes/catalog_gateway.php';
$filmeAntwort = catalog_filme();
$alleFilme = $filmeAntwort['ok'] && is_array($filmeAntwort['data']) ? $filmeAntwort['data'] : [];

$loyalty = null;
$pass = null;
$qrSvg = '';
$merkliste = [];
$praeferenzen = [];
$saalListe = [];
$journal = [];
$stats = [];
$empfehlungen = [];
$gruppe = null;
$auffuehrungen = [];
$meineGruppen = [];
$profil = [];
$journalMonateSvg = '';
$journalGenreSvg = '';

if ($tab === 'club') {
    $loyalty = member_loyalty_uebersicht($benutzerId);
}
if ($tab === 'pass') {
    $pass = member_digital_pass($benutzerId);
    $qrSvg = qr_svg_erzeugen((string)$pass['qr_code'], 150);
}
if ($tab === 'watchlist') {
    $merkliste = merkliste_filme($benutzerId);
}
if ($tab === 'journal') {
    require_once __DIR__ . '/../includes/statistics_lib.php';
    $journal = member_journal_eintraege($benutzerId);
    $stats = member_statistik($benutzerId);
    $empfehlungen = member_empfehlungen($benutzerId);
    $diagramme = member_journal_diagramme($benutzerId);
    $journalMonateSvg = stat_svg_balken($diagramme['monate']);
    $journalGenreSvg = stat_svg_balken($diagramme['genre'], '#198754');
}
if ($tab === 'group') {
    // Rev. 80: Gruppenkino moved to the public route (?seite=gruppenkino) — no member tab anymore.
    $gruppenRedirect = true;
}
if ($tab === 'receipts') {
    // Rev. 69 (Slice 3): member's own invoices with PDF preview/download.
    $meineBelege = [];
    try {
        $stmt = pdo()->prepare(
            'SELECT re.ID_Rechnung, re.RechnungsNummer, re.Datum, re.BetragBrutto, re.Status, re.PdfPfad,
                    r.BuchungsNummer
               FROM Rechnung re
               JOIN Reservierung r ON r.ID_Reservierung = re.ID_Reservierung
              WHERE r.ID_Benutzer = ?
              ORDER BY re.ID_Rechnung DESC
              LIMIT 100'
        );
        $stmt->execute([$benutzerId]);
        $meineBelege = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        $meineBelege = [];
    }
}
if ($tab === 'profile') {
    // Rev. 66: defensive PDO handling — profile columns (Land, …) are added by
    // app/sql/11_slice01_schema_sync.sql on legacy databases.
    try {
        $stmt = pdo()->prepare(
            'SELECT Land, SprachPraeferenz, FavoritenGenres, BevorzugterSaal,
                    NewsletterOptIn, PushOptIn, Plz
               FROM Benutzer WHERE ID_Benutzer = ?'
        );
        $stmt->execute([$benutzerId]);
        $profil = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException $e) {
        error_log('[member] Profil-Spalten degrade: ' . $e->getMessage());
        $profil = [];
    }
    $saalListe = pdo()->query('SELECT ID_Saal, Name, Typ FROM Saal ORDER BY ID_Saal')
        ->fetchAll(PDO::FETCH_ASSOC);
    // Rev. 67 (WP1): seat preferences are part of the profile tab now.
    $praeferenzen = member_sitzpraeferenzen($benutzerId);
}

$renderView = true;

