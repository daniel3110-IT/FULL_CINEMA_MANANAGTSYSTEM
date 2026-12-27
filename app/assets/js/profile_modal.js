/**
 * Rev. 102 (Slice 3): "Mein Profil" self-service modal —
 *   - opens from the single "Mein Profil" entry in the user profile dropdown,
 *   - fetches the AJAX body fragment (?seite=employee_profile&modal=1),
 *   - ESC / backdrop click close, focus returns to the trigger,
 *   - 4 modal tabs (client-side panes) + AJAX form submission inside the
 *     modal (same controller/validation as the full profile page).
 */
(function () {
    var modal = document.getElementById('ch-profile-modal');
    if (!modal) { return; }
    var dialog = modal.querySelector('.ch-modal__dialog');
    var body = modal.querySelector('[data-profile-modal-body]');
    if (!dialog || !body) { return; }
    var url = dialog.getAttribute('data-profile-modal-url') || '';
    var opener = null;

    function initTabs() {
        var tabs = body.querySelectorAll('[data-pmodal-tab]');
        Array.prototype.forEach.call(tabs, function (btn) {
            btn.addEventListener('click', function () {
                var key = btn.getAttribute('data-pmodal-tab');
                Array.prototype.forEach.call(tabs, function (b) {
                    var on = b === btn;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                Array.prototype.forEach.call(body.querySelectorAll('[data-pmodal-pane]'), function (pane) {
                    pane.classList.toggle('is-active',
                        pane.getAttribute('data-pmodal-pane') === key);
                });
            });
        });
    }

    function bindForms() {
        Array.prototype.forEach.call(body.querySelectorAll('form'), function (form) {
            form.addEventListener('click', function (ev) {
                var b = ev.target.closest ? ev.target.closest('button') : null;
                if (b && b.name) { form._submitter = b; }
            });
            form.addEventListener('submit', function (ev) {
                ev.preventDefault();
                var fd = new FormData(form);
                if (form._submitter && form._submitter.name) {
                    fd.append(form._submitter.name, form._submitter.value);
                    form._submitter = null;
                }
                fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
                    .then(function (r) { return r.text(); })
                    .then(function (html) {
                        body.innerHTML = html;
                        init();
                        body.scrollTop = 0;
                    });
            });
        });
    }

    function init() { initTabs(); bindForms(); }

    function load() {
        fetch(url, { credentials: 'same-origin' })
            .then(function (r) { return r.text(); })
            .then(function (html) { body.innerHTML = html; init(); })
            .catch(function () { /* keep the loading placeholder */ });
    }

    function open(trigger) {
        opener = trigger || null;
        modal.hidden = false;
        document.documentElement.classList.add('ch-modal-open');
        load();
        var closeBtn = modal.querySelector('.ch-modal__close');
        if (closeBtn) { closeBtn.focus(); }
    }

    function close() {
        if (modal.hidden) { return; }
        modal.hidden = true;
        document.documentElement.classList.remove('ch-modal-open');
        if (opener && typeof opener.focus === 'function') { opener.focus(); }
    }

    document.addEventListener('click', function (ev) {
        var op = ev.target.closest ? ev.target.closest('[data-profile-modal-open]') : null;
        if (op) { ev.preventDefault(); open(op); return; }
        var cl = ev.target.closest ? ev.target.closest('[data-profile-modal-close]') : null;
        if (cl && modal.contains(cl)) { close(); }
    });

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && !modal.hidden) { close(); }
    });
})();
