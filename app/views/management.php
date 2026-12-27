<?php

/**
 * View: management (G8-02 Phase 3; Rev. 95 accordion refactor) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/management.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/ui_accordion.php';
?>
<?php $mgmtIstAdmin = hat_rolle('mgmt'); ?>
<?php // Rev. 57: route "management" renders inside the unified panel shell
      // (includes/admin_panel_shell.php) – no inline sidebar/layout here anymore.
      // The guard below only provides chrome if the view is ever rendered standalone. ?>
<?php if (empty($inAdminShell)) : ?>
<div class="ch-panel-topbar">
    <a class="ch-btn ch-btn--small" href="<?= e(seite('home')) ?>"><?= e(__t('← Zur Website', '← Back to site')) ?></a>
    <?php if ($mgmtIstAdmin) : ?>
        <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_panel')) ?>">
            <?= icon('menu') ?> <?= e(__t('Admin-Interface', 'Admin Interface')) ?>
        </a>
    <?php endif; ?>
    <span class="ch-badge"><?= e(__t('Rolle', 'Role')) ?>: <?= e($meineRolle) ?></span>
</div>

<?php endif; ?>

<!-- Rev. 59 (T1.4) + Rev. 92 + Rev. 95: Management Center dashboard — every
     section is an independent collapsible accordion card (collapsed by default),
     with a compact summary badge in the collapsed header. -->
<div class="mc-dashboard">
    <?php // Rev. 103: Admin Overview ("Admin-Übersicht") restored as the primary
          // block of Start & Übersicht — RBAC-gated (mgmt or admin rights). ?>
    <?php if (!empty($adminUebersicht)) : ?>
        <?php require __DIR__ . '/_management_admin_overview.php'; ?>
    <?php endif; ?>

    <?php // Rev. 94/95: unified KPI grid in a collapsible card. ?>
    <?php if ($kennzahlen !== []) : ?>
    <?php
    // Rev. 102 (Slice 2): compact KPI summary preview while the card is collapsed.
    $kpiVorschau = implode(' · ', array_map(
        static fn (array $k): string => (string)$k['label'] . ': ' . (string)$k['wert'],
        array_slice($kennzahlen, 0, 3)
    ));
    ?>
    <?php mc_accordion_start(
        'kpi',
        __t('Kennzahlen auf einen Blick', 'Key figures at a glance'),
        count($kennzahlen) . ' ' . __t('Kennzahlen', 'key figures'),
        'star',
        false,
        $kpiVorschau
    ); ?>
        <div class="mc-kpis">
            <?php foreach ($kennzahlen as $k) : ?>
                <a class="ch-kpi ch-kpi--link mc-kpi" href="<?= e((string)$k['link']) ?>">
                    <span class="mc-kpi__kopf">
                        <span class="mc-kpi__icon" aria-hidden="true"><?= icon((string)$k['icon']) ?></span>
                        <span class="mc-kpi__label"><?= e((string)$k['label']) ?></span>
                    </span>
                    <span class="mc-kpi__wert"><?= e((string)$k['wert']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php mc_accordion_end(); ?>
    <?php endif; ?>

    <?php // Rev. 94: action bar first (+ Neue Vorstellung · Ticket scannen · Kasse öffnen). ?>
    <?php if ($schnellzugriff !== []) : ?>
    <?php mc_accordion_start(
        'quick',
        __t('Schnellzugriff', 'Quick access'),
        count($schnellzugriff) . ' ' . __t('Verknüpfungen', 'links'),
        'key'
    ); ?>
        <div class="mc-widgets">
            <?php foreach ($schnellzugriff as $w) : ?>
                <a class="mc-widget" href="<?= e((string)$w['link']) ?>">
                    <span class="mc-widget__icon" aria-hidden="true"><?= icon((string)$w['icon']) ?></span>
                    <span class="mc-widget__label"><?= e((string)$w['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php mc_accordion_end(); ?>
    <?php endif; ?>

    <?php // Rev. 94: compact task list (former 4-box grid replaced). ?>
    <?php mc_accordion_start(
        'tasks',
        __t('Was ist jetzt zu tun?', 'What to do now?'),
        count($aufgaben) . ' ' . __t('Aufgaben', 'tasks'),
        'check'
    ); ?>
        <?php if ($aufgaben === []) : ?>
            <div class="ch-empty">
                <span class="ch-empty__icon" aria-hidden="true"><?= icon('check') ?></span>
                <span class="ch-empty__titel">Keine offenen Aufgaben</span>
                <span class="ch-empty__text">
                    Für Ihre Rolle sind derzeit keine Aufgaben oder Aufgabenrechte hinterlegt.
                </span>
            </div>
        <?php else : ?>
            <ul class="mc-tasklist">
                <?php foreach ($aufgaben as $a) : ?>
                    <?php // Rev. 95: urgency differentiated — accent only for urgent moderation alerts. ?>
                    <li class="mc-tasklist__item<?= !empty($a['urgent']) ? ' is-urgent' : '' ?>">
                        <span class="mc-tasklist__label"><?= e($a['label']) ?></span>
                        <span class="mc-tasklist__count"><?= (int)$a['anzahl'] ?></span>
                        <a class="ch-btn ch-btn--small<?= !empty($a['urgent']) ? ' ch-btn--primary' : '' ?>"
                           href="<?= e($a['link']) ?>">
                            <?= e($a['btn']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php mc_accordion_end(); ?>

    <?php // Rev. 95: staff AI tool as its own collapsible accordion card. ?>
    <?php mc_accordion_start(
        'ai',
        __t('KI-Werkzeug: Mitarbeiter-Assistent', 'AI tool: staff assistant'),
        $kiToolErlaubt ? __t('aktiv', 'active') : __t('gesperrt', 'locked'),
        'sparkle'
    ); ?>
        <?php if (!$kiToolErlaubt) : ?>
            <div class="ch-alert ch-alert--info" role="status">
                Kein Zugriff – für dieses Werkzeug ist das Recht <code>ai.use</code> erforderlich.
            </div>
        <?php else : ?>
            <?php if ($kiToolFehler !== null) : ?>
                <div class="ch-alert ch-alert--error" role="alert"><?= e($kiToolFehler) ?></div>
            <?php endif; ?>
            <?php if ($kiToolAntwort !== null) : ?>
                <div class="ch-alert ch-alert--success" role="status">
                    <strong>Antwort:</strong> <?= e($kiToolAntwort) ?>
                </div>
            <?php endif; ?>
            <form class="ch-form" method="post" action="<?= e(seite('management')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="ki_assistent">
                <div class="ch-field">
                    <label class="ch-label" for="ki-prompt">Frage an den Assistenten</label>
                    <textarea class="ch-input" id="ki-prompt" name="prompt" rows="2"
                              maxlength="1000" required></textarea>
                </div>
                <button class="ch-btn ch-btn--primary" type="submit"><?= icon('star') ?> Fragen</button>
            </form>
        <?php endif; ?>
    <?php mc_accordion_end(); ?>
</div>

<?php // Rev. 57: closing tags of the former inline ch-panel-layout wrapper removed
      // (the shared panel shell provides the layout). ?>