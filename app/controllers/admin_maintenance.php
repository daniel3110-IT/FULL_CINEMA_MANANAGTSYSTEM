<?php

/**
 * Rev. 108+: Controller admin_maintenance — maintenance task management.
 * RBAC: maintenance.manage. Output: views/admin_maintenance.php.
 */

declare(strict_types=1);

requireRecht('maintenance.manage');
require_once __DIR__ . '/../includes/facility_lib.php';

$erfolg = [];
$fehler = [];
$statusFilter = isset($_GET['status']) ? (string)$_GET['status'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if (($_POST['aktion'] ?? '') === 'create') {
        $title = trim((string)($_POST['title'] ?? ''));
        if ($title === '') {
            $fehler[] = __t('Titel erforderlich.', 'Title required.');
        } else {
            try {
                pdo()->prepare(
                    'INSERT INTO maintenance_tasks (room_id, category, title, description, priority, frequency, status, scheduled_date)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    ($_POST['room_id'] ?? '') !== '' ? (int)$_POST['room_id'] : null,
                    in_array($_POST['category'] ?? 'general', ['cleaning', 'hvac', 'electrical', 'plumbing', 'projector', 'it_network', 'fire_safety', 'elevator', 'escalator', 'parking_equipment', 'landscape', 'general'], true) ? $_POST['category'] : 'general',
                    mb_substr($title, 0, 120),
                    (string)($_POST['description'] ?? ''),
                    in_array($_POST['priority'] ?? 'medium', ['low', 'medium', 'high', 'urgent'], true) ? $_POST['priority'] : 'medium',
                    in_array($_POST['frequency'] ?? 'on_demand', ['once', 'daily', 'weekly', 'monthly', 'quarterly', 'yearly', 'on_demand'], true) ? $_POST['frequency'] : 'on_demand',
                    'open',
                    ($_POST['scheduled_date'] ?? '') ?: null,
                ]);
                if (function_exists('audit')) {
                    audit('maintenance_create', 'maintenance_tasks', 'title=' . $title);
                }
                umleitung(seite('admin_maintenance') . '&created=1');
            } catch (Throwable $e) {
                $fehler[] = $e->getMessage();
            }
        }
    }
}

if (isset($_GET['created'])) {
    $erfolg[] = __t('Wartungsaufgabe erstellt.', 'Maintenance task created.');
}

$tasks = facility_list_maintenance($statusFilter);
$renderView = true;
