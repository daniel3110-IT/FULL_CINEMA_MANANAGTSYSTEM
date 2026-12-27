<?php

/**
 * View: admin_ai (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_ai.php).
 */

declare(strict_types=1);

?>
<?php if (empty($inAdminShell)) :
    ?><h1 class="ch-title"><?= e(__t('Admin-Interface: KI', 'Admin Interface: AI')) ?></h1><?php
endif; ?>
<?php // Rev. 59 (T1.8): consolidated intro copy — complete sentences, no fragments. ?>
<p class="ch-text-muted">
    <?= e(__t(
        'Provider und Modell lassen sich ausschließlich hier umstellen – die Änderung wirkt ab dem nächsten Seitenaufruf (kein Neustart, keine Code-Änderung).',
        'Provider and model can be changed exclusively here – the change takes effect on the next page load (no restart, no code change).'
    )) ?>
    <?= e(__t(
        'Wissensbasis/RAG pflegen unter Admin-Interface → Wissen, externe Schnittstellen (REST API, Webhooks) unter Admin-Interface → API & Sync.',
        'Maintain the knowledge base/RAG under Admin Interface → Knowledge, external interfaces (REST API, webhooks) under Admin Interface → API & Sync.'
    )) ?>
    <?= e(__t(
        'Der globale Schalter „KI aktivieren“ (Not-Aus inkl. Chat-Icon) liegt seit Rev. 23 unter',
        'The global switch “Enable AI” (emergency stop incl. chat icon) has been located since Rev. 23 under'
    )) ?>
    <a href="<?= e(seite('admin_system')) ?>"><strong><?= e(__t(
        'Admin-Interface → System → Allgemein',
        'Admin Interface → System → General'
    )) ?></strong></a>.
</p>

<?php if ($gespeichertFlag) : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e(__t(
        'Einstellungen wurden gespeichert.',
        'Settings have been saved.'
    )) ?></div>
<?php endif; ?>
<?php foreach ($fehler as $f) :
    ?><div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div><?php
endforeach; ?>
<?php if (trim(ki_config('ki_embedding_modell')) === '') : ?>
    <?php // Rev. 59 (T1.8): consolidated alert copy — complete sentences, no fragments. ?>
    <div class="ch-alert ch-alert--info" role="status">
        <strong><?= e(__t(
            'Wissensbasis/RAG (Admin-Interface → Wissen):',
            'Knowledge base/RAG (Admin Interface → Knowledge):'
        )) ?></strong>
        <?= e(__t(
            'Kein eigenes Embedding-Modell gesetzt – die Indexierung ist ohne Embedding-Modell nicht möglich (Chat-Modelle liefern in der Regel KEINE Embeddings).',
            'No dedicated embedding model set – indexing is not possible without a dedicated embedding model (chat models usually deliver NO embeddings).'
        )) ?>
        <strong><?= e(__t(
            'Der normale Chatbetrieb und der Verbindungstest funktionieren auch ohne Embedding-Modell.',
            'Normal chat operation and the connection test work without an embedding model.'
        )) ?></strong>
        <?= e(__t(
            'Empfehlung: unter „Embedding-Modell (RAG)“ eintragen (LM Studio:',
            'Recommendation: set it under “Embedding model (RAG)” (LM Studio:'
        )) ?> <code>text-embedding-nomic-embed-text-v1.5</code>, Ollama:
        <code>nomic-embed-text</code> <?= e(__t(
            'und die Artikel anschließend neu indexieren. Rev. 48.',
            'and then re-index the articles. Rev. 48.'
        )) ?>
    </div>
<?php endif; ?>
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
                <select class="ch-input" id="ki-preset" name="provider_preset"
                        data-endpoints='<?= e(json_encode(array_map(static fn(array $p): string => $p[1], ki_provider_voreinstellungen()), JSON_UNESCAPED_SLASHES)) ?>'>
                    <?php $presetAktiv = ki_config('ki_provider_preset', 'benutzerdefiniert');
                    foreach (ki_provider_voreinstellungen() as $schluessel => $presetInfo) : ?>
                        <option value="<?= e($schluessel) ?>" <?= $schluessel === $presetAktiv ? 'selected' : '' ?>><?= e($presetInfo[0]) ?></option>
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
                        'Ein Pfad ohne „/v1“ (z. B. http://192.168.178.71:1234) wird automatisch zu …/v1 ergänzt (Rev. 100) – LM Studio erwartet /v1/models, /v1/chat/completions und /v1/embeddings.',
                        'A path without “/v1” (e.g. http://192.168.178.71:1234) is automatically extended to …/v1 (Rev. 100) – LM Studio expects /v1/models, /v1/chat/completions and /v1/embeddings.'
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
                        'Chat-Modelle liefern meist keine Embeddings – dann funktioniert die Wissensbasis-Indexierung nicht.',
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
            <textarea class="ch-input" id="ki-prompt" name="ki_system_prompt" rows="4" maxlength="240"><?= e(ki_config('ki_system_prompt')) ?></textarea>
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
<details class="ch-card ch-mb" open>
    <summary class="ch-card__title"><?= e(__t('Verbindung testen', 'Test connection')) ?></summary>
    <form class="ch-form" method="post" action="<?= e(seite('admin_ai')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="testen">
        <button class="ch-btn" type="submit"><?= icon('info') ?><?= e(__t(
            'Endpoint jetzt prüfen (/models)',
            'Check endpoint now (/models)'
        )) ?></button>
    </form>
    <?php if ($verbindungsTest !== null) : ?>
        <div class="ch-alert ch-alert--<?= $verbindungsTest['ok'] ? 'success' : 'error' ?>" role="status">
            <?= $verbindungsTest['ok'] ? __t(
                'Verbunden: ',
                'Connected: '
            ) : __t(
                'Fehler: ',
                'Error: '
            ) ?><?= e($verbindungsTest['meldung']) ?>
            <?php if (($verbindungsTest['dauer_ms'] ?? 0) > 0) :
                ?> (<?= (int)$verbindungsTest['dauer_ms'] ?> ms)<?php
            endif; ?>
        </div>
    <?php endif; ?>
</details>

<?php /* Slice 3 Admin-KI-Cleanup: Bildgenerierung (ComfyUI / A1111 / Pollinations) entfernt.
         Siehe docs/01_project_topics/99_Unsort/03_Admin_KI_Cleanup.md */ ?>
<details class="ch-card ch-mb" open>
    <summary class="ch-card__title"><?= e(__t(
        'Playground (Testprompt direkt im Backend)',
        'Playground (test prompt directly in the backend)'
    )) ?></summary>
    <p class="ch-text-muted">
        <?= e(__t(
            'Funktioniert auch, wenn der globale Schalter (Not-Aus) deaktiviert ist – ideal zum Testen',
            'Also works when the global switch (emergency stop) is disabled – ideal for testing'
        )) ?>
        <?= e(__t(
            'der Anbindung. Erst wenn hier eine Antwort ankommt, lohnt sich „KI aktivieren“ für das',
            'the connection. Only when an answer arrives here does “Enable AI” make sense for the'
        )) ?>
        <?= e(__t('Chat-Icon auf den Webseiten.', 'chat icon on the websites.')) ?>
    </p>
    <form class="ch-form" method="post" action="<?= e(seite('admin_ai')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="playground">
        <div class="ch-field">
            <label class="ch-label" for="ki-spiel"><?= e(__t('Prompt', 'Prompt')) ?></label>
            <textarea class="ch-input" id="ki-spiel" name="playground_prompt" rows="3" maxlength="2000"
                      placeholder="<?= e(__t(
                          'z. B.: Was läuft heute Abend im CINEHAUS?',
                          'e.g. What is showing at CINEHAUS tonight?'
                      )) ?>"><?= e($playgroundPrompt) ?></textarea>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('star') ?><?= e(__t(
            'Antwort erzeugen',
            'Generate answer'
        )) ?></button>
    </form>
    <?php if ($spielAntwort !== null) : ?>
        <div class="ch-alert ch-alert--info" role="status">
            <strong><?= e(__t('Modellantwort:', 'Model answer:')) ?></strong>
            <blockquote><?= nl2br(e($spielAntwort['antwort'])) ?></blockquote>
            <p class="ch-text-muted">
                Tokens: <?= (int)$spielAntwort['tokens_in'] ?> rein /
                <?= (int)$spielAntwort['tokens_out'] ?> raus ·
                Dauer: <?= (int)$spielAntwort['dauer_ms'] ?> ms
            </p>
        </div>
    <?php endif; ?>
</details>

<details class="ch-card" open>
    <summary class="ch-card__title"><?= e(__t(
        'Modell-Routing (Zielbild 85 / 12 / 3 – Stand 15.12.2026)',
        'Model routing (target 85 / 12 / 3 – as of 15.12.2026)'
    )) ?></summary>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr><th><?= e(__t(
                'Anteil',
                'Share'
            )) ?></th><th><?= e(__t(
                'Aufgabe',
                'Task'
            )) ?></th><th><?= e(__t(
                'Modellklasse',
                'Model class'
            )) ?></th><th><?= e(__t(
                'Beispiel',
                'Example'
            )) ?></th></tr></thead>
            <tbody>
                <tr><td>~85 %</td><td><?= e(__t(
                    'Chat/Bulk/Klassifikation',
                    'Chat/bulk/classification'
                )) ?></td><td><?= e(__t(
                    'cheap/fast (lokal zuerst)',
                    'cheap/fast (local first)'
                )) ?></td>
                    <td>DeepSeek V4.1 Flash · Qwen4 35B A3B</td></tr>
                <tr><td>~12 %</td><td><?= e(__t(
                    'Planung/Audit/Refactor',
                    'Planning/audit/refactor'
                )) ?></td><td>medium/reasoning</td>
                    <td>DeepSeek V4 Pro 0423</td></tr>
                <tr><td>~3 %</td><td><?= e(__t(
                    'harte Edge-Cases (nur nach Freigabe)',
                    'hard edge cases (approval only)'
                )) ?></td><td>frontier</td>
                    <td>Qwen3.6 Plus · Qwen4 Max</td></tr>
            </tbody>
        </table>
    </div>
    <p class="ch-text-muted">
        <?= e(__t(
            'Quelle:',
            'Source:'
        )) ?> <code>docs/00_future_project/rcode_capture-code-implementer/audit_Planung_dodu/06_AI_MODEL_INTEGRATION_PLAN.md</code> §9,
        <?= e(__t(
            'Budget-Ledger',
            'Budget ledger'
        )) ?> <code>docs/finops/ledger.md</code> §2. <?= e(__t(
            'Aktives Chat-Modell:',
            'Active chat model:'
        )) ?>
        <?= e(ki_config('ki_modell', '–')) ?>.
    </p>
</details>

<details class="ch-card" open>
    <summary class="ch-card__title"><?= e(__t(
        'Verbrauch (KiLog – letzte 20 Aufrufe)',
        'Consumption (KiLog – last 20 calls)'
    )) ?></summary>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr><th><?= e(__t(
                'Aufrufe',
                'Calls'
            )) ?></th><th><?= e(__t(
                'Tokens (in / raus)',
                'Tokens (in / out)'
            )) ?></th><th><?= e(__t(
                'Geschätzte Kosten',
                'Estimated cost'
            )) ?></th>
                <th><?= e(__t(
                    'Fehlerquote',
                    'Error rate'
                )) ?></th><th><?= e(__t(
                    'P95-Dauer',
                    'P95 duration'
                )) ?></th></tr></thead>
            <tbody><tr>
                <td><?= $kilogAufrufe ?></td>
                <td><?= (int)$kilogKz['tok_in'] ?> / <?= (int)$kilogKz['tok_out'] ?></td>
                <td><?= $kilogPreisEin > 0 || $kilogPreisAus > 0
                    ? e(number_format($kilogKosten, 4, ',', '.')) . ' $ (' . __t('Schätzung', 'estimate') . ')'
                    : __t(
                        '– (Preise über Konfiguration <code>ki_preis_1m_ein</code>/<code>ki_preis_1m_aus</code> setzen)',
                        '– (set prices via configuration <code>ki_preis_1m_ein</code>/<code>ki_preis_1m_aus</code>)'
                    ) ?></td>
                <td><?= e(number_format($kilogFehlerquote, 1, ',', '.')) ?> %
                    (<?= (int)$kilogKz['fehler'] ?> <?= e(__t('Fehler', 'errors')) ?>)</td>
                <td><?= $kilogP95 ?> ms</td>
            </tr></tbody>
        </table>
    </div>
    <?php if ($verlauf === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Noch keine Aufrufe protokolliert.', 'No calls logged yet.')) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr><th><?= e(__t(
                    'Zeit',
                    'Time'
                )) ?></th><th><?= e(__t(
                    'Zweck',
                    'Purpose'
                )) ?></th><th><?= e(__t(
                    'Modell',
                    'Model'
                )) ?></th><th><?= e(__t(
                    'Tokens (in/raus)',
                    'Tokens (in/out)'
                )) ?></th><th><?= e(__t(
                    'Dauer',
                    'Duration'
                )) ?></th><th><?= e(__t(
                    'Fehler',
                    'Error'
                )) ?></th></tr></thead>
                <tbody>
                <?php foreach ($verlauf as $eintrag) : ?>
                    <tr>
                        <td><?= e(date('d.m.Y H:i:s', strtotime((string)$eintrag['created_at']))) ?></td>
                        <td><?= e((string)$eintrag['purpose']) ?></td>
                        <td><?= e((string)$eintrag['model']) ?></td>
                        <td><?= (int)$eintrag['tokens_in'] ?> / <?= (int)$eintrag['tokens_out'] ?></td>
                        <td><?= (int)$eintrag['duration_ms'] ?> ms</td>
                        <td><?= $eintrag['error_message'] !== null
                                ? '<span class="ch-badge ch-badge--storniert">' . e((string)$eintrag['error_message']) . '</span>'
                                : '–' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</details>
