<?php

/**
 * Controller: deals (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/deals.php.
 * Deals page (Rev. 8, Phase 2.2): filtered view of the same data as
 * the specials page (Special table, category 'deal') with screening count.
 *
 * Rev. 43 (RBAC Rule 4): Staff never see membership offers or CTAs.
 */

require_once __DIR__ . '/../includes/specials.php';
require_once __DIR__ . '/../includes/season.php';   // Rev. 25: season/target badges
require_once __DIR__ . '/../includes/members.php';   // Rev. 27: member offers

$deals = specials_aktive_mit_anzahl('deal');

// Rev. 43: membership section only for non-staff users
$user = benutzer();
$showMembershipSection = !ist_personal() && mitglied_programm_aktiv();
$mitgliedIstAktiv = $showMembershipSection ? mitglied_status(benutzer_id())['ist'] : false;
$mitgliederAngebote = $showMembershipSection ? mitglied_angebote_liste() : [];

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
