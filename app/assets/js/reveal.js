/**
 * Rev. 84 (D1): minimal scroll-reveal — adds .is-visible to [data-reveal]
 * elements when they enter the viewport. Progressive enhancement; honours
 * prefers-reduced-motion; no dependencies, no CDN.
 */
(function () {
    'use strict';
    var nodes = document.querySelectorAll('[data-reveal]');
    if (!nodes.length) {
        return;
    }
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduced || typeof IntersectionObserver === 'undefined') {
        nodes.forEach(function (el) { el.classList.add('is-visible'); });
        return;
    }
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    nodes.forEach(function (el) { observer.observe(el); });
})();
