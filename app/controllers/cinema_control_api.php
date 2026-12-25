<?php

/**
 * Cinema Control JSON API (Rev. 71, Slices S5/S6).
 *
 * Included by controllers/cinema_control.php when `?api=` is present
 * (SPEC_cinema_control_center.md §6):
 *   GET  &api=state      → {halls, kdm, hvac, handover}
 *   GET  &api=simmatrix  → {rows:[{name,group,port,url}]}
 *   POST action=hw|emergency|chaos|load|override|handover_note
 *
 * Every response is JSON; errors use the {error:{code,message}} envelope.
 * Permission: requireRecht('cinema_control') (mgmt-only, fail-closed).
 * POST requires the session CSRF token (same contract as csrf_verify()).
 */

declare(strict_types=1);

requireRecht('cinema_control');

require_once __DIR__ . '/../includes/cinema_control_lib.php';
require_once __DIR__ . '/../includes/cinema_hw_bridge.php';

/** Emit a JSON response and stop. */
function cc_api_json(array $payload, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo (string)json_encode($payload);
    exit;
}

/** Error envelope → {error:{code,message}}. */
function cc_api_fehler(int $code, string $errorCode, string $message): never
{
    cc_api_json(['error' => ['code' => $errorCode, 'message' => $message]], $code);
}

$ccApi = (string)($_GET['api'] ?? '');
$ccMethode = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($ccMethode === 'GET') {
    if ($ccApi === 'state') {
        cc_api_json([
            'halls'    => cinema_control_halls(),
            'kdm'      => cinema_control_kdm(),
            'hvac'     => cinema_control_hvac(),
            'handover' => cinema_control_handover(),
        ]);
    }
    if ($ccApi === 'simmatrix') {
        cc_api_json(['rows' => cinema_control_sim_matrix()]);
    }
    cc_api_fehler(404, 'not_found', 'unknown api action');
}

if ($ccMethode !== 'POST') {
    cc_api_fehler(405, 'method_not_allowed', 'GET or POST only');
}

$ccToken = $_POST['csrf_token'] ?? null;
if (!is_string($ccToken)
    || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $ccToken)) {
    cc_api_fehler(400, 'csrf', 'CSRF token missing or invalid');
}

$ccAktion = (string)($_POST['action'] ?? '');

// --- hw: lighting / curtain / masking / av / vip ----------------------------
if ($ccAktion === 'hw') {
    $idSaal = (int)($_POST['id_saal'] ?? 0);
    $device = (string)($_POST['device'] ?? '');
    $command = (string)($_POST['command'] ?? '');
    $res = hw_send($idSaal, $device, $command);
    audit('hw_send', $device, 'hall=' . $idSaal . ' cmd=' . $command
        . ' ok=' . ($res['ok'] ? '1' : '0'));
    cc_api_json($res, $res['ok'] ? 200 : 422);
}

// --- emergency & interlocking ------------------------------------------------
if ($ccAktion === 'emergency') {
    $typ = (string)($_POST['type'] ?? '');
    if ($typ === 'evac') {
        audit('emergency_evac', 'all', 'evacuation triggered');
        cc_api_json(['ok' => true, 'data' => ['state' => 'evac'], 'error' => '']);
    }
    if ($typ === 'compensate') {
        audit('emergency_compensate', 'vouchers', 'compensation vouchers queued');
        cc_api_json(['ok' => true, 'data' => ['queued' => true], 'error' => '']);
    }
    if ($typ === 'delay_start') {
        $idAuff = (int)($_POST['id_auffuehrung'] ?? 0);
        $minuten = max(0, min(60, (int)($_POST['minutes'] ?? 0)));
        if ($idAuff > 0 && $minuten > 0) {
            try {
                $stmt = pdo()->prepare(
                    'UPDATE screenings SET start_time = DATE_ADD(start_time, INTERVAL ? MINUTE)
                      WHERE screening_id = ?'
                );
                $stmt->execute([$minuten, $idAuff]);
            } catch (Throwable) {
                cc_api_fehler(500, 'db', 'delay_start failed');
            }
        }
        audit('delay_start', 'screenings', 'id=' . $idAuff . ' min=' . $minuten);
        cc_api_json(['ok' => true, 'data' => ['minutes' => $minuten], 'error' => '']);
    }
    if ($typ === 'block_seat' || $typ === 'unblock_seat') {
        $idAuff = (int)($_POST['id_auffuehrung'] ?? 0);
        $sitze = array_values(array_filter(
            array_map('strval', (array)($_POST['seats'] ?? [])),
            static fn (string $s): bool => preg_match('/^\d{1,3}-\d{1,3}$/', $s) === 1
        ));
        require_once __DIR__ . '/../includes/seats_lock.php';
        if ($typ === 'block_seat') {
            $res = sitz_sperren($idAuff, $sitze, benutzer_id());
        } else {
            sitz_entsperren($idAuff, $sitze);
            $res = ['unblocked' => $sitze];
        }
        audit($typ, 'screenings', 'id=' . $idAuff . ' seats=' . implode(',', $sitze));
        cc_api_json(['ok' => true, 'data' => $res, 'error' => '']);
    }
    if ($typ === 'pa_announce') {
        $text = trim(substr((string)($_POST['text'] ?? ''), 0, 280));
        audit('pa_announce', 'all', $text);
        cc_api_json(['ok' => true, 'data' => ['text' => $text], 'error' => '']);
    }
    if (in_array($typ, ['vip_heat_on', 'vip_heat_off', 'recliner_reset'], true)) {
        $idSaal = (int)($_POST['id_saal'] ?? 0);
        $command = match ($typ) {
            'vip_heat_on'    => 'heat_on',
            'vip_heat_off'   => 'heat_off',
            default          => 'recliner_reset',
        };
        $res = hw_send($idSaal, 'vip', $command);
        audit($typ, 'halls', 'hall=' . $idSaal);
        cc_api_json($res, $res['ok'] ? 200 : 422);
    }
    cc_api_fehler(422, 'unknown_type', 'unknown emergency type');
}

// --- chaos / load (Sim Deck) ---------------------------------------------------
if ($ccAktion === 'chaos' || $ccAktion === 'load') {
    $scenario = (string)($_POST['scenario'] ?? '');
    $erlaubt = $ccAktion === 'chaos'
        ? ['projector_crash', 'ac_failure', 'seat_contamination', 'kdm_expiry', 'pos_paper_out']
        : ['ticket_rush', 'turnstile_burst', 'payment_race', 'split_brain'];
    if (!in_array($scenario, $erlaubt, true)) {
        cc_api_fehler(422, 'unknown_scenario', 'scenario not allowed');
    }
    $extra = ['hall' => (int)($_POST['id_saal'] ?? 0)];
    $res = chaos_inject($scenario, $extra);
    audit('sim_chaos', $scenario, 'hall=' . (int)($_POST['id_saal'] ?? 0));
    cc_api_json($res, $res['ok'] ? 200 : 422);
}

// --- override: climate / dispenser sliders ------------------------------------
if ($ccAktion === 'override') {
    $idSaal = (int)($_POST['id_saal'] ?? 0);
    $temp = isset($_POST['temperature']) ? (float)$_POST['temperature'] : null;
    $co2 = isset($_POST['co2']) ? (int)$_POST['co2'] : null;
    if ($temp !== null) {
        $temp = max(10.0, min(40.0, $temp));
    }
    if ($co2 !== null) {
        $co2 = max(400, min(2500, $co2));
    }
    try {
        $stmt = pdo()->prepare(
            'INSERT INTO hall_sensors (hall_id, temperature, co2, created_at)
             VALUES (?, ?, ?, NOW())'
        );
        $stmt->execute([$idSaal, $temp, $co2]);
    } catch (Throwable) {
        cc_api_fehler(500, 'db', 'override insert failed');
    }
    audit('override', 'hall_sensors', 'hall=' . $idSaal . ' temp=' . (string)$temp
        . ' co2=' . (string)$co2);
    cc_api_json(['ok' => true, 'data' => ['temperature' => $temp, 'co2' => $co2], 'error' => '']);
}

// --- handover logbook write ----------------------------------------------------
if ($ccAktion === 'handover_note') {
    $inhalt = trim(substr((string)($_POST['inhalt'] ?? ''), 0, 1000));
    $schicht = trim(substr((string)($_POST['schicht'] ?? ''), 0, 40));
    if ($inhalt === '') {
        cc_api_fehler(422, 'empty', 'handover note is empty');
    }
    try {
        $stmt = pdo()->prepare(
            'INSERT INTO shift_handovers (member_id, content, shifts)
             VALUES (?, ?, ?)'
        );
        $stmt->execute([(int)benutzer_id(), $inhalt, $schicht]);
    } catch (Throwable) {
        cc_api_fehler(500, 'db', 'handover insert failed');
    }
    audit('handover_note', 'shift_handovers', substr($inhalt, 0, 80));
    cc_api_json(['ok' => true, 'data' => ['saved' => true], 'error' => '']);
}

cc_api_fehler(422, 'unknown_action', 'unknown action');
