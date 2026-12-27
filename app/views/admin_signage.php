<?php

/**
 * View: admin_signage (Rev. 107) — Management Center → Kino-Display (Signage).
 * Variables: $signageScreens, $signagePlaylist, $signageAssets, $signageSnacks,
 * $signageHalls, $signageAdmission, $signageCsrf.
 */

declare(strict_types=1);

$displayUrl = function_exists('service_url')
    ? service_url('kiosk_display') . '/?seite=display'
    : '/?seite=display';
?>
<?php if (empty($inAdminShell)) : ?>
<h1 class="ch-title"><?= e(__t('Kino-Display (Signage)', 'Cinema display (signage)')) ?></h1>
<?php endif; ?>
<p class="ch-text-muted ch-mb">
    <?= e(__t(
        'Öffentliche Foyer-/Saal-Displays (ohne Login): koppeln, Layouts konfigurieren, Playlist planen, Concession "Ausverkauft" und Einlass-Ampeln schalten.',
        'Public foyer/auditorium displays (no login): pair, configure layouts, schedule playlists, toggle concession "sold out" and admission traffic lights.'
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
            </p>
        </form>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
<?php // --- Playlist Scheduler ------------------------------------------------- ?>
<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Playlist & Kampagnen', 'Playlist & campaigns')) ?></h2>
    <form data-sig-form class="ch-form-row">
        <input class="ch-input" type="text" name="title" placeholder="<?= e(__t('Titel', 'Title')) ?>" required>
        <select class="ch-input" name="media_type">
            <?php foreach (['CRAFT_CAMPAIGN', 'CONCESSION_AD', 'COMING_SOON', 'SPONSOR_SLIDE', 'TRAILER_VIDEO'] as $mt) : ?>
                <option value="<?= e($mt) ?>"><?= e($mt) ?></option>
            <?php endforeach; ?>
        </select>
        <input class="ch-input" type="number" name="duration_sec" min="3" value="10" title="duration_sec">
        <input class="ch-input" type="text" name="media_url" placeholder="<?= e(__t('Bild/Video-URL (leer = Craft-Asset)', 'Image/video URL (empty = craft asset)')) ?>">
        <select class="ch-input" name="craft_asset_id">
            <option value="0"><?= e(__t('– kein Craft-Asset –', '– no craft asset –')) ?></option>
            <?php foreach ($signageAssets as $a) : ?>
                <option value="<?= (int)$a['id'] ?>">#<?= (int)$a['id'] ?> <?= e((string)$a['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="button" class="ch-btn ch-btn--primary" data-sig-post="playlist_save"><?= e(__t('Hinzufügen', 'Add')) ?></button>
    </form>
    <div class="ch-stack" style="margin-top:0.8rem;">
        <?php foreach ($signagePlaylist as $p) : ?>
            <div class="ch-card" style="margin:0; display:flex; justify-content:space-between; gap:0.6rem; align-items:center;">
                <span>#<?= (int)$p['id'] ?> · <strong><?= e((string)$p['title']) ?></strong>
                    <span class="ch-badge"><?= e((string)$p['media_type']) ?></span>
                    <span class="ch-badge"><?= (int)$p['duration_sec'] ?>s</span></span>
                <button type="button" class="ch-btn ch-btn--small" data-sig-post="playlist_delete" data-id="<?= (int)$p['id'] ?>">
                    <?= e(__t('Löschen', 'Delete')) ?>
                </button>
            </div>
        <?php endforeach; ?>
    </div>
</section>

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

<?php // --- Concession sold-out toggles --------------------------------------- ?>
<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Concession „Ausverkauft“', 'Concession "Sold out"')) ?></h2>
    <div class="ch-stack-inline">
        <?php foreach ($signageSnacks as $c) :
            $out = (int)($c['is_sold_out'] ?? 0) === 1;
            ?>
            <button type="button" class="ch-btn ch-btn--small<?= $out ? ' ch-btn--primary' : '' ?>"
                    data-sig-post="sold_out" data-snack="<?= (int)$c['id'] ?>" data-sold="<?= $out ? '0' : '1' ?>">
                <?= e((string)$c['name']) ?><?= $out ? ' · ' . e(__t('aus', 'out')) : '' ?>
            </button>
        <?php endforeach; ?>
    </div>
</section>

<?php // --- VectorCraft / PhotoCraft quick generator + gallery ---------------- ?>
<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Design & Vorlagen (VectorCraft / PhotoCraft)', 'Design & presets (VectorCraft / PhotoCraft)')) ?></h2>
    <form data-sig-form data-endpoint="craft" class="ch-form-row">
        <select class="ch-input" name="style">
            <option value="CARTOON_COMIC">Comic / Cartoon</option>
            <option value="RETRO_POSTER">Retro Poster</option>
            <option value="3D_STYLIZED">3D Stylized</option>
            <option value="ULTRA_REALISTIC">Ultra-Realistic</option>
            <option value="CORPORATE_CLEAN" selected>Corporate Clean</option>
        </select>
        <input class="ch-input" type="text" name="title" placeholder="<?= e(__t('Titel', 'Title')) ?>" required>
        <input class="ch-input" type="text" name="sub" placeholder="<?= e(__t('Untertitel', 'Subline')) ?>">
        <input class="ch-input" type="text" name="badge" placeholder="<?= e(__t('Badge', 'Badge')) ?>">
        <button type="button" class="ch-btn ch-btn--primary" data-sig-post="photocraft" data-endpoint="craft"><?= e(__t('PhotoCraft erzeugen', 'Generate PhotoCraft')) ?></button>
        <button type="button" class="ch-btn" data-sig-post="vectorcraft" data-endpoint="craft"><?= e(__t('VectorCraft erzeugen', 'Generate VectorCraft')) ?></button>
    </form>
    <p class="ch-text-muted" style="margin-top:0.6rem;">
        <?= e(__t('Vorerzeugte Assets:', 'Pre-generated assets:')) ?> <?= count($signageAssets) ?>
    </p>
    <div class="ch-grid" style="grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap:0.6rem;">
        <?php foreach ($signageAssets as $a) : ?>
            <figure style="margin:0;">
                <img src="<?= e((string)$a['asset_url']) ?>" alt="<?= e((string)$a['name']) ?>" loading="lazy"
                     style="width:100%; aspect-ratio:16/9; object-fit:cover; border-radius:10px;">
                <figcaption style="font-size:0.8rem; margin-top:0.3rem;">
                    <?= e((string)$a['name']) ?><br>
                    <span class="ch-badge"><?= e((string)$a['engine']) ?></span>
                    <?php if ((int)($a['is_active_default'] ?? 0) === 1) : ?>
                        <span class="ch-badge">★ <?= e(__t('aktiv', 'active')) ?></span>
                    <?php elseif (in_array((string)$a['target_channel'], ['TICKET_TEMPLATE', 'INVOICE_TEMPLATE', 'VOUCHER_FLYER'], true)) : ?>
                        <button type="button" class="ch-btn ch-btn--small" data-sig-post="activate"
                                data-endpoint="craft" data-id="<?= (int)$a['id'] ?>"><?= e(__t('Aktivieren', 'Activate')) ?></button>
                    <?php endif; ?>
                </figcaption>
            </figure>
        <?php endforeach; ?>
    </div>
</section>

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


