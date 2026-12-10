<section class="auth-wrap">
    <div class="auth-art"><p class="eyebrow">YOUR SCHOOL, YOUR CANTEEN</p><h1>A fresh start<br>for your lunch<br>break.</h1><p>Create a student account to browse today's menu and order ahead.</p><div class="auth-art-circle">✦</div></div>
    <div class="auth-card">
        <p class="eyebrow">STUDENT SIGN UP</p><h2>Create account</h2><p class="muted">Register as a student. Staff and administrator accounts are created by an administrator.</p>
        <?php if ($errors): ?><div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" action="<?= e(route_url('register')) ?>" class="stack-form">
            <?= csrf_field() ?>
            <label for="username">Username</label>
            <input id="username" name="username" autocomplete="username" required minlength="3" maxlength="40" value="<?= e($_POST['username'] ?? '') ?>">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" autocomplete="email" required maxlength="190" value="<?= e($_POST['email'] ?? '') ?>">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
            <label for="password-confirmation">Confirm password</label>
            <input id="password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8">
            <button class="button button-dark button-wide" type="submit">Create student account <span aria-hidden="true">→</span></button>
        </form>
        <p class="form-footnote">Already registered? <a href="<?= e(route_url('login')) ?>">Sign in.</a> Need help? Ask an administrator to create your account.</p>
    </div>
</section>
