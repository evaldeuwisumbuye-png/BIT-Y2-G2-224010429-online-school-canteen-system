<section class="page-heading"><div><p class="eyebrow">YOUR ACCOUNT</p><h1>Account settings<span class="heading-period">.</span></h1><p>Update your username, email address or password.</p></div></section>
<form method="post" action="<?= e(route_url('account')) ?>" class="panel-form account-settings">
    <h2>Personal credentials</h2>
    <p class="muted">Enter your current password to confirm any changes. Leave the new password blank to keep it unchanged.</p>
    <?php if ($errors): ?><div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?= csrf_field() ?>
    <label for="username">Username</label>
    <input id="username" name="username" autocomplete="username" required minlength="3" maxlength="40" value="<?= e($_POST['username'] ?? $user['username']) ?>">
    <label for="email">Email address</label>
    <input id="email" name="email" type="email" autocomplete="email" required maxlength="190" value="<?= e($_POST['email'] ?? $user['email']) ?>">
    <label for="current-password">Current password</label>
    <input id="current-password" name="current_password" type="password" autocomplete="current-password" required>
    <label for="new-password">New password</label>
    <input id="new-password" name="password" type="password" autocomplete="new-password" minlength="8">
    <label for="password-confirmation">Confirm new password</label>
    <input id="password-confirmation" name="password_confirmation" type="password" autocomplete="new-password">
    <div class="form-actions"><button class="button button-dark" type="submit">Save changes</button></div>
</form>
