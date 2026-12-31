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

$meineRolle = (string)(benutzer()['role'] ?? 'kunde');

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

// Rev. 45 (G5-03) + Rev. 92: dashboard quick stats ("Kennzahlen") and the
// task list ("Was ist jetzt zu tun?") — permission-based only, best-effort.
// Rev. 94: unified 4-card KPI grid (merged the former 5-box "Kennzahlen auf
// einen Blick" and the 4-box "Was ist jetzt zu tun?" grids):
//   1. Verkaufte Tickets heute      2. Aktuelle Auslastung der Säle
//   3. Nächste anstehende Vorstellungen   4. Offene Reservierungen
// Remaining counters stay in the compact task list ($aufgaben) only.
$kennzahlen = [];
$aufgaben = [];
try {
    if (hat_recht('bookings.view') || hat_recht('screenings.manage')) {
        $ticketsHeute = (int)pdo()->query(
            'SELECT COUNT(*) AS n FROM reservation_seats rs
               JOIN screenings s ON s.screening_id = rs.screening_id
              WHERE s.date = CURDATE()'
        )->fetch(PDO::FETCH_ASSOC)['n'];
        $kapazitaet = (int)pdo()->query('SELECT COUNT(*) AS n FROM seats')
            ->fetch(PDO::FETCH_ASSOC)['n'];
        $auslastung = $kapazitaet > 0 ? (int)round(100 * $ticketsHeute / $kapazitaet) : 0;
        $kennzahlen[] = ['label' => __t('Verkaufte Tickets heute', 'Tickets sold today'),
                         'wert' => $ticketsHeute, 'link' => seite('admin_statistics'), 'icon' => 'ticket'];
        $kennzahlen[] = ['label' => __t('Aktuelle Auslastung der Säle', 'Current hall occupancy'),
                         'wert' => $auslastung . ' %', 'link' => seite('admin_statistics'), 'icon' => 'seat'];
    }
    // Phase II S2-002 (F-036): revenue today · open drawer · webhook failures.
    // Live SQL with a 30 s TTL cache (query_cache_holen); drilldown via ?kpi=.
    require_once __DIR__ . '/../includes/query_cache.php';
    if (hat_recht('accounting.view') || hat_recht('bookings.view')) {
        $umsatzHeute = (float)query_cache_holen('mgmt_kpi_umsatz_heute', 30, static function (): float {
            return (float)pdo()->query(
                "SELECT COALESCE(SUM(amount), 0) AS s FROM payments
                  WHERE status = 'bestätigt' AND created_at >= CURDATE()"
            )->fetch(PDO::FETCH_ASSOC)['s'];
        });
        $kennzahlen[] = ['label' => __t('Umsatz heute', 'Revenue today'),
                         'wert' => number_format($umsatzHeute, 2, ',', '.') . ' €',
                         'link' => seite('admin_accounting', ['kpi' => 'umsatz']), 'icon' => 'ticket'];
        $offeneKassen = (int)query_cache_holen('mgmt_kpi_open_drawer', 30, static function (): int {
            return (int)pdo()->query(
                "SELECT COUNT(*) AS n FROM pos_sessions WHERE status = 'offen'"
            )->fetch(PDO::FETCH_ASSOC)['n'];
        });
        $kennzahlen[] = ['label' => __t('Offene Kassen', 'Open drawers'),
                         'wert' => $offeneKassen,
                         'link' => seite('admin_accounting', ['kpi' => 'kassen']), 'icon' => 'ticket'];
    }
    if (hat_recht('webhooks.manage') || hat_recht('api.manage')) {
        $webhookFails = (int)query_cache_holen('mgmt_kpi_webhook_fail', 30, static function (): int {
            return (int)pdo()->query('SELECT COUNT(*) AS n FROM webhook_queue')
                ->fetch(PDO::FETCH_ASSOC)['n'];
        });
        $kennzahlen[] = ['label' => __t('Webhook-Warteschlange', 'Webhook failures (queue)'),
                         'wert' => $webhookFails,
                         'link' => seite('admin_webhooks', ['kpi' => 'webhooks']), 'icon' => 'info'];
    }
    if (hat_recht('screenings.manage')) {
        $heuteVorstellungen = (int)pdo()->query(
            'SELECT COUNT(*) AS n FROM screenings WHERE date = CURDATE()'
        )->fetch(PDO::FETCH_ASSOC)['n'];
        $kennzahlen[] = ['label' => __t('Nächste anstehende Vorstellungen', 'Upcoming screenings'),
                         'wert' => $heuteVorstellungen, 'link' => seite('admin_schedule'), 'icon' => 'calendar'];
    }
    if (hat_recht('bookings.view')) {
        $offeneRes = (int)pdo()->query(
            "SELECT COUNT(*) AS n FROM reservations
              WHERE status = 'reserviert'
                AND screening_id IN (SELECT screening_id FROM screenings WHERE date >= CURDATE())"
        )->fetch(PDO::FETCH_ASSOC)['n'];
        $aufgaben[] = ['label' => 'Offene Reservierungen (heute + Zukunft)', 'anzahl' => $offeneRes,
                       'link' => seite('admin_reservations'), 'btn' => 'Reservierungen öffnen',
                       'urgent' => false];
        $kennzahlen[] = ['label' => __t('Offene Reservierungen', 'Open reservations'),
                         'wert' => $offeneRes, 'link' => seite('admin_reservations'), 'icon' => 'seat'];
    }
    if (hat_recht('guestbook.moderate')) {
        $neueRez = (int)pdo()->query(
            'SELECT COUNT(*) AS n FROM reviews WHERE created_at >= (NOW() - INTERVAL 7 DAY)'
        )->fetch(PDO::FETCH_ASSOC)['n'];
        // Rev. 95: moderation entries are urgent alerts (accent button) when new
        // entries are waiting; all other routine counters stay neutral.
        $aufgaben[] = ['label' => 'Neue Rezensionen/Gästebuch-Einträge (7 Tage)', 'anzahl' => $neueRez,
                       'link' => seite('admin_guestbook'), 'btn' => 'Gästebuch moderieren',
                       'urgent' => $neueRez > 0];
    }
    if (hat_recht('vouchers.redeem')) {
        $offeneGut = (int)pdo()->query(
            "SELECT COUNT(*) AS n FROM vouchers WHERE status = 'offen'"
        )->fetch(PDO::FETCH_ASSOC)['n'];
        $aufgaben[] = ['label' => 'Offene Gutscheine', 'anzahl' => $offeneGut,
                       'link' => seite('admin_vouchers'), 'btn' => 'Gutscheine prüfen',
                       'urgent' => false];
    }
    if (hat_recht('invoices.view') || hat_recht('receipts.preview')) {
        $zahlungen = (int)pdo()->query(
            "SELECT COUNT(*) AS n FROM payments
              WHERE status = 'bestätigt' AND created_at >= (NOW() - INTERVAL 7 DAY)"
        )->fetch(PDO::FETCH_ASSOC)['n'];
        $aufgaben[] = ['label' => 'Bestätigte Zahlungen (7 Tage)', 'anzahl' => $zahlungen,
                       'link' => seite('admin_receipts'), 'btn' => 'Belege ansehen',
                       'urgent' => false];
    }
} catch (Throwable) {
    $aufgaben = [];
}

// Rev. 92: fast-access widgets — permission-filtered deep-links of the most
// frequent Management Center workspaces.
$schnellzugriff = [];
$mcWidgetKatalog = [
    // Rev. 94: action-oriented quick-access bar (+ Neue Vorstellung · Ticket
    // scannen · Kasse öffnen, then the frequent workspaces).
    ['admin_schedule', 'screenings.manage', ['+ Neue Vorstellung', '+ New screening'], 'plus'],
    ['admin_scan', 'tickets.scan', ['Ticket scannen', 'Ticket scan'], 'ticket'],
    ['admin_pos', 'pos.use', ['Kasse öffnen', 'Open register'], 'ticket'],
    ['admin_films', 'films.manage', ['Filme', 'Films'], 'film'],
    ['admin_reservations', 'bookings.view', ['Reservierungen', 'Reservations'], 'seat'],
    ['admin_launcher', null, ['Services & Launcher', 'Services & launcher'], 'key'],
    ['my_account', null, ['Mein Konto', 'My account'], 'user'],
];
foreach ($mcWidgetKatalog as [$mcRoute, $mcRecht, [$mcDe, $mcEn], $mcIco]) {
    if ($mcRecht === null || hat_rolle('mgmt') || hat_recht((string)$mcRecht)) {
        $schnellzugriff[] = ['label' => __t($mcDe, $mcEn), 'link' => seite($mcRoute), 'icon' => $mcIco];
    }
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

// Rev. 103: restore the Admin Overview ("Admin-Übersicht") as the primary
// block of Start & Übersicht — system health, user/sync stats, quick admin
// actions and service status cards. RBAC-gated (mgmt or admin rights only).
require_once __DIR__ . '/../includes/admin_overview.php';
$adminUebersicht = admin_overview_darf() ? admin_overview_daten() : null;

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
