<?php

/**
 * Controller: admin_pos_registry (Rev. 112) — POS Terminal Registry (1:n).
 *
 * Mirrors the Seating-Plan / Element-Registry pattern: a uniform, standardized
 * POS terminal definition is registered, paired and bound to a location/zone.
 * One cinema/location can manage multiple POS terminals.
 *
 * RBAC: route gate admin_pos_registry => containers.manage (fail-closed).
 */

declare(strict_types=1);

requireRecht('containers.manage');
require_once __DIR__ . '/../includes/pos_display_registry.php';

$posFehler = [];
$posOk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'pos_save') {
        $name = trim((string)($_POST['name'] ?? ''));
        $serial = trim((string)($_POST['serial_number'] ?? ''));
        $location = trim((string)($_POST['location_id'] ?? ''));
        $zone = trim((string)($_POST['zone'] ?? 'default'));
        if ($name === '') {
            $posFehler[] = __t('Name ist erforderlich.', 'Name is required.');
        } else {
            $id = pos_display_registry_slug($name);
            $record = [
                'id' => $id,
                'name' => $name,
                'serial_number' => $serial,
                'location_id' => $location,
                'zone' => $zone !== '' ? $zone : 'default',
                'status' => 'unpaired',
                'paired_at' => null,
            ];
            pos_display_registry_upsert('pos_terminals', $record);
            audit('pos_registry_save', 'pos_terminal', 'POS terminal saved: ' . $id);
            $posOk = __t('POS-Terminal gespeichert.', 'POS terminal saved.');
        }
    }

    if ($aktion === 'pos_pair') {
        $id = (string)($_POST['id'] ?? '');
        $records = pos_display_registry_load('pos_terminals');
        $idx = pos_display_registry_index($records, $id);
        if ($idx >= 0) {
            $records[$idx]['status'] = 'paired';
            $records[$idx]['paired_at'] = time();
            pos_display_registry_save('pos_terminals', $records);
            audit('pos_registry_pair', 'pos_terminal', 'paired: ' . $id);
            $posOk = __t('POS-Terminal gekoppelt.', 'POS terminal paired.');
        }
    }

    if ($aktion === 'pos_delete') {
        $id = (string)($_POST['id'] ?? '');
        pos_display_registry_delete('pos_terminals', $id);
        audit('pos_registry_delete', 'pos_terminal', 'deleted: ' . $id);
        $posOk = __t('POS-Terminal entfernt.', 'POS terminal removed.');
    }
}

$posTerminals = pos_display_registry_load('pos_terminals');
$renderView = true;
