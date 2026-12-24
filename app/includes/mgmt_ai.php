<?php

/**
 * Rev. 84 (S6d): RBAC-scoped context builders for the management AI chat.
 *
 * ZERO-TRUST RETRIEVAL: every section is gated by the CALLER's permissions
 * (hat_recht) — the endpoint itself is management-only, and each context
 * block (org/roles, shift coverage, cost centers, knowledge base) is only
 * included when the requesting manager may actually see it.
 */

declare(strict_types=1);

require_once __DIR__ . '/ai.php';
require_once __DIR__ . '/rag.php';

/** System prompt + context block for the management assistant. */
function mgmt_ai_systemprompt(string $kontext): string
{
    return "Du bist der Management-KI-Assistent des CineHouse (Kino, Gastronomie, Bar).\n"
        . "Antworte auf Deutsch, knapp und praezise. Nutze NUR den folgenden Kontext; "
        . "wenn eine Information fehlt oder nicht freigegeben ist, sage das ehrlich.\n\n"
        . $kontext;
}

/**
 * Allowed context sections + source labels, strictly RBAC-filtered.
 * @return array{kontext:string,quellen:list<string>}
 */
function mgmt_ai_kontext(string $frage = ''): array
{
    $teile = [];
    $quellen = [];

    // Organisational structure (roles + permission counts) — mgmt endpoint.
    try {
        $rollen = pdo()->query(
            'SELECT r.Schluessel, r.Bezeichnung,
                    (SELECT COUNT(*) FROM RolleRecht rr WHERE rr.ID_Rolle = r.ID_Rolle) AS Rechte
               FROM PersonalRolle r ORDER BY r.Sortierung'
        )->fetchAll(PDO::FETCH_ASSOC);
        $zeilen = [];
        foreach ($rollen as $r) {
            $zeilen[] = '- ' . $r['Bezeichnung'] . ' (' . $r['Schluessel'] . '), '
                . (int)$r['Rechte'] . ' Rechte';
        }
        $teile[] = "## Rollen & Berechtigungen\n" . implode("\n", $zeilen);
        $quellen[] = 'PersonalRolle/RolleRecht';
    } catch (Throwable) {
        // table missing → section skipped
    }

    // Shift coverage — requires employees.manage.
    if (function_exists('hat_recht') && hat_recht('employees.manage')) {
        try {
            $zeilen = pdo()->query(
                "SELECT COALESCE(Zone, 'kino') AS Zone, COUNT(*) AS n FROM Schicht
                  WHERE Status <> 'abgesagt' AND Beginn >= NOW()
                  GROUP BY COALESCE(Zone, 'kino') ORDER BY Zone"
            )->fetchAll(PDO::FETCH_ASSOC);
            $txt = [];
            foreach ($zeilen as $z) {
                $txt[] = '- ' . $z['Zone'] . ': ' . (int)$z['n'] . ' kommende Schichten';
            }
            $teile[] = "## Schichtabdeckung\n" . ($txt !== [] ? implode("\n", $txt) : 'keine Daten');
            $quellen[] = 'Schicht';
        } catch (Throwable) {
            // table missing → section skipped
        }
    }

    // Cost-center hours (current month) — requires accounting rights.
    if (function_exists('hat_recht')
        && (hat_recht('accounting.view') || hat_recht('accounting.export'))) {
        try {
            $zeilen = pdo()->query(
                "SELECT COALESCE(CostCenter, 'kino') AS cc,
                        COALESCE(SUM(GREATEST(TIMESTAMPDIFF(SECOND, GestartetAm,
                            COALESCE(BeendetAm, NOW())) - PauseSekunden, 0)), 0) AS sek
                   FROM MitarbeiterZeiterfassung
                  WHERE DATE_FORMAT(GestartetAm, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')
                  GROUP BY COALESCE(CostCenter, 'kino')"
            )->fetchAll(PDO::FETCH_ASSOC);
            $txt = [];
            foreach ($zeilen as $z) {
                $txt[] = '- ' . $z['cc'] . ': '
                    . number_format(((int)$z['sek']) / 3600, 1, ',', '.')
                    . ' Std (laufender Monat)';
            }
            $teile[] = "## Kostenstellen (Stunden)\n" . ($txt !== [] ? implode("\n", $txt) : 'keine Daten');
            $quellen[] = 'MitarbeiterZeiterfassung';
        } catch (Throwable) {
            // table missing → section skipped
        }
    }

    // Knowledge base — visibility filter lives inside rag_suche() (S6c).
    if ($frage !== '') {
        try {
            $rag = rag_kontext_mit_quellen($frage, 'de');
            if (($rag['kontext'] ?? '') !== '') {
                $teile[] = "## Wissensbasis\n" . $rag['kontext'];
                foreach (($rag['quellen'] ?? []) as $q) {
                    $quellen[] = (string)$q;
                }
            }
        } catch (Throwable) {
            // RAG unavailable → chat continues without it
        }
    }

    return ['kontext' => implode("\n\n", $teile), 'quellen' => array_values(array_unique($quellen))];
}
