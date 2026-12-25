<?php

/**
 * Rev. 90: environment-portable service base URLs.
 *
 * Single read path for the split-stack + connected-service base URLs
 * (Cinema Website, Management Center, POS Kiosk, CinemaControlSystem Center,
 * Nextcloud, Dolibarr, Invoice Ninja). Values come from the CINEHAUS_URL_*
 * environment variables via app/config.php ('urls'); config.php loads the
 * project .env into getenv() first. Dev defaults are the local loopback
 * ports — Test/Prod set their own public hostnames in .env, so no service
 * URL is hardcoded in views, controllers or includes.
 */

declare(strict_types=1);

/**
 * Resolved service URL map (config.php 'urls' section, keys keep no trailing
 * slash).
 *
 * @return array<string,string>
 */
function service_urls(): array
{
    static $urls = null;
    if ($urls === null) {
        // config.php loads <project>/.env into getenv() before returning.
        $config = require __DIR__ . '/../config.php';
        $urls = is_array($config['urls'] ?? null) ? $config['urls'] : [];
    }
    return $urls;
}

/**
 * Base URL of a configured service, without a trailing slash.
 * Unknown keys return $default (also trailing-slash-trimmed).
 */
function service_url(string $key, string $default = ''): string
{
    $value = trim((string)(service_urls()[$key] ?? ''));
    if ($value === '') {
        $value = trim($default);
    }
    return rtrim($value, '/');
}
