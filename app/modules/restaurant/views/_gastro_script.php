<?php

/**
 * Partial: admin_gastro_control — vanilla JS plumbing (Rev. 120, F-035).
 * Presentation only: tab switching, fetch calls to the JSON APIs and KDS
 * polling. Zero business logic — every state transition and price is
 * recomputed server-side (gastro_kds_api / gastro_inventory_api).
 */

declare(strict_types=1);
?>
<script>
(function () {
    'use strict';
    var root = document.getElementById('gastro-control');
    if (!root) { return; }
    var csrf = root.getAttribute('data-csrf') || '';
    var kdsUrl = root.getAttribute('data-kds-url') || '';
    var invUrl = root.getAttribute('data-inventory-url') || '';
    var handoffUrl = root.getAttribute('data-handoff-url') || '';

    function postForm(url, data) {
        var body = new FormData();
        body.append('csrf_token', csrf);
        Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
        return fetch(url, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (r) { return r.json(); });
    }

    function el(tag, className, text) {
        var n = document.createElement(tag);
        if (className) { n.className = className; }
        if (text !== undefined && text !== null) { n.textContent = String(text); }
        return n;
    }

    // Tab switching (presentation only)
    var tabs = root.querySelectorAll('[data-gastro-tab]');
    var panels = root.querySelectorAll('[data-gastro-panel]');
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            var name = this.getAttribute('data-gastro-tab');
            tabs.forEach(function (t) {
                t.classList.toggle('ch-tab--active', t.getAttribute('data-gastro-tab') === name);
            });
            panels.forEach(function (p) {
                var active = p.getAttribute('data-gastro-panel') === name;
                p.hidden = !active;
                p.style.display = active ? '' : 'none';
            });
        });
    });

    // KDS ticket transitions (server validates the state machine again)
    root.addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-kds-order]');
        if (!btn) { return; }
        ev.preventDefault();
        btn.disabled = true;
        postForm(kdsUrl, {
            aktion: 'kds_transition',
            order_id: btn.getAttribute('data-kds-order'),
            new_status: btn.getAttribute('data-kds-next') || ''
        }).then(function (res) {
            if (res && res.ok) { window.location.reload(); } else { btn.disabled = false; }
        }).catch(function () { btn.disabled = false; });
    });

    // Rev. 121 (F-036): rush flagging (priority 99 -> top of the KDS queue)
    root.addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-kds-rush]');
        if (!btn) { return; }
        ev.preventDefault();
        btn.disabled = true;
        postForm(kdsUrl, {
            aktion: 'kds_rush',
            order_id: btn.getAttribute('data-kds-rush')
        }).then(function (res) {
            if (res && res.ok) { window.location.reload(); } else { btn.disabled = false; }
        }).catch(function () { btn.disabled = false; });
    });

    // One-click POS handoff from an occupied/billing table (split flag optional)
    root.addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-pos-handoff]');
        if (!btn) { return; }
        ev.preventDefault();
        btn.disabled = true;
        postForm(handoffUrl, {
            aktion: 'handoff_to_pos',
            source: 'table',
            source_id: btn.getAttribute('data-pos-handoff'),
            split_bill: btn.getAttribute('data-pos-split') || '0'
        }).then(function (res) {
            if (res && res.ok && res.data && res.data.redirect_target) {
                window.location.href = res.data.redirect_target;
                return;
            }
            btn.disabled = false;
            window.alert((res && res.error) ? res.error : 'POS handoff failed.');
        }).catch(function () { btn.disabled = false; });
    });

    // KDS board polling (server returns label + allowed actions per ticket)
    function renderBoard(orders) {
        var board = document.getElementById('gastro-kds-board');
        if (!board) { return; }
        board.textContent = '';
        (orders || []).forEach(function (o) {
            var card = el('article', 'ch-card');
            if (o.is_rush) { card.style.borderLeft = '3px solid var(--ch-color-error)'; }
            var h3 = el('h3', 'ch-card__title');
            h3.appendChild(el('span', 'ch-badge', '#' + o.order_id));
            h3.appendChild(document.createTextNode(' ' + (o.table_label || 'Counter') + ' '));
            h3.appendChild(el('span', 'ch-badge ' + (o.badge_class || ''), o.status_label));
            card.appendChild(h3);
            card.appendChild(el(
                'p',
                'ch-text-muted',
                String(o.created_at || '').substr(11, 5) + ' · ' + Number(o.total_netto || 0).toFixed(2)
                    + ' € · ⏱ ' + (o.elapsed_minutes || 0) + ' min' + (o.is_aging ? ' ⚠' : '')
            ));
            var ul = el('ul');
            (o.items || []).forEach(function (it) {
                ul.appendChild(el('li', '', it.qty + '× ' + it.name + (it.note ? ' (' + it.note + ')' : '')));
            });
            card.appendChild(ul);
            var actions = el('div');
            if (!o.is_rush && (o.status === 'new' || o.status === 'preparing')) {
                var rushBtn = el('button', 'ch-btn ch-btn--small', '⚡ Rush');
                rushBtn.type = 'button';
                rushBtn.setAttribute('data-kds-rush', o.order_id);
                actions.appendChild(rushBtn);
            }
            (o.actions || []).forEach(function (a) {
                var b = el('button', 'ch-btn ch-btn--small', a.label);
                b.type = 'button';
                b.setAttribute('data-kds-order', o.order_id);
                b.setAttribute('data-kds-next', a.next);
                actions.appendChild(b);
            });
            card.appendChild(actions);
            board.appendChild(card);
        });
    }

    var kdsPanel = root.querySelector('[data-gastro-panel="kds"]');
    setInterval(function () {
        if (!kdsPanel || kdsPanel.hidden || !kdsUrl) { return; }
        fetch(kdsUrl + '&aktion=list', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) { if (d && d.ok) { renderBoard(d.orders); } })
            .catch(function () {});
    }, 5000);

    // New KDS order form (single-line quick order)
    var createForm = document.getElementById('gastro-kds-create');
    if (createForm) {
        createForm.addEventListener('submit', function (ev) {
            ev.preventDefault();
            var itemId = parseInt(document.getElementById('gastro-kds-item').value, 10);
            var qty = parseInt(document.getElementById('gastro-kds-qty').value, 10) || 1;
            var tableId = parseInt(document.getElementById('gastro-kds-table').value, 10) || 0;
            postForm(kdsUrl, {
                aktion: 'kds_create',
                table_id: String(tableId),
                order_type: tableId > 0 ? 'dine_in' : 'takeaway',
                items: JSON.stringify([{ item_id: itemId, qty: qty, note: '' }])
            }).then(function (res) {
                if (res && res.ok) { window.location.reload(); }
            });
        });
    }

    // Inventory master data forms (gastro.admin only — forms only render then)
    var recipeForm = document.getElementById('gastro-recipe-form');
    if (recipeForm) {
        recipeForm.addEventListener('submit', function (ev) {
            ev.preventDefault();
            postForm(invUrl, {
                aktion: 'recipe_save',
                menu_item_id: document.getElementById('gastro-recipe-item').value,
                ingredient_name: document.getElementById('gastro-recipe-name').value,
                quantity: document.getElementById('gastro-recipe-qty').value,
                unit: document.getElementById('gastro-recipe-unit').value,
                cost_per_unit: document.getElementById('gastro-recipe-cost').value
            }).then(function (res) {
                if (res && res.ok) { window.location.reload(); }
                else { window.alert((res && res.error) ? res.error : 'Save failed.'); }
            });
        });
    }

    var stockForm = document.getElementById('gastro-stock-form');
    if (stockForm) {
        stockForm.addEventListener('submit', function (ev) {
            ev.preventDefault();
            postForm(invUrl, {
                aktion: 'stock_save',
                ingredient_name: document.getElementById('gastro-stock-name').value,
                current_qty: document.getElementById('gastro-stock-qty').value,
                unit: document.getElementById('gastro-stock-unit').value,
                threshold_low: document.getElementById('gastro-stock-low').value,
                threshold_critical: document.getElementById('gastro-stock-crit').value
            }).then(function (res) {
                if (res && res.ok) { window.location.reload(); }
                else { window.alert((res && res.error) ? res.error : 'Save failed.'); }
            });
        });
    }
})();
</script>

