<?php

/**
 * View: admin_device_tokens (Rev. 122, F-131) — Device API v2 tokens.
 * Variables: $dtTokens, $dtNeuToken, $dtMeldung.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header('Device API v2 – Pairing Tokens') ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title">Token ausgeben (Scope: read_only)</h2>
    <?php if ($dtNeuToken !== null) : ?>
        <div class="ch-alert ch-alert--success" role="status">
            Neuer Token (einmalig sichtbar): <code><?= e($dtNeuToken) ?></code>
        </div>
    <?php endif; ?>
    <?php if ($dtMeldung !== '') : ?>
        <div class="ch-alert" role="status"><?= e($dtMeldung) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(seite('admin_device_tokens')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Device-ID: <input type="number" name="device_id" min="1" required></label>
        <button class="ch-btn ch-btn--primary" type="submit" name="aktion" value="issue">Token ausgeben</button>
    </form>
    <p class="ch-text-muted">Tokens sind read-only gescopet und laufen automatisch ab (Rotation).</p>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Vorhandene Tokens</h2>
    <?php if ($dtTokens === []) : ?>
        <p class="ch-text-muted">Keine Tokens vorhanden.</p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead>
                <tr><th>ID</th><th>Device</th><th>Scope</th><th>Ablauf</th>
                    <th>Rotiert</th><th>Gültig</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($dtTokens as $t) : ?>
                    <tr>
                        <td><?= (int)$t['id'] ?></td>
                        <td><?= (int)$t['device_id'] ?></td>
                        <td><code><?= e((string)$t['scope']) ?></code></td>
                        <td><?= e((string)$t['expires_at']) ?></td>
                        <td><?= e((string)($t['rotated_at'] ?? '—')) ?></td>
                        <td><?= ((int)($t['is_valid'] ?? 0) === 1) ? '✅' : '⛔ abgelaufen' ?></td>
                        <td>
                            <form method="post" action="<?= e(seite('admin_device_tokens')) ?>" style="display:inline">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="token_id" value="<?= (int)$t['id'] ?>">
                                <button class="ch-btn ch-btn--small" type="submit" name="aktion" value="rotate">Rotate</button>
                            </form>
                            <form method="post" action="<?= e(seite('admin_device_tokens')) ?>" style="display:inline">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="token_id" value="<?= (int)$t['id'] ?>">
                                <button class="ch-btn ch-btn--small" type="submit" name="aktion" value="revoke">Revoke</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
