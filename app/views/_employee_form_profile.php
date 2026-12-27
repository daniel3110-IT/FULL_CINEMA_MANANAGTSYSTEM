<?php

/**
 * Partial: Rev. 99 — extended employee form sections for the central Dolibarr
 * ERP/CRM profile + location ("Standort") data. Included by
 * app/views/admin_employees.php inside the "Neuen Mitarbeiter anlegen" form.
 *
 * Expects (from app/controllers/admin_employees.php):
 *   $abteilungsGruppen, $standortOptionen, $vorgesetzte
 */

declare(strict_types=1);

$epStandortOptionen = $standortOptionen ?? [];
$epAbteilungsGruppen = $abteilungsGruppen ?? [];
$epVorgesetzte = $vorgesetzteUids ?? [];
?>
<fieldset class="ch-field">
    <legend class="ch-label"><?= e(__t('Persönliche Daten & Kontakt', 'Personal & Contact')) ?></legend>
    <div class="ch-form-row">
        <div class="ch-field">
            <label class="ch-label" for="ma-civility"><?= e(__t('Anrede', 'Civility')) ?></label>
            <select class="ch-input" id="ma-civility" name="civility">
                <option value=""><?= e(__t('— keine Angabe —', '— none —')) ?></option>
                <option value="MR"><?= e(__t('Herr (MR)', 'Mr (MR)')) ?></option>
                <option value="MRS"><?= e(__t('Frau (MRS)', 'Mrs (MRS)')) ?></option>
            </select>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="ma-vorname"><?= e(__t('Vorname', 'First name')) ?></label>
            <input class="ch-input" id="ma-vorname" type="text" name="firstname" maxlength="80">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="ma-nachname"><?= e(__t('Nachname', 'Last name')) ?></label>
            <input class="ch-input" id="ma-nachname" type="text" name="lastname" maxlength="80">
        </div>
    </div>
    <div class="ch-form-row">
        <div class="ch-field">
            <label class="ch-label" for="ma-geburtsdatum"><?= e(__t('Geburtsdatum', 'Birth date')) ?></label>
            <input class="ch-input" id="ma-geburtsdatum" type="date" name="birth_date">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="ma-email"><?= e(__t('E-Mail (optional)', 'Email (optional)')) ?></label>
            <input class="ch-input" id="ma-email" type="email" name="email" maxlength="254">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="ma-mobil"><?= e(__t('Mobiltelefon', 'Mobile phone')) ?></label>
            <input class="ch-input" id="ma-mobil" type="tel" name="phone_mobile" maxlength="40">
        </div>
    </div>
    <div class="ch-form-row">
        <div class="ch-field">
            <label class="ch-label" for="ma-adresse"><?= e(__t('Adresse', 'Address')) ?></label>
            <input class="ch-input" id="ma-adresse" type="text" name="address" maxlength="190">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="ma-plz"><?= e(__t('PLZ', 'ZIP')) ?></label>
            <input class="ch-input" id="ma-plz" type="text" name="zip" maxlength="20">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="ma-ort"><?= e(__t('Ort', 'Town')) ?></label>
            <input class="ch-input" id="ma-ort" type="text" name="town" maxlength="100">
        </div>
    </div>
</fieldset>

<fieldset class="ch-field">
    <legend class="ch-label"><?= e(__t('Standort & Organisation', 'Location & Organization')) ?></legend>
    <div class="ch-form-row">
        <div class="ch-field">
            <label class="ch-label" for="ma-standort"><?= e(__t('Standort', 'Location (Standort)')) ?></label>
            <?php if ($epStandortOptionen !== []) : ?>
                <select class="ch-input" id="ma-standort" name="standort">
                    <option value=""><?= e(__t('— kein Standort —', '— no location —')) ?></option>
                    <?php foreach ($epStandortOptionen as $standort) : ?>
                        <option value="<?= (int)$standort['id'] ?>"><?= e((string)$standort['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php else : ?>
                <input class="ch-input" id="ma-standort" type="text" name="standort" maxlength="64"
                       placeholder="<?= e(__t('Standort-ID oder -Kürzel', 'Location ID or code')) ?>">
            <?php endif; ?>
            <small class="ch-text-muted"><?= e(__t(
                'Gespeichert im OpenLDAP (chStandort); Dolibarr: options_standort.',
                'Stored in OpenLDAP (chStandort); Dolibarr: options_standort.'
            )) ?></small>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="ma-abteilungsgruppe"><?= e(__t('Bereichsgruppe', 'Department group')) ?></label>
            <select class="ch-input" id="ma-abteilungsgruppe" name="department_group">
                <option value=""><?= e(__t('— keine —', '— none —')) ?></option>
                <?php foreach ($epAbteilungsGruppen as $gruppe) : ?>
                    <option value="<?= e((string)$gruppe) ?>"><?= e((string)$gruppe) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="ma-vorgesetzter"><?= e(__t('Vorgesetzte/r (LDAP-uid)', 'Supervisor (LDAP uid)')) ?></label>
            <input class="ch-input" id="ma-vorgesetzter" type="text" name="supervisor_uid"
                   maxlength="64" list="ma-vorgesetzte-list" autocomplete="off"
                   placeholder="<?= e(__t('z. B. l.bergmann', 'e.g. l.bergmann')) ?>">
            <datalist id="ma-vorgesetzte-list">
                <?php foreach ($epVorgesetzte as $vgUid => $vgName) : ?>
                    <option value="<?= e((string)$vgUid) ?>"><?= e((string)$vgName) ?></option>
                <?php endforeach; ?>
            </datalist>
            <small class="ch-text-muted"><?= e(__t(
                'LDAP-Attribut manager (uid des/der Vorgesetzten).',
                'LDAP attribute manager (uid of the supervisor).'
            )) ?></small>
        </div>
    </div>
</fieldset>

<fieldset class="ch-field">
    <legend class="ch-label"><?= e(__t('Personal & Vertrag', 'HR & Contract')) ?></legend>
    <div class="ch-form-row">
        <div class="ch-field">
            <label class="ch-label" for="ma-position"><?= e(__t('Position / Jobtitel', 'Job title')) ?></label>
            <input class="ch-input" id="ma-position" type="text" name="job_title" maxlength="100">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="ma-eintritt"><?= e(__t('Beschäftigungsbeginn', 'Employment start')) ?></label>
            <input class="ch-input" id="ma-eintritt" type="date" name="employment_start">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="ma-austritt"><?= e(__t('Beschäftigungsende (optional)', 'Employment end (optional)')) ?></label>
            <input class="ch-input" id="ma-austritt" type="date" name="employment_end">
        </div>
    </div>
    <div class="ch-form-row">
        <div class="ch-field">
            <label class="ch-label" for="ma-wochenstunden"><?= e(__t('Wochenstunden', 'Weekly hours')) ?></label>
            <input class="ch-input" id="ma-wochenstunden" type="number" name="weekly_hours"
                   min="0" max="168" step="0.5" placeholder="z. B. 20">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="ma-stundenlohn"><?= e(__t('Stundenlohn (€)', 'Hourly rate (€)')) ?></label>
            <input class="ch-input" id="ma-stundenlohn" type="number" name="hourly_rate"
                   min="0" max="10000" step="0.01" placeholder="z. B. 14.50">
        </div>
    </div>
</fieldset>
