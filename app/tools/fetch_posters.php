<?php

/**
 * Poster-/Trailer-Fetcher (Rev. 13): Original-Poster LOKAL speichern + Trailer DE/EN.
 *
 * Quellen (in dieser Reihenfolge):
 *   Poster:
 *     1) TMDB  – only if env TMDB_API_KEY is set (best hit rate)
 *     2) Wikipedia DE/EN (keyless; Artikelsuche + pageimages = offizielles Kinoposter)
 *     The poster is ALWAYS stored locally: media/movies/poster/film_<ID>.<ext>
 *     Film.PosterUrl gets the RELATIVE local path (no hotlink to third parties).
 *   Trailer (YouTube):
 *     1) TMDB videos (DE/EN) – only with API key
 *     2) YouTube-Suche (keyless): „<Titel> Trailer Deutsch“ / „<Titel> official trailer“
 *        – prefer hits from channels in YT_KANAL_PRIO, otherwise the first hit
 *          whose title contains "trailer_url". Stored in Film.Trailer (DE) and
 *          Film.TrailerEnUrl (EN); the film detail page embeds them via
 *          click-to-load (GDPR dual mode, see pages/film.php).
 *
 * Fallback: where no original poster can be found for a film, the
 * generierte SVG-Platzhalter (tools/generate_poster.php) – echte Formate haben
 * in includes/poster.php inzwischen Vorrang.
 *
 * Aufruf (CLI):
 *   php app/tools/fetch_posters.php              # only films WITHOUT PosterUrl
 *   php app/tools/fetch_posters.php --alle       # alle aktiven Filme neu abgleichen
 *   php app/tools/fetch_posters.php --film=7     # only one specific film
 * Optional: export TMDB_API_KEY='***'   (Key: themoviedb.org → Settings → API)
 *
 * Image rights note: posters are copyrighted; use only within
 * Rahmen einer redaktionellen Kino-Seite (Wikipedia-Fair-Use-Bilder /
 * TMDB terms). For Wikimedia the licence notice of the respective file applies.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php tools/fetch_posters.php\n");
}

require __DIR__ . '/../db.php';

/** Gemeinsamer User-Agent (Wikimedia/YouTube verlangen beschreibende UAs). */
const FETCH_USER_AGENT = 'CINEHAUS-Kino/1.0 (lokales Kino-Schulprojekt; curl)';

/** Priority channels for the YouTube trailer search (small, substring match).
 *  Order = priority; adjust if needed. */
const YT_KANAL_PRIO = ['kinopilot', 'cinesta', 'kino', 'filmstart', 'teamwork'];

$apiKey     = trim((string)getenv('TMDB_API_KEY'));
/** @var list<string> $argv CLI arguments (register_argc_argv=1). */
$argv = $_SERVER['argv'] ?? [];
$alle       = in_array('--alle', $argv, true);
$filmFilter = null;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--film=')) {
        $filmFilter = (int)substr($arg, 7);
    }
}
/** HTTP GET with retry (429/5xx backoff). @return string|null */
function http_get(string $url, int $versuche = 3): ?string
{
    for ($i = 0; $i < $versuche; $i++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            // Rev. P2 (Q-7): Verbindungs-Timeout getrennt vom Gesamt-Timeout.
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT      => FETCH_USER_AGENT,
            CURLOPT_HTTPHEADER     => ['Accept-Language: de-DE,de;q=0.9,en;q=0.8'],
        ]);
        $roh    = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        // Rev. P2 (Q-3): curl_close() entfernt (PHP 8.5 deprecated, seit 8.0 wirkungslos).
        if ($roh !== false && $status < 400) {
            return (string)$roh;
        }
        if ($status === 429 || $status >= 500) {
            sleep(2 * ($i + 1));   // Rate-Limit: zurücksetzen lassen, dann erneut
            continue;
        }
        return null;               // sonstige 4xx: nicht wiederholen
    }
    return null;
}

/**
 * JSON-GET (HTTP-Helper + Decode). Rev. 47 (H-4): $versuche is forwarded to
 * http_get() (single attempt for the opensearch fallback).
 *
 * @return array|null
 */
function http_get_json(string $url, int $versuche = 3): ?array
{
    $roh = http_get($url, $versuche);
    if ($roh === null) {
        return null;
    }
    $daten = json_decode($roh, true);
    return is_array($daten) ? $daten : null;
}

// ---------------------------------------------------------------- TMDB (optional)

/** TMDB v3-GET (nur falls API-Key gesetzt). @return array|null */
function tmdb_get(string $pfad, string $apiKey): ?array
{
    $url = 'https://api.themoviedb.org/3' . $pfad
         . (str_contains($pfad, '?') ? '&' : '?') . 'api_key=' . urlencode($apiKey);
    $roh = http_get($url, 2);
    if ($roh === null) {
        fwrite(STDERR, "TMDB-Fehler bei " . $pfad . "\n");
        return null;
    }
    $daten = json_decode($roh, true);
    return is_array($daten) ? $daten : null;
}

/**
 * TMDB hit for a title (poster URL + trailer IDs DE/EN).
 * @return array{poster: string, de: ?string, en: ?string}|null
 */
function tmdb_daten(string $titel, string $apiKey): ?array
{
    $suche   = tmdb_get('/search/movie?query=' . urlencode($titel) . '&language=de-DE', $apiKey);
    $treffer = $suche['results'][0] ?? null;
    if (!is_array($treffer) || empty($treffer['id'])) {
        return null;
    }
    usleep(300000);
    $details = tmdb_get('/movie/' . (int)$treffer['id'] . '?language=de-DE&append_to_response=videos', $apiKey);
    $videos  = is_array($details['videos']['results'] ?? null) ? $details['videos']['results'] : [];
    $de = $en = null;
    foreach ($videos as $v) {
        if (($v['site'] ?? '') !== 'YouTube' || ($v['type'] ?? '') !== 'trailer_url') {
            continue;
        }
        $spr = strtolower((string)($v['iso_639_1'] ?? ''));
        if ($de === null && $spr === 'de') {
            $de = (string)$v['key'];
        } elseif ($en === null && ($spr === 'en' || $spr === '')) {
            $en = (string)$v['key'];
        }
    }
    $poster = !empty($treffer['poster_path'])
        ? 'https://image.tmdb.org/t/p/w500' . $treffer['poster_path']
        : '';
    return ['poster' => $poster, 'de' => $de, 'en' => $en];
}
// ------------------------------------------------------- Wikipedia (keyless Fallback)

/**
 * Original poster URL via Wikipedia (DE first, then EN).
 *
 * Method (Rev. 13.1): load the article HTML and read <meta property="og:image">
 * – for film articles this is exactly the infobox poster in original
 * resolution (upload.wikimedia.org). The pageimages API is deliberately NOT
 * used: it returns no posters for film articles and is aggressively
 * rate-limited (429), while normal page fetches go through.
 *
 * Candidates: direct article for the film title (DE, then EN); if both
 * 404/no image → opensearch search (best-effort, may be throttled).
 *
 * @return string|null image URL or null.
 */
function wikipedia_poster_url(string $titel): ?string
{
    /** og:image einer Wiki-Seite lesen. @return string|null */
    $ogAusSeite = static function (string $sprache, string $artikel): ?string {
        $url  = "https://$sprache.wikipedia.org/wiki/" . rawurlencode(str_replace(' ', '_', $artikel));
        $html = http_get($url, 1);
        usleep(500000);   // höfliche Rate
        if ($html === null) {
            return null;
        }
        if (!preg_match('/<meta property="og:image" content="([^"]+)"/', $html, $m)) {
            return null;
        }
        $bild = htmlspecialchars_decode($m[1], ENT_QUOTES);
        $bild = preg_replace('/\?.*$/', '', $bild) ?? '';   // utm-Parameter verwerfen
        return str_contains($bild, 'upload.wikimedia.org') ? $bild : null;
    };

    // 1) Direct hit: article name = film title (DE first, then EN).
    foreach (['de', 'en'] as $sprache) {
        $bild = $ogAusSeite($sprache, $titel);
        if ($bild !== null) {
            return $bild;
        }
    }

    // 2) Fallback: opensearch candidates (may be throttled at Wikimedia;
    //    http_get with 1 attempt, errors are normal here).
    $kandidaten = [];
    foreach (['de', 'en'] as $sprache) {
        $api = "https://$sprache.wikipedia.org/w/api.php?action=opensearch&limit=3&format=json"
             . '&search=' . rawurlencode($titel);
        $suche = http_get_json($api, 1);
        usleep(700000);
        foreach (array_slice((is_array($suche[1] ?? null) ? $suche[1] : []), 0, 2) as $treffer) {
            $kandidaten[] = [(string)$treffer, $sprache];
        }
    }
    foreach ($kandidaten as [$artikelName, $sprache]) {
        $bild = $ogAusSeite($sprache, $artikelName);
        if ($bild !== null) {
            return $bild;
        }
    }
    return null;
}

/**
 * Poster-Binary lokal speichern: media/movies/poster/<slug>_original.<ext> (Rev. 14).
 * @return string|null Relative web path (for Film.PosterUrl) or null.
 */
function poster_lokal_speichern(int $id, string $titel, string $bildUrl): ?string
{
    $bin = http_get($bildUrl);
    if ($bin === null || $bin === '') {
        return null;
    }
    $info = @getimagesizefromstring($bin);
    if ($info === false) {
        return null;
    }
    // Quality gate: filter out Wikimedia placeholders (60px) and logos –
    // a real poster is portrait-oriented and clearly larger.
    if ((int)$info[0] < 150 || (int)$info[1] < 200 || strlen($bin) < 8192) {
        fwrite(STDERR, "  Bild zu klein/niedrigauflösend verworfen (" . $info[0] . 'x' . $info[1] . ")\n");
        return null;
    }
    $ext  = match ((int)$info[2]) {
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_AVIF => 'avif',
        default        => null,
    };
    if ($ext === null) {
        return null;   // z. B. GIF/Vektor: als Original-Poster nicht geeignet
    }
    $rel = 'media/movies/poster/' . film_slug($titel) . '_original.' . $ext;
    if (file_put_contents(__DIR__ . '/../' . $rel, $bin) === false) {
        fwrite(STDERR, "  Schreiben fehlgeschlagen: $rel\n");
        return null;
    }
    return $rel;
}

/**
 * Generate a placeholder SVG for a film when no original poster exists:
 * media/movies/placeholderposter/<slug>_placeholder.svg (Rev. 113: placeholder
 * posters live in placeholderposter/; Rev. 14 path kept as legacy fallback).
 * @return string|null Relative web path or null.
 */
function platzhalter_anlegen(int $id, string $titel, string $genre): ?string
{
    require_once __DIR__ . '/../includes/poster.php';
    $rel  = 'media/movies/placeholderposter/' . film_slug($titel) . '_placeholder.svg';
    $ziel = __DIR__ . '/../' . $rel;
    if (!is_dir(dirname($ziel))) {
        @mkdir(dirname($ziel), 0775, true);
    }
    if (file_put_contents($ziel, platzhalter_svg($titel, $genre, $id)) === false) {
        return null;
    }
    return $rel;
}
// ------------------------------------------------------------ YouTube (keyless)

/**
 * YouTube search: videoRenderer entries of the results page (id, title, channel).
 * @return list<array{id: string, titel: string, kanal: string}>
 */
function yt_suche(string $abfrage): array
{
    $html = http_get('https://www.youtube.com/results?search_query=' . urlencode($abfrage), 2);
    if ($html === null || !preg_match('/var ytInitialData = (\{.*?\});<\/script>/s', $html, $m)) {
        return [];
    }
    $daten  = json_decode($m[1], true);
    $videos = [];
    $walk = static function (array $knoten) use (&$walk, &$videos): void {
        if (isset($knoten['videoRenderer']['videoId']) && is_array($knoten['videoRenderer'])) {
            $vr    = $knoten['videoRenderer'];
            $titel = $kanal = '';
            foreach (($vr['title']['runs'] ?? []) as $r) {
                $titel .= (string)($r['text'] ?? '');
            }
            foreach (($vr['ownerText']['runs'] ?? []) as $r) {
                $kanal .= (string)($r['text'] ?? '');
            }
            $videos[] = ['id' => (string)$vr['videoId'], 'titel' => $titel, 'kanal' => $kanal];
        }
        foreach ($knoten as $v) {
            if (is_array($v)) {
                $walk($v);
            }
        }
    };
    if (is_array($daten)) {
        $walk($daten);
    }
    return $videos;
}

/**
 * Pick the best trailer video: preferred channel → title contains "trailer_url"
 * → erster Treffer. @return string|null YouTube-Video-ID.
 */
function trailer_auswaehlen(array $videos): ?string
{
    foreach (YT_KANAL_PRIO as $prio) {
        foreach ($videos as $v) {
            if (
                str_contains(mb_strtolower($v['kanal']), $prio)
                && str_contains(mb_strtolower($v['titel']), 'trailer')
            ) {
                return $v['id'];
            }
        }
    }
    foreach ($videos as $v) {
        if (str_contains(mb_strtolower($v['titel']), 'trailer')) {
            return $v['id'];
        }
    }
    return $videos[0]['id'] ?? null;
}

/** Trailer-DE/EN per YouTube-Suche ermitteln. @return array{de: ?string, en: ?string} */
function youtube_trailer(string $titel): array
{
    $deIds = yt_suche($titel . ' Trailer Deutsch');
    usleep(1500000);   // Pause zwischen den beiden Suchanfragen
    $enIds = yt_suche($titel . ' official trailer');
    $de = trailer_auswaehlen($deIds);
    $en = trailer_auswaehlen($enIds);
    // If EN == DE (search returned the same video), prefer a
    // different trailer result from the EN search (a real English video).
    if ($en !== null && $en === $de) {
        foreach ($enIds as $v) {
            if ($v['id'] !== $de && str_contains(mb_strtolower($v['titel']), 'trailer')) {
                $en = $v['id'];
                break;
            }
        }
    }
    return ['de' => $de, 'en' => $en];
}
// ------------------------------------------------------------------- Hauptlauf

$umbenennen = in_array('--rename', $argv, true);

if ($umbenennen) {
    // Rev. 14: rename LEGACY files film_<ID>.<ext> to the new naming convention
    // (<slug>_original.<ext> or <slug>_placeholder.svg) and
    // Film.PosterUrl aktualisieren.
    require_once __DIR__ . '/../includes/poster.php';
    $res = pdo()->query('SELECT film_id, title FROM films ORDER BY film_id');
    $umbenannt = 0;
    while ($film = $res->fetch(PDO::FETCH_ASSOC)) {
        $id    = (int)$film['film_id'];
        $titel = (string)$film['title'];
        $slug  = film_slug($titel);
        foreach (array_merge(POSTER_FORMATE, ['svg']) as $ext) {
            $alt = __DIR__ . '/../media/movies/poster/film_' . $id . '.' . $ext;
            if (!is_file($alt)) {
                continue;
            }
            $zielName = $ext === 'svg'
                ? $slug . '_placeholder.svg'
                : $slug . '_original.' . $ext;
            if (is_file(__DIR__ . '/../media/movies/poster/' . $zielName)) {
                unlink($alt);   // Ziel existiert bereits → Alt löschen
            } elseif (rename($alt, __DIR__ . '/../media/movies/poster/' . $zielName)) {
                $umbenannt++;
                // let PosterUrl follow if it points to the old path.
                $stmt = pdo()->prepare(
                    'UPDATE films SET poster_url = ? WHERE film_id = ? AND poster_url = ?'
                );
                $neuRel = 'media/movies/poster/' . $zielName;
                $altRel = 'media/movies/poster/film_' . $id . '.' . $ext;
                $stmt->execute([$neuRel, $id, $altRel]);
            }
        }
    }
    printf("Umbenennen fertig: %d Dateien in <film>_original/<film>_placeholder konvertiert.\n", $umbenannt);
    exit(0);
}

if ($filmFilter !== null) {
    $stmtF = pdo()->prepare('SELECT film_id, title, genre FROM films WHERE film_id = ? AND is_active = 1');
    $stmtF->execute([$filmFilter]);
    $res = $stmtF;
} elseif ($alle) {
    $res = pdo()->query('SELECT film_id, title, genre FROM films WHERE is_active = 1 ORDER BY film_id');
} else {
    $res = pdo()->query(
        "SELECT film_id, title, genre FROM films WHERE is_active = 1 AND (poster_url IS NULL OR poster_url = '')
         ORDER BY film_id"
    );
}

$aktualisiert = 0;
$gefunden    = 0;
while ($film = $res->fetch(PDO::FETCH_ASSOC)) {
    $id    = (int)$film['film_id'];
    $titel = (string)$film['title'];
    $genre = (string)($film['genre'] ?? '');
    printf("Film #%d „%s“ … ", $id, $titel);
    usleep(500000);

    // --- Poster: TMDB (falls Key) → Wikipedia → Platzhalter-SVG (Rev. 14) ---
    $posterRel = null;          // relativer lokaler Pfad für Film.PosterUrl
    $tmdbDe = $tmdbEn = null;   // TMDB-Trailer-IDs (nur mit Key)
    if ($apiKey !== '') {
        $tmdb = tmdb_daten($titel, $apiKey);
        if ($tmdb !== null) {
            $tmdbDe = $tmdb['de'];
            $tmdbEn = $tmdb['en'];
            if ($tmdb['poster'] !== '') {
                $posterRel = poster_lokal_speichern($id, $titel, $tmdb['poster']);
            }
        }
    }
    if ($posterRel === null) {
        $wikiUrl = wikipedia_poster_url($titel);
        if ($wikiUrl !== null) {
            $posterRel = poster_lokal_speichern($id, $titel, $wikiUrl);
        }
    }
    if ($posterRel === null) {
        // No original poster found → fallback file per client request:
        // <film>_placeholder.svg (Dateityp SVG).
        $posterRel = platzhalter_anlegen($id, $titel, $genre);
    }

    // --- Trailer: TMDB (falls Key) → YouTube-Suche DE/EN ---
    if ($tmdbDe !== null || $tmdbEn !== null) {
        $trailerDe = $tmdbDe !== null ? 'https://www.youtube.com/watch?v=' . $tmdbDe : null;
        $trailerEn = $tmdbEn !== null ? 'https://www.youtube.com/watch?v=' . $tmdbEn : null;
    } else {
        $yt        = youtube_trailer($titel);
        $trailerDe = $yt['de'] !== null ? 'https://www.youtube.com/watch?v=' . $yt['de'] : null;
        $trailerEn = $yt['en'] !== null ? 'https://www.youtube.com/watch?v=' . $yt['en'] : null;
    }

    if ($posterRel === null && $trailerDe === null && $trailerEn === null) {
        echo "keine verwertbaren Poster/Trailer (Platzhalter bleibt).\n";
        continue;
    }

    // Load existing trailer values; newly found overwrites, otherwise
    // the old value is kept (no deletion by empty fetch).
    $altStmt = pdo()->prepare('SELECT trailer_url, trailer_en_url FROM films WHERE film_id = ?');
    $altStmt->execute([$id]);
    $alt = ($altStmt->fetch(PDO::FETCH_ASSOC) ?: null) ?: ['trailer_url' => '', 'trailer_en_url' => ''];

    $neuDe = $trailerDe ?? (string)($alt['trailer_url'] ?? '');
    $neuEn = $trailerEn ?? (string)($alt['trailer_en_url'] ?? '');

    $stmt = pdo()->prepare(
        'UPDATE films SET poster_url = ?, trailer_url = ?, trailer_en_url = ? WHERE film_id = ?'
    );
    $stmt->execute([$posterRel, $neuDe, $neuEn, $id]);
    $aktualisiert++;
    $gefunden++;
    echo 'OK'
       . ($posterRel !== null ? " Poster→$posterRel" : ' (kein Original-Poster)')
       . ($trailerDe !== null ? ', Trailer DE' : '')
       . ($trailerEn !== null ? ', Trailer EN' : '') . ".\n";
}

printf(
    "Fertig: %d Filme aktualisiert (%d mit neuen Daten). Lokale Poster: media/movies/poster/\n",
    $aktualisiert,
    $gefunden
);
