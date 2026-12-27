<?php

/**
 * Rev. 89: Automated employee provisioning — Management Center → employee
 * creation creates and links the user account in OpenLDAP (ou=people, incl.
 * group memberships for Authentik SSO via LdapClient::kontoAnlegen) and the
 * corresponding employee/user record in Dolibarr ERP/CRM (REST API, DOLAPIKEY).
 *
 * Every step is best-effort and never throws; when an integration is switched
 * off the step reports ok=false with a reason instead of blocking the local
 * account creation (local DB account is always created first by the caller).
 */

declare(strict_types=1);

require_once __DIR__ . '/ldap_client.php';
require_once __DIR__ . '/erp_client.php';

/**
 * Run the full provisioning pipeline for a freshly created employee.
 *
 * @param list<int> $rollenIds selected PersonalRolle IDs (kept for future group mapping)
 * @param array<string,mixed> $profil Rev. 99: validated employee profile (firstname/…)
 * @param array<string,mixed> $ldapDaten Rev. 99: LDAP attribute payload (profil→LDAP)
 * @return array{ldap: array{ok:bool,error:string,uid:string,custom:bool}, dolibarr: array{ok:bool,error:string,id:int,sync_status:string}}
 */
function provisioning_employee(string $username, ?string $email, string $password,
                                string $rolle, array $rollenIds = [],
                                array $profil = [], array $ldapDaten = []): array
{
    // Initial password (create only) travels with the profile payload.
    if (($profil['password'] ?? '') === '') {
        $profil['password'] = $password;
    }
    return [
        'ldap'     => provisioning_ldap_employee($username, $email, $password, $rolle, $profil, $ldapDaten),
        'dolibarr' => provisioning_dolibarr_employee($username, $email, $rolle, $rollenIds, $profil),
    ];
}

/**
 * Create the OpenLDAP account under ou=people,dc=cinehaus,dc=local.
 * Rev. 99: carries the extended employee master attributes (profil → LDAP).
 *
 * @param array<string,mixed> $profil validated profile (firstname/lastname/…)
 * @param array<string,mixed> $ldapDaten employee_profil_zu_ldap_daten() payload
 * @return array{ok:bool,error:string,uid:string,custom:bool}
 */
function provisioning_ldap_employee(string $username, ?string $email, string $password,
                                    string $rolle = 'mitarbeiter',
                                    array $profil = [], array $ldapDaten = []): array
{
    try {
        $client = new LdapClient();
        if (!$client->isConfigured()) {
            return ['ok' => false, 'error' => 'LDAP integration is off or not configured.',
                    'uid' => '', 'custom' => false];
        }
        $uid = strtolower((string)preg_replace('/[^a-z0-9._-]/i', '', $username));
        if ($uid === '') {
            return ['ok' => false, 'error' => 'Invalid LDAP uid.', 'uid' => '', 'custom' => false];
        }
        $teile = (array)preg_split('/[._-]/', $uid);
        $vorname = trim((string)($profil['firstname'] ?? ''));
        if ($vorname === '') {
            $vorname = ucfirst((string)($teile[0] ?? $uid));
        }
        $nachname = trim((string)($profil['lastname'] ?? ''));
        if ($nachname === '') {
            $nachname = ucfirst((string)($teile[1] ?? 'employees'));
        }
        // Rev. 99: extended employee master attributes (standard + ch* custom).
        $daten = array_merge($ldapDaten, [
            'uid'      => $uid,
            'vorname'  => $vorname,
            'nachname' => $nachname,
            'mail'     => (string)($email !== null && $email !== '' ? $email : $uid . '@cinehaus.local'),
            'passwort' => $password,
            // Staff role group for Authentik SSO (two-tier DIT, Rev. 85).
            'gruppe'   => $rolle === 'admin' ? 'super_admin' : 'staff_member',
        ]);
        if (!isset($daten['abteilung']) || $daten['abteilung'] === '') {
            $daten['abteilung'] = $rolle === 'admin' ? 'Administration' : 'Staff';
        }
        $res = $client->kontoAnlegen($daten);
        return [
            'ok'     => (bool)($res['ok'] ?? false),
            'error'  => (string)($res['error'] ?? ''),
            'uid'    => (bool)($res['ok'] ?? false) ? $uid : '',
            'dn'     => (string)($res['data'] ?? ''),
            'custom' => (bool)($res['custom'] ?? false),
        ];
    } catch (Throwable $e) {
        error_log('[provisioning] ldap: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'LDAP provisioning error.', 'uid' => '', 'custom' => false];
    }
}

/**
 * Create the Dolibarr employee/user record (POST /api/index.php/users).
 * Rev. 99: full Dolibarr profile payload (employee: 1, statut: 1) + sync_status.
 *
 * @param list<int> $rollenIds selected PersonalRolle IDs
 * @param array<string,mixed> $profil extended profile (see employee_profile.php)
 * @return array{ok:bool,error:string,id:int,sync_status:string}
 */
function provisioning_dolibarr_employee(string $username, ?string $email,
                                        string $rolle, array $rollenIds = [],
                                        array $profil = []): array
{
    try {
        if (erp_provider_base('dolibarr') === '') {
            return ['ok' => false, 'error' => 'Dolibarr integration is off.',
                    'id' => 0, 'sync_status' => 'pending'];
        }
        if (erp_provider_auth_headers('dolibarr') === null) {
            return ['ok' => false, 'error' => 'DOLIBARR_API_KEY is not configured.',
                    'id' => 0, 'sync_status' => 'pending'];
        }
        $payload = provisioning_dolibarr_payload($username, $email, $rolle, $rollenIds, $profil);
        $res = erp_client_request('dolibarr', 'POST', '/api/index.php/users', $payload, 5);
        if ((bool)($res['ok'] ?? false)) {
            $daten = $res['data'] ?? null;
            $id = is_array($daten) ? (int)($daten['id'] ?? 0) : (int)$daten;
            return ['ok' => true, 'error' => '', 'id' => $id, 'sync_status' => 'synced'];
        }
        return ['ok' => false, 'error' => (string)($res['error'] ?? ''),
                'id' => 0, 'sync_status' => 'error'];
    } catch (Throwable $e) {
        error_log('[provisioning] dolibarr: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'Dolibarr provisioning error.',
                'id' => 0, 'sync_status' => 'error'];
    }
}

/**
 * Rev. 99: map the local employee profile onto the Dolibarr llx_user payload.
 * Field-mapping table: blueprints/architecture/erp-crm-sync-and-locations.md §2.
 *
 * @param list<int> $rollenIds
 * @param array<string,mixed> $profil
 * @return array<string,mixed>
 */
function provisioning_dolibarr_payload(string $username, ?string $email,
                                       string $rolle, array $rollenIds = [],
                                       array $profil = []): array
{
    $wert = static fn(string $key): string => trim((string)($profil[$key] ?? ''));
    $payload = [
        'login'        => $wert('login') !== '' ? $wert('login') : $username,
        'lastname'     => $wert('lastname') !== '' ? $wert('lastname') : $username,
        'firstname'    => $wert('firstname'),
        'email'        => (string)($email ?? ''),
        'employee'     => 1,
        'statut'       => 1,
        'job'          => $wert('job_title') !== ''
            ? $wert('job_title')
            : ($rolle === 'admin' ? 'Administrator' : 'employees'),
        'note_private' => 'CineHouse provisioning rev99; roles=' . implode(',', $rollenIds)
            . ($wert('department_group') !== '' ? '; group=' . $wert('department_group') : ''),
    ];
    // Personal & contact → llx_user columns (only non-empty values are sent).
    foreach ([
        'civility'     => 'civility',
        'birth_date'   => 'birthday',
        'phone_mobile' => 'user_mobile',
        'address'      => 'address',
        'zip'          => 'zipcode',
        'town'         => 'town',
    ] as $lokal => $dolibarr) {
        if ($wert($lokal) !== '') {
            $payload[$dolibarr] = $wert($lokal);
        }
    }
    // HR & contract → llx_user columns.
    foreach (['employment_start' => 'dateemployment', 'employment_end' => 'dateemploymentend'] as $lokal => $dolibarr) {
        if ($wert($lokal) !== '') {
            $payload[$dolibarr] = $wert($lokal);
        }
    }
    if ($wert('weekly_hours') !== '') {
        $payload['weeklyhours'] = (float)$wert('weekly_hours');
    }
    if ($wert('hourly_rate') !== '') {
        $payload['thm'] = (float)$wert('hourly_rate');
    }
    if ($wert('ref_ext') !== '') {
        $payload['ref_ext'] = $wert('ref_ext');
    }
    if ((int)($profil['fk_user'] ?? 0) > 0) {
        $payload['fk_user'] = (int)$profil['fk_user'];
    }
    if ((int)($profil['location_id'] ?? 0) > 0) {
        // Standort → Dolibarr extrafield options_standort (blueprint §3).
        $payload['array_options'] = ['options_standort' => (string)(int)$profil['location_id']];
    }
    if ($wert('password') !== '') {
        $payload['password'] = $wert('password');   // initial password, never logged
    }
    return $payload;
}
