<section class="auth-wrap">
    <div class="auth-art"><p class="eyebrow">WELCOME BACK</p><h1>Your next<br>favourite meal<br>is just ahead.</h1><p>Sign in with your school account to order from the canteen.</p><div class="auth-art-circle">✦</div></div>
    <div class="auth-card">
        <p class="eyebrow">CAMPUS CANTEEN</p><h2>Sign in</h2><p class="muted">Use your username or school email.</p>
        <?php if ($errors): ?><div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" action="<?= e(route_url('login')) ?>" class="stack-form">
            <?= csrf_field() ?>
            <label for="identity">Username or email</label>
            <input id="identity" name="identity" autocomplete="username" required maxlength="190" value="<?= e($_POST['identity'] ?? '') ?>">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button class="button button-dark button-wide" type="submit">Sign in <span aria-hidden="true">→</span></button>
        </form>
        <a class="button button-lime button-wide register-cta" href="<?= e(route_url('register')) ?>">New student? Create your account <span aria-hidden="true">→</span></a>
        <p class="form-footnote">Staff and administrator accounts are created by an administrator.</p>
    </div>
</section>
