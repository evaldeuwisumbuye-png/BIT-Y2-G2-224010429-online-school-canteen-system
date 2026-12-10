<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? 'Canteen') ?> · Campus Canteen</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body>
<header class="site-header">
    <a class="brand" href="<?= e(route_url('home')) ?>"><span class="brand-mark">C</span><span>Campus<span class="brand-light">Canteen</span></span></a>
    <nav class="main-nav" aria-label="Main navigation">
        <a href="<?= e(route_url('menu')) ?>">Menu</a>
        <?php if (isset($_SESSION['user'])): ?>
            <a href="<?= e(route_url('orders')) ?>">Orders</a>
            <a href="<?= e(route_url('account')) ?>">Account</a>
            <?php if (in_array($_SESSION['user']['role'], ['staff', 'admin'], true)): ?>
                <a href="<?= e(route_url('menu')) ?>#manage-menu">Stock</a>
            <?php endif; ?>
            <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                <a href="<?= e(route_url('users')) ?>">Users</a>
            <?php endif; ?>
        <?php endif; ?>
    </nav>
    <div class="header-account">
        <?php if (isset($_SESSION['user'])): ?>
            <span class="user-chip"><?= e($_SESSION['user']['username']) ?> <small><?= e(ucfirst($_SESSION['user']['role'])) ?></small></span>
            <form method="post" action="<?= e(route_url('logout')) ?>">
                <?= csrf_field() ?>
                <button class="button button-quiet button-small" type="submit">Sign out</button>
            </form>
        <?php else: ?>
            <a class="button button-dark button-small" href="<?= e(route_url('login')) ?>">Sign in</a>
        <?php endif; ?>
    </div>
</header>

<main class="page-shell">
    <?php foreach ($flashes as $message): ?>
        <div class="notice notice-<?= e($message['type']) ?>" role="status"><?= e($message['message']) ?></div>
    <?php endforeach; ?>
    <?php require __DIR__ . '/' . $page . '.php'; ?>
</main>

<footer class="site-footer">
    <span>Good food. A better school day.</span>
    <span>Campus Canteen · <span id="current-year"></span></span>
</footer>
</body>
</html>
