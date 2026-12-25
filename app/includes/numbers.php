<?php

/**
 * Number ranges (Rev. 24): customer, booking and invoice numbers.
 *
 * Vergabe-Konventionen (analog etablierter Kassen-/Shop-Systeme):
 *  - KundenNummer:    <prefix>-######   e.g. K-000123   (stable per user account)
 *  - BuchungsNummer:  <prefix>-YYYY-##### e.g. B-2026-00042 (per booking)
 *  - RechnungsNummer: <prefix>-YYYY-##### e.g. RE-2026-00042 (per year, gap-free)
 *
 * Prefixes/series are editable in configuration (Admin interface → System → Belege).
 * Note: With very low concurrency (box office) the sequential
 * number is derived from MAX(series state) + 1; UNIQUE index protects additionally.
 */

declare(strict_types=1);

require_once __DIR__ . '/tax_calculator.php';   // Rev. 84 fix: single source VAT formula

/** Determine the next sequential serial number per prefix+year. */
function nummern_naechste_sequenzenummer(string $tabelle, string $spalte, string $prefix, string $jahr): int
{
    // Rev. 52 (B-03): EIN Jahres-Parameter im LIKE-Muster. Vorher stand dort
    // a pattern with TWO year placeholders and the arguments
    // [$prefix.'-'.$jahr, $jahr] → 'B-2026-2026-%' (never matches
    // 'B-2026-00042', MAX() blieb 0 → Kollisionen → Zufallssuffix).
    // SUBSTRING(-5) also silently cut off >99999 and counted old suffixes like
    // '...-12345X' mit; daher SUBSTRING_INDEX + numerischer REGEXP-Filter.
    $stmt = pdo()->prepare(
        "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(`$spalte`, '-', -1) AS UNSIGNED)), 0) AS mx
           FROM `$tabelle`
          WHERE `$spalte` LIKE CONCAT(?, '-%')
            AND SUBSTRING_INDEX(`$spalte`, '-', -1) REGEXP '^[0-9]+$'"
    );
    $stmt->execute([$prefix . '-' . $jahr]);
    $zeile = $stmt->fetch(PDO::FETCH_ASSOC);
    return ((int)($zeile['mx'] ?? 0)) + 1;
}

/** Read a user's customer number; create it once on demand (lazy). */
function kunden_nummer_fuer(int $benutzerId): ?string
{
    if ($benutzerId <= 0) {
        return null;
    }
    $stmt = pdo()->prepare('SELECT `customer_number` FROM members WHERE `member_id` = ?');
    $stmt->execute([$benutzerId]);
    $zeile = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
    if (!is_array($zeile)) {
        return null;
    }
    if (!empty($zeile['customer_number'])) {
        return (string)$zeile['customer_number'];
    }
    // One-off assignment in ID cadence with prefix; UNIQUE protection via unique index.
    $praefix = konfiguration('kunden_prefix', 'K');
    $nummer = sprintf('%s-%06d', $praefix, $benutzerId);
    $upd = pdo()->prepare(
        'UPDATE members SET `customer_number` = ? WHERE `member_id` = ? AND `customer_number` IS NULL'
    );
    $upd->execute([$nummer, $benutzerId]);
    return $nummer;
}

/** New booking number (B-YYYY-#####), with UNIQUE retry. */
function buchungs_nummer_erzeugen(): string
{
    $praefix = konfiguration('buchung_prefix', 'B');
    $jahr = date('Y');
    for ($versuch = 0; $versuch < 5; $versuch++) {
        $seq = nummern_naechste_sequenzenummer('reservations', 'booking_number', $praefix, $jahr) + $versuch;
        $kandidat = sprintf('%s-%s-%05d', $praefix, $jahr, $seq);
        $chk = pdo()->prepare('SELECT 1 FROM reservations WHERE `booking_number` = ? LIMIT 1');
        $chk->execute([$kandidat]);
        if (($chk->fetch(PDO::FETCH_NUM) ?: null) === null) {
            return $kandidat;
        }
    }
    // Rev. 52 (B-03/GoBD): no random suffix anymore – a booking number must
    // not fall back to a non-sequential number. Prefer failing loudly.
    throw new RuntimeException('Nummernkreis erschöpft – bitte erneut versuchen.');
}

/** New invoice number (RE-YYYY-#####), per-year gap-free. */
function rechnungs_nummer_erzeugen(): string
{
    $praefix = konfiguration('rechnung_prefix', 'RE');
    $jahr = date('Y');
    for ($versuch = 0; $versuch < 5; $versuch++) {
        $seq = nummern_naechste_sequenzenummer('invoices', 'invoice_number', $praefix, $jahr) + $versuch;
        $kandidat = sprintf('%s-%s-%05d', $praefix, $jahr, $seq);
        $chk = pdo()->prepare('SELECT 1 FROM invoices WHERE `invoice_number` = ? LIMIT 1');
        $chk->execute([$kandidat]);
        if (($chk->fetch(PDO::FETCH_NUM) ?: null) === null) {
            return $kandidat;
        }
    }
    // Rev. 52 (B-03/GoBD): invoice numbers are gap-free – no random suffix.
    throw new RuntimeException('Nummernkreis erschöpft – bitte erneut versuchen.');
}

/**
 * Gross→net/VAT split — thin wrapper (Rev. 84 fix): the formula lives in
 * includes/tax_calculator.php (single source of truth, ust_aufschluesselung).
 */
function umsatzsteuer_aufteilen(float $brutto): array
{
    return ust_aufschluesselung($brutto);
}
