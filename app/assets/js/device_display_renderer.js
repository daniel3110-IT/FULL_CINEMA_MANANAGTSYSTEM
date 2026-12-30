/**
 * Rev. 114: Registered display renderer.
 * - Resolves display config via `?seite=api_device_public&action=config`
 *   (master config wins when assigned, else individual scenes apply).
 * - Applies orientation (0/90/180/270) as CSS rotation.
 * - Renders scene playlist per layout with rotation by `durationSeconds`.
 * - `window.InteractiveModuleRegistry`: plugin registry for
 *   `interactive_touch_plan` (future: trailer preview, seat map, QR ticket).
 */
(function () {
    'use strict';

    /* ---- Interactive module plugin registry ------------------------------- */
    window.InteractiveModuleRegistry = (function () {
        var plugins = {};
        return {
            register: function (name, handler) { plugins[name] = handler; return this; },
            get: function (name) { return Object.prototype.hasOwnProperty.call(plugins, name) ? plugins[name] : null; },
            list: function () { return Object.keys(plugins); },
        };
    })();

    // Built-in default plugin: touch-optimised schedule & hall navigator.
    window.InteractiveModuleRegistry.register('schedule_navigator', function (tile, ctx) {
        var el = document.createElement('div');
        el.className = 'dsp-touch';
        el.innerHTML =
            '<h3>' + (ctx.lang === 'en' ? 'Schedule & halls' : 'Programm & Säle') + '</h3>' +
            '<p>' + (ctx.lang === 'en'
                ? 'Tap a film for details – hall navigation and seat preview ready.'
                : 'Film antippen für Details – Saal-Navigation und Sitzplan-Vorschau bereit.') + '</p>';
        el.addEventListener('click', function () { el.classList.toggle('is-active'); });
        return el;
    });

    /* ---- Layout templates --------------------------------------------------- */
    var LAYOUTS = {
        fullscreen: { cols: '1fr', rows: '1fr' },
        '50_50_h': { cols: '1fr 1fr', rows: '1fr' },
        '50_50_v': { cols: '1fr', rows: '1fr 1fr' },
        '70_30': { cols: '7fr 3fr', rows: '1fr' },
        '3_tile': { cols: '1fr 1fr', rows: '1fr 1fr', areas: ['1 / 1 / 3 / 2', '1 / 2 / 2 / 3', '2 / 2 / 3 / 3'] },
        '2x2': { cols: '1fr 1fr', rows: '1fr 1fr' },
    };
    var MODULE_LABELS = {
        cinema_schedule_detail: { de: 'Kino-Programm (Detail)', en: 'Cinema schedule (detail)' },
        cinema_schedule_compact: { de: 'Kino-Programm (kompakt)', en: 'Cinema schedule (compact)' },
        advertisement: { de: 'Werbung', en: 'Advertisement' },
        cinema_promo: { de: 'Kino-Promotion', en: 'Cinema promo' },
        interactive_touch_plan: { de: 'Interaktiver Touch-Plan', en: 'Interactive touch plan' },
    };

    var stage = document.querySelector('[data-device-stage]');
    var root = document.querySelector('[data-device-root]');
    if (!stage || !root) {
        return;
    }
    var deviceId = (root.getAttribute('data-device-id') || '').trim();
    var lang = document.body.classList.contains('dsp-lang-en') ? 'en' : 'de';
    var state = { scenes: [], index: 0, timer: null };

    function renderTile(tile) {
        var type = tile.moduleType || 'cinema_schedule_detail';
        if (type === 'interactive_touch_plan') {
            var plugin = window.InteractiveModuleRegistry.get('schedule_navigator');
            if (plugin) {
                return plugin(tile, { lang: lang, deviceId: deviceId });
            }
        }
        var box = document.createElement('div');
        box.className = 'dsp-tile dsp-tile--' + type;
        var label = MODULE_LABELS[type] ? MODULE_LABELS[type][lang] : type;
        box.innerHTML = '<span class="dsp-tile__badge">' + type + '</span>' +
            '<h3>' + label + '</h3>';
        return box;
    }

    function renderScene(scene) {
        stage.innerHTML = '';
        var layout = LAYOUTS[scene.layoutMode] || LAYOUTS.fullscreen;
        var grid = document.createElement('div');
        grid.className = 'dsp-device-grid';
        grid.style.display = 'grid';
        grid.style.gap = '0.8rem';
        grid.style.width = '100%';
        grid.style.height = '100%';
        grid.style.gridTemplateColumns = layout.cols;
        grid.style.gridTemplateRows = layout.rows;
        (scene.tiles || []).forEach(function (tile, i) {
            var tileEl = renderTile(tile);
            if (layout.areas && layout.areas[i]) {
                tileEl.style.gridArea = layout.areas[i];
            }
            grid.appendChild(tileEl);
        });
        stage.appendChild(grid);
    }

    function rotate() {
        if (state.scenes.length === 0) {
            return;
        }
        var scene = state.scenes[state.index % state.scenes.length];
        renderScene(scene);
        var dur = Math.max(5, Number(scene.durationSeconds || 30)) * 1000;
        state.index += 1;
        state.timer = window.setTimeout(rotate, dur);
    }

    function applyOrientation(deg) {
        var d = [0, 90, 180, 270].indexOf(Number(deg)) >= 0 ? Number(deg) : 0;
        stage.style.transformOrigin = 'center center';
        stage.style.transform = d === 0 ? '' : 'rotate(' + d + 'deg)';
    }

    function refresh() {
        fetch('?seite=api_device_public&action=config&device=' + encodeURIComponent(deviceId),
            { cache: 'no-store' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data || !data.ok) {
                    return;
                }
                applyOrientation(data.orientation || 0);
                var scenes = Array.isArray(data.scenes) ? data.scenes : [];
                var changed = JSON.stringify(scenes) !== JSON.stringify(state.scenes);
                if (changed || !state.timer) {
                    state.scenes = scenes;
                    state.index = 0;
                    if (state.timer) { window.clearTimeout(state.timer); }
                    rotate();
                }
            })
            .catch(function () { /* retry on next refresh */ });
    }

    refresh();
    window.setInterval(refresh, 30000);
})();

