/**
 * Rev. 112: Public transport overlay — CONTAINER-DRIVEN (no local simulation).
 * Lines bus · shuttle · taxi · S-Bahn · U-Bahn: state machine + route geometry
 * live in the sim container `sim-map-transit` (profile sim; see
 * docs/interactive_map/06_bus_sim_container_architecture.md). This module only
 * polls api/map_bus.php?action=state, posts {event, line} for the selected
 * line, paints #imap-bus-overlay and interpolates snapshots (rAF, display only).
 * `D.sim.enabled === false` → disabled panel, no polling/overlay, NO fallback.
 * Exposes window.CinehausIMapBus = { paint, mount, dispatch, toggleDoors,
 * depart, selectLine, state, statusText, online }.
 */
(function () {
    'use strict';

    var NS = 'http://www.w3.org/2000/svg';
    var DEF = { enter_ms: 9000, leave_ms: 7200, pax_ms: 3200 };

    var cfg = null;          // { enabled, endpoint, container, lines[] } from payload `sim`
    var rootEl = null;
    var svgEl = null;
    var snap = null;         // { order: [id...], lines: { id: {...} } }
    var selLine = 'bus';
    var seen = {};           // per line: { phase, doors, pax } (audio transitions)
    var prevAny = false;
    var raf = null;
    var pollTimer = null;
    var busy = false;
    var online = false;

    function mk(name, attrs) {
        var el = document.createElementNS(NS, name);
        if (attrs) { Object.keys(attrs).forEach(function (k) { el.setAttribute(k, attrs[k]); }); }
        return el;
    }
    function lang() { return (document.documentElement.lang || 'de').slice(0, 2) === 'en' ? 'en' : 'de'; }
    function audio() { return window.CinehausIMapAudio || null; }
    function q(sel) { return rootEl ? rootEl.querySelector(sel) : null; }
    function qa(sel) { return rootEl ? Array.prototype.slice.call(rootEl.querySelectorAll(sel)) : []; }
    function pts(path) { return path.map(function (p) { return p[0] + ',' + p[1]; }).join(' '); }

    /** Point (x, y) + tangent angle (deg) at progress t ∈ [0, 1] along a polyline. */
    function along(path, t) {
        var lens = [], total = 0, i;
        for (i = 1; i < path.length; i++) {
            var dx = path[i][0] - path[i - 1][0], dy = path[i][1] - path[i - 1][1];
            var l = Math.sqrt(dx * dx + dy * dy);
            lens.push(l); total += l;
        }
        var target = Math.max(0, Math.min(1, t)) * total;
        for (i = 0; i < lens.length; i++) {
            if (target <= lens[i] || i === lens.length - 1) {
                var p0 = path[i], p1 = path[i + 1];
                var f = lens[i] ? Math.min(1, target / lens[i]) : 0;
                return {
                    x: p0[0] + (p1[0] - p0[0]) * f,
                    y: p0[1] + (p1[1] - p0[1]) * f,
                    ang: Math.atan2(p1[1] - p0[1], p1[0] - p0[0]) * 180 / Math.PI
                };
            }
            target -= lens[i];
        }
        return { x: path[0][0], y: path[0][1], ang: 0 };
    }

    /* ---- container I/O --------------------------------------------------- */
    function endpoint(action) {
        var u = (cfg && cfg.endpoint) ? cfg.endpoint : 'api/map_bus.php';
        return u + (u.indexOf('?') < 0 ? '?' : '&') + 'action=' + action;
    }

    function offline() {
        online = false;
        snap = null;
        updateUi();
        if (raf) { window.cancelAnimationFrame(raf); raf = null; }
        var old = svgEl && svgEl.querySelector('#imap-bus-overlay');
        if (old && old.parentNode) { old.parentNode.removeChild(old); }
    }

    function schedule(ms) {
        if (!cfg || !cfg.enabled) { return; }
        if (pollTimer) { window.clearTimeout(pollTimer); }
        pollTimer = window.setTimeout(poll, ms);
    }

    function poll() {
        pollTimer = null;
        if (!cfg || !cfg.enabled) { return; }
        if (document.hidden || busy) { schedule(600); return; }
        busy = true;
        fetch(endpoint('state'), { cache: 'no-store', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
            .then(function (j) {
                busy = false;
                if (!j || !j.ok || !j.state) { offline(); schedule(1500); return; }
                online = true;
                applySnapshot(j.state);
                schedule(active() ? 250 : 1200);
            })
            .catch(function () { busy = false; offline(); schedule(2000); });
    }

    function send(event) {
        if (!cfg || !cfg.enabled) { return; }
        fetch(endpoint('event'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ event: event, line: selLine })
        }).then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
            .then(function (j) {
                if (j && j.ok && j.state) { online = true; applySnapshot(j.state); }
                schedule(60);
            })
            .catch(function () { offline(); schedule(1500); });
    }

    /* ---- snapshot handling ----------------------------------------------- */
    function applySnapshot(raw) {
        var x = (raw && raw.extra) ? raw.extra : {};
        var src = x.lines || {};
        var out = { order: [], lines: {} };
        Object.keys(src).forEach(function (id) {
            var s = src[id] || {};
            var p = s.params || {};
            out.order.push(id);
            out.lines[id] = {
                phase: s.phase || 'off',
                t: Number(s.t) || 0,
                doors: !!s.doors,
                pax: Array.isArray(s.pax) ? s.pax.map(Number) : [],
                kind: s.kind || 'bus',
                color: s.color || '#d4af37',
                de: s.de || id,
                en: s.en || id,
                route: Array.isArray(s.route) ? s.route : [],
                paxPath: Array.isArray(s.pax_path) ? s.pax_path : [],
                at: performance.now(),
                params: {
                    enter_ms: Number(p.enter_ms) || DEF.enter_ms,
                    leave_ms: Number(p.leave_ms) || DEF.leave_ms,
                    pax_ms: Number(p.pax_ms) || DEF.pax_ms
                }
            };
        });
        snap = out;
        transitions();
        updateUi();
        kick();
    }

    function markSeen() {
        if (!snap) { return; }
        snap.order.forEach(function (id) {
            var s = snap.lines[id];
            seen[id] = { phase: s.phase, doors: s.doors, pax: s.pax.length };
        });
    }

    /** Audio feedback on observed transitions (container stays authoritative). */
    function transitions() {
        var a = audio();
        if (!a) { markSeen(); return; }
        var any = active();
        if (any && !prevAny) { a.engineStart(); }
        if (!any && prevAny) { a.engineStop(); }
        prevAny = any;
        var s = snap.lines[selLine];
        if (s) {
            var p = seen[selLine] || { phase: 'off', doors: false, pax: 0 };
            if (s.doors !== p.doors) { a.hiss(); }
            if (s.phase === 'boarding' && p.phase === 'boarding' && s.pax.length > p.pax) { a.click(); }
        }
        markSeen();
    }

    /** Display view of one line = container snapshot + wall-clock extrapolation. */
    function viewLine(id) {
        var s = snap && snap.lines[id];
        if (!s) { return null; }
        var dt = performance.now() - s.at;
        var p = s.params;
        var v = { phase: s.phase, t: s.t, doors: s.doors, pax: [] };
        if (s.phase === 'entering') {
            v.t = Math.min(1, s.t + dt / p.enter_ms);
            if (v.t >= 1) { v.phase = 'boarding'; v.t = 1; }
        } else if (s.phase === 'departing') {
            v.t = Math.max(0, s.t - dt / p.leave_ms);
            if (v.t <= 0) { v.phase = 'off'; v.doors = false; }
        } else if (s.phase === 'boarding') {
            v.pax = s.pax.map(function (x) { return x + dt / p.pax_ms; })
                .filter(function (x) { return x < 1; });
        }
        return v;
    }

    function active() {
        if (!snap) { return false; }
        for (var i = 0; i < snap.order.length; i++) {
            if (snap.lines[snap.order[i]].phase !== 'off') { return true; }
        }
        return false;
    }

    /* ---- drawing --------------------------------------------------------- */
    function vehGroup(kind, color, doors, sel) {
        var g = mk('g', { 'class': 'imap-bus imap-bus--' + kind + (sel ? ' is-sel' : '') });
        if (kind === 'taxi') {
            g.appendChild(mk('rect', { x: -2.6, y: -1.25, width: 5.2, height: 2.5, rx: 0.7, 'class': 'imap-bus-body', fill: color }));
            g.appendChild(mk('rect', { x: -1, y: -1.9, width: 1.7, height: 0.75, rx: 0.2, 'class': 'imap-bus-sign' }));
        } else if (kind === 'rail') {
            g.appendChild(mk('rect', { x: -7, y: -1.4, width: 14, height: 2.8, rx: 0.8, 'class': 'imap-bus-body', fill: color }));
            g.appendChild(mk('rect', { x: -6, y: -0.5, width: 3, height: 0.9, rx: 0.2, 'class': 'imap-bus-win' }));
            g.appendChild(mk('rect', { x: -1.8, y: -0.5, width: 3, height: 0.9, rx: 0.2, 'class': 'imap-bus-win' }));
            g.appendChild(mk('rect', { x: 2.4, y: -0.5, width: 3, height: 0.9, rx: 0.2, 'class': 'imap-bus-win' }));
            g.appendChild(mk('rect', { x: 6.2, y: -0.7, width: 1, height: 1.4, rx: 0.2, 'class': doors ? 'imap-bus-door is-open' : 'imap-bus-door' }));
        } else {
            g.appendChild(mk('rect', { x: -4, y: -1.6, width: 8, height: 3.2, rx: 0.9, 'class': 'imap-bus-body', fill: color }));
            g.appendChild(mk('rect', { x: -2.6, y: -1.15, width: 3.6, height: 0.9, rx: 0.3, 'class': 'imap-bus-sign' }));
            g.appendChild(mk('rect', { x: 1.6, y: -0.7, width: 1.8, height: 1.4, rx: 0.2, 'class': doors ? 'imap-bus-door is-open' : 'imap-bus-door' }));
        }
        return g;
    }

    function draw() {
        if (!svgEl || !svgEl.parentNode) { return; }
        var old = svgEl.querySelector('#imap-bus-overlay');
        if (old && old.parentNode) { old.parentNode.removeChild(old); }
        if (!cfg || !cfg.enabled || !snap) { return; }

        var g = mk('g', { id: 'imap-bus-overlay' });
        snap.order.forEach(function (id) {
            var s = snap.lines[id];
            var v = viewLine(id);
            if (!v || !s.route.length) { return; }
            var sel = id === selLine;
            g.appendChild(mk('polyline', {
                points: pts(s.route), stroke: s.color,
                'class': 'imap-bus-route' + (sel ? ' is-sel' : '')
            }));
            if (s.paxPath.length) {
                g.appendChild(mk('polyline', {
                    points: pts(s.paxPath), stroke: s.color,
                    'class': 'imap-bus-pax-path' + (sel ? ' is-sel' : '')
                }));
                v.pax.forEach(function (p) {
                    var c = along(s.paxPath, p);
                    g.appendChild(mk('circle', { cx: c.x.toFixed(2), cy: c.y.toFixed(2), r: 0.9, 'class': 'imap-pax' }));
                });
            }
            if (v.phase !== 'off') {
                var pos = along(s.route, v.t);
                var ang = pos.ang + (v.phase === 'departing' ? 180 : 0);
                var b = vehGroup(s.kind, s.color, v.doors, sel);
                b.setAttribute('transform',
                    'translate(' + pos.x.toFixed(2) + ',' + pos.y.toFixed(2) + ') rotate(' + ang.toFixed(1) + ')');
                g.appendChild(b);
            }
        });
        svgEl.appendChild(g);
    }

    function loop() {
        raf = null;
        draw();
        updateUi();
        if (active()) { raf = window.requestAnimationFrame(loop); }
    }

    function kick() {
        if (cfg && cfg.enabled && raf === null && active()) {
            raf = window.requestAnimationFrame(loop);
        }
    }

    /* ---- UI + public API ------------------------------------------------- */
    function statusText() {
        var en = lang() === 'en';
        if (!cfg || !cfg.enabled) { return en ? 'Sim container off' : 'Sim-Container aus'; }
        if (!online) { return en ? 'Sim container offline' : 'Sim-Container offline'; }
        var v = viewLine(selLine) || { phase: 'off', doors: false };
        if (v.phase === 'entering') { return en ? 'Approaching stop …' : 'Einfahrt zur Haltestelle …'; }
        if (v.phase === 'boarding') {
            return v.doors ? (en ? 'Doors open — boarding' : 'Türen offen — Einstieg')
                : (en ? 'At stop — doors closed' : 'Am Steig — Türen zu');
        }
        if (v.phase === 'departing') { return en ? 'Departing …' : 'Abfahrt …'; }
        return en ? 'Idle at depot' : 'Bereit';
    }
    function updateUi() {
        if (!rootEl) { return; }
        var s = q('[data-imap-bus-status]');
        if (s) { s.textContent = statusText(); }
        var on = !!(cfg && cfg.enabled && online);
        var v = viewLine(selLine) || { phase: 'off', doors: false, pax: [] };
        var sl = snap && snap.lines[selLine];
        var count = (sl && sl.phase === 'boarding') ? v.pax.length : (sl ? sl.pax.length : 0);
        var c = q('[data-imap-bus-count]');
        if (c) { c.textContent = String(count); }
        var bd = q('[data-imap-bus="dispatch"]');
        if (bd) { bd.disabled = !(on && v.phase === 'off'); }
        var bt = q('[data-imap-bus="doors"]');
        if (bt) { bt.disabled = !(on && v.phase === 'boarding'); bt.classList.toggle('is-active', !!v.doors); }
        var bp = q('[data-imap-bus="depart"]');
        if (bp) { bp.disabled = !(on && v.phase === 'boarding'); }
        var lo = q('[data-imap-bus-label="open"]'), lc = q('[data-imap-bus-label="close"]');
        if (lo) { lo.hidden = !!v.doors; }
        if (lc) { lc.hidden = !v.doors; }
        qa('[data-imap-transit-line]').forEach(function (b) {
            b.classList.toggle('is-active', b.getAttribute('data-imap-transit-line') === selLine);
        });
    }
    function selectLine(id) {
        if (!id) { return; }
        selLine = String(id);
        var s = snap && snap.lines[selLine];
        if (s) { seen[selLine] = { phase: s.phase, doors: s.doors, pax: s.pax.length }; }
        updateUi(); kick();
    }
    function dispatch() { send('dispatch'); }
    function toggleDoors() { send('doors'); }
    function depart() { send('depart'); }
    function paint(svg) { svgEl = svg; draw(); }
    function mount(mapApi) {
        rootEl = mapApi && mapApi.root ? mapApi.root() : null;
        var d = mapApi && mapApi.data ? mapApi.data() : null;
        cfg = (d && d.sim) ? d.sim : { enabled: false, endpoint: 'api/map_bus.php' };
        if (!rootEl) { return; }
        var bd = q('[data-imap-bus="dispatch"]');
        if (bd) { bd.addEventListener('click', dispatch); }
        var bt = q('[data-imap-bus="doors"]');
        if (bt) { bt.addEventListener('click', toggleDoors); }
        var bp = q('[data-imap-bus="depart"]');
        if (bp) { bp.addEventListener('click', depart); }
        qa('[data-imap-transit-line]').forEach(function (b) {
            b.addEventListener('click', function () { selectLine(b.getAttribute('data-imap-transit-line')); });
        });
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden && cfg && cfg.enabled) { schedule(0); }
        });
        updateUi();
        if (cfg && cfg.enabled) { schedule(0); }
    }
    window.CinehausIMapBus = {
        paint: paint, mount: mount, dispatch: dispatch, toggleDoors: toggleDoors,
        depart: depart, selectLine: selectLine, state: function () { return snap; },
        statusText: statusText, online: function () { return online; }
    };
})();
