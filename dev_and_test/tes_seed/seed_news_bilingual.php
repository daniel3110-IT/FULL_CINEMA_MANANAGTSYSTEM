<?php

/**
 * CLI: Bilingual cinema news seed (Rev. 107) — 10 realistic DE/EN articles.
 *
 * Aufruf:  php dev_and_test/tes_seed/seed_news_bilingual.php
 *
 * ID range 6101–6110 (idempotent: rebuilt on each run). Every entry ships full
 * German (de) + English (en) title, summary, body text and tags. The public
 * news page and the localized RSS feed (?seite=news_rss&lang=en) serve the
 * matching language.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php cli/seed_news_bilingual.php\n");
}

require __DIR__ . '/../../app/db.php';

// Detect the Rev. 107 summary/tags columns; best-effort guarded ALTER when the
// account holds DDL rights, otherwise degrade to the legacy column set.
$cols = [];
try {
    $cols = pdo()->query('SHOW COLUMNS FROM news')->fetchAll(PDO::FETCH_COLUMN, 0);
} catch (Throwable) {
    $cols = [];
}
$hasSummary = in_array('summary_de', $cols, true) && in_array('summary_en', $cols, true);
$hasTags    = in_array('tags', $cols, true);

if (!$hasSummary || !$hasTags) {
    try {
        if (!$hasSummary) {
            pdo()->exec('ALTER TABLE news ADD COLUMN summary_de varchar(300) DEFAULT NULL AFTER text_de');
            pdo()->exec('ALTER TABLE news ADD COLUMN summary_en varchar(300) DEFAULT NULL AFTER text_en');
            $hasSummary = true;
        }
        if (!$hasTags) {
            pdo()->exec('ALTER TABLE news ADD COLUMN tags varchar(255) DEFAULT NULL AFTER category');
            $hasTags = true;
        }
    } catch (Throwable) {
        // No DDL rights — re-read what actually exists.
        try {
            $cols = pdo()->query('SHOW COLUMNS FROM news')->fetchAll(PDO::FETCH_COLUMN, 0);
            $hasSummary = in_array('summary_de', $cols, true) && in_array('summary_en', $cols, true);
            $hasTags    = in_array('tags', $cols, true);
        } catch (Throwable) {
            // ignore — legacy fallback below
        }
    }
}

// Idempotent: clear the seed band first.
pdo()->query('DELETE FROM news WHERE id BETWEEN 6101 AND 6110');

/** Relative past datetime helper. */
function news_biling_zeit(int $tageZurueck, string $zeit = '09:00'): string
{
    return date('Y-m-d ' . $zeit, strtotime("-{$tageZurueck} day"));
}

// [id, category, daysBack, title_de, text_de, title_en, text_en, summary_de, summary_en, tags]
$eintraege = [
    [6101, 'Haus', 1,
        'Neue 4K-Laserprojektoren & Dolby Atmos in allen Sälen',
        'Wir haben aufgerüstet: Alle großen Säle zeigen jetzt gestochen scharfe 4K-Laserprojektion '
        . 'mit HDR-Kontrast, und in den Sälen Rot und Violett zieht Dolby Atmos mit 7.1.4-Sound ein. '
        . 'Freut euch auf hellere Bilder, tiefere Schwarztöne und Kino-Sound, der euch mitten ins '
        . 'Geschehen wirft.',
        'New 4K laser projectors & Dolby Atmos in every hall',
        'We have upgraded: all main auditoriums now screen razor-sharp 4K laser projection with HDR '
        . 'contrast, and Dolby Atmos with 7.1.4 surround lands in the Rot and Violett halls. Expect '
        . 'brighter images, deeper blacks and cinema sound that drops you right into the action.',
        '4K-Laserprojektion mit HDR und Dolby Atmos 7.1.4 – das Kinoerlebnis wird aufgewertet.',
        '4K laser projection with HDR and Dolby Atmos 7.1.4 – the cinema experience gets an upgrade.',
        'Technik,4K Laser,Dolby Atmos'],

    [6102, 'Programm', 2,
        'Late-Night Cult Classics – jeden Freitag nach Mitternacht',
        'Jeden Freitag ab 23:30 Uhr rollen unsere Lieblings-Kultfilme über die Leinwand – von schrägen '
        . '80er-Klassikern bis zu modernen Midnight-Movies. Kommt in bequemer Kleidung, es darf gelacht, '
        . 'gejubelt und mitzitiert werden.',
        'Late-Night Cult Classics – every Friday after midnight',
        'Every Friday from 11:30 pm our favourite cult films hit the big screen – from quirky 80s '
        . 'classics to modern midnight movies. Come in comfy clothes; laughing, cheering and quoting '
        . 'along is encouraged.',
        'Freitags nach Mitternacht: Kultfilme zum Mitfeiern und Mit-Zitieren.',
        'Friday after midnight: cult films to celebrate and quote along with.',
        'Cult,Spätvorstellung,Klassiker'],

    [6103, 'Programm', 4,
        'Familien-Sonntage: Kinderkino zum kleinen Preis',
        'Jeden Sonntag um 11:00 Uhr laden wir zur Familien-Matinee ein – kindgerechte Filme, entspanntes '
        . 'Licht und Snack-Pakete zum Familienpreis. Die Kleinsten bekommen ein Malbuch am Einlass.',
        'Family Sundays: kids matinees at a fair price',
        'Every Sunday at 11:00 am we invite you to the family matinee – age-appropriate films, relaxed '
        . 'lighting and snack packages at a family price. The little ones get a colouring book at the door.',
        'Sonntags um 11 Uhr: Kinderkino mit Snack-Paket und Malbuch am Einlass.',
        'Sundays at 11 am: kids cinema with a snack pack and colouring book at the door.',
        'Familie,Kinderkino,Sonntag'],
    [6104, 'Gastronomie', 6,
        'Gourmet-Nachos & Trüffel-Popcorn: neue Menüs gestartet',
        'Unsere Concessions bekommen ein Upgrade: Ab sofort gibt es Gourmet-Nachos mit hausgemachter '
        . 'Käse-Salsa, Trüffel-Popcorn und ein neues Cinema-Menü mit Slushie. Alle neuen Menüs sind im '
        . 'Kombi-Builder und an der Theke erhältlich.',
        'Gourmet nachos & truffle popcorn: new menus launched',
        'Our concessions get an upgrade: gourmet nachos with house-made cheese salsa, truffle popcorn '
        . 'and a new cinema menu with a slushie are available now. All new menus are offered in the '
        . 'combo builder and at the counter.',
        'Neue Gourmet-Nachos, Trüffel-Popcorn und ein Cinema-Menü mit Slushie.',
        'New gourmet nachos, truffle popcorn and a cinema menu with a slushie.',
        'Menü,Nachos,Popcorn,Gourmet'],

    [6105, 'specials', 8,
        'Sneak Preview Nights: Der Film bleibt bis zum Start geheim',
        'Jeden zweiten Mittwoch heißt es wieder: Vorhang auf für einen Film, den ihr vorher nicht kennt. '
        . 'Die Sneak Preview startet um 20:30 Uhr – das Ticket kostet nur 6,50 € inklusive Popcorn. '
        . 'Verratet nichts, das ist Teil des Spiels!',
        'Sneak preview nights: the film stays secret until showtime',
        'Every second Wednesday it is that time again: curtain up for a film you do not know in advance. '
        . 'The sneak preview starts at 8:30 pm – the ticket is just €6.50 including popcorn. Do not spoil '
        . 'it, that is part of the game!',
        'Mittwochs um 20:30 Uhr: Überraschungsfilm für 6,50 € inklusive Popcorn.',
        'Wednesdays at 8:30 pm: a surprise film for €6.50 including popcorn.',
        'Sneak,Überraschung,Preview'],

    [6106, 'specials', 10,
        'Open-Air-Sommerkino & Special Events unter freiem Himmel',
        'In der warmen Jahreszeit öffnen wir unsere Dachterrasse für das Open-Air-Kino – Liegestühle, '
        . 'Kopfhörer und laue Abendluft inklusive. Zusätzlich planen wir Special-Event-Screenings mit '
        . 'Live-Musik und Themenabenden; Termine folgen im Programm.',
        'Open-air summer cinema & special events under the stars',
        'In the warm season we open our rooftop terrace for open-air cinema – deck chairs, headphones '
        . 'and mild evening air included. We are also planning special event screenings with live music '
        . 'and themed nights; dates follow in the programme.',
        'Dachterrasse, Liegestühle und Open-Air-Kino – plus Special Events mit Live-Musik.',
        'Rooftop terrace, deck chairs and open-air cinema – plus special events with live music.',
        'OpenAir,Event,Sommerkino'],

    [6107, 'specials', 13,
        'Studenten-Dienstag & neue CineClub-Vorteile',
        'Am Dienstag gibt es mit gültigem Studierenden- oder Azubi-Ausweis 20 % auf alle Standard-Tickets. '
        . 'Und unser CineClub belohnt treue Gäste: Ab sofort gibt es Punkte für jedes Ticket und jeden '
        . 'Snack – einlösbar für Freitickets und Gratis-Popcorn.',
        'Student Tuesday & new CineClub perks',
        'On Tuesdays, valid student or trainee ID gets 20 % off all standard tickets. And our CineClub '
        . 'rewards loyal guests: from now on you earn points for every ticket and every snack – redeemable '
        . 'for free tickets and free popcorn.',
        'Dienstags 20 % Studentenrabatt und CineClub-Punkte für Tickets und Snacks.',
        'Tuesdays 20 % student discount and CineClub points for tickets and snacks.',
        'Studenten,Treueprogramm,Rabatt'],

    [6108, 'Programm', 16,
        'Originalversion-Festival: Filme in OV & OmU',
        'Eine Woche lang stehen internationale Filme in Originalfassung (OV) und mit deutschen Untertiteln '
        . '(OmU) im Mittelpunkt. Von japanischem Anime bis zum französischen Drama – entdeckt Kino in seiner '
        . 'Originalsprache mit englischen und deutschen Untertiteln.',
        'Original version festival: films in OV & OmU',
        'For one week international films take centre stage in their original version (OV) and with German '
        . 'subtitles (OmU). From Japanese anime to French drama – discover cinema in its original language '
        . 'with English and German subtitles.',
        'Eine Woche internationale Filme in Originalfassung und mit Untertiteln.',
        'One week of international films in their original version with subtitles.',
        'OV,OmU,Festival,Originalversion'],

    [6109, 'Haus', 20,
        'VIP-Recliner-Lounge eröffnet: Kino wie im Wohnzimmer',
        'Die neue VIP-Recliner-Lounge ist da: extra breite Liegesessel, Beinfreiheit satt, Tisch-Service '
        . 'direkt an den Platz und ein eigener Eingang. Perfekt für Date-Night, Geburtstage oder einfach '
        . 'den ganz besonderen Filmabend.',
        'VIP recliner lounge opens: cinema like your living room',
        'The new VIP recliner lounge is here: extra-wide recliner seats, plenty of legroom, table service '
        . 'right to your seat and a private entrance. Perfect for date night, birthdays or simply a very '
        . 'special movie evening.',
        'Neue VIP-Lounge mit breiten Liegesesseln, Tisch-Service und eigenem Eingang.',
        'New VIP lounge with wide recliners, table service and a private entrance.',
        'VIP,Lounge,Recliner'],

    [6110, 'specials', 25,
        'Geschenk-Gutscheine zu den Feiertagen – mit Bonus',
        'Verschenkt Kino! Zu den Feiertagen gibt es unsere Geschenk-Gutscheine mit 10 % Bonus obendrauf – '
        . 'als Betrags- oder Prozentgutschein, digital oder als hübsche Karte. Perfekt als Last-Minute-'
        . 'Geschenk für Filmfans.',
        'Holiday gift vouchers – with a bonus',
        'Give the gift of cinema! For the holidays our gift vouchers come with a 10 % bonus on top – as a '
        . 'value or percentage voucher, digital or as a nice card. The perfect last-minute gift for film fans.',
        'Geschenk-Gutscheine mit 10 % Bonus – digital oder als Karte.',
        'Gift vouchers with a 10 % bonus – digital or as a card.',
        'Gutschein,Feiertage,Geschenk'],
];

// Dynamic column set depending on the detected Rev. 107 columns.
$spalten = ['id', 'category', 'title_de', 'text_de', 'title_en', 'text_en',
            'published_at', 'valid_until', 'is_active'];
if ($hasTags) {
    $spalten[] = 'tags';
}
if ($hasSummary) {
    $spalten[] = 'summary_de';
    $spalten[] = 'summary_en';
}
$insert = 'INSERT INTO news (' . implode(', ', $spalten) . ') VALUES ('
    . implode(', ', array_fill(0, count($spalten), '?')) . ')';
$stmt = pdo()->prepare($insert);

foreach ($eintraege as $e) {
    [$id, $kat, $tage, $tDe, $xDe, $tEn, $xEn, $sDe, $sEn, $tags] = $e;
    $werte = [$id, $kat, $tDe, $xDe, $tEn, $xEn, news_biling_zeit($tage), null, 1];
    if ($hasTags) {
        $werte[] = $tags;
    }
    if ($hasSummary) {
        $werte[] = $sDe;
        $werte[] = $sEn;
    }
    $stmt->execute($werte);
}

printf("10 bilingual news articles seeded (ID 6101-6110): DE + EN titles, summaries, body and tags.\n");
printf("Public: index.php?seite=news · RSS: index.php?seite=news_rss&lang=en\n");



