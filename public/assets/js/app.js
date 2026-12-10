'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const year = document.querySelector('#current-year');
    if (year) year.textContent = String(new Date().getFullYear());

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    const searchInput = document.querySelector('[data-menu-search]');
    const menuList = document.querySelector('[data-menu-list]');
    const emptySearch = document.querySelector('[data-menu-empty]');
    const resultCount = document.querySelector('[data-menu-result-count]');
    const builder = document.querySelector('[data-order-builder]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const renderMenu = (items) => {
        if (!menuList) return;
        menuList.replaceChildren();
        items.forEach((item, index) => {
            const card = document.createElement('article');
            card.className = `menu-card`;
            card.dataset.menuItem = String(item.item_id);

            const art = document.createElement('div');
            art.className = `menu-card-art illustration-${Number(item.item_id) % 4}`;
            const icon = document.createElement('span');
            icon.textContent = ['🥗', '🍲', '🥪', '🍛'][Number(item.item_id) % 4];
            icon.setAttribute('aria-hidden', 'true');
            art.append(icon);

            const info = document.createElement('div');
            info.className = 'menu-card-info';
            const text = document.createElement('div');
            const name = document.createElement('h2');
            name.textContent = item.name;
            const stock = document.createElement('p');
            stock.textContent = `${item.stock} left today`;
            text.append(name, stock);
            const price = document.createElement('strong');
            price.textContent = Number(item.price).toFixed(2);
            info.append(text, price);

            card.append(art, info);
            if (builder) {
                const button = document.createElement('button');
                button.className = 'button button-outline button-wide';
                button.type = 'button';
                button.dataset.addToCart = '';
                button.dataset.itemId = String(item.item_id);
                button.dataset.itemName = item.name;
                button.dataset.itemPrice = String(item.price);
                button.append(document.createTextNode('Add to tray '));
                const plus = document.createElement('span');
                plus.textContent = '+';
                plus.setAttribute('aria-hidden', 'true');
                button.append(plus);
                card.append(button);
            } else {
                const status = document.createElement('span');
                status.className = 'sold-out';
                status.textContent = 'Available today';
                card.append(status);
            }
            menuList.append(card);
        });
        if (emptySearch) emptySearch.hidden = items.length > 0;
        if (resultCount) resultCount.textContent = `${items.length} meals ready today`;
    };

    let searchTimer;
    const fetchMenu = async (search) => {
        if (!menuList) return;
        try {
            const response = await fetch(`api.php?action=menu&search=${encodeURIComponent(search)}`, {
                headers: { Accept: 'application/json' },
            });
            const body = await response.json();
            if (!response.ok) throw new Error(body.message || 'Could not load the menu.');
            renderMenu(body.data);
        } catch (error) {
            const message = document.querySelector('[data-cart-message]');
            if (message) message.textContent = error.message;
            else if (resultCount) resultCount.textContent = 'Menu search is temporarily unavailable.';
        }
    };

    if (searchInput && builder) {
        fetchMenu('');
        searchInput.addEventListener('input', () => {
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(() => fetchMenu(searchInput.value.trim()), 250);
        });
    } else if (searchInput && menuList) {
        searchInput.addEventListener('input', () => {
            const term = searchInput.value.trim().toLocaleLowerCase();
            let visible = 0;
            menuList.querySelectorAll('[data-menu-item]').forEach((card) => {
                const matches = card.textContent.toLocaleLowerCase().includes(term);
                card.hidden = !matches;
                if (matches) visible += 1;
            });
            if (emptySearch) emptySearch.hidden = visible > 0;
        });
    }

    if (!builder) return;

    const cart = new Map();
    const cartLines = document.querySelector('[data-cart-lines]');
    const cartCount = document.querySelector('[data-cart-count]');
    const cartTotal = document.querySelector('[data-cart-total]');
    const placeOrderButton = document.querySelector('[data-place-order]');
    const message = document.querySelector('[data-cart-message]');
    const orderLink = document.querySelector('[data-order-link]');
    const formatMoney = (value) => Number(value).toFixed(2);

    const updateCart = () => {
        cartLines.replaceChildren();
        let total = 0;
        let count = 0;
        cart.forEach((entry, id) => {
            total += entry.price * entry.quantity;
            count += entry.quantity;
            const row = document.createElement('div');
            row.className = 'cart-line';
            const label = document.createElement('span');
            label.textContent = `${entry.name} × ${entry.quantity}`;
            const amount = document.createElement('strong');
            amount.textContent = formatMoney(entry.price * entry.quantity);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'cart-remove';
            remove.textContent = 'Remove';
            remove.addEventListener('click', () => {
                cart.delete(id);
                updateCart();
            });
            row.append(label, amount, remove);
            cartLines.append(row);
        });
        if (count === 0) {
            const empty = document.createElement('p');
            empty.className = 'muted';
            empty.textContent = 'Your tray is empty for now.';
            cartLines.append(empty);
        }
        cartCount.textContent = `${count} ${count === 1 ? 'item' : 'items'}`;
        cartTotal.textContent = formatMoney(total);
        placeOrderButton.disabled = count === 0;
    };

    menuList.addEventListener('click', (event) => {
        const button = event.target.closest('[data-add-to-cart]');
        if (!button) return;
        const id = button.dataset.itemId;
        const existing = cart.get(id);
        const quantity = (existing?.quantity || 0) + 1;
        if (quantity > 25) {
            message.textContent = 'A maximum of 25 of each meal can be ordered at once.';
            return;
        }
        cart.set(id, {
            name: button.dataset.itemName,
            price: Number(button.dataset.itemPrice),
            quantity,
        });
        message.textContent = `${button.dataset.itemName} added to your tray.`;
        updateCart();
    });

    placeOrderButton.addEventListener('click', async () => {
        placeOrderButton.disabled = true;
        message.textContent = 'Placing your order…';
        try {
            const response = await fetch(builder.dataset.apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify({
                    items: Array.from(cart, ([menu_item_id, entry]) => ({
                        menu_item_id: Number(menu_item_id),
                        quantity: entry.quantity,
                    })),
                }),
            });
            const body = await response.json();
            if (!response.ok) throw new Error(body.message || 'The order could not be placed.');
            cart.clear();
            updateCart();
            message.textContent = body.message;
            orderLink.href = `index.php?route=order&id=${encodeURIComponent(body.order_id)}`;
            orderLink.hidden = false;
        } catch (error) {
            message.textContent = error.message;
            placeOrderButton.disabled = cart.size === 0;
        }
    });
});
