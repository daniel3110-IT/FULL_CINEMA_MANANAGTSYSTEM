<?php

/**
 * Controller: admin_system (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_system.php.
 * Admin-Interface: System – Allgemeine Einstellungen (Rev. 23, Kundenwunsch).
 * - Central, GLOBALLY effective switches and source management – exclusively for
 *   the role 'mgmt' (never publicly visible):
 *   · KI & Chat-Icon: globaler Not-Aus (Default: aktiv). Deaktiviert blendet
 *     the chat icon across the entire public site and blocks
 *     Chat-Anfragen. Feineinstellung (Provider/Modell/Playground) bleibt unter
 *     Admin-Interface → KI.
 *   · RSS news: master switch + management of feed sources (create, edit,
 *     toggle individually, delete). Sources are stored as JSON in
 *     Konfiguration.rss_quellen – no schema change needed.
 * - The sections are collapsible (<details>, without JS) and the switches per
 *   Klick immediate (jeweils eigenes Formular + CSRF + Audit + PRG-Redirect).
 */

declare(strict_types=1);

requireRolle('mgmt');
require_once __DIR__ . '/../includes/ai.php';    // ki_aktiv()
require_once __DIR__ . '/../includes/rss.php';   // rss_quellen_liste()

$fehler = [];
$erfolg = [];

// Rev. 41: Docker-/Simulator-Steuerung entfernt – Container laufen
// exclusively via CLI or the CINEHAUS Control Center.

/** Config-Wert schreiben (idempotent; gleiche Technik wie admin_ai/admin_news). */
function system_config_speichern(string $schluessel, string $wert): void
{
    $stmt = pdo()->prepare(
        'INSERT INTO `configurations` (`key_name`, `value`) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
    );
    $stmt->execute([$schluessel, $wert]);
}

/** Discard RSS cache so source changes are visible immediately. */
function system_rss_cache_leeren(): void
{
    $datei = __DIR__ . '/../cache/rss_news.json';
    if (is_file($datei)) {
        @unlink($datei);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    // ===== Rev. 24: Zahlungs-Konfiguration (Admin-Interface → System → Bezahlung) =====
    if ($aktion === 'zahlung_speichern') {
        $anbieter = (string)($_POST['zahlung_anbieter'] ?? 'keine');
        $modus    = (string)($_POST['zahlung_modus'] ?? 'simulation');
        if (!in_array($anbieter, ['keine', 'paypal', 'stripe', 'kreditkarte'], true)) {
            $fehler[] = __t('Unbekannter Zahlungsanbieter.', 'Unknown payment provider.');
        } elseif (!in_array($modus, ['simulation', 'live'], true)) {
            $fehler[] = __t('Unbekannte Betriebsart (simulation|live).', 'Unknown operating mode (simulation|live).');
        } else {
            system_config_speichern('zahlung_anbieter', $anbieter);
            system_config_speichern('zahlung_modus', $modus);
            foreach (['sim_paypal_url', 'sim_stripe_url', 'sim_kreditkarte_url', 'paypal_live_base_url'] as $schluessel) {
                $wert = trim((string)($_POST[$schluessel] ?? ''));
                if ($wert !== '' && filter_var($wert, FILTER_VALIDATE_URL) !== false) {
                    system_config_speichern($schluessel, $wert);
                }
            }
            // Rev. 72 (Slice 2): company bank account + live payment provider self-service.
            // Secrets are NEVER stored — only the NAMES of the env variables (value in .env).
            $bankFelder = [
                'bank_kontoinhaber' => 120,
                'bank_name'         => 120,
                'bank_iban'         => 42,
                'bank_bic'          => 16,
            ];
            foreach ($bankFelder as $schluessel => $max) {
                $wert = mb_substr(trim((string)($_POST[$schluessel] ?? '')), 0, $max);
                system_config_speichern($schluessel, $wert);
            }
            foreach (
                ['paypal_client_id_env', 'paypal_client_secret_env', 'stripe_publishable_key_env',
                      'stripe_secret_key_env', 'kreditkarte_api_key_env'] as $schluessel
            ) {
                $envName = preg_replace(
                    '/[^A-Z0-9_]/',
                    '',
                    strtoupper((string)($_POST[$schluessel] ?? ''))
                ) ?: '';
                system_config_speichern($schluessel, $envName);
            }
            audit('system_einstellung_geaendert', 'zahlung', $anbieter . '/' . $modus);
            umleitung(seite('admin_system') . '&gespeichert=1');
        }
    }

    // ===== Rev. 24: E-Mail-Konfiguration =====
    if ($aktion === 'email_speichern') {
        $modus = (string)($_POST['mail_modus'] ?? 'simulation');
        if (!in_array($modus, ['php', 'smtp', 'simulation'], true)) {
            $fehler[] = __t(
                'Unbekannter E-Mail-Modus (php|smtp|simulation).',
                'Unknown email mode (php|smtp|simulation).'
            );
        } else {
            system_config_speichern('mail_modus', $modus);
            system_config_speichern(
                'mail_sim_url',
                rtrim(trim((string)($_POST['mail_sim_url'] ?? '')), '/') ?: 'http://localhost:8084'
            );
            system_config_speichern('mail_smtp_host', mb_substr(trim((string)($_POST['mail_smtp_host'] ?? '')), 0, 190));
            system_config_speichern('mail_smtp_port', (string)max(1, min(65535, (int)($_POST['mail_smtp_port'] ?? 587))));
            system_config_speichern('mail_smtp_user', mb_substr(trim((string)($_POST['mail_smtp_user'] ?? '')), 0, 190));
            system_config_speichern(
                'mail_smtp_pass_env',
                preg_replace('/[^A-Z0-9_]/', '', strtoupper((string)($_POST['mail_smtp_pass_env'] ?? ''))) ?: ''
            );
            $absender = trim((string)($_POST['mail_absender'] ?? ''));
            if ($absender !== '' && filter_var($absender, FILTER_VALIDATE_EMAIL) !== false) {
                system_config_speichern('mail_absender', $absender);
            }
            system_config_speichern(
                'mail_absender_name',
                mb_substr(trim((string)($_POST['mail_absender_name'] ?? '')), 0, 100)
            );
            audit('system_einstellung_geaendert', 'e-mail', 'Modus ' . $modus);
            umleitung(seite('admin_system') . '&gespeichert=1');
        }
    }

    // ===== Rev. 24: Beleg-/Firmenkonfiguration =====
    if ($aktion === 'receipts_speichern') {
        foreach (
            ['firma_name', 'firma_strasse', 'firma_ort', 'firma_land', 'firma_steuernr',
                  'firma_ust_id', 'firma_konto_iban', 'rechnung_prefix', 'buchung_prefix',
                  'kunden_prefix'] as $schluessel
        ) {
            $wert = mb_substr(trim((string)($_POST[$schluessel] ?? '')), 0, 100);
            if ($wert !== '') {
                system_config_speichern($schluessel, $wert);
            }
        }
        $satz = (float)($_POST['ust_satz_prozent'] ?? 19);
        if ($satz >= 0 && $satz <= 30) {
            system_config_speichern('ust_satz_prozent', (string)$satz);
        }
        system_config_speichern('beleg_mail_aktiv', isset($_POST['beleg_mail_aktiv']) ? '1' : '0');
        system_config_speichern('beleg_pdf_aktiv', isset($_POST['beleg_pdf_aktiv']) ? '1' : '0');
        audit('system_einstellung_geaendert', 'receipts', 'Firmendaten/Schalter aktualisiert');
        umleitung(seite('admin_system') . '&gespeichert=1');
    }

    // ===== Rev. 29: Sicherheits-Einstellungen (Header-Suite/HSTS/CSP) =====
    if ($aktion === 'security_speichern') {
        system_config_speichern('security_headers_aktiv', isset($_POST['security_headers_aktiv']) ? '1' : '0');
        system_config_speichern('security_hsts_aktiv', isset($_POST['security_hsts_aktiv']) ? '1' : '0');
        system_config_speichern('security_csp_aktiv', isset($_POST['security_csp_aktiv']) ? '1' : '0');
        audit(
            'system_einstellung_geaendert',
            'security',
            'headers=' . (isset($_POST['security_headers_aktiv']) ? 'an' : 'aus')
            . ' hsts=' . (isset($_POST['security_hsts_aktiv']) ? 'an' : 'aus')
            . ' csp=' . (isset($_POST['security_csp_aktiv']) ? 'an' : 'aus')
        );
        umleitung(seite('admin_system') . '&gespeichert=1');
    }

    // ===== Rev. 25: opening hours + Rev. 26 location text (footer) =====
    if ($aktion === 'oeffnung_speichern') {
        $text = mb_substr(trim((string)($_POST['oeffnung_zeit_text'] ?? '')), 0, 250);
        system_config_speichern('oeffnung_zeit_text', $text);
        // Rev. 26: location/parking note (new build commercial area between FFM and Bad Homburg)
        $standort = mb_substr(trim((string)($_POST['standort_info_text'] ?? '')), 0, 250);
        system_config_speichern('standort_info_text', $standort);
        audit(
            'system_einstellung_geaendert',
            'oeffnungszeiten_standort',
            ($text !== '' ? __t(
                'Öffnungszeiten gesetzt; ',
                'Opening hours set; '
            ) : '') . ($standort !== '' ? __t(
                'Standort gesetzt',
                'Location set'
            ) : __t(
                'Standort leer',
                'Location empty'
            ))
        );
        umleitung(seite('admin_system') . '&gespeichert=1');
    }

    // ===== Rev. 25: chatbot quick questions (prompt chips of the widget) =====
    if ($aktion === 'chat_vorschlaege_speichern') {
        $roh = trim((string)($_POST['ki_chat_vorschlaege'] ?? ''));
        $zeilen = array_values(array_filter(array_map('trim', preg_split('/[\r\n]+/', $roh) ?: [])));
        $liste = array_slice(array_map(static fn (string $z): string => mb_substr($z, 0, 120), $zeilen), 0, 8);
        system_config_speichern(
            'ki_chat_vorschlaege',
            (string)json_encode($liste, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
        audit('system_einstellung_geaendert', 'ki_chat_vorschlaege', count($liste) . ' Schnellfragen');
        umleitung(seite('admin_system') . '&gespeichert=1');
    }

    // ----- KI / Chat-Icon: globaler Ein-/Ausschalter (anklickbar) -----
    if ($aktion === 'ki_toggle') {
        $neu = ki_aktiv() ? '0' : '1';
        system_config_speichern('ki_aktiv', $neu);
        audit('system_einstellung_geaendert', 'ki_aktiv', $neu);
        umleitung(seite('admin_system') . '&gespeichert=1');   // PRG: frischer Konfig-Cache
    }

    // ----- RSS: Master-Schalter (anklickbar) -----
    if ($aktion === 'rss_master_toggle') {
        $neu = konfiguration('news_rss_aktiv', '0') === '1' ? '0' : '1';
        system_config_speichern('news_rss_aktiv', $neu);
        system_rss_cache_leeren();
        audit('system_einstellung_geaendert', 'news_rss_aktiv', $neu);
        umleitung(seite('admin_system') . '&gespeichert=1');
    }

    // ----- RSS: create or edit a source -----
    if ($aktion === 'rss_quelle_speichern') {
        $id    = (int)($_POST['quelle_id'] ?? 0);
        $name  = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 60);
        $url   = trim((string)($_POST['url'] ?? ''));
        $aktiv = isset($_POST['aktiv']);

        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            $fehler[] = __t(
                'Bitte eine gültige Feed-URL angeben (z. B. https://www.tagesschau.de/xml/rss2/).',
                'Please enter a valid feed URL (e.g. https://www.tagesschau.de/xml/rss2/).'
            );
        } elseif (mb_strlen($url) > 255) {
            $fehler[] = __t(
                'Die Feed-URL ist zu lang (max. 255 Zeichen).',
                'The feed URL is too long (max. 255 characters).'
            );
        } else {
            $quellen   = rss_quellen_liste();
            $neuerName = $name !== '' ? $name : (string)(parse_url($url, PHP_URL_HOST) ?: $url);
            if ($id > 0) {
                $gefunden = false;
                foreach ($quellen as &$q) {
                    if ($q['id'] === $id) {
                        $q['name']  = $neuerName;
                        $q['url']   = $url;
                        $q['aktiv'] = $aktiv;
                        $gefunden   = true;
                        break;
                    }
                }
                unset($q);
                if (!$gefunden) {
                    $fehler[] = __t(
                        'Feed-Quelle',
                        'Feed source'
                    ) . ' #' . $id . __t(
                        ' wurde nicht gefunden.',
                        ' was not found.'
                    );
                }
            } else {
                $naechsteId = 1;
                foreach ($quellen as $q) {
                    $naechsteId = max($naechsteId, $q['id'] + 1);
                }
                $quellen[] = ['id' => $naechsteId, 'name' => $neuerName, 'url' => $url, 'aktiv' => $aktiv];
            }
            if (!$fehler) {
                system_config_speichern(
                    'rss_quellen',
                    (string)json_encode($quellen, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                );
                system_rss_cache_leeren();
                audit('rss_quelle_gespeichert', $neuerName, ($id > 0 ? '#' . $id : 'neu') . ' ' . $url);
                umleitung(seite('admin_system') . '&gespeichert=1');
            }
        }
    }

    // ----- RSS: Quelle einzeln umschalten (anklickbar) -----
    if ($aktion === 'rss_quelle_toggle') {
        $id       = (int)($_POST['quelle_id'] ?? 0);
        $quellen  = rss_quellen_liste();
        $gefunden = false;
        foreach ($quellen as &$q) {
            if ($q['id'] === $id) {
                $q['aktiv'] = !$q['aktiv'];
                $gefunden   = true;
                break;
            }
        }
        unset($q);
        if (!$gefunden) {
            $fehler[] = __t(
                'Feed-Quelle',
                'Feed source'
            ) . ' #' . $id . __t(
                ' wurde nicht gefunden.',
                ' was not found.'
            );
        } else {
            system_config_speichern(
                'rss_quellen',
                (string)json_encode($quellen, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            );
            system_rss_cache_leeren();
            audit('rss_quelle_umschaltbar', '#' . $id);
            umleitung(seite('admin_system') . '&gespeichert=1');
        }
    }

    // ----- RSS: delete a source -----
    if ($aktion === 'rss_quelle_loeschen') {
        $id      = (int)($_POST['quelle_id'] ?? 0);
        $quellen = array_values(array_filter(
            rss_quellen_liste(),
            static fn (array $q): bool => $q['id'] !== $id
        ));
        system_config_speichern(
            'rss_quellen',
            (string)json_encode($quellen, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
        system_rss_cache_leeren();
        audit('rss_quelle_geloescht', '#' . $id);
        umleitung(seite('admin_system') . '&gespeichert=1');
    }
}

// ===== Rev. 66 (Slice 6): simulator container status (live health checks) =====

/** Probe a simulator base URL (short timeout); any HTTP response = online. */
function system_simulator_ping(string $url): array
{
    $ergebnis = ['url' => $url, 'status' => 'unbekannt', 'http' => 0, 'ms' => 0.0];
    if (trim($url) === '' || !function_exists('curl_init')) {
        return $ergebnis;
    }
    $start = microtime(true);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 3,
        CURLOPT_CONNECTTIMEOUT => 1,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $roh = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $ergebnis['ms'] = round((microtime(true) - $start) * 1000, 1);
    $ergebnis['http'] = $code;
    $ergebnis['status'] = ($roh !== false && $code > 0) ? 'online' : 'offline';
    return $ergebnis;
}

/**
 * Status of all configured simulation services/containers (checked live).
 * @return list<array{name:string,detail:string,url:string,status:string,http:int,ms:float}>
 */
function system_simulatoren_status(): array
{
    require_once __DIR__ . '/../includes/payments.php';   // zahlung_sim_url() + integrations
    $zeilen = [];

    // POS payment simulator container (simulations/services/pos_payment_simulator, --profile sim)
    $posUrl = simulator_basis_url(
        trim((string)(getenv('POS_SIM_BASE_URL') ?: 'http://127.0.0.1:9090')),
        'cinehaus-pos-simulator',
        9090,
        'http://127.0.0.1:9090'
    );
    $zeilen[] = ['name' => __t(
        'Zahlungssimulator-Container — Test & Status',
        'Payment simulator container — test & status'
    ), 'detail' => __t(
        'POS-Kartenzahlung (simulations/services/pos_payment_simulator)',
        'POS card payment (simulations/services/pos_payment_simulator)'
    )] + system_simulator_ping($posUrl);

    // Payment provider simulators (mode "simulation")
    foreach (['paypal' => 'PayPal', 'stripe' => 'Stripe', 'kreditkarte' => 'Kreditkarte'] as $key => $label) {
        $zeilen[] = ['name' => __t(
            'Bezahlung – Zahlungsanbieter ' . $label . ' · Simulation',
            'Payment – provider ' . $label . ' · simulation'
        ), 'detail' => __t(
            'Zahlungs-Simulator (/api/zahlung)',
            'payment simulator (/api/zahlung)'
        )] + system_simulator_ping(zahlung_sim_url($key));
    }

    // E-mail dispatch simulation
    $mailUrl = simulator_basis_url(
        (string)konfiguration('mail_sim_url', 'http://localhost:8184'),
        'cinehaus-sim-mail',
        8084,
        'http://localhost:8184'
    );
    $zeilen[] = ['name' => __t(
        'E-Mail-Versand Simulation',
        'E-mail dispatch simulation'
    ), 'detail' => __t(
        'Mail-Simulator (/api/send)',
        'mail simulator (/api/send)'
    )] + system_simulator_ping($mailUrl);

    return $zeilen;
}

/** Revision timestamp shown next to the simulator status. */
$simulatorenStand = date('d.m.Y H:i');

// ----- Anzeige-Daten -----
$kiAktiv        = ki_aktiv();                             // Default '1' (aktiv)
$simulatoren    = system_simulatoren_status();            // Rev. 66: live health status
$rssMasterAktiv = konfiguration('news_rss_aktiv', '0') === '1';
$rssQuellen     = rss_quellen_liste();
$rssBearbeitung = null;
if (isset($_GET['rss_edit'])) {
    foreach ($rssQuellen as $q) {
        if ($q['id'] === (int)$_GET['rss_edit']) {
            $rssBearbeitung = $q;
            break;
        }
    }
}

// G8-02 Phase 3: security status + display flag moved to the controller.
require_once __DIR__ . '/../includes/security.php';
$secStatus = sec_status();
$gespeichertFlag = isset($_GET['gespeichert']);

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
