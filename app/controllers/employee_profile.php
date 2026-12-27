<?php

/**
 * Controller: employee_profile (Rev. 101) — single "Mein Profil" page.
 *
 * Merged profile page (client order): "Mein Profil" and "Mein Konto" live in
 * ONE page. It embeds the full employee self-service hub (controllers/
 * my_account.php: profile/contact/password forms, time clock-in/out, shift
 * roster, leave requests) AND the comprehensive read-only overview: personal
 * data, roles & permissions, personal vouchers, time entries/shift logs and
 * HR/contract metadata (OpenLDAP employee master, best effort).
 *
 * Access: requireRolle('mitarbeiter') — staff only. Server-side RBAC: the page
 * always renders the signed-in employee (self-service forms are self-only; no
 * client-supplied member id is accepted).
 *
 * Output: app/views/employee_profile.php
 */

declare(strict_types=1);

requireRolle('mitarbeiter');

// Rev. 101: self-service hub (POST actions + tabs): sets $essBenutzer, $essId,
// $essTabs, $essTab, $fehler, $erfolg, $profil, $zeitOffen, $zeitSumme,
// $schichten, $antraege, $urlaub, $meineRollen, $istLdapKonto, $renderView.
require __DIR__ . '/my_account.php';

require_once __DIR__ . '/../includes/employee_self_service.php';
require_once __DIR__ . '/../includes/time_tracking.php';

$profilZielId = (int)($essBenutzer['member_id'] ?? 0);

// Personal data: the auth row ($profil from my_account) + account creation date.
try {
    $stmt = pdo()->prepare('SELECT created_at FROM members WHERE member_id = ?');
    $stmt->execute([$profilZielId]);
    $profil['created_at'] = (string)($stmt->fetchColumn() ?: '');
} catch (Throwable) {
    $profil['created_at'] = '';
}

// Roles + effective permissions (role/department union).
$profilRollen = $meineRollen;
$profilRechte = array_keys(rechte_laden($profilZielId));
sort($profilRechte);
$profilVollzugriff = (string)($profil['role'] ?? '') === 'mgmt';

// Personal vouchers / staff discounts.
$profilGutscheine = [];
try {
    $stmt = pdo()->prepare(
        'SELECT id, code, type, value, status, redeemed_at
           FROM vouchers WHERE member_id = ? ORDER BY id DESC LIMIT 20'
    );
    $stmt->execute([$profilZielId]);
    $profilGutscheine = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable) {
    $profilGutscheine = [];
}

// Recent time entries (read-only log; clock-in/out lives in the ESS tab).
$profilZeitEintraege = time_tracking_entries($profilZielId, null, null, 15);

// View aliases — reuse the my_account data (single source of truth).
$profilZeitSumme    = $zeitSumme;
$profilZeitOffen    = $zeitOffen;
$profilSchichten    = $schichten;
$profilUrlaub       = $urlaub;
$profilAntraege     = $antraege;
$profilIstLdap      = $istLdapKonto;
$profilIstEigenes   = true;   // Rev. 101: merged page is strictly self-service.

// HR / contract metadata (OpenLDAP employee master, best effort).
$profilHr = [];
try {
    require_once __DIR__ . '/../includes/externe_portale.php';   // ist_ldap_benutzer()
    if (ist_ldap_benutzer($profilZielId)) {
        require_once __DIR__ . '/../includes/ldap_client.php';
        require_once __DIR__ . '/../includes/employee_ldap_admin.php';
        $uid = employee_member_ldap_uid($profilZielId);
        if ($uid !== '') {
            $ldapRes = (new LdapClient())->findePerson($uid);
            if (($ldapRes['ok'] ?? false) && is_array($ldapRes['data'] ?? null)) {
                $profilHr = $ldapRes['data'];
            }
        }
    }
} catch (Throwable) {
    $profilHr = [];
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
