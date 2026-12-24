<?php

/**
 * seed_massive module: customers & members (Rev. 71).
 *
 * ID band 50000–79999 · deterministic (mt_srand(71)) · chunked INSERT IGNORE
 * (≤500 rows per statement → fast + low memory) · progress line every 1,000.
 */

declare(strict_types=1);

const SEED_MASSIVE_CUSTOMERS_BASE = 50000;
const SEED_MASSIVE_CHUNK = 500;

/**
 * Insert $target customer accounts (band 50000+). Returns the inserted count.
 */
function seed_massive_customers(PDO $pdo, int $target, bool $dryRun): int
{
    if ($dryRun) {
        echo '[seed_massive] customers: planned ' . $target
            . ' (band 50000–' . (SEED_MASSIVE_CUSTOMERS_BASE + $target - 1) . ")\n";
        return $target;
    }
    $vornamen = ['Anna', 'Ben', 'Clara', 'David', 'Elena', 'Felix', 'Greta',
                 'Hannes', 'Ida', 'Jonas', 'Katrin', 'Lukas', 'Mara', 'Nils',
                 'Olga', 'Paul', 'Quirin', 'Rosa', 'Sven', 'Tina'];
    $nachnamen = ['Albrecht', 'Berger', 'Cvitan', 'Diehl', 'Ebert', 'Fuchs',
                  'Graf', 'Huber', 'Ivanov', 'Jansky', 'Klein', 'Lindner',
                  'Maier', 'Novak', 'Otto', 'Peters', 'Richter', 'Seidel',
                  'Torres', 'Vogel'];
    $hash = passwort_hashen('Kunde#2026x');
    $start = microtime(true);
    $done = 0;
    $batch = [];
    $params = [];

    for ($i = 0; $i < $target; $i++) {
        $id = SEED_MASSIVE_CUSTOMERS_BASE + $i;
        $name = $vornamen[mt_rand(0, count($vornamen) - 1)] . ' '
            . $nachnamen[mt_rand(0, count($nachnamen) - 1)];
        $email = 'kunde' . $id . '@example.org';
        $batch[] = '(?,?,?,?,?,?)';
        array_push($params, $id, $email, $name, $hash, 'kunde', 1);
        if (count($batch) === SEED_MASSIVE_CHUNK) {
            $done += seed_massive_flush($pdo, $batch, $params);
            $batch = [];
            $params = [];
            if ($done % 1000 === 0) {
                $eta = (int)round((microtime(true) - $start) / max(1, $done) * ($target - $done));
                echo '[seed_massive] customers ' . $done . '/' . $target
                    . ' (ETA ' . sprintf('%02d:%02d', intdiv($eta, 60), $eta % 60) . ")\n";
            }
        }
    }
    if ($batch !== []) {
        $done += seed_massive_flush($pdo, $batch, $params);
    }

    // Deterministic tier distribution: bronze 55 % / silver 25 % / gold 15 % / platinum 5 %.
    $max = SEED_MASSIVE_CUSTOMERS_BASE + $target - 1;
    try {
        $pdo->exec("UPDATE Benutzer SET LoyaltyTier = 'bronze'
                     WHERE ID_Benutzer BETWEEN 50000 AND $max AND MOD(ID_Benutzer - 50000, 20) < 11");
        $pdo->exec("UPDATE Benutzer SET LoyaltyTier = 'silver'
                     WHERE ID_Benutzer BETWEEN 50000 AND $max AND MOD(ID_Benutzer - 50000, 20) BETWEEN 11 AND 15");
        $pdo->exec("UPDATE Benutzer SET LoyaltyTier = 'gold'
                     WHERE ID_Benutzer BETWEEN 50000 AND $max AND MOD(ID_Benutzer - 50000, 20) BETWEEN 16 AND 18");
        $pdo->exec("UPDATE Benutzer SET LoyaltyTier = 'platinum'
                     WHERE ID_Benutzer BETWEEN 50000 AND $max AND MOD(ID_Benutzer - 50000, 20) = 19");
        $pdo->exec("UPDATE Benutzer SET TreuePunkteGuthaben = MOD(ID_Benutzer, 50) * 100
                     WHERE ID_Benutzer BETWEEN 50000 AND $max");
    } catch (Throwable) {
        echo "[seed_massive] customers: extended columns missing — tier update skipped\n";
    }
    return $done;
}

/**
 * Execute one batched INSERT IGNORE into Benutzer. Returns the batch size.
 *
 * @param list<string> $placeholders
 * @param list<mixed>  $params
 */
function seed_massive_flush(PDO $pdo, array $placeholders, array $params): int
{
    $sql = 'INSERT IGNORE INTO Benutzer (ID_Benutzer, Email, Name, PassHash, Rolle, Aktiv)'
        . ' VALUES ' . implode(',', $placeholders);
    $pdo->prepare($sql)->execute($params);
    return count($placeholders);
}
