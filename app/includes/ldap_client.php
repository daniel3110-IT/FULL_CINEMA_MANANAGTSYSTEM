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
require_once __DIR__ . '/ldap_client_directory.php';   // Phase II S3-005 split
require_once __DIR__ . '/ldap_client_accounts.php';    // Phase II S3-005 split

require_once __DIR__ . '/integrations.php';   // Rev. 39: integration_guard()
require_once __DIR__ . '/ldap_config.php';    // Rev. 81: env/container defaults + manual admin config

final class LdapClient
{
    use LdapClientDirectoryTrait;
    use LdapClientAccountsTrait;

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

}
