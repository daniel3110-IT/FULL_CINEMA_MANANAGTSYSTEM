<?php

/**
 * View: admin_signage (Rev. 107) — Management Center → Kino-Display (Signage).
 * Variables: $signageScreens, $signagePlaylist, $signageAssets, $signageSnacks,
 * $signageHalls, $signageAdmission, $signageCsrf.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

$displayUrl = function_exists('service_url')
    ? service_url('kiosk_display') . '/?seite=display'
    : '/?seite=display';
?>
<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header(__t('Kino-Display (Signage)', 'Cinema display (signage)')) ?>
<?php endif; ?>
<p class="ch-text-muted ch-mb">
    <?= e(__t(
        'Öffentliche Foyer-/Saal-Displays (ohne Login): koppeln, Layouts konfigurieren und Einlass-Ampeln schalten. '
        . 'Playlist, Design & Vorlagen sowie die Display-Konfiguration liegen im Display-Konfigurator (Marketing & Events).',
        'Public foyer/auditorium displays (no login): pair, configure layouts and switch admission traffic lights. '
        . 'Playlist, design presets and display configuration live in the Display Configurator (Marketing & Events).'
    )) ?>
</p>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Live-Operationen', 'Live operations')) ?></h2>
    <div class="ch-stack-inline">
        <button type="button" class="ch-btn ch-btn--primary" data-sig-post="force_sync">
            <?= e(__t('Jetzt synchronisieren', 'Sync now')) ?>
        </button>
        <a class="ch-btn" target="_blank" rel="noopener" href="<?= e($displayUrl) ?>">
            <?= e(__t('Kino-Display öffnen', 'Open cinema display')) ?> ↗
        </a>
    </div>
</section>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Bildschirme & Kopplung', 'Screens & pairing')) ?></h2>
    <form data-sig-form class="ch-stack-inline">
        <input class="ch-input" type="text" name="pairing_code" maxlength="6" placeholder="ABC123" required>
        <button type="button" class="ch-btn ch-btn--primary" data-sig-post="claim">
            <?= e(__t('Code koppeln', 'Pair code')) ?>
        </button>
    </form>
    <?php if ($signageScreens === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Noch keine Bildschirme – Code eingeben und koppeln.', 'No screens yet – enter a code and pair.')) ?></p>
    <?php else : ?>
    <div class="ch-stack">
        <?php foreach ($signageScreens as $s) :
            $ping = (string)($s['last_ping_at'] ?? '');
            $online = $ping !== '' && (time() - (int)strtotime($ping)) <= 90;
            ?>
        <form data-sig-form class="ch-card" style="margin:0;">
            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <p class="ch-text-muted" style="margin:0 0 0.4rem;">
                <strong><?= e((string)$s['slug']) ?></strong>
                <span class="ch-badge"><?= e($online ? __t('Online', 'Online') : __t('Offline', 'Offline')) ?></span>
                <span class="ch-badge"><?= (string)$s['is_paired'] === '1' ? e(__t('gekoppelt', 'paired')) : e(__t('offen', 'unpaired')) ?></span>
            </p>
            <div class="ch-form-row">
                <input class="ch-input" type="text" name="name" value="<?= e((string)$s['name']) ?>" aria-label="Name">
                <select class="ch-input" name="layout_mode" aria-label="Layout">
                    <?php foreach (['FOYER_SPLIT', 'BOX_OFFICE_COLS', 'AUDITORIUM_DOOR', 'CONCESSION_BOARD'] as $lm) : ?>
                        <option value="<?= e($lm) ?>" <?= (string)$s['layout_mode'] === $lm ? 'selected' : '' ?>><?= e($lm) ?></option>
                    <?php endforeach; ?>
                </select>
                <select class="ch-input" name="orientation" aria-label="Orientation">
                    <?php foreach (['LANDSCAPE', 'PORTRAIT'] as $ori) : ?>
                        <option value="<?= e($ori) ?>" <?= (string)$s['orientation'] === $ori ? 'selected' : '' ?>><?= e($ori) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-form-row ch-form-row--2">
                <select class="ch-input" name="auditorium_id" aria-label="Auditorium">
                    <option value="0"><?= e(__t('– kein Saal –', '– no hall –')) ?></option>
                    <?php foreach ($signageHalls as $h) : ?>
                        <option value="<?= (int)$h['hall_id'] ?>" <?= (int)($s['auditorium_id'] ?? 0) === (int)$h['hall_id'] ? 'selected' : '' ?>><?= e((string)$h['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input class="ch-input" type="text" name="ticker_text" value="<?= e((string)($s['ticker_text'] ?? '')) ?>" placeholder="<?= e(__t('Lauftext (Ticker)', 'Ticker text')) ?>">
            </div>
            <div class="ch-form-row ch-form-row--2">
                <input class="ch-input" type="number" name="lead_time_min" min="1" value="<?= (int)$s['lead_time_min'] ?>" title="<?= e(__t('Vorlauf (Min.)', 'Lead time (min)')) ?>">
                <input class="ch-input" type="number" name="grace_period_min" min="0" value="<?= (int)$s['grace_period_min'] ?>" title="<?= e(__t('Nachlauf (Min.)', 'Grace period (min)')) ?>">
            </div>
            <p style="margin:0.5rem 0 0;">
                <button type="button" class="ch-btn ch-btn--small ch-btn--primary" data-sig-post="screen_save"><?= e(__t('Speichern', 'Save')) ?></button>
                <a class="ch-btn ch-btn--small" target="_blank" rel="noopener"
                   href="<?= e(rtrim($displayUrl, '/')) ?>&screen=<?= e(rawurlencode((string)$s['slug'])) ?>"><?= e(__t('Anzeigen', 'Preview')) ?> ↗</a>
                <?php // Rev. 114 (follow-up): delete screen incl. the DB row (signage_screens). ?>
                <button type="button" class="ch-btn ch-btn--small" data-sig-post="screen_delete"
                        data-id="<?= (int)$s['id'] ?>"
                        onclick="return confirm('<?= e(__t('Bildschirm wirklich löschen?', 'Really delete this screen?')) ?>');">
                    <?= e(__t('Löschen', 'Delete')) ?>
                </button>
            </p>
        </form>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
<?php // Rev. 114 (follow-up): the "Playlist & Kampagnen" section moved to the
      // Display Configurator (Marketing & Events -> Display-Konfigurator). ?>

<?php // --- Admission traffic lights ------------------------------------------ ?>
<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Einlass-Ampeln (Säle)', 'Admission traffic lights (halls)')) ?></h2>
    <div class="ch-stack-inline">
        <?php foreach ($signageHalls as $h) :
            $open = !empty($signageAdmission[(int)$h['hall_id']]);
            ?>
            <button type="button" class="ch-btn ch-btn--small<?= $open ? ' ch-btn--primary' : '' ?>"
                    data-sig-post="traffic" data-aud="<?= (int)$h['hall_id'] ?>" data-open="<?= $open ? '0' : '1' ?>">
                <?= e((string)$h['name']) ?>: <?= e($open ? __t('Einlass (offen)', 'Doors open') : __t('geschlossen', 'closed')) ?>
            </button>
        <?php endforeach; ?>
    </div>
</section>

<?php // Rev. 114 (follow-up): the "Concession Ausverkauft" section is not needed
      // anymore (removed on client order). The "Design & Vorlagen (VectorCraft /
      // PhotoCraft)" section moved to the Display Configurator. ?>

<script>
(() => {
    const CSRF = <?= json_encode($signageCsrf) ?>;
    async function post(endpoint, data) {
        const body = new FormData();
        body.append('csrf_token', CSRF);
        Object.keys(data).forEach((k) => body.append(k, data[k]));
        const url = endpoint === 'craft' ? '?seite=admin_craft' : '?seite=admin_signage&api=1';
        const res = await fetch(url, { method: 'POST', body, credentials: 'same-origin' });
        return res.json();
    }
    document.addEventListener('click', async (ev) => {
        const btn = ev.target.closest('[data-sig-post]');
        if (!btn) { return; }
        ev.preventDefault();
        const data = { action: btn.getAttribute('data-sig-post') };
        const form = btn.closest('[data-sig-form]');
        if (form) {
            new FormData(form).forEach((v, k) => { if (k !== 'action') { data[k] = v; } });
        }
        if (btn.dataset.snack !== undefined) { data.snack_id = btn.dataset.snack; }
        if (btn.dataset.sold !== undefined) { data.sold_out = btn.dataset.sold; }
        if (btn.dataset.aud !== undefined) { data.auditorium_id = btn.dataset.aud; }
        if (btn.dataset.open !== undefined) { data.doors_open = btn.dataset.open; }
        if (btn.dataset.id !== undefined) { data.id = btn.dataset.id; }
        btn.disabled = true;
        try {
            const r = await post(btn.dataset.endpoint || 'signage', data);
            if (r && r.ok) { location.reload(); }
            else { alert((r && r.error) || 'error'); }
        } catch (e) {
            alert('error');
        } finally {
            btn.disabled = false;
        }
    });
})();
</script>


