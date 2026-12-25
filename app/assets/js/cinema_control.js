/* ===========================================================================
 * CINEHAUS — Cinema Control Center client (Rev. 71, Slices S5/S6).
 * Vanilla JS, no dependencies. One-touch POSTs to the JSON API endpoint
 * (`?seite=cinema_control&api=action`) with the session CSRF token.
 * 5-second state polling refreshes the hall-tile state badges.
 * =========================================================================== */
(function () {
    'use strict';

    var csrfEl = document.getElementById('cc-csrf');
    var endpointEl = document.getElementById('cc-endpoint');
    if (!csrfEl || !endpointEl) {
        return;
    }
    var token = csrfEl.value;
    var endpoint = endpointEl.value;

    function postForm(payload) {
        var body = new URLSearchParams();
        body.set('csrf_token', token);
        Object.keys(payload).forEach(function (key) {
            if (payload[key] !== undefined && payload[key] !== null) {
                body.set(key, String(payload[key]));
            }
        });
        return fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        }).then(function (resp) {
            return resp.json().catch(function () { return { ok: false }; });
        });
    }

    // --- one-touch hardware controls ---------------------------------------
    document.addEventListener('click', function (event) {
        var hw = event.target.closest('[data-cc-hw]');
        if (hw) {
            postForm({
                action: 'hw',
                id_saal: hw.getAttribute('data-hall'),
                device: hw.getAttribute('data-device'),
                command: hw.getAttribute('data-command')
            }).then(function () { window.location.reload(); });
            return;
        }
        var act = event.target.closest('[data-cc-action]');
        if (act) {
            postForm({
                action: act.getAttribute('data-cc-action'),
                type: act.getAttribute('data-type')
            }).then(function () { window.location.reload(); });
            return;
        }
        var scenario = event.target.closest('[data-cc-scenario]');
        if (scenario) {
            postForm({
                action: scenario.getAttribute('data-cc-scenario'),
                scenario: scenario.getAttribute('data-scenario')
            }).then(function () { window.location.reload(); });
        }
    });

    // --- forms (announcement, handover, override) ---------------------------
    document.querySelectorAll('[data-cc-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var payload = { action: form.getAttribute('data-cc-form') };
            if (form.getAttribute('data-type')) {
                payload.type = form.getAttribute('data-type');
            }
            new FormData(form).forEach(function (value, key) {
                payload[key] = value;
            });
            postForm(payload).then(function () { window.location.reload(); });
        });
    });

    // --- 5-second state polling: refresh hall tile badges -------------------
    function poll() {
        if (document.hidden) {
            return;
        }
        var stateUrl = endpoint.replace('api=action', 'api=state');
        fetch(stateUrl, { credentials: 'same-origin' })
            .then(function (resp) { return resp.json(); })
            .then(function (data) {
                if (!data || !Array.isArray(data.halls)) {
                    return;
                }
                data.halls.forEach(function (hall) {
                    var tile = document.querySelector(
                        '.ch-cc-tile[data-hall="' + hall.hall_id + '"]');
                    if (!tile) {
                        return;
                    }
                    var badge = tile.querySelector('.ch-cc-badge');
                    if (badge && hall.state) {
                        badge.textContent = hall.state;
                    }
                });
            })
            .catch(function () { /* offline — next tick retries */ });
    }
    setInterval(poll, 5000);
}());
