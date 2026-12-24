/**
 * CINEHAUS – Minimal-Einwilligungsbanner (Rev. 11, Kapitel 8 der
 * Verbesserungs-Doku; Kundenauftrag „Cookiebanner Datenerhebung").
 *
 * - Zeigt beim Erstbesuch ein Banner mit 4 Kategorien
 *   (Notwendig [immer an] / Funktional / Statistik / Marketing).
 * - Wahl wird in localStorage (`ch_consent`) gespeichert, 180 Tage gültig.
 * - Gleichwertige Buttons: „Alle erlauben" / „Alle ablehnen" / „Auswahl speichern".
 * - Ohne Einwilligung werden KEINE externen Inhalte geladen. (Rev. 24: Die
 *   ehemalige YouTube-Trailer-Funktion wurde entfernt; der-banner bleibt für
 *   künftige optionale External-Inhalte bestehen.)
 * - Degradieren ohne JS: Banner erscheint nicht, Seite bleibt nutzbar.
 */
(function () {
    'use strict';

    var SCHLUESSEL = 'ch_consent';
    var GUETIG_TAGE = 180;

    function leseConsent() {
        try {
            var roh = window.localStorage.getItem(SCHLUESSEL);
            if (!roh) { return null; }
            var daten = JSON.parse(roh);
            var zeit = new Date(daten.zeit).getTime();
            if (isNaN(zeit) || (Date.now() - zeit) > GUETIG_TAGE * 24 * 60 * 60 * 1000) {
                return null;   // abgelaufen → erneut fragen
            }
            return daten.wahl || null;
        } catch (err) {
            return null;
        }
    }

    function schreibeConsent(wahl) {
        try {
            window.localStorage.setItem(SCHLUESSEL, JSON.stringify({
                wahl: wahl,
                zeit: new Date().toISOString()
            }));
        } catch (err) { /* Speicher voll/privater Modus – Banner bleibt sichtbar */ }
        // Merkmal für styles/Analyse: Banner war da, Wahl getroffen.
        document.documentElement.setAttribute('data-ch-consent',
            wahl.statistik || wahl.marketing ? 'mit-einwilligung' : 'nur-notwendig');
    }

    function baueBanner() {
        var flaeche = document.createElement('div');
        flaeche.className = 'ch-consent';
        flaeche.setAttribute('role', 'region');
        flaeche.setAttribute('aria-label', 'Einwilligungen verwalten');
        flaeche.innerHTML =
            '<div class="ch-consent__box">' +
                '<p class="ch-consent__titel">Datenschutz-Einwilligung</p>' +
                '<p class="ch-consent__text">Wir verwenden technische Cookies für den Betrieb ' +
                '(Anmeldung, Sitzplanung). Statistik- und Marketing-Inhalte laden wir nur mit ' +
                'Ihrer Einwilligung. Details in der ' +
                '<a href="index.php?seite=datenschutz">Datenschutzerklärung</a>.</p>' +
                '<fieldset class="ch-consent__kategorien">' +
                    '<legend>Kategorien</legend>' +
                    '<label><input type="checkbox" checked disabled> Notwendig (immer)</label>' +
                    '<label><input type="checkbox" data-kat="funktional"> Funktional</label>' +
                    '<label><input type="checkbox" data-kat="statistik"> Statistik</label>' +
                    '<label><input type="checkbox" data-kat="marketing"> Marketing</label>' +
                '</fieldset>' +
                '<div class="ch-consent__aktionen">' +
                    '<button type="button" class="ch-btn ch-btn--primary" data-wahl="alle">Alle erlauben</button>' +
                    '<button type="button" class="ch-btn" data-wahl="keine">Alle ablehnen</button>' +
                    '<button type="button" class="ch-btn" data-wahl="auswahl">Auswahl speichern</button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(flaeche);

        function CheckboxeSammeln() {
            var kaestchen = flaeche.querySelectorAll('input[data-kat]');
            var wahl = { notwendig: true, funktional: false, statistik: false, marketing: false };
            kaestchen.forEach(function (k) {
                wahl[k.getAttribute('data-kat')] = k.checked;
            });
            return wahl;
        }

        flaeche.addEventListener('click', function (ev) {
            var knopf = ev.target.closest('button[data-wahl]');
            if (!knopf) { return; }
            var modus = knopf.getAttribute('data-wahl');
            var wahl;
            if (modus === 'alle') {
                wahl = { notwendig: true, funktional: true, statistik: true, marketing: true };
            } else if (modus === 'keine') {
                wahl = { notwendig: true, funktional: false, statistik: false, marketing: false };
            } else {
                wahl = CheckboxeSammeln();
            }
            schreibeConsent(wahl);
            flaeche.remove();
        });
    }

    function starte() {
        if (leseConsent() !== null) {
            // Bereits gültige Wahl vorhanden – Attribut für styles setzen.
            var alt = leseConsent();
            document.documentElement.setAttribute('data-ch-consent',
                (alt && (alt.statistik || alt.marketing)) ? 'mit-einwilligung' : 'nur-notwendig');
            return;
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', baueBanner);
        } else {
            baueBanner();
        }
    }

    starte();
})();