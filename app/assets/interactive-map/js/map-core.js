/**
 * Rev. 109: Core state machine of the unified CINEHAUS interactive map.
 *
 * ViewBox-based pan/zoom (40 m – 250 m viewport width, 1 SVG unit = 1 metre),
 * multi-floor switching (outdoor grounds + UG -3 … 3. OG), semantic zoom and
 * the render loop. Exposes window.CinehausIMap.
 */
(function () {
    'use strict';

    var D = null;
    var root = null;
    var svg = null;
    var MIN_W = 40;
    var FULL_W = 250;
    var FULL_H = 180;

    var state = {
        floor: 'gf',
        vb: { x: 0, y: 0, w: FULL_W, h: FULL_H },
        icons: true,
        filter: 'all',
        detail: 'std',     // Rev. 109: low | std | high
        labels: true,      // Rev. 109: label toggle
        grid: true,        // Rev. 110: 10 m raster toggle
        theme: 'dark',     // Rev. 109: dark | light (OpenTopoMap daylight)
        layers: { gate: true, lock: true, core: true, escape: true, assembly: true }
    };

    function clamp(v, lo, hi) { return Math.max(lo, Math.min(hi, v)); }

    function render() {
        if (!svg || !D || !window.CinehausIMapLayers) { return; }
        window.CinehausIMapLayers.render(svg, D, state);
        if (window.CinehausIMapUI && window.CinehausIMapUI.sync) {
            window.CinehausIMapUI.sync(state);
        }
    }

    /** Switch the active floor (site | gf | f1 | f2 | f3 | f4 | f5 | b1 | b2 | b3). */
    function setFloor(key) {
        if (!D || !D.floors || !D.floors[key]) { return; }
        state.floor = key;
        render();
    }

    /** Zoom around the current viewport centre. factor < 1 zooms in. */
    function zoomBy(factor) {
        var vb = state.vb;
        var nw = clamp(vb.w * factor, MIN_W, FULL_W);
        var nh = nw * FULL_H / FULL_W;
        var cx = vb.x + vb.w / 2;
        var cy = vb.y + vb.h / 2;
        vb.w = nw;
        vb.h = nh;
        vb.x = clamp(cx - nw / 2, 0, FULL_W - nw);
        vb.y = clamp(cy - nh / 2, 0, FULL_H - nh);
        render();
    }

    /** Zoom around a client-space point (wheel zoom keeps the cursor anchored). */
    function zoomAt(factor, clientX, clientY) {
        if (!svg) { return; }
        var rect = svg.getBoundingClientRect();
        if (!rect.width || !rect.height) { zoomBy(factor); return; }
        var vb = state.vb;
        var scale = Math.min(rect.width / vb.w, rect.height / vb.h);
        var offX = (rect.width - vb.w * scale) / 2;
        var offY = (rect.height - vb.h * scale) / 2;
        var ux = vb.x + (clientX - rect.left - offX) / scale;
        var uy = vb.y + (clientY - rect.top - offY) / scale;
        var nw = clamp(vb.w * factor, MIN_W, FULL_W);
        var nh = nw * FULL_H / FULL_W;
        vb.x = clamp(ux - (ux - vb.x) * (nw / vb.w), 0, FULL_W - nw);
        vb.y = clamp(uy - (uy - vb.y) * (nh / vb.h), 0, FULL_H - nh);
        vb.w = nw;
        vb.h = nh;
        render();
    }

    function resetView() {
        state.vb = { x: 0, y: 0, w: FULL_W, h: FULL_H };
        render();
    }

    function setFilter(key) { state.filter = key || 'all'; render(); }
    function setIcons(on) { state.icons = !!on; render(); }
    function setLayer(layer, on) {
        if (state.layers[layer] === undefined) { return; }
        state.layers[layer] = !!on;
        render();
    }

    function setDetail(level) {
        if (['low', 'std', 'high'].indexOf(level) === -1) { return; }
        state.detail = level;
        render();
    }

    function setLabels(on) { state.labels = !!on; render(); }
    function setGrid(on) { state.grid = !!on; render(); }

    function setTheme(theme) {
        state.theme = theme === 'light' ? 'light' : 'dark';
        if (root) { root.setAttribute('data-imap-theme', state.theme); }
        render();
    }

    function bindEvents() {
        var vp = root.querySelector('[data-imap-viewport]') || svg;
        var drag = null;

        svg.addEventListener('pointerdown', function (ev) {
            drag = { x: ev.clientX, y: ev.clientY, vx: state.vb.x, vy: state.vb.y };
            if (svg.setPointerCapture) { svg.setPointerCapture(ev.pointerId); }
        });
        svg.addEventListener('pointermove', function (ev) {
            if (!drag) { return; }
            var rect = svg.getBoundingClientRect();
            if (!rect.width || !rect.height) { return; }
            var upp = Math.max(state.vb.w / rect.width, state.vb.h / rect.height);
            state.vb.x = clamp(drag.vx - (ev.clientX - drag.x) * upp, 0, FULL_W - state.vb.w);
            state.vb.y = clamp(drag.vy - (ev.clientY - drag.y) * upp, 0, FULL_H - state.vb.h);
            render();
        });
        var stop = function () { drag = null; };
        svg.addEventListener('pointerup', stop);
        svg.addEventListener('pointercancel', stop);

        vp.addEventListener('wheel', function (ev) {
            ev.preventDefault();
            zoomAt(ev.deltaY < 0 ? 0.88 : 1 / 0.88, ev.clientX, ev.clientY);
        }, { passive: false });

        svg.setAttribute('tabindex', '0');
        svg.addEventListener('keydown', function (ev) {
            var step = state.vb.w * 0.12;
            switch (ev.key) {
                case '+': case '=': zoomBy(0.8); ev.preventDefault(); break;
                case '-': case '_': zoomBy(1.25); ev.preventDefault(); break;
                case '0': case 'Escape': resetView(); ev.preventDefault(); break;
                case 'ArrowLeft': state.vb.x = clamp(state.vb.x - step, 0, FULL_W - state.vb.w); render(); ev.preventDefault(); break;
                case 'ArrowRight': state.vb.x = clamp(state.vb.x + step, 0, FULL_W - state.vb.w); render(); ev.preventDefault(); break;
                case 'ArrowUp': state.vb.y = clamp(state.vb.y - step, 0, FULL_H - state.vb.h); render(); ev.preventDefault(); break;
                case 'ArrowDown': state.vb.y = clamp(state.vb.y + step, 0, FULL_H - state.vb.h); render(); ev.preventDefault(); break;
                default: break;
            }
        });
    }

    /** Floor list as ordered [{key, de, en}] for the toolbar. */
    function floors() {
        if (!D || !D.floors) { return []; }
        return Object.keys(D.floors).map(function (k) {
            return { key: k, de: D.floors[k].de || k, en: D.floors[k].en || k };
        });
    }

    var api = {
        state: state,
        data: function () { return D; },
        root: function () { return root; },
        svg: function () { return svg; },
        floors: floors,
        setFloor: setFloor,
        zoomBy: zoomBy,
        resetView: resetView,
        setFilter: setFilter,
        setIcons: setIcons,
        setLayer: setLayer,
        setDetail: setDetail,
        setLabels: setLabels,
        setGrid: setGrid,
        setTheme: setTheme,
        render: render
    };

    function boot() {
        root = document.querySelector('[data-imap-root]');
        if (!root) { return; }
        var dataEl = root.querySelector('#imap-data') || document.getElementById('imap-data');
        svg = root.querySelector('[data-imap-svg]');
        if (!dataEl || !svg) { return; }
        try { D = JSON.parse(dataEl.textContent || '{}'); } catch (err) { return; }
        if (!D || !D.rooms) { return; }

        state.floor = (D.floors && D.floors.gf) ? 'gf' : (floors()[0] ? floors()[0].key : 'gf');
        state.filter = 'all';
        state.vb = { x: 0, y: 0, w: FULL_W, h: FULL_H };
        root.setAttribute('data-imap-theme', state.theme);

        bindEvents();
        render();

        if (window.CinehausIMapUI && window.CinehausIMapUI.mount) {
            window.CinehausIMapUI.mount(api);
        }
    }

    window.CinehausIMap = api;
    window.CinehausIMapBoot = boot;
})();

