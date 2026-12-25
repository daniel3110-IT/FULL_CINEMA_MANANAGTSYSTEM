/* ============================================================================
   CINEHAUS Kassensystem – touch numpad, live search & category chips (Rev. 97)
   Numpad keys: 0-9, ",", "00", "C", "Qty ×", "Cash Given / Change €",
   "Custom Price €". Live search filters the unified Gastronomie catalog
   (drinks + snacks + food) in real time. No prices are computed here.
   ============================================================================ */
(function () {
    'use strict';

    var P = window.CHPos;
    var display = document.getElementById('pos-numpad-display');
    var status = document.getElementById('pos-numpad-status');
    var given = document.getElementById('pos-gegeben');
    if (!display) { return; }

    function setDisplay(v) { display.value = v; }

    document.querySelectorAll('[data-numpad-key]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var k = btn.getAttribute('data-numpad-key');
            if (k === 'C') { setDisplay(''); if (status) { status.textContent = ''; } return; }
            if (k === 'qty') {
                var val = Number((display.value || '0').replace(',', '.')) || 0;
                var n = Number((window.prompt('Menge (Qty):', '2') || '0').replace(',', '.'));
                if (n > 0) {
                    setDisplay((Math.round(val * n * 100) / 100).toFixed(2).replace('.', ','));
                }
                return;
            }
            if (k === 'cash' || k === 'price') {
                applyGiven(k === 'price');
                return;
            }
            var cur = display.value || '';
            if (k === ',') {
                if (cur.indexOf(',') === -1) { cur += cur ? ',' : '0,'; }
            } else {
                cur += k;
            }
            setDisplay(cur);
        });
    });

    function applyGiven(custom) {
        if (!given) { return; }
        var val = Number((display.value || '0').replace(',', '.')) || 0;
        given.value = String(val);
        given.dispatchEvent(new Event('input'));
        var total = P ? (Number(P.state.total) || 0) : 0;
        var diff = Math.max(0, val - total);
        if (status && P) {
            status.textContent = (custom ? 'Freier Preis · ' : 'Rückgeld: ') + P.euro(diff);
        }
    }

    // ---- Live search: filters the unified gastronomy catalog in real time ----
    var suche = document.getElementById('pos-live-search');
    var snackSuche = document.getElementById('pos-snack-suche');
    var snackKat = 'alle';

    function katalogFiltern() {
        if (!P) { return; }
        var q = ((suche && suche.value) || (snackSuche && snackSuche.value) || '')
            .trim().toLowerCase();
        document.querySelectorAll('.ch-pos-snack-group').forEach(function (gruppe) {
            var kat = gruppe.getAttribute('data-snack-group');
            var sichtbar = 0;
            gruppe.querySelectorAll('.ch-pos-snack').forEach(function (karte) {
                var zeigen = (snackKat === 'alle' || kat === snackKat)
                    && (q === '' || (karte.getAttribute('data-snack-search') || '').indexOf(q) !== -1);
                karte.hidden = !zeigen;
                if (zeigen) { sichtbar++; }
            });
            gruppe.hidden = sichtbar === 0;
        });
        // Ticket cards (film/showtime selector) are filtered by title too.
        document.querySelectorAll('.ch-pos-film').forEach(function (karte) {
            var titel = (karte.getAttribute('data-film-search') || karte.textContent || '')
                .toLowerCase();
            karte.hidden = !(snackKat === 'alle' || snackKat === 'tickets') || (q !== '' && titel.indexOf(q) === -1);
        });
    }

    document.querySelectorAll('[data-snack-filter], [data-cat-filter]').forEach(function (chip) {
        chip.addEventListener('click', function () {
            var wert = chip.getAttribute('data-snack-filter')
                || chip.getAttribute('data-cat-filter') || 'alle';
            // Chip "Tickets" / "Shop" switch the station panel instead of filtering.
            var stationJump = chip.getAttribute('data-cat-jump');
            if (stationJump) {
                var tab = document.querySelector('[data-pos-station="' + stationJump + '"]');
                if (tab) { tab.click(); }
                return;
            }
            snackKat = wert;
            document.querySelectorAll('[data-snack-filter], [data-cat-filter]').forEach(function (c) {
                c.classList.toggle('is-active', c === chip);
            });
            katalogFiltern();
        });
    });
    if (suche) { suche.addEventListener('input', katalogFiltern); }
    if (snackSuche) { snackSuche.addEventListener('input', katalogFiltern); }

    // ---- Table selector (restaurant station): Table 1-12 vs. Counter ----
    var tischWahl = document.getElementById('pos-table-select');
    if (tischWahl) {
        tischWahl.addEventListener('change', function () {
            var label = tischWahl.options[tischWahl.selectedIndex].text;
            if (P && window.CHPosToast) { window.CHPosToast('Tisch: ' + label, 'success'); }
            document.querySelectorAll('.ch-pos-table').forEach(function (t) {
                t.classList.toggle('is-selected', t.getAttribute('data-table') === tischWahl.value);
            });
        });
    }
})();

// Rev. 80: persist the film-select collapsed state across reloads (sessionStorage).
(function () {
    var toggle = document.getElementById('pos-filmselect-toggle');
    if (!toggle) { return; }
    var STORAGE_KEY = 'ch-pos-filmselect-collapsed';
    try {
        if (sessionStorage.getItem(STORAGE_KEY) === '1') {
            toggle.removeAttribute('open');
        }
    } catch (e) { /* storage may be unavailable */ }
    toggle.addEventListener('toggle', function () {
        try {
            sessionStorage.setItem(STORAGE_KEY, toggle.open ? '0' : '1');
        } catch (e) { /* ignore */ }
    });
})();
