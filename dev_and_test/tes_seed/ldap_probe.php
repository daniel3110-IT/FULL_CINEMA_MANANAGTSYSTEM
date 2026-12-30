<?php

/**
 * CLI: LDAP-Selbsttest (Rev. 39, T-502 – small, no DB writes).
 *
 *   php dev_and_test/tes_seed/ldap_probe.php [uid|mail]
 *
 * Checks: flag, extension, service bind, person lookup, groups of the account.
 * Exit 0 = all OK · 1 = error (for CI/support).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/ldap_probe.php\n");
}

require __DIR__ . '/../../app/includes/integrations.php';
require __DIR__ . '/../../app/includes/ldap_client.php';

$kennung = $argv[1] ?? 'l.bergmann';   // Rev. 43: LDAP-uid = f.lastname (Default)
printf(
    "LDAP aktiv:       %s (Quelle: %s)\n",
    ldap_ist_aktiv() ? 'JA' : 'NEIN',
    ldap_aktiv_quelle()
);
printf(
    "Konfiguration:    %s (%s:%d, Base %s)\n",
    ldap_konfig()['quelle'],
    ldap_konfig()['host'],
    (int)ldap_konfig()['port'],
    ldap_konfig()['base_dn']
);

$ldap = new LdapClient();
printf("Extension ldap:   %s\n", $ldap->extensionVerfuegbar() ? 'vorhanden' : 'FEHLT');
printf("Service-Bind:     %s\n", $ldap->isConfigured() ? 'konfiguriert' : 'nicht konfiguriert');

$status = $ldap->testVerbindung();
printf("Verbindungstest:  %s %s\n", $status['ok'] ? 'OK' : 'FEHLER', $status['error']);

if ($status['ok']) {
    $treffer = $ldap->findePerson($kennung);
    if ($treffer['ok'] && $treffer['data'] !== null) {
        printf(
            "Person:           %s (%s) DN=%s\n",
            $treffer['data']['cn'],
            $treffer['data']['uid'],
            $treffer['data']['dn']
        );
        printf(
            "Gruppen:          %s\n",
            implode(', ', $ldap->gruppenVon((string)$treffer['data']['dn'])) ?: '-'
        );
    } else {
        printf(
            "Person '%s': %s\n",
            $kennung,
            $treffer['ok'] ? 'nicht gefunden' : 'Suche fehlgeschlagen'
        );
    }
}
exit($status['ok'] ? 0 : 1);
