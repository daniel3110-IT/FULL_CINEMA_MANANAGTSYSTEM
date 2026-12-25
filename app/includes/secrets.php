<?php

/**
 * Secrets helper (Rev. 35) – encrypted storage of API keys in the
 * Tabelle `Konfiguration`, damit Admins Cloud-/Externe-Endpunkte inklusive
 * enter tokens without having secrets in plaintext in the DB.
 *
 * Cryptography: AES-256-CBC via openssl, key from the env variable
 * KINO_SECRET_KEY (dev_and_test/docker_containers/.env bzw. Projekt-.env – niemals committen).
 * If KINO_SECRET_KEY or the openssl extension is missing, emergency mode stores
 * base64-encoded ('plain:' prefix) and a server warning is
 * logged – the app still works (no crash, no fatal error).
 *
 * Format of encrypted values:  'enc:' + base64(iv . ciphertext)
 *                                'plain:' + base64(klartext)   (Notbetrieb)
 *
 * Display in the admin panel NEVER in plaintext: secret_maskieren() returns only
 * '••••' + the last 4 characters.
 */

declare(strict_types=1);

/** Env key for encryption (32 bytes derived). */
function secret_schluessel(): ?string
{
    $roh = trim((string)(getenv('KINO_SECRET_KEY') ?: ''));
    if ($roh === '') {
        return null;
    }
    return hash('sha256', $roh, true);
}

/** Plaintext → DB value. Encrypted if possible, otherwise emergency mode. */
function secret_verschluesseln(string $klar): string
{
    if ($klar === '') {
        return '';
    }
    $schluessel = secret_schluessel();
    if ($schluessel !== null && function_exists('openssl_encrypt')) {
        $iv = random_bytes(16);
        // Rev. P2 (S-09/Q-10): authentifizierte Verschluesselung (AES-256-GCM).
        // Schreibt 'encgcm:' + base64(iv . ciphertext . tag). Legacy 'enc:'
        // (CBC) bleibt in secret_entschluesseln() lesbar.
        $cipher = openssl_encrypt($klar, 'aes-256-gcm', $schluessel, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher !== false && isset($tag)) {
            return 'encgcm:' . base64_encode($iv . $cipher . $tag);
        }
    }
    // Notbetrieb: kein openssl/KINO_SECRET_KEY → base64 statt Crypto.
    error_log('[secrets] KINO_SECRET_KEY/openssl fehlt – API-Key wird NUR '
        . 'base64-kodiert gespeichert. Für echtes Verschlüsseln KINO_SECRET_KEY '
        . 'in dev_and_test/docker_containers/.env setzen.');
    return 'plain:' . base64_encode($klar);
}

/** DB value → plaintext (empty on errors – caller then degrades gracefully). */
function secret_entschluesseln(string $wert): string
{
    $wert = trim($wert);
    if ($wert === '') {
        return '';
    }
    if (str_starts_with($wert, 'encgcm:')) {
        // Rev. P2 (S-09/Q-10): AES-256-GCM (iv 16 Bytes + ciphertext + tag 16 Bytes).
        $schluessel = secret_schluessel();
        if ($schluessel === null || !function_exists('openssl_decrypt')) {
            error_log('[secrets] GCM-verschlüsselter Key vorhanden, aber '
                . 'KINO_SECRET_KEY/openssl fehlt – Key wird als ungültig '
                . 'behandelt.');
            return '';
        }
        $roh = base64_decode(substr($wert, 7), true);
        if ($roh === false || strlen($roh) < 33) {
            return '';
        }
        $iv = substr($roh, 0, 16);
        $tag = substr($roh, -16);
        $cipher = substr($roh, 16, -16);
        $klar = openssl_decrypt($cipher, 'aes-256-gcm', $schluessel, OPENSSL_RAW_DATA, $iv, $tag);
        return is_string($klar) ? $klar : '';
    }
    if (str_starts_with($wert, 'enc:')) {
        $schluessel = secret_schluessel();
        if ($schluessel === null || !function_exists('openssl_decrypt')) {
            error_log('[secrets] verschlüsselter Key vorhanden, aber '
                . 'KINO_SECRET_KEY/openssl fehlt – Key wird als ungültig '
                . 'behandelt.');
            return '';
        }
        $roh = base64_decode(substr($wert, 4), true);
        if ($roh === false || strlen($roh) < 17) {
            return '';
        }
        $iv = substr($roh, 0, 16);
        $klar = openssl_decrypt(substr($roh, 16), 'aes-256-cbc', $schluessel, 0, $iv);
        return is_string($klar) ? $klar : '';
    }
    if (str_starts_with($wert, 'plain:')) {
        $klar = base64_decode(substr($wert, 6), true);
        return is_string($klar) ? $klar : '';
    }
    // Legacy data without prefix (e.g. manually entered keys): accept as plaintext
    // so existing installations do not break.
    return $wert;
}

/** Masked display for forms ('••••' + last 4 characters). */
function secret_maskieren(string $klar): string
{
    if ($klar === '') {
        return '';
    }
    $laenge = mb_strlen($klar);
    if ($laenge <= 4) {
        return '••••';
    }
    return '••••' . mb_substr($klar, -4);
}
