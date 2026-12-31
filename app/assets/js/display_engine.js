/**
 * Rev. 107: Kiosk Display Engine (public, zero-auth).
 *
 * - Pairing flow when no screen slug is bound (pair_init → poll pair_status).
 * - Fetches the public display API, caches payload in localStorage for offline
 *   resilience, and detects sync_version bumps for instant refresh.
 * - Renders the layout (FOYER_SPLIT / BOX_OFFICE_COLS / AUDITORIUM_DOOR /
 *   CONCESSION_BOARD), runs the mixed-media playlist, live clock and ticker.
 */
const root = document.querySelector('[data-display-root]');
if (root) {
    const slug = (root.dataset.screenSlug || '').trim();
    const API = root.dataset.api || '?seite=api_public_display';
    const lang = root.dataset.lang === 'en' ? 'en' : 'de';
    const t = (de, en) => (lang === 'en' ? en : de);
    const app = root.querySelector('[data-dsp-app]');
    const CACHE = 'cinehaus_display_' + (slug || 'pair');

    const esc = (v) => String(v == null ? '' : v).replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));
    const toMin = (hhmm) => {
        const p = String(hhmm || '00:00').split(':');
        return parseInt(p[0] || '0', 10) * 60 + parseInt(p[1] || '0', 10);
    };
    const nowMin = () => { const d = new Date(); return d.getHours() * 60 + d.getMinutes(); };
    const fmtPrice = (v) => (Number(v) || 0).toFixed(2).replace('.', ',') + ' €';

    let state = { data: null, sync: -1, frameBuilt: false, playlistTimer: null, slide: 0, offline: false };

    /* ---- Pairing ---------------------------------------------------------- */
    async function runPairing() {
        const codeEl = app.querySelector('[data-dsp-pair-code]');
        const statusEl = app.querySelector('[data-dsp-pair-status]');
        try {
            const res = await fetch(API + '&action=pair_init', { method: 'POST' });
            const json = await res.json();
            if (!json || !json.ok) { throw new Error('pair_init'); }
            const code = json.pairingCode;
            if (codeEl) { codeEl.textContent = code; }
            if (statusEl) {
                statusEl.textContent = t(
                    'Code im Management Center eingeben: Kino-Display → Koppeln',
                    'Enter this code in the Management Center: Kino-Display → Pair'
                );
            }
            const poll = setInterval(async () => {
                try {
                    const r = await fetch(API + '&action=pair_status&code=' + encodeURIComponent(code));
                    const s = await r.json();
                    if (s && s.ok && s.paired && s.screenSlug) {
                        clearInterval(poll);
                        const url = new URL(location.href);
                        url.searchParams.set('screen', s.screenSlug);
                        location.replace(url.toString());
                    }
                } catch (e) { /* keep polling */ }
            }, 3000);
        } catch (e) {
            if (statusEl) {
                statusEl.textContent = t('Kopplung fehlgeschlagen – neuer Versuch …', 'Pairing failed – retrying …');
            }
            setTimeout(runPairing, 8000);
        }
    }

    /* ---- Payload + offline cache ----------------------------------------- */
    async function fetchPayload() {
        try {
            const res = await fetch(API + '&action=payload&screen=' + encodeURIComponent(slug), { cache: 'no-store' });
            const json = await res.json();
            if (json && json.ok) {
                state.offline = false;
                try { localStorage.setItem(CACHE, JSON.stringify(json)); } catch (e) { /* ignore */ }
                return json;
            }
        } catch (e) { /* fall through to cache */ }
        try {
            const cached = localStorage.getItem(CACHE);
            if (cached) { state.offline = true; return JSON.parse(cached); }
        } catch (e) { /* ignore */ }
        return null;
    }
    /* ---- Persistent DOM refs + frame ------------------------------------- */
    const el = {};
    function buildFrame(data) {
        const sc = data.screen || {};
        root.dataset.orientation = sc.orientation || 'LANDSCAPE';
        app.innerHTML = '';
        const frame = document.createElement('div');
        frame.className = 'dsp-frame';
        frame.innerHTML =
            '<header class="dsp-top"><span class="dsp-brand">CINEHAUS</span>' +
            '<span class="dsp-clock" data-dsp-clock></span></header>' +
            '<main class="dsp-main" data-dsp-main data-layout="' + esc(sc.layout_mode || 'FOYER_SPLIT') + '">' +
            '<div class="dsp-content" data-dsp-content></div>' +
            '<div class="dsp-media" data-dsp-media></div></main>' +
            '<div class="dsp-ticker"><span class="dsp-ticker__track" data-dsp-ticker></span></div>';
        app.appendChild(frame);
        el.main = frame.querySelector('[data-dsp-main]');
        el.content = frame.querySelector('[data-dsp-content]');
        el.media = frame.querySelector('[data-dsp-media]');
        el.clock = frame.querySelector('[data-dsp-clock]');
        el.ticker = frame.querySelector('[data-dsp-ticker]');
        state.frameBuilt = true;
        tickClock();
    }

    function tickClock() {
        if (!el.clock) { return; }
        const d = new Date();
        const p = (n) => String(n).padStart(2, '0');
        el.clock.textContent = p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
    }
    setInterval(tickClock, 1000);

    /* ---- Layout renderers ------------------------------------------------ */
    function visibleShows(data) {
        const grace = Number((data.screen || {}).grace_period_min || 10);
        const now = nowMin();
        return (data.showtimes || []).filter((s) => now <= toMin(s.start) + grace);
    }

    function renderFoyer(data) {
        const lead = Number((data.screen || {}).lead_time_min || 15);
        const now = nowMin();
        const shows = visibleShows(data).slice(0, 6);
        const rows = shows.map((s) => {
            const st = toMin(s.start);
            const isNext = st >= now && (st - now) <= lead;
            return '<div class="dsp-show' + (isNext ? ' is-next' : '') + '">' +
                (s.poster ? '<img class="dsp-show__poster" src="' + esc(s.poster) + '" alt="">' : '<div class="dsp-show__poster"></div>') +
                '<div><div class="dsp-show__title">' + esc(s.title) +
                (isNext ? '<span class="dsp-badge-soon">' + esc(t('Einlass', 'Doors')) + '</span>' : '') +
                '</div><div class="dsp-show__meta">' + esc(s.hall) + ' · ' + esc(s.format) + '/' + esc(s.language) +
                ' · FSK ' + esc(s.fsk) + '</div></div>' +
                '<div class="dsp-show__time">' + esc(s.start) + '</div></div>';
        }).join('');
        return '<section class="dsp-shows">' +
            (rows || '<p class="dsp-show__meta">' + esc(t('Heute keine Vorstellungen mehr.', 'No more screenings today.')) + '</p>') +
            '</section>';
    }

    function renderBoxOffice(data) {
        const byHall = {};
        visibleShows(data).forEach((s) => {
            const k = s.hall || '?';
            (byHall[k] = byHall[k] || []).push(s);
        });
        const cols = Object.keys(byHall).map((hall) => {
            const items = byHall[hall].map((s) =>
                '<div class="dsp-col__item">' +
                (s.poster ? '<img src="' + esc(s.poster) + '" alt="">' : '') +
                '<div><div class="dsp-col__t">' + esc(s.title) + '</div>' +
                '<div class="dsp-col__m">' + esc(s.start) + '–' + esc(s.end) + ' · FSK ' + esc(s.fsk) +
                ' · ' + esc(s.format) + '/' + esc(s.language) + '</div></div></div>'
            ).join('');
            return '<div class="dsp-col"><div class="dsp-col__hall">' + esc(t('Saal', 'Hall')) + ' ' + esc(hall) + '</div>' + items + '</div>';
        }).join('');
        return '<section class="dsp-cols">' + cols + '</section>';
    }
    function renderDoor(data) {
        const audId = Number((data.screen || {}).auditorium_id || 0);
        const shows = visibleShows(data).filter((s) => !audId || Number(s.hall_id) === audId);
        const first = shows[0];
        const open = data.admission && data.admission.doors_open === true;
        const filmHtml = first
            ? '<div class="dsp-door__film">' +
              (first.poster ? '<img class="dsp-door__poster" src="' + esc(first.poster) + '" alt="">' : '') +
              '<div><h2 class="dsp-door__title">' + esc(first.title) + '</h2>' +
              '<div class="dsp-door__times">' + esc(first.start) + '–' + esc(first.end) + ' · ' + esc(first.hall) +
              ' · FSK ' + esc(first.fsk) + '</div></div></div>'
            : '<p class="dsp-door__times">' + esc(t('Keine Vorstellung mehr geplant.', 'No screening scheduled.')) + '</p>';
        const light = '<div class="dsp-light ' + (open ? 'is-open' : 'is-closed') + '">' +
            (open ? esc(t('Einlass läuft', 'Doors open')) : esc(t('Saal geschlossen', 'Please wait'))) + '</div>';
        return '<section class="dsp-door">' + filmHtml + light + '</section>';
    }

    function renderConcession(data) {
        const groups = {};
        (data.concessions || []).forEach((c) => {
            (groups[c.category] = groups[c.category] || []).push(c);
        });
        const cats = Object.keys(groups).map((cat) => {
            const rows = groups[cat].map((c) =>
                '<div class="dsp-conc__row' + (c.is_sold_out ? ' is-out' : '') + '"><span>' + esc(c.name) +
                (c.size_label ? ' <small>(' + esc(c.size_label) + ')</small>' : '') +
                (c.is_sold_out ? ' <span class="dsp-conc__out">' + esc(t('Ausverkauft', 'Sold out')) + '</span>' : '') +
                '</span><span>' + esc(fmtPrice(c.price)) + '</span></div>'
            ).join('');
            return '<div class="dsp-conc__cat"><h3>' + esc(cat) + '</h3>' + rows + '</div>';
        }).join('');
        return '<section class="dsp-conc">' + cats + '</section>';
    }

    function updateMain(data) {
        if (!el.content) { return; }
        const mode = (data.screen || {}).layout_mode || 'FOYER_SPLIT';
        el.main.dataset.layout = mode;
        let html = '';
        if (mode === 'BOX_OFFICE_COLS') { html = renderBoxOffice(data); }
        else if (mode === 'AUDITORIUM_DOOR') { html = renderDoor(data); }
        else if (mode === 'CONCESSION_BOARD') { html = renderConcession(data); }
        else { html = renderFoyer(data); }
        // Phase II S4-009: offline banner with the sleeping CineOwl (M7) while
        // the display runs on its last known cached payload.
        if (state.offline) {
            const offArt = (data && data.mascot_offline) || '';
            html = '<div class="dsp-offline" role="status">' +
                (offArt ? '<img class="dsp-offline__art" src="' + esc(offArt) + '" alt="">' : '') +
                '<span>' + esc(t('Offline – zeige zuletzt bekannte Daten',
                    'Offline – showing last known data')) + '</span></div>' + html;
        }
        el.content.innerHTML = html;
        if (el.ticker) { el.ticker.textContent = (data.screen || {}).ticker_text || ''; }
    }

    /* ---- Mixed-media playlist -------------------------------------------- */
    function renderSlide(items) {
        if (!el.media) { return; }
        const it = items[state.slide % items.length];
        const url = it.media_url || '';
        const isVideo = /\.(mp4|webm|ogg)(\?|$)/i.test(url);
        const isYT = /youtube\.com|youtu\.be/i.test(url);
        let inner = '';
        if (isYT) {
            const vid = (url.match(/(?:v=|be\/|embed\/)([\w-]{6,})/) || [])[1] || '';
            inner = '<iframe src="https://www.youtube.com/embed/' + esc(vid) + '?autoplay=1&mute=1&controls=0" allow="autoplay" title=""></iframe>';
        } else if (isVideo) {
            inner = '<video src="' + esc(url) + '" autoplay muted playsinline></video>';
        } else {
            inner = '<img src="' + esc(url) + '" alt="">';
        }
        el.media.innerHTML = inner + '<div class="dsp-media__cap">' + esc(it.title || '') + '</div>';
    }

    function scheduleSlide(items) {
        const cur = items[state.slide % items.length];
        const dur = Math.max(3, Number(cur.duration_sec || 10)) * 1000;
        state.playlistTimer = setTimeout(() => {
            state.slide = (state.slide + 1) % items.length;
            renderSlide(items);
            scheduleSlide(items);
        }, dur);
    }

    function startPlaylist(data) {
        if (state.playlistTimer) { clearTimeout(state.playlistTimer); state.playlistTimer = null; }
        if (!el.media) { return; }
        const items = (data.playlist || []).filter((p) => p.media_url);
        // Phase II S4-009: up to 8 ads (21:9 banners) join the rotation
        // after Now/Next (appended to the playlist slides).
        (data.ads || []).slice(0, 8).forEach((ad) => {
            if (ad && ad.url) {
                items.push({ title: ad.title || '', media_url: ad.url, duration_sec: 10 });
            }
        });
        state.slide = 0;
        if (items.length === 0) {
            el.media.innerHTML = '<div class="dsp-media__cap">CINEHAUS</div>';
            return;
        }
        renderSlide(items);
        scheduleSlide(items);
    }

    /* ---- Refresh loop + boot --------------------------------------------- */
    async function refresh() {
        const data = await fetchPayload();
        if (!data) { return; }
        const first = !state.frameBuilt;
        if (first) { buildFrame(data); }
        state.data = data;
        updateMain(data);
        if (first || data.sync_version !== state.sync) {
            state.sync = data.sync_version;
            startPlaylist(data);
        }
    }

    async function boot() {
        if (!slug) { runPairing(); return; }
        await refresh();
        setInterval(refresh, 15000);
    }
    boot();
}
