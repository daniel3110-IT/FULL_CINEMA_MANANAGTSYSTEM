<?php

/**
 * API dispatcher part B: ops/admin endpoints (ki_status … default 404).
 * Extracted from app/api/index.php (Phase II S3-006 split) — the switch
 * cases call api_out()/api_fehler() (never return); unmatched endpoints
 * fall through to the next dispatcher part.
 */

declare(strict_types=1);

function api_dispatch_b(string $endpunkt, string $ip, string $v1Arg): void
{
    switch ($endpunkt) {
    case 'ki_status':
        api_loggen($ip, 'ki_status', true);
        $registryJson = json_decode(konfiguration('ai_provider', ''), true);
        $kiEndpoint   = trim(konfiguration('ki_endpoint', ''));
        api_out(200, [
            'aktiv'            => konfiguration('ki_aktiv', '1') === '1',
            'modell'           => konfiguration('ki_modell', ''),
            'embedding_modell' => konfiguration('ki_embedding_modell', ''),
            'endpoint_gesetzt' => $kiEndpoint !== '',
            'registry_bereiche' => is_array($registryJson) ? array_keys($registryJson) : [],
            'registry_quelle'  => is_array($registryJson)
                ? 'ai_provider'
                : ($kiEndpoint !== '' ? 'ki_* (Fallback)' : 'leer'),
        ]);
        // no break needed (api_out ends the request, return type never).

    case 'umsatz':
        $von = api_datum('von', date('Y-m-d', strtotime('-30 day')));
        $bis = api_datum('bis', date('Y-m-d'));
        api_loggen($ip, 'umsatz', true);
        $stmt = pdo()->prepare(
            "SELECT DATE(r.updated_at) AS Tag, COUNT(*) AS Buchungen,
                    COALESCE(SUM(r.total_price), 0) AS Umsatz,
                    COALESCE(SUM(r.status = 'storniert'), 0) AS Stornos
             FROM reservations r
             WHERE r.updated_at BETWEEN ? AND ?
             GROUP BY DATE(r.updated_at)
             ORDER BY Tag"
        );
        // Rev. P2 (B-09): DATETIME upper bound must include the end day.
        $stmt->execute([$von . ' 00:00:00', $bis . ' 23:59:59']);
        api_out(200, ['von' => $von, 'bis' => $bis, 'umsatz' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        // no break needed (api_out ends the request, return type never).

    case 'lager':
        api_loggen($ip, 'lager', true);
        $zeilen = pdo()->query(
            'SELECT id, category, name, size_label, volume_ml, weight_grams, price, is_active
             FROM snacks ORDER BY category, name'
        )->fetchAll(PDO::FETCH_ASSOC);
        api_out(200, ['snacks' => $zeilen]);

    // Rev. 24: payment transactions (CRM/ERP exchange, POS)
    case 'zahlungen':
        $von = api_datum('von', date('Y-m-d', strtotime('-30 day')));
        $bis = api_datum('bis', date('Y-m-d'));
        api_loggen($ip, 'zahlungen', true);
        $stmt = pdo()->prepare(
            'SELECT z.id, z.reservation_id, r.booking_number, z.provider, z.mode,
                    z.transaction_id, z.amount, z.currency, z.status, z.created_at
             FROM payments z
             LEFT JOIN reservations r ON r.reservation_id = z.reservation_id
             WHERE z.created_at BETWEEN ? AND ?
             ORDER BY z.created_at DESC
             LIMIT 1000'
        );
        // Rev. P2 (B-09): z.created_at is DATETIME – include the end day fully.
        $stmt->execute([$von . ' 00:00:00', $bis . ' 23:59:59']);
        api_out(200, ['von' => $von, 'bis' => $bis,
                      'zahlungen' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);

    // Rev. 24: invoices (receipt/confirmation data for CRM data exchange)
    case 'rechnungen':
        $von = api_datum('von', date('Y-m-d', strtotime('-90 day')));
        $bis = api_datum('bis', date('Y-m-d'));
        api_loggen($ip, 'rechnungen', true);
        $stmt = pdo()->prepare(
            'SELECT re.id, re.invoice_number, re.reservation_id, r.booking_number,
                    re.customer_number, re.type, re.net_amount, re.tax_amount, re.gross_amount,
                    re.date, re.status, re.pdf_path
             FROM invoices re
             LEFT JOIN reservations r ON r.reservation_id = re.reservation_id
             WHERE re.date BETWEEN ? AND ?
             ORDER BY re.date DESC
             LIMIT 1000'
        );
        $stmt->execute([$von, $bis]);
        api_out(200, ['von' => $von, 'bis' => $bis,
                      'rechnungen' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);

    // Rev. 27: Mitgliedschaften (CRM/Kassen-Export; ?status=alle|aktiv|gekuendigt)
    case 'mitglieder':
        $statusFilter = strtolower(trim((string)($_GET['status'] ?? 'aktiv')));
        if (!in_array($statusFilter, ['aktiv', 'gekuendigt', 'abgelaufen', 'alle'], true)) {
            $statusFilter = 'alle';
        }
        api_loggen($ip, 'mitglieder', true);
        $sql = 'SELECT a.id, a.member_id, b.customer_number, a.type, a.status,
                       a.start_date, a.valid_until, a.price, a.transaction_id
                FROM subscriptions a JOIN members b ON b.member_id = a.member_id';
        if ($statusFilter !== 'alle') {
            $sql .= ' WHERE a.status = ?';
        }
        $sql .= ' ORDER BY a.id DESC LIMIT 1000';
        $stmt = pdo()->prepare($sql);
        $stmt->execute($statusFilter !== 'alle' ? [$statusFilter] : []);
        api_out(200, ['status_filter' => $statusFilter,
                      'mitglieder' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);

    // Rev. 29: security hardening status (operational transparency; no secrets)
    case 'security':
        api_loggen($ip, 'security', true);
        $headersAktiv = konfiguration('security_headers_aktiv', '1') === '1';
        api_out(200, [
            'version'      => 'rev29',
            'headers_suite' => $headersAktiv ? 'aktiv' : 'aus',
            'hsts'         => konfiguration('security_hsts_aktiv', '0') === '1',
            'csp'          => konfiguration('security_csp_aktiv', '0') === '1',
            'fest_integriert' => [
                'session_start_secure', 'csrf_token', 'login_versuch_limit',
                'audit_log', 'api_token_rate_limit',
            ],
        ]);
        // no break needed (api_out ends the request, return type never).

    // Rev. 29: icon inventory (available sprite.svg names for widgets/integrations)
    case 'icons':
        api_loggen($ip, 'icons', true);
        $jsonPfad = __DIR__ . '/../assets/img/icons/icons.json';
        $namen = [];
        if (is_file($jsonPfad)) {
            $daten = json_decode((string)file_get_contents($jsonPfad), true);
            if (is_array($daten)) {
                $namen = array_keys($daten);
                sort($namen);
            }
        }
        api_out(200, ['anzahl' => count($namen), 'icons' => $namen]);
        // no break needed (api_out ends the request, return type never).

    case 'benutzer':
        // GDPR-compliant customer export – only with legal basis/data processing agreement.
        api_loggen($ip, 'benutzer', true);
        $zeilen = pdo()->query(
            'SELECT member_id, email, name, role, is_active, created_at,
                    membership_type, member_until
             FROM members ORDER BY member_id'
        )->fetchAll(PDO::FETCH_ASSOC);
        api_out(200, ['benutzer' => $zeilen]);
        // no break needed (api_out ends the request, return type never).

    // ---------------- Rev. 33: IAM (OpenLDAP) + Groupware (Nextcloud) --------
    case 'ldap_gruppen':
        require_once __DIR__ . '/../includes/ldap_client.php';
        $ldapR = (new LdapClient())->gruppen();
        api_loggen($ip, 'ldap_gruppen', $ldapR['ok']);
        if (!$ldapR['ok']) {
            api_fehler(503, api_t('LDAP nicht verfügbar: ', 'LDAP unavailable: ') . $ldapR['error']);
        }
        api_out(200, ['gruppen' => $ldapR['data']]);
        // no break needed (api_out ends the request, return type never).

    case 'ldap_benutzer':
        require_once __DIR__ . '/../includes/ldap_client.php';
        $ldapB = (new LdapClient())->benutzer('(objectClass=inetOrgPerson)', 200);
        api_loggen($ip, 'ldap_benutzer', $ldapB['ok']);
        if (!$ldapB['ok']) {
            api_fehler(503, api_t('LDAP nicht verfügbar: ', 'LDAP unavailable: ') . $ldapB['error']);
        }
        api_out(200, ['benutzer' => $ldapB['data']]);
        // no break needed (api_out ends the request, return type never).

    case 'nc_dateien':
        require_once __DIR__ . '/../includes/nextcloud_client.php';
        $pfad = trim((string)($_GET['pfad'] ?? 'Cinehaus'));
        $ncD  = (new NextcloudClient())->davListe($pfad);
        api_loggen($ip, 'nc_dateien', $ncD['ok']);
        if (!$ncD['ok']) {
            api_fehler(503, api_t('Nextcloud nicht verfügbar: ', 'Nextcloud unavailable: ') . $ncD['error']);
        }
        api_out(200, ['pfad' => $pfad, 'dateien' => $ncD['data']]);
        // no break needed (api_out ends the request, return type never).

    case 'nc_kalender':
        require_once __DIR__ . '/../includes/nextcloud_client.php';
        $ncK = (new NextcloudClient())->kalenderListe();
        api_loggen($ip, 'nc_kalender', $ncK['ok']);
        if (!$ncK['ok']) {
            api_fehler(503, api_t('Nextcloud nicht verfügbar: ', 'Nextcloud unavailable: ') . $ncK['error']);
        }
        api_out(200, ['kalender' => $ncK['data']]);
        // no break needed (api_out ends the request, return type never).

    // Rev. 46 (M4): film ratings aggregate + approved reviews (read-only).
    // GET api/index.php?endpunkt=film_ratings&film=<film_id>
    case 'film_ratings':
        $filmId = filter_var($_GET['film'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($filmId === false) {
            api_loggen($ip, 'film_ratings', false);
            api_fehler(400, api_t(
            'Parameter film fehlt oder ist ungültig (Ganzzahl > 0).',
            'Parameter film missing or invalid (integer > 0).'
        ));
        }
        $stmt = pdo()->prepare(
            "SELECT COUNT(*) AS anzahl, AVG(rating) AS durchschnitt
               FROM reviews
              WHERE film_id = ? AND status = 'approved' AND rating IS NOT NULL"
        );
        $stmt->execute([$filmId]);
        $agg = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $anzahl = (int)($agg['anzahl'] ?? 0);
        $schnitt = $anzahl > 0 ? round((float)$agg['durchschnitt'], 2) : null;
        $stmt = pdo()->prepare(
            "SELECT id AS ID_Bewertung, name, rating, text, created_at
               FROM reviews
              WHERE film_id = ? AND status = 'approved' AND rating IS NOT NULL
              ORDER BY id DESC LIMIT 100"
        );
        $stmt->execute([$filmId]);
        api_loggen($ip, 'film_ratings', true);
        api_out(200, [
            'film'         => (int)$filmId,
            'anzahl'       => $anzahl,
            'durchschnitt' => $schnitt,
            'bewertungen'  => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ]);
        // no break needed (api_out ends the request, return type never).

    // Rev. 46 (M-5): Cast/Crew personalities (read-only; optional ?film=<id>).
    case 'persoenlichkeiten':
        api_loggen($ip, 'persoenlichkeiten', true);
        $filmFilter = filter_var($_GET['film'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        require_once __DIR__ . '/../includes/personalities.php';
        $liste = $filmFilter !== false
            ? film_persoenlichkeiten((int)$filmFilter, false)
            : alle_persoenlichkeiten(false);
        api_out(200, ['persoenlichkeiten' => $liste]);
        // no break needed (api_out ends the request, return type never).

    default:
        // Rev. 47 (H-4): $endpunkt is normalised to a non-empty string above, so
        // the fallback label is unreachable (phpstan: notIdentical.alwaysTrue).
        api_loggen($ip, $endpunkt, false);
        api_fehler(404, api_t(
            'Unbekannter Endpunkt. Verfügbar: health, filme, film, vorstellungen, '
            . 'reservierungen, reservierung, umsatz, lager, saele, specials, vouchers, '
            . 'benutzer, zahlungen, rechnungen, mitglieder, security, icons, ki_status, '
            . 'ldap_gruppen, ldap_benutzer, nc_dateien, nc_kalender, archiv, persoenlichkeiten, '
            . 'film_ratings.',
            'Unknown endpoint. Available: health, filme, film, vorstellungen, '
            . 'reservierungen, reservierung, umsatz, lager, saele, specials, vouchers, '
            . 'benutzer, zahlungen, rechnungen, mitglieder, security, icons, ki_status, '
            . 'ldap_gruppen, ldap_benutzer, nc_dateien, nc_kalender, archiv, persoenlichkeiten, '
            . 'film_ratings.'
        ));
    }
}
