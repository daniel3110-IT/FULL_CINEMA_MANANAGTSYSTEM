/* ============================================================================
   CINEHAUS Kassensystem – POS workspace interaction (Rev. 68 / Slice 1)
   UI only: AJAX seat map load, seat selection state, tariff switching,
   cart rendering, payment form submit, Z-Report / Belege modal toggles.
   All prices are calculated server-side (api=preis).
   ============================================================================ */
(function () {
    'use strict';

    var root = document.querySelector('[data-pos-root]');
    if (!root) { return; }

    var apiUrl = root.getAttribute('data-api-url') || '?seite=admin_pos';
    var roster = document.getElementById('pos-initial-state');
    var state = { screening: null, sitze: [], auswahl: {}, snacks: {}, snacksMeta: {}, total: 0 };

    if (roster) {
        try {
            var initial = JSON.parse(roster.textContent || '{}');
            state.screening = initial.screening || null;
            state.sitze = initial.sitze || [];
            state.auswahl = initial.auswahl || {};
            state.snacksMeta = initial.snacksMeta || {};
        } catch (err) { /* ignore malformed state */ }
    }

    var seatmap = document.getElementById('pos-seatmap');
    var cartLines = document.getElementById('pos-cart-lines');
    var summeEl = document.getElementById('pos-summe');
    var nettoEl = document.getElementById('pos-netto');
    var ustEl = document.getElementById('pos-ust');
    var ustLabel = document.getElementById('pos-ust-label');
    var payform = document.getElementById('pos-payform');

    var TARIFE = ['erwachsen', 'kind', 'ermaessigt', 'gutschein'];
    var TARIF_LABELS = {
        erwachsen: 'Erwachsen', kind: 'kind', ermaessigt: 'Ermäßigt', gutschein: 'vouchers'
    };

    function euro(v) {
        return (Math.round((Number(v) || 0) * 100) / 100).toFixed(2).replace('.', ',') + ' €';
    }

    function esc(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function snackIds() {
        return Object.keys(state.snacks).filter(function (id) { return state.snacks[id] > 0; });
    }

    function sep() {
        return apiUrl.indexOf('?') === -1 ? '?' : '&';
    }

    function api(path, params) {
        var q = new URLSearchParams();
        Object.keys(params || {}).forEach(function (k) { q.append(k, params[k]); });
        return fetch(apiUrl + sep() + 'api=' + encodeURIComponent(path) + '&' + q.toString(), {
            credentials: 'same-origin'
        }).then(function (r) { return r.json(); });
    }

    function renderSeatmap() {
        if (!seatmap || !state.sitze.length) { return; }
        var rows = {};
        state.sitze.forEach(function (s) { (rows[s.reihe] = rows[s.reihe] || []).push(s); });
        var html = '';
        Object.keys(rows).sort(function (a, b) { return a - b; }).forEach(function (reihe) {
            html += '<div class="ch-pos-reihe"><span class="ch-pos-reihe__nr">' + reihe + '</span>';
            rows[reihe].sort(function (a, b) { return a.spalte - b.spalte; }).forEach(function (s) {
                var cls = 'ch-pos-sitz ';
                var disabled = '';
                if (s.status === 'belegt') { cls += 'ch-pos-sitz--belegt'; disabled = ' disabled'; }
                else if (s.status === 'gesperrt') { cls += 'ch-pos-sitz--gesperrt'; disabled = ' disabled'; }
                else { cls += 'ch-pos-sitz--frei'; }
                if (state.auswahl[s.key]) { cls += ' ch-pos-sitz--gewaehlt'; }
                html += '<button type="button" class="' + cls + '" data-seat="' + s.key + '"' +
                    ' data-preis="' + Number(s.preis).toFixed(2) + '"' +
                    ' data-klasse="' + s.klasse + '"' + disabled +
                    ' title="' + s.klasse + ' · ' + euro(s.preis) + '">' + s.spalte + '</button>';
            });
            html += '</div>';
        });
        seatmap.innerHTML = html;
    }

    function renderCart() {
        if (!cartLines) { return; }
        var keys = Object.keys(state.auswahl);
        if (!keys.length) {
            cartLines.innerHTML = '<p class="ch-pos-sub">Noch keine Sitze ausgewählt.</p>';
            return;
        }
        var html = '';
        keys.sort(function (a, b) {
            var pa = a.split('-').map(Number), pb = b.split('-').map(Number);
            return pa[0] - pb[0] || pa[1] - pb[1];
        }).forEach(function (key) {
            var tarif = state.auswahl[key] || 'erwachsen';
            var opts = '';
            TARIFE.forEach(function (t) {
                opts += '<option value="' + t + '"' + (t === tarif ? ' selected' : '') + '>' + TARIF_LABELS[t] + '</option>';
            });
            html += '<div class="ch-pos-cart__item">' +
                '<span class="ch-pos-cart__item-name">Sitz ' + key + '</span>' +
                '<select class="ch-pos-input ch-pos-input--sm" data-tarif="' + key + '">' + opts + '</select>' +
                '</div>';
        });
        cartLines.innerHTML = html;
    }

    // Rev. 69 (Slice 1): live snack cart lines (qty −/+; server recalculates prices).
    function renderCartSnacks() {
        var box = document.getElementById('pos-cart-snacks');
        if (!box) { return; }
        var ids = snackIds();
        if (!ids.length) { box.innerHTML = ''; return; }
        var html = '';
        ids.forEach(function (id) {
            var meta = state.snacksMeta[id] || { name: 'Snack ' + id, preis: 0 };
            html += '<div class="ch-pos-cart__item">' +
                '<span class="ch-pos-cart__item-name">' + esc(meta.name) +
                ' <small>(' + euro(meta.preis) + ')</small></span>' +
                '<span class="ch-pos-cart__qty">' +
                '<button type="button" class="ch-pos-btn ch-pos-btn--small" data-snack-dec="' + esc(id) + '" aria-label="weniger">−</button>' +
                '<strong>' + (state.snacks[id] || 0) + '</strong>' +
                '<button type="button" class="ch-pos-btn ch-pos-btn--small" data-snack-inc="' + esc(id) + '" aria-label="mehr">+</button>' +
                '</span></div>';
        });
        box.innerHTML = html;
    }

    function refreshCart() {
        renderSeatmap();
        renderCart();
        renderCartSnacks();
        var keys = Object.keys(state.auswahl);
        var snIds = snackIds();
        if ((keys.length && !state.screening) || (!keys.length && !snIds.length)) {
            state.total = 0;
            if (summeEl) { summeEl.textContent = '— €'; }
            if (nettoEl) { nettoEl.textContent = '–'; }
            if (ustEl) { ustEl.textContent = '–'; }
            return;
        }
        var qs = new URLSearchParams();
        if (state.screening && keys.length) {
            qs.append('screening', state.screening.id);
        }
        keys.forEach(function (k) {
            qs.append('sitze[]', k);
            qs.append('tarife[' + k + ']', state.auswahl[k] || 'erwachsen');
        });
        snIds.forEach(function (id) {
            qs.append('snacks[' + id + ']', state.snacks[id]);
        });
        fetch(apiUrl + sep() + 'api=preis', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: qs.toString()
        }).then(function (r) { return r.json(); }).then(function (data) {
            if (!data || !data.ok) { return; }
            state.total = Number(data.summe) || 0;
            if (summeEl) { summeEl.textContent = euro(data.summe); }
            if (nettoEl) { nettoEl.textContent = euro(data.netto); }
            if (ustEl) { ustEl.textContent = euro(data.ust); }
            if (ustLabel) { ustLabel.textContent = 'USt. (' + Number(data.ustSatz || 0).toFixed(0) + ' %)'; }
        }).catch(function () { /* totals keep previous value */ });
    }

    function showSeatmapError(msg) {
        if (!seatmap) { return; }
        seatmap.innerHTML = '<p class="ch-pos-sub">' + esc(msg) + '</p>';
    }

    function loadScreening(id) {
        api('seatmap', { screening: id }).then(function (data) {
            if (!data || !data.ok) {
                showSeatmapError((data && data.fehler) || 'Vorstellung konnte nicht geladen werden.');
                return;
            }
            state.screening = data.screening;
            state.sitze = data.sitze || [];
            state.auswahl = {};
            document.querySelectorAll('.ch-pos-vorstellung').forEach(function (a) {
                a.classList.toggle('is-active', Number(a.getAttribute('data-screening')) === Number(id));
            });
            refreshCart();
        }).catch(function () {
            showSeatmapError('Saalplan konnte nicht geladen werden – bitte Verbindung prüfen.');
        });
    }

    // Showtime click -> AJAX seat map without page reload
    document.querySelectorAll('.ch-pos-vorstellung').forEach(function (a) {
        a.addEventListener('click', function (ev) {
            ev.preventDefault();
            loadScreening(a.getAttribute('data-screening'));
        });
    });

    // Auto-load: no showtime chosen yet -> open the first one so the seat map
    // fills itself without an extra click.
    if (!state.screening) {
        var ersteVorstellung = document.querySelector('.ch-pos-vorstellung');
        if (ersteVorstellung) {
            loadScreening(ersteVorstellung.getAttribute('data-screening'));
        }
    }

    // Seat click toggle
    if (seatmap) {
        seatmap.addEventListener('click', function (ev) {
            var btn = ev.target.closest('.ch-pos-sitz');
            if (!btn || btn.disabled) { return; }
            var key = btn.getAttribute('data-seat');
            if (state.auswahl[key]) { delete state.auswahl[key]; }
            else { state.auswahl[key] = 'erwachsen'; }
            refreshCart();
        });
    }

    // Per-seat tariff switch
    if (cartLines) {
        cartLines.addEventListener('change', function (ev) {
            var sel = ev.target.closest('[data-tarif]');
            if (!sel) { return; }
            state.auswahl[sel.getAttribute('data-tarif')] = sel.value;
            refreshCart();
        });
    }

    // Center view switch: seat map <-> concessions
    document.querySelectorAll('[data-pos-view]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var view = btn.getAttribute('data-pos-view');
            document.querySelectorAll('[data-pos-view]').forEach(function (b) {
                b.classList.toggle('is-active', b === btn);
            });
            var sp = document.getElementById('pos-view-saalplan');
            var sk = document.getElementById('pos-view-snacks');
            if (sp) { sp.hidden = view !== 'saalplan'; }
            if (sk) { sk.hidden = view !== 'snacks'; }
        });
    });

    function submitPayment(kind) {
        if (!payform) { return; }
        var keys = Object.keys(state.auswahl);
        var snIds = snackIds();
        if (!keys.length && !snIds.length) { return; }
        if (keys.length && !state.screening) { return; }
        var feld = function (name) {
            return payform.querySelector('input[name="' + name + '"]');
        };
        // Rev. 72 (Slice 1): null-safe form fill — a missing payform field must
        // never throw and silently abort the payment (Bar + Karte share this path).
        if (!feld('screening') || !feld('zahlungsart') || !feld('gegeben')) { return; }
        feld('screening').value = state.screening && keys.length ? state.screening.id : '0';
        feld('zahlungsart').value = kind;
        var gegeben = document.getElementById('pos-gegeben');
        feld('gegeben').value = kind === 'bar' && gegeben
            ? String(gegeben.value || '0').replace(',', '.')
            : '0';
        var sitzeBox = document.getElementById('pos-payform-sitze');
        var tarifeBox = document.getElementById('pos-payform-tarife');
        if (!sitzeBox || !tarifeBox) { return; }
        sitzeBox.innerHTML = '';
        tarifeBox.innerHTML = '';
        keys.forEach(function (key) {
            var i = document.createElement('input');
            i.type = 'hidden'; i.name = 'sitze[]'; i.value = key;
            sitzeBox.appendChild(i);
            var t = document.createElement('input');
            t.type = 'hidden'; t.name = 'tarife[' + key + ']';
            t.value = state.auswahl[key] || 'erwachsen';
            tarifeBox.appendChild(t);
        });
        var snackBox = document.getElementById('pos-payform-snacks');
        if (snackBox) {
            snackBox.innerHTML = '';
            snIds.forEach(function (id) {
                var s = document.createElement('input');
                s.type = 'hidden'; s.name = 'snacks[' + id + ']'; s.value = state.snacks[id];
                snackBox.appendChild(s);
            });
        }
        payform.submit();
    }

    // Rev. 69 (Slice 1): snack add/inc/dec (delegated) — prices stay server-side.
    function snackDelta(id, delta) {
        var qty = (state.snacks[id] || 0) + delta;
        if (qty <= 0) { delete state.snacks[id]; }
        else { state.snacks[id] = Math.min(qty, 10); }
        refreshCart();
    }
    document.addEventListener('click', function (ev) {
        var add = ev.target.closest('[data-snack-add]');
        if (add) { snackDelta(add.getAttribute('data-snack-add'), 1); return; }
        var inc = ev.target.closest('[data-snack-inc]');
        if (inc) { snackDelta(inc.getAttribute('data-snack-inc'), 1); return; }
        var dec = ev.target.closest('[data-snack-dec]');
        if (dec) { snackDelta(dec.getAttribute('data-snack-dec'), -1); return; }
    });

    // Rev. 69 (Slice 1): cash payment modal — tendered input, quick cash, change preview.
    var barGegeben = document.getElementById('pos-gegeben');
    var barRueckgeld = document.getElementById('pos-bar-rueckgeld');
    var barSumme = document.getElementById('pos-bar-summe');
    var barWarn = document.getElementById('pos-bar-warn');

    function updateBarPreview() {
        var given = Number((barGegeben && barGegeben.value) || 0) || 0;
        var diff = Math.round((given - (state.total || 0)) * 100) / 100;
        if (barRueckgeld) {
            barRueckgeld.textContent = given > 0 ? euro(Math.max(diff, 0)) : '— €';
        }
        if (barWarn) {
            if (given > 0 && diff < 0) {
                barWarn.hidden = false;
                barWarn.textContent = 'Der gegebene Betrag ist geringer als die Summe (' + euro(state.total) + ').';
            } else {
                barWarn.hidden = true;
                barWarn.textContent = '';
            }
        }
    }

    document.querySelectorAll('[data-pos-pay]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var kind = btn.getAttribute('data-pos-pay');
            if (kind !== 'bar') { submitPayment(kind); return; }
            var keys = Object.keys(state.auswahl);
            if (!keys.length && !snackIds().length) { return; }
            if (keys.length && !state.screening) { return; }
            if (barSumme) { barSumme.textContent = euro(state.total); }
            if (barGegeben) { barGegeben.value = ''; }
            updateBarPreview();
            openModal('pos-bar-modal');
        });
    });
    document.querySelectorAll('[data-quick-cash]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (!barGegeben) { return; }
            var q = b.getAttribute('data-quick-cash');
            if (q === 'exact') {
                barGegeben.value = (Math.round((state.total || 0) * 100) / 100).toFixed(2);
            } else {
                barGegeben.value = q;
            }
            updateBarPreview();
        });
    });
    if (barGegeben) { barGegeben.addEventListener('input', updateBarPreview); }
    var barSubmit = document.getElementById('pos-bar-submit');
    if (barSubmit) {
        barSubmit.addEventListener('click', function () {
            var given = Number((barGegeben && barGegeben.value) || 0) || 0;
            if (given + 0.0001 < (state.total || 0)) {
                updateBarPreview();
                return;
            }
            var m = document.getElementById('pos-bar-modal');
            if (m) { m.hidden = true; }
            submitPayment('bar');
        });
    }

    document.querySelectorAll('[data-pos-clear]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            state.auswahl = {};
            state.snacks = {};
            refreshCart();
        });
    });

    function openModal(id) {
        var m = document.getElementById(id);
        if (m) { m.hidden = false; }
    }
    document.querySelectorAll('[data-pos-zreport]').forEach(function (b) {
        b.addEventListener('click', function () { openModal('pos-zreport-modal'); });
    });
    document.querySelectorAll('[data-pos-belege]').forEach(function (b) {
        b.addEventListener('click', function () { openModal('pos-belege-modal'); });
    });
    document.querySelectorAll('[data-pos-close-modal]').forEach(function (b) {
        b.addEventListener('click', function () {
            var m = b.closest('.ch-modal');
            if (m) { m.hidden = true; }
        });
    });
    document.querySelectorAll('.ch-modal').forEach(function (m) {
        m.addEventListener('click', function (ev) { if (ev.target === m) { m.hidden = true; } });
    });

    // Rev. 66: snack catalogue filter — category chips + quick search (client-side).
    var snackSuche = document.getElementById('pos-snack-suche');
    var snackChips = document.querySelectorAll('[data-snack-filter]');
    var snackKat = 'alle';
    function snackKatalogFiltern() {
        var q = ((snackSuche && snackSuche.value) || '').trim().toLowerCase();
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
    }
    snackChips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            snackKat = chip.getAttribute('data-snack-filter') || 'alle';
            snackChips.forEach(function (c) { c.classList.toggle('is-active', c === chip); });
            snackKatalogFiltern();
        });
    });
    if (snackSuche) { snackSuche.addEventListener('input', snackKatalogFiltern); }

    if (state.sitze.length) { refreshCart(); }
})();

// Rev. 80: persist the film-select collapsed state across reloads (sessionStorage).
(function() {
    var toggle = document.getElementById('pos-filmselect-toggle');
    if (!toggle) return;
    var STORAGE_KEY = 'ch-pos-filmselect-collapsed';
    try {
        if (sessionStorage.getItem(STORAGE_KEY) === '1') {
            toggle.removeAttribute('open');
        }
    } catch (e) { /* storage may be unavailable */ }
    toggle.addEventListener('toggle', function() {
        try {
            sessionStorage.setItem(STORAGE_KEY, toggle.open ? '0' : '1');
        } catch (e) { /* ignore */ }
    });
})();

