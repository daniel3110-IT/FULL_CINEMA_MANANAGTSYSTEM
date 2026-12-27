<?php

/**
 * Rev. 72 (Slice 3): LDAP Single Sign-On (SSO) bridge — signed handoff tokens.
 *
 * Bidirectional SSO contract (CINEHAUS ⇄ Nextcloud):
 *  - Both systems share OpenLDAP (same credentials) and a shared HMAC secret
 *    (env CINEHAUS_SSO_SECRET — never stored in the DB).
 *  - Handoff token = base64url(JSON payload) . '.' . base64url(HMAC-SHA256)
 *    payload = { sub, email, aud, iat, exp, nonce }  (TTL: CINEHAUS_SSO_TTL)
 *  - Web → Nextcloud: after an LDAP login the web app issues a token and
 *    redirects to the configured handoff URL (sso_weiter_url(), env
 *    CINEHAUS_SSO_HANDOFF_URL overrides the default {nextcloud}/index.php/login).
 *  - Nextcloud → Web: the consumer redirects to
 *    index.php?seite=sso&aktion=einloesen&token=… — the endpoint verifies
 *    signature + expiry and starts the local session for the LDAP account.
 *  - Coordinated logout: ?seite=sso&aktion=logout ends the local session and
 *    forwards to the Nextcloud logout (sso_logout_url()).
 *
 * Dormant unless integration_enabled('sso') AND a secret (>= 16 chars) is set.
 */

declare(strict_types=1);

require_once __DIR__ . '/integrations.php';
require_once __DIR__ . '/service_urls.php'; // Rev. 90: env-portable service URLs

/** Shared HMAC secret (env only). */
function sso_secret(): string
{
    return trim((string)(getenv('CINEHAUS_SSO_SECRET') ?: ''));
}

/** Is the SSO bridge active? (flag ON + secret configured, min 16 chars). */
function sso_aktiv(): bool
{
    return integration_enabled('sso') && strlen(sso_secret()) >= 16;
}

/**
 * Token lifetime in seconds (env CINEHAUS_SSO_TTL, default 3600; 30..86400).
 * Rev. 94: default raised 120 → 300 s — launcher links opened a few minutes
 * later previously failed with "SSO-Anmeldung fehlgeschlagen" (expired token).
 * Rev. 101: default 300 → 3600 s and the clamp lifted 600 → 86400 s
 * ("SSO token too short" — hand-off links now stay valid for a full hour by
 * default, configurable up to 24 h).
 */
function sso_ttl(): int
{
    // Rev. 106e (client order): default 72000 s = 20 hours — the SSO hand-off
    // token previously expired after 1 h ("SSO token too short"). Clamp keeps
    // the 24 h ceiling (CINEHAUS_SSO_TTL env overrides).
    $ttl = (int)(getenv('CINEHAUS_SSO_TTL') ?: 72000);
    return max(30, min(86400, $ttl));
}

/** Base64url encode (unpadded). */
function sso_b64url_code(string $bin): string
{
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

/** Base64url decode (unpadded). Empty string on invalid input. */
function sso_b64url_decode(string $txt): string
{
    $pad = strlen($txt) % 4;
    $txt = strtr($txt, '-_', '+/') . ($pad > 0 ? str_repeat('=', 4 - $pad) : '');
    $out = base64_decode($txt, true);
    return $out === false ? '' : $out;
}

/**
 * Issue a signed handoff token for an LDAP user.
 *
 * @param array<string,mixed> $claims additional claims (merged over defaults)
 */
function sso_token_erzeugen(int $benutzerId, string $email, array $claims = []): ?string
{
    if (!sso_aktiv() || $benutzerId < 1 || $email === '') {
        return null;
    }
    $payload = array_merge([
        'sub'   => $benutzerId,
        'email' => $email,
        'aud'   => 'nextcloud',
        'iat'   => time(),
        'exp'   => time() + sso_ttl(),
        'nonce' => bin2hex(random_bytes(8)),
    ], $claims);
    $json = (string)json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $teil = sso_b64url_code($json);
    $sig = sso_b64url_code(hash_hmac('sha256', $teil, sso_secret(), true));
    return $teil . '.' . $sig;
}

/**
 * Verify a handoff token (HMAC timing-safe + expiry). Returns claims or null.
 *
 * @return array<string,mixed>|null
 */
function sso_token_pruefen(string $token): ?array
{
    if (!sso_aktiv()) {
        return null;
    }
    $teile = explode('.', $token);
    if (count($teile) !== 2 || $teile[0] === '' || $teile[1] === '') {
        return null;
    }
    $erwartet = sso_b64url_code(hash_hmac('sha256', $teile[0], sso_secret(), true));
    if (!hash_equals($erwartet, $teile[1])) {
        return null;
    }
    $daten = json_decode(sso_b64url_decode($teile[0]), true);
    if (!is_array($daten) || (int)($daten['exp'] ?? 0) < time()) {
        return null;
    }
    return $daten;
}

/** Is a Nextcloud-side handoff consumer configured? (env CINEHAUS_SSO_HANDOFF_URL) */
function sso_handoff_konfiguriert(): bool
{
    return trim((string)(getenv('CINEHAUS_SSO_HANDOFF_URL') ?: '')) !== '';
}

/** Nextcloud handoff URL carrying the token (env CINEHAUS_SSO_HANDOFF_URL overrides). */
function sso_weiter_url(string $token): string
{
    $ziel = trim((string)(getenv('CINEHAUS_SSO_HANDOFF_URL') ?: ''));
    if ($ziel === '') {
        $basis = rtrim(trim((string)konfiguration('nextcloud_url', service_url('nextcloud'))), '/');
        $ziel = $basis . '/index.php/login';
    }
    return $ziel . (str_contains($ziel, '?') ? '&' : '?')
        . 'cinehaus_sso=' . rawurlencode($token);
}

/** Coordinated logout target (Nextcloud logout). */
function sso_logout_url(): string
{
    $basis = rtrim(trim((string)konfiguration('nextcloud_url', service_url('nextcloud'))), '/');
    return $basis . '/index.php/logout';
}

/**
 * Status summary for the sso endpoint + the Control GUI verification.
 * @return array{aktiv: bool, flag: bool, flag_quelle: string, secret: bool, ttl: int}
 */
function sso_status(): array
{
    $quelle = integration_source('sso');
    return [
        'aktiv'      => sso_aktiv(),
        'flag'       => (bool)$quelle['enabled'],
        'flag_quelle'=> (string)$quelle['source'],
        'secret'     => sso_secret() !== '',
        'ttl'        => sso_ttl(),
    ];
}

/**
 * Rev. 89: cross-container SSO hand-off URL for the split stack.
 *
 * Builds the redeem URL on a sibling CINEHAUS container (Cinema Website :8081,
 * Management Center :8098, POS Kiosk :8099, CinemaControlSystem Center :8100)
 * carrying a signed hand-off token (aud="container"), so a login on one
 * container carries over without a secondary login prompt. Redeemed by
 * ?seite=sso&aktion=einloesen (controllers/sso.php). Falls back to the plain
 * base URL when the bridge is off or no identity values are present.
 */
function sso_container_url(string $basisUrl, int $benutzerId, string $email): string
{
    $basisUrl = rtrim($basisUrl, '/') . '/';
    if (!sso_aktiv() || $benutzerId < 1 || $email === '') {
        return $basisUrl;
    }
    $token = sso_token_erzeugen($benutzerId, $email, ['aud' => 'container']);
    if ($token === null) {
        return $basisUrl;
    }
    return $basisUrl . 'index.php?seite=sso&aktion=einloesen&token=' . rawurlencode($token);
}
