// Interaktiver Sitzplan: Sitze anklicken zum Auswählen/Abwählen,
// Auswahl + Preissumme werden live angezeigt und unsichtbar mit gesendet.
(function () {
    'use strict';

    var feld = document.getElementById('sitze-auswahl');
    var info = document.getElementById('auswahl-info');
    if (!feld || !info) {
        return;
    }

    var sitze = Array.prototype.slice.call(document.querySelectorAll('.sitz:not(.sitz-belegt)'));
    var gewaehlt = [];

    // Rev. 69 (Slice 4): per-seat ticket conditions (tariffs) — factors from the server.
    var tarifeBox = document.getElementById('sitze-konditionen');
    var tarifeEl = document.getElementById('sitze-konditionen-liste');
    var tarifeMap = {};
    try {
        tarifeMap = JSON.parse((tarifeBox && tarifeBox.getAttribute('data-tarife')) || '{}');
    } catch (err) { tarifeMap = {}; }
    var tarifeGewaehlt = {};

    function tarifFaktor(key) {
        var t = tarifeMap[key];
        return t ? (Number(t.faktor) || 1) : 1;
    }

    function tarifeRendern() {
        if (!tarifeEl) { return; }
        var keys = Object.keys(tarifeMap);
        if (!keys.length) { return; }
        if (gewaehlt.length === 0) {
            tarifeEl.innerHTML = '<p class="ch-text-muted">Sitze auswählen, um die Kondition (Erwachsen/Kind/Ermäßigt) zu setzen.</p>';
            return;
        }
        var html = '';
        gewaehlt.slice().sort(function (a, b) {
            var pa = String(a).split('-');
            var pb = String(b).split('-');
            var r = parseInt(pa[0], 10) - parseInt(pb[0], 10);
            return r !== 0 ? r : (parseInt(pa[1], 10) - parseInt(pb[1], 10));
        }).forEach(function (schluessel) {
            var akt = tarifeGewaehlt[schluessel] || 'erwachsen';
            var opts = '';
            keys.forEach(function (k) {
                opts += '<option value="' + k + '" data-faktor="' + (Number(tarifeMap[k].faktor) || 1) + '"' +
                    (k === akt ? ' selected' : '') + '>' + String(tarifeMap[k].label || k) + '</option>';
            });
            html += '<div class="ch-kondition-zeile">' +
                '<span class="ch-kondition-sitz">Sitz ' + schluessel + '</span>' +
                '<select class="ch-input" name="tarife[' + schluessel + ']" data-tarif-sitz="' + schluessel + '">' +
                opts + '</select></div>';
        });
        tarifeEl.innerHTML = html;
    }

    if (tarifeEl) {
        tarifeEl.addEventListener('change', function (ev) {
            var sel = ev.target;
            if (!sel || !sel.getAttribute('data-tarif-sitz')) { return; }
            tarifeGewaehlt[sel.getAttribute('data-tarif-sitz')] = sel.value;
            aktualisieren();
        });
    }

    function aktualisieren() {
        feld.value = gewaehlt.join(',');

        // Rev. 66 (Slice 5): contextual couple-seat sightline notice — visible
        // only while at least one Pärchensitz (data-sitztyp="paar") is selected.
        var hinweis = document.getElementById('paar-sicht-hinweis');
        if (hinweis) {
            var hatPaar = gewaehlt.some(function (schluessel) {
                var btn = document.querySelector('.sitz[data-sitz="' + schluessel + '"]');
                return btn && btn.getAttribute('data-sitztyp') === 'paar';
            });
            hinweis.hidden = !hatPaar;
        }

        tarifeRendern();

        var summe = 0;
        gewaehlt.forEach(function (schluessel) {
            var btn = document.querySelector('.sitz[data-sitz="' + schluessel + '"]');
            if (btn) {
                var basis = parseFloat(btn.dataset.preis.replace(',', '.')) || 0;
                summe += basis * tarifFaktor(tarifeGewaehlt[schluessel] || 'erwachsen');
            }
        });

        if (gewaehlt.length === 0) {
            info.textContent = 'Noch kein Sitz ausgewählt.';
        } else {
            // Rev. P2 (UI-10): natuerliche (numerische) Sortierung – vorher
            // sortierte die Standard-Sortierung lexikografisch ("1-10" vor "1-2").
            var sortiert = gewaehlt.slice().sort(function (a, b) {
                var pa = String(a).split('-');
                var pb = String(b).split('-');
                var reiheDiff = parseInt(pa[0], 10) - parseInt(pb[0], 10);
                return reiheDiff !== 0 ? reiheDiff : (parseInt(pa[1], 10) - parseInt(pb[1], 10));
            });
            info.innerHTML = '<strong>' + gewaehlt.length + '</strong> Sitz(e) ausgewählt: ' +
                sortiert.join(', ') +
                ' &nbsp;—&nbsp; Gesamt: <strong>' +
                summe.toFixed(2).replace('.', ',') + ' €</strong>';
        }
    }

    sitze.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var schluessel = btn.dataset.sitz;
            var index = gewaehlt.indexOf(schluessel);

            if (index === -1) {
                if (gewaehlt.length >= 10) {
                    info.innerHTML = '<span class="text-danger">Maximal 10 Sitze pro Reservierung.</span>';
                    return;
                }
                gewaehlt.push(schluessel);
                btn.classList.add('sitz-gewaehlt');
                btn.setAttribute('aria-pressed', 'true');
            } else {
                gewaehlt.splice(index, 1);
                btn.classList.remove('sitz-gewaehlt');
                btn.setAttribute('aria-pressed', 'false');
            }
            aktualisieren();
        });
    });

    // Rev. P2 (UI-7): Double-Submit-Schutz – Submit-Button nach dem ersten
    // Absenden deaktivieren, damit ein Doppelklick keine Doppelbuchung ausloest.
    var buchungsForm = feld.form;
    if (buchungsForm) {
        buchungsForm.addEventListener('submit', function () {
            var submitBtn = buchungsForm.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
            }
        });
    }

    aktualisieren();
})();