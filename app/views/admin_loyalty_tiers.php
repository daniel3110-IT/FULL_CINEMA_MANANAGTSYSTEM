<?php

/**
 * View: admin_loyalty_tiers (Rev. 63) — tier + reward catalog management.
 * Variables: $stufen, $praemien, $rabattAktiv, $meldung, $status.
 * Rendered inside admin_panel_shell (no own <h1>).
 */

declare(strict_types=1);

?>
<?php if ($meldung !== null && $meldung !== '') : ?>
    <div class="ch-alert <?= $status === 'ok' ? 'ch-alert--success' : 'ch-alert--error' ?>"
         role="<?= $status === 'ok' ? 'status' : 'alert' ?>"><?= e($meldung) ?></div>
<?php endif; ?>

<section class="ch-card ch-mb" aria-labelledby="rabatt-toggle-titel">
    <h2 class="ch-card__title" id="rabatt-toggle-titel">Stufen-Rabatt im Checkout</h2>
    <p class="ch-text-muted">
        Optional: gewährt Mitgliedern den Stufen-Rabatt (<code>RabattProzent</code>)
        zusätzlich zum Mitgliederrabatt auf die reine Ticketsumme. Default: <strong>aus</strong>.
    </p>
    <form method="post" action="<?= e(seite('admin_loyalty_tiers')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="toggle_rabatt">
        <label class="ch-label">
            <input type="checkbox" name="rabatt_aktiv" value="1"
                <?= $rabattAktiv ? 'checked' : '' ?>>
            Stufen-Rabatt aktivieren
        </label>
        <button class="ch-btn" type="submit">Speichern</button>
    </form>
</section>

<h2 class="ch-title" style="font-size:1.2rem;">Treue-Stufen</h2>
<?php foreach ($stufen as $s) :
    $vorteileListe = json_decode((string)($s['Vorteile'] ?? '[]'), true);
    $vorteileText = is_array($vorteileListe) ? implode("\n", $vorteileListe) : ''; ?>
    <details class="ch-card" style="margin-bottom:.75rem;">
        <summary class="ch-card__title" style="cursor:pointer;">
            <?= e((string)$s['Bezeichnung']) ?> (<?= e((string)$s['Schluessel']) ?>)
            · ab <?= (int)$s['MinPunkte'] ?> Pkt.
            · <?= e(number_format((float)$s['RabattProzent'], 2, ',', '.')) ?> %
            <?php if ((int)$s['Aktiv'] !== 1) : ?><span class="ch-badge">inaktiv</span><?php endif; ?>
        </summary>
        <form class="ch-form" method="post" action="<?= e(seite('admin_loyalty_tiers')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="tier_speichern">
            <input type="hidden" name="id_stufe" value="<?= (int)$s['ID_Stufe'] ?>">
            <div class="ch-form-row">
                <div class="ch-field">
                    <label class="ch-label" for="ts-bez-<?= (int)$s['ID_Stufe'] ?>">Bezeichnung</label>
                    <input class="ch-input" type="text" id="ts-bez-<?= (int)$s['ID_Stufe'] ?>"
                           name="bezeichnung" maxlength="60" required
                           value="<?= e((string)$s['Bezeichnung']) ?>">
                </div>
                <div class="ch-field">
                    <label class="ch-label" for="ts-min-<?= (int)$s['ID_Stufe'] ?>">Min. Punkte</label>
                    <input class="ch-input" type="number" id="ts-min-<?= (int)$s['ID_Stufe'] ?>"
                           name="min_punkte" min="0" value="<?= (int)$s['MinPunkte'] ?>">
                </div>
                <div class="ch-field">
                    <label class="ch-label" for="ts-rab-<?= (int)$s['ID_Stufe'] ?>">Rabatt %</label>
                    <input class="ch-input" type="number" id="ts-rab-<?= (int)$s['ID_Stufe'] ?>"
                           name="rabatt_prozent" min="0" max="100" step="0.01"
                           value="<?= e(number_format((float)$s['RabattProzent'], 2, '.', '')) ?>">
                </div>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ts-vor-<?= (int)$s['ID_Stufe'] ?>">
                    Vorteile (eine Zeile pro Vorteil)
                </label>
                <textarea class="ch-input" id="ts-vor-<?= (int)$s['ID_Stufe'] ?>" name="vorteile"
                          rows="3"><?= e($vorteileText) ?></textarea>
            </div>
            <label class="ch-label">
                <input type="checkbox" name="aktiv" value="1"
                    <?= (int)$s['Aktiv'] === 1 ? 'checked' : '' ?>> aktiv
            </label>
            <button class="ch-btn ch-btn--primary" type="submit">Stufe speichern</button>
        </form>
    </details>
<?php endforeach; ?>

<h2 class="ch-title" style="font-size:1.2rem;margin-top:1.25rem;">Prämien-Katalog</h2>

<section class="ch-card ch-mb" aria-labelledby="praemie-neu-titel">
    <h2 class="ch-card__title" id="praemie-neu-titel">Neue Prämie</h2>
    <form class="ch-form" method="post" action="<?= e(seite('admin_loyalty_tiers')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="praemie_speichern">
        <input type="hidden" name="id_praemie" value="0">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="pn-name">Name</label>
                <input class="ch-input" type="text" id="pn-name" name="name" maxlength="80" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pn-kosten">Punkte-Kosten</label>
                <input class="ch-input" type="number" id="pn-kosten" name="punkte_kosten"
                       min="1" value="250" required>
            </div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="pn-typ">Typ</label>
                <select class="ch-input" id="pn-typ" name="typ">
                    <option value="rabatt">rabatt</option>
                    <option value="freiticket">freiticket</option>
                    <option value="snack">snack</option>
                    <option value="vip">vip</option>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pn-wert">Wert EUR (optional)</label>
                <input class="ch-input" type="number" id="pn-wert" name="wert" min="0" step="0.01">
            </div>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="pn-besch">Beschreibung (optional)</label>
            <input class="ch-input" type="text" id="pn-besch" name="beschreibung" maxlength="255">
        </div>
        <label class="ch-label"><input type="checkbox" name="aktiv" value="1" checked> aktiv</label>
        <button class="ch-btn ch-btn--primary" type="submit">Prämie anlegen</button>
    </form>
</section>

<?php foreach ($praemien as $p) : ?>
    <details class="ch-card" style="margin-bottom:.75rem;">
        <summary class="ch-card__title" style="cursor:pointer;">
            <?= e((string)$p['Name']) ?> · <?= (int)$p['PunkteKosten'] ?> Pkt.
            · <?= e((string)$p['Typ']) ?>
            <?php if ((int)$p['Aktiv'] !== 1) : ?><span class="ch-badge">inaktiv</span><?php endif; ?>
        </summary>
        <form class="ch-form" method="post" action="<?= e(seite('admin_loyalty_tiers')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="praemie_speichern">
            <input type="hidden" name="id_praemie" value="<?= (int)$p['ID_Praemie'] ?>">
            <div class="ch-form-row">
                <div class="ch-field">
                    <label class="ch-label" for="pe-name-<?= (int)$p['ID_Praemie'] ?>">Name</label>
                    <input class="ch-input" type="text" id="pe-name-<?= (int)$p['ID_Praemie'] ?>"
                           name="name" maxlength="80" required value="<?= e((string)$p['Name']) ?>">
                </div>
                <div class="ch-field">
                    <label class="ch-label" for="pe-kosten-<?= (int)$p['ID_Praemie'] ?>">
                        Punkte-Kosten
                    </label>
                    <input class="ch-input" type="number" id="pe-kosten-<?= (int)$p['ID_Praemie'] ?>"
                           name="punkte_kosten" min="1" value="<?= (int)$p['PunkteKosten'] ?>">
                </div>
            </div>
            <div class="ch-form-row">
                <div class="ch-field">
                    <label class="ch-label" for="pe-typ-<?= (int)$p['ID_Praemie'] ?>">Typ</label>
                    <select class="ch-input" id="pe-typ-<?= (int)$p['ID_Praemie'] ?>" name="typ">
                        <?php foreach (['rabatt', 'freiticket', 'snack', 'vip'] as $t) : ?>
                            <option value="<?= e($t) ?>"
                                <?= (string)$p['Typ'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="ch-field">
                    <label class="ch-label" for="pe-wert-<?= (int)$p['ID_Praemie'] ?>">Wert EUR</label>
                    <input class="ch-input" type="number" id="pe-wert-<?= (int)$p['ID_Praemie'] ?>"
                           name="wert" min="0" step="0.01"
                           value="<?= $p['Wert'] !== null
                               ? e(number_format((float)$p['Wert'], 2, '.', '')) : '' ?>">
                </div>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pe-besch-<?= (int)$p['ID_Praemie'] ?>">Beschreibung</label>
                <input class="ch-input" type="text" id="pe-besch-<?= (int)$p['ID_Praemie'] ?>"
                       name="beschreibung" maxlength="255"
                       value="<?= e((string)($p['Beschreibung'] ?? '')) ?>">
            </div>
            <label class="ch-label">
                <input type="checkbox" name="aktiv" value="1"
                    <?= (int)$p['Aktiv'] === 1 ? 'checked' : '' ?>> aktiv
            </label>
            <button class="ch-btn ch-btn--primary" type="submit">Prämie speichern</button>
        </form>
        <form method="post" action="<?= e(seite('admin_loyalty_tiers')) ?>"
              onsubmit="return confirm('Prämie wirklich löschen?');" style="margin-top:.5rem;">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="praemie_loeschen">
            <input type="hidden" name="id_praemie" value="<?= (int)$p['ID_Praemie'] ?>">
            <button class="ch-btn" type="submit">Löschen</button>
        </form>
    </details>
<?php endforeach; ?>

