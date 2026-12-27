/**
 * Rev. 95: Management Center accordion cards — per-page state persistence and
 * the global Expand All / Collapse All toggle.
 * Rev. 100: universal collapsible UI —
 *   - every legacy static <section class="ch-card"> (with a .ch-card__title
 *     heading) is upgraded in the DOM to the same <details class="mc-acc">
 *     accordion pattern used by admin_sso / admin_nextcloud;
 *   - every <details class="ch-card"> / <details data-mc-acc> already on a
 *     page is included in the state map and the Expand/Collapse-All button.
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
    var autoId = 0;

    /* Rev. 100: upgrade legacy static cards to the accordion pattern. */
    function enhanceLegacyCards() {
        var sections = workspace.querySelectorAll('section.ch-card');
        Array.prototype.forEach.call(sections, function (section) {
            if (section.closest('details')) { return; }
            var heading = null;
            var kids = section.children;
            for (var i = 0; i < kids.length; i++) {
                if (kids[i].classList && kids[i].classList.contains('ch-card__title')) {
                    heading = kids[i];
                    break;
                }
            }
            if (!heading) { return; }

            var details = document.createElement('details');
            details.className = 'mc-acc ch-card ch-mb';
            details.setAttribute('data-mc-acc', 'auto-' + (++autoId));

            var summary = document.createElement('summary');
            summary.className = 'mc-acc__summary';
            var title = document.createElement('span');
            title.className = 'mc-acc__title';
            title.innerHTML = heading.innerHTML;
            summary.appendChild(title);

            var body = document.createElement('div');
            body.className = 'mc-acc__body';

            var move = [];
            for (var j = 0; j < kids.length; j++) {
                if (kids[j] !== heading) { move.push(kids[j]); }
            }
            move.forEach(function (node) { body.appendChild(node); });

            details.appendChild(summary);
            details.appendChild(body);
            section.parentNode.replaceChild(details, section);
        });
    }

    enhanceLegacyCards();

    /* Collect every accordion card: explicit data-mc-acc + details.ch-card. */
    var cards = workspace.querySelectorAll('details[data-mc-acc], details.ch-card, details.mc-acc');
    if (!cards.length) { return; }
    Array.prototype.forEach.call(cards, function (card) {
        if (!card.hasAttribute('data-mc-acc')) {
            card.setAttribute('data-mc-acc', 'card-' + (++autoId));
        }
    });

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
