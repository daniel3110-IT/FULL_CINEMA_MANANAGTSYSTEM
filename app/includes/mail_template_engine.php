<?php

/**
 * Rev. 122 (F-115): transactional mail template engine (document_templates,
 * kind='email'). Non-throwing 4-key contract (F-120).
 */

declare(strict_types=1);

require_once __DIR__ . '/integration_contract.php';

/**
 * Find the newest active email template for key + locale (de fallback).
 * @return array<string,mixed>|null
 */
function mail_template_finden(string $key, string $locale = 'de'): ?array
{
    try {
        $stmt = pdo()->prepare(
            "SELECT id, template_key, locale, name, subject, body_html
               FROM document_templates
              WHERE template_key = ? AND kind = 'email' AND is_active = 1
              ORDER BY (locale = ?) DESC, id ASC LIMIT 1"
        );
        $stmt->execute([$key, $locale]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    } catch (Throwable) {
        return null;
    }
}

/**
 * Render a transactional mail template (replaces {{placeholder}} tokens).
 * @param array<string,string|int|float> $vars
 * @return array{ok:bool,data:mixed,error:?string,disabled:bool}
 */
function mail_template_rendern(string $key, string $locale, array $vars): array
{
    $row = mail_template_finden($key, $locale);
    if ($row === null) {
        return integration_result_error('Mail template not found: ' . $key);
    }
    $replace = static function (string $text) use ($vars): string {
        foreach ($vars as $k => $v) {
            $text = str_replace('{{' . $k . '}}', (string)$v, $text);
        }
        return $text;
    };
    return integration_result_ok([
        'key'       => $key,
        'locale'    => (string)$row['locale'],
        'subject'   => $replace((string)($row['subject'] ?? '')),
        'body_html' => $replace((string)($row['body_html'] ?? '')),
    ]);
}

/**
 * Effective mail mode — F-115 runtime toggle: when the `mail_sim` integration
 * flag is ON the local Mail Simulator wins over any configured SMTP mode.
 */
function mail_effektiver_modus(): string
{
    if (integration_enabled('mail_sim')) {
        return 'simulation';
    }
    $modus = (string)konfiguration('mail_modus', 'simulation');
    return in_array($modus, ['smtp', 'simulation', 'php', 'queue'], true) ? $modus : 'simulation';
}
