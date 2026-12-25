/**
 * Rev. 95: Management Center accordion cards — per-page state persistence and
 * the global Expand All / Collapse All toggle.
 *
 * Page key comes from the panel-content wrapper's data-mc-page attribute
 * (e.g. "management", "admin_launcher"). States are stored under
 * `mc-acc:<page>` in localStorage; cards without a saved entry stay collapsed
 * (all content sections are collapsed by default).
 */
(function () {
    var workspace = document.querySelector('.ch-panel-content');
    if (!workspace) { return; }
    var page = workspace.getAttribute('data-mc-page') || 'panel';
    var storageKey = 'mc-acc:' + page;
    var cards = workspace.querySelectorAll('details[data-mc-acc]');
    if (!cards.length) { return; }

    var state = {};
    try { state = JSON.parse(window.localStorage.getItem(storageKey) || '{}') || {}; }
    catch (err) { state = {}; }

    cards.forEach(function (card) {
        var id = card.getAttribute('data-mc-acc');
        if (Object.prototype.hasOwnProperty.call(state, id)) {
            card.open = !!state[id];
        }
        card.addEventListener('toggle', function () {
            state[id] = card.open;
            try { window.localStorage.setItem(storageKey, JSON.stringify(state)); } catch (err) {}
            updateButton();
        });
    });

    var btn = document.querySelector('[data-mc-acc-all]');
    function allOpen() {
        return Array.prototype.every.call(cards, function (c) { return c.open; });
    }
    function updateButton() {
        if (!btn) { return; }
        btn.textContent = allOpen()
            ? btn.getAttribute('data-label-close')
            : btn.getAttribute('data-label-open');
    }
    if (btn) {
        btn.addEventListener('click', function () {
            var expand = !allOpen();
            cards.forEach(function (card) {
                card.open = expand;
                state[card.getAttribute('data-mc-acc')] = expand;
            });
            try { window.localStorage.setItem(storageKey, JSON.stringify(state)); } catch (err) {}
            updateButton();
        });
    }
    updateButton();
})();
