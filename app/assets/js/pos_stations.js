/* ============================================================================
   CINEHAUS POS — context-scoped station rendering (Rev. 94)
   Selecting a station tab shows ONLY its panels ([data-pos-panel]) and hides
   every unrelated widget. The unified cart (right column) is never hidden.
   No business logic, no prices here — UI state only.
   ============================================================================ */
(function () {
    'use strict';

    var tabs = document.querySelectorAll('[data-pos-station]');
    if (!tabs.length) { return; }

    var panels = document.querySelectorAll('[data-pos-panel]');

    function setStation(station) {
        tabs.forEach(function (tab) {
            var aktiv = tab.getAttribute('data-pos-station') === station;
            tab.classList.toggle('is-active', aktiv);
            tab.setAttribute('aria-pressed', aktiv ? 'true' : 'false');
        });
        panels.forEach(function (panel) {
            var passt = panel.getAttribute('data-pos-panel') === station;
            panel.hidden = !passt;
        });
        try { localStorage.setItem('ch_pos_station', station); } catch (e) { /* ignore */ }
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            setStation(tab.getAttribute('data-pos-station'));
        });
    });

    var gemerkt = 'kasse';
    try { gemerkt = localStorage.getItem('ch_pos_station') || 'kasse'; } catch (e) { /* ignore */ }
    if (document.querySelector('[data-pos-station="' + gemerkt + '"]')) {
        setStation(gemerkt);
    } else {
        setStation('kasse');
    }
})();
