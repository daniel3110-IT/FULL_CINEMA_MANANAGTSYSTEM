<?php

/**
 * Trait: ImageBridge provider generators (A1111, OpenAI images, Pollinations).
 * Extracted from includes/image_bridge.php (Phase II S3-005 split);
 * used by final class ImageBridge.
 */

declare(strict_types=1);

trait ImageBridgeProvidersTrait
{
    /** AUTOMATIC1111 WebUI txt2img API (returns base64 PNG). */
    private function fromA1111(string $prompt): ?string
    {
        // Rev. 35: admin-configured URL first, then host fallbacks.
        $bases = array_values(array_unique(array_filter([
            $this->explicitBase,
            'http://host.docker.internal:7860',
            'http://127.0.0.1:7860',
        ])));
        foreach ($bases as $base) {
            $body = json_encode([
                'prompt' => $prompt,
                'width' => $this->width,
                'height' => $this->height,
                'steps' => 20,
            ], JSON_UNESCAPED_UNICODE);
            $raw = $this->httpPost($base . '/sdapi/v1/txt2img', $body, $this->authHeaders());
            if ($raw !== null) {
                $json = json_decode($raw, true);
                $b64 = $json['images'][0] ?? null;
                if (is_string($b64) && $b64 !== '') {
                    $bin = base64_decode($b64, true);
                    if ($bin !== false) {
                        return $bin;
                    }
                }
            }
        }
        return null;
    }

    /** OpenAI-compatible /v1/images/generations (ComfyUI bridges, sd.next). */
    private function fromOpenAiImages(string $prompt): ?string
    {
        // Rev. 35: admin-configured URL first, then host fallbacks.
        $bases = array_values(array_unique(array_filter([
            $this->explicitBase,
            'http://host.docker.internal:8188',
            'http://127.0.0.1:8188',
        ])));
        foreach ($bases as $base) {
            $body = json_encode([
                'prompt' => $prompt,
                'n' => 1,
                'size' => $this->width . 'x' . $this->height,
            ], JSON_UNESCAPED_UNICODE);
            $raw = $this->httpPost($base . '/v1/images/generations', $body, $this->authHeaders());
            if ($raw !== null) {
                $json = json_decode($raw, true);
                $url = $json['data'][0]['url'] ?? null;
                if (is_string($url)) {
                    $bin = $this->httpGet($url);
                    if ($bin !== null) {
                        return $bin;
                    }
                }
                $b64 = $json['data'][0]['b64_json'] ?? null;
                if (is_string($b64)) {
                    $bin = base64_decode($b64, true);
                    if ($bin !== false) {
                        return $bin;
                    }
                }
            }
        }
        return null;
    }

    /** Pollinations.ai – free, zero-setup network fallback. */
    private function fromPollinations(string $prompt): ?string
    {
        $url = 'https://image.pollinations.ai/prompt/' . rawurlencode($prompt)
            . '?width=' . $this->width . '&height=' . $this->height . '&nologo=true';
        return $this->httpGet($url);
    }
}
