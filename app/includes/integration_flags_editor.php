<?php

/**
 * Phase II S2-008 (F-119): safe editor for integrations.json (diff + restore).
 *
 * The integration flags stay authoritative in
 * dev_and_test/docker_containers/integrations.json (file contract:
 * {"version": int, "flags": {name: bool}}). The editor only flips existing
 * keys, keeps a .bak of the previous state for restore, and reports a
 * per-key diff. Read-only mounts (Docker web container) degrade gracefully.
 */

declare(strict_types=1);

require_once __DIR__ . '/integrations.php';

/** Resolve the authoritative integrations.json path (same order as integration_flags()). */
function integration_flags_datei(): string
{
    $file = trim((string)(getenv('CINEHAUS_INTEGRATIONS_FILE') ?: ''));
    if ($file !== '') {
        return $file;
    }
    foreach ([
        __DIR__ . '/../../dev_and_test/docker_containers/integrations.json',
        __DIR__ . '/../../docker/dev/integrations.json',
    ] as $kandidat) {
        if (is_file($kandidat)) {
            return $kandidat;
        }
    }
    return '';
}

/**
 * Raw file content: ['version' => int, 'flags' => array<string,bool>].
 * @return array{version:int,flags:array<string,bool>}
 */
function integration_flags_roh(): array
{
    $datei = integration_flags_datei();
    $standard = ['version' => 1, 'flags' => []];
    if ($datei === '' || !is_readable($datei)) {
        return $standard;
    }
    $json = json_decode((string)file_get_contents($datei), true);
    if (!is_array($json) || !is_array($json['flags'] ?? null)) {
        return $standard;
    }
    $flags = [];
    foreach ($json['flags'] as $name => $wert) {
        $flags[(string)$name] = (bool)$wert;
    }
    return ['version' => (int)($json['version'] ?? 1), 'flags' => $flags];
}

/**
 * Per-key diff between two flag maps.
 * @param array<string,bool> $alt
 * @param array<string,bool> $neu
 * @return list<array{key:string,von:bool,nach:bool}>
 */
function integration_flags_diff(array $alt, array $neu): array
{
    $diff = [];
    foreach ($alt as $key => $von) {
        $nach = (bool)($neu[$key] ?? false);
        if ((bool)$von !== $nach) {
            $diff[] = ['key' => (string)$key, 'von' => (bool)$von, 'nach' => $nach];
        }
    }
    return $diff;
}

/** Write the flags map back to the file (atomic when possible). */
function integration_flags_schreiben(string $datei, int $version, array $flags): bool
{
    ksort($flags);
    $inhalt = (string)json_encode(
        ['version' => $version, 'flags' => $flags],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
    ) . "\n";
    $tmp = $datei . '.tmp';
    if (@file_put_contents($tmp, $inhalt) !== false) {
        return @rename($tmp, $datei);
    }
    return @file_put_contents($datei, $inhalt) !== false;
}

/**
 * Save edited flags: backup (.bak) → sketch diff → atomic write.
 * Only existing keys are flipped (unknown POST keys are ignored).
 *
 * @param array<string,mixed> $post $_POST (expects $post['flags'] as key=>value)
 * @return array{ok:bool,error:string,diff:list<array{key:string,von:bool,nach:bool}>}
 */
function integration_flags_speichern(array $post): array
{
    $datei = integration_flags_datei();
    if ($datei === '') {
        return ['ok' => false, 'error' => 'integrations.json not found.', 'diff' => []];
    }
    if (!is_writable($datei)) {
        return [
            'ok' => false,
            'error' => 'integrations.json is not writable (read-only mount).',
            'diff' => [],
        ];
    }
    $roh = integration_flags_roh();
    $alt = $roh['flags'];
    $neu = [];
    $eingabe = is_array($post['flags'] ?? null) ? $post['flags'] : [];
    foreach ($alt as $key => $von) {
        $neu[$key] = !empty($eingabe[$key]);
    }
    $diff = integration_flags_diff($alt, $neu);
    if ($diff === []) {
        return ['ok' => true, 'error' => '', 'diff' => []];
    }
    @copy($datei, $datei . '.bak');
    if (!integration_flags_schreiben($datei, $roh['version'], $neu)) {
        return ['ok' => false, 'error' => 'Writing integrations.json failed.', 'diff' => []];
    }
    $teile = [];
    foreach ($diff as $d) {
        $teile[] = $d['key'] . '=' . ($d['nach'] ? 'on' : 'off');
    }
    audit('integration_flags_gespeichert', 'integrations.json', implode(', ', $teile));
    return ['ok' => true, 'error' => '', 'diff' => $diff];
}

/**
 * Restore the previous flags from the .bak backup.
 * @return array{ok:bool,error:string,diff:list<array{key:string,von:bool,nach:bool}>}
 */
function integration_flags_wiederherstellen(): array
{
    $datei = integration_flags_datei();
    $bak = $datei !== '' ? $datei . '.bak' : '';
    if ($datei === '' || !is_file($bak)) {
        return ['ok' => false, 'error' => 'No backup (integrations.json.bak) found.', 'diff' => []];
    }
    if (!is_writable($datei)) {
        return [
            'ok' => false,
            'error' => 'integrations.json is not writable (read-only mount).',
            'diff' => [],
        ];
    }
    $bakJson = json_decode((string)file_get_contents($bak), true);
    if (!is_array($bakJson) || !is_array($bakJson['flags'] ?? null)) {
        return ['ok' => false, 'error' => 'Backup is not a valid flags file.', 'diff' => []];
    }
    $roh = integration_flags_roh();
    $alt = $roh['flags'];
    $zurueck = [];
    foreach ($alt as $key => $von) {
        $zurueck[$key] = (bool)($bakJson['flags'][$key] ?? $von);
    }
    $diff = integration_flags_diff($alt, $zurueck);
    if (!integration_flags_schreiben($datei, $roh['version'], $zurueck)) {
        return ['ok' => false, 'error' => 'Restoring integrations.json failed.', 'diff' => []];
    }
    audit('integration_flags_wiederhergestellt', 'integrations.json', (string)count($diff));
    return ['ok' => true, 'error' => '', 'diff' => $diff];
}

/**
 * POST handler for the S2-008 flag editor (save + restore).
 * Returns message lines for the feedback layer; 'aktiv' tells the caller
 * whether the POST action matched the editor.
 *
 * @return array{aktiv:bool,erfolg:list<string>,fehler:list<string>,
 *               diff:list<array{key:string,von:bool,nach:bool}>}
 */
function integration_flags_editor_post(): array
{
    $aktion = (string)($_POST['aktion'] ?? '');
    if (!in_array($aktion, ['flags_speichern', 'flags_wiederherstellen'], true)) {
        return ['aktiv' => false, 'erfolg' => [], 'fehler' => [], 'diff' => []];
    }
    $res = $aktion === 'flags_speichern'
        ? integration_flags_speichern($_POST)
        : integration_flags_wiederherstellen();
    $erfolg = [];
    $fehler = [];
    if ($res['ok']) {
        if ($res['diff'] === []) {
            $erfolg[] = __t('Keine Änderung an den Integrations-Flags.', 'No change to the integration flags.');
        } else {
            $teile = [];
            foreach ($res['diff'] as $d) {
                $teile[] = $d['key'] . ': ' . ($d['von'] ? 'on' : 'off')
                    . ' → ' . ($d['nach'] ? 'on' : 'off');
            }
            $erfolg[] = __t('Integrations-Flags gespeichert: ', 'Integration flags saved: ')
                . implode(' · ', $teile);
        }
    } else {
        $fehler[] = $res['error'];
    }
    return ['aktiv' => true, 'erfolg' => $erfolg, 'fehler' => $fehler, 'diff' => $res['diff']];
}
