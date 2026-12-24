<?php

/**
 * NextcloudClient – OCS/REST, WebDAV and CalDAV integration (Rev. 33).
 *
 * Bidirectional bridge cinema operations ↔ Nextcloud groupware:
 *   - Files/wiki Markdown (.md) for SOPs, shift plans, manuals (WebDAV)
 *   - Kalender-Events (Sondervorstellungen, Events) per CalDAV PUT
 *   - Tasks (VTODO in the calendar backend of the Tasks app) via CalDAV PUT
 *   - User/group mirror via the OCS/REST API
 *
 * Konfiguration wie in pages/admin_nextcloud.php (Rev. 31): Basis-URL +
 * Env variable NAMES for user/app password (secrets policy: values only
 * in .env, never in the DB). Stored configuration keys:
 *   nextcloud_aktiv, nextcloud_url, nextcloud_user_env,
 *   nextcloud_app_password_env, nextcloud_sync_pfad
 *
 * Degradation: ohne curl/ohne Konfiguration liefern alle Methoden
 * strukturierte ['ok'=>false,...]-Arrays statt zu werfen.
 */

declare(strict_types=1);

require_once __DIR__ . '/integrations.php';   // Rev. 39: integration_enabled()

final class NextcloudClient
{
    private string $baseUrl;
    private string $user;
    private string $appPasswort;
    private string $syncPfad;

    public function __construct()
    {
        $this->baseUrl = rtrim(trim(konfiguration('nextcloud_url', '')), '/');
        $userEnv  = trim(konfiguration('nextcloud_user_env', ''));
        $passEnv  = trim(konfiguration('nextcloud_app_password_env', ''));
        $this->user = $userEnv !== '' ? trim((string)getenv($userEnv)) : '';
        $this->appPasswort = $passEnv !== '' ? trim((string)getenv($passEnv)) : '';
        $this->syncPfad = trim(konfiguration('nextcloud_sync_pfad', '/remote.php/dav/files'));
    }

    /** Integration active + credentials present + curl available? */
    public function isConfigured(): bool
    {
        // Rev. 39 (§5.1): DB switch AND Control Center flag must both be on.
        return integration_enabled('nextcloud')
            && konfiguration('nextcloud_aktiv', '0') === '1'
            && $this->baseUrl !== '' && $this->user !== ''
            && $this->appPasswort !== '' && function_exists('curl_init');
    }

    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    /** Kern-Request (curl). @return array{ok:bool,code:int,body:string,error:string} */
    private function request(
        string $methode,
        string $url,
        string $body = '',
        array $header = [],
        int $timeout = 15
    ): array {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'code' => 0, 'body' => '', 'error' => 'PHP curl fehlt'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $methode,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            // Rev. P2 (Q-7): Verbindungs-Timeout getrennt vom Gesamt-Timeout.
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERPWD        => $this->user . ':' . $this->appPasswort,
            CURLOPT_HTTPHEADER     => array_merge(
                ['OCS-APIRequest: true', 'Content-Type: application/xml'],
                $header
            ),
        ]);
        if ($body !== '') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $antwort = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $fehler = curl_error($ch);
        // Rev. P2 (Q-3): curl_close() entfernt (PHP 8.5 deprecated, seit 8.0 wirkungslos).
        if ($antwort === false) {
            return ['ok' => false, 'code' => 0, 'body' => '', 'error' => $fehler];
        }
        return ['ok' => $code >= 200 && $code < 300, 'code' => $code,
                'body' => (string)$antwort, 'error' => $fehler];
    }

    /** OCS/REST-GET (z. B. /ocs/v2.php/cloud/users). */
    public function ocs(string $pfad): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'data' => [], 'error' => 'Nextcloud nicht konfiguriert.'];
        }
        $r = $this->request('GET', $this->baseUrl . '/ocs/v2.php' . $pfad);
        if (!$r['ok']) {
            return ['ok' => false, 'data' => [], 'error' => 'HTTP ' . $r['code'] . ' ' . $r['error']];
        }
        $json = json_decode($r['body'], true);
        return ['ok' => true, 'data' => is_array($json) ? $json : [], 'error' => ''];
    }

    /** WebDAV directory list (PROPFIND). $tile = path below the files path. */
    public function davListe(string $teil = ''): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'data' => [], 'error' => 'Nextcloud nicht konfiguriert.'];
        }
        $xml = '<?xml version="1.0"?>'
            . '<d:propfind xmlns:d="DAV:"><d:prop>'
            . '<d:resourcetype/><d:getcontenttype/><d:getcontentlength/>'
            . '<d:getlastmodified/></d:prop></d:propfind>';
        $url = $this->baseUrl . $this->syncPfad . '/' . $this->user . '/' . ltrim($teil, '/');
        $r = $this->request('PROPFIND', $url, $xml, ['Depth: 1']);
        if (!$r['ok']) {
            return ['ok' => false, 'data' => [], 'error' => 'HTTP ' . $r['code'] . ' ' . $r['error']];
        }
        $simple = new SimpleXMLElement($r['body']);
        $dateien = [];
        foreach ($simple->response as $resp) {
            $href = (string)$resp->href;
            $typ = isset($resp->propstat->prop->resourcetype->collection) ? 'ordner' : 'datei';
            $dateien[] = [
                'href'    => $href,
                'typ'     => $typ,
                'groesse' => (int)(string)($resp->propstat->prop->getcontentlength ?? 0),
                'mtime'   => (string)($resp->propstat->prop->getlastmodified ?? ''),
            ];
        }
        return ['ok' => true, 'data' => $dateien, 'error' => ''];
    }

    /** Create/overwrite file (e.g. wiki .md) via WebDAV PUT (idempotent). */
    public function davPutDatei(string $zielPfad, string $inhalt, string $contentType = 'text/markdown'): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'data' => false, 'error' => 'Nextcloud nicht konfiguriert.'];
        }
        $url = $this->baseUrl . $this->syncPfad . '/' . $this->user . '/' . ltrim($zielPfad, '/');
        $r = $this->request('PUT', $url, $inhalt, ['Content-Type: ' . $contentType]);
        return ['ok' => $r['ok'] || $r['code'] === 204 || $r['code'] === 201,
                'data' => $r['ok'], 'error' => $r['error'] ?: ('HTTP ' . $r['code'])];
    }

    /** ICS object (VEVENT/VTODO) via CalDAV PUT into a calendar of the Tasks/Calendar app. */
    public function caldavPut(string $kalenderUid, string $objektUid, string $ics): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'data' => false, 'error' => 'Nextcloud nicht konfiguriert.'];
        }
        $url = sprintf(
            '%s/remote.php/dav/calendars/%s/%s/%s.ics',
            $this->baseUrl,
            $this->user,
            $kalenderUid,
            $objektUid
        );
        $r = $this->request('PUT', $url, $ics, ['Content-Type: text/calendar']);
        return ['ok' => $r['ok'] || $r['code'] === 204,
                'data' => $r['ok'], 'error' => $r['error'] ?: ('HTTP ' . $r['code'])];
    }

    /** List the service account's calendars (CalDAV PROPFIND). */
    public function kalenderListe(): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'data' => [], 'error' => 'Nextcloud nicht konfiguriert.'];
        }
        $xml = '<?xml version="1.0"?>'
            . '<d:propfind xmlns:d="DAV:"><d:prop><d:resourcetype/>'
            . '<d:displayname/></d:prop></d:propfind>';
        $url = $this->baseUrl . '/remote.php/dav/calendars/' . $this->user . '/';
        $r = $this->request('PROPFIND', $url, $xml, ['Depth: 1']);
        if (!$r['ok']) {
            return ['ok' => false, 'data' => [], 'error' => 'HTTP ' . $r['code'] . ' ' . $r['error']];
        }
        $simple = new SimpleXMLElement($r['body']);
        $kalender = [];
        foreach ($simple->response as $resp) {
            $kalender[] = [
                'href'  => (string)$resp->href,
                'name'  => (string)($resp->propstat->prop->displayname ?? ''),
            ];
        }
        return ['ok' => true, 'data' => $kalender, 'error' => ''];
    }

    /** Connection test (OCS status of the logged-in service account). */
    public function health(): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'detail' => 'nicht konfiguriert'];
        }
        $r = $this->ocs('/cloud/user');
        return ['ok' => $r['ok'], 'detail' => $r['ok'] ? 'verbunden' : $r['error']];
    }
}
