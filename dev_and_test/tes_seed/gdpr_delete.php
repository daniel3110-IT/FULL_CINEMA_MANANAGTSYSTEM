<?php

/**
 * CLI: GDPR deletion/anonymization of a user account (Rev. 11.3, C7).
 *
 * Aufruf:
 *   php dev_and_test/tes_seed/gdpr_delete.php <email>              # delete account + personal data
 *   php dev_and_test/tes_seed/gdpr_delete.php <email> --anonymisiert  # anonymize account instead of delete
 *
 * Handles (covers GDPR access/deletion rights, Art. 15–17):
 *   Reservierung      → Name anonymisiert, Mail entfernt (Buchungshistorie bleibt
 *                       als aggregate Historie erhalten, Personenbezug geht weg)
 *   ChatNachricht     → deleted (account binding)
 *   KontaktAnfrage    → deleted (by email)
 *   LoginVersuch      → deleted (by email)
 *   Gutschein         → deleted (FK CASCADE would also fire on user delete)
 *   Benutzer          → deleted OR (--anonymisiert) rewritten to a pseudonym
 *   AenderungsLog     → intentionally RETAINED (business history/audit; can be
 *                       cleaned manually if needed – legal assessment required)
 * Alle Schritte laufen in EINER Transaktion; Ausgabe pro Schritt.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/gdpr_delete.php <email> [--anonymisiert]\n");
}

require __DIR__ . '/../../app/db.php';

/** @var list<string> $argv CLI arguments (register_argc_argv=1). */
$argv = $_SERVER['argv'] ?? [];
$anonymisiert = in_array('--anonymisiert', $argv, true);
$email = '';
foreach (array_slice($argv, 1) as $arg) {
    if (!str_starts_with($arg, '--')) {
        $email = trim($arg);
    }
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Bitte eine gültige E-Mail-Adresse als Argument angeben.\n");
    exit(1);
}

$stmt = pdo()->prepare('SELECT member_id, name, email FROM members WHERE email = ?');
$stmt->execute([$email]);
$benutzer = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
if ($benutzer === null) {
    fwrite(STDERR, "Kein Benutzer mit E-Mail „{$email}“ gefunden.\n");
    exit(1);
}
$idBenutzer = (int)$benutzer['member_id'];
echo "Benutzer #$idBenutzer („" . ($benutzer['name'] ?? '') . "“, $email) – Modus: "
   . ($anonymisiert ? 'ANONYMISIEREN' : 'LÖSCHEN') . "\n";

pdo()->beginTransaction();
try {
    // 1) Reservations: remove personal reference, history keeps aggregates.
    $stmt = pdo()->prepare(
        "UPDATE reservations SET name = 'Anonymisiert', mail = NULL WHERE member_id = ?"
    );
    $stmt->execute([$idBenutzer]);
    echo "  Reservierungen anonymisiert: " . $stmt->rowCount() . "\n";

    // 1b) Rev. 46 (M4): guestbook/reviews – remove personal reference.
    //     member_id is nulled (rated stars remain as an aggregate).
    $stmt = pdo()->prepare(
        "UPDATE reviews SET name = 'Anonymisiert', mail = NULL, member_id = NULL
          WHERE member_id = ? OR mail = ?"
    );
    $stmt->execute([$idBenutzer, $email]);
    echo "  Gästebuch-Einträge anonymisiert: " . $stmt->rowCount() . "\n";

    // 2) Delete chat history (account binding).
    $stmt = pdo()->prepare('DELETE FROM chat_messages WHERE member_id = ?');
    $stmt->execute([$idBenutzer]);
    echo "  ChatNachrichten gelöscht: " . $stmt->rowCount() . "\n";

    // 3) Delete contact requests (by email).
    $stmt = pdo()->prepare('DELETE FROM contact_requests WHERE email = ?');
    $stmt->execute([$email]);
    echo "  KontaktAnfragen gelöscht: " . $stmt->rowCount() . "\n";

    // 4) Delete login attempts (by email).
    $stmt = pdo()->prepare('DELETE FROM login_attempts WHERE email = ?');
    $stmt->execute([$email]);
    echo "  LoginVersuche gelöscht: " . $stmt->rowCount() . "\n";

    // 5) Delete vouchers (owner gone; open balances expire).
    $stmt = pdo()->prepare('DELETE FROM vouchers WHERE member_id = ?');
    $stmt->execute([$idBenutzer]);
    echo "  Gutscheine gelöscht: " . $stmt->rowCount() . "\n";

    // 6) The user itself: delete OR pseudonymize.
    if ($anonymisiert) {
        $pseudonymEmail = 'geloescht-' . $idBenutzer . '@anonym.invalid';
        $stmt = pdo()->prepare(
            'UPDATE members SET name = ?, email = ?, password_hash = ?, is_active = 0 WHERE member_id = ?'
        );
        $nameAnon = 'Anonymisiert #' . $idBenutzer;
        // Replace PassHash with an unusable value (login impossible).
        $passAnon = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        $stmt->execute([$nameAnon, $pseudonymEmail, $passAnon, $idBenutzer]);
        echo "  Benutzer anonymisiert (Pseudonym-Login deaktiviert, Aktiv=0).\n";
    } else {
        $stmt = pdo()->prepare('DELETE FROM members WHERE member_id = ?');
        $stmt->execute([$idBenutzer]);
        echo "  Benutzer gelöscht (" . $stmt->rowCount() . " Zeile).\n";
    }

    pdo()->commit();
    echo "DSGVO-Vorgang abgeschlossen (committet). AenderungsLog bleibt als"
       . " Geschäftshistorie erhalten (bewusste Ausnahme – rechtliche Einigung empfohlen).\n";
    exit(0);
} catch (PDOException $e) {
    pdo()->rollBack();
    fwrite(STDERR, 'FEHLER – Transaktion zurückgerollt: ' . $e->getMessage() . "\n");
    exit(1);
}
