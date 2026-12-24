<?php

/**
 * View: management (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/management.php).
 */

declare(strict_types=1);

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

<header class="ch-panel-header">
    <nav class="ch-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= e(seite('home')) ?>"><?= e(__t('Startseite', 'Home')) ?></a>
        <span aria-hidden="true">›</span>
        <span aria-current="page"><?= e(__t('Management-Interface', 'Management Interface')) ?></span>
    </nav>
    <h1 class="ch-title"><?= e(__t('Management-Interface', 'Management Interface')) ?></h1>
    <p class="ch-panel-header__kontext">
        <?= e(__t('Management-Übersicht – Navigation über die Seitenleiste.', 'Management overview – navigation via the sidebar.')) ?>
        · <?= e(__t('Rolle', 'Role')) ?>: <strong><?= e($meineRolle) ?></strong>
        · <a href="<?= e(seite('account')) ?>"><?= e(__t('Konto', 'Account')) ?></a>
    </p>
</header>
<?php endif; ?>

<!-- Rev. 59 (T1.4): "Was ist jetzt zu tun?" is the first content section. -->
<?php // Rev. 73: content sections are collapsible (<details>) — default COLLAPSED. ?>
<details class="ch-card ch-mb">
    <summary class="ch-card__title">Was ist jetzt zu tun?</summary>
    <?php if ($aufgaben === []) : ?>
        <div class="ch-empty">
            <span class="ch-empty__icon" aria-hidden="true"><?= icon('check') ?></span>
            <span class="ch-empty__titel">Keine offenen Aufgaben</span>
            <span class="ch-empty__text">
                Für Ihre Rolle sind derzeit keine Aufgaben oder Aufgabenrechte hinterlegt.
            </span>
        </div>
    <?php else : ?>
        <div class="ch-grid ch-grid--kpi">
            <?php foreach ($aufgaben as $a) : ?>
                <div class="ch-kpi">
                    <span class="ch-kpi__kopf">
                        <span class="ch-kpi__marke"><?= e($a['label']) ?></span>
                    </span>
                    <span class="ch-kpi__wert"><?= (int)$a['anzahl'] ?></span>
                    <a class="ch-btn ch-btn--small ch-kpi__aktion" href="<?= e($a['link']) ?>"><?= e($a['btn']) ?></a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</details>

<?php // Rev. 66 (Slice 3): "Kennzahlen & Statistiken" moved into the Auswertung
      // section (sidebar group "Auswertung" → admin_statistics page). The former
      // "Meine Rechte (nur lesend)" card was removed completely (client request). ?>

<?php // Rev. 57: the redundant "Bereiche" card grid was removed — navigation now
      // lives exclusively in the unified sidebar menu (management_nav.php, rendered
      // by the shared panel shell). ?>

<details class="ch-card ch-mb">
    <summary class="ch-card__title">KI-Werkzeug: Mitarbeiter-Assistent</summary>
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
                <textarea class="ch-input" id="ki-prompt" name="prompt" rows="2" maxlength="1000" required></textarea>
            </div>
            <button class="ch-btn ch-btn--primary" type="submit"><?= icon('star') ?> Fragen</button>
        </form>
    <?php endif; ?>
</details>

<?php // Rev. 57: closing tags of the former inline ch-panel-layout wrapper removed
      // (the shared panel shell provides the layout). ?>