<?php

/**
 * Controller: management (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/management.php.
 * Management-Interface landing page (Rev. 30; Rev. 57 shell integration).
 *
 * The page renders inside the shared panel shell (includes/admin_panel_shell.php):
 * the sidebar comes from includes/management_nav.php, the landing view shows the
 * live KPIs, statistics, rights, open tasks and the staff AI tool. The former
 * "Bereiche" card grid (JSON key `verwaltung_bereiche`) was removed in Rev. 57 —
 * navigation lives exclusively in the sidebar menu.
 *
 * Role model (Rev. 30 hierarchy mgmt ⊇ mitarbeiter ⊇ kunde): reachable after
 * staff login (admins AND employees); customers never see it
 * (requireRolle('mitarbeiter')).
 */

declare(strict_types=1);

requireRolle('mitarbeiter');

$meineRolle = (string)(benutzer()['Rolle'] ?? 'kunde');

// Rev. 45 (G6-03): Employee-KI-Tool (Recht `ai.use`) – einfacher Assistent.
$kiToolFehler = null;
$kiToolAntwort = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aktion'] ?? '') === 'ki_assistent') {
    csrf_verify($_POST['csrf_token'] ?? null);
    requireRecht('ai.use');   // Rechteprüfung VOR der Nutzung
    $prompt = trim((string)($_POST['prompt'] ?? ''));
    if ($prompt === '' || mb_strlen($prompt) > 1000) {
        $kiToolFehler = 'Bitte eine Frage (1–1000 Zeichen) eingeben.';
    } else {
        require_once __DIR__ . '/../includes/ai.php';
        try {
            $resKi = ki_chat(
                [
                    ['role' => 'system', 'content' => 'Du bist der interne CINEHAUS-Mitarbeiter-Assistent. Antworte kurz und sachlich.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'chat'
            );
            $kiToolAntwort = (string)$resKi['antwort'];
        } catch (Throwable) {
            $kiToolFehler = 'KI nicht erreichbar oder nicht konfiguriert.';
        }
    }
}
$kiToolErlaubt = hat_recht('ai.use');

// Rev. 45 (G5-03): task-oriented home page – "What needs to be done now?" (permission-based only).
$aufgaben = [];
try {
    if (hat_recht('bookings.view')) {
        $offeneRes = (int)pdo()->query(
            "SELECT COUNT(*) AS n FROM Reservierung
              WHERE Status = 'reserviert'
                AND ID_Auffuehrung IN (SELECT ID_Auffuehrung FROM Auffuehrung WHERE Datum >= CURDATE())"
        )->fetch(PDO::FETCH_ASSOC)['n'];
        $aufgaben[] = ['label' => 'Offene Reservierungen (heute + Zukunft)', 'anzahl' => $offeneRes,
                       'link' => seite('admin_reservations'), 'btn' => 'Reservierungen öffnen'];
    }
    if (hat_recht('guestbook.moderate')) {
        $neueRez = (int)pdo()->query(
            'SELECT COUNT(*) AS n FROM gaestebuch WHERE Erstellt >= (NOW() - INTERVAL 7 DAY)'
        )->fetch(PDO::FETCH_ASSOC)['n'];
        $aufgaben[] = ['label' => 'Neue Rezensionen/Gästebuch-Einträge (7 Tage)', 'anzahl' => $neueRez,
                       'link' => seite('admin_guestbook'), 'btn' => 'Gästebuch moderieren'];
    }
    if (hat_recht('vouchers.redeem')) {
        $offeneGut = (int)pdo()->query(
            "SELECT COUNT(*) AS n FROM Gutschein WHERE Status = 'offen'"
        )->fetch(PDO::FETCH_ASSOC)['n'];
        $aufgaben[] = ['label' => 'Offene Gutscheine', 'anzahl' => $offeneGut,
                       'link' => seite('admin_vouchers'), 'btn' => 'Gutscheine prüfen'];
    }
    if (hat_recht('invoices.view') || hat_recht('receipts.preview')) {
        $zahlungen = (int)pdo()->query(
            "SELECT COUNT(*) AS n FROM Zahlung
              WHERE Status = 'bestätigt' AND Zeit >= (NOW() - INTERVAL 7 DAY)"
        )->fetch(PDO::FETCH_ASSOC)['n'];
        $aufgaben[] = ['label' => 'Bestätigte Zahlungen (7 Tage)', 'anzahl' => $zahlungen,
                       'link' => seite('admin_receipts'), 'btn' => 'Belege ansehen'];
    }
} catch (Throwable) {
    $aufgaben = [];
}
// Rev. 66 (Slice 3): the former "Meine Rechte (nur lesend)" card and its
// $meineRechteListe data were removed completely (client request).

// ---------------------------------------------------------------------------
// Rev. 66 (Slice 3): the "Kennzahlen & Statistiken" section (KPI cards,
// revenue trend, top films, hall occupancy) moved from this landing page
// into the Auswertung section (sidebar group "Auswertung" →
// controllers/admin_statistics.php, views/admin_statistics.php). The former
// KPI/statistik data ($kpi, $umsatzAchs, $topFilme, $saalAuslastung) is no
// longer computed here.
// ---------------------------------------------------------------------------

// Rev. 57: the former "Bereiche" card grid (verwaltung_bereiche JSON, target
// page map, role gates) and the inline sidebar navigation data were removed —
// the Management-Interface navigation is rendered by the unified panel shell
// from includes/management_nav.php (see includes/admin_panel_shell.php).

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
