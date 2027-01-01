<?php

/**
 * View: seats (Rev. 45, G8-02 Pilot-Split) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/seats.php).
 */

declare(strict_types=1);

// Rev. 66 (Slice 5): centralized seating legend (single source for all halls).
require_once __DIR__ . '/../includes/seating_legend.php';

?>
<h1 class="ch-title">Sitzplätze wählen</h1>
<p class="ch-text-muted ch-mb">
    <?= e($vorstellung['title'] ?? 'films') ?> —
    <?= e(date('d.m.Y', strtotime((string)$vorstellung['date']))) ?>,
    <?= e(substr((string)$vorstellung['screening_time'], 0, 5)) ?> Uhr,
    Saal <?= isset($vorstellung['SaalName']) ? saal_farbchip((string)$vorstellung['SaalName']) : '?' ?>
    <?php if (($vorstellung['SaalTyp'] ?? '') === 'imax') : ?>
        <span class="ch-badge">IMAX · 2D/3D</span>
    <?php elseif (($vorstellung['SaalTyp'] ?? '') === 'lounge') : ?>
        <span class="ch-badge">Luxus-Lounge</span>
    <?php endif; ?>
</p>

<?php if ($loungeGesperrt) : ?>
    <div class="ch-alert ch-alert--error" role="alert">
        <?= icon('warning') ?> Dieses Lounge-Saal ist nur für Special-Veranstaltungen/Events
        vorbelegt – eine reguläre Buchung ist hier nicht möglich.
    </div>
<?php endif; ?>

<?php if (!hat_rolle('kunde')) : ?>
    <div class="ch-alert ch-alert--info" role="status">
        <?= e(__t('Sie buchen als Gast – Name und E-Mail genügen.', 'You are booking as a guest – name and e-mail suffice.')) ?>
        <a href="<?= e(seite('login', ['redirect' => 'seats&screening=' . (int)$auffuehrungId])) ?>"><?= e(__t('Anmelden', 'Log in')) ?></a>
        <?= e(__t('als Mitglied für Rabatte und Treuepunkte.', 'as a member for discounts and loyalty points.')) ?>
    </div>
<?php endif; ?>

<?php if ($erfolg) : ?>
    <div class="ch-alert ch-alert--success" role="status">
        <?php if ($modusKombi) : ?>
            Reservierung gespeichert (Kombi-Paket): <strong><?= $anzahl ?></strong> Sitz(e)
            für <?= number_format($summe, 2, ',', '.') ?>&nbsp;&euro;
            <?php if ($snackSumme > 0) : ?>
                + Snacks/Getränke für <?= number_format($snackSumme, 2, ',', '.') ?>&nbsp;&euro;
            <?php endif; ?>
            <?php if ($rabatt > 0) : ?>
                − Gutschein<?= number_format($rabatt, 2, ',', '.') ?>&nbsp;&euro;
            <?php endif; ?>
            <?php if ($kombiRabatt > 0) : ?>
                − <?= e($kombiRabattText !== '' ? $kombiRabattText : 'Kombi-Rabatt') ?>
            <?php endif; ?>
            <?php if (!empty($loyaltyPunkteAbzug) && $loyaltyPunkteAbzug > 0) : ?>
                − <?= (int)$loyaltyPunkteAbzug ?> Treuepunkte
                (<?= number_format((float)($loyaltyEuroDiscount ?? 0.0), 2, ',', '.') ?>&nbsp;&euro;)
            <?php endif; ?>
            = <strong><?= number_format($gesamt, 2, ',', '.') ?>&nbsp;&euro;</strong>.<br>
        <?php else : ?>
            Reservierung gespeichert: <strong><?= $anzahl ?></strong> Sitz(e) für
            <strong><?= number_format($gesamt, 2, ',', '.') ?>&nbsp;&euro;</strong>.<br>
        <?php endif; ?>
        <?php if (!empty($buchungsnummerNeu)) : ?>
            <br><small>Buchungsnummer: <strong><?= e($buchungsnummerNeu) ?></strong></small>
        <?php endif; ?>
        Die Karten können 30 Minuten vor Vorführungsbeginn an der Kinokasse abgeholt werden.
        <?php // Rev. P2 (UI-4): Zahlungsstatus + Belegfehler im Success-Alert sichtbar machen. ?>
        <?php if (($zahlungsStatus ?? '') !== '' && $zahlungsStatus !== 'uebersprungen') : ?>
            <br><small>Zahlungsstatus: <strong><?= e($zahlungsStatus) ?></strong></small>
        <?php endif; ?>
        <?php if (!empty($belegFehler)) : ?>
            <div class="ch-alert ch-alert--error" role="alert">
                Beleg/Zahlung mit Hinweis:
                <?= e(implode(' | ', array_map('strval', (array)$belegFehler))) ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php foreach ($fehler as $msg) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($msg) ?></div>
<?php endforeach; ?>

<!-- Rev. 66 (Slice 5): centralized legend (categories + status + couple seat).
     Rendered via includes/seating_legend.php — same source as the Saalplan. -->
<?= sitz_legende_rendern(array_values($klassenUebersicht), $paarZuschlagAnzeige, true) ?>

<!-- Interaktiver Sitzplan -->
<!-- Rev. 52 (B-01): Feldnamen exakt wie der Controller sie liest
     (screening / modus=combo / seats). Vorher: auffuehrung / modus=kombi / sitze
     -> jeder Browser-POST endete in "Bitte mindestens einen Sitz auswählen". -->
<form method="post" action="<?= e(seite('seats', ['screening' => $auffuehrungId] + ($modusKombi ? ['modus' => 'combo'] : []))) ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="screening" value="<?= (int)$auffuehrungId ?>">
    <?php if ($modusKombi) : ?>
        <input type="hidden" name="modus" value="combo">
    <?php endif; ?>
    <input type="hidden" name="seats" id="sitze-auswahl" value="">

    <div class="leinwand" aria-hidden="true">LEINWAND</div>

    <div class="sitzplan ch-mb" role="grid" aria-label="Sitzplan – Reihe und Platz wählen">
        <?php foreach ($grid as $reihe => $sitze) : ?>
            <div class="sitzplan-reihe" role="row" aria-label="Reihe <?= (int)$reihe ?>">
                <span class="sitzplan-reihe-label" aria-hidden="true"><?= (int)$reihe ?></span>
                <?php foreach ($sitze as $spalte => $sitz) :
                    $belegt = !empty($sitz['belegt']);
                    $gesperrt = !empty($sitz['gesperrt']);   // Rev. 53 (P1-2): 5-minute hold
                    $schluessel = $reihe . '-' . $spalte;
                    $sitzTitel = 'Reihe ' . (int)$reihe . ', Platz ' . (int)$spalte;
                    $sitzZusatz = '';
                    if ($belegt) {
                        $sitzZusatz = ' – belegt';
                    } elseif ($gesperrt) {
                        $sitzZusatz = ' – vorübergehend reserviert (5 Min)';
                    }
                    ?>
                    <button type="button"
                            role="gridcell"
                            class="sitz<?= $belegt ? ' sitz-belegt' : ($gesperrt ? ' sitz-gesperrt' : '') ?>"
                            style="--sitz-farbe: <?= e($sitz['farbe']) ?>"
                            data-sitz="<?= e($schluessel) ?>"
                            data-preis="<?= e(number_format($sitz['preis'], 2, ',', '.')) ?>"
                            data-sitztyp="<?= e((string)($sitz['sitztyp'] ?? '')) ?>"
                            title="<?= e($sitzTitel . $sitzZusatz) ?>"
                            aria-label="<?= e($sitzTitel . $sitzZusatz) ?>"
                            aria-pressed="false"
                            <?= ($belegt || $gesperrt) ? 'disabled' : '' ?>>
                        <?= (int)$spalte ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <?php // Rev. 69 (Slice 4): per-seat ticket conditions (Konditionen) rendered by seats.js. ?>
    <section class="ch-card ch-mb" id="sitze-konditionen"
             data-tarife="<?= e((string)json_encode($webTarife, JSON_UNESCAPED_UNICODE)) ?>">
        <h2 class="ch-subsubtitle"><?= e(__t('Konditionen je Sitz', 'Ticket conditions per seat')) ?></h2>
        <div class="ch-konditionen-liste" id="sitze-konditionen-liste">
            <p class="ch-text-muted"><?= e(__t('Sitze auswählen, um die Kondition (Erwachsen/Kind/Ermäßigt) zu setzen.', 'Select seats to set the condition (adult/child/reduced).')) ?></p>
        </div>
    </section>

    <section class="ch-card ch-mb">
        <p class="ch-mb" id="auswahl-info" aria-live="polite">Noch kein Sitz ausgewählt.</p>
        <?php // Rev. 66 (Slice 5): contextual couple-seat sightline notice — shown
              // by seats.js as soon as a couple seat is part of the selection. ?>
        <div class="ch-alert ch-alert--info" id="paar-sicht-hinweis" role="status" hidden>
            <?= icon('info') ?>
            <?= e(__t(
                'Hinweis zum Pärchensitz: Pärchensitze sind Doppelsitze am Rand – der Sichtbereich auf die Leinwand kann je nach Saal leicht eingeschränkt sein.',
                'Couple-seat notice: couple seats are double seats at the edge — the sightline to the screen may be slightly restricted depending on the auditorium.'
            )) ?>
        </div>

        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="b-name">Name:</label>
                <input class="ch-input" type="text" id="b-name" name="name" maxlength="150"
                       value="<?= e($b['name'] ?? '') ?>" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="b-mail">E-Mail:</label>
                <input class="ch-input" type="email" id="b-mail" name="mail" maxlength="100"
                       value="<?= e($b['email'] ?? '') ?>" required>
            </div>
            <div class="ch-field ch-field--submit">
                <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?>Buchen</button>
            </div>
        </div>
    </section>

    <?php // Rev. 69 (Slice 4): snacks add-ons in every mode (not only the combo builder). ?>
    <section class="ch-card ch-mb" id="kombi-snacks">
        <h2 class="ch-subsubtitle">
            <?= icon('popcorn') ?> Snacks &amp; Getränke
            <?= $modusKombi ? 'frei kombinieren' : 'als Add-on' ?>
        </h2>
            <?php foreach (snack_kategorien() as $katSchluessel => $katLabel) : ?>
                <?php if (empty($snackGruppiert[$katSchluessel])) {
                    continue;
                } ?>
                <h3 class="ch-text-muted"><?= e($katLabel) ?></h3>
                <?php foreach ($snackGruppiert[$katSchluessel] as $snack) : ?>
                    <?php $kombifaehig = (int)($snack['combinable'] ?? 1) === 1; ?>
                    <div class="ch-kombi-zeile">
                        <span class="ch-kombi-name">
                            <?= e($snack['name']) ?>
                            <small class="ch-text-muted">(<?= e(snack_groessen_text($snack)) ?>)</small>
                            <?php if (!$kombifaehig) : ?>
                                <small class="ch-text-muted">– nicht kombifähig (nur einzeln)</small>
                            <?php endif; ?>
                        </span>
                        <span class="ch-kombi-preis"><?= number_format((float)$snack['price'], 2, ',', '.') ?>&nbsp;&euro;</span>
                        <select class="ch-input ch-kombi-menge"
                                name="snack[<?= (int)$snack['id'] ?>]"
                                data-preis="<?= e(number_format((float)$snack['price'], 2, '.', '')) ?>"
                                aria-label="Menge: <?= e($snack['name']) ?>"
                                <?= $kombifaehig ? '' : 'disabled' ?>>
                            <?php for ($i = 0; $i <= SNACK_MAX_MENGE; $i++) : ?>
                                <option value="<?= $i ?>"><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </section>

    <?php if ($modusKombi) : ?>
        <section class="ch-card ch-mb">
            <div class="ch-field">
                <label class="ch-label" for="gutschein-code"><?= icon('gift') ?> Gutscheincode (optional):</label>
                <input class="ch-input" type="text" id="gutschein-code" name="gutschein_code"
                       maxlength="32" placeholder="CH-XXXXX-XXXXX" autocomplete="off">
            </div>
            <p class="ch-text-muted">
                Der Code wird bei der Buchung geprüft und eingelöst.
                Eigene Codes: <a href="<?= e(seite('vouchers')) ?>">Meine Gutscheine</a>.
            </p>
        </section>

        <?php if (benutzer_id() !== null && punkte_guthaben((int)benutzer_id()) >= 100): ?>
            <?php $loyPunkte = punkte_guthaben((int)benutzer_id()); ?>
            <section class="ch-card ch-mb" id="kombi-loyalty">
                <h2 class="ch-subsubtitle"><?= icon('star') ?> Treuepunkte einlösen</h2>
                <p class="ch-text-muted">
                    Ihr Guthaben: <strong><?= (int)$loyPunkte ?> Punkte</strong>
                    (Wert: <?= number_format(loyalty_punkte_wert_in_euro((int)$loyPunkte), 2, ',', '.') ?> €)
                </p>
                <div class="ch-field">
                    <label class="ch-label" for="loyalty-points">Punkte einlösen (min. 100):</label>
                    <input class="ch-input" type="number" id="loyalty-points" name="loyalty_redeem"
                           min="0" max="<?= (int)$loyPunkte ?>" step="100" value="0">
                </div>
            </section>
        <?php endif; ?>

    <?php endif; ?>

    <p class="ch-kombi-summe ch-mb" id="kombi-summe" aria-live="polite"></p>
</form>

<p>
    <a class="ch-btn ch-btn--small"
       href="<?= e(seite('reservation')) ?>">Anderer Film</a>
</p>

<script src="assets/js/seats.js"></script>
<?php // Rev. 69 (Slice 4): live sum (seats + snacks) in every mode. ?>
<script src="assets/js/combo.js"></script>