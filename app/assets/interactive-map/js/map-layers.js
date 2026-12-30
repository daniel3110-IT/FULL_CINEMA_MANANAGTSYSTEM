/**
 * Rev. 109: SVG scene renderer for the unified CINEHAUS interactive map.
 *
 * Renders the 250 m × 180 m site grid (1 SVG unit = 1 metre):
 *   plot boundary, Altenhöferallee arterial, room polygons per floor, labels,
 *   auditorium screen lines, pictogram overlays and (employee only) the four
 *   security layers gate / lock / core / escape.
 *
 * Exposes window.CinehausIMapLayers = { render(svg, D, state) }.
 */
(function () {
    'use strict';

    var NS = 'http://www.w3.org/2000/svg';

    function mk(name, attrs) {
        var el = document.createElementNS(NS, name);
        if (attrs) { Object.keys(attrs).forEach(function (k) { el.setAttribute(k, attrs[k]); }); }
        return el;
    }

    function lang() {
        return (document.documentElement.lang || 'de').slice(0, 2) === 'en' ? 'en' : 'de';
    }

    function roomName(r, l) {
        return (l === 'en' ? r.en : r.de) || r.en || r.de || '';
    }

    function shortName(s) {
        var cut = s.split(' – ')[0].split(' (')[0];
        if (cut.length > 30) { cut = cut.slice(0, 28) + '…'; }
        return cut;
    }

    function render(svg, D, st) {
        var l = lang();
        while (svg.firstChild) { svg.removeChild(svg.firstChild); }
        svg.setAttribute('viewBox', st.vb.x + ' ' + st.vb.y + ' ' + st.vb.w + ' ' + st.vb.h);

        var micro = st.vb.w <= 80;
        var meso = st.vb.w <= 145;
        var detail = st.detail || 'std';

        // --- OpenTopoMap-style base: plot, green band, footprints, road -----
        svg.appendChild(mk('rect', {
            x: 0, y: 0, width: 250, height: 180, 'class': 'imap-plot', rx: 0
        }));
        svg.appendChild(mk('rect', { x: 0, y: 0, width: 250, height: 58, 'class': 'imap-zone-green' }));
        [[62, 62, 124, 80], [8, 64, 48, 92], [192, 64, 36, 80]].forEach(function (b) {
            svg.appendChild(mk('rect', {
                x: b[0], y: b[1], width: b[2], height: b[3], rx: 1.2, 'class': 'imap-building'
            }));
            // Rev. 110: inner outline — double wall contour (architectural mode).
            svg.appendChild(mk('rect', {
                x: b[0] + 1.2, y: b[1] + 1.2, width: b[2] - 2.4, height: b[3] - 2.4,
                rx: 1, 'class': 'imap-building imap-building--inner'
            }));
        });
        svg.appendChild(mk('rect', { x: 0, y: 162, width: 250, height: 18, 'class': 'imap-road' }));
        svg.appendChild(mk('line', { x1: 0, y1: 171, x2: 250, y2: 171, 'class': 'imap-road-line' }));
        var road = mk('text', { x: 125, y: 171.5, 'class': 'imap-road-label' });
        road.textContent = 'ALTENHÖFERALLEE — 60438 FRANKFURT-NORD-WEST';
        svg.appendChild(road);

        // Metric scale bar (25 m) bottom-left.
        svg.appendChild(mk('line', {
            x1: 4, y1: 176, x2: 29, y2: 176, stroke: '#adb5bd', 'stroke-width': '0.5'
        }));
        var sb = mk('text', { x: 16.5, y: 174.2, 'class': 'imap-frame-label' });
        sb.textContent = '25 m';
        svg.appendChild(sb);

        // --- Rev. 110: 10 m raster (toggle via settings, default on) ---------
        if (st.grid !== false) {
            var gg = mk('g', { 'class': 'imap-grid' });
            for (var gx = 10; gx < 250; gx += 10) {
                gg.appendChild(mk('line', { x1: gx, y1: 0, x2: gx, y2: 180, 'class': 'imap-gridline' }));
            }
            for (var gy = 10; gy < 180; gy += 10) {
                gg.appendChild(mk('line', { x1: 0, y1: gy, x2: 250, y2: gy, 'class': 'imap-gridline' }));
            }
            svg.appendChild(gg);
        }

        // --- Rooms ---------------------------------------------------------
        var rooms = D.rooms || [];
        var onSite = st.floor === 'site';
        rooms.forEach(function (r) {
            var active = r.f === st.floor;
            var context = !active && r.f === 'site' && !onSite;
            if (!active && !context) { return; }
            if (onSite && r.f !== 'site') { return; }

            var redacted = r.acc === 'redacted';
            var g = mk('g', context ? { 'class': 'imap-ctx' } : null);
            var shape = mk('rect', {
                x: r.x, y: r.y, width: r.w, height: r.h,
                'class': 'imap-room imap-room-' + (redacted ? 'redacted' : r.acc)
            });
            g.appendChild(shape);

            // Auditorium screen line (top edge) for cinema halls.
            if (!redacted && r.i === 'film' && meso) {
                g.appendChild(mk('line', {
                    x1: r.x + r.w * 0.12, y1: r.y + 1.1,
                    x2: r.x + r.w * 0.88, y2: r.y + 1.1,
                    'class': 'imap-screen'
                }));
            }

            // Rev. 110: door swing arc at the bottom edge (halls + main entrance).
            if (!redacted && !context && meso && (r.i === 'film' || r.i === 'entrance')) {
                var dx = r.x + r.w / 2;
                var dy = r.y + r.h;
                g.appendChild(mk('path', {
                    d: 'M' + (dx - 2) + ',' + dy + ' V' + (dy - 4) + ' A4 4 0 0 1 ' + (dx + 2) + ',' + dy,
                    'class': 'imap-door'
                }));
            }

            // Rev. 109 detail elements controlled by the detail level (low/std/high).
            if (!redacted && !context) {
                if (detail !== 'low' && r.i === 'film' && r.cat === 'hall' && r.h >= 8) {
                    var rowCount = detail === 'high' ? 5 : 3;
                    for (var k = 0; k < rowCount; k++) {
                        var ry = r.y + r.h * (0.3 + 0.55 * (k / rowCount));
                        g.appendChild(mk('line', {
                            x1: r.x + r.w * 0.1, y1: ry, x2: r.x + r.w * 0.9, y2: ry, 'class': 'imap-seatrow'
                        }));
                    }
                }
                if (detail !== 'low' && r.i === 'parking' && r.w >= 20) {
                    var step = detail === 'high' ? 3.2 : 5.6;
                    for (var sx = r.x + step; sx < r.x + r.w - 1; sx += step) {
                        g.appendChild(mk('line', {
                            x1: sx, y1: r.y + 2, x2: sx, y2: r.y + r.h - 2, 'class': 'imap-stall'
                        }));
                    }
                }
                if (detail === 'high' && r.i === 'tree' && r.w >= 20) {
                    for (var ti = 0; ti < 6; ti++) {
                        var tx = r.x + r.w * (0.15 + (ti % 3) * 0.3);
                        var ty = r.y + r.h * (0.24 + Math.floor(ti / 3) * 0.4);
                        g.appendChild(mk('circle', { cx: tx, cy: ty, r: 1.5, 'class': 'imap-tree' }));
                    }
                }
            }

            // Filter dimming (quick filters: hall / gastro / wc / service / outdoor / mobility).
            if (active && st.filter && st.filter !== 'all' && (r.cat || '') !== st.filter) {
                g.classList.add('imap-dim');
            }

            // Semantic-zoom labels (labels toggle respected; redacted always shown).
            var showLabel = redacted || (st.labels !== false && (st.vb.w <= 170 || r.w >= 24));
            if (showLabel) {
                var txt = mk('text', {
                    x: r.x + r.w / 2, y: r.y + r.h / 2,
                    'class': redacted ? 'imap-redacted-label' : (r.w < 16 || r.h < 8 ? 'imap-label imap-label--small' : 'imap-label')
                });
                txt.textContent = redacted ? 'EMPLOYEE ONLY' : shortName(roomName(r, l));
                g.appendChild(txt);
            }
            if (showLabel && !redacted && detail === 'high' && st.vb.w <= 140 && r.w >= 20 && r.a) {
                var meta = mk('text', {
                    x: r.x + r.w / 2, y: r.y + r.h / 2 + 2.7,
                    'class': 'imap-label imap-label--meta'
                });
                meta.textContent = r.a + ' m² · ' + (r.c || 0);
                g.appendChild(meta);
            }

            // Pictogram overlay (top-left corner) at Meso/Micro zoom.
            if (!redacted && st.icons && st.vb.w <= 150 && r.w >= 9 && r.h >= 6 && window.CinehausIMapIcons) {
                var sz = r.w >= 18 ? 4.2 : 3.2;
                var ig = mk('g', {
                    transform: 'translate(' + (r.x + 0.8) + ',' + (r.y + 0.8) + ') scale(' + (sz / 24) + ')'
                });
                ig.appendChild(mk('path', {
                    d: window.CinehausIMapIcons.glyph(r.i),
                    fill: 'none', stroke: '#d4af37', 'stroke-width': '2.2',
                    'stroke-linecap': 'round', 'stroke-linejoin': 'round'
                }));
                g.appendChild(ig);
            }

            // STRICT visitor redaction: redacted blocks get no click handler,
            // no title, no data-* metadata.
            if (!redacted && active) {
                shape.addEventListener('click', function (ev) {
                    ev.stopPropagation();
                    if (window.CinehausIMapUI && window.CinehausIMapUI.inspect) {
                        window.CinehausIMapUI.inspect(r);
                    }
                });
            }
            svg.appendChild(g);
        });

        // --- Rev. 110: airlocks (EG acoustic locks) + EXIT badges ------------
        if (st.floor === 'gf') {
            [[82, 92], [115, 90], [144, 90], [172, 82], [139, 102], [170, 102], [89, 104], [150, 104]].forEach(function (a) {
                svg.appendChild(mk('rect', {
                    x: a[0] - 1.6, y: a[1] - 1.1, width: 3.2, height: 2.2, rx: 1.1, 'class': 'imap-airlock'
                }));
            });
        }
        if (st.floor === 'gf' || st.floor === 'site') {
            [[104, 141], [136, 141], [30, 3], [75, 3], [110, 3]].forEach(function (e) {
                var eg = mk('g', { 'class': 'imap-exit-badge' });
                eg.appendChild(mk('rect', { x: e[0], y: e[1], width: 9, height: 3.6, rx: 0.8 }));
                var et = mk('text', { x: e[0] + 4.5, y: e[1] + 2.6 });
                et.textContent = 'EXIT';
                eg.appendChild(et);
                svg.appendChild(eg);
            });
        }

        // --- Employee-only security overlays --------------------------------
        if (D.view === 'employee' && D.security) {
            ['assembly', 'escape', 'core', 'lock', 'gate'].forEach(function (layer) {
                if (st.layers && st.layers[layer] === false) { return; }
                (D.security[layer] || []).forEach(function (item) {
                    if (item.w && item.h) {
                        var ar = mk('rect', {
                            x: item.x, y: item.y, width: item.w, height: item.h,
                            'class': 'imap-sec-assembly'
                        });
                        var at = mk('title');
                        at.textContent = l === 'en' ? (item.en || '') : (item.de || '');
                        ar.appendChild(at);
                        ar.addEventListener('click', function (ev) {
                            ev.stopPropagation();
                            if (window.CinehausIMapUI && window.CinehausIMapUI.inspectSecurity) {
                                window.CinehausIMapUI.inspectSecurity(layer, item);
                            }
                        });
                        svg.appendChild(ar);
                        var ac = mk('text', {
                            x: item.x + item.w / 2,
                            y: item.y + Math.min(item.h / 2 + 1, 5),
                            'class': 'imap-sec-assembly-label'
                        });
                        ac.textContent = item.code || '';
                        svg.appendChild(ac);
                        return;
                    }
                    if (item.points) {
                        svg.appendChild(mk('polyline', {
                            points: item.points, 'class': 'imap-sec-escape'
                        }));
                        if (micro) {
                            var first = item.points.split(' ')[0].split(',');
                            var et = mk('text', {
                                x: Number(first[0]), y: Number(first[1]) - 1, 'class': 'imap-sec-label'
                            });
                            et.textContent = l === 'en' ? (item.en || '') : (item.de || '');
                            svg.appendChild(et);
                        }
                        return;
                    }
                    var dot = mk('circle', {
                        cx: item.x, cy: item.y, r: layer === 'core' ? 1.6 : 1.4,
                        'class': 'imap-sec-' + layer
                    });
                    var title = mk('title');
                    title.textContent = l === 'en' ? (item.en || '') : (item.de || '');
                    dot.appendChild(title);
                    dot.addEventListener('click', function (ev) {
                        ev.stopPropagation();
                        if (window.CinehausIMapUI && window.CinehausIMapUI.inspectSecurity) {
                            window.CinehausIMapUI.inspectSecurity(layer, item);
                        }
                    });
                    svg.appendChild(dot);
                });
            });
        }

        // --- Rev. 110: bus & shuttle simulation overlay (vanilla module) -----
        if (window.CinehausIMapBus && window.CinehausIMapBus.paint) {
            window.CinehausIMapBus.paint(svg, D, st);
        }
    }

    window.CinehausIMapLayers = { render: render };
})();

