<?php

/**
 * Trait: ImageBridge low-level HTTP helpers (probe, POST, GET).
 * Extracted from includes/image_bridge.php (Phase II S3-005 split);
 * used by final class ImageBridge.
 */

declare(strict_types=1);

trait ImageBridgeIoHttpTrait
{
    /** HTTP status code of a GET probe (0 = not reachable). */
    private function probeCode(string $url): int
    {
        if (!function_exists('curl_init')) {
            return 0;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $this->authHeaders(),
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 2,
        ]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        // Rev. P2 (Q-3): curl_close() entfernt (PHP 8.5 deprecated, seit 8.0 wirkungslos).
        return $code;
    }

    private function httpPost(string $url, string $body, array $headers = ['Content-Type: application/json']): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 3,
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        // Rev. P2 (Q-3): curl_close() entfernt (PHP 8.5 deprecated, seit 8.0 wirkungslos).
        return ($raw !== false && $code === 200) ? (string)$raw : null;
    }

    private function httpGet(string $url): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => true,
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        // Rev. P2 (Q-3): curl_close() entfernt (PHP 8.5 deprecated, seit 8.0 wirkungslos).
        return ($raw !== false && $code === 200 && strlen((string)$raw) > 512) ? (string)$raw : null;
    }
}
