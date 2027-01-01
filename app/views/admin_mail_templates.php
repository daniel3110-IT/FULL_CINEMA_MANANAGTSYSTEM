<?php

/**
 * View: admin_mail_templates (Rev. 122, F-115) — transactional mail templates
 * + runtime SMTP/Mail-Simulator toggle.
 * Variables: $emailTemplates, $mailSimAktiv, $mailModus, $mailEffektiv, $gespeichert.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header('Mail Templates & Versandmodus') ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title">Versandmodus (Runtime-Toggle)</h2>
    <table class="ch-table">
        <tbody>
            <tr><th>Konfigurierter Modus (<code>mail_modus</code>)</th><td><code><?= e($mailModus) ?></code></td></tr>
            <tr><th>Flag <code>mail_sim</code></th><td><?= $mailSimAktiv ? '✅ aktiv (Simulator erzwungen)' : '⛔ aus' ?></td></tr>
            <tr><th>Effektiver Modus</th><td><code><?= e($mailEffektiv) ?></code></td></tr>
        </tbody>
    </table>
    <?php if ($gespeichert) : ?>
        <div class="ch-alert ch-alert--success" role="status">Gespeichert.</div>
    <?php endif; ?>
    <form method="post" action="<?= e(seite('admin_mail_templates')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Modus:
            <select name="mail_modus">
                <option value="smtp" <?= $mailModus === 'smtp' ? 'selected' : '' ?>>smtp (echter SMTP-Versand)</option>
                <option value="simulation" <?= $mailModus !== 'smtp' ? 'selected' : '' ?>>simulation (lokaler Mail-Simulator)</option>
            </select>
        </label>
        <button class="ch-btn" type="submit" name="aktion" value="set_modus">Modus speichern</button>
    </form>
    <p class="ch-text-muted">Hinweis: Ist das Flag <code>mail_sim</code> aktiv, wird immer der lokale Simulator verwendet.</p>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Transaktions-Templates (DE/EN)</h2>
    <?php if ($emailTemplates === []) : ?>
        <p class="ch-text-muted">Keine E-Mail-Templates gefunden (document_templates, kind=email).</p>
    <?php else : ?>
        <?php foreach ($emailTemplates as $tpl) : ?>
            <details class="ch-card">
                <summary><code><?= e((string)$tpl['template_key']) ?></code> · <?= e((string)$tpl['locale']) ?>
                    — <?= e((string)$tpl['name']) ?></summary>
                <form method="post" action="<?= e(seite('admin_mail_templates')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="template_id" value="<?= (int)$tpl['id'] ?>">
                    <label>Betreff<br>
                        <input type="text" name="subject" maxlength="200"
                            value="<?= e((string)($tpl['subject'] ?? '')) ?>"></label><br>
                    <label>Body (HTML)<br>
                        <textarea name="body_html" rows="5"><?= e((string)($tpl['body_html'] ?? '')) ?></textarea></label><br>
                    <button class="ch-btn ch-btn--small" type="submit" name="aktion" value="template_save">Speichern</button>
                </form>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
