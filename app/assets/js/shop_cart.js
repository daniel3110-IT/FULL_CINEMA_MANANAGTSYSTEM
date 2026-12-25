/**
 * Rev. 98: cinema shop client-side cart (localStorage, no dependencies).
 * Progressive enhancement: "In den Korb" buttons collect quantities; the
 * selection is mirrored into hidden `shop_items[<id>]` inputs of the order
 * request form (server recomputes prices/stock in includes/pos_shop.php).
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'ch_shop_cart_v1';
    var panel = document.querySelector('[data-shop-cart]');
    if (!panel) {
        return;
    }
    var linesBox = panel.querySelector('[data-shop-cart-lines]');
    var inputsBox = panel.querySelector('[data-shop-cart-inputs]');
    var clearBtn = panel.querySelector('[data-shop-cart-clear]');

    function load() {
        try {
            var raw = window.localStorage.getItem(STORAGE_KEY);
            var data = raw ? JSON.parse(raw) : {};
            return data && typeof data === 'object' ? data : {};
        } catch (err) {
            return {};
        }
    }

    function save(cart) {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(cart));
        } catch (err) {
            /* private mode — cart stays in memory for this page view */
        }
    }

    var cart = load();

    function fmt(value) {
        return Number(value).toFixed(2).replace('.', '.');
    }

    function render() {
        var ids = Object.keys(cart);
        panel.hidden = ids.length === 0;
        if (linesBox) {
            linesBox.textContent = '';
        }
        if (inputsBox) {
            inputsBox.textContent = '';
        }
        var total = 0;
        ids.forEach(function (id) {
            var item = cart[id];
            total += Number(item.price) * Number(item.qty);
            if (linesBox) {
                var row = document.createElement('div');
                row.className = 'ch-shop-cart__row';
                var name = document.createElement('span');
                name.className = 'ch-shop-cart__name';
                name.textContent = item.name + ' × ' + item.qty;
                var price = document.createElement('span');
                price.className = 'ch-shop-cart__price';
                price.textContent = fmt(Number(item.price) * Number(item.qty)) + ' €';
                var minus = document.createElement('button');
                minus.type = 'button';
                minus.className = 'ch-btn ch-btn--small';
                minus.textContent = '−';
                minus.setAttribute('aria-label', 'Menge verringern: ' + item.name);
                minus.addEventListener('click', function () {
                    changeQty(id, -1);
                });
                row.appendChild(name);
                row.appendChild(price);
                row.appendChild(minus);
                linesBox.appendChild(row);
            }
            if (inputsBox) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'shop_items[' + id + ']';
                input.value = String(item.qty);
                inputsBox.appendChild(input);
            }
        });
        if (linesBox && ids.length > 0) {
            var sum = document.createElement('p');
            sum.className = 'ch-shop-cart__total';
            sum.textContent = 'Summe (inkl. MwSt.): ' + fmt(total) + ' €';
            linesBox.appendChild(sum);
        }
    }

    function changeQty(id, delta) {
        if (!cart[id]) {
            return;
        }
        cart[id].qty = Number(cart[id].qty) + delta;
        if (cart[id].qty < 1) {
            delete cart[id];
        }
        save(cart);
        render();
    }

    Array.prototype.forEach.call(document.querySelectorAll('[data-shop-add]'), function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-shop-add');
            var name = btn.getAttribute('data-shop-name') || '';
            var price = btn.getAttribute('data-shop-price') || '0';
            if (!cart[id]) {
                cart[id] = { name: name, price: Number(price), qty: 0 };
            }
            cart[id].qty = Number(cart[id].qty) + 1;
            save(cart);
            render();
            panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            cart = {};
            save(cart);
            render();
        });
    }

    render();
})();
