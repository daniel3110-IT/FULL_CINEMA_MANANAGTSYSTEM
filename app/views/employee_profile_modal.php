<?php

/**
 * View: employee_profile_modal (Rev. 102, Slice 3) — "Mein Profil"
 * self-service modal body fragment (AJAX: ?seite=employee_profile&modal=1,
 * rendered without the panel shell).
 *
 * 4 horizontal modal tabs with collapsible sub-cards (Rev. 95 accordion
 * pattern):
 *   1. Profil & Sicherheit      2. Persönliches & Rollen
 *   3. Zeit, Schichten & Urlaub 4. HR, Vertrag & Vorteile
 *
 * Variables: see controllers/employee_profile.php (+ controllers/my_account.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/ui_accordion.php';

$pmTabs = [
    'profil' => [__t('Profil & Sicherheit', 'Profile & Security'), 'shield'],
    'rollen' => [__t('Persönliches & Rollen', 'Personal & Roles'), 'user'],
    'zeit'   => [__t('Zeit, Schichten & Urlaub', 'Time, Shifts & Leave'), 'clock'],
    'hr'     => [__t('HR, Vertrag & Vorteile', 'HR, Contract & Benefits'), 'key'],
];
$pmActive = 'profil';

// HR value accessor (same closure as views/employee_profile.php).
$profilHrWert = static function (array $hr, string ...$keys): string {
    foreach ($keys as $key) {
        $wert = trim((string)($hr[$key] ?? ''));
        if ($wert !== '') {
            return $wert;
        }
    }
    return '—';
};
?>
<?php if ($fehler !== []) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e(implode(' ', $fehler)) ?></div>
<?php endif; ?>
<?php if ($erfolg !== []) : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e(implode(' ', array_filter($erfolg))) ?></div>
<?php endif; ?>

<div class="ch-pmodal">
    <div class="ch-pmodal__tabs" role="tablist"
         aria-label="<?= e(__t('Mein Profil Bereiche', 'My profile sections')) ?>">
        <?php foreach ($pmTabs as $pmKey => [$pmLabel, $pmIcon]) : ?>
            <button type="button" role="tab"
                    class="ch-pmodal__tab<?= $pmKey === $pmActive ? ' is-active' : '' ?>"
                    id="ch-pmodal-tab-<?= e($pmKey) ?>"
                    aria-controls="ch-pmodal-pane-<?= e($pmKey) ?>"
                    aria-selected="<?= $pmKey === $pmActive ? 'true' : 'false' ?>"
                    data-pmodal-tab="<?= e($pmKey) ?>">
                <?= icon($pmIcon) ?><span><?= e($pmLabel) ?></span>
            </button>
        <?php endforeach; ?>
    </div>
    <div class="ch-pmodal__panes">
        <?php require __DIR__ . '/profile_modal/_pane_profil.php'; ?>
        <?php require __DIR__ . '/profile_modal/_pane_rollen.php'; ?>
        <?php require __DIR__ . '/profile_modal/_pane_zeit.php'; ?>
        <?php require __DIR__ . '/profile_modal/_pane_hr.php'; ?>
    </div>
</div>
