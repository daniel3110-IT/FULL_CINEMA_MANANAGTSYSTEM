<?php

/**
 * Partial: Admin-Interface → KI → Verbindung & Modell
 * (extracted from admin_ai.php – Phase II S2-005 split, keeps the host
 * view under the 350-line cap). Helper functions only; no controller vars.
 */

declare(strict_types=1);
?>
<details class="ch-card ch-mb" open>
    <summary class="ch-card__title"><?= e(__t('Verbindung & Modell', 'Connection & model')) ?></summary>
    <form class="ch-form" method="post" action="<?= e(seite('admin_ai')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="speichern">
        <div class="ch-form-row ch-form-row--2">
            <div class="ch-field">
                <label class="ch-label" for="ki-typ"><?= e(__t(
                    'Provider-Typ (Rev. 35)',
                    'Provider type (Rev. 35)'
                )) ?></label>
                <select class="ch-input" id="ki-typ" name="ki_provider_typ">
                    <?php $typAktiv = ki_config('ki_provider_typ', 'lokal');
                    foreach (ki_provider_typen() as $schluessel => $typLabel) : ?>
                        <option value="<?= e($schluessel) ?>"
                            <?= $schluessel === $typAktiv ? 'selected' : '' ?>><?= e($typLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="ch-text-muted">
                    <?= e(__t(
                        'Lokal = Instanz auf dem Host/Dev-System (im Docker-Stack via',
                        'Local = instance on the host/dev system (in the Docker stack via'
                    )) ?>
                    <code>host.docker.internal</code>), <?= e(__t(
                        'Extern = Server im Netzwerk,',
                        'External = server on the network,'
                    )) ?>
                    <?= e(__t(
                        'Cloud = Cloud-Dienst mit API-Key. Es gibt KEINE lokalen AI-Container',
                        'Cloud = cloud service with API key. There are NO local AI containers'
                    )) ?>
                    <?= e(__t('mehr im Dev-Stack.', 'anymore in the dev stack.')) ?>
                </p>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ki-preset"><?= e(__t('Provider-Preset', 'Provider preset')) ?></label>
                <?php $kiPresetEndpoints = (string)json_encode(
                    array_map(static fn(array $p): string => $p[1], ki_provider_voreinstellungen()),
                    JSON_UNESCAPED_SLASHES
                ); ?>
                <select class="ch-input" id="ki-preset" name="provider_preset"
                        data-endpoints='<?= e($kiPresetEndpoints) ?>'>
                    <?php $presetAktiv = ki_config('ki_provider_preset', 'benutzerdefiniert'); ?>
                    <?php foreach (ki_provider_voreinstellungen() as $schluessel => $presetInfo) : ?>
                        <?php $presetSel = $schluessel === $presetAktiv ? 'selected' : ''; ?>
                        <option value="<?= e($schluessel) ?>" <?= $presetSel ?>><?= e($presetInfo[0]) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="ch-text-muted"><?= e(__t(
                    'Optionale Auswahlhilfe – füllt das Endpoint-Feld; nichts ist voreingestellt (Rev. 48).',
                    'Optional helper – fills the endpoint field; nothing is preset (Rev. 48).'
                )) ?></p>
            </div>
        </div>
        <?php // Rev. 66 (Slice 6): fallback chain collapsed into its own block —
              // previously it sat inside the form grid and overflowed/clipped. ?>
        <details class="ch-field">
            <summary class="ch-label"><?= e(__t(
                'Fallback-Kette (Reihenfolge der Provider-Kandidaten)',
                'Fallback chain (order of provider candidates)'
            )) ?></summary>
                <ol class="ch-list">
                    <li><strong><?= e(__t('Admin-Interface-Endpunkt', 'Admin panel endpoint')) ?></strong>:
                        <code><?= e($kiChainEndpoint !== '' ? $kiChainEndpoint : 'nicht gesetzt') ?></code></li>
                    <li>LM Studio: <code>http://host.docker.internal:1234/v1</code>
                        (bzw. <code>127.0.0.1:1234</code> / <code>172.17.0.1:1234</code>)</li>
                    <li>Ollama: <code>http://host.docker.internal:11434/v1</code>
                        (bzw. <code>127.0.0.1:11434</code>)</li>
                    <li><?= e(__t(
                        'Cloud: OpenAI-kompatibel – nur wenn',
                        'Cloud: OpenAI-compatible – only if'
                    )) ?> <code>OPENAI_API_KEY</code> <?= e(__t(
                        'in',
                        'in'
                    )) ?> <code>.env</code> <?= e(__t(
                        'gesetzt ist',
                        'is set'
                    )) ?></li>
                </ol>
                <p class="ch-text-muted">
                    <?= e(__t(
                        'Provider-Registry',
                        'Provider registry'
                    )) ?> (<code>ai_provider</code>): <?= e(__t(
                        'Quelle',
                        'Source'
                    )) ?> <strong><?= e($kiRegistry['quelle']) ?></strong>
                    · <?= e(__t('Bereiche:', 'Areas:')) ?> <?= e(implode(', ', $kiRegistryBereiche)) ?>.
                    <?= e(__t(
                        'Leere/ungültige Registry fällt auf',
                        'Empty/invalid registry falls back to'
                    )) ?> <code>ki_endpoint</code>/<code>ki_modell</code>/
                    <code>ki_embedding_modell</code> <?= e(__t('zurück.', 'back.')) ?>
                </p>
        </details>
        <div class="ch-field">
            <label class="ch-label" for="ki-endpoint"><?= e(__t(
                    'Endpoint (OpenAI-kompatibel)',
                    'Endpoint (OpenAI-compatible)'
                )) ?></label>
                <input class="ch-input" id="ki-endpoint" name="ki_endpoint" type="url"
                       value="<?= e(ki_config('ki_endpoint')) ?>"
                       placeholder="z. B. http://localhost:11434/v1">
                <p class="ch-text-muted">
                    <?= e(__t(
                        'Lokale Runtimes:',
                        'Local runtimes:'
                    )) ?> Ollama <code>:11434/v1</code> · LM Studio <code>:1234/v1</code> ·
                    llama.cpp <code>:8080/v1</code> · vLLM <code>:8000/v1</code>.
                    <strong><?= e(__t(
                        'Ein Pfad ohne „/v1“ (z. B. http://192.168.178.71:1234) wird automatisch '
                        . 'zu …/v1 ergänzt (Rev. 100) – LM Studio erwartet /v1/models, '
                        . '/v1/chat/completions und /v1/embeddings.',
                        'A path without “/v1” (e.g. http://192.168.178.71:1234) is automatically '
                        . 'extended to …/v1 (Rev. 100) – LM Studio expects /v1/models, '
                        . '/v1/chat/completions and /v1/embeddings.'
                    )) ?></strong>
                    <strong><?= e(__t(
                        'Im Docker-Stack wird „localhost“/„127.0.0.1“ automatisch zu',
                        'In the Docker stack, “localhost”/“127.0.0.1” is automatically rewritten to'
                    )) ?>
                    <code>host.docker.internal</code> <?= e(__t(
                        'umgeschrieben',
                        'rewritten'
                    )) ?></strong> – <?= e(__t(
                        'Sie können also direkt',
                        'so you can directly'
                    )) ?>
                    <?= e(__t(
                        'die Standard-URL eintragen. Private LAN-IPs (192.168.x.x, 10.x.x.x) bleiben unverändert.',
                        'enter the standard URL. Private LAN IPs (192.168.x.x, 10.x.x.x) remain unchanged.'
                    )) ?>
                    <?= e(__t(
                        'Für lokale Runtimes ist',
                        'For local runtimes,'
                    )) ?> <strong><?= e(__t(
                        'kein API-Key',
                        'no API key'
                    )) ?></strong> <?= e(__t(
                        'nötig. Der Modellname muss dem',
                        'is needed. The model name must match'
                    )) ?>
                    Identifier der Runtime entsprechen (z. B. <code>google/gemma-4-e2b</code> in LM Studio
                    → „API Model Identifier“).
                </p>
            </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="ki-modell"><?= e(__t('Modell', 'Model')) ?></label>
                <input class="ch-input" id="ki-modell" name="ki_modell"
                       list="ki-modell-liste"
                       value="<?= e(ki_config('ki_modell')) ?>" placeholder="z. B. google/gemma-4-e2b">
                <datalist id="ki-modell-liste">
                    <option value="google/gemma-4-e2b"></option>
                    <option value="qwen4-35b-a2b"></option>
                    <option value="dolphin3:8b"></option>
                    <option value="mistral:7b-instruct-v0.3-q4_K_M"></option>
                </datalist>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ki-apikey"><?= e(__t(
                    'API-Key (Cloud/Extern, optional)',
                    'API key (cloud/external, optional)'
                )) ?></label>
                <?php
                $keyMaskiert = secret_maskieren(ki_api_key_klartext());
                $keyPlatzhalter = $keyMaskiert !== ''
                    ? __t('Key gesetzt – leer lassen zum Behalten', 'Key set – leave empty to keep')
                    : __t('z. B. sk-…', 'e.g. sk-…');
                ?>
                <input class="ch-input" id="ki-apikey" name="ki_api_key" type="password"
                       value="<?= e($keyMaskiert) ?>" autocomplete="new-password"
                       placeholder="<?= e($keyPlatzhalter) ?>">
                <p class="ch-text-muted">
                    <?= e(__t(
                        'Wird',
                        'Is stored'
                    )) ?> <strong><?= e(__t(
                        'verschlüsselt',
                        'encrypted'
                    )) ?></strong> <?= e(__t(
                        'in der DB gespeichert',
                        'in the database'
                    )) ?>
                    (AES-256, <?= e(__t(
                        'Schlüssel',
                        'key'
                    )) ?> <code>KINO_SECRET_KEY</code> <?= e(__t(
                        'in',
                        'in'
                    )) ?> <code>.env</code>)
                    <?= e(__t(
                        'und nie im Klartext angezeigt. Feld leer lassen = bestehenden Key behalten.',
                        'and never shown in plain text. Leave the field empty to keep the existing key.'
                    )) ?>
                </p>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ki-keyenv"><?= e(__t(
                    'API-Key-Fallback (Env-Var-Name)',
                    'API key fallback (env var name)'
                )) ?></label>
                <input class="ch-input" id="ki-keyenv" name="ki_api_key_env"
                       value="<?= e(ki_config('ki_api_key_env')) ?>" placeholder="<?= e(__t(
                           'z. B. OPENAI_API_KEY',
                           'e.g. OPENAI_API_KEY'
                       )) ?>">
                <p class="ch-text-muted"><?= e(__t(
                    'Älterer Mechanismus: Name einer Env-Variable aus',
                    'Legacy mechanism: name of an env variable from'
                )) ?> <code>.env</code> – <?= e(__t(
                    'wird nur benutzt, wenn oben kein Key gesetzt ist.',
                    'only used if no key is set above.'
                )) ?></p>
            </div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="ki-temp"><?= e(__t('Temperatur (0–1)', 'Temperature (0–1)')) ?></label>
                <input class="ch-input" id="ki-temp" name="ki_temperature" type="number" step="0.05" min="0" max="1"
                       value="<?= e(ki_config('ki_temperature', '0.7')) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ki-tokens"><?= e(__t('Max. Tokens', 'Max tokens')) ?></label>
                <input class="ch-input" id="ki-tokens" name="ki_max_tokens" type="number" min="64" max="8192"
                       value="<?= e(ki_config('ki_max_tokens', '1024')) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ki-topk"><?= e(__t(
                    'RAG Top-K (ab Phase P11)',
                    'RAG top-k (from phase P11)'
                )) ?></label>
                <input class="ch-input" id="ki-topk" name="ki_rag_topk" type="number" min="1" max="20"
                       value="<?= e(ki_config('ki_rag_topk', '4')) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ki-embedmodell"><?= e(__t(
                    'Embedding-Modell (RAG)',
                    'Embedding model (RAG)'
                )) ?></label>
                <input class="ch-input" id="ki-embedmodell" name="ki_embedding_modell" maxlength="120"
                       list="ki-embedmodell-liste"
                       value="<?= e(ki_config('ki_embedding_modell')) ?>"
                       placeholder="<?= e(__t('z. B. nomic-embed-text', 'e.g. nomic-embed-text')) ?>">
                <datalist id="ki-embedmodell-liste">
                    <option value="text-embedding-nomic-embed-text-v1.5"></option>
                    <option value="text-embedding-nomic-embed-text"></option>
                    <option value="nomic-embed-text"></option>
                    <option value="mxbai-embed-large"></option>
                </datalist>
                <p class="ch-text-muted">
                    <strong><?= e(__t(
                        'Optional für Chat',
                        'Optional for chat'
                    )) ?></strong> – <strong><?= e(__t(
                        'zwingend erforderlich für die Initialisierung der Wissensbasis',
                        'required for initialising the knowledge base'
                    )) ?></strong> (<?= e(__t(
                        'Admin-Interface → Wissen',
                        'Admin Interface → Knowledge'
                    )) ?>).
                    <?= e(__t(
                        'Eigenes Embedding-Modell für RAG-Suche (z. B.',
                        'Dedicated embedding model for RAG search (e.g.'
                    )) ?> <code>text-embedding-nomic-embed-text</code>).
                    <?= e(__t(
                        'Chat-Modelle liefern meist keine Embeddings – dann funktioniert '
                        . 'die Wissensbasis-Indexierung nicht.',
                        'Chat models usually deliver no embeddings – then knowledge base indexing does not work.'
                    )) ?>
                </p>
            </div>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="ki-prompt"><?= e(__t(
                'System-Prompt (Verhalten des Kinobots, max. 240 Zeichen)',
                'System prompt (Kinobot behaviour, max. 240 characters)'
            )) ?></label>
            <textarea class="ch-input" id="ki-prompt" name="ki_system_prompt" rows="4"
                      maxlength="240"><?= e(ki_config('ki_system_prompt')) ?></textarea>
        </div>
        <!-- Rev. 23: Globaler Schalter „KI aktivieren (Not-Aus)“ + Chat-Icon-Steuerung
             liegen jetzt unter Admin-Interface → System → Allgemein (admin_system.php). -->
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('star') ?><?= e(__t(
            'Einstellungen speichern',
            'Save settings'
        )) ?></button>
    </form>
</details>
<script>
// Convenience: preset dropdown fills the endpoint field automatically (pure nice-to-have).
(function () {
    var wahl = document.getElementById('ki-preset');
    var feld = document.getElementById('ki-endpoint');
    if (!wahl || !feld) { return; }
    var urls = {};
    try { urls = JSON.parse(wahl.dataset.endpoints || '{}'); } catch (err) { urls = {}; }
    wahl.addEventListener('change', function () {
        if (urls[wahl.value]) { feld.value = urls[wahl.value]; }
    });
})();
</script>
