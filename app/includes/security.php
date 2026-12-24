<?php

/**
 * Security hardening (Rev. 29, client request "optimization security").
 *
 * Sends the standard security headers on EVERY request (index.php includes this
 * file early). Admin interface → System → "Security" enables HSTS and CSP;
 * defaults: header suite ON, HSTS/CSP OFF (rationale: the project deliberately uses
 * inline JS/CSS — a CSP without nonces would be sham protection; doc Rev. 29).
 *
 * Bestehende Mechanismen (bleiben): session_start_secure(), CSRF-Token,
 * LoginVersuch-Rate-Limit, audit()-Protokollierung, API-Token/Rate-Limit.
 */

declare(strict_types=1);

/** Configured hardening status (for admin display + API endpoint `security`). */
function sec_status(): array
{
    return [
        'headers_aktiv' => konfiguration('security_headers_aktiv', '1') === '1',
        'hsts_aktiv'    => konfiguration('security_hsts_aktiv', '0') === '1',
        'csp_aktiv'     => konfiguration('security_csp_aktiv', '0') === '1',
        'version'       => 'rev29',
    ];
}

/** Send headers (idempotent; only with active suite). Call before any output! */
function sec_heads_anwenden(): void
{
    if (konfiguration('security_headers_aktiv', '1') !== '1') {
        return;
    }
    // Base selection always (only if headers are not yet set):
    $standards = [
        'X-Frame-Options'        => 'SAMEORIGIN',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy'        => 'strict-origin-when-cross-origin',
        'Permissions-Policy'     => 'geolocation=(), camera=(), microphone=(), payment=()',
    ];
    foreach ($standards as $header => $wert) {
        if (headers_sent() === false && headers_list() !== []) {
            // do not overwrite existing sets if the server already sets them:
            $bestehend = false;
            foreach (headers_list() as $zeile) {
                if (stripos($zeile, $header . ':') === 0) {
                    $bestehend = true;
                    break;
                }
            }
            if ($bestehend) {
                continue;
            }
        }
        if (headers_sent() === false) {
            header($header . ': ' . $wert);
        }
    }
    // HSTS: deliberately default OFF — only makes sense over HTTPS (prod checklist).
    if (konfiguration('security_hsts_aktiv', '0') === '1' && headers_sent() === false) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    // CSP: bewusst default AUS (Inline-JS/CSS-weit im Projekt verankert).
    if (konfiguration('security_csp_aktiv', '0') === '1' && headers_sent() === false) {
        header("Content-Security-Policy: default-src 'self'; "
            . "script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; "
            . "img-src 'self' data:; frame-ancestors 'self'");
    }
}
