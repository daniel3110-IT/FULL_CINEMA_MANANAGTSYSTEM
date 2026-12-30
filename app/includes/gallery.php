<?php

/**
 * Photo gallery helpers (Rev. 48, M1 – Fotogalerie).
 *
 * Single source of truth for the local photo gallery:
 * - Files:    app/media/gallery/<slug>_<nnn>.<ext> (local only, no hotlinks)
 * - Metadata: JSON in Konfiguration key `galerie_eintraege` (no schema change),
 *             same pattern as `verwaltung_bereiche` / `rss_quellen`.
 * - When no entries are configured yet, the files in the gallery folder are
 *   shown as a safe default (sorted by file name, all active).
 */

declare(strict_types=1);

require_once __DIR__ . '/poster.php';   // film_slug()

/** Absolute gallery folder (filesystem). */
const GALERIE_ORDNER = __DIR__ . '/../media/gallery';
/** Web path prefix for gallery files (relative to the app root). */
const GALERIE_WEB = 'media/gallery/';
/** Allowed file extensions (local assets only). */
const GALERIE_ENDUNGEN = ['jpg', 'jpeg', 'png', 'webp', 'avif', 'svg'];

/**
 * Normalized gallery entries in display order.
 * @return list<array{id:string,datei:string,titel_de:string,titel_en:string,
 *                     text_de:string,text_en:string,sortierung:int,aktiv:bool}>
 */
function galerie_eintraege_lesen(bool $mitStandard = true): array
{
    $roh = json_decode(trim(konfiguration('galerie_eintraege', '')), true);
    $liste = [];
    if (is_array($roh)) {
        foreach ($roh as $e) {
            if (!is_array($e)) {
                continue;
            }
            $datei = basename((string)($e['datei'] ?? ''));
            if ($datei === '') {
                continue;
            }
            $liste[] = [
                'id'         => (string)($e['id'] ?? $datei),
                'datei'      => $datei,
                'titel_de'   => (string)($e['titel_de'] ?? ''),
                'titel_en'   => (string)($e['titel_en'] ?? ''),
                'text_de'    => (string)($e['text_de'] ?? ''),
                'text_en'    => (string)($e['text_en'] ?? ''),
                'sortierung' => (int)($e['sortierung'] ?? 0),
                'aktiv'      => !empty($e['aktiv']),
            ];
        }
    }
    if ($liste === [] && $mitStandard) {
        $dateien = is_dir(GALERIE_ORDNER) ? (scandir(GALERIE_ORDNER) ?: []) : [];
        $nr = 0;
        foreach ($dateien as $datei) {
            $endung = strtolower((string)pathinfo($datei, PATHINFO_EXTENSION));
            if (!in_array($endung, GALERIE_ENDUNGEN, true)) {
                continue;
            }
            $nr++;
            $titel = trim(str_replace(['_', '-'], ' ', (string)pathinfo($datei, PATHINFO_FILENAME)));
            $liste[] = [
                'id'         => $datei,
                'datei'      => $datei,
                'titel_de'   => $titel,
                'titel_en'   => $titel,
                'text_de'    => '',
                'text_en'    => '',
                'sortierung' => $nr,
                'aktiv'      => true,
            ];
        }
    }
    usort($liste, static function (array $a, array $b): int {
        return ($a['sortierung'] <=> $b['sortierung']) ?: strcmp($a['datei'], $b['datei']);
    });
    return $liste;
}

/** Persist the entries as JSON in Konfiguration (`galerie_eintraege`). */
function galerie_eintraege_speichern(array $eintraege): void
{
    $reine = array_map(static fn (array $e): array => [
        'id'         => (string)$e['id'],
        'datei'      => (string)$e['datei'],
        'titel_de'   => (string)$e['titel_de'],
        'titel_en'   => (string)$e['titel_en'],
        'text_de'    => (string)$e['text_de'],
        'text_en'    => (string)$e['text_en'],
        'sortierung' => (int)$e['sortierung'],
        'aktiv'      => !empty($e['aktiv']),
    ], array_values($eintraege));
    $json = json_encode($reine, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
    $stmt = pdo()->prepare(
        'INSERT INTO `configurations` (`key_name`, `value`) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
    );
    $stmt->execute(['galerie_eintraege', $json]);
}

/**
 * WebP sidecar (created by `php dev_and_test/tes_seed/optimize_images.php --apply`) for the
 * same base name, when present (jpg/jpeg/png only).
 */
function galerie_webp_sidecar(string $datei): ?string
{
    $endung = strtolower((string)pathinfo($datei, PATHINFO_EXTENSION));
    if (!in_array($endung, ['jpg', 'jpeg', 'png'], true)) {
        return null;
    }
    $webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $datei);
    if ($webp === null || $webp === $datei) {
        return null;
    }
    return is_file(GALERIE_ORDNER . '/' . $webp) ? $webp : null;
}

/** File-name slug for uploaded gallery images (reuses the poster slug rule). */
function galerie_slug(string $titel): string
{
    return film_slug($titel);
}
