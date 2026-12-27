<?php

/**
 * Rev. 102 (Slice 3): "Mein Profil" self-service modal shell.
 *
 * Rendered once per Management Center page by admin_panel_shell.php. The
 * modal body is fetched on demand from the AJAX fragment endpoint
 * (?seite=employee_profile&modal=1) — the same controller/validation as the
 * full profile page; assets/js/profile_modal.js handles open/close (ESC,
 * backdrop click, focus return) and AJAX form submission.
 *
 * Fixed modal header: avatar/initials, full name, role badge, employee ID
 * and the close (✕) button.
 */

declare(strict_types=1);

function profile_modal_shell_render(): void
{
    $u = function_exists('benutzer') ? benutzer() : null;
    if (!is_array($u)) {
        return;
    }
    $name = trim((string)($u['name'] ?? '')) !== ''
        ? (string)$u['name']
        : (string)($u['email'] ?? '—');
    $initial = mb_strtoupper(mb_substr($name, 0, 1));
    $rolle = (string)($u['role'] ?? '');
    $rolleLabel = match ($rolle) {
        'mgmt'        => __t('Super Admin', 'Super Admin'),
        'mitarbeiter' => __t('Mitarbeiter', 'Employee'),
        default       => __t('Kunde', 'Customer'),
    };
    $mid = (int)($u['member_id'] ?? 0);
    $url = seite('employee_profile') . '&modal=1';
    ?>
<div class="ch-modal" id="ch-profile-modal" hidden>
    <div class="ch-modal__backdrop" data-profile-modal-close></div>
    <div class="ch-modal__dialog" role="dialog" aria-modal="true"
         aria-labelledby="ch-profile-modal-title"
         data-profile-modal-url="<?= e($url) ?>">
        <header class="ch-modal__header">
            <span class="ch-modal__avatar" aria-hidden="true"><?= e($initial) ?></span>
            <div class="ch-modal__ident">
                <h2 class="ch-modal__name" id="ch-profile-modal-title"><?= e($name) ?></h2>
                <span class="ch-modal__meta">
                    <span class="ch-badge"><?= e($rolleLabel) ?></span>
                    <?php if ($mid > 0) : ?>
                        <span class="ch-modal__id">
                            <?= e(__t('Mitarbeiter-ID', 'Employee ID')) ?> #<?= $mid ?>
                        </span>
                    <?php endif; ?>
                </span>
            </div>
            <button type="button" class="ch-modal__close" data-profile-modal-close
                    aria-label="<?= e(__t('Schließen', 'Close')) ?>">✕</button>
        </header>
        <div class="ch-modal__body" data-profile-modal-body>
            <p class="ch-text-muted"><?= e(__t('Profil wird geladen …', 'Loading profile …')) ?></p>
        </div>
    </div>
</div>
    <?php
}
