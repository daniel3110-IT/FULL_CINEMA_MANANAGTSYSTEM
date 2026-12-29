/**
 * Rev. 103: Interactive 2D Vector Map (Galerie → Interaktiver Kino-Lageplan).
 *
 * Features: floor switch (EG/OG), zoom (buttons + wheel), pan (pointer drag),
 * reset view, layer toggles (all | halls | gastro | escape | tech | staff),
 * clickable room inspector drawer with room specs + live staff headcounts.
 * No dependencies; data comes from the embedded #vm-data JSON.
 */
(function () {
    'use strict';
    var dataEl = document.getElementById('vm-data');
    var canvas = document.getElementById('vm-canvas');
    if (!dataEl || !canvas) { return; }
    var D;
    try { D = JSON.parse(dataEl.textContent || '{}'); } catch (e) { return; }
    var rooms = D.rooms || {};
    var staff = D.staff || {};
    var icons = D.icons || {};
    var visibility = D.visibility || {};

    // Rev. 108+: 24x24 pictogram glyphs (inline, no external deps).
    var ICONS = {
        ticket: 'M3 8h18v3a2 2 0 0 0 0 4v3H3v-3a2 2 0 0 0 0-4z',
        popcorn: 'M5 9h14l-2 11H7zM9 9l1-5 2 3 2-3 1 5',
        bar: 'M5 4h14l-5 8v6h3v2H7v-2h3v-6z',
        vip: 'M12 3l2.6 8H23l-6.5 4.8L19 22l-7-4.6L5 22l2.5-6.2L1 11h8.4z',
        film: 'M4 5h16v14H4zM8 5v14M16 5v14M4 9h4M4 13h4M4 17h4M16 9h4M16 13h4M16 17h4',
        arcade: 'M6 9h12a4 4 0 0 1 4 4v2a3 3 0 0 1-6 0h-8a3 3 0 0 1-6 0v-2a4 4 0 0 1 4-4zM8 12h2M9 11v2M15 12h2',
        kids: 'M12 6a4 4 0 1 1 0 8 4 4 0 0 1 0-8zM4 21c1-4 4-6 8-6s7 2 8 6',
        shop: 'M6 7h12l1 12H5zM9 7a3 3 0 0 1 6 0',
        wc: 'M12 4a2 2 0 1 1 0 4 2 2 0 0 1 0-4zM8 21v-6H6l2-6h8l2 6h-2v6',
        accessible: 'M12 2a2 2 0 1 1 0 4 2 2 0 0 1 0-4zM12 7v6h4M9 10a5 5 0 1 0 5 8',
        baby: 'M12 4a4 4 0 1 1 0 8 4 4 0 0 1 0-8zM8 16c0-3 2-5 4-5s4 2 4 5',
        firstaid: 'M9 3h6v4h4v6h-4v4H9v-4H5V7h4zM12 9v4M10 11h4',
        exit: 'M10 4H5v16h5M14 8l4 4-4 4M18 12H9',
        projector: 'M3 8h12v6H3zM15 10l6-2v8l-6-2M6 17v3M12 17v3',
        server: 'M4 4h16v6H4zM4 14h16v6H4zM7 7h.01M7 17h.01',
        hvac: 'M3 8h18v8H3zM6 12h.01M10 12h.01M14 12h.01M18 12h.01',
        storage: 'M3 8l9-4 9 4-9 4zM3 8v8l9 4 9-4V8M12 12v8',
        loading: 'M2 7h11v8H2zM13 10h4l3 3v2h-7zM6 18a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM16 18a2 2 0 1 0 0-4 2 2 0 0 0 0 4z',
        office: 'M4 3h16v18H4zM8 7h8M8 11h8M8 15h5',
        staff: 'M12 4a3 3 0 1 1 0 6 3 3 0 0 1 0-6zM5 20c0-4 3-6 7-6s7 2 7 6',
        cash: 'M3 6h18v12H3zM12 9a3 3 0 1 1 0 6 3 3 0 0 1 0-6zM6 9v6M18 9v6',
        entrance: 'M4 4h10v16H4zM14 12h6M17 9l3 3-3 3',
        foyer: 'M3 20V9l9-5 9 5v11M3 20h18M9 20v-6h6v6',
        acoustic: 'M4 9h4v6H4zM8 9l6-4v14l-6-4zM17 8a6 6 0 0 1 0 8',
        changing: 'M12 3a2 2 0 1 1 0 4 2 2 0 0 1 0-4zM8 21l2-7 2 3 2-3 2 7M9 9h6l2 4H7z',
        meeting: 'M8 4a2 2 0 1 1 0 4 2 2 0 0 1 0-4zM16 4a2 2 0 1 1 0 4 2 2 0 0 1 0-4zM4 20c0-3 2-5 4-5s4 2 4 5M12 20c0-3 2-5 4-5s4 2 4 5',
        kitchen: 'M5 3v8a3 3 0 0 0 6 0V3M8 3v8M17 3c-2 0-3 3-3 6s1 4 1 6v6',
        tech: 'M4 20V10M9 20V4M14 20v-7M19 20V8',
        info: 'M12 3a9 9 0 1 1 0 18 9 9 0 0 1 0-18zM12 11v6M12 8h.01'
    };

    var state = { floor: 'eg', layer: 'all', scale: 1, tx: 0, ty: 0, icons: true, mode: '2d',
        view: (D.view === 'employee' ? 'employee' : 'visitor') };
    var svgEl = null;

    function $(sel, root) { return (root || document).querySelector(sel); }
    function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

    function applyTransform() {
        if (!svgEl) { return; }
        svgEl.style.transform = 'translate(' + state.tx + 'px,' + state.ty + 'px) scale(' + state.scale + ')';
    }

    function setFloorBtn() {
        $all('[data-vm-floor]').forEach(function (b) {
            b.classList.toggle('is-active', b.getAttribute('data-vm-floor') === state.floor);
        });
    }

    function setLayerBtn() {
        $all('[data-vm-layer]').forEach(function (b) {
            b.classList.toggle('is-active', b.getAttribute('data-vm-layer') === state.layer);
        });
        canvas.setAttribute('data-layer', state.layer);
    }

    function addStaffBadges() {
        if (!svgEl) { return; }
        $all('.vm-staff-badge', svgEl).forEach(function (n) { n.remove(); });
        Object.keys(rooms).forEach(function (id) {
            var count = Number(staff[id] || 0);
            if (count <= 0) { return; }
            var room = svgEl.querySelector('[data-room="' + id + '"]');
            if (!room) { return; }
            var rect = room.querySelector('rect');
            if (!rect) { return; }
            var x = parseFloat(rect.getAttribute('x') || '0') + parseFloat(rect.getAttribute('width') || '0') - 30;
            var y = parseFloat(rect.getAttribute('y') || '0') + 24;
            var ns = 'http://www.w3.org/2000/svg';
            var g = document.createElementNS(ns, 'g');
            g.setAttribute('class', 'vm-staff-badge');
            g.setAttribute('data-badge-for', id);
            var c = document.createElementNS(ns, 'circle');
            c.setAttribute('cx', String(x)); c.setAttribute('cy', String(y)); c.setAttribute('r', '14');
            var t = document.createElementNS(ns, 'text');
            t.setAttribute('x', String(x)); t.setAttribute('y', String(y + 4));
            t.setAttribute('text-anchor', 'middle');
            t.textContent = count > 99 ? '99+' : String(count);
            g.appendChild(c); g.appendChild(t);
            room.appendChild(g);
        });
    }

    // Rev. 108+: inject a pictogram into each room (top-left corner).
    function addRoomIcons() {
        if (!svgEl) { return; }
        $all('.vm-room-icon', svgEl).forEach(function (n) { n.remove(); });
        if (!state.icons) { return; }
        var ns = 'http://www.w3.org/2000/svg';
        Object.keys(rooms).forEach(function (id) {
            var room = svgEl.querySelector('[data-room="' + id + '"]');
            if (!room) { return; }
            var rect = room.querySelector('rect');
            if (!rect) { return; }
            var d = ICONS[icons[id]] || ICONS.info;
            var x = parseFloat(rect.getAttribute('x') || '0') + 8;
            var y = parseFloat(rect.getAttribute('y') || '0') + 8;
            var g = document.createElementNS(ns, 'g');
            g.setAttribute('class', 'vm-room-icon');
            g.setAttribute('data-icon-for', id);
            g.setAttribute('transform', 'translate(' + x + ',' + y + ') scale(0.8)');
            var bg = document.createElementNS(ns, 'rect');
            bg.setAttribute('width', '24'); bg.setAttribute('height', '24');
            bg.setAttribute('rx', '6'); bg.setAttribute('fill', 'rgba(9,10,15,0.75)');
            var p = document.createElementNS(ns, 'path');
            p.setAttribute('d', d);
            p.setAttribute('fill', 'none'); p.setAttribute('stroke', '#d4af37');
            p.setAttribute('stroke-width', '2');
            p.setAttribute('stroke-linecap', 'round');
            p.setAttribute('stroke-linejoin', 'round');
            g.appendChild(bg); g.appendChild(p);
            room.appendChild(g);
        });
    }

    // Rev. 108+: fill the server-rendered legend icon slots with glyphs.
    function fillLegendIcons() {
        $all('[data-vm-legend-icon]').forEach(function (el) {
            if (el.getAttribute('data-filled') === '1') { return; }
            var d = ICONS[el.getAttribute('data-vm-legend-icon')] || ICONS.info;
            el.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">'
                + '<path d="' + d + '" fill="none" stroke="currentColor" stroke-width="2"'
                + ' stroke-linecap="round" stroke-linejoin="round"/></svg>';
            el.setAttribute('data-filled', '1');
        });
    }

    function openInspector(roomId) {
        var room = rooms[roomId];
        var drawer = $('#vm-inspector');
        if (!room || !drawer) { return; }
        var de = document.documentElement.lang !== 'en';
        $('#vm-insp-title').textContent = de ? room.de : room.en;
        $('#vm-insp-desc').textContent = de ? room.desc_de : room.desc_en;
        var facts = $('#vm-insp-facts');
        facts.innerHTML = '';
        var rows = [
            [de ? 'Kategorie' : 'Category', room.layer],
            [de ? 'Fläche' : 'Area', String(room.area) + ' m²'],
            [de ? 'Kapazität' : 'Capacity', String(room.capacity) + ' ' + (de ? 'Pers.' : 'pax')],
            [de ? 'Ebene' : 'Floor', room.floor.toUpperCase()]
        ];
        rows.forEach(function (r) {
            var dt = document.createElement('dt'); dt.textContent = r[0];
            var dd = document.createElement('dd'); dd.textContent = r[1];
            facts.appendChild(dt); facts.appendChild(dd);
        });
        var cnt = Number(staff[roomId] || 0);
        $('#vm-insp-staff').textContent = de
            ? ('Live-Personalbesetzung: ' + cnt + ' Mitarbeitende (Rolle: ' + (room.staff_roles || []).join(', ') + ')')
            : ('Live staffing: ' + cnt + ' employees (role: ' + (room.staff_roles || []).join(', ') + ')');
        drawer.hidden = false;
    }

    function wireSvg() {
        if (!svgEl) { return; }
        $all('[data-room]', svgEl).forEach(function (g) {
            g.addEventListener('click', function (ev) {
                ev.stopPropagation();
                openInspector(g.getAttribute('data-room'));
            });
        });
        addStaffBadges();
        addRoomIcons();
        applyView();
        applyTransform();
    }

    function loadFloor(floor) {
        state.floor = floor;
        state.scale = 1; state.tx = 0; state.ty = 0;
        setFloorBtn();
        var path = (D.svg || {})[floor];
        if (!path) { return; }
        canvas.classList.add('is-loading');
        fetch(path, { credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.text() : Promise.reject(new Error('svg')); })
            .then(function (txt) {
                canvas.innerHTML = txt;
                svgEl = canvas.querySelector('svg');
                if (svgEl) { svgEl.classList.add('vm-svg'); }
                wireSvg();
                canvas.classList.remove('is-loading');
            })
            .catch(function () {
                canvas.innerHTML = '<img class="vm-fallback" src="' + path + '" alt="Cinema floor plan">';
                canvas.classList.remove('is-loading');
            });
    }

    function setLayer(layer) {
        state.layer = layer;
        if (layer === 'tech' && state.floor !== 'og') { loadFloor('og'); }
        if ((layer === 'halls' || layer === 'gastro' || layer === 'escape'
            || layer === 'foh' || layer === 'boh') && state.floor !== 'eg') {
            loadFloor('eg');
        }
        setLayerBtn();
    }

    // Rev. 108+: 2D / 3D (pseudo-isometric) view toggle.
    function setMode(mode) {
        state.mode = mode || '2d';
        canvas.classList.toggle('vm-3d', state.mode === '3d');
        $all('[data-vm-mode]').forEach(function (b) {
            var on = state.mode === '3d';
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    }

    // Rev. 108+: visitor / employee visibility mode (employee_only rooms).
    function applyView() {
        canvas.setAttribute('data-view', state.view);
        if (svgEl) {
            $all('[data-room]', svgEl).forEach(function (g) {
                var vis = visibility[g.getAttribute('data-room')] || 'public';
                g.classList.toggle('vm-employee-only', vis === 'employee_only');
            });
        }
        $all('[data-vm-view]').forEach(function (b) {
            var emp = state.view === 'employee';
            b.classList.toggle('is-active', emp);
            b.setAttribute('aria-pressed', emp ? 'true' : 'false');
        });
    }

    function setView(view) {
        state.view = (view === 'employee') ? 'employee' : 'visitor';
        applyView();
    }

    function zoom(factor) {
        state.scale = Math.max(0.6, Math.min(4, state.scale * factor));
        applyTransform();
    }

    function resetView() {
        state.scale = 1; state.tx = 0; state.ty = 0;
        applyTransform();
    }

    // --- controls wiring -----------------------------------------------------
    $all('[data-vm-floor]').forEach(function (b) {
        b.addEventListener('click', function () { loadFloor(b.getAttribute('data-vm-floor')); });
    });
    $all('[data-vm-zoom]').forEach(function (b) {
        b.addEventListener('click', function () {
            zoom(b.getAttribute('data-vm-zoom') === 'in' ? 1.25 : 0.8);
        });
    });
    $all('[data-vm-reset]').forEach(function (b) {
        b.addEventListener('click', resetView);
    });
    $all('[data-vm-layer]').forEach(function (b) {
        b.addEventListener('click', function () { setLayer(b.getAttribute('data-vm-layer')); });
    });
    // Rev. 108+: icon overlay on/off toggle.
    $all('[data-vm-icons]').forEach(function (b) {
        b.addEventListener('click', function () {
            state.icons = !state.icons;
            b.classList.toggle('is-active', state.icons);
            b.setAttribute('aria-pressed', state.icons ? 'true' : 'false');
            addRoomIcons();
        });
    });
    // Rev. 108+: 2D/3D toggle.
    $all('[data-vm-mode]').forEach(function (b) {
        b.addEventListener('click', function () {
            setMode(state.mode === '3d' ? '2d' : '3d');
        });
    });
    // Rev. 108+: visitor / employee view toggle.
    $all('[data-vm-view]').forEach(function (b) {
        b.addEventListener('click', function () {
            setView(state.view === 'employee' ? 'visitor' : 'employee');
        });
    });
    var closeBtn = $('[data-vm-close]');
    if (closeBtn) { closeBtn.addEventListener('click', function () { $('#vm-inspector').hidden = true; }); }

    canvas.addEventListener('wheel', function (ev) {
        if (!svgEl) { return; }
        ev.preventDefault();
        zoom(ev.deltaY < 0 ? 1.15 : 0.87);
    }, { passive: false });

    // Pointer pan (drag)
    var drag = null;
    canvas.addEventListener('pointerdown', function (ev) {
        if (!svgEl || ev.target.closest('[data-room]') === null) { return; }
        drag = { x: ev.clientX, y: ev.clientY, tx: state.tx, ty: state.ty };
        canvas.setPointerCapture(ev.pointerId);
    });
    canvas.addEventListener('pointermove', function (ev) {
        if (!drag) { return; }
        state.tx = drag.tx + (ev.clientX - drag.x);
        state.ty = drag.ty + (ev.clientY - drag.y);
        applyTransform();
    });
    canvas.addEventListener('pointerup', function () { drag = null; });
    canvas.addEventListener('pointercancel', function () { drag = null; });

    setLayerBtn();
    fillLegendIcons();
    applyView();
    loadFloor('eg');
})();
