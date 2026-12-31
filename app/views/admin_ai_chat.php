<?php

/**
 * View: admin_ai_chat (Rev. 84 S6d) — embedded management AI chat widget.
 * Variables are provided by the controller (app/controllers/admin_ai_chat.php).
 * Widget loads ONLY when the llm integration is active (decoupling).
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header(__t('Management-KI', 'Management AI')) ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Fragen an die Management-KI', 'Ask the management AI')) ?></h2>
    <p class="ch-text-muted"><?= e(__t(
        'Rollen & RBAC-Rechte, SOPs, Schichtabdeckung, Kostenstellen — Antworten strikt nach Ihren Berechtigungen.',
        'Roles & RBAC permissions, SOPs, shift coverage, cost centers — answers strictly filtered by your permissions.'
    )) ?></p>
    <?php if (!$mgmtChatAktiv) : ?>
        <div class="ch-alert ch-alert--error">
            <?= e(__t(
                'KI deaktiviert oder nicht erreichbar — Widget ausgeblendet. Das Kernsystem läuft unbeeinträchtigt.',
                'AI switched off or unreachable — widget hidden. The core system runs unaffected.'
            )) ?>
        </div>
    <?php else : ?>
        <div class="mgmt-chat" data-mgmt-chat
             data-send-url="<?= e(seite('chat_mgmt_send')) ?>"
             data-csrf="<?= e(csrf_token()) ?>">
            <div class="mgmt-chat__log" data-mgmt-log aria-live="polite"></div>
            <form class="ch-form" data-mgmt-form>
                <label class="ch-label" for="mgmt-chat-input">
                    <?= e(__t('Ihre Frage', 'Your question')) ?>
                </label>
                <input class="ch-input" id="mgmt-chat-input" type="text" name="nachricht"
                       maxlength="2000" required autocomplete="off">
                <button class="ch-btn ch-btn--primary" type="submit">
                    <?= e(__t('Senden', 'Send')) ?>
                </button>
            </form>
        </div>
        <?php $vMgmtChatJs = (int)(@filemtime(__DIR__ . '/../assets/js/mgmt_chat.js') ?: 1); ?>
        <script src="assets/js/mgmt_chat.js?v=<?= $vMgmtChatJs ?>" defer></script>
    <?php endif; ?>
</section>
