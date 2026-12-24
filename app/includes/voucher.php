<?php

/**
 * Gutschein-Logik (Rev. 8, Phase 2.3).
 *
 * - Codes are generated CRYPTOGRAPHICALLY SECURELY (random_int over a
 *   nicht-verwechselbares Alphabet, Format CH-XXXXX-XXXXX).
 * - Redemption happens server-side in a transaction (status change
 *   'offen' → 'eingeloest' only if truly open; concurrent
 *   double redemption is blocked by the condition in the UPDATE).
 * - Discounts are NEVER trusted to the client, but computed from DB values.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Available voucher variants (purchase selection on the vouchers page). */
function gutschein_varianten(): array
{
    return [
        ['typ' => 'betrag',  'wert' => 5.0,  'label' => '5 € Gutschein'],
        ['typ' => 'betrag',  'wert' => 10.0, 'label' => '10 € Gutschein'],
        ['typ' => 'betrag',  'wert' => 15.0, 'label' => '15 € Gutschein'],
        ['typ' => 'betrag',  'wert' => 20.0, 'label' => '20 € Gutschein'],
        ['typ' => 'betrag',  'wert' => 25.0, 'label' => '25 € Gutschein'],
        ['typ' => 'prozent', 'wert' => 5.0,  'label' => '5 % Rabatt-Gutschein'],
        ['typ' => 'prozent', 'wert' => 10.0, 'label' => '10 % Rabatt-Gutschein'],
        ['typ' => 'prozent', 'wert' => 15.0, 'label' => '15 % Rabatt-Gutschein'],
    ];
}

/**
 * Cryptographically secure voucher code: random_int() over an alphabet without
 * confusable characters (0/O, 1/I/L). Two blocks of 5 characters each.
 */
function gutschein_code_generieren(): string
{
    $alphabet = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
    $max = strlen($alphabet) - 1;
    $gruppe = static function () use ($alphabet, $max): string {
        $s = '';
        for ($i = 0; $i < 5; $i++) {
            $s .= $alphabet[random_int(0, $max)];
        }
        return $s;
    };
    return 'CH-' . $gruppe() . '-' . $gruppe();
}

/** Load voucher by code (case-insensitive via UPPER normalization). */
function gutschein_finden(string $code): ?array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return null;
    }
    $stmt = pdo()->prepare(
        'SELECT ID, ID_Benutzer, Code, Typ, Wert, Status, EingeloestAm, ID_Reservierung
         FROM Gutschein WHERE Code = ?'
    );
    $stmt->execute([$code]);
    $row = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
    return $row ?: null;
}

/** Is the voucher redeemable for a new booking? */
function gutschein_ist_einloesbar(?array $gutschein): bool
{
    return $gutschein !== null && (string)$gutschein['Status'] === 'offen';
}

/**
 * Compute discount (server-side, never trust the client).
 * - 'betrag':   fixed amount, never higher than the total
 * - 'prozent':  percentage of the total
 * Result always rounded to cents and capped to the total (not negative).
 */
function gutschein_rabatt(array $gutschein, float $summe): float
{
    $wert = (float)$gutschein['Wert'];
    $rabatt = (string)$gutschein['Typ'] === 'prozent'
        ? $summe * $wert / 100.0
        : $wert;
    $rabatt = min($rabatt, max(0.0, $summe));
    return round($rabatt, 2);
}

/**
 * Buy/create a new voucher for a logged-in user.
 * @return array{ID:int, Code:string, Typ:string, Wert:float}
 */
function gutschein_kaufen(int $benutzerId, string $typ, float $wert): array
{
    // Validate inputs only against the defined variants (no arbitrary values).
    $gueltig = false;
    foreach (gutschein_varianten() as $v) {
        if ($v['typ'] === $typ && abs($v['wert'] - $wert) < 0.001) {
            $gueltig = true;
            break;
        }
    }
    if (!$gueltig) {
        throw new RuntimeException('Ungültige Gutschein-Variante.');
    }

    // Generate a unique code (collision practically excluded, still check).
    $code = '';
    for ($versuch = 0; $versuch < 10; $versuch++) {
        $kandidat = gutschein_code_generieren();
        if (gutschein_finden($kandidat) === null) {
            $code = $kandidat;
            break;
        }
    }
    if ($code === '') {
        throw new RuntimeException('Gutschein-Code konnte nicht erzeugt werden.');
    }

    $stmt = pdo()->prepare(
        'INSERT INTO Gutschein (ID_Benutzer, Code, Typ, Wert, Status) VALUES (?, ?, ?, ?, ' . "'offen'" . ')'
    );
    $stmt->execute([$benutzerId, $code, $typ, $wert]);

    if (function_exists('audit')) {
        audit('gutschein_kaufen', 'Gutschein#' . (string)(int)pdo()->lastInsertId(), $typ . ' ' . number_format($wert, 2));
    }

    return ['ID' => (int)pdo()->lastInsertId(), 'Code' => $code, 'Typ' => $typ, 'Wert' => $wert];
}

/**
 * Redeem voucher within a running transaction.
 * The UPDATE contains Status='offen' as a condition: if a voucher is
 * used twice at the same time, the second update fails (0 affected rows).
 *
 * @throws RuntimeException if the voucher is not (or no longer) open.
 */
function gutschein_einloesen(int $gutscheinId, int $reservierungId): void
{
    $stmt = pdo()->prepare(
        "UPDATE Gutschein
         SET Status = 'eingeloest', EingeloestAm = NOW(), ID_Reservierung = ?
         WHERE ID = ? AND Status = 'offen'"
    );
    $stmt->execute([$reservierungId, $gutscheinId]);
    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('Gutschein ist bereits eingelöst oder existiert nicht.');
    }
}
