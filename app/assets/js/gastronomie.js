/**
 * Rev. 84 (S2b): gastronomy menu experience — category tabs + dietary filter
 * pills. Progressive enhancement: without JS all categories stay visible and
 * all dishes remain readable; no dependencies, no CDN.
 */
(function () {
    'use strict';

    var tabs = document.querySelectorAll('[data-gastro-tab]');
    var cats = document.querySelectorAll('[data-gastro-cat]');
    if (tabs.length && cats.length) {
        var activate = function (key) {
            tabs.forEach(function (t) {
                t.classList.toggle('ch-tab--active', t.getAttribute('data-gastro-tab') === key);
            });
            cats.forEach(function (c) {
                c.hidden = c.getAttribute('data-gastro-cat') !== key;
            });
        };
        activate(tabs[0].getAttribute('data-gastro-tab'));
        tabs.forEach(function (t) {
            t.addEventListener('click', function () {
                activate(t.getAttribute('data-gastro-tab'));
            });
        });
    }

    var pills = document.querySelectorAll('[data-gastro-filter]');
    var cards = document.querySelectorAll('[data-dietary]');
    pills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            var filter = pill.getAttribute('data-gastro-filter');
            pills.forEach(function (p) {
                p.classList.toggle('ch-chip--active', p === pill);
            });
            cards.forEach(function (card) {
                var tags = (card.getAttribute('data-dietary') || '').split(',');
                card.hidden = !(filter === 'all' || tags.indexOf(filter) !== -1);
            });
        });
    });
})();
