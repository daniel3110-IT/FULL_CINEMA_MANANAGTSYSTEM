<?php

/**
 * View: admin_loyalty_tiers (Rev. 63) — tier + reward catalog management.
 * Variables: $stufen, $praemien, $rabattAktiv, $meldung, $status.
 * Rendered inside admin_panel_shell (no own <h1>).
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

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
    $vorteileListe = json_decode((string)($s['perks'] ?? '[]'), true);
    $vorteileText = is_array($vorteileListe) ? implode("\n", $vorteileListe) : ''; ?>
    <details class="ch-card" style="margin-bottom:.75rem;">
        <summary class="ch-card__title" style="cursor:pointer;">
            <?= e((string)$s['label']) ?> (<?= e((string)$s['key_name']) ?>)
            · ab <?= (int)$s['min_points'] ?> Pkt.
            · <?= e(number_format((float)$s['discount_percent'], 2, ',', '.')) ?> %
            <?php if ((int)$s['is_active'] !== 1) : ?><span class="ch-badge">inaktiv</span><?php endif; ?>
        </summary>
        <form class="ch-form" method="post" action="<?= e(seite('admin_loyalty_tiers')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="tier_speichern">
            <input type="hidden" name="id_stufe" value="<?= (int)$s['id'] ?>">
            <div class="ch-form-row">
                <div class="ch-field">
                    <label class="ch-label" for="ts-bez-<?= (int)$s['id'] ?>">Bezeichnung</label>
                    <input class="ch-input" type="text" id="ts-bez-<?= (int)$s['id'] ?>"
                           name="bezeichnung" maxlength="60" required
                           value="<?= e((string)$s['label']) ?>">
                </div>
                <div class="ch-field">
                    <label class="ch-label" for="ts-min-<?= (int)$s['id'] ?>">Min. Punkte</label>
                    <input class="ch-input" type="number" id="ts-min-<?= (int)$s['id'] ?>"
                           name="min_punkte" min="0" value="<?= (int)$s['min_points'] ?>">
                </div>
                <div class="ch-field">
                    <label class="ch-label" for="ts-rab-<?= (int)$s['id'] ?>">Rabatt %</label>
                    <input class="ch-input" type="number" id="ts-rab-<?= (int)$s['id'] ?>"
                           name="rabatt_prozent" min="0" max="100" step="0.01"
                           value="<?= e(number_format((float)$s['discount_percent'], 2, '.', '')) ?>">
                </div>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ts-vor-<?= (int)$s['id'] ?>">
                    Vorteile (eine Zeile pro Vorteil)
                </label>
                <textarea class="ch-input" id="ts-vor-<?= (int)$s['id'] ?>" name="vorteile"
                          rows="3"><?= e($vorteileText) ?></textarea>
            </div>
            <label class="ch-label">
                <input type="checkbox" name="aktiv" value="1"
                    <?= (int)$s['is_active'] === 1 ? 'checked' : '' ?>> aktiv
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
            <?= e((string)$p['name']) ?> · <?= (int)$p['points_cost'] ?> Pkt.
            · <?= e((string)$p['type']) ?>
            <?php if ((int)$p['is_active'] !== 1) : ?><span class="ch-badge">inaktiv</span><?php endif; ?>
        </summary>
        <form class="ch-form" method="post" action="<?= e(seite('admin_loyalty_tiers')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="praemie_speichern">
            <input type="hidden" name="id_praemie" value="<?= (int)$p['reward_id'] ?>">
            <div class="ch-form-row">
                <div class="ch-field">
                    <label class="ch-label" for="pe-name-<?= (int)$p['reward_id'] ?>">Name</label>
                    <input class="ch-input" type="text" id="pe-name-<?= (int)$p['reward_id'] ?>"
                           name="name" maxlength="80" required value="<?= e((string)$p['name']) ?>">
                </div>
                <div class="ch-field">
                    <label class="ch-label" for="pe-kosten-<?= (int)$p['reward_id'] ?>">
                        Punkte-Kosten
                    </label>
                    <input class="ch-input" type="number" id="pe-kosten-<?= (int)$p['reward_id'] ?>"
                           name="punkte_kosten" min="1" value="<?= (int)$p['points_cost'] ?>">
                </div>
            </div>
            <div class="ch-form-row">
                <div class="ch-field">
                    <label class="ch-label" for="pe-typ-<?= (int)$p['reward_id'] ?>">Typ</label>
                    <select class="ch-input" id="pe-typ-<?= (int)$p['reward_id'] ?>" name="typ">
                        <?php foreach (['rabatt', 'freiticket', 'snack', 'vip'] as $t) : ?>
                            <option value="<?= e($t) ?>"
                                <?= (string)$p['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="ch-field">
                    <label class="ch-label" for="pe-wert-<?= (int)$p['reward_id'] ?>">Wert EUR</label>
                    <input class="ch-input" type="number" id="pe-wert-<?= (int)$p['reward_id'] ?>"
                           name="wert" min="0" step="0.01"
                           value="<?= $p['value'] !== null
                               ? e(number_format((float)$p['value'], 2, '.', '')) : '' ?>">
                </div>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pe-besch-<?= (int)$p['reward_id'] ?>">Beschreibung</label>
                <input class="ch-input" type="text" id="pe-besch-<?= (int)$p['reward_id'] ?>"
                       name="beschreibung" maxlength="255"
                       value="<?= e((string)($p['description'] ?? '')) ?>">
            </div>
            <label class="ch-label">
                <input type="checkbox" name="aktiv" value="1"
                    <?= (int)$p['is_active'] === 1 ? 'checked' : '' ?>> aktiv
            </label>
            <button class="ch-btn ch-btn--primary" type="submit">Prämie speichern</button>
        </form>
        <form method="post" action="<?= e(seite('admin_loyalty_tiers')) ?>"
              onsubmit="return confirm('Prämie wirklich löschen?');" style="margin-top:.5rem;">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="praemie_loeschen">
            <input type="hidden" name="id_praemie" value="<?= (int)$p['reward_id'] ?>">
            <button class="ch-btn" type="submit">Löschen</button>
        </form>
    </details>
<?php endforeach; ?>

