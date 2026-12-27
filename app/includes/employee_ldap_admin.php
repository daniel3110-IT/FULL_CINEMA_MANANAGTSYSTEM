<?php

/**
 * Rev. 99: admin-flow helpers for the OpenLDAP-backed employee management
 * (admin_employees controller keeps the HTTP/CSRF flow; this file owns the
 * LDAP orchestration so the controller stays under the 350-line cap).
 *
 * OpenLDAP is the employee master — the database only links the login account
 * (members.ldap_uid) and the roles; profile data lives on the LDAP entry.
 */

declare(strict_types=1);

require_once __DIR__ . '/employee_profile.php';
require_once __DIR__ . '/employee_provisioning.php';

/**
 * Provision a freshly created employee: OpenLDAP account (full profile
 * attributes) + Dolibarr user, then persist the linkage/sync state.
 *
 * @param list<int> $rollen
 * @param array<string,mixed> $profilWerte employee_profil_aus_post()['werte']
 * @return array{ldap: array<string,mixed>, dolibarr: array<string,mixed>}
 */
function employee_provisioning_ausfuehren(string $name, ?string $email, string $passwort,
                                          string $rolle, array $rollen, array $profilWerte,
                                          string $pn, int $memberId): array
{
    if (($profilWerte['ref_ext'] ?? null) === null) {
        $profilWerte['ref_ext'] = 'EMP-' . $memberId;
    }
    $ldapDaten = employee_profil_zu_ldap_daten($profilWerte, ['employee_number' => $pn]);
    $profilDolibarr = $profilWerte;
    $profilDolibarr['location_id'] = $profilWerte['standort'] ?? null;
    $provisioning = provisioning_employee(
        $name, $email, $passwort, $rolle, $rollen, $profilDolibarr, $ldapDaten
    );
    if (($provisioning['ldap']['ok'] ?? false) === true) {
        $ldapUid = (string)($provisioning['ldap']['uid'] ?? '');
        if ($ldapUid !== '') {
            try {
                pdo()->prepare(
                    "UPDATE members SET ldap_uid = ?
                      WHERE member_id = ? AND (ldap_uid IS NULL OR ldap_uid = '')"
                )->execute([$ldapUid, $memberId]);
            } catch (Throwable) {
                // legacy schema without ldap_uid — the directory falls back to employeeNumber
            }
        }
        // Dolibarr sync state is stored on the LDAP entry (chSyncStatus …).
        employee_ldap_sync_schreiben(
            (string)($provisioning['ldap']['dn'] ?? ''),
            (string)($provisioning['dolibarr']['sync_status'] ?? 'pending'),
            (int)($provisioning['dolibarr']['id'] ?? 0)
        );
    }
    return $provisioning;
}

/** Resolve the LDAP uid for a member id (ldap_uid, else derived from the name). */
function employee_member_ldap_uid(int $memberId): string
{
    $stmt = pdo()->prepare('SELECT ldap_uid, name FROM members WHERE member_id = ?');
    $stmt->execute([$memberId]);
    $zeile = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($zeile === false) {
        return '';
    }
    $uid = trim((string)($zeile['ldap_uid'] ?? ''));
    if ($uid === '') {
        $uid = employee_ldap_uid((string)($zeile['name'] ?? ''));
    }
    return $uid;
}

/**
 * Build the LDAP directory index for the employee directory view:
 *   nach_uid     : lowercase uid → LDAP row
 *   nach_nummer  : lowercase employeeNumber → LDAP row
 *   vorgesetzte  : lowercase uid → cn (datalist options)
 *
 * @return array{nach_uid: array<string,array<string,string>>, nach_nummer: array<string,array<string,string>>, vorgesetzte: array<string,string>}
 */
function employee_ldap_verzeichnis_index(): array
{
    $index = ['nach_uid' => [], 'nach_nummer' => [], 'vorgesetzte' => []];
    try {
        $res = (new LdapClient())->benutzer('(objectClass=inetOrgPerson)', 300);
        foreach ((array)($res['data'] ?? []) as $zeile) {
            $uid = strtolower((string)($zeile['uid'] ?? ''));
            if ($uid !== '') {
                $index['nach_uid'][$uid] = $zeile;
                $index['vorgesetzte'][$uid] = (string)($zeile['cn'] ?? $uid);
            }
            $nr = strtolower((string)($zeile['employeenumber'] ?? ''));
            if ($nr !== '') {
                $index['nach_nummer'][$nr] = $zeile;
            }
        }
    } catch (Throwable) {
        // LDAP offline → empty index, the directory shows "–" (core-first).
    }
    return $index;
}
