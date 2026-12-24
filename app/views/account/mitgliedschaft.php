<?php
// ===== Rev. 27 / Rev. 80: CINEHAUS-Mitgliederprogramm (freiwillig, kunde-only) =====
$tarife   = mitglied_tarife();
$vorteile = mitglied_vorteile_liste();
$angebote = mitglied_angebote_liste();
?>
<?php if (mitglied_programm_aktiv()) : ?>
<section class="ch-card ch-mb" aria-labelledby="mitglied-titel">
    <h2 class="ch-card__title" id="mitglied-titel">
        <?= icon('star') ?> CINEHAUS-Mitgliederprogramm
        <?php if ($mitgliedStatus['ist']) : ?>
            <span class="ch-badge ch-badge--ok"><?= $mitgliedStatus['gekuendigt']
                ? __t('gekündigt (läuft weiter)', 'cancelled (still running)')
                : __t('aktiv', 'active') ?></span>
        <?php else : ?>
            <span class="ch-badge"><?= e(__t(
                'Beitritt ist freiwillig — kein Zwang',
                'Joining is optional — no obligation'
            )) ?></span>
        <?php endif; ?>
    </h2>

    <?php if ($mitgliedOk !== null) : ?>
        <div class="ch-alert ch-alert--success" role="status"><?= e($mitgliedOk) ?></div>
    <?php endif; ?>
    <?php if ($mitgliedFehler !== null) : ?>
        <div class="ch-alert ch-alert--error" role="alert"><?= e($mitgliedFehler) ?></div>
    <?php endif; ?>

    <?php if ($mitgliedStatus['ist']) : ?>
        <?php // Rev. 80: collapsible status/history — duration, interval, renewal/end date. ?>
        <details class="ch-card ch-mb">
            <summary class="ch-card__title"><?= e(__t(
                'Mitgliedschaftsstatus & Verlauf',
                'Membership status & history'
            )) ?></summary>
            <?php
            $seitTage = $mitgliedStatus['seit'] !== null
                ? max(0, (int)floor((time() - (int)strtotime((string)$mitgliedStatus['seit'])) / 86400))
                : 0;
            ?>
            <p><?= e(__t('Mitglied seit:', 'Member since:')) ?>
                <strong><?= e($mitgliedStatus['seit'] !== null
                    ? date('d.m.Y', strtotime((string)$mitgliedStatus['seit'])) : '–') ?></strong>
                (<?= $seitTage ?> <?= e(__t('Tage', 'days')) ?>)</p>
            <p><?= e(__t('Abrechnungsintervall:', 'Billing interval:')) ?>
                <strong><?= $mitgliedStatus['typ'] === 'jahr'
                    ? e(__t('Jährlich', 'Yearly'))
                    : e(__t('Monatlich', 'Monthly')) ?></strong></p>
            <p><?= e(__t('Verlängerung / gültig bis:', 'Renewal / valid until:')) ?>
                <strong><?= e($mitgliedStatus['bis'] !== null
                    ? date('d.m.Y', strtotime((string)$mitgliedStatus['bis'])) : '–') ?></strong></p>
        </details>

        <p>
            <?= e(__t('Mitgliedschaft-Tarif:', 'Membership plan:')) ?>
            <strong><?= $mitgliedStatus['typ'] === 'jahr'
                ? e(__t('Jahres-Mitgliedschaft', 'Annual membership'))
                : e(__t('Monats-Mitgliedschaft', 'Monthly membership')) ?></strong>,
            <?= e(__t('gültig bis', 'valid until')) ?>
            <strong><?= e($mitgliedStatus['bis'] !== null
                ? date('d.m.Y', strtotime((string)$mitgliedStatus['bis'])) : '–') ?></strong>.
            <?= e(__t('Ihr Mitgliederrabatt von', 'Your member discount of')) ?>
            <?= (int)mitglied_rabatt_prozent() ?> %
            <?= e(__t(
                'wird im Checkout automatisch auf die Ticketsumme gegeben.',
                'is automatically applied to the ticket total at checkout.'
            )) ?>
        </p>
        <?php if (!$mitgliedStatus['gekuendigt']) : ?>
            <form method="post" action="<?= e(seite('account')) ?>"
                  onsubmit="return confirm('<?= e(__t(
                      'Mitgliedschaft wirklich kündigen? Sie bleibt bis Periodende aktiv.',
                      'Really cancel the membership? It stays active until the end of the period.'
                  )) ?>');">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="mitglied_kuendigen">
                <button class="ch-btn ch-btn--danger" type="submit"><?= e(__t(
                    'Mitgliedschaft kündigen / beenden',
                    'Cancel / end membership'
                )) ?></button>
            </form>
        <?php endif; ?>
    <?php else : ?>
        <p>
            <?= e(__t('Mit einer', 'With a')) ?> <strong><?= e(__t('freiwilligen', 'voluntary')) ?></strong>
            <?= e(__t('Mitgliedschaft bekommst du', 'membership you get')) ?>
            <?= (int)mitglied_rabatt_prozent() ?> %
            <?= e(__t(
                'Rabatt auf alle regulären Kinotickets, exklusive Spezialangebote und Vorverkaufs-Zugänge.',
                'discount on all regular cinema tickets, exclusive special offers and pre-sale access.'
            )) ?>
            <strong><?= e(__t(
                'Keine Mindestlaufzeit, kein Vertragszwang — jederzeit kündbar.',
                'No minimum term, no contract obligation — cancellable at any time.'
            )) ?></strong>
        </p>
        <?php if ($vorteile !== []) : ?>
            <ul class="ch-list ch-list--plain">
                <?php foreach ($vorteile as $vorteil) :
                    ?><li>✓ <?= e($vorteil) ?></li><?php
                endforeach; ?>
            </ul>
        <?php endif; ?>
        <form class="ch-form" method="post" action="<?= e(seite('account')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="mitglied_beitreten">
            <div class="ch-field">
                <label class="ch-label" for="tarif-wahl"><?= e(__t(
                    'Mitgliedschaft wählen',
                    'Choose membership'
                )) ?></label>
                <select class="ch-input" id="tarif-wahl" name="tarif">
                    <option value="monat"><?= e(__t(
                        'Monats-Mitgliedschaft',
                        'Monthly membership'
                    )) ?> — <?= number_format($tarife['monat'], 2, ',', '.') ?> <?= e(__t(
                        '€/Monat',
                        '€/month'
                    )) ?></option>
                    <option value="jahr"><?= e(__t(
                        'Jahres-Mitgliedschaft',
                        'Annual membership'
                    )) ?> — <?= number_format($tarife['jahr'], 2, ',', '.') ?> <?= e(__t('€/Jahr', '€/year')) ?>
                        (<?= e(__t('spart ca.', 'saves approx.')) ?>
                        <?= number_format(max(0, $tarife['monat'] * 12 - $tarife['jahr']), 2, ',', '.') ?> €)</option>
                </select>
            </div>
            <button class="ch-btn ch-btn--primary" type="submit"><?= icon('star') ?> <?= e(__t(
                'Mitglied werden (Beitrag jetzt buchen)',
                'Become a member (charge fee now)'
            )) ?></button>
            <p class="ch-text-muted"><small><?= e(__t(
                'Der Beitrag wird über unser Zahlungssystem abgebildet; Kündigung ist jederzeit möglich.',
                'The fee is processed via our payment system; cancellation is possible at any time.'
            )) ?></small></p>
        </form>
    <?php endif; ?>

    <?php if ($angebote !== []) : ?>
        <h3 class="ch-subtitle"><?= e(__t(
            'Exklusive Spezialangebote für Mitglieder',
            'Exclusive special offers for members'
        )) ?></h3>
        <div class="ch-grid ch-grid--filme">
            <?php foreach ($angebote as $angebot) : ?>
                <article class="ch-card ch-card--film">
                    <h4 class="ch-card__title"><?= e((string)($angebot['name'] ?? '')) ?></h4>
                    <p class="ch-text-muted"><?= e((string)($angebot['beschreibung'] ?? '')) ?></p>
                    <?php if ((float)($angebot['preis_eur'] ?? 0) > 0) : ?>
                        <p><span class="ch-badge ch-badge--ok"><?= number_format(
                            (float)$angebot['preis_eur'],
                            2,
                            ',',
                            '.'
                        ) ?> € <?= e(__t('nur für Mitglieder', 'members only')) ?></span></p>
                    <?php elseif ((int)($angebot['rabatt_prozent'] ?? 0) > 0) : ?>
                        <p><span class="ch-badge ch-badge--ok"><?= (int)$angebot['rabatt_prozent'] ?> % <?= e(__t(
                            'Vorteil für Mitglieder',
                            'member benefit'
                        )) ?></span></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
