<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/header.php';
require_admin();

$users = db()->query('SELECT id, username, full_name, role, created_at FROM users ORDER BY id DESC')->fetchAll();
$editId = (int) ($_GET['edit'] ?? 0);
$editUser = null;
if ($editId > 0) {
    $stmt = db()->prepare('SELECT id, username, full_name, role FROM users WHERE id=?');
    $stmt->execute([$editId]);
    $editUser = $stmt->fetch();
}
?>
<div class="grid gap-4 lg:grid-cols-12">
    <div class="lg:col-span-4">
        <div class="cf-card"><div class="cf-card-body">
            <h5 class="mb-3"><?= $editUser ? 'Edit User' : 'Create User' ?></h5>
            <form method="post" action="user_save.php" class="space-y-2">
                <input type="hidden" name="id" value="<?= (int) ($editUser['id'] ?? 0) ?>">
                <div><label class="cf-label">Full Name</label><input class="cf-input" name="full_name" value="<?= e($editUser['full_name'] ?? '') ?>" required></div>
                <div><label class="cf-label">Username</label><input class="cf-input" name="username" value="<?= e($editUser['username'] ?? '') ?>" required></div>
                <div><label class="cf-label">Role</label><select class="cf-select" name="role"><option value="staff" <?= (($editUser['role'] ?? '') === 'staff') ? 'selected' : '' ?>>Staff</option><option value="admin" <?= (($editUser['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Admin</option></select></div>
                <div><label class="cf-label">Password <?= $editUser ? '(optional)' : '' ?></label><input type="password" class="cf-input" name="password" <?= $editUser ? '' : 'required' ?>></div>
                <button class="cf-btn-primary w-full"><?= $editUser ? 'Update User' : 'Create User' ?></button>
            </form>
        </div></div>
    </div>
    <div class="lg:col-span-8">
        <div class="cf-card"><div class="cf-card-body">
            <h5 class="mb-3">User Management</h5>
            <div class="cf-table-wrap">
                <table class="cf-table">
                    <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= e($u['full_name']) ?></td>
                            <td><?= e($u['username']) ?></td>
                            <td><?= e(strtoupper($u['role'])) ?></td>
                            <td class="space-x-2">
                                <a class="cf-btn-outline !px-2 !py-1" href="users.php?edit=<?= (int) $u['id'] ?>">Edit</a>
                                <?php if ((int) $u['id'] !== (int) $_SESSION['user_id']): ?>
                                    <a class="cf-btn-danger !px-2 !py-1" href="user_save.php?delete=<?= (int) $u['id'] ?>" onclick="return confirm('Delete user?')">Delete</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
