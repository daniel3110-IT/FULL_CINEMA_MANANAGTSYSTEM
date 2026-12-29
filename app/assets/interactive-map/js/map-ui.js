/**
 * Rev. 109: UI layer of the unified CINEHAUS interactive map.
 *
 * Floor bar, zoom/reset buttons, quick filters, icon toggle, room inspector,
 * legend glyphs, employee security checkboxes and the public display mode
 * (cinema screens / digital signage: fullscreen + floor auto-cycle).
 */
(function () {
    'use strict';

    var api = null;
    var root = null;
    var cycleTimer = null;

    function lang() {
        return (document.documentElement.lang || 'de').slice(0, 2) === 'en' ? 'en' : 'de';
    }
    function $(sel) { return root ? root.querySelector(sel) : null; }
    function $all(sel) { return root ? Array.prototype.slice.call(root.querySelectorAll(sel)) : []; }

    /** Dictionary labels of the current page language (Rev. 109 payload). */
    function mapLabels() {
        var apiRef = window.CinehausIMap;
        var d = apiRef && apiRef.data ? apiRef.data() : null;
        return (d && d.labels) ? d.labels : null;
    }

    function buildFloorBar() {
        var bar = $('[data-imap-floorbar]');
        if (!bar || !api) { return; }
        bar.innerHTML = '';
        api.floors().forEach(function (f) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'imap-btn';
            b.setAttribute('data-imap-floor', f.key);
            b.textContent = lang() === 'en' ? f.en : f.de;
            b.addEventListener('click', function () { api.setFloor(f.key); });
            bar.appendChild(b);
        });
    }

    function fillLegend() {
        if (!window.CinehausIMapIcons) { return; }
        $all('[data-imap-legend-icon]').forEach(function (el) {
            if (el.getAttribute('data-filled') === '1') { return; }
            el.innerHTML = window.CinehausIMapIcons.glyphSvg(el.getAttribute('data-imap-legend-icon'));
            el.setAttribute('data-filled', '1');
        });
    }

    /** Called by the core after every render — refreshes active button states. */
    function sync(state) {
        $all('[data-imap-floor]').forEach(function (b) {
            b.classList.toggle('is-active', b.getAttribute('data-imap-floor') === state.floor);
        });
        $all('[data-imap-filter]').forEach(function (b) {
            b.classList.toggle('is-active', b.getAttribute('data-imap-filter') === state.filter);
        });
        var ic = $('[data-imap-icons]');
        if (ic) {
            ic.classList.toggle('is-active', state.icons);
            ic.setAttribute('aria-pressed', state.icons ? 'true' : 'false');
        }
        var lbl = mapLabels();
        var det = $('[data-imap-detail]');
        if (det) {
            var dNames = (lbl && lbl.detail) ? lbl.detail : (lang() === 'en'
                ? { low: 'Low', std: 'Standard', high: 'High' }
                : { low: 'Niedrig', std: 'Standard', high: 'Hoch' });
            det.textContent = 'Detail: ' + (dNames[state.detail] || dNames.std);
            det.classList.toggle('is-active', state.detail === 'high');
            det.setAttribute('aria-pressed', state.detail === 'high' ? 'true' : 'false');
        }
        var lb = $('[data-imap-labels]');
        if (lb) {
            lb.classList.toggle('is-active', state.labels !== false);
            lb.setAttribute('aria-pressed', state.labels !== false ? 'true' : 'false');
        }
        var th = $('[data-imap-theme]');
        if (th) {
            var tNames = (lbl && lbl.theme) ? lbl.theme : (lang() === 'en'
                ? { dark: 'Dark', light: 'OpenTopo' }
                : { dark: 'Dunkel', light: 'OpenTopo' });
            th.textContent = 'Design: ' + (tNames[state.theme] || tNames.dark);
            th.classList.toggle('is-active', state.theme === 'light');
            th.setAttribute('aria-pressed', state.theme === 'light' ? 'true' : 'false');
        }
    }

    function facts(rows) {
        var dl = $('[data-imap-insp-facts]');
        if (!dl) { return; }
        dl.innerHTML = '';
        rows.forEach(function (r) {
            var dt = document.createElement('dt');
            dt.textContent = r[0];
            var dd = document.createElement('dd');
            dd.textContent = r[1];
            dl.appendChild(dt);
            dl.appendChild(dd);
        });
    }

    /** Populate the inspector with a clicked room. */
    function inspect(r) {
        var panel = $('[data-imap-inspector]');
        if (!panel || !r) { return; }
        var l = lang();
        var title = $('[data-imap-insp-title]');
        var badge = $('[data-imap-insp-badge]');
        if (title) { title.textContent = (l === 'en' ? r.en : r.de) || r.en || r.de || ''; }
        var lbl = mapLabels();
        if (badge) {
            var accLbl = (lbl && lbl.acc && lbl.acc[r.acc])
                ? lbl.acc[r.acc]
                : String(r.acc || 'public').toUpperCase();
            badge.textContent = accLbl + ' | ' + String(r.f || '').toUpperCase();
        }
        var catLbl = (lbl && lbl.cat && lbl.cat[r.cat]) ? lbl.cat[r.cat] : String(r.cat || '—');
        facts([
            [l === 'en' ? 'Floor' : 'Ebene', String(r.f || '').toUpperCase()],
            [l === 'en' ? 'Area' : 'Fläche', String(r.a || 0) + ' m²'],
            [l === 'en' ? 'Capacity' : 'Kapazität', String(r.c || 0) + (l === 'en' ? ' pax' : ' Pers.')],
            [l === 'en' ? 'Category' : 'Kategorie', catLbl]
        ]);
        panel.hidden = false;
    }

    /** Populate the inspector with a clicked employee security symbol. */
    function inspectSecurity(layer, item) {
        var panel = $('[data-imap-inspector]');
        if (!panel || !item) { return; }
        var l = lang();
        var title = $('[data-imap-insp-title]');
        var badge = $('[data-imap-insp-badge]');
        if (title) { title.textContent = l === 'en' ? (item.en || '') : (item.de || ''); }
        if (badge) { badge.textContent = 'SECURITY: ' + String(layer).toUpperCase(); }
        facts([
            [l === 'en' ? 'Layer' : 'Layer', String(layer)],
            [l === 'en' ? 'Type' : 'Typ', item.points ? 'polyline' : 'point']
        ]);
        panel.hidden = false;
    }

    /* ---- Display mode (public cinema screens / digital signage) ---------- */
    function enterDisplay() {
        if (!root || !api) { return; }
        root.classList.add('imap-root--display');
        var exit = $('[data-imap-exit]');
        if (exit) { exit.hidden = false; }
        if (root.requestFullscreen) {
            try {
                var p = root.requestFullscreen();
                if (p && p.catch) { p.catch(function () {}); }
            } catch (e) { /* ignore */ }
        }
        startCycle();
    }

    function exitDisplay() {
        if (!root) { return; }
        root.classList.remove('imap-root--display');
        var exit = $('[data-imap-exit]');
        if (exit) { exit.hidden = true; }
        stopCycle();
        if (document.fullscreenElement && document.exitFullscreen) {
            try {
                var p = document.exitFullscreen();
                if (p && p.catch) { p.catch(function () {}); }
            } catch (e) { /* ignore */ }
        }
    }

    function startCycle() {
        stopCycle();
        if (!api) { return; }
        var keys = api.floors().map(function (f) { return f.key; });
        if (keys.length < 2) { return; }
        var i = keys.indexOf(api.state.floor);
        cycleTimer = window.setInterval(function () {
            i = (i + 1) % keys.length;
            api.resetView();
            api.setFloor(keys[i]);
        }, 9000);
    }

    function stopCycle() {
        if (cycleTimer) { window.clearInterval(cycleTimer); cycleTimer = null; }
    }


    /** Wire all controls after the core booted. */
    function mount(mapApi) {
        api = mapApi;
        root = api.root();
        if (!root) { return; }

        buildFloorBar();
        fillLegend();

        $all('[data-imap-zoom]').forEach(function (b) {
            b.addEventListener('click', function () {
                api.zoomBy(b.getAttribute('data-imap-zoom') === 'in' ? 0.8 : 1.25);
            });
        });
        $all('[data-imap-reset]').forEach(function (b) {
            b.addEventListener('click', function () { api.resetView(); });
        });
        $all('[data-imap-filter]').forEach(function (b) {
            b.addEventListener('click', function () { api.setFilter(b.getAttribute('data-imap-filter')); });
        });
        var ic = $('[data-imap-icons]');
        if (ic) {
            ic.addEventListener('click', function () { api.setIcons(!api.state.icons); });
        }
        var det = $('[data-imap-detail]');
        if (det) {
            det.addEventListener('click', function () {
                var order = ['low', 'std', 'high'];
                var cur = order.indexOf(api.state.detail || 'std');
                api.setDetail(order[(cur + 1) % order.length]);
            });
        }
        var lb = $('[data-imap-labels]');
        if (lb) {
            lb.addEventListener('click', function () { api.setLabels(api.state.labels === false); });
        }
        var th = $('[data-imap-theme]');
        if (th) {
            th.addEventListener('click', function () {
                api.setTheme(api.state.theme === 'light' ? 'dark' : 'light');
            });
        }
        $all('[data-imap-sec]').forEach(function (cb) {
            cb.addEventListener('change', function () {
                api.setLayer(cb.getAttribute('data-imap-sec'), cb.checked);
            });
        });
        var close = $('[data-imap-close]');
        if (close) {
            close.addEventListener('click', function () {
                var panel = $('[data-imap-inspector]');
                if (panel) { panel.hidden = true; }
            });
        }
        var disp = $('[data-imap-display]');
        if (disp) { disp.addEventListener('click', enterDisplay); }
        var exit = $('[data-imap-exit]');
        if (exit) { exit.addEventListener('click', exitDisplay); }

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && root.classList.contains('imap-root--display')) {
                exitDisplay();
            }
        });

        // Rev. 110: vanilla bus simulation + settings drawer modules.
        if (window.CinehausIMapBus && window.CinehausIMapBus.mount) {
            window.CinehausIMapBus.mount(api);
        }
        if (window.CinehausIMapSettings && window.CinehausIMapSettings.mount) {
            window.CinehausIMapSettings.mount(api);
        }

        sync(api.state);

        var urlDisplay = (window.location.search || '').indexOf('display=1') !== -1;
        if ((api.data() && api.data().display) || urlDisplay) {
            enterDisplay();
        }
    }

    window.CinehausIMapUI = {
        mount: mount,
        sync: sync,
        inspect: inspect,
        inspectSecurity: inspectSecurity,
        enterDisplay: enterDisplay,
        exitDisplay: exitDisplay
    };
})();

// Boot the map once all four modules (icons, layers, core, ui) are loaded.
if (window.CinehausIMapBoot) { window.CinehausIMapBoot(); }

