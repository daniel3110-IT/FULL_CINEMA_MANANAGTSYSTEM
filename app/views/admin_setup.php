<?php

/**
 * View: admin_setup (Rev. 83 S21) — operator setup & demo-data wizard v1
 * (read-only readiness dashboard + canonical operator CLI commands).
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

$dbZelle = $setupConn['db']
    ? '✅ ' . e(__t('erreichbar', 'reachable'))
    : '⛔ ' . e(__t('nicht erreichbar — Schema-Import ausführen',
        'unreachable — run the schema import'));
$filmeZelle = $setupConn['film_count'] > 0
    ? '✅ ' . e(__t('Demo-/Katalogdaten vorhanden', 'demo/catalogue data present'))
    : '— ' . e(__t('leere Installation (Clean-Mode)', 'clean installation (clean mode)'));
$schichtZelle = $setupConn['shifts_table']
    ? '✅ ' . e(__t('vorhanden', 'present'))
    : '⛔ ' . e(__t('fehlt — Schema-Import ausführen',
        'missing — run the schema import'));
$webadminZelle = $setupConn['webadmin']
    ? '✅ ' . e(__t('vorhanden', 'present'))
    : '⛔ ' . e(__t('fehlt — ensure_webadmin.php ausführen',
        'missing — run ensure_webadmin.php'));
$opHinweis = e(__t(
    'Alle schreibenden Aktionen laufen bewusst über die CLI (nie über das Web).'
    . ' Vor „reset“ immer zuerst ein Backup erstellen.',
    'All mutating actions deliberately run via CLI (never from the web).'
    . ' Always take a backup before any "reset".'
));

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header(__t('Setup & Demo-Daten', 'Setup & demo data')) ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Umgebungs-Status', 'Environment status')) ?></h2>
    <table class="ch-table">
        <tbody>
            <tr>
                <th><?= e(__t('Datenbank', 'Database')) ?></th>
                <td><?= $dbZelle ?></td>
            </tr>
            <tr>
                <th><?= e(__t('Demo-Daten (Filme)', 'Demo data (films)')) ?></th>
                <td><?= $setupConn['film_count'] ?> <?= $filmeZelle ?></td>
            </tr>
            <tr>
                <th><?= e(__t('Benutzerkonten', 'User accounts')) ?></th>
                <td><?= $setupConn['user_count'] ?></td>
            </tr>
            <tr>
                <th><?= e(__t('Schema Rev. 83 (Tabelle Schicht)', 'Schema Rev. 83 (Schicht table)')) ?></th>
                <td><?= $schichtZelle ?></td>
            </tr>
            <tr>
                <th><?= e(__t('Website-Admin-Konto (cinewebadmin)', 'Website-Admin account (cinewebadmin)')) ?></th>
                <td><?= $webadminZelle ?></td>
            </tr>
        </tbody>
    </table>
</section>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Integrations-Flags', 'Integration flags')) ?></h2>
    <table class="ch-table">
        <tbody>
        <?php foreach ($setupFlags as $flagName => $flagOn) : ?>
            <tr>
                <th><code><?= e((string)$flagName) ?></code></th>
                <td><?= $flagOn ? '✅ ' . e(__t('aktiv', 'on')) : '⛔ ' . e(__t('aus', 'off')) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Operator-Befehle (Dev/Test)', 'Operator commands (Dev/Test)')) ?></h2>
    <p class="ch-text-muted"><?= $opHinweis ?></p>
<pre><code># 1) Schema (idempotent, root)
mariadb -u root &lt; app/sql/cinehausdb.sql

# 2) Website-Admin-Konto anlegen / rotieren
php dev_and_test/tes_seed/ensure_webadmin.php --login=cinewebadmin --password=&lt;min10chars&gt;

# 3) Demo-Daten (Dev/Test, hard dev-guard)
bash dev_and_test/bin/demo.sh status
bash dev_and_test/bin/demo.sh seed
bash dev_and_test/tools_dev/backup_cinehaus.sh          # backup FIRST
bash dev_and_test/bin/demo.sh reset --yes               # destructive

# 4) Clean-Install (Produktion, Mode A)
php dev_and_test/tes_seed/install_clean.php --login=admin@example.org --password=&lt;min10chars&gt;

# 5) Qualitäts-Gates
python3 dev_and_test/tools_dev/code_audit.py
python3 -m unittest discover -s dev_and_test/tests -p 'test_rev83_*.py'</code></pre>
</section>
