/**
 * Rev. 109: Unified cinema map icon set — single source for every glyph used
 * by the interactive map (visitor, employee and display mode).
 *
 * 24×24 stroke geometry, currentColor inherits from CSS. Exposes
 * window.CinehausIMapIcons = { glyph(name), glyphSvg(name) }.
 */
(function () {
    'use strict';

    var GLYPHS = {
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
        parking: 'M6 4h12v16H6zM10 16V8h3a2.5 2.5 0 0 1 0 5h-3',
        bus: 'M5 3h14v13H5zM5 9h14M8 16v3M16 16v3M8 12h.01M16 12h.01',
        train: 'M6 3h12v13H6zM6 9h12M9 16v3M15 16v3M9 12h.01M15 12h.01',
        tree: 'M12 3l4 7h-3l3 5H8l3-5H8zM12 15v6',
        info: 'M12 3a9 9 0 1 1 0 18 9 9 0 0 1 0-18zM12 11v6M12 8h.01',
        gate: 'M4 20V9l8-5 8 5v11M9 20v-7h6v7',
        lock: 'M6 11h12v9H6zM8 11V7a4 4 0 0 1 8 0v4',
        core: 'M5 20h14M7 20v-6h10v6M10 14v-4h4v4M12 10V4M10 6l2-2 2 2',
        escape: 'M13 4l5 5-5 5M18 9H8a4 4 0 0 0 0 8h3'
    };

    /**
     * Resolve a glyph path by icon key (falls back to the info glyph).
     * @param {string} name
     * @returns {string}
     */
    function glyph(name) {
        return GLYPHS[name] || GLYPHS.info;
    }

    /**
     * Inline 24×24 SVG markup for legend slots.
     * @param {string} name
     * @param {string} [color]
     * @returns {string}
     */
    function glyphSvg(name, color) {
        return '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">'
            + '<path d="' + glyph(name) + '" fill="none" stroke="' + (color || 'currentColor')
            + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }

    window.CinehausIMapIcons = { glyph: glyph, glyphSvg: glyphSvg, glyphs: GLYPHS };
})();
