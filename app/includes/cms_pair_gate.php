<?php

/**
 * Phase II S2-009 (F-072): DE/EN pair gate for the CMS content editors
 * (news, knowledge, gallery). German stays the required base language;
 * the English pair is either complete or empty — and it must be complete
 * before an entry is published (blueprint routing rule §9.2).
 */

declare(strict_types=1);

/**
 * Validate the English half of a DE/EN pair.
 *
 * @param array<string,string> $enFelder English field values (label => value).
 * @param bool $veroeffentlicht True when the entry is published/active.
 * @return string|null Error message or null when the pair is valid.
 */
function cms_pair_fehler(array $enFelder, bool $veroeffentlicht, string $kontext): ?string
{
    $gefuellt = 0;
    foreach ($enFelder as $wert) {
        if (trim((string)$wert) !== '') {
            $gefuellt++;
        }
    }
    $gesamt = count($enFelder);
    if ($gefuellt > 0 && $gefuellt < $gesamt) {
        return __t(
            $kontext . ': Bitte alle englischen Felder ausfüllen (DE/EN-Paar) oder alle leer lassen.',
            $kontext . ': Please fill all English fields (DE/EN pair) or leave all empty.'
        );
    }
    if ($veroeffentlicht && $gesamt > 0 && $gefuellt === 0) {
        return __t(
            $kontext . ': Vor dem Veröffentlichen muss das englische Paar (EN) vollständig sein.',
            $kontext . ': Before publishing, the English pair (EN) must be complete.'
        );
    }
    return null;
}
