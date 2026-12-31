<?php

/**
 * Central route guard + login rate-limit + audit (Phase II S1-006, split from auth.php).
 */

declare(strict_types=1);

/**
 * Rev. 46 (K-3): central route guard — single source of truth for admin auth.
 *
 * Called by the front controller (index.php) for EVERY route BEFORE any layout
 * or page include. Policy:
 * - Routes listed in seiten_recht_map() are reachable with role 'mgmt' OR the
 *   mapped permission (RBAC union rule R-1/R-2); otherwise 403 (requireRecht).
 * - Admin routes (admin_*) WITHOUT a map entry are denied for everyone
 *   (default-deny) — a new admin page only opens after registering it here.
 * - All other routes are public here; their page-level guards stay in place.
 */
function route_guard(string $route): void
{
    // Rev. 83 (S8): POS kiosk lockdown — a kiosk session never leaves the POS scope
    // (not even for mgmt; exit requires a fresh non-kiosk login).
    if (!empty($_SESSION['kiosk']) && !in_array(
        $route,
        function_exists('kiosk_routen') ? kiosk_routen()
            : ['admin_pos', 'admin_pos_bon', 'admin_scan', 'login', 'logout', 'sso', 'sso_callback'],
        true
    )) {
        http_response_code(403);
        $t403 = e(__t('Zugriff verweigert (403)', 'Access denied (403)'));
        $tKiosk = e(__t(
            'Kiosk-Modus: nur das Kassensystem ist erreichbar.',
            'Kiosk mode: only the box office system is reachable.'
        ));
        echo '<main class="ch-container ch-stack"><h1>' . $t403 . '</h1>'
           . '<p>' . $tKiosk . '</p>'
           . '<p><a class="ch-btn ch-btn--primary" href="' . e(seite('admin_pos')) . '">'
           . e(__t('Zum Kassensystem', 'To the box office system')) . '</a></p></main>';
        exit;
    }
    // Rev. 92: Management Center (:8098, CINEHAUS_APP_MODE=admin) — an
    // unauthenticated visitor is sent to the dedicated employee login screen
    // instead of seeing a raw 403 error wall.
    // Rev. 94: the same applies to the POS Kiosk (:8099) and the
    // CinemaControlSystem Center (:8100) containers — previously an
    // unauthenticated visit there (e.g. opened directly, or an expired SSO
    // hand-off token) showed a raw 403 "Zugriff verweigert" instead of the
    // staff login form. After login the container lands on its own entry
    // route (admin_pos / cinema_control). The monolith keeps its 403 responses.
    $modusGuard = function_exists('app_modus') ? app_modus() : 'all';
    if ($route !== '' && in_array($modusGuard, ['admin', 'pos', 'control'], true)
        && benutzer() === null
        && !in_array($route, [
            'login', 'logout', 'sso', 'sso_callback',
            'chat_mgmt_send', 'chat_mgmt_status',
        ], true)) {
        $loginParams = ['rolle' => 'mitarbeiter'];
        $startRoute = function_exists('modus_start_route') ? modus_start_route() : 'management';
        if ($route !== $startRoute && $route !== 'management') {
            $loginParams['redirect'] = $route;
        }
        umleitung(seite('login', $loginParams));
    }
    // Rev. 83 (ADR-Rev83-02/03) + Rev. 92: the Admin-Interface route group now
    // follows RBAC — the dedicated local `cinewebadmin` account keeps access
    // and global admins ('mgmt') or a session holding the mapped permission are
    // admitted as well (Management Center integration of the Admin Interface).
    // Every other account stays denied (fail-closed).
    if (in_array($route, webadmin_seiten(), true)) {
        $webadminRecht = seiten_recht_map()[$route] ?? null;
        if (ist_webadmin()
            || hat_rolle('mgmt')
            || ($webadminRecht !== null && hat_recht($webadminRecht))) {
            return;
        }
        http_response_code(403);
        $t403 = e(__t('Zugriff verweigert (403)', 'Access denied (403)'));
        echo '<main class="ch-container ch-stack"><h1>' . $t403 . '</h1>'
           . '<p>' . e(__t(
               'Die Website-Administration ist dem Konto cinewebadmin oder einem Administrator vorbehalten.',
               'The website administration is reserved for the cinewebadmin account or an administrator.'
           )) . '</p>'
           . '<p><a class="ch-btn ch-btn--primary" href="'
           . e(seite('login', ['webadmin' => '1'])) . '">'
           . e(__t('Website-Admin-Anmeldung', 'Website-Admin sign-in')) . '</a> '
           . '<a class="ch-btn" href="' . e(seite('home')) . '">'
           . e(__t('Zur Startseite', 'Back to the home page')) . '</a></p></main>';
        exit;
    }
    if ($route === 'admin_launcher') {
        // Rev. 89: the unified app launcher is staff self-service — every staff
        // member (mitarbeiter/mgmt) may open it regardless of role seeds; the
        // entries themselves stay permission-filtered (service_launcher.php)
        // and controllers/admin_launcher.php guards with requireRolle().
        return;
    }
    if (!str_starts_with($route, 'admin_')) {
        return;
    }
    $permission = seiten_recht_map()[$route] ?? null;
    if ($permission === null) {
        error_log('route_guard: unregistrierte Admin-Route "' . $route . '" blockiert.');
        http_response_code(403);
        echo '<main class="ch-container ch-stack"><h1>Zugriff verweigert (403)</h1>'
           . '<p>Diese Admin-Interface-Seite ist nicht registriert.</p>'
           . '<p><a class="ch-btn" href="' . e(seite('home')) . '">Zur Startseite</a></p></main>';
        exit;
    }
    if (hat_rolle('mgmt') || hat_recht($permission)) {
        return;
    }
    requireRecht($permission);
}

// ---------------------------------------------------------------------------
// Rate-Limiting (FR-2): 5 Fehlversuche je E-Mail in 15 Minuten → Sperre
// ---------------------------------------------------------------------------

/** Fehlversuch protokollieren (E-Mail + IP). */
function login_versuch_registrieren(string $email, bool $erfolg): void
{
    $stmt = pdo()->prepare(
        'INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, ?)'
    );
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '?');
    $ok = (int)$erfolg;
    $stmt->execute([$email, $ip, $ok]);
}

/** Is the email currently locked (too many failed attempts)? */
function login_gesperrt(string $email): bool
{
    // Rev. P2 (S-04/Q-2): null-sicherer COUNT-Zugriff; zusaetzlich IP-Fenster,
    // so an attacker cannot permanently lock a single victim email.
    $stmt = pdo()->prepare(
        'SELECT COUNT(*) AS n FROM login_attempts
         WHERE email = ? AND success = 0 AND created_at > (NOW() - INTERVAL 15 MINUTE)'
    );
    $stmt->execute([$email]);
    $zeile = $stmt->fetch(PDO::FETCH_ASSOC);
    if ((int)(is_array($zeile) ? ($zeile['n'] ?? 0) : 0) >= 5) {
        return true;
    }
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '?');
    $stmtIp = pdo()->prepare(
        'SELECT COUNT(*) AS n FROM login_attempts
         WHERE ip_address = ? AND success = 0 AND created_at > (NOW() - INTERVAL 15 MINUTE)'
    );
    $stmtIp->execute([$ip]);
    $zeileIp = $stmtIp->fetch(PDO::FETCH_ASSOC);
    return (int)(is_array($zeileIp) ? ($zeileIp['n'] ?? 0) : 0) >= 20;
}

// ---------------------------------------------------------------------------
// Audit log (FR-4): who changed what
// ---------------------------------------------------------------------------

/** Record action in the audit log (user reference from session if present). */
function audit(string $aktion, string $objekt = '', string $detail = ''): void
{
    try {
        $stmt = pdo()->prepare(
            'INSERT INTO audit_log (member_id, action, object, detail) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([benutzer_id(), $aktion, $objekt, $detail]);
    } catch (PDOException) {
        // Audit must never break the main function – only log.
        error_log('Audit-Eintrag fehlgeschlagen: ' . $aktion . ' / ' . $objekt);
    }
}
