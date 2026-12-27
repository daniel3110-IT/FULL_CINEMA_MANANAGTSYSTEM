/**
 * Rev. 105: programme filter & date-preview switcher (seite=program).
 * Vanilla ES module, zero dependencies. Filters the movie cards client-side:
 * text search (debounced), date pills, time-of-day, hall, format, language,
 * FSK. Live result counter, empty-state reset, URL mirroring, per-card
 * preview switching and expand/collapse-all for the <details> drawers.
 */
const cardsWrap = document.querySelector('[data-fp-cards]');

const iso = (d) => {
    const p = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
};
const todayIso = iso(new Date());
const tomorrow = new Date();
tomorrow.setDate(tomorrow.getDate() + 1);
const tomorrowIso = iso(tomorrow);

if (cardsWrap) {
    const cards = Array.from(cardsWrap.querySelectorAll('[data-fp-card]'));
    const counter = document.querySelector('[data-pf-count]');
    const emptyState = document.querySelector('[data-pf-empty]');
    const qInput = document.getElementById('pf-q');
    const clearBtn = document.querySelector('[data-pf-clear]');
    const selectMap = [
        ['pf-saal', 'hall'],
        ['pf-format', 'format'],
        ['pf-sprache', 'language'],
        ['pf-fsk', 'fsk'],
    ];
    const params = new URLSearchParams(location.search);
    const state = {
        q: (params.get('pf_q') || '').toLowerCase().trim(),
        date: params.get('pf_tag') || 'alle',
        time: params.get('pf_zeit') || 'alle',
        hall: params.get('pf_saal') || 'alle',
        format: params.get('pf_fmt') || 'alle',
        language: params.get('pf_sprache') || 'alle',
        fsk: params.get('pf_fsk') || 'alle',
    };

    const hasToken = (value, token) => (' ' + (value || '') + ' ').includes(' ' + token + ' ');

    function matches(card) {
        const d = card.dataset;
        if (state.q && !(d.fpTitle || '').includes(state.q)) { return false; }
        if (state.date !== 'alle') {
            const isQuick = ['heute', 'morgen', 'wochenende'].includes(state.date);
            if (isQuick ? !hasToken(d.fpTage, state.date) : !hasToken(d.fpDates, state.date)) {
                return false;
            }
        }
        if (state.time !== 'alle' && !hasToken(d.fpTimes, state.time)) { return false; }
        if (state.hall !== 'alle' && !hasToken(d.fpHalls, state.hall)) { return false; }
        if (state.format !== 'alle' && (d.fpFormat || '') !== state.format) { return false; }
        if (state.language !== 'alle' && (d.fpLanguage || '') !== state.language) { return false; }
        if (state.fsk !== 'alle' && (d.fpFsk || '') !== state.fsk) { return false; }
        return true;
    }

    function activateDateForCard(card, mode) {
        const dates = (card.dataset.fpDates || '').split(' ').filter(Boolean);
        let target = null;
        if (/^\d{4}-\d{2}-\d{2}$/.test(mode)) {
            target = mode;
        } else if (mode === 'heute') {
            target = todayIso;
        } else if (mode === 'morgen') {
            target = tomorrowIso;
        } else if (mode === 'wochenende') {
            target = dates.find((d) => {
                const dow = new Date(d + 'T12:00:00').getDay();
                return dow === 0 || dow === 6;
            }) || null;
        }
        if (!target) { return; }
        const pill = Array.from(card.querySelectorAll('[data-fp-date-pill]'))
            .find((p) => p.getAttribute('data-fp-date-pill') === target);
        if (pill) { pill.click(); }
    }

    function syncUrl() {
        const url = new URL(location.href);
        const map = {
            pf_q: state.q, pf_tag: state.date, pf_zeit: state.time,
            pf_saal: state.hall, pf_fmt: state.format,
            pf_sprache: state.language, pf_fsk: state.fsk,
        };
        Object.keys(map).forEach((key) => {
            if (map[key] && map[key] !== 'alle') { url.searchParams.set(key, map[key]); }
            else { url.searchParams.delete(key); }
        });
        history.replaceState(null, '', url.toString());
    }

    function apply() {
        let visible = 0;
        let slots = 0;
        cards.forEach((card) => {
            const ok = matches(card);
            card.hidden = !ok;
            if (ok) {
                visible++;
                slots += parseInt(card.dataset.fpCount || '0', 10) || 0;
                if (state.date !== 'alle') { activateDateForCard(card, state.date); }
            }
        });
        if (counter) {
            counter.textContent = `${visible} Filme / ${slots} Vorstellungen gefunden`;
        }
        if (emptyState) { emptyState.hidden = visible !== 0; }
        syncUrl();
    }

    function setPressed(selector, attr, value) {
        document.querySelectorAll(selector).forEach((btn) => {
            const on = btn.getAttribute(attr) === value;
            btn.classList.toggle('is-active', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    }

    /* ---- Per-card date preview switching ---------------------------------- */
    cards.forEach((card) => {
        const pills = Array.from(card.querySelectorAll('[data-fp-date-pill]'));
        const previews = Array.from(card.querySelectorAll('[data-fp-preview]'));
        pills.forEach((pill) => {
            pill.addEventListener('click', () => {
                const date = pill.getAttribute('data-fp-date-pill');
                pills.forEach((p) => {
                    const on = p === pill;
                    p.classList.toggle('is-active', on);
                    p.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                previews.forEach((pv) => {
                    pv.hidden = pv.getAttribute('data-fp-preview') !== date;
                });
            });
        });
    });

    /* ---- Search (debounced) + clear --------------------------------------- */
    let debounce = null;
    if (qInput) {
        qInput.value = params.get('pf_q') || '';
        qInput.addEventListener('input', () => {
            clearTimeout(debounce);
            debounce = setTimeout(() => {
                state.q = qInput.value.toLowerCase().trim();
                apply();
            }, 250);
            if (clearBtn) { clearBtn.hidden = qInput.value === ''; }
        });
    }
    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            if (qInput) { qInput.value = ''; qInput.focus(); }
            state.q = '';
            clearBtn.hidden = true;
            apply();
        });
    }

    /* ---- Date & time pills -------------------------------------------------- */
    document.querySelectorAll('[data-pf-date]').forEach((btn) => {
        btn.addEventListener('click', () => {
            state.date = btn.getAttribute('data-pf-date') || 'alle';
            setPressed('[data-pf-date]', 'data-pf-date', state.date);
            apply();
        });
    });
    document.querySelectorAll('[data-pf-time]').forEach((btn) => {
        btn.addEventListener('click', () => {
            state.time = btn.getAttribute('data-pf-time') || 'alle';
            setPressed('[data-pf-time]', 'data-pf-time', state.time);
            apply();
        });
    });

    /* ---- Facet selects ------------------------------------------------------- */
    selectMap.forEach(([id, key]) => {
        const el = document.getElementById(id);
        if (!el) { return; }
        el.value = state[key];
        if (el.value !== state[key]) { state[key] = 'alle'; el.value = 'alle'; }
        el.addEventListener('change', () => {
            state[key] = el.value;
            apply();
        });
    });

    /* ---- Reset ------------------------------------------------------------- */
    const resetBtn = document.querySelector('[data-pf-reset]');
    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            Object.assign(state, {
                q: '', date: 'alle', time: 'alle', hall: 'alle',
                format: 'alle', language: 'alle', fsk: 'alle',
            });
            if (qInput) { qInput.value = ''; }
            if (clearBtn) { clearBtn.hidden = true; }
            setPressed('[data-pf-date]', 'data-pf-date', 'alle');
            setPressed('[data-pf-time]', 'data-pf-time', 'alle');
            selectMap.forEach(([id, key]) => {
                const el = document.getElementById(id);
                if (el) { el.value = 'alle'; }
                state[key] = 'alle';
            });
            apply();
        });
    }

    /* ---- Expand / collapse all movie cards (Rev. 107) ---------------------- */
    document.querySelectorAll('[data-fp-all]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const open = btn.getAttribute('data-fp-all') === 'open';
            document.querySelectorAll('details[data-fp-acc]').forEach((d) => { d.open = open; });
        });
    });

    /* ---- Initial state ------------------------------------------------------ */
    setPressed('[data-pf-date]', 'data-pf-date', state.date);
    setPressed('[data-pf-time]', 'data-pf-time', state.time);
    apply();
}
