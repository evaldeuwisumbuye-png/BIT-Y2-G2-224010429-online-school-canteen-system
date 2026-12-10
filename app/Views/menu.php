<section class="page-heading">
    <div><p class="eyebrow">FRESH FROM THE CANTEEN</p><h1>Today's menu<span class="heading-period">.</span></h1><p>Find something good. Availability updates as meals sell out.</p></div>
</section>

<?php if (!$canManage && isset($user) && $user['role'] === 'student'): ?>
    <section class="order-builder" data-order-builder data-api-url="api.php?action=orders">
        <div class="order-builder-copy"><span class="eyebrow">YOUR ORDER</span><h2>Build your lunch</h2><p>Pick a meal and choose your quantity. Your order is confirmed before stock is deducted.</p><div class="live-message" data-cart-message aria-live="polite"></div></div>
        <div class="cart-panel"><div class="cart-heading"><strong>Your tray</strong><span data-cart-count>0 items</span></div><div data-cart-lines class="cart-lines"><p class="muted">Your tray is empty for now.</p></div><div class="cart-total"><span>Estimated total</span><strong data-cart-total>0.00</strong></div><button class="button button-dark button-wide" data-place-order type="button" disabled>Place order <span aria-hidden="true">→</span></button><a class="cart-order-link" data-order-link hidden>View order details</a></div>
    </section>
<?php elseif (!$user): ?>
    <div class="callout"><span>Ordering is for signed-in students.</span><a class="button button-dark button-small" href="<?= e(route_url('login')) ?>">Sign in to order</a></div>
<?php endif; ?>

<div class="menu-toolbar">
    <div class="search-wrap"><span aria-hidden="true">⌕</span><label class="sr-only" for="menu-search">Search meals</label><input id="menu-search" type="search" placeholder="Search the menu" maxlength="80" data-menu-search></div>
    <p class="muted" data-menu-result-count><?= count(array_filter($items, static fn(array $item): bool => (bool) $item['available'] && (int) $item['stock'] > 0)) ?> meals ready today</p>
</div>
<div class="menu-grid" data-menu-list>
    <?php foreach ($items as $item): ?>
        <article class="menu-card" data-menu-item="<?= e($item['item_id']) ?>">
            <div class="menu-card-art illustration-<?= (int) $item['item_id'] % 4 ?>"><span aria-hidden="true"><?= ['🥗', '🍲', '🥪', '🍛'][(int) $item['item_id'] % 4] ?></span></div>
            <div class="menu-card-info"><div><h2><?= e($item['name']) ?></h2><p><?= (int) $item['stock'] ?> left today</p></div><strong><?= e(number_format((float) $item['price'], 2)) ?></strong></div>
            <?php if ((int) $item['available'] && (int) $item['stock'] > 0): ?>
                <?php if ($user && $user['role'] === 'student'): ?>
                    <button class="button button-outline button-wide" type="button" data-add-to-cart data-item-id="<?= e($item['item_id']) ?>" data-item-name="<?= e($item['name']) ?>" data-item-price="<?= e($item['price']) ?>">Add to tray <span aria-hidden="true">+</span></button>
                <?php else: ?>
                    <span class="sold-out">Available today</span>
                <?php endif; ?>
            <?php else: ?><span class="sold-out">Sold out for today</span><?php endif; ?>
            <?php if ($canManage): ?>
                <div class="card-admin-links"><a href="<?= e(route_url('menu', ['edit' => $item['item_id']])) ?>#manage-menu">Edit</a></div>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
<p class="empty-search" data-menu-empty hidden>No available meals match that search.</p>

<?php if ($canManage): ?>
    <section class="section-block manage-section" id="manage-menu">
        <div class="section-heading"><div><p class="eyebrow">STAFF WORKSPACE</p><h2><?= $editing ? 'Edit menu item' : 'Manage menu & stock' ?></h2></div></div>
        <div class="manage-grid">
            <form method="post" action="<?= e(route_url('save-menu-item')) ?>" class="panel-form">
                <?= csrf_field() ?>
                <input type="hidden" name="item_id" value="<?= e($editing['item_id'] ?? '') ?>">
                <label for="meal-name">Meal name</label><input id="meal-name" name="name" required maxlength="120" value="<?= e($editing['name'] ?? '') ?>">
                <div class="form-row"><div><label for="meal-price">Price</label><input id="meal-price" name="price" type="number" min="0.01" max="99999" step="0.01" required value="<?= e($editing['price'] ?? '') ?>"></div><div><label for="meal-stock">Stock</label><input id="meal-stock" name="stock" type="number" min="0" max="100000" required value="<?= e($editing['stock'] ?? '0') ?>"></div></div>
                <label class="checkbox-label"><input type="checkbox" name="available" value="1" <?= !$editing || $editing['available'] ? 'checked' : '' ?>> Available to order</label>
                <div class="form-actions"><button class="button button-dark" type="submit"><?= $editing ? 'Save changes' : 'Add menu item' ?></button><?php if ($editing): ?><a class="button button-quiet" href="<?= e(route_url('menu')) ?>#manage-menu">Cancel</a><?php endif; ?></div>
            </form>
            <div class="stock-list">
                <h3>Current stock</h3>
                <?php foreach ($items as $item): ?>
                    <div class="stock-row"><span><strong><?= e($item['name']) ?></strong><small><?= (int) $item['available'] ? 'Available' : 'Hidden' ?></small></span><span class="stock-count"><?= e($item['stock']) ?> <small>in stock</small></span><a href="<?= e(route_url('menu', ['edit' => $item['item_id']])) ?>#manage-menu" aria-label="Edit <?= e($item['name']) ?>">Edit</a><form method="post" action="<?= e(route_url('delete-menu-item')) ?>" data-confirm="Delete this menu item? Items used by existing orders cannot be deleted."><?= csrf_field() ?><input type="hidden" name="item_id" value="<?= e($item['item_id']) ?>"><button class="link-button danger-text" type="submit">Delete</button></form></div>
                <?php endforeach; ?>
                <?php if (!$items): ?><p class="muted">No menu items have been added.</p><?php endif; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
