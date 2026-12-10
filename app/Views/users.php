<section class="page-heading"><div><p class="eyebrow">ADMINISTRATION</p><h1>People & access<span class="heading-period">.</span></h1><p>Create school accounts and manage permissions.</p></div></section>
<section class="manage-grid users-layout">
    <form method="post" action="<?= e(route_url('save-user')) ?>" class="panel-form">
        <h2><?= $editing ? 'Edit account' : 'Create account' ?></h2>
        <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= e($editing['user_id'] ?? '') ?>">
        <label for="username">Username</label><input id="username" name="username" required minlength="3" maxlength="40" value="<?= e($editing['username'] ?? '') ?>">
        <label for="email">Email address</label><input id="email" name="email" type="email" required maxlength="190" value="<?= e($editing['email'] ?? '') ?>">
        <label for="new-password">Password <?= $editing ? '(leave blank to keep current)' : '' ?></label><input id="new-password" name="password" type="password" <?= $editing ? '' : 'required' ?> minlength="8" autocomplete="new-password">
        <label for="role">Role</label><select id="role" name="role" required><?php foreach (['student', 'staff', 'admin'] as $role): ?><option value="<?= e($role) ?>" <?= ($editing['role'] ?? 'student') === $role ? 'selected' : '' ?>><?= e(ucfirst($role)) ?></option><?php endforeach; ?></select>
        <div class="form-actions"><button class="button button-dark" type="submit"><?= $editing ? 'Save account' : 'Create account' ?></button><?php if ($editing): ?><a class="button button-quiet" href="<?= e(route_url('users')) ?>">Cancel</a><?php endif; ?></div>
    </form>
    <div class="table-panel"><div class="table-heading"><div><p class="eyebrow">SCHOOL ACCOUNTS</p><h2><?= count($users) ?> users</h2></div></div>
        <div class="responsive-table"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($users as $account): ?><tr><td><strong><?= e($account['username']) ?></strong></td><td><?= e($account['email']) ?></td><td><span class="role-pill role-<?= e($account['role']) ?>"><?= e(ucfirst($account['role'])) ?></span></td><td class="table-actions"><a href="<?= e(route_url('users', ['edit' => $account['user_id']])) ?>">Edit</a><?php if ((int) $account['user_id'] !== (int) $_SESSION['user']['user_id']): ?><form method="post" action="<?= e(route_url('delete-user')) ?>" data-confirm="Delete this account? Accounts with order history cannot be deleted."><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= e($account['user_id']) ?>"><button class="link-button danger-text" type="submit">Delete</button></form><?php endif; ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
</section>
