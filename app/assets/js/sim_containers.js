/**
 * Rev. 102 (Slice 5): Simulation & Test Container — log drawer behaviour.
 *  - "Logs anzeigen" toggles the collapsible monospace log drawer per card,
 *  - line-count selector 50 / 200 / Alle, manual Refresh, optional
 *    Auto-Refresh (3 s), Auto-Scroll and Copy Logs,
 *  - JSON API: ?seite=admin_sim_containers&api=logs&key=<allowlisted>&lines=<n>.
 */
(function () {
    var panels = document.querySelectorAll('[data-sim-logs-panel]');
    if (!panels.length) { return; }

    function load(panel) {
        var pre = panel.querySelector('[data-sim-logs-pre]');
        var sel = panel.querySelector('[data-sim-lines]');
        var trigger = panel._trigger;
        var base = trigger ? trigger.getAttribute('data-url') : '';
        if (!pre || !base) { return; }
        var lines = sel ? sel.value : '50';
        fetch(base + '&lines=' + encodeURIComponent(lines), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.logs && data.logs !== '') {
                    pre.textContent = data.logs;
                } else if (data && data.error) {
                    pre.textContent = '[error] ' + data.error;
                } else {
                    pre.textContent = '(keine Logzeilen)';
                }
                var scroll = panel.querySelector('[data-sim-scroll]');
                if (scroll && scroll.checked) { pre.scrollTop = pre.scrollHeight; }
            })
            .catch(function () {
                pre.textContent = '[error] Logs konnten nicht geladen werden.';
            });
    }

    Array.prototype.forEach.call(panels, function (panel) {
        var key = panel.getAttribute('data-sim-logs-panel');
        var trigger = document.querySelector('[data-sim-logs="' + key + '"]');
        panel._trigger = trigger;
        if (trigger) {
            trigger.addEventListener('click', function () {
                var willOpen = panel.hidden;
                panel.hidden = !willOpen;
                trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                if (willOpen) {
                    load(panel);
                } else if (panel._timer) {
                    clearInterval(panel._timer);
                    panel._timer = null;
                    var auto = panel.querySelector('[data-sim-auto]');
                    if (auto) { auto.checked = false; }
                }
            });
        }
        var refresh = panel.querySelector('[data-sim-refresh]');
        if (refresh) {
            refresh.addEventListener('click', function () { load(panel); });
        }
        var sel = panel.querySelector('[data-sim-lines]');
        if (sel) {
            sel.addEventListener('change', function () { load(panel); });
        }
        var auto = panel.querySelector('[data-sim-auto]');
        if (auto) {
            auto.addEventListener('change', function () {
                if (panel._timer) { clearInterval(panel._timer); panel._timer = null; }
                if (auto.checked) {
                    panel._timer = setInterval(function () { load(panel); }, 3000);
                }
            });
        }
        var copy = panel.querySelector('[data-sim-copy]');
        if (copy) {
            copy.addEventListener('click', function () {
                var pre = panel.querySelector('[data-sim-logs-pre]');
                if (pre && navigator.clipboard) {
                    navigator.clipboard.writeText(pre.textContent || '');
                    var old = copy.textContent;
                    copy.textContent = '✓';
                    setTimeout(function () { copy.textContent = old; }, 1500);
                }
            });
        }
    });
})();
