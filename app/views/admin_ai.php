<?php

/**
 * View: admin_ai (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_ai.php).
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

?>
<?php if (empty($inAdminShell)) :
    ?><?= ch_page_header(__t('Admin-Interface: KI', 'Admin Interface: AI')) ?><?php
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

<?= ch_page_feedback([], implode(' · ', $fehler), $gespeichertFlag ? __t('Einstellungen wurden gespeichert.', 'Settings have been saved.') : '') ?>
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
<?php // ===== Verbindung & Modell (partial) ===== ?>
<?php require __DIR__ . '/_admin_ai_connection.php'; ?>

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
