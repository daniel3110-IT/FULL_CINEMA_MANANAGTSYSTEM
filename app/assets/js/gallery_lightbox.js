/**
 * Rev. 103: Galerie lightbox — full-screen preview for VectorCraft diagrams
 * and PhotoCraft showcase cards. Opens on [data-gal-lightbox] clicks, closes
 * on click / Escape. No dependencies.
 */
(function () {
    'use strict';
    var links = document.querySelectorAll('[data-gal-lightbox]');
    if (!links.length) { return; }

    var box = null;
    function ensureBox() {
        if (box) { return box; }
        box = document.createElement('div');
        box.className = 'gal-lightbox';
        box.setAttribute('role', 'dialog');
        box.setAttribute('aria-modal', 'true');
        box.hidden = true;
        box.innerHTML = '<button type="button" class="gal-lightbox__close" aria-label="Close">×</button>'
            + '<img class="gal-lightbox__img" src="" alt="">'
            + '<p class="gal-lightbox__caption"></p>';
        document.body.appendChild(box);
        box.addEventListener('click', function (ev) {
            if (ev.target === box || ev.target.classList.contains('gal-lightbox__close')) {
                box.hidden = true;
            }
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') { box.hidden = true; }
        });
        return box;
    }

    Array.prototype.forEach.call(links, function (a) {
        a.addEventListener('click', function (ev) {
            ev.preventDefault();
            var b = ensureBox();
            var img = b.querySelector('.gal-lightbox__img');
            img.src = a.getAttribute('data-gal-lightbox') || a.getAttribute('href') || '';
            img.alt = a.getAttribute('data-gal-title') || '';
            b.querySelector('.gal-lightbox__caption').textContent = a.getAttribute('data-gal-title') || '';
            b.hidden = false;
        });
    });
})();
