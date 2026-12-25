<?php

/**
 * Partial: Profil — extended master data & preferences (S6 / T6.3).
 * Variables: $profil (Benutzer row subset), $saalListe, $praeferenzen (Rev. 67).
 * GDPR: consent flags are explicit opt-ins; accessibility data (if set) is
 * handled server-side only and never publicly rendered.
 */

declare(strict_types=1);

$favListe = json_decode((string)($profil['favorite_genres'] ?? '[]'), true);
$favText = is_array($favListe) ? implode(', ', $favListe) : '';
$sprachen = [
    'DE'     => 'Deutsch (synchronisiert)',
    'OV'     => 'Originalversion (OV)',
    'OmU'    => 'Original mit Untertiteln (OmU)',
    'Dubbed' => 'Synchronisiert (Dubbed)',
];
$aktuelleSprache = (string)($profil['language_preference'] ?? 'DE');
$aktSaal = (int)($profil['preferred_hall_id'] ?? 0);
?>
<section class="ch-card" aria-labelledby="profil-pref-titel">
    <h2 class="ch-card__title" id="profil-pref-titel">Stammdaten & Präferenzen</h2>
    <p class="ch-text-muted">
        Diese Angaben nutzen wir ausschließlich für deinen Mitgliederbereich
        (Empfehlungen, Sprache, Wunschsaal). Newsletter und Push sind freiwillige
        Opt-ins – jederzeit hier widerrufbar.
    </p>
    <form class="ch-form" method="post" action="<?= e(seite('member')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="profile_save">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="profil-sprache">Sprachpräferenz</label>
                <select class="ch-input" id="profil-sprache" name="sprach_praeferenz">
                    <?php foreach ($sprachen as $key => $label) : ?>
                        <option value="<?= e($key) ?>"
                            <?= $aktuelleSprache === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="profil-saal">Wunschsaal (optional)</label>
                <select class="ch-input" id="profil-saal" name="bevorzugter_saal">
                    <option value="0">– kein Wunschsaal –</option>
                    <?php foreach ($saalListe as $s) : ?>
                        <option value="<?= (int)$s['hall_id'] ?>"
                            <?= $aktSaal === (int)$s['hall_id'] ? 'selected' : '' ?>>
                            Saal <?= e((string)$s['name']) ?> (<?= e((string)$s['type']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="profil-land">Land</label>
                <input class="ch-input" type="text" id="profil-land" name="land"
                       maxlength="60" value="<?= e((string)($profil['country'] ?? 'DE')) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="profil-plz">PLZ (numerisch)</label>
                <input class="ch-input" type="text" id="profil-plz" name="plz"
                       maxlength="10" inputmode="numeric"
                       value="<?= e((string)($profil['postal_code'] ?? '')) ?>">
            </div>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="profil-genres">Lieblingsgenres (kommagetrennt)</label>
            <input class="ch-input" type="text" id="profil-genres" name="favoriten_genres"
                   maxlength="200" value="<?= e($favText) ?>"
                   placeholder="z. B. Sci-Fi, Drama, Komödie">
        </div>
        <div class="ch-field">
            <label class="ch-label">
                <input type="checkbox" name="newsletter_optin" value="1"
                    <?= (int)($profil['newsletter_opt_in'] ?? 0) === 1 ? 'checked' : '' ?>>
                Newsletter-E-Mails erhalten (Opt-in, jederzeit widerrufbar)
            </label>
        </div>
        <div class="ch-field">
            <label class="ch-label">
                <input type="checkbox" name="push_optin" value="1"
                    <?= (int)($profil['push_opt_in'] ?? 0) === 1 ? 'checked' : '' ?>>
                Push-Benachrichtigungen erhalten (Opt-in, jederzeit widerrufbar)
            </label>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit">Präferenzen speichern</button>
    </form>
</section>

<?php // Rev. 80: "Sitzpräferenz speichern" removed completely from the profile
// (per requirement — seat preferences are no longer managed in the profile). ?>
