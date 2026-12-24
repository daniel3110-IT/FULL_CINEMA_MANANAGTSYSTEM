// Kombi-Builder (Rev. 8, Phase 2.4): Live-Zwischensumme aus
//   Sitzen (seats.js markiert .sitz-gewaehlt mit data-preis)
// + Snack-Auswahl (selects name="snack[ID]" mit data-preis).
// Der Gutschein wird NICHT client-seitig abgezogen – er wird beim Buchen
// server-seitig geprüft und eingelöst (siehe includes/gutschein.php).
(function () {
    'use strict';

    var anzeige = document.getElementById('kombi-summe');
    if (!anzeige) {
        return;
    }

    function sitzeSumme() {
        var summe = 0;
        var sitze = document.querySelectorAll('.sitz-gewaehlt[data-preis]');
        Array.prototype.forEach.call(sitze, function (btn) {
            // Rev. 69 (Slice 4): apply the selected per-seat tariff factor
            // and honour the German decimal comma in data-preis.
            var faktor = 1;
            var schluessel = btn.getAttribute('data-sitz');
            var sel = schluessel ? document.querySelector('select[name="tarife[' + schluessel + ']"]') : null;
            if (sel && sel.options[sel.selectedIndex]) {
                faktor = parseFloat(sel.options[sel.selectedIndex].getAttribute('data-faktor')) || 1;
            }
            summe += (parseFloat(String(btn.dataset.preis).replace(',', '.')) || 0) * faktor;
        });
        return summe;
    }

    function snackSumme() {
        var summe = 0;
        var mengen = document.querySelectorAll('select[name^="snack["][data-preis]');
        Array.prototype.forEach.call(mengen, function (sel) {
            var menge = parseInt(sel.value, 10) || 0;
            var preis = parseFloat(sel.dataset.preis) || 0;
            summe += menge * preis;
        });
        return summe;
    }

    function euro(betrag) {
        return betrag.toFixed(2).replace('.', ',') + ' €';
    }

    function render() {
        var sitze = sitzeSumme();
        var snacks = snackSumme();
        var summe = sitze + snacks;

        if (summe === 0) {
            anzeige.textContent = 'Noch nichts ausgewählt – Sitze und/oder Snacks wählen.';
            return;
        }

        var teile = [];
        if (sitze > 0) {
            teile.push('Sitze: ' + euro(sitze));
        }
        if (snacks > 0) {
            teile.push('Snacks/Getränke: ' + euro(snacks));
        }
        anzeige.innerHTML = '<strong>' + teile.join(' + ') + ' = Zwischensumme: ' +
            euro(summe) + '</strong><br>' +
            '<small>Der Gutscheinabzug wird bei der Buchung server-seitig geprüft und angerechnet.</small>';
    }

    // Sitze werden von seats.js per Klick umgeschaltet → delegiert lauschen.
    document.addEventListener('click', function (event) {
        if (event.target.closest && event.target.closest('.sitz')) {
            window.setTimeout(render, 0);
        }
    });
    document.addEventListener('change', function (event) {
        var ziel = event.target;
        if (
            ziel && ziel.name
            && (ziel.name.indexOf('snack[') === 0 || ziel.name.indexOf('tarife[') === 0)
        ) {
            render();
        }
    });

    render();
})();