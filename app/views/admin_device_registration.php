<?php

/**
 * View: admin_device_registration (Rev. 114) — Device Registration UI.
 * Pending pairing requests + registered device live status + management.
 *
 * @var array<int,array<string,mixed>> $pendingDevices
 * @var array<int,array<string,mixed>> $registeredDevices
 * @var array<int,string> $devRegErrors
 * @var string $devRegOk
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

/** Human label for a device type (from the extensible device-type registry). */
$devTypeLabel = static function (string $t): string {
    $defs = device_type_definitions();
    $def = $defs[strtoupper(trim($t))] ?? null;
    return $def !== null ? __t((string)$def['label'][0], (string)$def['label'][1]) : $t;
};

/** Launch URL for a registered device (direct instance launch via launch_route). */
$devLaunchUrl = static function (array $d): string {
    $id = (string)($d['id'] ?? '');
    $defs = device_type_definitions();
    $type = strtoupper((string)($d['device_type'] ?? 'DISPLAY'));
    $route = (string)($defs[$type]['launch_route'] ?? 'display');
    return seite($route, ['device' => $id]);
};

// Rev. 114: tabbed device registration driven by the extensible device-type
// registry — new device types get their own tab automatically.
$devDefs = device_type_definitions();
$devTypeKeys = array_keys($devDefs);
$pendingByType = array_fill_keys($devTypeKeys, []);
foreach ($pendingDevices as $d) {
    $pendingByType[strtoupper((string)$d['device_type'])][] = $d;
}
$registeredByType = array_fill_keys($devTypeKeys, []);
foreach ($registeredDevices as $d) {
    $registeredByType[strtoupper((string)$d['device_type'])][] = $d;
}

/** Render the pending pairing requests list for one device-type tab. */
$devRenderPending = static function (array $list) use ($devTypeLabel): void {
    if ($list === []) {
        echo '<p class="ch-muted">'
            . e(__t('Keine offenen Kopplungsanfragen.', 'No pending pairing requests.'))
            . '</p>';
        return;
    }
    echo '<div class="ch-stack">';
    foreach ($list as $d) {
        ?>
        <article class="ch-card ch-card--item">
            <p style="margin:0 0 0.5rem;">
                <span class="ch-badge"><?= e($devTypeLabel((string)$d['device_type'])) ?></span>
                <strong style="letter-spacing:0.08em;font-size:1.25rem;">
                    <?= e((string)$d['registration_key']) ?>
                </strong>
                <span class="ch-muted">
                    <?= e(__t('erstellt', 'created')) ?>:
                    <?= e((string)($d['created_at'] ?? '')) ?>
                </span>
            </p>
            <form method="post" class="ch-stack-inline">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="approve">
                <input type="hidden" name="registration_key"
                       value="<?= e((string)$d['registration_key']) ?>">
                <input class="ch-input" type="text" name="name" maxlength="100"
                       placeholder="<?= e(__t('Optionaler Gerätename', 'Optional device name')) ?>">
                <button class="ch-btn ch-btn--primary" type="submit">
                    <?= e(__t('Genehmigen & registrieren', 'Approve & register')) ?>
                </button>
            </form>
            <?php // Rev. 122: delete a single pending request (stale/mismatched key). ?>
            <form method="post" class="ch-inline-form"
                  onsubmit="return confirm('<?= e(__t(
                      'Kopplungsanfrage wirklich löschen?',
                      'Really delete this pairing request?'
                  )) ?>');">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="delete_pending">
                <input type="hidden" name="registration_key"
                       value="<?= e((string)$d['registration_key']) ?>">
                <button class="ch-btn ch-btn--small ch-btn--danger" type="submit">
                    <?= e(__t('Löschen', 'Delete')) ?>
                </button>
            </form>
        </article>
        <?php
    }
    echo '</div>';
};

/** Render the registered-devices list (live status + actions) for one tab. */
$devRenderRegistered = static function (array $list) use ($devTypeLabel, $devLaunchUrl): void {
    if ($list === []) {
        echo '<p class="ch-muted">' . e(__t('Noch keine registrierten Geräte.', 'No registered devices yet.')) . '</p>';
        return;
    }
    echo '<div class="ch-stack">';
    foreach ($list as $d) {
        $online = ($d['online'] ?? false) === true;
        $id = (string)$d['id'];
        $lastSeen = (string)($d['last_seen_at'] ?? '');
        ?>
        <article class="ch-card ch-card--item">
            <p style="margin:0 0 0.4rem;">
                <strong><?= e($id) ?></strong>
                <span class="ch-badge"><?= e($devTypeLabel((string)$d['device_type'])) ?></span>
                <span class="chip <?= $online ? 'chip--online' : 'chip--offline' ?>">
                    <?= $online ? e(__t('Online', 'Online')) : e(__t('Offline', 'Offline')) ?>
                </span>
                <span class="ch-muted">
                    <?= e(__t('Zuletzt gesehen', 'Last seen')) ?>:
                    <?= e($lastSeen !== '' ? $lastSeen : '—') ?>
                </span>
            </p>
            <p class="ch-muted" style="margin:0 0 0.5rem;">
                <?= e(__t('Name', 'Name')) ?>: <?= e((string)($d['name'] ?? '—')) ?> ·
                <?= e(__t('Schlüssel', 'Key')) ?>: <code><?= e((string)$d['registration_key']) ?></code>
            </p>
            <div class="ch-stack-inline" style="flex-wrap:wrap;">
                <a class="ch-btn ch-btn--small ch-btn--primary" target="_blank" rel="noopener"
                   href="<?= e($devLaunchUrl($d)) ?>">
                    <?= e(__t('Instanz starten', 'Launch instance')) ?> ↗
                </a>
                <form method="post" class="ch-stack-inline">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aktion" value="rename">
                    <input type="hidden" name="device_id" value="<?= e($id) ?>">
                    <input class="ch-input" type="text" name="name" maxlength="100"
                           value="<?= e((string)($d['name'] ?? '')) ?>"
                           placeholder="<?= e(__t('Neuer Name', 'New name')) ?>">
                    <button class="ch-btn ch-btn--small" type="submit">
                        <?= e(__t('Umbenennen', 'Rename')) ?>
                    </button>
                </form>
                <form method="post" class="ch-inline-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aktion" value="reset">
                    <input type="hidden" name="device_id" value="<?= e($id) ?>">
                    <button class="ch-btn ch-btn--small" type="submit">
                        <?= e(__t('Registrierung zurücksetzen', 'Reset registration')) ?>
                    </button>
                </form>
                <form method="post" class="ch-inline-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aktion" value="delete">
                    <input type="hidden" name="device_id" value="<?= e($id) ?>">
                    <button class="ch-btn ch-btn--small" type="submit">
                        <?= e(__t('Löschen', 'Delete')) ?>
                    </button>
                </form>
            </div>
        </article>
        <?php
    }
    echo '</div>';
};
?>
<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header(__t('Geräte-Registrierung', 'Device Registration')) ?>
<?php endif; ?>

<?= ch_page_feedback([], implode(' · ', $devRegErrors), $devRegOk) ?>

<?php
// Rev. 114: tabs + deep-links (?tab=<TYPE>) derived from the device-type registry.
$devTabs = [];
foreach ($devDefs as $type => $def) {
    $devTabs[(string)$type] = __t((string)$def['label'][0], (string)$def['label'][1]);
}
$devActiveTab = strtoupper(trim((string)($_GET['tab'] ?? '')));
if (!isset($devTabs[$devActiveTab])) {
    $devActiveTab = (string)($devTypeKeys[0] ?? 'POS');
}
?>
<div class="ch-tabs" data-devtabs>
    <?php foreach ($devTabs as $tabKey => $tabLabel) : ?>
        <button type="button"
                class="ch-btn ch-btn--small<?= $tabKey === $devActiveTab ? ' ch-btn--primary' : '' ?>"
                data-devtab="<?= e((string)$tabKey) ?>">
            <?= e($tabLabel) ?>
        </button>
    <?php endforeach; ?>
</div>

<?php foreach ($devTabs as $devType => $devTabLabel) : ?>
<div data-devpanel="<?= e((string)$devType) ?>"<?= $devType === $devActiveTab ? '' : ' hidden' ?>>
    <section class="ch-card ch-mb">
        <h2 class="ch-card__title">
            <?= e(__t('Ausstehende Kopplungsanfragen', 'Pending pairing requests')) ?>
            — <?= e($devTabLabel) ?>
        </h2>
        <p class="ch-text-muted">
            <?= e(__t(
                'Neue Instanzen zeigen auf ihrem Sperrbildschirm einen Registrierungsschlüssel. '
                . 'Schlüssel hier zuordnen, optional benennen und genehmigen – das Gerät erhält automatisch '
                . 'die nächste laufende ID (pos-0001, disp-0001, …).',
                'New instances show a registration key on their lock screen. '
                . 'Match the key here, optionally name the device and approve – it receives the next '
                . 'sequential ID automatically (pos-0001, disp-0001, …).'
            )) ?>
        </p>
        <?php if ($pendingByType[$devType] !== []) : ?>
        <?php // Rev. 115 (audit H1/H4): bulk approve + purge stale pairings (>24h). ?>
        <div class="ch-stack-inline" style="margin:0.4rem 0 0.8rem;flex-wrap:wrap;">
            <form method="post" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="bulk_approve">
                <button class="ch-btn ch-btn--small ch-btn--primary" type="submit">
                    <?= e(__t('Alle genehmigen', 'Approve all')) ?>
                </button>
            </form>
            <form method="post" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="purge_stale">
                <button class="ch-btn ch-btn--small" type="submit">
                    <?= e(__t('Veraltete entfernen (>24h)', 'Remove stale (>24h)')) ?>
                </button>
            </form>
        </div>
        <?php endif; ?>
        <?php $devRenderPending($pendingByType[$devType]); ?>
    </section>

    <section class="ch-card">
        <h2 class="ch-card__title">
            <?= e(__t('Registrierte Geräte', 'Registered devices')) ?>
            — <?= e($devTabLabel) ?>
        </h2>
        <p class="ch-text-muted">
            <?= e(__t(
                'Live-Status über 15-Sekunden-Heartbeat; offline nach mehr als 30 Sekunden ohne Lebenszeichen.',
                'Live status via 15-second heartbeat; offline after more than 30 seconds without a ping.'
            )) ?>
        </p>
        <?php $devRenderRegistered($registeredByType[$devType]); ?>
    </section>
</div>
<?php endforeach; ?>

<script>
<?php // Rev. 114 (follow-up): device-type tabs (POS first, then Displays). ?>
(() => {
    const tabs = document.querySelectorAll('[data-devtab]');
    const panels = document.querySelectorAll('[data-devpanel]');
    function show(name) {
        panels.forEach((p) => { p.hidden = p.getAttribute('data-devpanel') !== name; });
        tabs.forEach((b) => {
            b.classList.toggle('ch-btn--primary', b.getAttribute('data-devtab') === name);
        });
    }
    tabs.forEach((b) => b.addEventListener('click', () => show(b.getAttribute('data-devtab'))));
})();
</script>
