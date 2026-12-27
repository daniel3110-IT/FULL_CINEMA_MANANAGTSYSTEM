<?php

/**
 * Rev. 101: Authentik OIDC endpoint helpers (extracted from sso_client.php to
 * keep the OIDC client under the ~350-line guardrail, AGENTS.md §2d).
 *
 * - sso_discover_kandidaten(): candidate discovery bases (docker DNS <-> loopback)
 * - sso_browser_endpoint(): browser-facing origin rewrite for authorize redirects
 */

declare(strict_types=1);

/**
 * Discovery candidate bases (Rev. 101): the configured issuer first; when the
 * hostname is a docker-internal name that a host LAMP install cannot resolve
 * (or vice versa) the counterpart host is tried once — short fail-fast.
 *
 * @return list<string>
 */
function sso_discover_kandidaten(string $issuer): array
{
    $kandidaten = [$issuer];
    $teile = parse_url($issuer);
    if (!is_array($teile)) {
        return $kandidaten;
    }
    $host = strtolower((string)($teile['host'] ?? ''));
    $schema = (string)($teile['scheme'] ?? 'http');
    $port = isset($teile['port']) ? ':' . (int)$teile['port'] : '';
    $pfad = (string)($teile['path'] ?? '');
    if ($host === 'authentik-server') {
        $kandidaten[] = $schema . '://127.0.0.1' . $port . $pfad;
    } elseif ($host === 'localhost' || $host === '127.0.0.1') {
        $kandidaten[] = $schema . '://authentik-server' . $port . $pfad;
    }
    return $kandidaten;
}

/**
 * Map a server-side endpoint URL onto the browser-facing origin (Rev. 101).
 *
 * Discovery runs on the docker-internal hostname (authentik-server), but the
 * user's browser must reach the loopback-published port (localhost:9000) or
 * the configured CINEHAUS_SSO_PUBLIC_ISSUER. Path + query are preserved.
 */
function sso_browser_endpoint(string $url, string $publicIssuer): string
{
    $teile = parse_url($url);
    if (!is_array($teile) || empty($teile['host'])) {
        return $url;
    }
    $host = strtolower((string)$teile['host']);
    $public = rtrim(trim($publicIssuer), '/');
    if ($public === '') {
        if ($host !== 'authentik-server') {
            return $url;
        }
        $public = (string)($teile['scheme'] ?? 'http') . '://localhost:'
            . (int)($teile['port'] ?? 9000);
    }
    $pub = parse_url($public);
    if (!is_array($pub) || empty($pub['host'])) {
        return $url;
    }
    $origin = (string)($pub['scheme'] ?? 'http') . '://' . (string)$pub['host']
        . (isset($pub['port']) ? ':' . (int)$pub['port'] : '');
    $pfad = (string)($teile['path'] ?? '/');
    $query = isset($teile['query']) && $teile['query'] !== ''
        ? '?' . $teile['query'] : '';
    return $origin . $pfad . $query;
}
