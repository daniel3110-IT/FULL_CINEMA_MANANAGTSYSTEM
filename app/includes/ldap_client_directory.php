<?php

/**
 * Trait: LdapClient directory queries (benutzer, gruppen, findePerson, bind, gruppenVon).
 * Extracted from includes/ldap_client.php (Phase II S3-005 split);
 * used by final class LdapClient.
 */

declare(strict_types=1);

trait LdapClientDirectoryTrait
{
    /**
     * Search employee accounts (read-only attributes only, NO passwords).
     * @return array{ok:bool,data:list<array<string,string>>,error:string}
     */
    public function benutzer(string $filter = '(objectClass=inetOrgPerson)', int $limit = 100): array
    {
        $r = $this->verbindung();
        if (!$r['ok']) {
            return ['ok' => false, 'data' => [], 'error' => $r['error']];
        }
        // Rev. 41: OpenLDAP has no `department` – the standard is `departmentNumber`.
        // Rev. 99: read the full employee attribute set (standard + ch* custom).
        $attr = self::MITARBEITER_ATTRS;
        $res = @ldap_search($this->conn, 'ou=people,' . $this->baseDn, $filter, $attr, 0, $limit);
        if ($res === false) {
            return ['ok' => false, 'data' => [], 'error' => 'LDAP-Suche fehlgeschlagen.'];
        }
        $eintraege = ldap_get_entries($this->conn, $res);
        $konten = [];
        for ($i = 0; $i < (int)($eintraege['count'] ?? 0); $i++) {
            $zeile = [];
            foreach ($attr as $a) {
                $zeile[$a] = (string)($eintraege[$i][$a][0] ?? '');
            }
            $zeile['department'] = (string)$zeile['departmentnumber'];
            $zeile['dn'] = (string)($eintraege[$i]['dn'] ?? '');
            $konten[] = $zeile;
        }
        return ['ok' => true, 'data' => $konten, 'error' => ''];
    }

    /**
     * Groups incl. member count (admin overview).
     * @return array{ok:bool,data:list<array<string,string|int>>,error:string}
     */
    public function gruppen(): array
    {
        $r = $this->verbindung();
        if (!$r['ok']) {
            return ['ok' => false, 'data' => [], 'error' => $r['error']];
        }
        // Rev. 92: two-tier DIT — ou=roles (16 consolidated roles) + the
        // 6 ou=departments groups. The deprecated legacy ou=groups tier
        // was removed completely.
        $gruppen = [];
        $seen = [];
        $anyOk = false;
        foreach (['ou=roles', 'ou=departments'] as $ou) {
            $res = @ldap_search(
                $this->conn,
                $ou . ',' . $this->baseDn,
                '(objectClass=groupOfUniqueNames)',
                ['cn', 'uniqueMember', 'description']
            );
            if ($res === false) {
                continue;
            }
            $anyOk = true;
            $eintraege = ldap_get_entries($this->conn, $res);
            for ($i = 0; $i < (int)($eintraege['count'] ?? 0); $i++) {
                $cn = (string)($eintraege[$i]['cn'][0] ?? '');
                if ($cn === '' || isset($seen[$cn])) {
                    continue;
                }
                $seen[$cn] = true;
                $gruppen[] = [
                    'cn'           => $cn,
                    'beschreibung' => (string)($eintraege[$i]['description'][0] ?? ''),
                    'mitglieder'   => (int)($eintraege[$i]['uniquemember']['count'] ?? 0),
                ];
            }
        }
        if (!$anyOk) {
            return ['ok' => false, 'data' => [], 'error' => 'LDAP-Suche fehlgeschlagen.'];
        }
        return ['ok' => true, 'data' => $gruppen, 'error' => ''];
    }

    /**
     * Rev. 39 (§6.4): Person per uid ODER mail finden (Filter korrekt escaped).
     * Rev. 43: The identifier is resolved across all login formats so that the
     * Website (`flastname`, z. B. lbergmann) UND LDAP (`f.lastname` = l.bergmann
     * or email lbergmann@cinehaus.local) hit the same entry.
     * @return array{ok:bool,data:array<string,string>|null,error:string}
     */
    public function findePerson(string $kennung): array
    {
        $r = $this->verbindung();
        if (!$r['ok']) {
            return ['ok' => false, 'data' => null, 'error' => $r['error']];
        }
        // Rev. 43: alle Varianten (flastname ↔ f.lastname ↔ mail) in EINEN Filter.
        $teile = [];
        foreach ($this->loginVarianten($kennung) as $variante) {
            $w = $this->filterWert($variante);
            if ($w === '') {
                continue;
            }
            $teile[] = '(uid=' . $w . ')';
            $teile[] = '(mail=' . $w . ')';
        }
        if ($teile === []) {
            return ['ok' => true, 'data' => null, 'error' => ''];   // leere Kennung
        }
        $filter = '(&(objectClass=inetOrgPerson)(|' . implode('', $teile) . '))';
        $attr = self::MITARBEITER_ATTRS;   // Rev. 99: extended employee attributes
        $res = @ldap_search($this->conn, 'ou=people,' . $this->baseDn, $filter, $attr, 0, 2);
        if ($res === false) {
            return ['ok' => false, 'data' => null, 'error' => 'LDAP-Suche fehlgeschlagen.'];
        }
        $eintraege = ldap_get_entries($this->conn, $res);
        if ((int)($eintraege['count'] ?? 0) === 0) {
            return ['ok' => true, 'data' => null, 'error' => ''];   // sauber: nicht gefunden
        }
        $zeile = [];
        foreach ($attr as $a) {
            $zeile[$a] = (string)($eintraege[0][$a][0] ?? '');
        }
        $zeile['department'] = (string)$zeile['departmentnumber'];
        $zeile['dn'] = (string)($eintraege[0]['dn'] ?? '');
        return ['ok' => true, 'data' => $zeile, 'error' => ''];
    }

    /**
     * Rev. 43: Generate all sensible login variants from an identifier.
     *
     * Standard (test_credentials.md):
     *   Website-Login  = flastname        (lbergmann)
     *   LDAP-uid       = f.lastname       (l.bergmann)
     *   LDAP-mail      = flastname@domain (lbergmann@cinehaus.local)
     *
     * @return list<string>
     */
    public function loginVarianten(string $kennung): array
    {
        $roh = trim($kennung);
        if ($roh === '') {
            return [];
        }
        $domain = trim((string)(ldap_konfig()['mail_domain'] ?? 'cinehaus.local'));
        $varianten = [$roh];
        if (str_contains($roh, '@')) {
            $lokal = substr($roh, 0, (int)strpos($roh, '@'));
            if ($lokal !== '') {
                $varianten[] = $lokal;
                // Email input: add only uid variants (without re-adding @domain).
                $varianten = array_merge(
                    $varianten,
                    $this->punktUndFlachVarianten($lokal, $domain, false)
                );
            }
        } else {
            $varianten = array_merge(
                $varianten,
                $this->punktUndFlachVarianten($roh, $domain, true)
            );
        }
        return array_values(array_unique(array_filter(
            $varianten,
            static fn(string $v): bool => trim($v) !== ''
        )));
    }

    /**
     * Helper for loginVarianten(): f.lastname ↔ flastname (+ @domain).
     * @return list<string>
     */
    private function punktUndFlachVarianten(string $wert, string $domain, bool $mitMail): array
    {
        $out = [];
        if (str_contains($wert, '.')) {
            $flach = str_replace('.', '', $wert);        // f.lastname → flastname
            $out[] = $flach;
            $out[] = $flach . '@' . $domain;
        } else {
            if (strlen($wert) >= 2) {                     // flastname → f.lastname
                $punkt = $wert[0] . '.' . substr($wert, 1);
                $out[] = $punkt;
                $out[] = $punkt . '@' . $domain;
            }
            $out[] = $wert . '@' . $domain;
        }
        if (!$mitMail) {
            $out = array_values(array_filter(
                $out,
                static fn(string $v): bool => !str_contains($v, '@')
            ));
        }
        return $out;
    }

    /**
     * Rev. 39 (F-19): user bind on a FRESH connection.
     * Empty passwords are rejected (unauthenticated bind would otherwise be OK).
     */
    public function pruefeBenutzerBind(string $dn, string $passwort): bool
    {
        if (trim($passwort) === '' || $dn === '') {
            return false;
        }
        /** @var \LDAP\Connection|false $conn */
        $conn = @ldap_connect($this->host, $this->port);
        if ($conn === false) {
            return false;
        }
        ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);
        if (defined('LDAP_OPT_NETWORK_TIMEOUT')) {
            ldap_set_option($conn, LDAP_OPT_NETWORK_TIMEOUT, 3);
        }
        $ok = @ldap_bind($conn, $dn, $passwort);
        @ldap_unbind($conn);
        return (bool)$ok;
    }

    /**
     * Groups (cn) of a user via uniqueMember search.
     * (No memberof overlay needed – always works.)
     *
     * Rev. 92: the two-tier DIT stores the 16 consolidated role groups under
     * `ou=roles` and the 6 department groups under `ou=departments`. The
     * deprecated legacy ou=groups tier was removed (Rev. 92). Both bases are
     * queried (missing OUs in older DITs are skipped gracefully) and results
     * deduped.
     * @return list<string>
     */
    public function gruppenVon(string $dn): array
    {
        if ($this->verbindung()['ok'] === false) {
            return [];
        }
        $dnEsc = $this->filterWert($dn);
        $gruppen = [];
        foreach (['ou=roles', 'ou=departments'] as $ou) {
            $res = @ldap_search(
                $this->conn,
                $ou . ',' . $this->baseDn,
                '(uniqueMember=' . $dnEsc . ')',
                ['cn']
            );
            if ($res === false) {
                continue;   // OU absent in this DIT → try the next base
            }
            $eintraege = ldap_get_entries($this->conn, $res);
            for ($i = 0; $i < (int)($eintraege['count'] ?? 0); $i++) {
                $cn = (string)($eintraege[$i]['cn'][0] ?? '');
                if ($cn !== '' && !in_array($cn, $gruppen, true)) {
                    $gruppen[] = $cn;
                }
            }
        }
        return $gruppen;
    }

}
