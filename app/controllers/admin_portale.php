<?php

/**
 * Controller: admin_portale (Rev. 72 / Slice 2) — Management-Interface
 * "Externe Portale" (relocated from the Admin-Interface; was the
 * "Nextcloud-Portal (Rev. 33 – ohne Medienbruch)" block).
 *
 * STRICT VISIBILITY RULE: only LDAP-authenticated accounts may open this page
 * (Benutzer.AuthQuelle = 'ldap'). Local/non-LDAP accounts receive 403 — the
 * navigation entry is additionally hidden in includes/management_nav.php.
 *
 * The portal list comes from the extensible registry in
 * includes/externe_portale.php (externe_portale()).
 */

declare(strict_types=1);

requireRolle('mitarbeiter');
require_once __DIR__ . '/../includes/externe_portale.php';
require_once __DIR__ . '/../includes/integrations.php';   // Phase II S2-008: status card data

if (!ist_ldap_benutzer()) {
    http_response_code(403);
    echo '<main class="ch-container ch-stack">'
       . '<h1>' . e(__t('Zugriff verweigert (403)', 'Access denied (403)')) . '</h1>'
       . '<p>' . e(__t(
           'Externe Portale sind ausschließlich für LDAP-Konten sichtbar.',
           'External portals are visible to LDAP accounts only.'
       )) . '</p>'
       . '<p><a class="ch-btn ch-btn--primary" href="' . e(seite('management')) . '">'
       . e(__t('← Zurück zum Management-Interface', '← Back to Management Interface'))
       . '</a></p></main>';
    exit;
}

$portale = externe_portale();

$renderView = true;
