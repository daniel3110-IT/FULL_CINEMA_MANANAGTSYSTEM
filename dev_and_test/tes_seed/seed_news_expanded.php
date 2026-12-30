<?php

/**
 * CLI: expanded news seed (Rev. 108) — 12 bilingual DE/EN articles.
 * Call: php dev_and_test/tes_seed/seed_news_expanded.php
 * IDEMPOTENT: fixed IDs 6101–6112 (delete → insert). Publication dates are
 * staggered over the last ~3 months; categories: Premiere, Programm, Special,
 * Haus, Technik, Community. Includes summary_de/summary_en/tags (Rev. 107).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php cli/seed_news_expanded.php\n");
}

require __DIR__ . '/../../app/db.php';

try {
    pdo()->query('SELECT 1 AS ok');
} catch (Throwable $t) {
    fwrite(STDERR, 'DB connection failed: ' . $t->getMessage() . "\n");
    exit(1);
}

$pdo = pdo();

/** Publication date: N days ago at the given time. */
function news_when(int $daysAgo, string $time = '10:00'): string
{
    return date('Y-m-d ' . $time . ':00', strtotime("-{$daysAgo} day"));
}

// [ID, category, tags, daysAgo, title_de, summary_de, text_de, title_en, summary_en, text_en]
$news = [
    [6101, 'Premiere', 'avatar,imax,premiere', 45,
        'Premiere: „Avatar: Fire and Ash“ im IMAX',
        'Der dritte Avatar-Film feierte im IMAX-Saal Violett Premiere – mit rotem Teppich, '
            . 'Sektempfang und ausverkauftem Saal.',
        "Am Premierenabend verwandelte sich das CINEHAUS in eine kleine Hollywood-Bühne: "
            . "Roter Teppich im Foyer, Fotoecke und ein Sektempfang (auch alkoholfrei) empfingen "
            . "die Gäste. Der IMAX-Saal Violett war mit über 80 Plätzen restlos ausverkauft.\n\n"
            . "Besonders begehrt waren die Premiere-Complete-Pakete der Luxury Lounges Gold "
            . "und Platin – Lounge-Sitz, Fingerfood und Getränke inklusive. Die Vorab-Vorstellungen "
            . "laufen weiter im Tagesprogramm; Tickets gibt es online und an der Kasse.",
        'Premiere: "Avatar: Fire and Ash" at IMAX',
        'The third Avatar film premiered in IMAX hall Violett – with red carpet, '
            . 'sparkling reception and a sold-out auditorium.',
        "On premiere night CINEHAUS transformed into a small Hollywood stage: red carpet in the "
            . "foyer, photo corner and a sparkling reception (non-alcoholic option included) "
            . "welcomed the guests. IMAX hall Violett with its 80 seats was completely sold out.\n\n"
            . "The Premiere Complete packages of the Luxury Lounges Gold and Platin were especially "
            . "sought after — lounge seat, finger food and drinks included. Preview screenings "
            . "continue in the daily programme; tickets are available online and at the box office."],
    [6102, 'Programm', 'winter,programm,highlights', 75,
        'Winterfilmprogramm: Die Highlights der Saison',
        'Von preisgekrönten Dramen bis zu Family-Highlights – das Winterprogramm im CINEHAUS '
            . 'bietet für jedes Publikum den passenden Film.',
        "Das Winterprogramm ist komplett: Neben den Blockbuster-Starts im IMAX laufen "
            . "preisgekrönte Dramen, Thriller und Familienfilme in unseren neun Sälen. Neu im "
            . "Programm sind die internationale Originalfassungs-Reihe (OV/OmU) und die "
            . "Mittwochs-Überraschung mit Popcorn-Deal.\n\n"
            . "Für Familien lohnen sich die Kinderkino-Vorstellungen am Wochenende um 10:30 Uhr, "
            . "für Seniorinnen und Senioren das Seniorenkino mittwochs um 14 Uhr. Das komplette "
            . "Programm mit allen Spielzeiten finden Sie auf der Programmseite – Tickets am "
            . "besten online sichern.",
        'Winter Film Programme: Season Highlights',
        'From award-winning dramas to family highlights – the CINEHAUS winter programme '
            . 'offers the right film for every audience.',
        "The winter programme is complete: alongside the blockbuster releases in the IMAX, "
            . "award-winning dramas, thrillers and family films run across our nine halls. New in "
            . "the programme: the international original-version series (OV/OmU) and the "
            . "Wednesday Surprise with popcorn deal.\n\n"
            . "For families the kids cinema screenings at weekends 10:30 are worthwhile; for "
            . "seniors the senior cinema on Wednesdays at 14:00. The full programme with all "
            . "showtimes is on the programme page – best to secure tickets online."],
    [6103, 'Special', 'silvester,mitternacht,special', 60,
        'Silvester-Special: Mitternachtsvorstellung',
        'Mit dem Filmklassiker ins neue Jahr: Unsere Mitternachtsvorstellung am 31. Dezember '
            . 'inklusive Gläschen zum Anstoßen.',
        "Zum Jahreswechsel laden wir zur großen Mitternachtsvorstellung in den Saal Rot ein. "
            . "Der Einlass beginnt um 22:30 Uhr, der Film startet um 23:30 Uhr – sodass der "
            . "Abspann perfekt mit dem Feuerwerk zusammenfällt.\n\n"
            . "Jede Besucherin und jeder Besucher erhält ein Gläschen Sekt oder alkoholfreien "
            . "Jahrgangssekt. Karten gibt es ab sofort online und an der Kasse – das Kontingent "
            . "ist begrenzt, frühzeitiges Buchen empfohlen.",
        'New Year’s Eve Special: Midnight Screening',
        'Into the new year with a film classic: our midnight screening on 31 December '
            . 'including a glass to toast.',
        "For the turn of the year we invite you to the big midnight screening in hall Rot. "
            . "Doors open at 22:30, the film starts at 23:30 — so the credits fall perfectly "
            . "in time with the fireworks.\n\n"
            . "Every guest receives a glass of sparkling wine or non-alcoholic sparkling. "
            . "Tickets are available now online and at the box office — the quota is limited, "
            . "early booking recommended."],
    [6104, 'Technik', 'projektor,4k,laser', 90,
        'Neuer 4K-Laserprojektor im Saal Rot',
        'Saal Rot strahlt in neuem Glanz: Der neue 4K-Laserprojektor liefert konstantere '
            . 'Helligkeit und schärfere Kontraste.',
        "Unser Technikteam hat den Saal Rot aufgerüstet: Ein neuer 4K-Laserprojektor ersetzt "
            . "das Vorgängermodell und liefert eine deutlich konstantere Helligkeit über die "
            . "gesamte Leinwandbreite. Besonders bei 3D-Vorstellungen zeigt sich der "
            . "Unterschied – die Bilder wirken spürbar plastischer und ruhiger.\n\n"
            . "Die Umstellung erfolgte innerhalb einer Nacht, sodass kein Spielbetrieb ausfiel. "
            . "Alle bestehenden Buchungen behalten selbstverständlich ihre Gültigkeit. Der Saal "
            . "Rot ist mit 80 Plätzen und 2D/3D-Technik unser zweitgrößter Saal.",
        'New 4K Laser Projector in Hall Rot',
        'Hall Rot shines anew: the new 4K laser projector delivers more constant '
            . 'brightness and sharper contrast.',
        "Our technical team upgraded hall Rot: a new 4K laser projector replaces the previous "
            . "model and delivers clearly more constant brightness across the entire screen "
            . "width. Especially at 3D screenings the difference shows — images appear "
            . "noticeably more vivid and calm.\n\n"
            . "The switch took place within one night, so no screenings were lost. All existing "
            . "bookings remain valid of course. Hall Rot with its 80 seats and 2D/3D technology "
            . "is our second-largest hall."],
    [6105, 'Haus', 'lounge,renovierung,gold', 40,
        'Lounge Gold nach Renovierung wiedereröffnet',
        'Die Luxury Lounge Gold erstrahlt in neuem Design: frische Polster, verbessertes '
            . 'Klima und eine eigene Eingangszone.',
        "Nach dreiwöchiger Renovierung ist die Luxury Lounge Gold wieder geöffnet. Die 25 "
            . "Recliner-Sitze erhielten neue Polster und Bezüge, die Klimaanlage wurde auf "
            . "leiseren Betrieb umgerüstet und ein eigener Eingangsbereich schafft mehr "
            . "Privatsphäre.\n\n"
            . "Der Lounge-Service wurde ebenfalls erweitert: Die komplette Barkarte und "
            . "Fingerfood-Platten werden nun auf Wunsch direkt an den Platz gebracht. Buchungen "
            . "sind wie gewohnt über die Event- und Sondervorstellungen möglich.",
        'Lounge Gold Reopened After Renovation',
        'The Luxury Lounge Gold shines in new design: fresh upholstery, improved climate '
            . 'and a private entrance zone.',
        "After a three-week renovation the Luxury Lounge Gold is open again. The 25 recliner "
            . "seats received new upholstery and covers, the air conditioning was converted to "
            . "quieter operation and a separate entrance area creates more privacy.\n\n"
            . "The lounge service was extended as well: the full bar menu and finger food "
            . "platters are now brought directly to your seat on request. Bookings continue as "
            . "usual via the event and special screenings."],
    [6106, 'Community', 'schule,workshop,kinder', 30,
        'Kino-Workshop für Schulklassen gestartet',
        'Neues Bildungsangebot: Schulklassen erleben hinter den Kulissen, wie ein Kino '
            . 'technisch und organisatorisch funktioniert.',
        "Ab sofort bieten wir einen Kino-Workshop für Schulklassen der Jahrgangsstufen 5 bis 10 "
            . "an. In 90 Minuten erkunden die Schülerinnen und Schüler Projektionsraum, Tontechnik "
            . "und die Organisation des Kassenbetriebs – inklusive Fragerunde mit unserem "
            . "Technikteam.\n\n"
            . "Der Workshop findet dienstags und donnerstags vormittags statt und lässt sich "
            . "ideal mit einer Vormittagsvorstellung kombinieren. Termine gibt es über das "
            . "Kontaktformular oder telefonisch; die Teilnahme ist für angemeldete Schulklassen "
            . "kostenlos.",
        'Cinema Workshop for School Classes Launched',
        'New educational offer: school classes experience behind the scenes how a cinema '
            . 'works technically and organisationally.',
        "From now on we offer a cinema workshop for school classes of grades 5 to 10. In 90 "
            . "minutes the students explore the projection room, sound technology and the "
            . "organisation of box office operations — including a Q&A with our technical team.\n\n"
            . "The workshop takes place Tuesday and Thursday mornings and combines ideally "
            . "with a morning screening. Dates via the contact form or by phone; participation "
            . "is free for registered school classes."],
    [6107, 'Programm', 'valentin,februar,romantik', 14,
        'Februar-Highlights: Valentins-Specials',
        'Der Februar steht im Zeichen der Romantik: Valentins-Specials mit Pärchensitzen, '
            . 'Lounge-Paketen und Filmklassikern.',
        "Pünktlich zum Valentinstag schnüren wir ein romantisches Paket: Pärchensitze in den "
            . "Komfortreihen, der Klassiker „Sternenstaub“ und ein Sekt-Empfang für alle "
            . "Verliebten. Die Luxury Lounges Gold und Platin bieten zusätzlich ein "
            . "Valentins-Menü mit Fingerfood und Dessert.\n\n"
            . "Für Alleinstehende gibt es am selben Abend die Anti-Valentins-Vorstellung mit "
            . "Kult-Komödie. Alle Valentins-Termine finden Sie auf der Specials-Seite – die "
            . "Pärchensitze sind erfahrungsgemäß schnell vergriffen.",
        'February Highlights: Valentine’s Specials',
        'February is all about romance: Valentine’s specials with couple seats, '
            . 'lounge packages and film classics.',
        "Just in time for Valentine's Day we put together a romantic package: couple seats in "
            . "the comfort rows, the classic \"Stardust\" and a sparkling reception for all "
            . "lovers. The Luxury Lounges Gold and Platin additionally offer a Valentine's menu "
            . "with finger food and dessert.\n\n"
            . "For singles there is the anti-Valentine screening with a cult comedy on the same "
            . "evening. All Valentine dates are on the Specials page — couple seats sell out "
            . "fast as experience shows."],
    [6108, 'Special', 'cineclub,directors-cut,exklusiv', 10,
        'CineClub-Exklusiv: Director’s Cut Night',
        'Nur für Mitglieder: Die Director’s Cut Night zeigt einen Film in der Langfassung – '
            . 'mit Einführung und exklusiven Einblicken.',
        "Am Monatsende laden wir alle CineClub-Mitglieder zur exklusiven Director’s Cut Night "
            . "ein: Gezeigt wird die Langfassung eines Publikumslieblings, die sonst nie im Kino "
            . "zu sehen ist. Vor dem Film gibt es eine kurze Einführung zur "
            . "Entstehungsgeschichte.\n\n"
            . "Der Eintritt ist für Mitglieder kostenlos – solange der Vorrat reicht. Plätze "
            . "können ab sofort über die Mitgliederseite reserviert werden. Begleitpersonen "
            . "zahlen den regulären Mitgliederpreis.",
        'CineClub Exclusive: Director’s Cut Night',
        'Members only: the Director’s Cut Night shows a film in its long version – '
            . 'with introduction and exclusive insights.',
        "At the end of the month we invite all CineClub members to the exclusive Director's Cut "
            . "Night: we screen the long version of an audience favourite never shown in "
            . "cinemas before. Before the film there is a short introduction about its "
            . "production history.\n\n"
            . "Admission is free for members — while seats last. Seats can be reserved via the "
            . "member page from now on. Companions pay the regular member price."],
    [6109, 'Technik', 'dolby,atmos,sound', 5,
        'Dolby-Atmos-Upgrade abgeschlossen',
        'Der Ton wird räumlich: Die großen Säle sind jetzt mit Dolby-Atmos-Deckenlautsprechern '
            . 'ausgestattet.',
        "Das Technikteam hat das Dolby-Atmos-Upgrade abgeschlossen: Die großen Säle Rot, Blau "
            . "und der IMAX-Saal Violett verfügen jetzt über Deckenlautsprecher, die den Klang "
            . "von allen Seiten und von oben erlebbar machen. Filme mit Atmos-Mix profitieren "
            . "besonders.\n\n"
            . "Die Lautstärke bleibt wie gewohnt auf Kinonorm kalibriert. Für Gäste mit "
            . "Hörgeräten stehen weiterhin induktive Höranlagen bereit. Der neue Sound ist ab "
            . "sofort in allen Atmos-fähigen Vorstellungen erlebbar.",
        'Dolby Atmos Upgrade Completed',
        'Sound turns spatial: the large halls are now equipped with Dolby Atmos ceiling speakers.',
        "The technical team completed the Dolby Atmos upgrade: the large halls Rot, Blau and the "
            . "IMAX hall Violett now feature ceiling speakers that make sound tangible from all "
            . "sides and from above. Films with an Atmos mix benefit especially.\n\n"
            . "The volume remains calibrated to cinema standards as usual. Induction loops remain "
            . "available for guests with hearing aids. The new sound can be experienced in all "
            . "Atmos-capable screenings from now on."],
    [6110, 'Haus', 'gastronomie,menu,konzept', 8,
        'Neue gastronomische Konzepte vorgestellt',
        'Mehr Auswahl, mehr Genuss: Die Kinotheken und die Bar präsentieren erweiterte '
            . 'Speisekarten und neue Menüs.',
        "Unsere gastronomischen Konzepte wurden überarbeitet: Die Kinotheke bietet jetzt über "
            . "60 Artikel von Popcorn in drei Sorten bis zu veganen Mini-Wraps. Neu sind die "
            . "Menüs Kino-Menü Solo, Duo und Family, die Popcorn und Getränke zum Vorteilspreis "
            . "bündeln.\n\n"
            . "Die Bar erweitert das Angebot um sechs neue Cocktails und alkoholfreie "
            . "Alternativen. Alle Allergene sind auf der Karte gekennzeichnet; vegetarische und "
            . "vegane Optionen mit eigenen Symbolen. Snacks können weiterhin über den "
            . "Kombi-Builder vorbestellt werden.",
        'New Gastronomic Concepts Presented',
        'More choice, more enjoyment: the cinema counters and the bar present extended menus.',
        "Our gastronomic concepts were revised: the cinema counters now offer over 60 items from "
            . "popcorn in three flavours to vegan mini wraps. New are the Solo, Duo and Family "
            . "menus bundling popcorn and drinks at a discount.\n\n"
            . "The bar extends the range with six new cocktails and non-alcoholic alternatives. "
            . "All allergens are marked on the menu; vegetarian and vegan options with their own "
            . "symbols. Snacks can still be pre-ordered via the combo builder."],
    [6111, 'Premiere', 'spiderman,marvel,premiere', 3,
        '„Spider-Man: Brand New Day“ – Deutschlandpremiere',
        'Marvel-Fans aufgepasst: Die Deutschlandpremiere des neuen Spider-Man-Films steigt in '
            . 'unserem IMAX-Saal.',
        "Das Warten hat ein Ende: „Spider-Man: Brand New Day“ feiert seine Deutschlandpremiere "
            . "in unserem IMAX-Saal Violett. Erwartet wird ein volles Haus – der Vorverkauf für "
            . "Mitglieder hat bereits begonnen, der freie Verkauf startet zwei Tage später.\n\n"
            . "Für Premierenbesucher gibt es ein limitiertes Fan-Paket: Popcorn in der großen "
            . "Box, Getränk und ein Sammelposter – solange der Vorrat reicht.",
        '"Spider-Man: Brand New Day" – German Premiere',
        'Marvel fans listen up: the German premiere of the new Spider-Man film takes place '
            . 'in our IMAX hall.',
        "The wait is over: \"Spider-Man: Brand New Day\" celebrates its German premiere in our "
            . "IMAX hall Violett. A full house is expected — pre-sale for members has started, "
            . "public sale begins two days later.\n\n"
            . "Premiere guests get a limited fan package: popcorn in the large box, a drink and "
            . "a collector's poster — while stocks last."],
    [6112, 'Community', 'tour,backstage,community', 1,
        'Behind-the-Couch: Tour durch unser Kino',
        'Exklusive Führung hinter die Kulissen des CINEHAUS – von der Projektion bis zu den '
            . 'Luxury Lounges.',
        "Unsere neue Community-Tour „Behind-the-Couch“ öffnet Türen, die sonst geschlossen "
            . "bleiben: die Projektionsräume mit den 4K-Laserprojektoren, die Sound-Anlage im "
            . "IMAX und die gemütlichen Luxury Lounges. Entstanden ist die Idee aus einem "
            . "Community-Wunsch.\n\n"
            . "Die Tour dauert etwa 90 Minuten und findet einmal im Monat statt. Tickets gibt es "
            . "für 5 Euro an der Kasse, CineClub-Mitglieder zahlen nur 3 Euro. Die Gruppengröße "
            . "ist auf 12 Personen begrenzt.",
        'Behind-the-Couch: Tour Through Our Cinema',
        'Exclusive behind-the-scenes tour of CINEHAUS — from projection to the luxury lounges.',
        "Our new community tour \"Behind-the-Couch\" opens doors that usually stay closed: the "
            . "projection rooms with the 4K laser projectors, the sound system in the IMAX and "
            . "the cosy luxury lounges. The idea came from a community request.\n\n"
            . "The tour takes about 90 minutes and takes place once a month. Tickets cost EUR 5 "
            . "at the box office, CineClub members pay only EUR 3. Group size is limited to "
            . "12 people."],
];

$pdo->beginTransaction();
try {
    $pdo->exec('DELETE FROM news WHERE id BETWEEN 6101 AND 6112');
    $ins = $pdo->prepare(
        'INSERT INTO news (id, category, tags, title_de, summary_de, text_de, title_en, summary_en, text_en,
                           published_at, valid_until, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, 1)'
    );
    foreach ($news as [$id, $category, $tags, $daysAgo, $tDe, $sDe, $xDe, $tEn, $sEn, $xEn]) {
        $ins->execute([$id, $category, $tags, $tDe, $sDe, $xDe, $tEn, $sEn, $xEn, news_when($daysAgo)]);
    }
    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'seed_news_expanded: insert failed: ' . $e->getMessage() . "\n"
        . "Hint: Rev. 107 summary/tags columns missing? -> sudo mariadb -u root < app/sql/cinehausdb.sql\n");
    exit(1);
}

$count = (int)$pdo->query('SELECT COUNT(*) FROM news WHERE id BETWEEN 6101 AND 6112')->fetchColumn();
$gaps = (int)$pdo->query(
    "SELECT COUNT(*) FROM news WHERE id BETWEEN 6101 AND 6112
      AND (title_de = '' OR title_en IS NULL OR title_en = '' OR text_de = '' OR text_en IS NULL OR text_en = '')"
)->fetchColumn();
$cats = $pdo->query(
    'SELECT category, COUNT(*) AS n FROM news WHERE id BETWEEN 6101 AND 6112 GROUP BY category ORDER BY category'
)->fetchAll(PDO::FETCH_KEY_PAIR);

echo "news articles seeded (IDs 6101-6112): {$count}\n";
echo "rows with missing DE/EN field: {$gaps} (must be 0)\n";
$parts = [];
foreach ($cats as $cat => $n) { $parts[] = $cat . '=' . $n; }
echo "categories: " . implode(', ', $parts) . "\n";
echo "\n--- seed_news_expanded completed ---\n";
