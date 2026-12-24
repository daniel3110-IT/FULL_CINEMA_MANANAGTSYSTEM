<?php

/**
 * Cast/Crew personalities (Rev. 46, M-5) — read-only surface helpers.
 *
 * Bilingual data model (CastCrew table, migration 09_castcrew_migration.sql):
 *   Name/Rolle/Beschreibung      = original language (German default locale)
 *   NameEn/RolleEn/BeschreibungEn = optional English; empty → falls back to
 *                                   the original value (pattern: news_feld()).
 *
 * Never throws: missing tables (old DBs) return an empty list.
 */

declare(strict_types=1);

/**
 * Resolve display fields for a person row (EN with original-language fallback).
 * @param array<string,mixed> $p     Row with Name/NameEn/Rolle/RolleEn/Beschreibung/BeschreibungEn
 * @param bool                $en    true = English locale active
 * @return array<string,mixed>       Row + anzeige_name / anzeige_rolle / anzeige_beschreibung
 */
function person_anzeige(array $p, bool $en = false): array
{
    $pick = static function (string $de, string $eng) use ($en): string {
        $eng = trim($eng);
        if ($en && $eng !== '') {
            return $eng;
        }
        return trim($de);
    };
    $p['anzeige_name'] = $pick((string)($p['Name'] ?? ''), (string)($p['NameEn'] ?? ''));
    $p['anzeige_rolle'] = $pick((string)($p['Rolle'] ?? ''), (string)($p['RolleEn'] ?? ''));
    $p['anzeige_beschreibung'] = $pick(
        (string)($p['Beschreibung'] ?? ''),
        (string)($p['BeschreibungEn'] ?? '')
    );
    return $p;
}

/**
 * Personalities linked to a film (FilmCastCrew), ordered by Sortierung, Name.
 * @return list<array<string,mixed>>
 */
function film_persoenlichkeiten(int $filmId, bool $en = false): array
{
    if ($filmId <= 0) {
        return [];
    }
    try {
        $stmt = pdo()->prepare(
            'SELECT c.ID_Person, c.Name, c.NameEn, c.Rolle, c.RolleEn,
                    c.Beschreibung, c.BeschreibungEn, c.Geburtsjahr, c.Land,
                    COALESCE(fc.Rolle, \'\') AS FilmRolle, fc.Sortierung
               FROM FilmCastCrew fc
               JOIN CastCrew c ON c.ID_Person = fc.ID_Person AND c.Aktiv = 1
              WHERE fc.ID_Film = ?
              ORDER BY fc.Sortierung ASC, c.Name ASC'
        );
        $stmt->execute([$filmId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    return array_map(static fn(array $r): array => person_anzeige($r, $en), $rows);
}

/**
 * Personalities linked to a Special/launch event (SpecialCastCrew).
 * @return list<array<string,mixed>>
 */
function special_persoenlichkeiten(int $specialId, bool $en = false): array
{
    if ($specialId <= 0) {
        return [];
    }
    try {
        $stmt = pdo()->prepare(
            'SELECT c.ID_Person, c.Name, c.NameEn, c.Rolle, c.RolleEn,
                    c.Beschreibung, c.BeschreibungEn, c.Geburtsjahr, c.Land,
                    sc.Sortierung
               FROM SpecialCastCrew sc
               JOIN CastCrew c ON c.ID_Person = sc.ID_Person AND c.Aktiv = 1
              WHERE sc.ID_Special = ?
              ORDER BY sc.Sortierung ASC, c.Name ASC'
        );
        $stmt->execute([$specialId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    return array_map(static fn(array $r): array => person_anzeige($r, $en), $rows);
}

/**
 * All active personalities (API listing / archive filter source).
 * @return list<array<string,mixed>>
 */
function alle_persoenlichkeiten(bool $en = false): array
{
    try {
        $rows = pdo()->query(
            'SELECT ID_Person, Name, NameEn, Rolle, RolleEn, Beschreibung,
                    BeschreibungEn, Geburtsjahr, Land
               FROM CastCrew WHERE Aktiv = 1 ORDER BY Name'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    return array_map(static fn(array $r): array => person_anzeige($r, $en), $rows);
}
