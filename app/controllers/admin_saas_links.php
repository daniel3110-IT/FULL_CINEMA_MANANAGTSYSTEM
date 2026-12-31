<?php

/**
 * Controller: admin_saas_links — Management-Interface view of configured
 * external systems with group gating (Rev. 60B, T3.4).
 */

declare(strict_types=1);

requireRolle('mitarbeiter');
require_once __DIR__ . '/../includes/external_links.php';
require_once __DIR__ . '/../includes/externe_portale.php';   // Rev. 81: ist_ldap_benutzer()
require_once __DIR__ . '/../includes/integrations.php';   // Phase II S2-008: status card data

$links = externe_links_fuer_mich();

// Rev. 81: cross-links for the page (configuration for admins, portals for LDAP accounts).
$darfExterneServices = hat_rolle('mgmt');
$istLdapKonto = ist_ldap_benutzer();

$renderView = true;
