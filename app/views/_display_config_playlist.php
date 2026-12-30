<?php
/**
 * Partial: admin_display_config — Playlist & Kampagnen + Design & Vorlagen.
 * Rev. 115: split from admin_display_config.php (350-line file cap).
 */
declare(strict_types=1);
?>
<?php // Rev. 114 (follow-up): "Playlist & Kampagnen" — moved here from the old signage page. ?>
<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Playlist & Kampagnen', 'Playlist & campaigns')) ?></h2>
    <form data-sig-form class="ch-form-row">
        <input class="ch-input" type="text" name="title" placeholder="<?= e(__t('Titel', 'Title')) ?>" required>
        <select class="ch-input" name="media_type">
            <?php foreach (
                ['CRAFT_CAMPAIGN', 'CONCESSION_AD', 'COMING_SOON', 'SPONSOR_SLIDE', 'TRAILER_VIDEO'] as $mt
            ) : ?>
                <option value="<?= e($mt) ?>"><?= e($mt) ?></option>
            <?php endforeach; ?>
        </select>
        <input class="ch-input" type="number" name="duration_sec" min="3" value="10" title="duration_sec">
        <input class="ch-input" type="text" name="media_url"
               placeholder="<?= e(__t(
                   'Bild/Video-URL (leer = Craft-Asset)',
                   'Image/video URL (empty = craft asset)'
               )) ?>">
        <select class="ch-input" name="craft_asset_id">
            <option value="0"><?= e(__t('– kein Craft-Asset –', '– no craft asset –')) ?></option>
            <?php foreach ($dcCraftAssets as $a) : ?>
                <option value="<?= (int)$a['id'] ?>">#<?= (int)$a['id'] ?> <?= e((string)$a['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="button" class="ch-btn ch-btn--primary" data-sig-post="playlist_save">
            <?= e(__t('Hinzufügen', 'Add')) ?>
        </button>
    </form>
    <div class="ch-stack" style="margin-top:0.8rem;">
        <?php foreach ($dcPlaylist as $p) : ?>
            <div class="ch-card"
                 style="margin:0; display:flex; justify-content:space-between; gap:0.6rem; align-items:center;">
                <span>#<?= (int)$p['id'] ?> · <strong><?= e((string)$p['title']) ?></strong>
                    <span class="ch-badge"><?= e((string)$p['media_type']) ?></span>
                    <span class="ch-badge"><?= (int)$p['duration_sec'] ?>s</span></span>
                <button type="button" class="ch-btn ch-btn--small" data-sig-post="playlist_delete"
                        data-id="<?= (int)$p['id'] ?>">
                    <?= e(__t('Löschen', 'Delete')) ?>
                </button>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php // Rev. 114 (follow-up): "Design & Vorlagen (VectorCraft / PhotoCraft)" — moved here. ?>
<section class="ch-card ch-mb">
    <h2 class="ch-card__title">
        <?= e(__t(
            'Design & Vorlagen (VectorCraft / PhotoCraft)',
            'Design & presets (VectorCraft / PhotoCraft)'
        )) ?>
    </h2>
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
        <button type="button" class="ch-btn ch-btn--primary" data-sig-post="photocraft" data-endpoint="craft">
            <?= e(__t('PhotoCraft erzeugen', 'Generate PhotoCraft')) ?>
        </button>
        <button type="button" class="ch-btn" data-sig-post="vectorcraft" data-endpoint="craft">
            <?= e(__t('VectorCraft erzeugen', 'Generate VectorCraft')) ?>
        </button>
    </form>
    <p class="ch-text-muted" style="margin-top:0.6rem;">
        <?= e(__t('Vorerzeugte Assets:', 'Pre-generated assets:')) ?> <?= count($dcCraftAssets) ?>
    </p>
    <div class="ch-grid" style="grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap:0.6rem;">
        <?php foreach ($dcCraftAssets as $a) :
            $dcAssetUrl = trim((string)($a['asset_url'] ?? ''));
            // Rev. 115: only embed images whose file exists on disk. The seeded
            // craft assets reference media/ads/*.png files that were never
            // generated (11 console 404s on this page).
            $dcAssetExists = $dcAssetUrl !== ''
                && is_file(__DIR__ . '/../' . ltrim($dcAssetUrl, '/'));
            ?>
            <figure style="margin:0;">
                <?php if ($dcAssetExists) : ?>
                <img src="<?= e($dcAssetUrl) ?>" alt="<?= e((string)$a['name']) ?>" loading="lazy"
                     style="width:100%; aspect-ratio:16/9; object-fit:cover; border-radius:10px;">
                <?php else : ?>
                <div style="width:100%; aspect-ratio:16/9; border-radius:10px; display:flex;
                            align-items:center; justify-content:center;
                            background:#1a1d26; color:#8a8fa3; font-size:.75rem;">
                    <?= e(__t('Vorschau nicht verfügbar', 'Preview unavailable')) ?>
                </div>
                <?php endif; ?>
                <figcaption style="font-size:0.8rem; margin-top:0.3rem;">
                    <?= e((string)$a['name']) ?><br>
                    <span class="ch-badge"><?= e((string)$a['engine']) ?></span>
                    <?php if ((int)($a['is_active_default'] ?? 0) === 1) : ?>
                        <span class="ch-badge">★ <?= e(__t('aktiv', 'active')) ?></span>
                    <?php elseif (in_array(
                        (string)$a['target_channel'],
                        ['TICKET_TEMPLATE', 'INVOICE_TEMPLATE', 'VOUCHER_FLYER'],
                        true
                    )) : ?>
                        <button type="button" class="ch-btn ch-btn--small" data-sig-post="activate"
                                data-endpoint="craft" data-id="<?= (int)$a['id'] ?>">
                            <?= e(__t('Aktivieren', 'Activate')) ?>
                        </button>
                    <?php endif; ?>
                </figcaption>
            </figure>
        <?php endforeach; ?>
    </div>
</section>
