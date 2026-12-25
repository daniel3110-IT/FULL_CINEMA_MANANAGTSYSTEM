/* ============================================================================
   CINEHAUS Kassensystem – checkout (Rev. 97)
   Cash modal, card payment and the JSON checkout (api=checkout) with toast
   notifications. The server stays the source of truth for all prices.
   Shared state comes from window.CHPos (pos_workspace.js).
   ============================================================================ */
(function () {
    'use strict';

    var P = window.CHPos;
    if (!P) { return; }
    var state = P.state;

    var barGegeben = document.getElementById('pos-gegeben');
    var barRueckgeld = document.getElementById('pos-bar-rueckgeld');
    var barSumme = document.getElementById('pos-bar-summe');
    var barWarn = document.getElementById('pos-bar-warn');

    /** Toast notification (bottom center) — replaces silent failures. */
    function toast(text, kind) {
        var box = document.getElementById('pos-toast');
        if (!box) {
            box = document.createElement('div');
            box.id = 'pos-toast';
            box.className = 'ch-pos-toast';
            box.setAttribute('role', 'status');
            document.body.appendChild(box);
        }
        box.textContent = text;
        box.classList.toggle('ch-pos-toast--error', kind === 'error');
        box.classList.toggle('ch-pos-toast--success', kind !== 'error');
        box.hidden = false;
        clearTimeout(toast._t);
        toast._t = setTimeout(function () { box.hidden = true; }, 4500);
    }
    window.CHPosToast = toast;

    /** Submit the cart to the JSON checkout endpoint. */
    function submitPayment(kind, givenValue) {
        var keys = Object.keys(state.auswahl);
        var snIds = P.snackIds();
        if (!keys.length && !snIds.length) {
            toast('Warenkorb ist leer.', 'error');
            return;
        }
        if (keys.length && !state.screening) {
            toast('Bitte zuerst eine Vorstellung wählen.', 'error');
            return;
        }
        var qs = new URLSearchParams();
        qs.append('csrf_token', P.root.getAttribute('data-csrf') || '');
        qs.append('zahlungsart', kind);
        qs.append('gegeben', String(givenValue == null ? 0 : givenValue).replace(',', '.'));
        qs.append('screening', state.screening && keys.length ? state.screening.id : '0');
        keys.forEach(function (k) {
            qs.append('sitze[]', k);
            qs.append('tarife[' + k + ']', state.auswahl[k] || 'erwachsen');
        });
        snIds.forEach(function (id) { qs.append('snacks[' + id + ']', state.snacks[id]); });

        fetch(P.apiUrl + P.sep() + 'api=checkout', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: qs.toString()
        }).then(function (r) { return r.json(); }).then(function (data) {
            if (!data || !data.success) {
                toast((data && data.error) || 'Zahlung fehlgeschlagen.', 'error');
                return;
            }
            var change = Number(data.change) || 0;
            toast((kind === 'bar' ? 'Barzahlung erfolgreich' : 'Kartenzahlung erfolgreich')
                + ' · Rückgeld: ' + P.euro(change) + ' · Beleg #' + data.receipt_id, 'success');
            state.auswahl = {};
            state.snacks = {};
            P.refreshCart();
            if (data.receipt_id) {
                var bonUrl = P.apiUrl.replace('seite=admin_pos', 'seite=admin_pos_bon')
                    + '&zahlung=' + encodeURIComponent(data.receipt_id);
                setTimeout(function () { window.location.href = bonUrl; }, 1500);
            }
        }).catch(function () {
            toast('Verbindungsfehler – Zahlung wurde nicht gespeichert.', 'error');
        });
    }

    function updateBarPreview() {
        var given = Number((barGegeben && barGegeben.value) || 0) || 0;
        var diff = Math.round((given - (state.total || 0)) * 100) / 100;
        if (barRueckgeld) {
            barRueckgeld.textContent = given > 0 ? P.euro(Math.max(diff, 0)) : '0,00 €';
        }
        if (barWarn) {
            if (given > 0 && diff < 0) {
                barWarn.hidden = false;
                barWarn.textContent = 'Der gegebene Betrag ist geringer als die Summe (' + P.euro(state.total) + ').';
            } else {
                barWarn.hidden = true;
                barWarn.textContent = '';
            }
        }
    }

    function openModal(id) {
        var m = document.getElementById(id);
        if (m) { m.hidden = false; }
    }

    document.querySelectorAll('[data-pos-pay]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var kind = btn.getAttribute('data-pos-pay');
            if (kind !== 'bar') { submitPayment(kind, 0); return; }
            var keys = Object.keys(state.auswahl);
            if (!keys.length && !P.snackIds().length) {
                toast('Warenkorb ist leer.', 'error');
                return;
            }
            if (keys.length && !state.screening) {
                toast('Bitte zuerst eine Vorstellung wählen.', 'error');
                return;
            }
            if (barSumme) { barSumme.textContent = P.euro(state.total); }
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
            var raw = (barGegeben && barGegeben.value) || '';
            var given = Number(String(raw).replace(',', '.')) || 0;
            // Rev. 97: amount given is optional — an empty field means "exact".
            if (raw === '' || given <= 0) { given = Number(state.total) || 0; }
            if (given + 0.0001 < (state.total || 0)) {
                updateBarPreview();
                return;
            }
            var m = document.getElementById('pos-bar-modal');
            if (m) { m.hidden = true; }
            submitPayment('bar', given);
        });
    }

    document.querySelectorAll('[data-pos-clear]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            state.auswahl = {};
            state.snacks = {};
            P.refreshCart();
        });
    });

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
})();
