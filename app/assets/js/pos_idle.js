/**
 * Phase "POS" (2026-12-31): idle lock — after 90 s without input the POS
 * workspace locks and asks for the staff PIN. The PIN is configured via
 * Konfiguration key `pos_idle_pin` (empty = feature disabled); only its
 * SHA-256 hash reaches the page (data-pos-pin-hash on <body>).
 */
(() => {
    const body = document.body;
    if (!body || !body.classList.contains('ch-pos-body')) { return; }
    const idleMs = parseInt(body.dataset.posIdleMs || '0', 10);
    const pinHash = (body.dataset.posPinHash || '').trim();
    if (!idleMs || !pinHash) { return; }

    let timer = null;
    let locked = false;
    let overlay = null;

    const style = document.createElement('style');
    style.textContent =
        '.ch-pos-idle{position:fixed;inset:0;z-index:9999;display:flex;align-items:center;' +
        'justify-content:center;background:rgba(8,8,12,.86);backdrop-filter:blur(6px)}' +
        '.ch-pos-idle__box{min-width:280px;max-width:360px;padding:1.25rem 1.5rem;' +
        'border-radius:12px;background:#15151c;color:#f3ede2;text-align:center;' +
        'box-shadow:0 12px 40px rgba(0,0,0,.5)}' +
        '.ch-pos-idle__title{display:block;font-size:1.05rem;margin-bottom:.35rem}' +
        '.ch-pos-idle__hint{margin:0 0 .75rem;font-size:.78rem;opacity:.65}' +
        '.ch-pos-idle__pin{width:100%;box-sizing:border-box;padding:.6rem .75rem;' +
        'font-size:1.4rem;letter-spacing:.35em;text-align:center;border-radius:8px;' +
        'border:1px solid rgba(255,255,255,.25);background:#0d0d13;color:#fff}' +
        '.ch-pos-idle__err{margin:.5rem 0 0;font-size:.78rem;color:#ff8a80}';
    document.head.appendChild(style);

    const sha256 = async (text) => {
        const buf = new TextEncoder().encode(text);
        const dig = await crypto.subtle.digest('SHA-256', buf);
        return Array.from(new Uint8Array(dig)).map((b) => b.toString(16).padStart(2, '0')).join('');
    };

    const unlock = () => {
        if (overlay) { overlay.remove(); overlay = null; }
        locked = false;
        arm();
    };

    const buildOverlay = () => {
        overlay = document.createElement('div');
        overlay.className = 'ch-pos-idle';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.innerHTML =
            '<div class="ch-pos-idle__box">' +
            '<strong class="ch-pos-idle__title">Station gesperrt – PIN eingeben</strong>' +
            '<p class="ch-pos-idle__hint">Automatische Sperre nach 90 Sekunden Inaktivität.</p>' +
            '<input class="ch-pos-idle__pin" type="password" inputmode="numeric" ' +
            'autocomplete="off" aria-label="PIN" maxlength="12">' +
            '<p class="ch-pos-idle__err" hidden>Falsche PIN – bitte erneut versuchen.</p>' +
            '</div>';
        document.body.appendChild(overlay);
        const input = overlay.querySelector('.ch-pos-idle__pin');
        const err = overlay.querySelector('.ch-pos-idle__err');
        input.addEventListener('keydown', async (ev) => {
            if (ev.key !== 'Enter') { return; }
            ev.preventDefault();
            const hash = await sha256(input.value.trim());
            if (hash === pinHash) {
                unlock();
            } else {
                err.hidden = false;
                input.value = '';
                input.focus();
            }
        });
        window.setTimeout(() => input.focus(), 40);
    };

    const lock = () => {
        if (locked) { return; }
        locked = true;
        buildOverlay();
    };

    const arm = () => {
        if (timer) { clearTimeout(timer); }
        if (locked) { return; }
        timer = setTimeout(lock, idleMs);
    };

    ['pointerdown', 'keydown', 'touchstart', 'mousemove'].forEach((ev) => {
        document.addEventListener(ev, () => { if (!locked) { arm(); } }, { passive: true });
    });
    arm();
})();
