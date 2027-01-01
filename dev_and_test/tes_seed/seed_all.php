<?php

/**
 * CLI: runs ALL seeders in the correct order (Rev. 30, client order:
 * "all test data in ONE command").
 *
 * Call:  php dev_and_test/tes_seed/seed_all.php [--ohne=NAME,NAME]
 *
 * Order:
 *   1) seed_test_data.php  – test users (argon2id hashes), bookings, vouchers,
 *                            guest book, login/audit demos
 *                            (IDs: users 100–105, bookings 9001–9099, …)
 *   2) seed_demo_data.php  – 150 dashboard records (users 201–220, …)
 *   3) seed_news.php       – demo news 6001–6007 (table exists since Rev. 30
 *                            via cinehausdb.sql – no separate migration anymore)
 *   4) seed_films.php      – catalog expansion (premieres + international films)
 *   5) import_knowledge.php   – knowledge base MD files → WikiArtikel (idempotent)
 *
 * Each seeder runs in its OWN PHP process (passthru): the seed scripts use
 * plain require() on db.php, so including several of them in one process
 * would redeclare functions. A failing seeder aborts the chain.
 *
 * Optional extras (run separately, documented in AGENT.md):
 *   php dev_and_test/tes_seed/seed_sim_test_data.php [--benutzer=N]  – Rev. 24/27 simulations
 *   php dev_and_test/tes_seed/seed_mgmt.php <email> <password>       – official mgmt account
 *
 * NOTE: app/sql/cinehausdb.sql already contains ALL STATIC test data (schema,
 * films, halls, seats, snacks, bar, specials, config, news, guest book).
 * This script adds the account-based/dynamic test data on top.
 *
 * SQL-only-Alternative (Rev. 31): Ohne PHP-CLI lassen sich dieselben Konten/
 * Bulk data is loaded via SQL only – app/sql/00_setup_db_and_users.sql
 * (DB + Benutzer cinehaus_app) + cinehausdb.sql + database/seeds/dev_test/sql/01_seed_accounts.sql +
 * 02_seed_bulk.sql (Details: GUIDE_Test_Environment.md Abschnitt 2b).
 *
 * Rev. 39 (TD-17): `--mit-synthetic` appends the synthetic generator
 * (dev_and_test/tes_seed/seed_synthetic.php, +40 per module); without the flag the chain stays
 * unchanged and fast.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/seed_all.php\n");
}

require __DIR__ . '/../../app/db.php';

// Pre-check (Rev. 30.1): the DB connection MUST work before the chain starts.
// Reason: db.php ends with exit('The service is ...') on connection failure,
// and exit(string) returns exit code 0 – without this check a broken DB
// (e.g. SQLSTATE 1045) would slip through the whole chain unnoticed.
try {
    pdo()->query('SELECT 1 AS ok');
} catch (Throwable $t) {
    fwrite(STDERR, "DB-Verbindung fehlgeschlagen: " . $t->getMessage() . "\n\n"
        . "Haeufigste Ursache (SQLSTATE 1045): die .env fehlt/ist falsch ODER der\n"
        . "DB-Benutzer 'cinehaus_app' existiert in MariaDB nicht (mit diesem Passwort).\n"
        . "Loesung (gueltig fuer JEDES Dev-/Test-System – zwei Wege, s. GUIDE 1b/7b):\n"
        . "  Weg 1 (.env, empfohlen):  cp .env.example .env && nano .env\n"
        . "          → KINO_DB_PASS setzen, danach DB-Benutzer angleichen:\n"
        . "            docs/03_guides/GUIDE_Test_Environment.md Abschnitt 7a (One-Block-Fix)\n"
        . "  Weg 2 (klassisch, ohne .env): Zugangsdaten direkt in app/config.php\n"
        . "            pflegen oder pro Lauf als Env-Variablen übergeben (GUIDE 7b).\n");
    exit(1);
}

$ueberspringen = [];
$mitSynthetic = false;
/** @var list<string> $argv CLI arguments (register_argc_argv=1). */
$argv = $_SERVER['argv'] ?? [];
foreach ($argv as $arg) {
    if (preg_match('/^--ohne=(.+)$/', $arg, $m)) {
        $ueberspringen = array_map('trim', explode(',', $m[1]));
    }
    if ($arg === '--mit-synthetic') {
        $mitSynthetic = true;
    }
}

$scripte = [
    'seed_test_data.php',   // users 100–105, bookings, vouchers, guestbook
    'seed_personal.php',    // Rev. 30.1: 8 test users + 4 staff + admin + members
    'seed_bulk.php',        // Rev. 31: Admin Haupt + 6 named staff + 20 members (bis 2050)
                            //          + ~440 bulk records (bookings 9500–9799, …)
    'seed_staff_employees.php', // Rev. 108: 25 staff + employees/availability/emergency
    'seed_demo_data.php',   // 150 dashboard records
    'seed_gastro_demo.php', // Rev. 88: 174 gastronomy demo records (band 7601–7666)
    'seed_news.php',        // demo news 6001–6007
    'seed_news_expanded.php', // Rev. 108: 12 bilingual DE/EN news (6101–6112)
    'seed_films.php',       // catalog expansion
    'seed_movies_2026.php', // Rev. 63: 22 now-showing/upcoming movies + showtimes
    'seed_archive_collections.php', // Rev. 63: 30 archive/classics + 8 collections
    'seed_members_expanded.php',    // Rev. 63/108: 150 members + watchlist/journal/prefs
    'seed_realistic_operations.php', // Rev. 108: screenings/reservations/POS/invoices
    'seed_wiki_expanded.php',       // Rev. 108: 50 bilingual wiki articles (501–550)
    'import_knowledge.php',    // knowledge base MD → WikiArtikel
    'seed_rag_chunks.php',     // Rev. 108: RAG chunks for the knowledge base
    'seed_interactive_map.php', // Rev. 109: map rooms (IM-…) + planned parking zones (1,235)
];

$fehler = 0;
foreach ($scripte as $skript) {
    $kurzName = (string)preg_replace('/^seed_|\.php$/', '', $skript);
    if (in_array($skript, $ueberspringen, true) || in_array($kurzName, $ueberspringen, true)) {
        echo "Übersprungen: {$skript} (--ohne)\n";
        continue;
    }
    $pfad = __DIR__ . '/' . $skript;
    if (!is_file($pfad)) {
        fwrite(STDERR, "Fehlt (übersprungen): {$skript}\n");
        continue;
    }
    echo "\n=== {$skript} ===\n";
    // exec() captures the output so failures like "Verbindungsfehler" are
    // detected reliably (exit(string) in db.php would return code 0!).
    $zeilen = [];
    $code = 0;
    exec(PHP_BINARY . ' ' . escapeshellarg($pfad) . ' 2>&1', $zeilen, $code);
    echo implode("\n", $zeilen) . "\n";
    $text = implode("\n", $zeilen);
    // Rev. 94: detect REAL failures only — exit code, connect failure, or the
    // seeders' fatal messages. A generic substring "fehlgeschlagen" matched
    // benign per-scenario error_log lines (stderr -> 2>&1) and aborted the
    // chain although the seeder itself succeeded.
    $echterFehler = $code !== 0
        || str_contains($text, 'Verbindungsfehler')
        || str_contains($text, 'Seeding fehlgeschlagen')
        || str_contains($text, 'Cleanup fehlgeschlagen');
    if ($echterFehler) {
        fwrite(STDERR, "{$skript} fehlgeschlagen (Exit-Code {$code}) – Kette abgebrochen.\n");
        $fehler++;
        break;   // chain must not continue after a failure
    }
}

echo "\n--- seed_alle abgeschlossen ---\n";
if ($fehler > 0) {
    fwrite(STDERR, "Mindestens ein Seed-Skript ist fehlgeschlagen ({$fehler}).\n");
    exit(1);
}
if ($mitSynthetic && !in_array('seed_synthetic.php', $ueberspringen, true)) {
    $synt = __DIR__ . '/seed_synthetic.php';
    if (is_file($synt)) {
        echo "\n=== seed_synthetic.php (--mit-synthetic) ===\n";
        $zeilen = [];
        $code = 0;
        exec(PHP_BINARY . ' ' . escapeshellarg($synt) . ' 2>&1', $zeilen, $code);
        echo implode("\n", $zeilen) . "\n";
        if ($code !== 0) {
            fwrite(STDERR, "seed_synthetic.php fehlgeschlagen (Exit-Code {$code}).\n");
            exit(1);
        }
    } else {
        fwrite(STDERR, "seed_synthetic.php fehlt (--mit-synthetic ignoriert).\n");
    }
}
echo "Alle Testdaten (kontobasiert + dynamisch) eingespielt.\n";
echo "Statische Testdaten: bereits in app/sql/cinehausdb.sql (ein einziger Import).\n";
