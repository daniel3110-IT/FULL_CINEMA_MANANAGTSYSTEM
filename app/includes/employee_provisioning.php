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
 * @return array{ldap: array{ok:bool,error:string}, dolibarr: array{ok:bool,error:string}}
 */
function provisioning_employee(string $username, ?string $email, string $password,
                                string $rolle, array $rollenIds = []): array
{
    return [
        'ldap'     => provisioning_ldap_employee($username, $email, $password, $rolle),
        'dolibarr' => provisioning_dolibarr_employee($username, $email, $rolle, $rollenIds),
    ];
}

/**
 * Create the OpenLDAP account under ou=people,dc=cinehaus,dc=local.
 * @return array{ok:bool,error:string}
 */
function provisioning_ldap_employee(string $username, ?string $email, string $password,
                                    string $rolle = 'mitarbeiter'): array
{
    try {
        $client = new LdapClient();
        if (!$client->isConfigured()) {
            return ['ok' => false, 'error' => 'LDAP integration is off or not configured.'];
        }
        $uid = strtolower((string)preg_replace('/[^a-z0-9._-]/i', '', $username));
        if ($uid === '') {
            return ['ok' => false, 'error' => 'Invalid LDAP uid.'];
        }
        $teile = (array)preg_split('/[._-]/', $uid);
        $vorname = ucfirst((string)($teile[0] ?? $uid));
        $nachname = ucfirst((string)($teile[1] ?? 'employees'));
        $res = $client->kontoAnlegen([
            'uid'      => $uid,
            'vorname'  => $vorname,
            'nachname' => $nachname,
            'mail'     => (string)($email !== null && $email !== '' ? $email : $uid . '@cinehaus.local'),
            'abteilung' => $rolle === 'admin' ? 'Administration' : 'Staff',
            'passwort' => $password,
            // Staff role group for Authentik SSO (two-tier DIT, Rev. 85).
            'gruppe'   => $rolle === 'admin' ? 'super_admin' : 'staff_member',
        ]);
        return ['ok' => (bool)($res['ok'] ?? false), 'error' => (string)($res['error'] ?? '')];
    } catch (Throwable $e) {
        error_log('[provisioning] ldap: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'LDAP provisioning error.'];
    }
}

/**
 * Create the Dolibarr employee/user record (POST /api/index.php/users).
 * @param list<int> $rollenIds selected PersonalRolle IDs
 * @return array{ok:bool,error:string}
 */
function provisioning_dolibarr_employee(string $username, ?string $email,
                                        string $rolle, array $rollenIds = []): array
{
    try {
        if (erp_provider_base('dolibarr') === '') {
            return ['ok' => false, 'error' => 'Dolibarr integration is off.'];
        }
        if (erp_provider_auth_headers('dolibarr') === null) {
            return ['ok' => false, 'error' => 'DOLIBARR_API_KEY is not configured.'];
        }
        $payload = [
            'lastname'  => $username,
            'firstname' => '',
            'login'     => $username,
            'email'     => (string)($email ?? ''),
            'employee'  => 1,
            'job'       => $rolle === 'admin' ? 'Administrator' : 'employees',
            'note_private' => 'CineHouse provisioning rev89; roles=' . implode(',', $rollenIds),
        ];
        $res = erp_client_request('dolibarr', 'POST', '/api/index.php/users', $payload, 5);
        return ['ok' => (bool)($res['ok'] ?? false), 'error' => (string)($res['error'] ?? '')];
    } catch (Throwable $e) {
        error_log('[provisioning] dolibarr: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'Dolibarr provisioning error.'];
    }
}
