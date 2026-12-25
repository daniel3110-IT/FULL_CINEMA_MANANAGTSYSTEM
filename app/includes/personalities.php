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
    $p['anzeige_name'] = $pick((string)($p['name'] ?? ''), (string)($p['name_en'] ?? ''));
    $p['anzeige_rolle'] = $pick((string)($p['role'] ?? ''), (string)($p['role_en'] ?? ''));
    $p['anzeige_beschreibung'] = $pick(
        (string)($p['description'] ?? ''),
        (string)($p['description_en'] ?? '')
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
            'SELECT c.person_id, c.name, c.name_en, c.role, c.role_en,
                    c.description, c.description_en, c.birth_year, c.country,
                    COALESCE(fc.role, \'\') AS FilmRolle, fc.sort_order
               FROM film_cast_crew fc
               JOIN cast_crew c ON c.person_id = fc.person_id AND c.is_active = 1
              WHERE fc.film_id = ?
              ORDER BY fc.sort_order ASC, c.name ASC'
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
            'SELECT c.person_id, c.name, c.name_en, c.role, c.role_en,
                    c.description, c.description_en, c.birth_year, c.country,
                    sc.sort_order
               FROM special_cast_crew sc
               JOIN cast_crew c ON c.person_id = sc.person_id AND c.is_active = 1
              WHERE sc.special_id = ?
              ORDER BY sc.sort_order ASC, c.name ASC'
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
            'SELECT person_id, name, name_en, role, role_en, description,
                    description_en, birth_year, country
               FROM cast_crew WHERE is_active = 1 ORDER BY name'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    return array_map(static fn(array $r): array => person_anzeige($r, $en), $rows);
}
