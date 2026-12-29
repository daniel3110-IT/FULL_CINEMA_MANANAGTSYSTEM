<?php

/**
 * Wissensbasis & RAG (Rev. 9, Phase P11: WikiArtikel + KiChunk).
 *
 * Pattern: question → embedding → cosine similarity (brute force in PHP, fast enough for a
 * single cinema knowledge base with a few hundred chunks) →
 * top-K hits go into the cinema bot's system prompt.
 *
 * Regeln:
 * - Embeddings run via ki_embedding() (OpenAI-compatible, /v1/embeddings);
 *   Modellwahl: Konfiguration ki_embedding_modell (zwingend – Rev. 48: KEIN
 *   no fallback to ki_modell anymore; chat models mostly deliver no embeddings).
 * - Embeddings liegen als float32-little-endian-BLOB in KiChunk.Embedding;
 *   re-index all articles on model change (Admin interface → Knowledge).
 * - Errors (AI off/unreachable) NEVER break the chat: rag_kontext() returns
 *   simply an empty string then (chat without RAG).
 */

declare(strict_types=1);

require_once __DIR__ . '/ai.php';

/** float-Liste → BLOB (float32, little-endian). */
function rag_vektor_packen(array $vektor): string
{
    return pack('g*', ...array_values($vektor));
}

/** BLOB → float list (empty on invalid data). @return list<float> */
function rag_vektor_entpacken(string $blob): array
{
    $teile = unpack('g*', $blob);
    return $teile === false ? [] : array_values($teile);
}

/** Cosine similarity of two vectors (0..1; 0 on incompatible dimensions). */
function rag_cosinus(array $a, array $b): float
{
    $na = count($a);
    $nb = count($b);
    // Rev. P2 (B-12): inconsistent dimensions (e.g. after model change) not
    // silently cut off – that would produce mathematically wrong similarity values.
    if ($na !== $nb) {
        error_log('RAG: Vektor-Dimensionen inkonsistent (' . $na . ' vs ' . $nb
            . ') – Cosine-Similarity = 0.');
        return 0.0;
    }
    $n = $na;
    if ($n === 0) {
        return 0.0;
    }
    $skalar = 0.0;
    $na = 0.0;
    $nb = 0.0;
    for ($i = 0; $i < $n; $i++) {
        $skalar += $a[$i] * $b[$i];
        $na += $a[$i] * $a[$i];
        $nb += $b[$i] * $b[$i];
    }
    if ($na <= 0.0 || $nb <= 0.0) {
        return 0.0;
    }
    return $skalar / (sqrt($na) * sqrt($nb));
}

/**
 * Text in Chunks teilen (Absatz-sicher, max. ~2400 Zeichen pro Chunk).
 * @return list<string>
 */
function rag_chunken(string $text): array
{
    $text = trim(str_replace("\r\n", "\n", $text));
    if ($text === '') {
        return [];
    }
    $absaetze = preg_split('/\n{2,}/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $chunken = [];
    $puffer = '';
    foreach ($absaetze as $absatz) {
        if ($puffer !== '' && mb_strlen($puffer) + mb_strlen($absatz) > 2400) {
            $chunken[] = trim($puffer);
            $puffer = '';
        }
        $puffer = $puffer === '' ? $absatz : $puffer . "\n\n" . $absatz;
    }
    if (trim($puffer) !== '') {
        $chunken[] = trim($puffer);
    }
    return $chunken;
}

/**
 * Index an article (new or update): replace old chunks, create embeddings.
 *
 * Rev. 43: bilingual support — indexes both DE and EN content if present.
 * @return int number of chunks created
 */
function rag_artikel_indexieren(int $idWiki): int
{
    // Rev. 45: validate that a dedicated embedding model is configured before
    // indexing. Chat models usually do NOT produce embeddings (HTTP 400 "No
    // models loaded"/"does not support embeddings"), so this gate gives a clear,
    // actionable message instead of an obscure runtime error. The connection
    // test in Admin-Interface → AI does NOT require this — connect/test the chat model
    // first, then set the embedding model and index.
    if (trim(ki_config('ki_embedding_modell')) === '') {
        throw new RuntimeException(
            'Kein Embedding-Modell konfiguriert. Bitte unter Admin-Interface → KI → '
            . '„Embedding-Modell (RAG)" eintragen (z. B. nomic-embed-text bzw. '
            . 'text-embedding-nomic-embed-text-v1.5) und anschließend erneut indexieren.'
        );
    }
    $stmt = pdo()->prepare(
        'SELECT title, title_en, content, content_en, language FROM wiki_articles WHERE wiki_id = ?'
    );
    $stmt->execute([$idWiki]);
    $artikel = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
    if ($artikel === null) {
        throw new RuntimeException('Knowledge article #' . $idWiki . ' does not exist.');
    }

    // Rev. 48: The gate above ensures an embedding model is set.
    $modell = trim(ki_config('ki_embedding_modell'));

    $spr = $artikel['language'] ?? 'de';
    $textsToIndex = [];
    // Always index German content
    $textsToIndex[] = ((string)$artikel['title']) . "\n\n" . ((string)$artikel['content']);
    // If bilingual or English, also index English content
    if ($spr === 'en' || $spr === 'both') {
        $enTitle = trim((string)$artikel['title_en']);
        $enContent = trim((string)$artikel['content_en']);
        if ($enTitle !== '' || $enContent !== '') {
            $textsToIndex[] = ($enTitle ?: $artikel['title']) . "\n\n" . $enContent;
        }
    }

    // Rev. 11 (Robustness): ALL embeddings created FIRST, then old index replaced.
    // If the AI runtime fails (e.g., HTTP 400 "No models loaded"), the previous
    // valid index is preserved — the article is never left without an index.
    $chunken  = [];
    foreach ($textsToIndex as $text) {
        foreach (rag_chunken($text) as $chunk) {
            $chunken[] = $chunk;
        }
    }
    $vektoren = [];
    foreach ($chunken as $chunk) {
        $vektoren[] = rag_vektor_packen(ki_embedding($chunk));
    }

    $stmt = pdo()->prepare('DELETE FROM ai_chunks WHERE wiki_id = ?');
    $stmt->execute([$idWiki]);

    $seq = 0;
    foreach ($chunken as $i => $text) {
        $blob = $vektoren[$i];
        $stmt = pdo()->prepare(
            'INSERT INTO ai_chunks (wiki_id, sequence, text, embedding, model) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$idWiki, $seq, $text, $blob, $modell]);
        $seq++;
    }
    return $seq;
}

/**
 * Semantic search: top-K chunks of all active articles (cosine similarity).
 *
 * Rev. 43: locale-aware — filters wiki_articles by language column.
 * @return list<array{titel:string,text:string,score:float}>
 */
/**
 * Rev. 84 (S6c): may the current user retrieve knowledge chunks of this
 * visibility scope? Public stays open; staff/mgmt/accounting are RBAC-gated.
 */
function rag_sichtbarkeit_erlaubt(string $visibility): bool
{
    $rolle = function_exists('benutzer') && is_array(benutzer())
        ? (string)(benutzer()['role'] ?? '') : '';
    switch ($visibility) {
        case 'staff':
            return in_array($rolle, ['mitarbeiter', 'mgmt'], true);
        case 'mgmt':
            return $rolle === 'mgmt';
        case 'accounting':
            return $rolle === 'mgmt' || (function_exists('hat_recht')
                && (hat_recht('accounting.view') || hat_recht('accounting.export')));
        default:
            return true;   // 'public' or empty
    }
}

function rag_suche(string $frage, int $topk = 4, string $locale = 'de'): array
{
    $topk = min(20, max(1, $topk));
    $vektorFrage = ki_embedding($frage);
    $langFilter = ($locale === 'en') ? 'en' : 'de';
    // Rev. 108: 'both' articles are indexed for DE and EN — include them in the
    // locale filter (previously only NULL/''/exact-locale articles were found).
    $rest = pdo()->query(
        "SELECT c.text, c.embedding, w.title, COALESCE(w.visibility, 'public') AS visibility
         FROM ai_chunks c
         JOIN wiki_articles w ON w.wiki_id = c.wiki_id
         WHERE w.is_active = 1
           AND (w.language IS NULL OR w.language = '' OR w.language = '$langFilter' OR w.language = 'both')"
    );
    $treffer = [];
    while ($zeile = $rest->fetch(PDO::FETCH_ASSOC)) {
        // Rev. 84 (S6c): RBAC visibility filter (mgmt vs. staff vs. public).
        if (!rag_sichtbarkeit_erlaubt((string)($zeile['visibility'] ?? 'public'))) {
            continue;
        }
        $treffer[] = [
            'titel' => (string)$zeile['title'],
            'text'  => (string)$zeile['text'],
            'score' => rag_cosinus($vektorFrage, rag_vektor_entpacken((string)$zeile['embedding'])),
        ];
    }
    usort($treffer, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
    return array_slice($treffer, 0, $topk);
}

/**
 * Knowledge context + sources for the chat (Rev. 10: source chips in widget).
 * Returns empty values if RAG disabled, no active hits, or AI unreachable
 * (chat continues without RAG).
 *
 * Rev. 43: locale parameter — filters KB by active language.
 *
 * @return array{kontext:string, quellen:list<string>}
 */
function rag_kontext_mit_quellen(string $frage, string $locale = 'de'): array
{
    try {
        $topk = (int)ki_config('ki_rag_topk', '4');
        if ($topk < 1) {
            return ['kontext' => '', 'quellen' => []];
        }
        // Rev. 45 (G9-03): RAG-TTL-Cache (Datei je Frage/Locale/TopK,
        // TTL = Konfiguration rag_cache_ttl_sek, Default 300 s; 0 = aus).
        $ttl = (int)ki_config('rag_cache_ttl_sek', '300');
        $cacheDatei = '';
        if ($ttl > 0) {
            $cacheDatei = sys_get_temp_dir() . '/cinehaus_rag_'
                . sha1($frage . '|' . $locale . '|' . $topk) . '.json';
            if (is_file($cacheDatei)) {
                $roh = @file_get_contents($cacheDatei);
                $d = is_string($roh) ? json_decode($roh, true) : null;
                if (
                    is_array($d) && isset($d['at'], $d['kontext'], $d['quellen'])
                    && (time() - (int)$d['at']) < $ttl
                ) {
                    return ['kontext' => (string)$d['kontext'], 'quellen' => (array)$d['quellen']];
                }
            }
        }
        $zeilen = [];
        $quellen = [];
        foreach (rag_suche($frage, $topk, $locale) as $t) {
            if ($t['score'] < 0.25) {
                continue;   // schwache Treffer besser gar nicht erst kontextieren
            }
            $zeilen[] = '[' . $t['titel'] . "]\n" . $t['text'];
            $quellen[] = $t['titel'];
        }
        $ergebnis = [
            'kontext' => $zeilen === []
                ? ''
                : "Geprüfte Wissensbasis-Auszüge (nur diese Fakten zu Allgemeinfragestellungen verwenden):\n\n"
                  . implode("\n\n", $zeilen),
            'quellen' => array_values(array_unique($quellen)),
        ];
        if ($cacheDatei !== '') {
            @file_put_contents(
                $cacheDatei,
                json_encode(['at' => time(), 'kontext' => $ergebnis['kontext'], 'quellen' => $ergebnis['quellen']])
            );
        }
        return $ergebnis;
    } catch (RuntimeException) {
        return ['kontext' => '', 'quellen' => []];   // KI/Embeddings nicht verfügbar.
    }
}

/** Only the context text (backward compatibility; sources via rag_kontext_mit_quellen). */
function rag_kontext(string $frage): string
{
    return rag_kontext_mit_quellen($frage)['kontext'];
}
