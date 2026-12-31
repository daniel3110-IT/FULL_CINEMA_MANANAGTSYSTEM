<?php

/**
 * Trait: LdapClient account writes (kontoAnlegen, kontoAktualisieren, passwort, groups).
 * Extracted from includes/ldap_client.php (Phase II S3-005 split);
 * used by final class LdapClient.
 */

declare(strict_types=1);

trait LdapClientAccountsTrait
{
    /**
     * Neues Mitarbeiterkonto anlegen (Nextcloud nutzt dasselbe DIT).
     *
     * Rev. 39 fixes: DN parts with LDAP_ESCAPE_DN, attribute VALUES NOT
     * escaped (sonst korrupte Namen), userPassword als {SSHA}.
     *
     * @param array{uid:string,vorname:string,nachname:string,mail:string,
     *              titel?:string,abteilung?:string,passwort:string,gruppe?:string} $daten
     * @return array{ok:bool,data:string,error:string}
     */
    public function kontoAnlegen(array $daten): array
    {
        $r = $this->verbindung();
        if (!$r['ok']) {
            return ['ok' => false, 'data' => '', 'error' => $r['error']];
        }
        $uid = trim((string)($daten['uid'] ?? ''));
        $passwort = (string)($daten['passwort'] ?? '');
        if ($uid === '' || $passwort === '') {
            return ['ok' => false, 'data' => '', 'error' => 'uid und Passwort sind Pflicht.'];
        }
        $dn = 'uid=' . $this->dnWert($uid) . ',ou=people,' . $this->baseDn;
        $cn = trim(($daten['vorname'] ?? '') . ' ' . ($daten['nachname'] ?? ''));
        $eintrag = [
            'objectClass'  => ['top', 'inetOrgPerson'],
            'uid'          => $uid,
            'cn'           => $cn,
            'sn'           => (string)($daten['nachname'] ?? ''),
            'givenName'    => (string)($daten['vorname'] ?? ''),
            'mail'         => (string)($daten['mail'] ?? ''),
            'userPassword' => self::sshaHash($passwort),
        ];
        // Rev. 99: employee master attributes (standard inetOrgPerson).
        $standard = [
            'titel'          => 'title',
            'abteilung'      => 'departmentNumber',
            'personalnummer' => 'employeeNumber',
            'mobil'          => 'mobile',
            'adresse'        => 'homePostalAddress',
            'plz'            => 'postalCode',
            'ort'            => 'l',
            'vorgesetzter'   => 'manager',
        ];
        foreach ($standard as $key => $ldapAttr) {
            if (trim((string)($daten[$key] ?? '')) !== '') {
                $eintrag[$ldapAttr] = trim((string)$daten[$key]);
            }
        }
        // Rev. 99: custom cineHausEmployee attributes (schema optional).
        $custom = [];
        foreach (self::CUSTOM_ATTRS as $key => $ldapAttr) {
            if (trim((string)($daten[$key] ?? '')) !== '') {
                $custom[$ldapAttr] = trim((string)$daten[$key]);
            }
        }
        if ($custom !== []) {
            $eintrag['objectClass'][] = 'cineHausEmployee';
            $eintrag += $custom;
        }
        if (@ldap_add($this->conn, $dn, $eintrag) === false) {
            // Core-first: custom schema not loaded → retry standard attributes only.
            if ($custom !== []) {
                $eintrag['objectClass'] = ['top', 'inetOrgPerson'];
                foreach ($custom as $ldapAttr => $wert) {
                    unset($eintrag[$ldapAttr]);
                }
                if (@ldap_add($this->conn, $dn, $eintrag) !== false) {
                    if (($daten['gruppe'] ?? '') !== '') {
                        $this->zuGruppe($uid, (string)$daten['gruppe']);
                    }
                    return ['ok' => true, 'data' => $dn, 'error' => '', 'custom' => false];
                }
            }
            return ['ok' => false, 'data' => '', 'error' => 'LDAP-Add fehlgeschlagen '
                . '(Konto existiert ggf. schon? ' . ldap_error($this->conn) . ').'];
        }
        if (($daten['gruppe'] ?? '') !== '') {
            $this->zuGruppe($uid, (string)$daten['gruppe']);
        }
        return ['ok' => true, 'data' => $dn, 'error' => '', 'custom' => $custom !== []];
    }

    /**
     * Konto aktualisieren (Name/Mail/Abteilung) – UID/DN bleiben stabil.
     * @param array{cn?:string,sn?:string,givenName?:string,mail?:string,
     *              title?:string,department?:string} $aenderung
     * @return array{ok:bool,data:bool,error:string}
     */
    public function kontoAktualisieren(string $dn, array $aenderung): array
    {
        $r = $this->verbindung();
        if (!$r['ok']) {
            return ['ok' => false, 'data' => false, 'error' => $r['error']];
        }
        // Rev. 41: callers pass the app key `department`; LDAP uses
        // the standard attribute name `departmentNumber`.
        if (isset($aenderung['department']) && !isset($aenderung['departmentNumber'])) {
            $aenderung['departmentNumber'] = $aenderung['department'];
        }
        $erlaubt = array_intersect_key(
            $aenderung,
            array_flip([
                'cn', 'sn', 'givenName', 'mail', 'title', 'departmentNumber',
                // Rev. 99: employee master attributes (standard + ch* custom).
                'employeeNumber', 'mobile', 'homePostalAddress', 'postalCode', 'l',
                'manager', 'chCivility', 'chBirthDate', 'chEmploymentStart',
                'chEmploymentEnd', 'chWeeklyHours', 'chHourlyRate', 'chStandort',
                'chRefExt', 'chSyncStatus', 'chDolibarrUserId',
            ])
        );
        if ($erlaubt === []) {
            return ['ok' => true, 'data' => true, 'error' => ''];
        }
        $ok = @ldap_modify($this->conn, $dn, $erlaubt);
        if ($ok === false) {
            // Core-first: custom schema not loaded → retry standard attributes only.
            $standard = array_filter(
                $erlaubt,
                static fn(string $k): bool => !str_starts_with($k, 'ch'),
                ARRAY_FILTER_USE_KEY
            );
            if ($standard !== [] && count($standard) !== count($erlaubt)) {
                $ok = @ldap_modify($this->conn, $dn, $standard);
            }
        }
        return ['ok' => (bool)$ok, 'data' => (bool)$ok,
                'error' => $ok ? '' : 'LDAP-Modify fehlgeschlagen: ' . ldap_error($this->conn)];
    }

    /** Passwort setzen ({SSHA}, nie Klartext). */
    public function passwortSetzen(string $dn, string $passwort): array
    {
        $r = $this->verbindung();
        if (!$r['ok']) {
            return ['ok' => false, 'data' => false, 'error' => $r['error']];
        }
        if (trim($passwort) === '') {
            return ['ok' => false, 'data' => false, 'error' => 'Leeres Passwort abgelehnt.'];
        }
        $ok = @ldap_modify($this->conn, $dn, ['userPassword' => self::sshaHash($passwort)]);
        return ['ok' => (bool)$ok, 'data' => (bool)$ok,
                'error' => $ok ? '' : 'Passwort-Änderung fehlgeschlagen: ' . ldap_error($this->conn)];
    }

    /**
     * Rev. 92: resolve a group cn to its DN across the two-tier DIT
     * (ou=roles → ou=departments). Null when not found.
     */
    private function gruppeDn(string $gruppe): ?string
    {
        $esc = $this->filterWert($gruppe);
        foreach (['ou=roles', 'ou=departments'] as $ou) {
            $res = @ldap_search(
                $this->conn,
                $ou . ',' . $this->baseDn,
                '(cn=' . $esc . ')',
                ['dn'],
                0,
                1
            );
            if ($res === false) {
                continue;
            }
            $eintraege = ldap_get_entries($this->conn, $res);
            if ((int)($eintraege['count'] ?? 0) > 0) {
                $dn = (string)($eintraege[0]['dn'] ?? '');
                if ($dn !== '') {
                    return $dn;
                }
            }
        }
        return null;
    }

    /** Add account membership to a group (uniqueMember). */
    public function zuGruppe(string $uid, string $gruppe): array
    {
        $r = $this->verbindung();
        if (!$r['ok']) {
            return ['ok' => false, 'data' => false, 'error' => $r['error']];
        }
        $dn = $this->gruppeDn($gruppe);
        if ($dn === null) {
            return ['ok' => false, 'data' => false, 'error' => 'Gruppe nicht gefunden: ' . $gruppe];
        }
        $mitglied = 'uid=' . $this->dnWert($uid) . ',ou=people,' . $this->baseDn;
        $ok = @ldap_mod_add($this->conn, $dn, ['uniqueMember' => $mitglied]);
        return ['ok' => (bool)$ok, 'data' => (bool)$ok,
                'error' => $ok ? '' : 'Gruppen-Modify fehlgeschlagen: ' . ldap_error($this->conn)];
    }

    /** Remove member (role sync: release stale memberships). */
    public function ausGruppe(string $uid, string $gruppe): array
    {
        $r = $this->verbindung();
        if (!$r['ok']) {
            return ['ok' => false, 'data' => false, 'error' => $r['error']];
        }
        $dn = $this->gruppeDn($gruppe);
        if ($dn === null) {
            return ['ok' => false, 'data' => false, 'error' => 'Gruppe nicht gefunden: ' . $gruppe];
        }
        $mitglied = 'uid=' . $this->dnWert($uid) . ',ou=people,' . $this->baseDn;
        $ok = @ldap_mod_del($this->conn, $dn, ['uniqueMember' => $mitglied]);
        return ['ok' => (bool)$ok, 'data' => (bool)$ok,
                'error' => $ok ? '' : 'Gruppen-Entfernen fehlgeschlagen: ' . ldap_error($this->conn)];
    }
}
