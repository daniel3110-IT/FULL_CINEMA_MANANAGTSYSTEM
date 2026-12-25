<?php

/**
 * Controller: admin_ai (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_ai.php.
 * Admin-Interface: KI-Einstellungen (Rev. 9, Phase P10 – siehe Zukunft_Featcher.md).
 * - Provider-/Modellwechsel NUR hier (Adminbereich): lokale Runtime ↔ Cloud,
 *   no code change, no Apache restart needed.
 * - Rev. 48: NO presets for endpoint/model – the operator enters
 *   provider and model themselves (empty = not yet configured, no
 *   required-field error). An embedding model is ONLY for knowledge base/RAG
 *   needed, not for chat or connection test.
 * - Rev. 35: dynamische AI-Anbindung. Provider-Typ (lokal/extern/cloud),
 *   Base URL and API key are stored persistently. API keys are
 *   stored ENCRYPTED in the DB (includes/secrets.php) and in the form
 *   shown only masked. Fallback still: env var name
 *   (ki_api_key_env) bzw. .env-Werte, falls hier nichts gesetzt ist.
 * - Slice 3 (admin AI cleanup): the unused image-generation configuration
 *   (ComfyUI / A1111 / Pollinations) was removed – text chat stays intact.
 * - Connection test, playground and consumption (KiLog, last 20 entries).
 * - Every change is audited (AenderungsLog); saving with PRG redirect,
 *   so the config request cache stays fresh.
 */

declare(strict_types=1);

requireRolle('mgmt');
require_once __DIR__ . '/../includes/ai.php';

$fehler = [];
$spielAntwort = null;
$verbindungsTest = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'speichern') {
        $werte = [
            // Rev. 23: "ki_aktiv" (global kill-switch) is NO LONGER saved
            // here – the switch is under Admin interface → System →
            // General. If it were left here, it would on every
            // Speichern ohne Checkbox automatisch „0“ (versehentlicher Not-Aus).
            'ki_endpoint'      => trim((string)($_POST['ki_endpoint'] ?? '')),
            'ki_modell'        => trim((string)($_POST['ki_modell'] ?? '')),
            'ki_api_key_env'   => preg_replace('/[^A-Za-z0-9_]/', '', (string)($_POST['ki_api_key_env'] ?? '')),
            'ki_temperature'   => (string)round(min(1.0, max(0.0, (float)($_POST['ki_temperature'] ?? '0.7'))), 2),
            'ki_max_tokens'    => (string)min(8192, max(64, (int)($_POST['ki_max_tokens'] ?? 1024))),
            'ki_rag_topk'      => (string)min(20, max(1, (int)($_POST['ki_rag_topk'] ?? 4))),
            'ki_embedding_modell' => mb_substr(trim((string)($_POST['ki_embedding_modell'] ?? '')), 0, 120),
            'ki_system_prompt' => trim((string)($_POST['ki_system_prompt'] ?? '')),
            // Rev. 35: provider type + API key (stored encrypted).
            'ki_provider_typ'  => in_array(
                (string)($_POST['ki_provider_typ'] ?? 'lokal'),
                array_keys(ki_provider_typen()),
                true
            )
                                  ? (string)$_POST['ki_provider_typ'] : 'lokal',
        ];
        $presets = ki_provider_voreinstellungen();
        $preset  = (string)($_POST['provider_preset'] ?? '');
        if ($werte['ki_endpoint'] === '' && isset($presets[$preset])) {
            $werte['ki_endpoint'] = $presets[$preset][1];
        }
        // Rev. 48: Preset-Auswahl merken (reine Formularhilfe; „benutzerdefiniert“ = keine Voreinstellung).
        $werte['ki_provider_preset'] = isset($presets[$preset]) ? $preset : 'benutzerdefiniert';
        // Rev. 48: endpoint and model are optional – the operator enters them themselves.
        // Only a NON-empty endpoint must be a valid URL.
        if ($werte['ki_endpoint'] !== '' && !filter_var($werte['ki_endpoint'], FILTER_VALIDATE_URL)) {
            $fehler[] = __t(
                'Bitte eine gültige Endpoint-URL angeben (Format http://host:port/v1) oder ein Preset wählen.',
                'Please enter a valid endpoint URL (format http://host:port/v1) or choose a preset.'
            );
        }
        if (mb_strlen($werte['ki_system_prompt']) > 240) {
            $fehler[] = __t(
                'Der System-Prompt ist zu lang (maximal 240 Zeichen).',
                'The system prompt is too long (max. 240 characters).'
            );
        }
        if ($fehler === []) {
            // API key: overwrite only when a new field was sent
            // (empty field = keep the existing encrypted key).
            $keyFeld = (string)($_POST['ki_api_key'] ?? '');
            if ($keyFeld !== '' && !str_starts_with($keyFeld, '••••')) {
                $werte['ki_api_key'] = secret_verschluesseln(mb_substr($keyFeld, 0, 300));
            }
            foreach ($werte as $schluessel => $wert) {
                $stmt = pdo()->prepare(
                    'INSERT INTO `configurations` (`key_name`, `value`) VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
                );
                $stmt->execute([$schluessel, $wert]);
            }
            audit(
                'ki_einstellungen_geaendert',
                'configurations',
                'Endpoint=' . $werte['ki_endpoint'] . ' Modell=' . $werte['ki_modell']
                  . ' Typ=' . $werte['ki_provider_typ']
                . ('' !== ($werte['ki_api_key'] ?? '') ? ' Key=aktualisiert' : '')
            );
            umleitung(seite('admin_ai') . '&gespeichert=1');   // PRG: frischer Cache beim nächsten Request
        }
    }

    if ($aktion === 'testen') {
        $verbindungsTest = ki_verbindung_testen();
        audit(
            'ki_verbindung_getestet',
            'admin_ai',
            $verbindungsTest['ok'] ? 'ok (' . $verbindungsTest['meldung'] . ')' : __t(
                'Fehler: ',
                'Error: '
            ) . $verbindungsTest['meldung']
        );
    }

    if ($aktion === 'playground') {
        $prompt = trim((string)($_POST['playground_prompt'] ?? ''));
        if ($prompt === '' || mb_strlen($prompt) > 2000) {
            $fehler[] = __t(
                'Bitte einen Prompt mit 1–2000 Zeichen eingeben.',
                'Please enter a prompt with 1–2000 characters.'
            );
        } else {
            // Deliberately WITHOUT ki_aktiv lock: the playground is the test tool
            // for endpoint/model and may also run during the global kill-switch.
            try {
                $nachrichten = [];
                $system = trim(ki_config('ki_system_prompt'));
                if ($system !== '') {
                    $nachrichten[] = ['role' => 'system', 'content' => $system];
                }
                $nachrichten[] = ['role' => 'user', 'content' => $prompt];
                $spielAntwort = ki_chat($nachrichten, 'playground');
            } catch (RuntimeException $ex) {
                $fehler[] = $ex->getMessage();
            }
        }
    }
}

$verlauf = pdo()->query(
    'SELECT created_at, purpose, model, tokens_in, tokens_out, duration_ms, error_message
     FROM ai_logs ORDER BY ai_log_id DESC LIMIT 20'
)->fetchAll(PDO::FETCH_ASSOC);

// Rev. 45 (G6-07 / G9-06): KiLog-Kennzahlen – Tokens × Preis, Fehlerquote, P95-Dauer.
$kilogKz = pdo()->query(
    'SELECT COUNT(*) AS aufrufe,
            COALESCE(SUM(tokens_in), 0) AS tok_in,
            COALESCE(SUM(tokens_out), 0) AS tok_out,
            COALESCE(SUM(error_message IS NOT NULL), 0) AS fehler
       FROM ai_logs'
)->fetch(PDO::FETCH_ASSOC);
$kilogKz = is_array($kilogKz) ? $kilogKz : ['aufrufe' => 0, 'tok_in' => 0, 'tok_out' => 0, 'fehler' => 0];
$kilogDauern = pdo()->query('SELECT duration_ms FROM ai_logs ORDER BY duration_ms ASC')->fetchAll(PDO::FETCH_NUM);
$kilogP95 = 0;
if ($kilogDauern !== []) {
    $kilogP95 = (int)$kilogDauern[(int)floor(0.95 * (count($kilogDauern) - 1))][0];
}
$kilogPreisEin = (float)konfiguration('ki_preis_1m_ein', '0');   // $ je 1M Input-Tokens (Konfiguration)
$kilogPreisAus = (float)konfiguration('ki_preis_1m_aus', '0');   // $ je 1M Output-Tokens
$kilogKosten = ((int)$kilogKz['tok_in'] / 1000000) * $kilogPreisEin
             + ((int)$kilogKz['tok_out'] / 1000000) * $kilogPreisAus;
$kilogAufrufe = (int)$kilogKz['aufrufe'];
$kilogFehlerquote = $kilogAufrufe > 0
    ? round(100 * (int)$kilogKz['fehler'] / $kilogAufrufe, 1)
    : 0.0;

// Rev. 45 (G6-02): provider registry + fallback chain for the display.
$kiRegistry = ki_provider_registry();
$kiRegistryBereiche = [];
foreach (['chat' => 'Chat', 'embeddings' => 'Embeddings', 'image' => __t('Bild', 'Image')] as $rk => $rlabel) {
    $kiRegistryBereiche[] = $rlabel . ' (' . count($kiRegistry[$rk]) . ')';
}
$kiChainEndpoint = ki_normalize_endpoint(trim(ki_config('ki_endpoint', '')));

// G8-02 Phase 3: Sichtbare Request-Werte vorberechnen (View liest keine Request-Daten).
$gespeichertFlag = isset($_GET['gespeichert']);
$playgroundPrompt = (string)($_POST['playground_prompt'] ?? '');

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
