<?php

/**
 * Mitgliederprogramm (Rev. 27, Kundenwunsch) — OPT-IN per Design.
 *
 * Angemeldete Benutzer SIND NICHT automatisch Mitglieder: Der Beitritt erfolgt
 * deliberately via the account page (tariff month/year), cancel anytime. Payment
 * uses the existing infrastructure (Rev. 24): simulation via Docker simulators
 * or live gateway; without a configured provider, activation is direct in demo mode.
 *
 * Vorteile/Rabatt:
 *  - Configurable percentage discount on the pure ticket total in checkout
 *    (voucher/combo discounts remain untouched).
 *  - Admin-pflegbare Spezialangebote (JSON) + Vorteile-Liste.
 */

declare(strict_types=1);

require_once __DIR__ . '/payments.php';   // zahlung_http_post + Sim-URLs + Live-Adapter

/** Programm globally aktiv? */
function mitglied_programm_aktiv(): bool
{
    return konfiguration('mitglied_aktiv', '1') === '1';
}

/**
 * Rev. 43: Backend guard — staff (ADMIN/EMPLOYEE) cannot access membership endpoints.
 * Returns error array if blocked, null if allowed.
 */
function mitglied_guard_staff(?array $user): ?array
{
    if ($user === null) {
        return null; // no user = no membership context needed
    }
    if (in_array((string)$user['Rolle'], ['mgmt', 'mitarbeiter'], true)) {
        return ['ok' => false, 'detail' => 'Membership operations are not available for staff accounts.'];
    }
    return null;
}

/** Tarife als [tarif => Preis-EUR]. */
function mitglied_tarife(): array
{
    return [
        'monat' => round((float)konfiguration('mitglied_preis_monat', '4.90'), 2),
        'jahr'  => round((float)konfiguration('mitglied_preis_jahr', '49.00'), 2),
    ];
}

/** Rabattsatz in % (auf Ticketsumme). */
function mitglied_rabatt_prozent(): float
{
    return max(0.0, min(90.0, (float)konfiguration('mitglied_rabatt_prozent', '15')));
}

/**
 * Aktueller Mitgliedsstatus eines Nutzers (inkl. Lazy-Ablauf: abgelaufene
 * memberships are reset on display).
 *
 * @return array{ist:bool, typ:?string, bis:?string, gekuendigt:bool, seit:?string}
 */
function mitglied_status(?int $benutzerId): array
{
    $leer = ['ist' => false, 'typ' => null, 'bis' => null, 'gekuendigt' => false, 'seit' => null];
    if ($benutzerId === null || $benutzerId <= 0 || !mitglied_programm_aktiv()) {
        return $leer;
    }
    // Rev. P2 (B-17): NO UPDATE in a getter (read side-effect) and no
    // interpolated query. Expired = inactive (read-only); a cron cleans up.
    $idSicher = (int)$benutzerId;
    $stmt = pdo()->prepare('SELECT Mitgliedschaft, MitgliedSeit, MitgliedBis FROM Benutzer WHERE ID_Benutzer = ?');
    $stmt->execute([$idSicher]);
    $zeile = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
    if (!is_array($zeile) || $zeile['Mitgliedschaft'] === 'keine') {
        return $leer;
    }
    // Lazy-Ablauf (nur lesend): abgelaufenes MitgliedBis gilt als inaktiv.
    if ($zeile['MitgliedBis'] !== null && strtotime((string)$zeile['MitgliedBis']) < strtotime('today')) {
        error_log('[mitglied_status] abgelaufene Mitgliedschaft Benutzer#' . $idSicher
            . ' bis ' . (string)$zeile['MitgliedBis'] . ' – Cron-Bereinigung empfohlen.');
        return $leer;
    }
    $abo = pdo()->prepare(
        'SELECT Status FROM MitgliedAbo WHERE ID_Benutzer = ? ORDER BY ID_Abo DESC LIMIT 1'
    );
    $abo->execute([$idSicher]);
    $aboZeile = ($abo->fetch(PDO::FETCH_ASSOC) ?: null);
    return [
        'ist'        => true,
        'typ'        => (string)$zeile['Mitgliedschaft'],
        'bis'        => $zeile['MitgliedBis'] !== null ? (string)$zeile['MitgliedBis'] : null,
        'gekuendigt' => is_array($aboZeile) && $aboZeile['Status'] === 'gekuendigt',
        'seit'       => $zeile['MitgliedSeit'] !== null ? (string)$zeile['MitgliedSeit'] : null,
    ];
}

/** Member discount on a ticket total (0 if program/discount off or no active member). */
function mitglied_rabatt(float $ticketSumme, ?int $benutzerId): float
{
    if (mitglied_rabatt_prozent() <= 0.0 || mitglied_status($benutzerId)['ist'] === false) {
        return 0.0;
    }
    return round($ticketSumme * mitglied_rabatt_prozent() / 100.0, 2);
}

/**
 * Join: books the fee via the payment infrastructure (simulation/live) and
 * schreibt Benutzer-Felder + MitgliedAbo-Historie. Ohne konfigurierten Anbieter
 * is activated directly in demo mode (doc: Rev. 27).
 *
 * @return array{ok:bool, detail:string}
 */
function mitglied_beitreten(int $benutzerId, string $typ): array
{
    if (!in_array($typ, ['monat', 'jahr'], true)) {
        return ['ok' => false, 'detail' => 'Unbekannter Tarif.'];
    }
    $preis = mitglied_tarife()[$typ];

    // Payment via existing pipeline; without provider → demo direct activation.
    $anbieter = konfiguration('zahlung_anbieter', 'keine');
    $txnId   = null;
    if (in_array($anbieter, ['paypal', 'stripe', 'kreditkarte'], true)) {
        $modus = konfiguration('zahlung_modus', 'simulation') === 'live' ? 'live' : 'simulation';
        if ($modus === 'simulation') {
            $antwort = zahlung_http_post(
                zahlung_sim_url($anbieter === 'kreditkarte' ? 'kreditkarte' : $anbieter) . '/api/zahlung',
                ['betrag' => $preis, 'waehrung' => 'EUR', 'anbieter' => $anbieter]
            );
            if ($antwort === null || ($antwort['status'] ?? '') !== 'bestätigt') {
                return ['ok' => false,
                        'detail' => 'Zahlung fehlgeschlagen – bitte später erneut versuchen (Simulator prüfen).'];
            }
            $txnId = (string)($antwort['transaktion_id'] ?? '');
        } else {
            $ergebnis = $anbieter === 'paypal'
                ? zahlung_live_paypal($preis) : zahlung_live_stripe($preis);
            if (($ergebnis['status'] ?? '') !== 'bestätigt') {
                return ['ok' => false,
                        'detail' => 'Live-Zahlung fehlgeschlagen: ' . (string)($ergebnis['grund'] ?? 'unbekannt')];
            }
            $txnId = (string)($ergebnis['transaktion_id'] ?? '');
        }
    }

    // Close the previous open subscription, then new period from today.
    $idSicher = (int)$benutzerId;
    $heute  = new DateTimeImmutable('today');
    $start  = $heute->format('Y-m-d');
    $bisObj = $typ === 'jahr' ? $heute->modify('+1 year') : $heute->modify('+1 month');
    $bis    = $bisObj->format('Y-m-d');
    $txnfeld = ($txnId !== '' && $txnId !== null) ? $txnId : null;

    // Rev. P2 (B-17): three write operations atomically – on failure rollback,
    // damit niemand bezahlt ohne Mitgliedschafts-Datensatz.
    $pdoInstanz = pdo();
    try {
        $pdoInstanz->beginTransaction();

        $pdoInstanz->prepare(
            "UPDATE MitgliedAbo SET Status = 'abgelaufen' WHERE ID_Benutzer = ? AND Status = 'aktiv'"
        )->execute([$idSicher]);

        $upd = $pdoInstanz->prepare(
            'UPDATE Benutzer SET `Mitgliedschaft` = ?, `MitgliedSeit` = ?, `MitgliedBis` = ? WHERE `ID_Benutzer` = ?'
        );
        $upd->execute([$typ, $start, $bis, $idSicher]);

        $abo = $pdoInstanz->prepare(
            'INSERT INTO MitgliedAbo (ID_Benutzer, Typ, Status, StartDatum, GueltigBis, Preis, TransaktionId)
             VALUES (?, ?, \'aktiv\', ?, ?, ?, ?)'
        );
        $abo->execute([$idSicher, $typ, $start, $bis, $preis, $txnfeld]);

        $pdoInstanz->commit();
    } catch (Throwable $t) {
        if ($pdoInstanz->inTransaction()) {
            $pdoInstanz->rollBack();
        }
        error_log('[mitglied_beitreten] Transaktion fehlgeschlagen: ' . $t->getMessage());
        return ['ok' => false,
                'detail' => 'Mitgliedschaft konnte nicht abgeschlossen werden – bitte spaeter erneut versuchen.'];
    }

    if (function_exists('audit')) {
        audit(
            'mitglied_beigetreten',
            'Benutzer#' . $idSicher,
            $typ . ' bis ' . $bis . ' (' . number_format($preis, 2) . ' €)'
        );
    }
    return ['ok' => true,
            'detail' => sprintf(
                'Willkommen im CINEHAUS-Mitgliederprogramm (%s-Tarif, gültig bis %s)!',
                $typ === 'jahr' ? 'Jahres' : 'Monats',
                date('d.m.Y', strtotime($bis))
            )];
}

/** Cancellation: stays active until period end, no immediate stop of paid time. */
function mitglied_kuendigen(int $benutzerId): array
{
    $stmt = pdo()->prepare(
        "UPDATE MitgliedAbo SET Status = 'gekuendigt' WHERE ID_Benutzer = ? AND Status = 'aktiv'"
    );
    $stmt->execute([$benutzerId]);
    if ((int)$stmt->rowCount() === 0) {
        return ['ok' => false, 'detail' => 'Keine aktive Mitgliedschaft gefunden.'];
    }
    if (function_exists('audit')) {
        audit('mitglied_gekuendigt', 'Benutzer#' . (int)$benutzerId, 'läuft bis Periodende');
    }
    return ['ok' => true,
            'detail' => 'Deine Mitgliedschaft ist zur Kündigung angemeldet — sie bleibt bis zum Ende der Bezahlzeit aktiv.'];
}

/** Member special offers from the configuration (JSON, optionally active only). */
function mitglied_angebote_liste(bool $nurAktive = true): array
{
    $roh   = trim(konfiguration('mitglied_angebote', '[]'));
    $liste = json_decode($roh, true);
    $out = [];
    if (is_array($liste)) {
        foreach ($liste as $angebot) {
            if (!is_array($angebot)) {
                continue;
            }
            if ($nurAktive && empty($angebot['aktiv'])) {
                continue;
            }
            $out[] = $angebot;
        }
    }
    return $out;
}

/** Benefits list for the member card (JSON, strings only). */
function mitglied_vorteile_liste(): array
{
    $roh   = trim(konfiguration('mitglied_vorteile', '[]'));
    $liste = json_decode($roh, true);
    return is_array($liste) ? array_values(array_filter($liste, 'is_string')) : [];
}
