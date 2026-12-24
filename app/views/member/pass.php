<?php

/**
 * Partial: CinePass — digital member pass (MitgliederID + signed QR preview).
 * Variables: $pass (member_digital_pass()), $qrSvg (qr_svg_erzeugen()).
 */

declare(strict_types=1);

?>
<section class="ch-card" aria-labelledby="pass-titel">
    <h2 class="ch-card__title" id="pass-titel"><?= icon('ticket') ?> CinePass</h2>
    <p>
        Mitgliedsnummer: <strong><?= e((string)$pass['mitglieder_id']) ?></strong>
        · Stufe: <span class="ch-badge ch-badge--ok"><?= e((string)$pass['tier']) ?></span>
    </p>
    <?php if (!empty($pass['gueltig_bis'])) : ?>
        <p class="ch-text-muted">
            Mitgliedschaft gültig bis:
            <strong><?= e(date('d.m.Y', strtotime((string)$pass['gueltig_bis']))) ?></strong>
        </p>
    <?php endif; ?>
    <div class="ch-pass-qr" style="margin:1rem 0;">
        <?= $qrSvg /* deterministic SVG generated from the signed member hash */ ?>
    </div>
    <p class="ch-text-muted">
        Zeig diesen Code an der Kinokasse vor – er identifiziert dein CineClub-Konto.
    </p>
</section>
