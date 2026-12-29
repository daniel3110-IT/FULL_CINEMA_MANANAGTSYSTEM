<?php

/**
 * Rev. 108: Controller admin_template_editor — STRICT text-only overlay editor.
 *
 * HARD RULE: never invokes ComfyUI / LLM / AI image generation.
 * Only edits text fields on pre-generated static base templates.
 * RBAC: marketing.manage. Output: views/admin_template_editor.php.
 */

declare(strict_types=1);

requireRecht('marketing.manage');
require_once __DIR__ . '/../includes/text_overlay_renderer.php';

$erfolg = [];
$fehler = [];
$templates = text_overlay_list_templates();
$selected = isset($_GET['template']) ? (string)$_GET['template'] : ($templates[0] ?? '');
$fieldsJson = '';
$renderPreview = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'render') {
        $selected = (string)($_POST['template'] ?? '');
        $fieldsJson = (string)($_POST['fields_json'] ?? '[]');
        $fields = json_decode($fieldsJson, true);
        if (!is_array($fields)) {
            $fehler[] = __t('Ungültiges Feld-JSON.', 'Invalid field JSON.');
        } else {
            $res = text_overlay_render($selected, $fields, 'svg');
            if ($res['ok']) {
                $renderPreview = $res['content'];
            } else {
                $fehler[] = (string)$res['error'];
            }
        }
    }

    if ($aktion === 'save_overlay') {
        $selected = (string)($_POST['template'] ?? '');
        $fieldsJson = (string)($_POST['fields_json'] ?? '[]');
        if (json_decode($fieldsJson) === null) {
            $fehler[] = __t('Ungültiges Feld-JSON.', 'Invalid field JSON.');
        } else {
            try {
                pdo()->prepare(
                    'INSERT INTO text_overlays (base_template_path, label, text_fields, output_format)
                     VALUES (?, ?, ?, ?)'
                )->execute([$selected, (string)($_POST['label'] ?? 'overlay'), $fieldsJson, 'svg']);
                if (function_exists('audit')) {
                    audit('text_overlay_save', 'text_overlays', 'base=' . $selected);
                }
                umleitung(seite('admin_template_editor') . '&saved=1&template=' . rawurlencode($selected));
            } catch (Throwable $e) {
                $fehler[] = $e->getMessage();
            }
        }
    }
}

if (isset($_GET['saved'])) {
    $erfolg[] = __t('Text-Overlay gespeichert.', 'Text overlay saved.');
}

$renderView = true;
