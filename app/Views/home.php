<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow">YOUR SCHOOL, SERVED FRESH</p>
        <h1>A good day<br>starts <span>at the table.</span></h1>
        <p class="hero-description">Discover today's canteen favourites and order ahead. Fresh meals, simple choices, more time for what matters.</p>
        <a class="button button-lime" href="<?= e(route_url('menu')) ?>">Explore today's menu <span aria-hidden="true">→</span></a>
        <?php if (!$user): ?>
            <p class="hero-note">Student? <a href="<?= e(route_url('login')) ?>">Sign in to place your order.</a></p>
        <?php endif; ?>
    </div>
    <div class="hero-art" aria-label="Illustration of a fresh meal" role="img">
        <div class="art-sun"></div><div class="art-plate"><span class="plate-food food-one"></span><span class="plate-food food-two"></span><span class="plate-food food-three"></span><span class="plate-leaf">✦</span></div>
        <div class="art-caption"><span class="caption-dot"></span> MADE FRESH, EVERY DAY</div>
    </div>
</section>

<section class="section-block">
    <div class="section-heading">
        <div><p class="eyebrow">THE GOOD STUFF</p><h2>On the menu today</h2></div>
        <a class="text-link" href="<?= e(route_url('menu')) ?>">See full menu <span aria-hidden="true">↗</span></a>
    </div>
    <?php if ($items): ?>
        <div class="meal-grid">
            <?php foreach ($items as $item): ?>
                <article class="meal-card">
                    <div class="meal-illustration illustration-<?= (int) $item['item_id'] % 4 ?>"><span aria-hidden="true"><?= ['🥗', '🍲', '🥪', '🍛'][(int) $item['item_id'] % 4] ?></span></div>
                    <div class="meal-card-body"><h3><?= e($item['name']) ?></h3><div class="meal-meta"><span>Available today</span><strong><?= e(number_format((float) $item['price'], 2)) ?></strong></div></div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state"><p>Today's menu is being prepared. Please check back soon.</p></div>
    <?php endif; ?>
</section>

<?php if ($user && $recentOrders): ?>
    <section class="section-block compact-section">
        <div class="section-heading"><div><p class="eyebrow">A LITTLE RECAP</p><h2>Your recent orders</h2></div><a class="text-link" href="<?= e(route_url('orders')) ?>">All orders <span aria-hidden="true">↗</span></a></div>
        <div class="simple-list">
            <?php foreach ($recentOrders as $order): ?>
                <a class="simple-list-row" href="<?= e(route_url('order', ['id' => $order['order_id']])) ?>"><span>Order #<?= e($order['order_id']) ?><small><?= e(date('M j, Y · g:i a', strtotime($order['order_time']))) ?></small></span><span class="status status-<?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span></a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
