/**
 * Rev. 114: Display Configurator UI logic (vanilla JS, no dependencies).
 *
 * - Tab switching between "individual displays" and "master configurations".
 * - JS-driven scene builder: add/remove scenes, layout-dependent tile slots.
 * - Serializes the scene blocks into the hidden JSON input on form submit
 *   (`data-scenes-json` in the same form).
 */
(function () {
    'use strict';

    var TILE_COUNTS = {
        fullscreen: 1, '50_50_h': 2, '50_50_v': 2, '70_30': 2, '3_tile': 3, '2x2': 4,
    };
    var MODULES = [
        'cinema_schedule_detail', 'cinema_schedule_compact',
        'advertisement', 'cinema_promo', 'interactive_touch_plan',
    ];

    /* ---- Tabs ----------------------------------------------------------- */
    var tabButtons = document.querySelectorAll('[data-dcfg-tab]');
    var panels = document.querySelectorAll('[data-dcfg-panel]');
    function showPanel(name) {
        panels.forEach(function (p) {
            p.hidden = p.getAttribute('data-dcfg-panel') !== name;
        });
        tabButtons.forEach(function (b) {
            b.classList.toggle('ch-btn--primary', b.getAttribute('data-dcfg-tab') === name);
        });
    }
    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            showPanel(btn.getAttribute('data-dcfg-tab'));
        });
    });
    if (window.location.hash === '#master' && document.querySelector('[data-dcfg-panel="master"]')) {
        showPanel('master');
    }

    /* ---- Scene builder --------------------------------------------------- */
    function buildTile(tileIndex, selectedModule, moduleOptions) {
        var wrap = document.createElement('label');
        wrap.className = 'ch-field';
        wrap.setAttribute('data-tile', '');
        var span = document.createElement('span');
        span.textContent = 'Tile ' + (tileIndex + 1);
        wrap.appendChild(span);
        var sel = document.createElement('select');
        sel.className = 'ch-input';
        sel.setAttribute('data-tile-module', '');
        MODULES.forEach(function (mod) {
            var opt = document.createElement('option');
            opt.value = mod;
            opt.textContent = moduleOptions[mod] || mod;
            if (mod === selectedModule) {
                opt.selected = true;
            }
            sel.appendChild(opt);
        });
        wrap.appendChild(sel);
        return wrap;
    }

    function moduleLabelsFromForm(form) {
        var map = {};
        var sample = form.querySelector('[data-tile-module]');
        if (sample) {
            Array.prototype.forEach.call(sample.options, function (o) {
                map[o.value] = o.textContent.trim();
            });
        }
        return map;
    }

    function syncTileCount(sceneEl) {
        var layoutSel = sceneEl.querySelector('[data-field="layoutMode"]');
        var tilesWrap = sceneEl.querySelector('[data-tiles]');
        if (!layoutSel || !tilesWrap) {
            return;
        }
        var want = TILE_COUNTS[layoutSel.value] || 1;
        var current = tilesWrap.querySelectorAll('[data-tile]');
        var labels = moduleLabelsFromForm(sceneEl.closest('form') || document);
        for (var i = current.length - 1; i >= want; i--) {
            current[i].parentNode.removeChild(current[i]);
        }
        for (var j = current.length; j < want; j++) {
            tilesWrap.appendChild(buildTile(j, 'cinema_schedule_detail', labels));
        }
    }

    function addScene(form) {
        var list = form.querySelector('[data-scenes-list]');
        if (!list) {
            return;
        }
        var existing = list.querySelectorAll('[data-scene]');
        var sceneEl;
        if (existing.length > 0) {
            sceneEl = existing[existing.length - 1].cloneNode(true);
        } else {
            sceneEl = document.createElement('fieldset');
            sceneEl.className = 'ch-card ch-card--item dispcfg-scene';
            sceneEl.setAttribute('data-scene', '');
            sceneEl.innerHTML =
                '<legend>Scene <span data-scene-num></span></legend>' +
                '<div class="ch-form-row">' +
                '<label class="ch-field"><span>Name</span>' +
                '<input class="ch-input" type="text" data-field="name" maxlength="80"></label>' +
                '<label class="ch-field"><span>Duration</span>' +
                '<input class="ch-input" type="number" data-field="durationSeconds" min="5" value="30"></label>' +
                '<label class="ch-field"><span>Layout</span>' +
                '<select class="ch-input" data-field="layoutMode">' +
                '<option value="fullscreen">fullscreen</option>' +
                '<option value="50_50_h">50/50 horizontal</option>' +
                '<option value="50_50_v">50/50 vertical</option>' +
                '<option value="70_30">70/30 focus</option>' +
                '<option value="3_tile">3-tile dashboard</option>' +
                '<option value="2x2">2x2 grid</option>' +
                '</select></label></div>' +
                '<div class="ch-form-row dispcfg-tiles" data-tiles></div>' +
                '<button class="ch-btn ch-btn--small" type="button" data-scene-remove>Remove scene</button>';
        }
        var nameInput = sceneEl.querySelector('[data-field="name"]');
        if (nameInput) { nameInput.value = 'Scene ' + (existing.length + 1); }
        var durInput = sceneEl.querySelector('[data-field="durationSeconds"]');
        if (durInput) { durInput.value = '30'; }
        sceneEl.removeAttribute('data-scene-id');
        list.appendChild(sceneEl);
        renumberScenes(form);
        bindScene(sceneEl);
        syncTileCount(sceneEl);
    }

    function renumberScenes(form) {
        var nums = form.querySelectorAll('[data-scene] [data-scene-num]');
        Array.prototype.forEach.call(nums, function (n, i) {
            n.textContent = String(i + 1);
        });
    }

    function bindScene(sceneEl) {
        var removeBtn = sceneEl.querySelector('[data-scene-remove]');
        if (removeBtn) {
            removeBtn.onclick = function () {
                var form = sceneEl.closest('form');
                sceneEl.parentNode.removeChild(sceneEl);
                if (form) {
                    renumberScenes(form);
                }
            };
        }
        var layoutSel = sceneEl.querySelector('[data-field="layoutMode"]');
        if (layoutSel) {
            layoutSel.onchange = function () { syncTileCount(sceneEl); };
        }
    }

    function serializeScenes(form) {
        var out = [];
        var scenes = form.querySelectorAll('[data-scene]');
        Array.prototype.forEach.call(scenes, function (sceneEl, idx) {
            var nameEl = sceneEl.querySelector('[data-field="name"]');
            var durEl = sceneEl.querySelector('[data-field="durationSeconds"]');
            var layoutEl = sceneEl.querySelector('[data-field="layoutMode"]');
            var tiles = [];
            var tileEls = sceneEl.querySelectorAll('[data-tile]');
            Array.prototype.forEach.call(tileEls, function (tileEl, ti) {
                var sel = tileEl.querySelector('[data-tile-module]');
                tiles.push({
                    position: ti,
                    moduleType: sel ? sel.value : 'cinema_schedule_detail',
                    config: {},
                });
            });
            out.push({
                id: sceneEl.getAttribute('data-scene-id') || ('scene_' + idx),
                name: nameEl ? nameEl.value : ('Scene ' + (idx + 1)),
                durationSeconds: durEl ? (parseInt(durEl.value, 10) || 30) : 30,
                layoutMode: layoutEl ? layoutEl.value : 'fullscreen',
                tiles: tiles.length ? tiles : [
                    { position: 0, moduleType: 'cinema_schedule_detail', config: {} },
                ],
            });
        });
        return out;
    }

    /* ---- Wiring ---------------------------------------------------------- */
    document.querySelectorAll('[data-scenes-root]').forEach(function (root) {
        var form = root.closest('form');
        if (!form) {
            return;
        }
        root.querySelectorAll('[data-scene]').forEach(bindScene);
        var addBtn = root.querySelector('[data-scene-add]');
        if (addBtn) {
            addBtn.addEventListener('click', function () { addScene(form); });
        }
        form.addEventListener('submit', function () {
            var hidden = form.querySelector('[data-scenes-json]');
            if (hidden) {
                hidden.value = JSON.stringify(serializeScenes(form));
            }
        });
    });
})();

