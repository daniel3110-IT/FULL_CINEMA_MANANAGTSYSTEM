/**
 * Rev. 105: Interactive 2D cinema floor plan (Galerie → Interaktiver 2D-Lageplan).
 *
 * ES module, zero dependencies. Zoom (buttons/wheel/keys), pan (pointer/keys),
 * layer filter, clickable zone inspector, PNG export, reduced-motion aware.
 */
const root = document.querySelector('[data-gal-root]');
if (root) {
    const canvas = root.querySelector('[data-gal-canvas]');
    let svg = canvas ? canvas.querySelector('svg') : null;
    const dataEl = document.getElementById('gal-data');
    const inspector = root.querySelector('[data-gal-inspector]');
    const SVG_URL = 'assets/images/floorplan/cinehaus_floorplan.svg';

    let zones = {};
    try { zones = JSON.parse((dataEl && dataEl.textContent) || '{}').zones || {}; } catch (e) { zones = {}; }

    const state = { scale: 1, tx: 0, ty: 0, layer: 'all' };
    const MIN = 0.6, MAX = 6;
    const all = (sel, el) => Array.from((el || document).querySelectorAll(sel));

    function applyTransform() {
        if (svg) { svg.style.transform = `translate(${state.tx}px,${state.ty}px) scale(${state.scale})`; }
    }
    function resetView() { state.scale = 1; state.tx = 0; state.ty = 0; applyTransform(); }
    function zoomBy(f) { state.scale = Math.min(MAX, Math.max(MIN, state.scale * f)); applyTransform(); }

    /* ---- Zoom buttons / reset / layer filter ------------------------------- */
    all('[data-gal-zoom]', root).forEach((btn) => btn.addEventListener('click', () => {
        zoomBy(btn.getAttribute('data-gal-zoom') === 'in' ? 1.2 : 1 / 1.2);
    }));
    all('[data-gal-reset]', root).forEach((btn) => btn.addEventListener('click', resetView));
    all('[data-gal-layer]', root).forEach((btn) => btn.addEventListener('click', () => {
        state.layer = btn.getAttribute('data-gal-layer') || 'all';
        all('[data-gal-layer]', root).forEach((b) => b.classList.toggle('is-active', b === btn));
        if (canvas) { canvas.setAttribute('data-layer-filter', state.layer); }
    }));

    /* ---- Pointer pan + wheel zoom ------------------------------------------ */
    let drag = null;
    if (canvas) {
        canvas.addEventListener('pointerdown', (ev) => {
            if (ev.button !== 0) { return; }
            drag = { x: ev.clientX, y: ev.clientY, tx: state.tx, ty: state.ty };
            canvas.setPointerCapture(ev.pointerId);
            canvas.classList.add('is-dragging');
        });
        canvas.addEventListener('pointermove', (ev) => {
            if (!drag) { return; }
            state.tx = drag.tx + (ev.clientX - drag.x);
            state.ty = drag.ty + (ev.clientY - drag.y);
            applyTransform();
        });
        const endDrag = () => { drag = null; canvas.classList.remove('is-dragging'); };
        canvas.addEventListener('pointerup', endDrag);
        canvas.addEventListener('pointercancel', endDrag);
        canvas.addEventListener('wheel', (ev) => {
            ev.preventDefault();
            zoomBy(ev.deltaY < 0 ? 1.12 : 1 / 1.12);
        }, { passive: false });

        /* ---- Keyboard navigation (canvas is tabbable) ---------------------- */
        canvas.setAttribute('tabindex', '0');
        canvas.addEventListener('keydown', (ev) => {
            const step = 40;
            switch (ev.key) {
                case '+': case '=': zoomBy(1.2); ev.preventDefault(); break;
                case '-': case '_': zoomBy(1 / 1.2); ev.preventDefault(); break;
                case '0': case 'Escape': resetView(); ev.preventDefault(); break;
                case 'ArrowLeft': state.tx += step; applyTransform(); ev.preventDefault(); break;
                case 'ArrowRight': state.tx -= step; applyTransform(); ev.preventDefault(); break;
                case 'ArrowUp': state.ty += step; applyTransform(); ev.preventDefault(); break;
                case 'ArrowDown': state.ty -= step; applyTransform(); ev.preventDefault(); break;
                default: break;
            }
        });
    }

    /* ---- Zone inspector ----------------------------------------------------- */
    function openInspector(zoneId) {
        const z = zones[zoneId];
        if (!z || !inspector) { return; }
        const de = document.documentElement.lang !== 'en';
        const title = inspector.querySelector('[data-gal-insp-title]');
        const desc = inspector.querySelector('[data-gal-insp-desc]');
        const facts = inspector.querySelector('[data-gal-insp-facts]');
        if (title) { title.textContent = de ? z.de : z.en; }
        if (desc) { desc.textContent = de ? z.desc_de : z.desc_en; }
        if (facts) {
            facts.innerHTML = '';
            (z.facts || []).forEach((f) => {
                const dt = document.createElement('dt');
                dt.textContent = de ? f[0] : f[1];
                const dd = document.createElement('dd');
                dd.textContent = f[2];
                facts.appendChild(dt); facts.appendChild(dd);
            });
        }
        inspector.hidden = false;
    }

    function wireZones() {
        if (!canvas) { return; }
        all('[data-zone]', canvas).forEach((zoneEl) => {
            if (zoneEl.dataset.galWired === '1') { return; }
            zoneEl.dataset.galWired = '1';
            zoneEl.addEventListener('click', (ev) => {
                ev.stopPropagation();
                openInspector(zoneEl.getAttribute('data-zone'));
            });
            zoneEl.setAttribute('tabindex', '0');
            zoneEl.addEventListener('keydown', (ev) => {
                if (ev.key === 'Enter' || ev.key === ' ') {
                    ev.preventDefault();
                    openInspector(zoneEl.getAttribute('data-zone'));
                }
            });
        });
    }

    /* Rev. 105b: the map must be interactive even when the server-side SVG
       inline failed — fetch the standalone floor plan and inject it, then wire
       the zones and re-apply the current transform. */
    function activateSvg() {
        svg = canvas ? canvas.querySelector('svg') : svg;
        wireZones();
        applyTransform();
    }

    if (canvas && svg) {
        activateSvg();
    } else if (canvas) {
        canvas.classList.add('is-loading');
        fetch(SVG_URL, { credentials: 'same-origin' })
            .then((r) => (r.ok ? r.text() : Promise.reject(new Error('svg'))))
            .then((txt) => {
                canvas.innerHTML = txt;
                canvas.classList.remove('is-loading');
                activateSvg();
            })
            .catch(() => { canvas.classList.remove('is-loading'); });
    }
    if (inspector) {
        const closeBtn = inspector.querySelector('[data-gal-close]');
        if (closeBtn) { closeBtn.addEventListener('click', () => { inspector.hidden = true; }); }
    }

    /* ---- Export floor plan as PNG ------------------------------------------ */
    const exportBtn = root.querySelector('[data-gal-export]');
    if (exportBtn) {
        exportBtn.addEventListener('click', () => {
            if (!svg) { return; }
            const clone = svg.cloneNode(true);
            clone.style.transform = '';
            const xml = new XMLSerializer().serializeToString(clone);
            const blob = new Blob([xml], { type: 'image/svg+xml' });
            const url = URL.createObjectURL(blob);
            const img = new Image();
            img.onload = () => {
                const out = document.createElement('canvas');
                out.width = 1600; out.height = 1000;
                const ctx = out.getContext('2d');
                if (!ctx) { URL.revokeObjectURL(url); return; }
                ctx.drawImage(img, 0, 0, out.width, out.height);
                URL.revokeObjectURL(url);
                out.toBlob((png) => {
                    if (!png) { return; }
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(png);
                    a.download = 'cinehaus_floorplan.png';
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                }, 'image/png');
            };
            img.onerror = () => URL.revokeObjectURL(url);
            img.src = url;
        });
    }

    applyTransform();
}
