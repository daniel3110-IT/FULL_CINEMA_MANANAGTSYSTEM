<?php

/**
 * Interaktive API-Doku „swagger-artig“ (Rev. 25, Kundenwunsch) — OHNE externe
 * CDNs/libraries (project convention). Shows all REST endpoints, can be
 * tested directly with token + parameters (fetch against index.php?endpunkt=…) and
 * formats the JSON response. Reference spec stays app/api/openapi.yaml.
 *
 * Aufruf im Browser: <Projektroot>/app/api/docs/index.php
 */

declare(strict_types=1);

$endpunkte = [
    'health'          => ['Beschreibung' => 'Status/Ping', 'Parameter' => []],
    'filme'           => ['Beschreibung' => 'Aktive Filme', 'Parameter' => []],
    'film'            => ['Beschreibung' => 'Filmdetail', 'Parameter' => ['id' => 'integer, Pflicht']],
    'saele'           => ['Beschreibung' => 'Säle/Kapazität/Pärchensitze', 'Parameter' => []],
    'specials'        => ['Beschreibung' => 'Aktive Specials/Deals', 'Parameter' => []],
    'vouchers'      => ['Beschreibung' => 'Gutschein-Status (ohne Codes)', 'Parameter' => []],
    'vorstellungen'   => ['Beschreibung' => 'Vorstellungen im Zeitraum', 'Parameter' => ['von' => 'JJJJ-MM-TT', 'bis' => 'JJJJ-MM-TT']],
    'reservierungen'  => ['Beschreibung' => 'Buchungsliste', 'Parameter' => ['von' => 'JJJJ-MM-TT', 'bis' => 'JJJJ-MM-TT']],
    'umsatz'          => ['Beschreibung' => 'Umsatz-Aggregat pro Tag', 'Parameter' => ['von' => '', 'bis' => '']],
    'lager'           => ['Beschreibung' => 'Snack-Sortiment', 'Parameter' => []],
    'benutzer'        => ['Beschreibung' => 'Benutzer (DSGVO-reduziert)', 'Parameter' => []],
    'zahlungen'       => ['Beschreibung' => 'Zahlungen je Anbieter/Status (Rev. 24)', 'Parameter' => ['von' => '', 'bis' => '']],
    'rechnungen'      => ['Beschreibung' => 'Rechnungs-/Belegdaten CRM/ERP (Rev. 24)', 'Parameter' => ['von' => '', 'bis' => '']],
    'mitglieder'      => ['Beschreibung' => 'Mitgliedschaften je Tarif/Status (Rev. 27)', 'Parameter' => ['status' => 'alle|aktiv|gekuendigt|abgelaufen']],
    'security'        => ['Beschreibung' => 'Sicherheits-Härtungsstatus ohne Secrets (Rev. 29)', 'Parameter' => []],
    'icons'           => ['Beschreibung' => 'Icon-Inventar des Sprites (Rev. 29)', 'Parameter' => []],
];
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>CINEHAUS REST-API – interaktive Doku</title>
<style>
    body { font-family: system-ui, sans-serif; margin: 0; background: #f6f7f9; color: #1c1e21; }
    header { background: #14161a; color: #fff; padding: 1rem 1.5rem; }
    header h1 { margin: 0 0 .25rem; font-size: 1.3rem; }
    header p { margin: 0; opacity: .8; font-size: .9rem; }
    main { max-width: 960px; margin: 1.5rem auto; padding: 0 1rem; }
    .karte { background: #fff; border-radius: 8px; padding: 1rem 1.25rem; margin-bottom: 1rem; box-shadow: 0 1px 3px rgb(0 0 0 / 8%); }
    label { display: block; font-weight: 600; margin: .6rem 0 .2rem; font-size: .9rem; }
    input, select { width: 100%; padding: .45rem .6rem; border: 1px solid #cfd4da; border-radius: 6px; font: inherit; }
    button { margin-top: .8rem; padding: .5rem 1.1rem; background: #1f6feb; color: #fff; border: 0; border-radius: 6px; font: inherit; cursor: pointer; }
    button:hover { background: #155abf; }
    pre { background: #14161a; color: #d5e6ff; padding: .8rem 1rem; border-radius: 8px; overflow-x: auto; font-size: .85rem; }
    table { width: 100%; border-collapse: collapse; font-size: .9rem; }
    td, th { border-bottom: 1px solid #e6e8eb; padding: .4rem .5rem; text-align: left; vertical-align: top; }
    code { background: #eef1f4; padding: .1rem .35rem; border-radius: 4px; }
    .fehler { color: #b00020; }
</style>
</head>
<body>
<header>
    <h1>CINEHAUS REST-API v1 — interaktive Doku &amp; Test</h1>
    <p>Authentifizierung per Header <code style="background:#333;color:#eee;">X-API-Token</code> · Rate-Limit 300/Min · Spezifikation: <code style="background:#333;color:#eee;">openapi.yaml</code></p>
</header>
<main>
    <section class="karte">
        <label for="token">API-Token (wird nur lokal im Browser verwendet)</label>
        <input id="token" type="password" placeholder="KINO_API_TOKEN-Wert" autocomplete="off">
        <label for="endpunkt">Endpunkt</label>
        <select id="endpunkt">
            <?php foreach ($endpunkte as $name => $info) : ?>
                <option value="<?= e($name) ?>"><?= e($name) ?> — <?= e($info['Beschreibung']) ?></option>
            <?php endforeach; ?>
        </select>
        <div id="param-bereich"></div>
        <button id="senden" type="button">Try it → GET ausführen</button>
        <p id="status" role="status"></p>
        <pre id="antwort">(noch keine Anfrage)</pre>
    </section>

    <section class="karte">
        <h2 style="margin-top:0;">Endpunkt-Übersicht</h2>
        <table>
            <thead><tr><th>Endpunkt</th><th>Beschreibung</th><th>Parameter</th></tr></thead>
            <tbody>
            <?php foreach ($endpunkte as $name => $info) : ?>
                <tr>
                    <td><code><?= e($name) ?></code></td>
                    <td><?= e($info['Beschreibung']) ?></td>
                    <td><?= e(implode(', ', array_keys($info['Parameter']))) ?: '—' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p style="font-size:.85rem;color:#555;">Statuscodes: 401 (Token fehlt/ungültig), 404 (unbekannter Endpunkt), 405 (nicht-GET), 429 (Rate-Limit), 503 (kein Token konfiguriert).</p>
    </section>
<script>
/* Rev. 25: minimal JS for try-it + dynamic parameter formulas (no libraries). */
const PARAM_ZU_ENDPUNKT = <?= json_encode(array_map(static fn ($i) => array_keys($i['Parameter']), $endpunkte), JSON_UNESCAPED_UNICODE) ?>;
const END_PUNKTE_LISTE = <?= json_encode(array_keys($endpunkte), JSON_UNESCAPED_UNICODE) ?>;
const auswahl = document.getElementById('endpunkt');
const paramBereich = document.getElementById('param-bereich');
const antwortFeld = document.getElementById('antwort');
const statusFeld = document.getElementById('status');

function parameterFelderZeichnen() {
    const idx = END_PUNKTE_LISTE.indexOf(auswahl.value);
    const schluessel = (PARAM_ZU_ENDPUNKT[idx] || []).filter(Boolean);
    paramBereich.innerHTML = '';
    for (const p of schluessel) {
        const label = document.createElement('label');
        label.textContent = p;
        const feld = document.createElement('input');
        feld.dataset.param = p;
        feld.placeholder = p === 'von' || p === 'bis' ? 'JJJJ-MM-TT' : 'z. B. 11';
        paramBereich.append(label, feld);
    }
}
auswahl.addEventListener('change', parameterFelderZeichnen);
parameterFelderZeichnen();

document.getElementById('senden').addEventListener('click', async function () {
    const token = document.getElementById('token').value.trim();
    if (!token) { statusFeld.innerHTML = '<span class="fehler">Bitte API-Token eingeben.</span>'; return; }
    const url = new URL('../index.php', window.location.href);
    url.searchParams.set('endpunkt', auswahl.value);
    paramBereich.querySelectorAll('input[data-param]').forEach(function (feld) {
        if (feld.value.trim() !== '') { url.searchParams.set(feld.dataset.param, feld.value.trim()); }
    });
    statusFeld.textContent = 'Sende Anfrage …';
    try {
        const res = await fetch(url.toString(), { headers: { 'X-API-Token': token } });
        const roh = await res.text();
        let schoen = roh;
        try { schoen = JSON.stringify(JSON.parse(roh), null, 2); } catch (e) { /* plaintext behalten */ }
        antwortFeld.textContent = schoen;
        statusFeld.textContent = 'HTTP ' + res.status + ' ' + res.statusText;
    } catch (err) {
        statusFeld.innerHTML = '<span class="fehler">Anfrage fehlgeschlagen: ' + String(err) + '</span>';
    }
});
</script></main>
</body>
</html>
