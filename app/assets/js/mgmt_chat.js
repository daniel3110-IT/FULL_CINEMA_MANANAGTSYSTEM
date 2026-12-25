/**
 * Rev. 84 (S6d): management AI chat widget — posts questions to the
 * RBAC-scoped chat_mgmt_send endpoint (CSRF, same-origin), renders answers
 * + source chips. Loaded ONLY on the admin_ai_chat page (no core probe).
 */
(function () {
    'use strict';
    var root = document.querySelector('[data-mgmt-chat]');
    if (!root) {
        return;
    }
    var log = root.querySelector('[data-mgmt-log]');
    var form = root.querySelector('[data-mgmt-form]');
    var input = form ? form.querySelector('input[name="nachricht"]') : null;
    var sendUrl = root.getAttribute('data-send-url') || '';
    var csrf = root.getAttribute('data-csrf') || '';

    var append = function (role, text, quellen) {
        var p = document.createElement('div');
        p.className = 'mgmt-chat__msg mgmt-chat__msg--' + role;
        p.appendChild(document.createTextNode(text));
        if (quellen && quellen.length) {
            var s = document.createElement('small');
            s.className = 'ch-text-muted';
            s.textContent = 'Quellen: ' + quellen.join(', ');
            p.appendChild(document.createElement('br'));
            p.appendChild(s);
        }
        log.appendChild(p);
        log.scrollTop = log.scrollHeight;
    };

    if (form) {
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            var frage = ((input && input.value) || '').trim();
            if (!frage) {
                return;
            }
            append('user', frage, null);
            if (input) {
                input.value = '';
            }
            var body = new URLSearchParams();
            body.set('csrf_token', csrf);
            body.set('nachricht', frage);
            fetch(sendUrl, { method: 'POST', credentials: 'same-origin', body: body })
                .then(function (r) { return r.json().catch(function () { return {}; }); })
                .then(function (d) {
                    if (d && d.antwort) {
                        append('ai', d.antwort, d.quellen || []);
                    } else {
                        var msg = (d && d.error && d.error.message) || 'error_message';
                        append('ai', 'KI derzeit nicht verfügbar: ' + msg, null);
                    }
                })
                .catch(function () {
                    append('ai', 'Netzwerkfehler — bitte erneut versuchen.', null);
                });
        });
    }
})();
