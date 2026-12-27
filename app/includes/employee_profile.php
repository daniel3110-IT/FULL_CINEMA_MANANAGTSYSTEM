<?php

/**
 * Rev. 99: extended employee profile — OpenLDAP is the employee master.
 *
 * The central "Neuen Mitarbeiter anlegen" form stores the Dolibarr/location
 * ("Standort")/HR profile as OpenLDAP attributes on the inetOrgPerson entry
 * under ou=people — NOT in the database:
 *   standard: givenName, sn, mail, mobile, homePostalAddress, postalCode,
 *             l (town), title, departmentNumber, employeeNumber, manager
 *   custom (cineHausEmployee schema): chCivility, chBirthDate,
 *             chEmploymentStart/End, chWeeklyHours, chHourlyRate, chStandort,
 *             chRefExt, chSyncStatus, chDolibarrUserId
 * Contract: blueprints/architecture/erp-crm-sync-and-locations.md
 *
 * Core-first: if LDAP is off/unreachable the local account creation still
 * works — profile attributes are then simply not stored (reported, never fatal).
 */

declare(strict_types=1);

require_once __DIR__ . '/ldap_client.php';
require_once __DIR__ . '/employee_provisioning.php';

/** Normalised LDAP uid for a login name (same rule as provisioning_ldap_employee). */
function employee_ldap_uid(string $login): string
{
    return strtolower((string)preg_replace('/[^a-z0-9._-]/i', '', $login));
}

/** Department groups offered in the form (enum department_group). */
function employee_abteilungsgruppen(): array
{
    return ['POS/Kasse', 'Snacks & Getränke', 'Bar & Lounge', 'Restaurant',
            'Projection/Technik', 'Admin'];
}

/** Optional Dolibarr warehouse list for the Standort select ([] when offline). */
function employee_standort_optionen(): array
{
    try {
        if (erp_provider_base('dolibarr') === '' || erp_provider_auth_headers('dolibarr') === null) {
            return [];
        }
        $res = erp_client_request('dolibarr', 'GET', '/api/index.php/warehouses?limit=100', [], 2);
        if (!($res['ok'] ?? false) || !is_array($res['data'] ?? null)) {
            return [];
        }
        $optionen = [];
        foreach ($res['data'] as $w) {
            if (is_array($w) && isset($w['id'])) {
                $optionen[] = [
                    'id'    => (int)$w['id'],
                    'label' => (string)($w['label'] ?? ($w['ref'] ?? ('#' . $w['id']))),
                ];
            }
        }
        return $optionen;
    } catch (Throwable) {
        return [];
    }
}

/** Validate a YYYY-MM-DD date string (empty → null). */
function employee_datum_oder_null($roh): ?string
{
    $wert = trim((string)$roh);
    if ($wert === '') {
        return null;
    }
    $teile = explode('-', $wert);
    if (count($teile) !== 3 || !checkdate((int)$teile[1], (int)$teile[2], (int)$teile[0])) {
        return null;
    }
    return $wert;
}

/**
 * Read + validate the extended profile fields from the POST body.
 * @return array{werte: array<string,mixed>, fehler: list<string>}
 */
function employee_profil_aus_post(): array
{
    $werte = [];
    $fehler = [];
    $text = static function (string $key, int $max) use (&$fehler): ?string {
        $v = trim((string)($_POST[$key] ?? ''));
        if ($v === '') {
            return null;
        }
        if (mb_strlen($v) > $max) {
            $fehler[] = __t('Feld zu lang: ' . $key . '.', 'Field too long: ' . $key . '.');
            return mb_substr($v, 0, $max);
        }
        return $v;
    };

    $werte['ref_ext']      = $text('ref_ext', 64);
    $werte['firstname']    = $text('firstname', 80);
    $werte['lastname']     = $text('lastname', 80);
    $werte['phone_mobile'] = $text('phone_mobile', 40);
    $werte['address']      = $text('address', 190);
    $werte['zip']          = $text('zip', 20);
    $werte['town']         = $text('town', 100);
    $werte['job_title']    = $text('job_title', 100);

    $civ = strtoupper(trim((string)($_POST['civility'] ?? '')));
    $werte['civility'] = in_array($civ, ['MR', 'MRS'], true) ? $civ : null;

    $gruppe = trim((string)($_POST['department_group'] ?? ''));
    $werte['department_group'] = in_array($gruppe, employee_abteilungsgruppen(), true)
        ? $gruppe : null;

    foreach (['birth_date', 'employment_start', 'employment_end'] as $datumFeld) {
        $roh = trim((string)($_POST[$datumFeld] ?? ''));
        $werte[$datumFeld] = employee_datum_oder_null($roh);
        if ($roh !== '' && $werte[$datumFeld] === null) {
            $fehler[] = __t('Ungültiges Datum: ' . $datumFeld . '.', 'Invalid date: ' . $datumFeld . '.');
        }
    }
    if ($werte['employment_start'] !== null && $werte['employment_end'] !== null
        && $werte['employment_end'] < $werte['employment_start']) {
        $fehler[] = __t('Beschäftigungsende liegt vor dem Beschäftigungsbeginn.',
            'Employment end is before employment start.');
        $werte['employment_end'] = null;
    }

    $standort = trim((string)($_POST['standort'] ?? ''));
    $werte['standort'] = $standort !== '' ? mb_substr($standort, 0, 64) : null;
    $supUid = strtolower(trim((string)($_POST['supervisor_uid'] ?? '')));
    $werte['supervisor_uid'] = preg_match('/^[a-z0-9._-]{1,64}$/', $supUid) === 1 ? $supUid : null;

    foreach (['weekly_hours' => 168.0, 'hourly_rate' => 10000.0] as $zahlFeld => $maxWert) {
        $roh = str_replace(',', '.', trim((string)($_POST[$zahlFeld] ?? '')));
        if ($roh === '') {
            $werte[$zahlFeld] = null;
            continue;
        }
        if (!is_numeric($roh) || (float)$roh < 0 || (float)$roh > $maxWert) {
            $fehler[] = __t('Ungültiger Wert: ' . $zahlFeld . '.', 'Invalid value: ' . $zahlFeld . '.');
            $werte[$zahlFeld] = null;
            continue;
        }
        $werte[$zahlFeld] = round((float)$roh, 2);
    }

    return ['werte' => $werte, 'fehler' => $fehler];
}

/**
 * Map the validated profile onto the LdapClient::kontoAnlegen() payload keys
 * (standard inetOrgPerson attributes + custom cineHausEmployee attributes).
 *
 * @param array<string,mixed> $werte employee_profil_aus_post()['werte']
 * @param array{employee_number?:string} $kontext personal number (P-######)
 * @return array<string,mixed>
 */
function employee_profil_zu_ldap_daten(array $werte, array $kontext = []): array
{
    $managerDn = '';
    $supUid = trim((string)($werte['supervisor_uid'] ?? ''));
    if ($supUid !== '') {
        $baseDn = (string)ldap_konfig()['base_dn'];
        $esc = function_exists('ldap_escape') ? ldap_escape($supUid, '', LDAP_ESCAPE_DN) : $supUid;
        $managerDn = 'uid=' . $esc . ',ou=people,' . $baseDn;
    }
    $zahl = static fn(string $key): ?string => isset($werte[$key]) && $werte[$key] !== null
        ? (string)$werte[$key] : null;
    return array_filter([
        // standard inetOrgPerson attributes
        'titel'          => $werte['job_title'] ?? null,
        'abteilung'      => $werte['department_group'] ?? null,
        'personalnummer' => $kontext['employee_number'] ?? null,
        'mobil'          => $werte['phone_mobile'] ?? null,
        'adresse'        => $werte['address'] ?? null,
        'plz'            => $werte['zip'] ?? null,
        'ort'            => $werte['town'] ?? null,
        'vorgesetzter'   => $managerDn,
        // custom cineHausEmployee attributes (schema optional, see LdapClient)
        'civility'         => $werte['civility'] ?? null,
        'birth_date'       => $werte['birth_date'] ?? null,
        'employment_start' => $werte['employment_start'] ?? null,
        'employment_end'   => $werte['employment_end'] ?? null,
        'weekly_hours'     => $zahl('weekly_hours'),
        'hourly_rate'      => $zahl('hourly_rate'),
        'standort'         => $werte['standort'] ?? null,
        'ref_ext'          => $werte['ref_ext'] ?? null,
    ], static fn($v): bool => $v !== null && trim((string)$v) !== '');
}

/**
 * Map an LDAP employee entry (ldap_get_entries() row, lower-case keys) onto
 * the Dolibarr payload profile keys used by provisioning_dolibarr_employee().
 *
 * @param array<string,mixed> $zeile LDAP entry row (findePerson()['data'])
 * @return array<string,mixed>
 */
function employee_ldap_profil_als_sync(array $zeile): array
{
    $wert = static function (string $key) use ($zeile): ?string {
        $v = trim((string)($zeile[$key] ?? ''));
        return $v !== '' ? $v : null;
    };
    return [
        'login'            => $wert('uid'),          // login is replaced by the caller's username
        'civility'         => $wert('chcivility'),
        'firstname'        => $wert('givenname'),
        'lastname'         => $wert('sn'),
        'birth_date'       => $wert('chbirthdate'),
        'phone_mobile'     => $wert('mobile'),
        'address'          => $wert('homepostaladdress'),
        'zip'              => $wert('postalcode'),
        'town'             => $wert('l'),
        'location_id'      => $wert('chstandort'),
        'department_group' => $wert('departmentnumber'),
        'fk_user'          => 0,
        'job_title'        => $wert('title'),
        'employment_start' => $wert('chemploymentstart'),
        'employment_end'   => $wert('chemploymentend'),
        'weekly_hours'     => $wert('chweeklyhours'),
        'hourly_rate'      => $wert('chhourlyrate'),
        'ref_ext'          => $wert('chrefext'),
    ];
}

/**
 * Persist the Dolibarr sync outcome on the LDAP entry (chSyncStatus +
 * chDolibarrUserId). No database write — OpenLDAP is the employee master.
 *
 * @return array{ok:bool,data:bool,error:string}
 */
function employee_ldap_sync_schreiben(string $dn, string $status, int $dolibarrId): array
{
    if ($dn === '') {
        return ['ok' => false, 'data' => false, 'error' => 'Kein LDAP-DN.'];
    }
    if (!in_array($status, ['synced', 'pending', 'error'], true)) {
        $status = 'pending';
    }
    $aenderung = ['chSyncStatus' => $status];
    if ($dolibarrId > 0) {
        $aenderung['chDolibarrUserId'] = (string)$dolibarrId;
    }
    return (new LdapClient())->kontoAktualisieren($dn, $aenderung);
}

/**
 * Manual retry trigger: re-send the Dolibarr provisioning payload for one
 * employee, reading the master data from the LDAP entry (chSyncStatus ...).
 *
 * @return array{ok:bool,error:string,bereits:bool}
 */
function employee_dolibarr_retry(string $uid): array
{
    $uid = trim($uid);
    if ($uid === '') {
        return ['ok' => false, 'error' => __t('Keine LDAP-Kennung.', 'No LDAP identifier.'), 'bereits' => false];
    }
    $client = new LdapClient();
    $treffer = $client->findePerson($uid);
    if (!($treffer['ok'] ?? false) || !is_array($treffer['data'] ?? null)) {
        return ['ok' => false,
                'error' => __t('Kein LDAP-Konto gefunden.', 'No LDAP account found.'),
                'bereits' => false];
    }
    $zeile = $treffer['data'];
    $dn = (string)($zeile['dn'] ?? '');
    if ((string)($zeile['chsyncstatus'] ?? '') === 'synced'
        && (string)($zeile['chdolibarruserid'] ?? '') !== '') {
        return ['ok' => true, 'error' => '', 'bereits' => true];
    }
    $login = (string)($zeile['uid'] ?? $uid);
    $profil = employee_ldap_profil_als_sync($zeile);
    $profil['login'] = $login;
    $ergebnis = provisioning_dolibarr_employee(
        $login,
        ((string)($zeile['mail'] ?? '')) !== '' ? (string)$zeile['mail'] : null,
        'mitarbeiter',
        [],
        $profil
    );
    employee_ldap_sync_schreiben(
        $dn,
        (string)($ergebnis['sync_status'] ?? 'pending'),
        (int)($ergebnis['id'] ?? 0)
    );
    return [
        'ok'      => (bool)($ergebnis['ok'] ?? false),
        'error'   => (string)($ergebnis['error'] ?? ''),
        'bereits' => false,
    ];
}
