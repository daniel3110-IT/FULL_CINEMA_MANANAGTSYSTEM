/**
 * Rev. 102 (Slice 1): Tier-2 module navigation behaviour —
 *   - only one category dropdown open at a time,
 *   - outside click / Escape closes open dropdowns,
 *   - mobile drawer toggle (burger) below the desktop breakpoint.
 * Native <details> keeps the menu usable without JS.
 */
(function () {
    var nav = document.querySelector('.ch-meganav');
    if (!nav) { return; }

    var burger = nav.querySelector('[data-meganav-toggle]');
    if (burger) {
        burger.addEventListener('click', function () {
            var open = nav.classList.toggle('is-open');
            burger.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    var cats = Array.prototype.slice.call(nav.querySelectorAll('.ch-meganav__details'));
    cats.forEach(function (d) {
        d.addEventListener('toggle', function () {
            if (!d.open) { return; }
            cats.forEach(function (other) {
                if (other !== d && other.open) { other.open = false; }
            });
        });
    });

    document.addEventListener('click', function (ev) {
        if (!nav.contains(ev.target)) {
            cats.forEach(function (d) { d.open = false; });
        }
    });

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') {
            cats.forEach(function (d) { d.open = false; });
        }
    });
})();
