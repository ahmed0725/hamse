<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/header.php';

$stmt = db()->prepare('SELECT id, username, full_name, role FROM users WHERE id=?');
$stmt->execute([(int) $_SESSION['user_id']]);
$user = $stmt->fetch();
?>
<div class="mx-auto max-w-2xl">
    <div class="cf-card"><div class="cf-card-body">
        <h5 class="mb-3">My Profile</h5>
        <form method="post" action="profile_save.php" class="space-y-3">
            <div><label class="cf-label">Full Name</label><input class="cf-input" name="full_name" value="<?= e($user['full_name'] ?? '') ?>" required></div>
            <div><label class="cf-label">Username</label><input class="cf-input" name="username" value="<?= e($user['username'] ?? '') ?>" required></div>
            <div><label class="cf-label">Role</label><input class="cf-input" value="<?= e(strtoupper($user['role'] ?? 'staff')) ?>" readonly></div>
            <hr class="my-2">
            <div><label class="cf-label">Current Password (required to change password)</label><input type="password" class="cf-input" name="current_password"></div>
            <div><label class="cf-label">New Password</label><input type="password" class="cf-input" name="new_password"></div>
            <button class="cf-btn-primary">Update Profile</button>
        </form>
    </div></div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
