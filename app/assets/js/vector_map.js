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

    var state = { floor: 'eg', layer: 'all', scale: 1, tx: 0, ty: 0 };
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
        if ((layer === 'halls' || layer === 'gastro' || layer === 'escape') && state.floor !== 'eg') {
            loadFloor('eg');
        }
        setLayerBtn();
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
    loadFloor('eg');
})();
