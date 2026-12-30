<?php

/**
 * seed_massive module: movie & franchise catalog (Rev. 71).
 *
 * 18 franchise films (IDs 90000–90017): The Hobbit (3), Harry Potter (8),
 * Dune (2), Avatar (2), The Lord of the Rings (3). KDM rows with a
 * green/amber/red validity mix for the Cinema Control traffic lights.
 */

declare(strict_types=1);

const SEED_MASSIVE_FILM_BASE = 90000;

/**
 * Insert the franchise catalog + KDM rows. Returns the film count.
 */
function seed_massive_catalog(PDO $pdo, bool $dryRun): int
{
    $filme = [
        ['The Hobbit: An Unexpected Journey', 'Der Hobbit: Eine unerwartete Reise', 2012, '169', 'Fantasy'],
        ['The Hobbit: The Desolation of Smaug', 'Der Hobbit: Smaugs Einöde', 2013, '161', 'Fantasy'],
        ['The Hobbit: The Battle of the Five Armies', 'Der Hobbit: Die Schlacht der fünf Heere', 2014, '144', 'Fantasy'],
        ["Harry Potter and the Philosopher's Stone", 'Harry Potter und der Stein der Weisen', 2001, '152', 'Fantasy'],
        ['Harry Potter and the Chamber of Secrets', 'Harry Potter und die Kammer des Schreckens', 2002, '161', 'Fantasy'],
        ['Harry Potter and the Prisoner of Azkaban', 'Harry Potter und der Gefangene von Askaban', 2004, '142', 'Fantasy'],
        ['Harry Potter and the Goblet of Fire', 'Harry Potter und der Feuerkelch', 2005, '157', 'Fantasy'],
        ['Harry Potter and the Order of the Phoenix', 'Harry Potter und der Orden des Phönix', 2007, '138', 'Fantasy'],
        ['Harry Potter and the Half-Blood Prince', 'Harry Potter und der Halbblutprinz', 2009, '153', 'Fantasy'],
        ['Harry Potter and the Deathly Hallows – Part 1', 'Harry Potter und die Heiligtümer des Todes – Teil 1', 2010, '146', 'Fantasy'],
        ['Harry Potter and the Deathly Hallows – Part 2', 'Harry Potter und die Heiligtümer des Todes – Teil 2', 2011, '130', 'Fantasy'],
        ['Dune', 'Dune', 2021, '155', 'Sci-Fi'],
        ['Dune: Part Two', 'Dune: Part Two', 2024, '166', 'Sci-Fi'],
        ['Avatar', 'Avatar – Aufbruch nach Pandora', 2009, '162', 'Sci-Fi'],
        ['Avatar: The Way of Water', 'Avatar: The Way of Water', 2022, '192', 'Sci-Fi'],
        ['The Lord of the Rings: The Fellowship of the Ring', 'Der Herr der Ringe: Die Gefährten', 2001, '178', 'Fantasy'],
        ['The Lord of the Rings: The Two Towers', 'Der Herr der Ringe: Die zwei Türme', 2002, '179', 'Fantasy'],
        ['The Lord of the Rings: The Return of the King', 'Der Herr der Ringe: Die Rückkehr des Königs', 2003, '201', 'Fantasy'],
    ];
    if ($dryRun) {
        echo '[seed_massive] catalog: planned ' . count($filme)
            . ' films + ' . count($filme) . " KDM rows (band 90000+)\n";
        return count($filme);
    }
    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO films
          (film_id, title, title_en, genre, age_rating, duration, price, loge_price,
           is_active, description, description_en, format, language, premiere_date)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    foreach ($filme as $i => $f) {
        $stmt->execute([
            SEED_MASSIVE_FILM_BASE + $i, $f[0], $f[1], $f[4], 12, $f[3],
            12.50, 16.00, 1,
            'CINEHAUS Franchise-Katalog (Rev. 71 Seed).',
            'CINEHAUS franchise catalog (Rev. 71 seed).',
            '2D', 'DE', $f[2] . '-01-15',
        ]);
    }

    // KDM traffic-light mix: +30d (green) mostly, +7d (amber) every 5th, -1d (red) every 7th.
    try {
        $kdm = $pdo->prepare(
            'INSERT IGNORE INTO kdm_keys (id, film_id, hall_id, valid_from, valid_until, status)
             VALUES (?,?,?,NOW(),?,?)'
        );
        foreach ($filme as $i => $f) {
            $bis = $i % 7 === 0 ? '-1 day'
                : ($i % 5 === 0 ? '+7 days' : '+30 days');
            $kdm->execute([
                SEED_MASSIVE_FILM_BASE + $i,
                SEED_MASSIVE_FILM_BASE + $i,
                ($i % 7) + 1,
                date('Y-m-d H:i:s', strtotime($bis)),
                $i % 7 === 0 ? 'abgelaufen' : 'aktiv',
            ]);
        }
    } catch (Throwable) {
        echo "[seed_massive] catalog: KDM table missing — KDM rows skipped\n";
    }
    return count($filme);
}
