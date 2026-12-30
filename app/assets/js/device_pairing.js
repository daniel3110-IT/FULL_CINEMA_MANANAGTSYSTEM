/**
 * Rev. 114: Shared device pairing + heartbeat worker for POS and Display
 * clients (multi-instance isolation).
 *
 * - Pairing mode: polls `?seite=api_device_public&action=status&key=…` every
 *   3 seconds; as soon as the admin approves the key the client redirects to
 *   `?seite=pos&device=pos-0001` / `?seite=display&device=disp-0001`.
 * - Registered mode: stores the device ID in tab-scoped sessionStorage (no
 *   shared cookies — multiple tabs run different devices concurrently) and
 *   sends `action=heartbeat` every 15 seconds.
 */
(function () {
    'use strict';

    var API = '?seite=api_device_public';
    var STORE_DEVICE = 'cinehaus_device_id';
    var STORE_TYPE = 'cinehaus_device_type';
    var HEARTBEAT_MS = 15000;
    var POLL_MS = 3000;

    function postJson(url, body) {
        return fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body || {}),
            cache: 'no-store',
        }).then(function (r) { return r.json(); });
    }

    /* ---- Registered mode: heartbeat worker -------------------------------- */
    function startHeartbeat(deviceId) {
        function beat() {
            postJson(API + '&action=heartbeat', { device_id: deviceId })
                .catch(function () { /* retry on next interval */ });
        }
        beat();
        window.setInterval(beat, HEARTBEAT_MS);
    }

    /* ---- Pairing mode: poll for approval ----------------------------------- */
    function startApprovalPoll(registrationKey, deviceType, targetBase) {
        function poll() {
            fetch(API + '&action=status&key=' + encodeURIComponent(registrationKey), { cache: 'no-store' })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data && data.ok && data.status === 'registered' && data.device_id) {
                        try {
                            sessionStorage.setItem(STORE_DEVICE, data.device_id);
                            sessionStorage.setItem(STORE_TYPE, deviceType);
                        } catch (e) { /* ignore storage failures */ }
                        var url = targetBase + '&device=' + encodeURIComponent(data.device_id);
                        window.location.replace(url);
                        return;
                    }
                    window.setTimeout(poll, POLL_MS);
                })
                .catch(function () { window.setTimeout(poll, POLL_MS); });
        }
        poll();
    }

    /* ---- Bootstrap ---------------------------------------------------------- */
    function boot() {
        var root = document.querySelector('[data-device-root]');
        if (!root) {
            return;
        }
        var deviceId = (root.getAttribute('data-device-id') || '').trim();
        var pairKey = (root.getAttribute('data-pair-key') || '').trim();
        var deviceType = (root.getAttribute('data-device-type') || '').trim() || 'DISPLAY';
        var targetBase = (root.getAttribute('data-target') || '').trim()
            || (deviceType === 'POS' ? '?seite=pos' : '?seite=display');

        if (deviceId) {
            // Registered instance: tab-scoped device identity + heartbeat.
            try {
                sessionStorage.setItem(STORE_DEVICE, deviceId);
                sessionStorage.setItem(STORE_TYPE, deviceType);
            } catch (e) { /* ignore */ }
            startHeartbeat(deviceId);
        } else if (pairKey) {
            startApprovalPoll(pairKey, deviceType, targetBase);
        }
    }

    // Expose for other modules (renderer / tests).
    window.CineDevice = {
        heartbeat: startHeartbeat,
        poll: startApprovalPoll,
        storageKey: STORE_DEVICE,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
