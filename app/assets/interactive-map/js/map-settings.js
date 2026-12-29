/**
 * Rev. 110: Settings drawer + audio controls — vanilla JS (no React).
 *
 * Wires the server-rendered drawer markup (`[data-imap-settings]`):
 *   Darstellung: labels · grid · icons · theme · detail (low/std/high)
 *   Ebenen: employee security layers (assembly/gate/lock/core/escape)
 *   Audio: mute + volume (window.CinehausIMapAudio)
 *   Ansicht: reset zoom
 *
 * Exposes window.CinehausIMapSettings = { mount, open, close, sync }.
 */
(function () {
    'use strict';

    var api = null;
    var root = null;
    var panel = null;

    function audio() { return window.CinehausIMapAudio || null; }
    function q(sel) { return root ? root.querySelector(sel) : null; }
    function qa(sel) {
        return root ? Array.prototype.slice.call(root.querySelectorAll(sel)) : [];
    }

    /** Refresh all controls from the current map state. */
    function sync() {
        if (!api || !root) { return; }
        var st = api.state;
        var map = { labels: st.labels !== false, grid: st.grid !== false, icons: !!st.icons, theme: st.theme === 'light' };
        qa('[data-imap-set]').forEach(function (el) {
            var key = el.getAttribute('data-imap-set');
            if (key === 'mute') {
                el.checked = !!(audio() && audio().isMuted());
            } else if (key === 'volume') {
                el.value = String(Math.round((audio() ? audio().getVolume() : 0.6) * 100));
            } else if (map[key] !== undefined) {
                el.checked = map[key];
            }
        });
        qa('[data-imap-detail-set]').forEach(function (b) {
            b.classList.toggle('is-active', b.getAttribute('data-imap-detail-set') === (st.detail || 'std'));
        });
        qa('[data-imap-set-layer]').forEach(function (el) {
            var layer = el.getAttribute('data-imap-set-layer');
            el.checked = st.layers[layer] !== false;
        });
        var vol = q('[data-imap-vol-label]');
        if (vol) { vol.textContent = (audio() ? Math.round(audio().getVolume() * 100) : 60) + '%'; }
        var muteBtn = q('[data-imap-audio-mute]');
        if (muteBtn) {
            var m = !!(audio() && audio().isMuted());
            muteBtn.classList.toggle('is-active', m);
            muteBtn.setAttribute('aria-pressed', m ? 'true' : 'false');
        }
    }

    function open() {
        if (!panel) { return; }
        sync();
        panel.hidden = false;
    }

    function close() {
        if (panel) { panel.hidden = true; }
    }

    function toggleAudioMute(on) {
        var a = audio();
        if (!a) { return; }
        a.setMuted(on === undefined ? !a.isMuted() : !!on);
        sync();
    }

    /** Wire all settings + audio controls after the core booted. */
    function mount(mapApi) {
        api = mapApi;
        root = api.root();
        if (!root) { return; }
        panel = q('[data-imap-settings]');

        qa('[data-imap-settings-open]').forEach(function (b) {
            b.addEventListener('click', function () { open(); });
        });
        qa('[data-imap-settings-close]').forEach(function (b) {
            b.addEventListener('click', close);
        });

        qa('[data-imap-set]').forEach(function (el) {
            var key = el.getAttribute('data-imap-set');
            var evt = (key === 'volume') ? 'input' : 'change';
            el.addEventListener(evt, function () {
                switch (key) {
                    case 'labels': api.setLabels(el.checked); break;
                    case 'grid': api.setGrid(el.checked); break;
                    case 'icons': api.setIcons(el.checked); break;
                    case 'theme': api.setTheme(el.checked ? 'light' : 'dark'); break;
                    case 'mute': toggleAudioMute(el.checked); return;
                    case 'volume':
                        if (audio()) { audio().setVolume(Number(el.value) / 100); }
                        var vol = q('[data-imap-vol-label]');
                        if (vol) { vol.textContent = el.value + '%'; }
                        return;
                    default: return;
                }
                sync();
            });
        });

        qa('[data-imap-detail-set]').forEach(function (b) {
            b.addEventListener('click', function () {
                api.setDetail(b.getAttribute('data-imap-detail-set'));
                sync();
            });
        });

        qa('[data-imap-set-layer]').forEach(function (el) {
            el.addEventListener('change', function () {
                var layer = el.getAttribute('data-imap-set-layer');
                api.setLayer(layer, el.checked);
                var twin = q('[data-imap-sec="' + layer + '"]');
                if (twin) { twin.checked = el.checked; }
                sync();
            });
        });

        qa('[data-imap-audio-mute]').forEach(function (b) {
            b.addEventListener('click', function () { toggleAudioMute(); });
        });

        qa('[data-imap-settings-reset]').forEach(function (b) {
            b.addEventListener('click', function () { api.resetView(); });
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && panel && !panel.hidden) { close(); }
        });

        sync();
    }

    window.CinehausIMapSettings = { mount: mount, open: open, close: close, sync: sync };
})();
