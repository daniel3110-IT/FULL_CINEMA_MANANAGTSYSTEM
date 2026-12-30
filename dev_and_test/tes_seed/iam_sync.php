<?php

/**
 * CLI: IAM-Synchronisation (Rev. 39, AUDIT §6.8 / T-506; Rev. 45: Logik in
 * app/includes/iam_sync_lib.php – also used by the admin button G7-05).
 *
 *   php dev_and_test/tes_seed/iam_sync.php --pull       LDAP-Gruppen → MitarbeiterRolle
 *   php dev_and_test/tes_seed/iam_sync.php --push       lokale Personal-Konten → LDAP
 *   --dry-run                              plan only, write nothing
 *
 * Rev. 49: `--mailcow` (Mailcow alias sync) removed – Mailcow is no longer in the system.
 *
 * Regeln:
 *   - pull overwrites ONLY rows with Quelle='ldap' (R-04, no split-brain).
 *   - push takes users with LdapSyncOffen=1 (LDAP was off) and AuthQuelle
 *     'lokal'; conflicts (same uid, different mail) are logged, the
 *     affected account remains unchanged.
 *   - idempotent: second run = 0 changes.
 *   - without LDAP flag/connection: exit 0 with a clear message (cron-safe).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/iam_sync.php\n");
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/integrations.php';
require __DIR__ . '/../../app/includes/ldap_client.php';
require __DIR__ . '/../../app/includes/iam_sync_lib.php';

$opt = getopt('', ['pull', 'push', 'dry-run']);
$dry = isset($opt['dry-run']);
$modi = array_values(array_intersect(array_keys($opt), ['pull', 'push']));
if ($modi === []) {
    fwrite(STDERR, "Aufruf: php cli/iam_sync.php [--pull] [--push] [--dry-run]\n");
    exit(2);
}

if (!ldap_ist_aktiv()) {
    echo "LDAP ist AUS (Auto-Flag oder Admin-Schalter) – IAM-Sync übersprungen (Core bleibt unberührt).\n";
    exit(0);
}
$ldap = new LdapClient();
if (!$ldap->isConfigured()) {
    echo "LDAP nicht konfiguriert/erreichbar – IAM-Sync übersprungen.\n";
    exit(0);
}

// ---------------------------------------------------------------------------
// Execution
// ---------------------------------------------------------------------------
$start = microtime(true);
if (in_array('pull', $modi, true)) {
    $r = iam_pull($ldap, $dry);
    printf(
        "PULL: %d users checked, %d changed%s\n",
        $r['users'],
        $r['changed'],
        $dry ? ' (dry-run)' : ''
    );
}
if (in_array('push', $modi, true)) {
    $r = iam_push($ldap, $dry);
    printf(
        "PUSH: pending=%d created=%d updated=%d conflicts=%d%s\n",
        $r['pending'],
        $r['created'],
        $r['updated'],
        $r['conflicts'],
        $dry ? ' (dry-run)' : ''
    );
}
printf("IAM sync finished in %.2fs.\n", microtime(true) - $start);
exit(0);
