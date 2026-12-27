/**
 * Rev. 100: POS / Kassensystem collapsible sections.
 *
 * Every product category, item group, sidebar and panel inside the POS shell
 * is a native <details data-pos-acc> accordion. This module persists the
 * open/closed state per panel id in localStorage and wires the
 * "Alle aufklappen / Alle einklappen" toolbar button.
 */
(function () {
    var shell = document.querySelector('[data-pos-root]') || document;
    var cards = shell.querySelectorAll('details[data-pos-acc]');
    if (!cards.length) { return; }

    var storageKey = 'pos-acc';
    var state = {};
    try { state = JSON.parse(window.localStorage.getItem(storageKey) || '{}') || {}; }
    catch (err) { state = {}; }

    cards.forEach(function (card) {
        var id = card.getAttribute('data-pos-acc');
        if (Object.prototype.hasOwnProperty.call(state, id)) {
            card.open = !!state[id];
        }
        card.addEventListener('toggle', function () {
            state[id] = card.open;
            try { window.localStorage.setItem(storageKey, JSON.stringify(state)); } catch (err) {}
            updateButtons();
        });
    });

    var buttons = document.querySelectorAll('[data-pos-acc-all]');

    function allOpen() {
        return Array.prototype.every.call(cards, function (c) { return c.open; });
    }

    function updateButtons() {
        Array.prototype.forEach.call(buttons, function (btn) {
            btn.textContent = allOpen()
                ? btn.getAttribute('data-label-close')
                : btn.getAttribute('data-label-open');
        });
    }

    Array.prototype.forEach.call(buttons, function (btn) {
        btn.addEventListener('click', function () {
            var expand = !allOpen();
            cards.forEach(function (card) {
                card.open = expand;
                state[card.getAttribute('data-pos-acc')] = expand;
            });
            try { window.localStorage.setItem(storageKey, JSON.stringify(state)); } catch (err) {}
            updateButtons();
        });
    });

    updateButtons();
})();
