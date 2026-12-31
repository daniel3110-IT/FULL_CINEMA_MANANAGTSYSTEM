<?php

/**
 * Phase "POS" (2026-12-31): TSE simulator — simulated Technische
 * Sicherheitseinrichtung for the Dev/Test POS. Every completed sale gets a
 * chained, hash-signed TSE record (seq + signature) stored in `pos_tse_log`.
 * Simulation only (Dev/Test, never production).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Ensure the TSE simulator log table exists (idempotent self-migration). */
function pos_tse_sim_ensure_table(): void
{
    try {
        pdo()->exec(
            "CREATE TABLE IF NOT EXISTS pos_tse_log (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                kassen_id VARCHAR(64) NOT NULL DEFAULT 'POS-1',
                seq BIGINT UNSIGNED NOT NULL,
                payload_hash CHAR(64) NOT NULL,
                prev_hash CHAR(64) NOT NULL,
                signature CHAR(64) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_kasse_seq (kassen_id, seq)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    } catch (Throwable) {
        // existing table or read-only DB — signing still returns values
    }
}

/**
 * Sign a sale payload (chained signature) and log it.
 * @param array<string,mixed> $payload
 * @return array{serial:string,seq:int,transaction:string,signature:string,time:string}
 */
function pos_tse_sim_sign(array $payload, string $kassenId = 'POS-1'): array
{
    pos_tse_sim_ensure_table();
    $prevHash = str_repeat('0', 64);
    $seq = 1;
    try {
        $stmt = pdo()->prepare(
            'SELECT seq, signature FROM pos_tse_log WHERE kassen_id = ? ORDER BY seq DESC LIMIT 1'
        );
        $stmt->execute([$kassenId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($row)) {
            $seq = ((int)$row['seq']) + 1;
            $prevHash = (string)$row['signature'];
        }
    } catch (Throwable) {
        // fresh simulator — start at seq 1
    }
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    $payloadHash = hash('sha256', $json);
    $signature = hash('sha256', $prevHash . '|' . $seq . '|' . $payloadHash . '|CINEHAUS-TSE-SIM');
    try {
        pdo()->prepare(
            'INSERT INTO pos_tse_log (kassen_id, seq, payload_hash, prev_hash, signature) VALUES (?, ?, ?, ?, ?)'
        )->execute([$kassenId, $seq, $payloadHash, $prevHash, $signature]);
    } catch (Throwable) {
        // duplicate/read-only — signature still returned for the receipt
    }
    return [
        'serial'      => 'TSE-SIM-CINEHAUS-0001',
        'seq'         => $seq,
        'transaction' => 'TSE-SIM-' . str_pad((string)$seq, 6, '0', STR_PAD_LEFT),
        'signature'   => $signature,
        'time'        => date('c'),
    ];
}
