/**
 * Rev. 88: unified gastronomy catalog — collapsible category accordions,
 * filter pills, live search and sort on the Restaurant / Bar & Lounge /
 * Snacks & Getränke pages. Progressive enhancement: without JS all categories
 * render expanded and fully readable; no dependencies, no CDN.
 */
(function () {
    'use strict';

    var root = document.querySelector('[data-gastro-catalog]');
    if (!root) {
        return;
    }

    var accs = Array.prototype.slice.call(root.querySelectorAll('[data-gastro-acc]'));
    var pills = Array.prototype.slice.call(root.querySelectorAll('[data-gastro-filter]'));
    var search = root.querySelector('[data-gastro-search]');
    var sort = root.querySelector('[data-gastro-sort]');
    var countTpl = root.getAttribute('data-count-template') || '%d Artikel';
    var activeFilter = 'all';
    var searchTerm = '';

    accs.forEach(function (acc) {
        var items = Array.prototype.slice.call(acc.querySelectorAll('[data-gastro-item]'));
        items.forEach(function (item, index) {
            item._gastroOrder = index;
        });
        var toggle = acc.querySelector('[data-gastro-acc-toggle]');
        if (toggle) {
            toggle.addEventListener('click', function () {
                setOpen(acc, !acc.classList.contains('is-open'));
            });
        }
    });

    function setOpen(acc, open) {
        acc.classList.toggle('is-open', open);
        var toggle = acc.querySelector('[data-gastro-acc-toggle]');
        var body = acc.querySelector('[data-gastro-acc-body]');
        if (toggle) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        if (body) {
            body.hidden = !open;
        }
    }

    function applyFilter() {
        var filtering = activeFilter !== 'all' || searchTerm !== '';
        accs.forEach(function (acc) {
            var items = acc.querySelectorAll('[data-gastro-item]');
            var visible = 0;
            Array.prototype.forEach.call(items, function (item) {
                var tags = (item.getAttribute('data-dietary') || '').split(',');
                var matchesFilter = activeFilter === 'all' || tags.indexOf(activeFilter) !== -1;
                var matchesSearch = searchTerm === ''
                    || (item.textContent || '').toLowerCase().indexOf(searchTerm) !== -1;
                var show = matchesFilter && matchesSearch;
                item.hidden = !show;
                if (show) {
                    visible += 1;
                }
            });
            acc.hidden = visible === 0;
            var badge = acc.querySelector('[data-gastro-acc-count]');
            if (badge) {
                badge.textContent = countTpl.replace('%d', String(visible));
            }
            if (filtering) {
                setOpen(acc, visible > 0);
            }
        });
        if (!filtering) {
            accs.forEach(function (acc) {
                setOpen(acc, false);
            });
        }
    }

    function sortItems(mode) {
        accs.forEach(function (acc) {
            var grid = acc.querySelector('.ch-gastro-grid');
            if (!grid) {
                return;
            }
            var items = Array.prototype.slice.call(grid.querySelectorAll('[data-gastro-item]'));
            items.sort(function (a, b) {
                if (mode === 'preis_auf') {
                    return Number(a.getAttribute('data-price')) - Number(b.getAttribute('data-price'));
                }
                if (mode === 'preis_ab') {
                    return Number(b.getAttribute('data-price')) - Number(a.getAttribute('data-price'));
                }
                if (mode === 'name_az') {
                    return (a.getAttribute('data-name') || '')
                        .localeCompare(b.getAttribute('data-name') || '', 'de');
                }
                return (a._gastroOrder || 0) - (b._gastroOrder || 0);
            });
            items.forEach(function (item) {
                grid.appendChild(item);
            });
        });
    }

    pills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            activeFilter = pill.getAttribute('data-gastro-filter') || 'all';
            pills.forEach(function (other) {
                var isActive = other === pill;
                other.classList.toggle('ch-chip--active', isActive);
                other.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });
            applyFilter();
        });
    });

    if (search) {
        search.addEventListener('input', function () {
            searchTerm = search.value.trim().toLowerCase();
            applyFilter();
        });
    }

    if (sort) {
        sort.addEventListener('change', function () {
            sortItems(sort.value);
        });
    }

    // Initial state: every category accordion is collapsed (closed by default).
    accs.forEach(function (acc) {
        setOpen(acc, false);
    });
})();

/**
 * Rev. 98: standalone collapsible accordions outside the catalog root
 * (Dinner/Seasonal menus, In-Seat Dining) — same ch-acc markup, own toggle.
 */
(function () {
    'use strict';
    Array.prototype.forEach.call(document.querySelectorAll('[data-acc-solo]'), function (acc) {
        var toggle = acc.querySelector('[data-acc-solo-toggle]');
        var body = acc.querySelector('[data-acc-solo-body]');
        if (!toggle || !body) {
            return;
        }
        function setOpen(open) {
            acc.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            body.hidden = !open;
        }
        toggle.addEventListener('click', function () {
            setOpen(!acc.classList.contains('is-open'));
        });
        setOpen(false);
    });
})();

/**
 * Rev. 98: two-step lounge reservation selector (seite=bar) — Step 1 date tabs
 * switch the visible Step 2 time-slot chip panel. Without JS all panels stay
 * visible (the date tabs then act as plain anchors).
 */
(function () {
    'use strict';
    Array.prototype.forEach.call(document.querySelectorAll('[data-slot-tabs]'), function (tabs) {
        var scope = tabs.closest('form') || document;
        var panels = Array.prototype.slice.call(scope.querySelectorAll('[data-slot-panel]'));
        var tabButtons = Array.prototype.slice.call(tabs.querySelectorAll('[data-slot-tab]'));
        if (panels.length === 0 || tabButtons.length === 0) {
            return;
        }
        function activate(key) {
            tabButtons.forEach(function (tab) {
                var on = tab.getAttribute('data-slot-tab') === key;
                tab.classList.toggle('is-active', on);
                tab.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            panels.forEach(function (panel) {
                panel.hidden = panel.getAttribute('data-slot-panel') !== key;
            });
        }
        tabButtons.forEach(function (tab) {
            tab.addEventListener('click', function () {
                activate(tab.getAttribute('data-slot-tab'));
            });
        });
        activate(panels[0].getAttribute('data-slot-panel'));
    });
})();
