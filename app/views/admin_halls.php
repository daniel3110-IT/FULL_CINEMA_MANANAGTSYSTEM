<?php

/**
 * View: admin_halls (Rev. F069 — Dynamic Hall & Venue Management).
 * Vars from app/controllers/admin_halls.php: $halls, $hallsTotal, $hallsActive,
 * $hallsMaintenance, $hallsCanManage, $hallAction, $hallEdit, $hallErrors,
 * $hallSuccess, $hallCapabilityTokens, $hallUsage (Rev. 124 delete guard).
 * Tokens only; single <h1> rule.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';

$hallIsEdit = is_array($hallEdit);
$hallUsage = is_array($hallUsage ?? null) ? $hallUsage : [];
$hallShowForm = $hallAction === 'new' || $hallAction === 'edit';
$hallFormAction = $hallIsEdit ? 'update' : 'create';
$hallForm = [
    'hall_id' => (int)($hallEdit['hall_id'] ?? 0),
    'name' => (string)($hallEdit['name'] ?? ''),
    'code' => (string)($hallEdit['code'] ?? ''),
    'venue_type' => (string)($hallEdit['venue_type'] ?? 'auditorium'),
    'seating_mode' => (string)($hallEdit['seating_mode'] ?? 'assigned_seats'),
    'total_capacity' => (int)($hallEdit['total_capacity'] ?? 0),
    'capabilities' => is_array($hallEdit['capabilities'] ?? null) ? $hallEdit['capabilities'] : [],
    'default_cleaning_buffer_minutes' => (int)($hallEdit['default_cleaning_buffer_minutes'] ?? 15),
    'status' => (string)($hallEdit['status'] ?? 'active'),
    'sort_order' => (int)($hallEdit['sort_order'] ?? 0),
    'notes' => (string)($hallEdit['notes'] ?? ''),
];
$hallTypeLabels = [
    'auditorium' => ['Auditorium', 'Auditorium'],
    'lounge' => ['Lounge / VIP', 'Lounge / VIP'],
    'open_air' => ['Open Air', 'Open Air'],
    'studio' => ['Studio', 'Studio'],
    'custom' => ['Eventfläche', 'Event space'],
];
$hallStatusLabels = [
    'active' => ['Aktiv', 'Active'],
    'maintenance' => ['Wartung', 'Maintenance'],
    'archived' => ['Archiviert', 'Archived'],
];
?>
<?php if (empty($inAdminShell)) : ?>
    <?= ch_page_header(__t('Säle & Locations verwalten', 'Hall & Venue Management')) ?>
<?php endif; ?>

<?= ch_page_feedback([], implode(' · ', $hallErrors), implode(' · ', $hallSuccess)) ?>

<?php if ($hallShowForm) : ?>
<?php // ======================= Create / Edit form (F-056) ======================= ?>
<section class="ch-card ch-stack">
    <h2 class="ch-subtitle">
        <?= $hallIsEdit
            ? e(__t('Saal bearbeiten', 'Edit Hall'))
            : e(__t('Neuen Saal erstellen', 'Create New Hall')) ?>
    </h2>
    <form method="post" action="<?= e(seite('admin_halls')) ?>" class="ch-form ch-stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="hall_action" value="<?= e($hallFormAction) ?>">
        <?php if ($hallIsEdit) : ?>
        <input type="hidden" name="hall_id" value="<?= $hallForm['hall_id'] ?>">
        <?php endif; ?>

        <fieldset class="ch-fieldset">
            <legend><?= e(__t('Identität & Reihenfolge', 'Identity & Ordering')) ?></legend>
            <div class="ch-field">
                <label class="ch-label" for="hall-name"><?= e(__t('Name', 'Name')) ?> *</label>
                <input class="ch-input" type="text" id="hall-name" name="name" maxlength="64" required
                       value="<?= e($hallForm['name']) ?>"
                       placeholder="<?= e(__t('z. B. Halle 1 – Hauptsaal', 'e.g. Hall 1 - Main')) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="hall-code"><?= e(__t('Code / Slug', 'Code / Slug')) ?></label>
                <input class="ch-input" type="text" id="hall-code" name="code" maxlength="32"
                       pattern="[a-z0-9\-]+" value="<?= e($hallForm['code']) ?>"
                       placeholder="hall-1-main">
                <span class="ch-help"><?= e(__t(
                    'Eindeutiger Bezeichner. Leer = automatisch aus dem Namen.',
                    'Unique identifier. Empty = auto-generated from the name.'
                )) ?></span>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="hall-sort"><?= e(__t('Sortierreihenfolge', 'Sort order')) ?></label>
                <input class="ch-input" type="number" id="hall-sort" name="sort_order" min="0"
                       value="<?= $hallForm['sort_order'] ?>">
                <span class="ch-help"><?= e(__t(
                    'Bestimmt die Spur-Reihenfolge im Wochenplan (F-039).',
                    'Controls the lane position in the weekly schedule grid (F-039).'
                )) ?></span>
            </div>
        </fieldset>

        <fieldset class="ch-fieldset">
            <legend><?= e(__t('Location-Typ & Bestuhlung', 'Venue Type & Seating')) ?></legend>
            <div class="ch-field">
                <label class="ch-label" for="hall-type"><?= e(__t('Typ', 'Type')) ?> *</label>
                <select class="ch-input" id="hall-type" name="venue_type">
                    <?php foreach ($hallTypeLabels as $tv => [$deLbl, $enLbl]) : ?>
                    <option value="<?= e($tv) ?>" <?= $hallForm['venue_type'] === $tv ? 'selected' : '' ?>>
                        <?= e(__t($deLbl, $enLbl)) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="hall-seating"><?= e(__t('Bestuhlungsmodus', 'Seating mode')) ?></label>
                <select class="ch-input" id="hall-seating" name="seating_mode">
                    <option value="assigned_seats"
                        <?= $hallForm['seating_mode'] === 'assigned_seats' ? 'selected' : '' ?>>
                        <?= e(__t('Feste Sitzplätze (Sitzplan)', 'Assigned seats (seat map)')) ?>
                    </option>
                    <option value="general_admission"
                        <?= $hallForm['seating_mode'] === 'general_admission' ? 'selected' : '' ?>>
                        <?= e(__t('Freie Platzwahl', 'General admission')) ?>
                    </option>
                </select>
            </div>
        </fieldset>

        <fieldset class="ch-fieldset">
            <legend><?= e(__t('Kapazität & Technik', 'Capacity & Capabilities')) ?></legend>
            <div class="ch-field">
                <label class="ch-label" for="hall-cap"><?= e(__t('Gesamtkapazität', 'Total capacity')) ?> *</label>
                <input class="ch-input" type="number" id="hall-cap" name="total_capacity" min="1" required
                       value="<?= $hallForm['total_capacity'] > 0 ? $hallForm['total_capacity'] : '' ?>">
            </div>
            <div class="ch-field">
                <span class="ch-label"><?= e(__t('Unterstützte Formate', 'Supported formats')) ?></span>
                <div class="ch-chips" role="group" aria-label="<?= e(__t('Formate', 'Formats')) ?>">
                    <?php foreach ($hallCapabilityTokens as $capTok) : ?>
                    <label class="ch-chip">
                        <input type="checkbox" name="capabilities[]" value="<?= e($capTok) ?>"
                            <?= in_array($capTok, $hallForm['capabilities'], true) ? 'checked' : '' ?>>
                        <span><?= e($capTok) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </fieldset>

        <fieldset class="ch-fieldset">
            <legend><?= e(__t('Betriebszeiten', 'Operational timings')) ?></legend>
            <div class="ch-field">
                <label class="ch-label" for="hall-buffer">
                    <?= e(__t('Reinigungspuffer (Minuten)', 'Cleaning buffer (minutes)')) ?>
                </label>
                <input class="ch-input" type="number" id="hall-buffer"
                       name="default_cleaning_buffer_minutes" min="0"
                       value="<?= $hallForm['default_cleaning_buffer_minutes'] ?>">
                <span class="ch-help"><?= e(__t(
                    'Wird nach jeder Vorstellung automatisch angehängt.',
                    'Automatically appended after each screening runtime.'
                )) ?></span>
            </div>
        </fieldset>

        <fieldset class="ch-fieldset">
            <legend><?= e(__t('Lifecycle-Status', 'Lifecycle status')) ?></legend>
            <div class="ch-field">
                <label class="ch-label" for="hall-status"><?= e(__t('Status', 'Status')) ?></label>
                <select class="ch-input" id="hall-status" name="status">
                    <?php foreach ($hallStatusLabels as $sv => [$deLbl, $enLbl]) : ?>
                    <option value="<?= e($sv) ?>" <?= $hallForm['status'] === $sv ? 'selected' : '' ?>>
                        <?= e(__t($deLbl, $enLbl)) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </fieldset>

        <fieldset class="ch-fieldset">
            <legend><?= e(__t('Notizen', 'Notes')) ?></legend>
            <div class="ch-field">
                <textarea class="ch-input" name="notes" rows="3"
                          placeholder="<?= e(__t('Optionale Notizen …', 'Optional notes …')) ?>"
                ><?= e($hallForm['notes']) ?></textarea>
            </div>
        </fieldset>

        <div class="ch-form-actions">
            <button type="submit" class="ch-btn ch-btn--primary">
                <?= e($hallIsEdit ? __t('Aktualisieren', 'Update') : __t('Erstellen', 'Create')) ?>
            </button>
            <a class="ch-btn" href="<?= e(seite('admin_halls')) ?>"><?= e(__t('Abbrechen', 'Cancel')) ?></a>
        </div>
    </form>
</section>
<?php else : ?>
<?php if ($hallsTotal === 0) : ?>
<section class="ch-empty-state ch-card">
    <h2 class="ch-subtitle"><?= e(__t('Keine Säle konfiguriert', 'No halls configured')) ?></h2>
    <p><?= e(__t(
        'Erstellen Sie Ihren ersten Saal oder Ihre erste Location, um Vorstellungen planen zu können.',
        'Create your first hall or venue to start scheduling screenings.'
    )) ?></p>
    <?php if ($hallsCanManage) : ?>
    <a class="ch-btn ch-btn--primary" href="<?= e(seite('admin_halls', ['hall_action' => 'new'])) ?>">
        <?= e(__t('Ersten Saal erstellen', 'Create first hall')) ?>
    </a>
    <?php endif; ?>
</section>
<?php else : ?>
<div class="ch-page-toolbar" role="toolbar">
    <?php if ($hallsCanManage) : ?>
    <a class="ch-btn ch-btn--primary" href="<?= e(seite('admin_halls', ['hall_action' => 'new'])) ?>">
        + <?= e(__t('Neuer Saal', 'New hall')) ?>
    </a>
    <?php endif; ?>
    <span class="ch-badge">
        <?= $hallsActive ?> <?= e(__t('aktiv', 'active')) ?> ·
        <?= $hallsMaintenance ?> <?= e(__t('Wartung', 'maintenance')) ?> ·
        <?= $hallsTotal ?> <?= e(__t('gesamt', 'total')) ?>
    </span>
</div>

<div class="ch-table-wrapper">
    <table class="ch-table" id="halls-table">
        <thead>
            <tr>
                <th><?= e(__t('Name', 'Name')) ?></th>
                <th><?= e(__t('Code', 'Code')) ?></th>
                <th><?= e(__t('Typ', 'Type')) ?></th>
                <th><?= e(__t('Kapazität', 'Capacity')) ?></th>
                <th><?= e(__t('Formate', 'Formats')) ?></th>
                <th><?= e(__t('Puffer', 'Buffer')) ?></th>
                <th><?= e(__t('Status', 'Status')) ?></th>
                <th><?= e(__t('Reihenfolge', 'Order')) ?></th>
                <th><?= e(__t('Aktionen', 'Actions')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($halls as $hall) : ?>
            <?php
            $hallRowMod = $hall['status'] === 'maintenance' ? ' ch-row--warning'
                : ($hall['status'] === 'archived' ? ' ch-row--muted' : '');
            $hallTypeLbl = $hallTypeLabels[$hall['venue_type']] ?? [$hall['venue_type'], $hall['venue_type']];
            ?>
            <tr class="ch-row<?= $hallRowMod ?>">
                <td>
                    <strong><?= e($hall['name']) ?></strong>
                    <?php if ($hall['status'] === 'maintenance') : ?>
                    <span class="ch-badge"
                          title="<?= e(__t('Wartung – nicht buchbar', 'Maintenance – not bookable')) ?>">⚠</span>
                    <?php elseif ($hall['status'] === 'archived') : ?>
                    <span class="ch-badge"><?= e(__t('Archiviert', 'Archived')) ?></span>
                    <?php endif; ?>
                </td>
                <td><code><?= e($hall['code'] ?? '–') ?></code></td>
                <td><?= e(__t($hallTypeLbl[0], $hallTypeLbl[1])) ?></td>
                <td><?= $hall['total_capacity'] ?></td>
                <td><?= e(implode(', ', $hall['capabilities']) ?: '2D') ?></td>
                <td><?= $hall['default_cleaning_buffer_minutes'] ?> min</td>
                <td>
                    <form method="post" action="<?= e(seite('admin_halls')) ?>" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="hall_action" value="status">
                        <input type="hidden" name="hall_id" value="<?= $hall['hall_id'] ?>">
                        <select class="ch-input" name="new_status" onchange="this.form.submit()"
                                aria-label="<?= e(__t('Status ändern', 'Change status')) ?>">
                            <?php foreach ($hallStatusLabels as $sv => [$deLbl, $enLbl]) : ?>
                            <option value="<?= e($sv) ?>" <?= $hall['status'] === $sv ? 'selected' : '' ?>>
                                <?= e(__t($deLbl, $enLbl)) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </td>
                <td><?= $hall['sort_order'] ?></td>
                <td>
                    <a class="ch-btn ch-btn--small"
                       href="<?= e(seite('admin_halls', ['hall_action' => 'edit', 'id' => $hall['hall_id']])) ?>">
                        <?= e(__t('Bearbeiten', 'Edit')) ?>
                    </a>
                    <?php if ($hall['status'] !== 'archived') : ?>
                    <form method="post" action="<?= e(seite('admin_halls')) ?>" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="hall_action" value="archive">
                        <input type="hidden" name="hall_id" value="<?= $hall['hall_id'] ?>">
                        <?php $hallArchiveMsg = __t(
                            'Saal archivieren? Historische Daten bleiben erhalten.',
                            'Archive hall? Historical data preserved.'
                        ); ?>
                        <button class="ch-btn ch-btn--small" type="submit"
                                onclick="return confirm('<?= e($hallArchiveMsg) ?>')">
                            <?= e(__t('Archivieren', 'Archive')) ?>
                        </button>
                    </form>
                    <?php endif; ?>
                    <?php // Rev. 124: hard-delete button on every row; used halls are guarded server-side. ?>
                    <?php $hallDelUsed = (int)($hallUsage[(int)$hall['hall_id']]['screenings'] ?? 0); ?>
                    <form method="post" action="<?= e(seite('admin_halls')) ?>" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="hall_action" value="delete">
                        <input type="hidden" name="hall_id" value="<?= $hall['hall_id'] ?>">
                        <?php $hallDeleteMsg = __t(
                            'Saal endgültig löschen? Dies kann nicht rückgängig gemacht werden.',
                            'Delete hall permanently? This cannot be undone.'
                        ); ?>
                        <?php $hallDelTitle = $hallDelUsed > 0
                            ? __t('Wird von Vorstellungen verwendet – bitte archivieren.',
                                'Used by screenings – archive instead.')
                            : ''; ?>
                        <button class="ch-btn ch-btn--danger ch-btn--small" type="submit"
                                <?php if ($hallDelTitle !== '') : ?>title="<?= e($hallDelTitle) ?>"<?php endif; ?>
                                onclick="return confirm('<?= e($hallDeleteMsg) ?>')">
                            <?= e(__t('Löschen', 'Delete')) ?>
                        </button>
                    </form>
                    <form method="post" action="<?= e(seite('admin_halls')) ?>" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="hall_action" value="clone">
                        <input type="hidden" name="source_hall_id" value="<?= $hall['hall_id'] ?>">
                        <button class="ch-btn ch-btn--small" type="submit">
                            <?= e(__t('Klonen', 'Clone')) ?>
                        </button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($hallsTotal > 1 && $hallsCanManage) : ?>
<details class="ch-card">
    <summary><?= e(__t('Reihenfolge der Spuren (F-039)', 'Lane order (F-039)')) ?></summary>
    <form method="post" action="<?= e(seite('admin_halls')) ?>" class="ch-stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="hall_action" value="reorder">
        <?php foreach ($halls as $hall) : ?>
        <div class="ch-field">
            <label class="ch-label" for="order-<?= $hall['hall_id'] ?>"><?= e($hall['name']) ?></label>
            <input class="ch-input" type="number" id="order-<?= $hall['hall_id'] ?>"
                   name="hall_order[<?= $hall['hall_id'] ?>]" min="0"
                   value="<?= $hall['sort_order'] ?>">
        </div>
        <?php endforeach; ?>
        <button type="submit" class="ch-btn ch-btn--primary"><?= e(__t('Speichern', 'Save')) ?></button>
    </form>
</details>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>
