<?php

/**
 * LdapClient – OpenLDAP integration of the Cinehaus webapp (Rev. 39, IAM).
 *
 * OpenLDAP (dev_and_test/docker_containers, profile "identity") is the central identity source
 * for employees, roles and groups. This class encapsulates all LDAP
 * operations of the webapp (Admin interface → LDAP, login, REST API, iam_sync.php).
 *
 * Verbindungs-/Bind-Daten NUR per Env (Secrets-Policy Rev. 24/29/32/39):
 *   LDAP_HOST (Default: ldap) · LDAP_PORT (389) · LDAP_BASE_DN
 *   LDAP_BIND_DN (Default: cn=svc_webapp,ou=services,<base>)
 *   LDAP_BIND_PASS (service account, rendered from .env into ldap/generated)
 *   LDAP_MAIL_DOMAIN (default: cinehaus.local – for flastname ↔ email resolution)
 *
 * Rev. 39 fixes (F-09/F-19/§6.4):
 *   - Filter values: LDAP_ESCAPE_FILTER; attribute values are NOT escaped
 *     (LDAP_ESCAPE_DN only for DN components) – sonst korrupte Werte.
 *   - userPassword is stored as {SSHA} (never plaintext).
 *   - LDAP_OPT_NETWORK_TIMEOUT = 3 s (Core bleibt schnell).
 *   - Neue Methoden: findePerson(), pruefeBenutzerBind() (eigene Verbindung,
 *     empty passwords are rejected – unauthenticated bind), gruppenVon(),
 *     kontoAktualisieren(), passwortSetzen().
 *
 * Degradation: without the PHP ldap extension, without active LDAP (ldap_ist_aktiv(),
 * Rev. 81: auto integration flag OR manual admin toggle) or without a reachable server,
 * all methods return structured errors – the webapp stays fully functional.
 */

declare(strict_types=1);

require_once __DIR__ . '/integrations.php';   // Rev. 39: integration_guard()
require_once __DIR__ . '/ldap_config.php';    // Rev. 81: env/container defaults + manual admin config

final class LdapClient
{
    private string $host;
    private int $port;
    private string $baseDn;
    private string $bindDn;
    private string $bindPass;
    /** @var \LDAP\Connection|NULL */
    private $conn = null;

    /** Rev. 99: employee master attributes (standard inetOrgPerson + ch* custom). */
    public const MITARBEITER_ATTRS = [
        'uid', 'cn', 'sn', 'givenname', 'mail', 'title', 'departmentnumber',
        'employeenumber', 'mobile', 'homepostaladdress', 'postalcode', 'l',
        'manager', 'chcivility', 'chbirthdate', 'chemploymentstart',
        'chemploymentend', 'chweeklyhours', 'chhourlyrate', 'chstandort',
        'chrefext', 'chsyncstatus', 'chdolibarruserid',
    ];

    /** Rev. 99: custom (cineHausEmployee schema) write key => LDAP attribute. */
    private const CUSTOM_ATTRS = [
        'civility'         => 'chCivility',
        'birth_date'       => 'chBirthDate',
        'employment_start' => 'chEmploymentStart',
        'employment_end'   => 'chEmploymentEnd',
        'weekly_hours'     => 'chWeeklyHours',
        'hourly_rate'      => 'chHourlyRate',
        'standort'         => 'chStandort',
        'ref_ext'          => 'chRefExt',
        'sync_status'      => 'chSyncStatus',
        'dolibarr_user_id' => 'chDolibarrUserId',
    ];

    public function __construct()
    {
        // Rev. 81: ldap_konfig() resolves manual admin config > container/env defaults.
        $k = ldap_konfig();
        $this->host     = (string)$k['host'];
        $this->port     = (int)$k['port'];
        $this->baseDn   = (string)$k['base_dn'];
        $this->bindDn   = (string)$k['bind_dn'];
        $this->bindPass = (string)$k['bind_pass'];
    }

    /** Is the LDAP integration even possible (active + extension + bind pass)? */
    public function isConfigured(): bool
    {
        return ldap_ist_aktiv()
            && $this->bindPass !== '' && $this->extensionVerfuegbar();
    }

    public function extensionVerfuegbar(): bool
    {
        return function_exists('ldap_connect');
    }

    /** Escapes a search value for FILTER (not for attributes!). */
    public function filterWert(string $wert): string
    {
        return function_exists('ldap_escape')
            ? ldap_escape($wert, '', LDAP_ESCAPE_FILTER)
            : str_replace(['\\', '*', '(', ')', "\0"], ['\\5c', '\\2a', '\\28', '\\29', ''], $wert);
    }

    /** Escapes a DN component (e.g. uid/cn in the DN). */
    public function dnWert(string $wert): string
    {
        return function_exists('ldap_escape')
            ? ldap_escape($wert, '', LDAP_ESCAPE_DN)
            : str_replace(
                ['\\', ',', '+', '"', '<', '>', ';', '='],
                ['\\5c', '\\2c', '\\2b', '\\22', '\\3c', '\\3e', '\\3b', '\\3d'],
                $wert
            );
    }

    /** {SSHA} hash for userPassword (OpenLDAP standard, without plaintext). */
    public static function sshaHash(string $passwort): string
    {
        $salt = random_bytes(8);
        return '{SSHA}' . base64_encode(sha1($passwort . $salt, true) . $salt);
    }

    /**
     * Verbindung + Service-Bind.
     * @return array{ok:bool,data:mixed,error:string}
     */
    public function verbindung(bool $frisch = false): array
    {
        // Rev. 81: active = manual admin toggle OR the container/Control-Center flag.
        if (!ldap_ist_aktiv()) {
            return ['ok' => false, 'data' => null, 'error' => "Integration 'ldap' is switched off."];
        }
        if (!$this->extensionVerfuegbar()) {
            return ['ok' => false, 'data' => null,
                    'error' => 'PHP-Extension ldap fehlt (Dev-Image neu bauen).'];
        }
        if ($this->conn !== null && !$frisch) {
            return ['ok' => true, 'data' => true, 'error' => ''];
        }
        if ($this->bindPass === '') {
            return ['ok' => false, 'data' => null,
                    'error' => 'LDAP_BIND_PASS fehlt (dev_and_test/docker_containers/.env + ldap-render.sh).'];
        }
        /** @var \LDAP\Connection|false $conn */
        $conn = @ldap_connect($this->host, $this->port);
        if ($conn === false) {
            return ['ok' => false, 'data' => null,
                    'error' => 'LDAP-Server nicht erreichbar: ' . $this->host];
        }
        ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);
        // Rev. 39: hard network time limit, so core pages never hang.
        if (defined('LDAP_OPT_NETWORK_TIMEOUT')) {
            ldap_set_option($conn, LDAP_OPT_NETWORK_TIMEOUT, 3);
        }
        $gebunden = @ldap_bind($conn, $this->bindDn, $this->bindPass);
        if ($gebunden === false) {
            return ['ok' => false, 'data' => null,
                    'error' => 'LDAP-Bind fehlgeschlagen (LDAP_BIND_PASS/BIND_DN prüfen).'];
        }
        $this->conn = $conn;
        return ['ok' => true, 'data' => true, 'error' => ''];
    }

    /** Fast connection test for the admin page. */
    public function testVerbindung(): array
    {
        $r = $this->verbindung();
        if (!$r['ok']) {
            return $r;
        }
        $suche = @ldap_search($this->conn, $this->baseDn, '(objectClass=*)', ['dn']);
        return ['ok' => $suche !== false, 'data' => true,
                'error' => $suche === false ? 'Base-Suche fehlgeschlagen.' : ''];
    }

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
